/* Scanner Offline-Speicher (IndexedDB) - Liste, Queue, Abgleich */
(function () {
	'use strict';
	var DB = 'mc_scanner', ST = 'kv', dbp = null;
	// DB öffnen
	function open() {
		if (dbp) { return dbp; }
		dbp = new Promise(function (res, rej) {
			if (!window.indexedDB) { rej(new Error('kein IndexedDB')); return; }
			var r = indexedDB.open(DB, 1);
			r.onupgradeneeded = function () { r.result.createObjectStore(ST); };
			r.onsuccess = function () { res(r.result); };
			r.onerror = function () { rej(r.error); };
		});
		return dbp;
	}
	function tx(mode, fn) {
		return open().then(function (db) {
			return new Promise(function (res, rej) {
				var t = db.transaction(ST, mode), rq = fn(t.objectStore(ST));
				t.oncomplete = function () { res(rq && rq.result); };
				t.onerror = function () { rej(t.error); };
			});
		});
	}
	var VER = 2; // 2 = nur Hash (h), kein Ticket-Code auf dem Gerät
	var M = window.MCS = { roster: [], queue: [], meta: {}, conflicts: [], by: {}, byId: {} };

	function index() { M.by = {}; M.byId = {}; M.roster.forEach(function (t) { M.by[t.h] = t; M.byId[t.id] = t; }); }
	function persist() { return Promise.all([tx('readwrite', function (s) { return s.put(M.roster, 'roster'); }), tx('readwrite', function (s) { return s.put(M.queue, 'queue'); }), tx('readwrite', function (s) { return s.put(M.meta, 'meta'); }), tx('readwrite', function (s) { return s.put(M.conflicts, 'conflicts'); })]).catch(function () {}); }

	/* Start - laden, anderes Konto > löschen */
	M.init = function (uid) {
		return Promise.all(['roster', 'queue', 'meta', 'conflicts'].map(function (k) { return tx('readonly', function (s) { return s.get(k); }); })).then(function (v) {
			M.roster = v[0] || []; M.queue = v[1] || []; M.meta = v[2] || {}; M.conflicts = v[3] || [];
			if (M.meta.uid && M.meta.uid !== uid) { return M.clear(); }
			/* abgelaufen (7 Tage nach Event) > alles weg */
			if (M.meta.exp && Date.now() / 1000 > M.meta.exp) { return M.clear(); }
			/* alte Version mit Ticket-Codes > Liste weg, offene Check-ins bleiben */
			if (M.meta.v !== VER) { M.roster = []; M.meta.v = VER; M.meta.synced = ''; M.meta.count = 0; }
			M.meta.uid = uid; index(); return persist();
		}).catch(function () { M.roster = []; });
	};
	M.clear = function () { M.roster = []; M.queue = []; M.meta = {}; M.conflicts = []; M.by = {}; return persist(); };

	/* Eingabe > 32-stelliger Code */
	M.norm = function (input) {
		var s = String(input || '').toLowerCase(), m = /[0-9a-f]{32}/.exec(s);
		if (m) { return m[0]; }
		s = s.replace(/[^0-9a-f]/g, '');
		return s.length === 32 ? s : '';
	};
	/* SHA-256 hex */
	M.hash = function (str) {
		if (!window.crypto || !crypto.subtle) { return Promise.reject(new Error('kein crypto')); }
		return crypto.subtle.digest('SHA-256', new TextEncoder().encode(str)).then(function (b) {
			return Array.prototype.map.call(new Uint8Array(b), function (x) { return (x < 16 ? '0' : '') + x.toString(16); }).join('');
		});
	};
	/* Ticket finden (voller Code, per Hash) */
	M.find = function (input) {
		var c = M.norm(input);
		if (!c) { return Promise.resolve(null); }
		return M.hash(c).then(function (h) { return M.by[h] || null; }).catch(function () { return null; });
	};

	function now() { var d = new Date(), p = function (n) { return (n < 10 ? '0' : '') + n; }; return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate()) + ' ' + p(d.getHours()) + ':' + p(d.getMinutes()) + ':' + p(d.getSeconds()); }
	M.now = now;

	/* Check-in lokal > Queue */
	M.localCheckin = function (t, force) {
		if (t.status === 'cancelled') { return 'cancelled'; }
		if (t.in) { return 'duplicate'; }
		if (!t.paid && !force) { return 'unpaid'; }
		t.in = now(); t.by = '(offline)';
		M.queue.push({ id: t.id, h: t.h, ts: Math.floor(Date.now() / 1000), f: force ? 1 : 0 });
		persist();
		return 'ok';
	};
	/* online erledigt, Liste mitziehen */
	M.mark = function (code, by) { return M.find(code).then(function (t) { if (t) { t.in = now(); t.by = by || ''; persist(); } }); };
	M.unmark = function (code) { return M.find(code).then(function (t) { if (t) { t.in = ''; t.by = ''; persist(); } }); };

	// frischen Nonce holen (läuft sonst ab)
	function fresh(cfg) {
		return fetch(cfg.nonceUrl, { credentials: 'same-origin' }).then(function (r) { return r.ok ? r.text() : ''; }).then(function (n) { n = (n || '').trim(); if (n && /^[0-9a-f]+$/i.test(n)) { cfg.nonce = n; } return cfg.nonce; }).catch(function () { return cfg.nonce; });
	}
	// REST Call
	function call(cfg, path, opt) {
		opt = opt || {}; opt.credentials = 'same-origin'; opt.headers = Object.assign({ 'X-WP-Nonce': cfg.nonce }, opt.headers || {});
		return fetch(cfg.rest + path, opt).then(function (r) { if (!r.ok) { throw new Error('http ' + r.status); } return r.json(); });
	}

	/* Liste vom Server holen */
	M.pull = function (cfg) {
		return fresh(cfg).then(function () { return call(cfg, 'roster'); }).then(function (j) {
			var pending = {}; M.queue.forEach(function (q) { if (q.id) { pending[q.id] = true; } });
			M.roster = j.tickets.map(function (t) { if (pending[t.id] && !t.in) { t.in = now(); t.by = '(offline)'; } return t; });
			M.meta.synced = j.now; M.meta.uid = cfg.uid; M.meta.count = M.roster.length; M.meta.v = VER; M.meta.exp = j.exp || 0;
			index(); return persist().then(function () { return j; });
		});
	};

	/* Queue abgleichen */
	M.flush = function (cfg) {
		if (!M.queue.length) { return Promise.resolve(null); }
		var sent = M.queue.slice(0, 500); // max 500 pro Abgleich (wie Server), Rest beim nächsten Mal
		return fresh(cfg).then(function () { return call(cfg, 'sync', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ items: sent }) }); }).then(function (j) {
			var done = {}; sent.forEach(function (q) { done[(q.id || q.code) + '|' + q.ts] = true; });
			M.queue = M.queue.filter(function (q) { return !done[(q.id || q.code) + '|' + q.ts]; });
			(j.results || []).forEach(function (r) { if (r.status !== 'ok') { var t = M.byId[r.id]; M.conflicts.push({ status: r.status, name: t ? (t.company || t.name || t.product) : 'Ticket ' + r.id, at: now() }); } });
			M.conflicts = M.conflicts.slice(-50);
			return persist().then(function () { return M.pull(cfg); }).then(function () { return j; });
		});
	};
})();
