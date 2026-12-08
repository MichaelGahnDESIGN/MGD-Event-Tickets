/* Scanner UI - Tabs, Liste, Offline-Tab, Abgleich, Service Worker */
(function () {
	'use strict';
	var X = window.MCSC, M = window.MCS, C = X.cfg;
	var $ = function (id) { return document.getElementById(id); };
	var panes = { scan: $('pane-scan'), list: $('pane-list'), off: $('pane-off') }, tabs = document.querySelectorAll('.sc-tabs button');
	var chip = $('sc-net'), LIMIT = 80, shown = LIMIT, busyFlush = false;
	function el(tag, cls, text) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (text !== undefined) { e.textContent = text; } return e; }
	function show(name) { Object.keys(panes).forEach(function (k) { panes[k].hidden = k !== name; }); tabs.forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-pane') === name); }); if (name === 'list') { renderList(); } if (name === 'off') { renderOff(); } }
	tabs.forEach(function (b) { b.addEventListener('click', function () { show(b.getAttribute('data-pane')); }); });
	X.showPane = show;

	/* Online/Offline Chip */
	function net() {
		var off = X.manual || !navigator.onLine, q = M.queue.length;
		chip.textContent = (off ? 'Offline' : 'Online') + (q ? ' · ' + q + ' offen' : '');
		chip.className = 'sc-chip' + (off ? ' off' : '') + (q ? ' warn' : '');
	}

	/* Liste mit Filter */
	var fq = $('f-q'), fs = $('f-status'), fp = $('f-prod'), fc = $('f-cls');
	function fillProducts() {
		var seen = {}, cur = fp.value; fp.textContent = ''; fp.appendChild(new Option('Alle Ticketarten', ''));
		M.roster.forEach(function (t) { if (!seen[t.product]) { seen[t.product] = 1; } });
		Object.keys(seen).sort().forEach(function (p) { fp.appendChild(new Option(p, p)); });
		fp.value = cur;
	}
	function match(t) {
		var q = fq.value.trim().toLowerCase();
		if (q && (t.name + ' ' + t.company + ' ' + t.order).toLowerCase().indexOf(q) < 0) { return false; }
		var s = fs.value;
		if (s === 'in' && !t.in) { return false; }
		if (s === 'notin' && (t.in || t.status === 'cancelled')) { return false; }
		if (s === 'unpaid' && (t.paid || t.status === 'cancelled')) { return false; }
		if (s === 'cancelled' && t.status !== 'cancelled') { return false; }
		if (fp.value && t.product !== fp.value) { return false; }
		if (fc.value && t.cls !== fc.value) { return false; }
		return true;
	}
	function renderList() {
		var rows = M.roster.filter(match), ul = $('sc-rows'), n = 0;
		ul.textContent = '';
		rows.slice(0, shown).forEach(function (t) {
			var li = el('li', 'sc-row' + (t.in ? ' is-in' : '') + (t.status === 'cancelled' ? ' is-x' : ''));
			var main = el('div', 'sc-row-main');
			main.appendChild(el('strong', '', t.company || t.name || '(ohne Name)'));
			if (t.company && t.name) { main.appendChild(el('span', '', t.name)); }
			var meta = el('span', 'sc-row-meta', t.product + ' · ' + t.order);
			main.appendChild(meta);
			var tag = el('span', 'sc-cls sc-cls-' + t.cls, t.cls === 'gold' ? 'Gold' : (t.cls === 'silver' ? 'Silber' : 'Standard'));
			var st = el('span', 'sc-st', t.status === 'cancelled' ? 'storniert' : (t.in ? 'da ' + (t.in.slice(11, 16)) : (t.paid ? 'noch nicht da' : 'Zahlung offen')));
			var act = el('div', 'sc-row-act'); act.appendChild(tag); act.appendChild(st);
			if (t.status !== 'cancelled' && !t.in) {
				var b = el('button', 'sc-btn sc-small', 'Ist da'); b.type = 'button';
				b.addEventListener('click', function () { show('scan'); X.checkinTicket(t); });
				act.appendChild(b);
			}
			li.appendChild(main); li.appendChild(act); ul.appendChild(li); n++;
		});
		$('sc-count').textContent = rows.length + ' von ' + M.roster.length + (M.roster.length ? '' : ' (noch keine Liste geladen)');
		$('sc-more').hidden = rows.length <= shown;
	}
	[fq, fs, fp, fc].forEach(function (e) { e.addEventListener('input', function () { shown = LIMIT; renderList(); }); });
	$('sc-more').addEventListener('click', function () { shown += LIMIT; renderList(); });

	/* Offline-Tab */
	function renderOff() {
		$('off-count').textContent = M.roster.length;
		$('off-sync').textContent = M.meta.synced ? M.meta.synced.slice(0, 16).replace(' ', ' um ') : 'noch nie';
		$('off-queue').textContent = M.queue.length;
		$('off-toggle').textContent = X.manual ? 'Offline-Modus ausschalten' : 'Offline-Modus einschalten';
		var cf = $('off-conf'); cf.textContent = '';
		M.conflicts.slice().reverse().forEach(function (c) {
			cf.appendChild(el('li', '', c.at.slice(0, 16) + ' · ' + c.name + ': ' + ({ duplicate: 'war schon eingecheckt', unpaid: 'Zahlung offen, nicht übernommen', cancelled: 'storniert', unknown: 'unbekannt', oldcode: 'alter Einlass-Code (Teilnehmer gewechselt), nicht übernommen' }[c.status] || c.status)));
		});
		$('off-conf-box').hidden = !M.conflicts.length;
	}
	function msg(t) { var n = $('off-msg'); n.hidden = !t; n.textContent = t || ''; }
	function pull() { msg('Lade Teilnehmerliste …'); return M.pull(C).then(function () { msg('Teilnehmerliste geladen: ' + M.roster.length); X.refresh(); }).catch(function () { msg('Laden nicht möglich (kein Netz?).'); }); }
	function flush() {
		if (busyFlush || !M.queue.length) { return Promise.resolve(); }
		busyFlush = true;
		return M.flush(C).then(function (j) { if (j) { X.setStats(j.stats); msg('Abgleich fertig.'); } X.refresh(); }).catch(function () {}).then(function () { busyFlush = false; net(); });
	}
	$('off-pull').addEventListener('click', pull);
	$('off-flush').addEventListener('click', function () { flush().then(function () { msg(M.queue.length ? 'Noch ' + M.queue.length + ' offen (kein Netz?).' : 'Alles abgeglichen.'); }); });
	$('off-toggle').addEventListener('click', function () { X.manual = !X.manual; try { sessionStorage.setItem('mc_manual', X.manual ? '1' : '0'); } catch (e) {} if (!X.manual) { flush(); } X.refresh(); });
	$('off-clear').addEventListener('click', function () {
		if (M.queue.length && !window.confirm('Es sind noch ' + M.queue.length + ' Check-ins nicht abgeglichen. Trotzdem löschen?')) { return; }
		M.clear().then(function () { msg('Daten auf diesem Gerät gelöscht.'); X.refresh(); });
	});

	/* Abmelden: erst abgleichen (wenn Netz), dann alles auf dem Gerät weg, dann ausloggen */
	$('off-logout').addEventListener('click', function () {
		var cfg = window.MC_SCAN || {};
		var go = function () {
			if (M.queue.length && !window.confirm('Es sind noch ' + M.queue.length + ' Check-ins nicht abgeglichen. Trotzdem abmelden und löschen?')) { return; }
			var gone = function () { window.location.href = cfg.logout || '/'; };
			M.clear().then(function () { return window.caches ? caches.keys().then(function (k) { return Promise.all(k.filter(function (n) { return n.indexOf('mc-scan-') === 0; }).map(function (n) { return caches.delete(n); })); }) : null; }).then(gone, gone);
		};
		if (M.queue.length && navigator.onLine) { M.flush(cfg).then(go, go); } else { go(); }
	});

	X.flush = flush;
	X.refresh = function () { net(); fillProducts(); if (!panes.list.hidden) { renderList(); } if (!panes.off.hidden) { renderOff(); } if (M.roster.length) { X.setStats(X.localStats()); } };
	window.addEventListener('online', function () { net(); flush(); });
	window.addEventListener('offline', net);
	setInterval(function () {
		if (!navigator.onLine || X.manual) { net(); return; }
		if (M.queue.length) { flush(); } else if (!panes.list.hidden || !panes.off.hidden) { M.pull(C).then(X.refresh).catch(function () {}); }
	}, 25000);

	/* Start */
	try { X.manual = sessionStorage.getItem('mc_manual') === '1'; } catch (e) {}
	M.init(C.uid).then(function () {
		if (!M.roster.length && navigator.onLine) { return M.pull(C).catch(function () {}); }
	}).then(function () { X.refresh(); if (navigator.onLine && M.queue.length) { flush(); } });

	/* Service Worker für Offline */
	if ('serviceWorker' in navigator && C.sw) { navigator.serviceWorker.register(C.sw, { scope: C.swScope }).catch(function () {}); }
})();
