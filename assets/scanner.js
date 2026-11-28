/* Scanner Kern - Kamera, Eingabe, Ergebnis */
(function () {
	'use strict';
	var C = window.MC_SCAN, T = C.i18n;
	var $ = function (id) { return document.getElementById(id); };
	var video = $('sc-video'), wrap = $('sc-camwrap'), toggle = $('sc-camtoggle'), input = $('sc-input'),
		result = $('sc-result'), note = $('sc-note'), stats = $('sc-stats'), auto = $('sc-auto');
	var X = window.MCSC = { manual: false, cfg: C }; /* geteilt mit scanner-ui.js */
	var stream = null, detector = null, loop = 0, busy = false, lastCode = '', lastAt = 0, lastTry = 0, canvas = null, ctx = null;

	try { auto.checked = localStorage.getItem('mc_auto') === '1'; } catch (e) {}
	auto.addEventListener('change', function () { try { localStorage.setItem('mc_auto', auto.checked ? '1' : '0'); } catch (e) {} });

	/* Ton + Vibration */
	function beep(kind) {
		try {
			if (navigator.vibrate) { navigator.vibrate(kind === 'ok' ? 80 : [120, 80, 120]); }
			var A = window.AudioContext || window.webkitAudioContext; if (!A) { return; }
			var a = new A(), o = a.createOscillator(), g = a.createGain();
			o.frequency.value = kind === 'ok' ? 880 : 220; g.gain.value = 0.15;
			o.connect(g); g.connect(a.destination); o.start(); o.stop(a.currentTime + (kind === 'ok' ? 0.12 : 0.35));
		} catch (e) {}
	}

	// REST (e.net bei Netzfehler)
	var hits = []; /* eigene Anfragen der letzten 5 Min, Server sperrt bei 300 */
	function pace() {
		var n = Date.now(); hits.push(n);
		hits = hits.filter(function (t) { return n - t < 300000; });
		if (hits.length >= 240 && note) { note.hidden = false; note.textContent = T.slow || 'Bitte etwas langsamer scannen, sonst wird das Gerät kurz gesperrt.'; }
	}
	function api(path, code, force) {
		pace();
		return fetch(C.rest + path, {
			method: 'POST', credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': C.nonce },
			body: JSON.stringify({ code: code, force: !!force })
		}).catch(function (e) { e.net = true; throw e; }).then(function (r) { return r.json().then(function (j) { if (!r.ok) { throw new Error(r.status === 429 ? (T.slow429 || 'Zu viele Scans, bitte 1 Minute warten.') : (j && j.message || 'Fehler')); } return j; }); });
	}

	function el(tag, cls, text) {
		var e = document.createElement(tag); if (cls) { e.className = cls; } if (text !== undefined) { e.textContent = text; } return e;
	}

	function fmt(dt) { var m = /^(\d{4})-(\d{2})-(\d{2}) (\d{2}:\d{2})/.exec(dt || ''); return m ? m[3] + '.' + m[2] + '.' + m[1] + ' ' + T.at + ' ' + m[4] : ''; }

	function setStats(s) { if (s) { stats.textContent = s.in + ' / ' + s.total; } }
	X.setStats = setStats; X.show = function (j, c) { show(j, c); }; X.run = function (p, c, f) { return run(p, c, f); };

	// Ergebnis-Karte
	function show(j, code) {
		setStats(j.stats);
		result.hidden = false; result.className = 'sc-result ' + j.status; result.textContent = '';
		var t = j.ticket;
		result.appendChild(el('p', 'sc-title', j.message));
		if (t) {
			result.appendChild(el('p', 'sc-name' + (t.name ? '' : ' sc-empty'), t.name || T.noname));
			if (t.company) { result.appendChild(el('p', 'sc-line', t.company)); }
			result.appendChild(el('p', 'sc-line', t.product + ' · ' + t.order));
			if (t.unpaid) { result.appendChild(el('span', 'sc-flag', T.unpaid)); }
			if (t.checked_in && j.status !== 'ok') {
				result.appendChild(el('p', 'sc-line', fmt(t.checked_in) + (t.checked_by ? ' ' + T.by + ' ' + t.checked_by : '')));
			}
			if (t.short) { result.appendChild(el('p', 'sc-line', t.short)); }
		}
		var act = el('div', 'sc-actions');
		if (j.status === 'unpaid' && C.undo) {
			var fo = el('button', 'sc-btn', T.force); fo.type = 'button';
			fo.addEventListener('click', function () { run('checkin', code, true); }); act.appendChild(fo);
		}
		if (j.status === 'ready') {
			var b = el('button', 'sc-btn', T.checkin); b.type = 'button';
			b.addEventListener('click', function () { run('checkin', code); }); act.appendChild(b);
		}
		if (C.undo && t && (j.status === 'duplicate' || j.status === 'ok')) {
			var u = el('button', 'sc-btn sc-ghost', T.undo); u.type = 'button';
			u.addEventListener('click', function () { run('undo', code); }); act.appendChild(u);
		}
		var n = el('button', 'sc-btn sc-ghost', T.again); n.type = 'button';
		n.addEventListener('click', reset); act.appendChild(n);
		result.appendChild(act);
		beep(j.status === 'ok' || j.status === 'ready' ? 'ok' : 'bad');
	}

	function reset() { result.hidden = true; input.value = ''; busy = false; lastCode = ''; if (!stream) { input.focus(); } }

	/* Offline - Liste auf dem Gerät nutzen */
	function toTicket(t) {
		return { name: t.name, company: t.company, product: t.product, order: t.order, unpaid: !t.paid, checked_in: t.in, checked_by: t.by, short: '' };
	}
	function localStats() {
		var tot = 0, inn = 0;
		MCS.roster.forEach(function (t) { if (t.status !== 'cancelled') { tot++; if (t.in) { inn++; } } });
		return { in: inn, total: tot };
	}
	X.localStats = localStats;
	function local(path, code, force, tk) {
		busy = false;
		if (!window.MCS || !MCS.roster.length) { note.hidden = false; note.textContent = T.nolist; return; }
		if (path === 'undo') { note.hidden = false; note.textContent = T.noundo; return; }
		if (!tk && !MCS.norm(code)) { note.hidden = false; note.textContent = T.noshort; return; }
		(tk ? Promise.resolve(tk) : MCS.find(code)).then(function (t) {
			var st = 'unknown';
			if (t) {
				st = t.status === 'cancelled' ? 'cancelled' : (t.in ? 'duplicate' : ((!t.paid && !force) ? 'unpaid' : 'ready'));
				if (path === 'checkin' && (st === 'ready' || (st === 'unpaid' && force))) { MCS.localCheckin(t, force); st = 'ok'; }
			}
			show({ status: st, message: T['m_' + st] || st, ticket: t ? toTicket(t) : null, stats: localStats() }, MCS.norm(code) || code);
			if (X.refresh) { X.refresh(); }
		});
	}
	/* Check-in aus Liste */
	X.checkinTicket = function (t) { local('checkin', '', false, t); if (navigator.onLine && !X.manual && X.flush) { X.flush(); } };

	// online/offline
	function run(path, code, force) {
		busy = true;
		if (X.manual || !navigator.onLine) { local(path, code, force); return Promise.resolve(); }
		return api(path, code, force).then(function (j) {
			if (window.MCS) { if (path === 'checkin' && j.status === 'ok') { MCS.mark(code, ''); } if (path === 'undo') { MCS.unmark(code); } }
			show(j, code); if (X.refresh) { X.refresh(); }
		}).catch(function (e) {
			if (e && e.net) { local(path, code, force); return; }
			note.hidden = false; note.textContent = (e && e.message) || T.neterr; busy = false;
		});
	}

	function handle(code) {
		code = (code || '').trim(); if (!code || busy) { return; }
		var now = Date.now(); if (code === lastCode && now - lastAt < 3000) { return; }
		lastCode = code; lastAt = now; note.hidden = true;
		run(auto.checked ? 'checkin' : 'lookup', code);
	}

	$('sc-form').addEventListener('submit', function (e) { e.preventDefault(); busy = false; handle(input.value); });

	/* Kamera */
	function loadJsQR() {
		if (window.jsQR || !C.jsqr.length) { return Promise.resolve(); }
		/* Teile als Bytes, sonst Zeichen-Bruch an Nähten */
		return Promise.all(C.jsqr.map(function (u) { return fetch(u).then(function (r) { return r.arrayBuffer(); }); }))
			.then(function (parts) {
				var s = document.createElement('script');
				s.src = URL.createObjectURL(new Blob(parts, { type: 'text/javascript' }));
				document.head.appendChild(s);
				return new Promise(function (ok) { s.onload = ok; s.onerror = ok; });
			});
	}

	function tick() {
		if (!stream) { return; }
		loop = requestAnimationFrame(tick);
		if (busy || video.readyState < 2) { return; }
		if (detector) {
			detector.detect(video).then(function (r) { if (r && r.length) { handle(r[0].rawValue); } }).catch(function () {});
		} else if (window.jsQR) {
			var nowT = Date.now(); if (nowT - lastTry < 120) { return; } lastTry = nowT;
			var w = video.videoWidth, h = video.videoHeight; if (!w) { return; }
			if (!canvas) { canvas = document.createElement('canvas'); ctx = canvas.getContext('2d', { willReadFrequently: true }); }
			var s = Math.min(1, 640 / w); canvas.width = Math.round(w * s); canvas.height = Math.round(h * s);
			ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
			var d = ctx.getImageData(0, 0, canvas.width, canvas.height), q = window.jsQR(d.data, d.width, d.height, { inversionAttempts: 'dontInvert' });
			if (q && q.data) { handle(q.data); }
		}
	}

	function stopCam() {
		cancelAnimationFrame(loop); if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); } stream = null;
		wrap.hidden = true; toggle.textContent = T.start;
	}

	function startCam() {
		if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { note.hidden = false; note.textContent = T.nocam; return; }
		note.hidden = true;
		var ready = loadJsQR();
		/* BarcodeDetector nur wenn QR geht, sonst jsQR */
		var det = Promise.resolve(null);
		if ('BarcodeDetector' in window && window.BarcodeDetector.getSupportedFormats) {
			det = window.BarcodeDetector.getSupportedFormats().then(function (f) {
				return f.indexOf('qr_code') > -1 ? new window.BarcodeDetector({ formats: ['qr_code'] }) : null;
			}).catch(function () { return null; });
		} else if ('BarcodeDetector' in window) {
			try { det = Promise.resolve(new window.BarcodeDetector({ formats: ['qr_code'] })); } catch (e) { det = Promise.resolve(null); }
		}
		navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false }).then(function (s) {
			stream = s; video.srcObject = s; wrap.hidden = false; toggle.textContent = T.stop;
			return video.play();
		}).then(function () { return Promise.all([ready, det]); }).then(function (r) {
			detector = r[1];
			if (!detector && !window.jsQR) { note.hidden = false; note.textContent = T.nocam; stopCam(); return; }
			tick();
		}).catch(function (e) {
			note.hidden = false; note.textContent = (e && e.name === 'NotAllowedError') ? T.camdenied : T.camerr; stopCam();
		});
	}

	toggle.textContent = T.start;
	toggle.addEventListener('click', function () { if (stream) { stopCam(); } else { startCam(); } });

	/* Start - Zahlen holen (ohne Code nur Statistik) */
	fetch(C.rest + 'stats', { credentials: 'same-origin', headers: { 'X-WP-Nonce': C.nonce } }).then(function (r) { return r.json(); }).then(function (j) { setStats(j.stats); }).catch(function () {});
	input.focus();
})();
