/* Agenda Builder */
(function () {
	'use strict';
	var root = document.getElementById('mc-ag');
	if (!root) { return; }
	var cfg = JSON.parse(root.getAttribute('data-cfg')), S = cfg.sessions, byId = {}, KEY = 'mc_myprog', F = window.mcFav || {}, stage = '', tm;
	S.forEach(function (s) { byId[s.id] = s; });
	var $ = function (id) { return document.getElementById(id); };

	/* Auswahl - gleicher Key wie Merken im Programm (localStorage + Konto) */
	function load() { try { var a = JSON.parse(localStorage.getItem(KEY) || '[]'); return Array.isArray(a) ? a.map(Number).filter(function (i) { return byId[i]; }) : []; } catch (e) { return []; } }
	function save(a) {
		try { localStorage.setItem(KEY, JSON.stringify(a)); } catch (e) {}
		if (!F.in) { return; }
		clearTimeout(tm);
		tm = setTimeout(function () { var b = new FormData(); b.append('action', 'mc_favs_set'); b.append('_wpnonce', F.nonce); b.append('ids', a.join(',')); fetch(F.ajax, { method: 'POST', body: b, credentials: 'same-origin' }); }, 400);
	}
	// Konto holen, 1. Mal zusammenführen
	function pull(done) {
		if (!F.in) { done(); return; }
		fetch(F.ajax + '?action=mc_favs_get&_wpnonce=' + F.nonce, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
			if (j && j.success) {
				var m = j.data.map(Number), flag = KEY + '_u' + F.uid, first = false;
				try { first = !localStorage.getItem(flag); localStorage.setItem(flag, '1'); } catch (e) {}
				if (first) { load().forEach(function (i) { if (m.indexOf(i) < 0) { m.push(i); } }); }
				save(m);
			}
			done();
		}).catch(done);
	}

	// Zeit + Überschneidung
	function mins(t) { var m = /^(\d+):(\d+)/.exec(t || ''); return m ? +m[1] * 60 + +m[2] : null; }
	function span(s) { var a = mins(s.start), b = mins(s.end); return a === null ? null : [a, b === null ? a + 30 : b]; }
	function clash(a, b) { var x = span(a), y = span(b); return !!(x && y && a.id !== b.id && x[0] < y[1] && y[0] < x[1]); }
	function el(tag, cls, txt) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (txt !== undefined) { e.textContent = txt; } return e; }

	/* Bühnen Chips */
	var chips = $('mc-ag-chips');
	function drawChips() {
		chips.textContent = '';
		[{ name: '', label: 'Alle Bühnen', color: '' }].concat(cfg.stages.map(function (s) { return { name: s.name, label: s.name, color: s.color }; })).forEach(function (c) {
			var b = el('button', 'mc-ag-chip', c.label); b.type = 'button'; b.setAttribute('aria-pressed', stage === c.name ? 'true' : 'false');
			if (c.color) { b.style.setProperty('--c', c.color); }
			b.addEventListener('click', function () { stage = c.name; drawChips(); draw(); });
			chips.appendChild(b);
		});
	}

	/* Liste nach Zeit */
	function draw() {
		var sel = load(), list = $('mc-ag-list'), rows = S.filter(function (s) { return !stage || s.stage === stage; }), groups = {}, keys = [];
		rows.forEach(function (s) { var k = s.start || '--'; if (!groups[k]) { groups[k] = []; keys.push(k); } groups[k].push(s); });
		keys.sort();
		list.textContent = '';
		// Jede Bühne belegt bei allen Uhrzeiten dieselbe Spalte, auch wenn sie gerade keinen Vortrag hat.
		var columns = stage ? [stage] : cfg.stages.map(function (s) { return s.name; });
		// Auch Programmpunkte ohne zugeordnete Bühne müssen weiterhin auswählbar bleiben.
		rows.forEach(function (s) { if (columns.indexOf(s.stage) === -1) { columns.push(s.stage); } });
		list.style.setProperty('--mc-ag-columns', Math.max(1, columns.length));
		if (!stage && columns.length > 1) {
			var headings = el('div', 'mc-ag-column-headings');
			columns.forEach(function (name) { headings.appendChild(el('div', 'mc-ag-column-heading', name || 'Ohne Bühne')); });
			list.appendChild(headings);
		}
		// Eine noch leere Bühne bleibt als Filter sichtbar, ohne buchbare Termine vorzutäuschen.
		if (stage && !rows.length) {
			list.appendChild(el('p', 'mc-ag-empty', 'Das Programm dieser Bühne folgt.'));
		}
		keys.forEach(function (k) {
			var g = el('section', 'mc-ag-grp'), h = el('h4', 'mc-ag-time', k === '--' ? 'Ohne Zeit' : k + ' Uhr'); g.appendChild(h);
			var box = el('div', 'mc-ag-cards'), slots = new Map();
			// Mehrere Programmpunkte mit gleicher Startzeit stehen innerhalb ihrer Bühne untereinander.
			columns.forEach(function (name) {
				var slot = el('div', 'mc-ag-stage-slot');
				slot.dataset.stage = name;
				slots.set(name, slot);
				box.appendChild(slot);
			});
			groups[k].forEach(function (s) {
				var on = sel.indexOf(s.id) > -1, bad = on && sel.some(function (i) { return clash(s, byId[i]); });
				var c = el('button', 'mc-ag-card' + (on ? ' is-on' : '') + (bad ? ' is-bad' : '')); c.type = 'button'; c.setAttribute('aria-pressed', on ? 'true' : 'false');
				c.style.setProperty('--c', s.color);
				var top = el('div', 'mc-ag-ctop'); top.appendChild(el('span', 'mc-ag-stage', s.stage)); top.appendChild(el('span', 'mc-ag-when', s.time));
				c.appendChild(top);
				c.appendChild(el('strong', 'mc-ag-title', s.title));
				if (s.who) { c.appendChild(el('span', 'mc-ag-who', s.who)); }
				if (bad) { c.appendChild(el('em', 'mc-ag-clash', '⚠ Überschneidet sich mit einem anderen Vortrag')); }
				c.appendChild(el('span', 'mc-ag-tick', '✓'));
				c.addEventListener('click', function () {
					var a = load(), i = a.indexOf(s.id);
					if (i > -1) { a.splice(i, 1); } else { a.push(s.id); }
					save(a); draw();
				});
				slots.get(s.stage).appendChild(c);
			});
			g.appendChild(box); list.appendChild(g);
		});
		bar(sel);
	}

	// Leiste unten
	function bar(sel) {
		var n = sel.length, w = 0;
		sel.forEach(function (i) { if (sel.some(function (j) { return clash(byId[i], byId[j]); })) { w++; } });
		$('mc-ag-n').textContent = n;
		$('mc-ag-nl').textContent = n === 1 ? 'Vortrag ausgewählt' : 'Vorträge ausgewählt';
		$('mc-ag-make').disabled = n === 0;
		var wa = $('mc-ag-warn'); wa.hidden = w === 0; wa.textContent = w ? '⚠ ' + w + ' mit Überschneidung' : '';
		root.classList.toggle('has-sel', n > 0);
	}

	function rowsSorted() {
		return load().map(function (i) { return byId[i]; }).sort(function (a, b) { return (a.start + a.stage).localeCompare(b.start + b.stage); });
	}

	/* Bild-Dialog */
	var dlg = $('mc-ag-dlg'), canvas = null, nameEl = $('mc-ag-name');
	try { nameEl.value = localStorage.getItem('mc_ag_name') || ''; } catch (e) {}
	function msg(t) { var m = $('mc-ag-msg'); m.textContent = t || ''; }
	function build() {
		var rows = rowsSorted();
		if (!rows.length) { return; }
		var go = function () {
			canvas = window.mcAgendaImage(rows, { name: nameEl.value.trim(), event: cfg.event });
			var pv = $('mc-ag-prev'); pv.textContent = ''; canvas.className = 'mc-ag-canvas'; pv.appendChild(canvas);
		};
		(document.fonts && document.fonts.load ? Promise.all([document.fonts.load('700 30px Roboto'), document.fonts.load('400 24px Roboto')]).then(go, go) : (go(), 0));
		var csv = rows.map(function (r) { return r.id; }).join(',');
		dlg.querySelectorAll('input[name=ids]').forEach(function (i) { i.value = csv; });
	}
	function open() { msg(''); if (dlg.showModal) { dlg.showModal(); } else { dlg.setAttribute('open', ''); } build(); }
	function close() { if (dlg.close) { dlg.close(); } else { dlg.removeAttribute('open'); } }
	$('mc-ag-make').addEventListener('click', open);
	$('mc-ag-close').addEventListener('click', close);
	dlg.addEventListener('click', function (e) { if (e.target === dlg) { close(); } });
	var nt; nameEl.addEventListener('input', function () { clearTimeout(nt); nt = setTimeout(function () { try { localStorage.setItem('mc_ag_name', nameEl.value.trim()); } catch (e) {} build(); }, 350); });

	function blob(cb) { canvas.toBlob(cb, 'image/png'); }
	$('mc-ag-png').addEventListener('click', function () {
		if (!canvas) { return; }
		blob(function (b) { var a = document.createElement('a'); a.href = URL.createObjectURL(b); a.download = 'meine-agenda-' + String((cfg.event && cfg.event.tag) || 'messe').replace('#', '').toLowerCase() + '.png'; document.body.appendChild(a); a.click(); a.remove(); setTimeout(function () { URL.revokeObjectURL(a.href); }, 4000); msg('Gespeichert. Schau in deinen Downloads oder in der Fotos-App.'); });
	});
	var sh = $('mc-ag-share');
	if (navigator.share && navigator.canShare) { sh.hidden = false; }
	sh.addEventListener('click', function () {
		if (!canvas) { return; }
		blob(function (b) {
			var f = new File([b], 'meine-agenda-' + String((cfg.event && cfg.event.tag) || 'messe').replace('#', '').toLowerCase() + '.png', { type: 'image/png' });
			if (navigator.canShare({ files: [f] })) { navigator.share({ files: [f], title: 'Meine Agenda – ' + [cfg.event.name, cfg.event.year].filter(Boolean).join(' '), text: 'Meet me at ' + (cfg.event.tag || '') + ' – ' + (cfg.event.host || '') }).catch(function () {}); }
			else { msg('Teilen geht auf diesem Gerät nicht. Bitte „Als Bild speichern“ nutzen.'); }
		});
	});
	$('mc-ag-link').addEventListener('click', function () {
		var n = nameEl.value.trim(), u = location.origin + location.pathname + '?mcp=' + load().join(',') + (n ? '#von=' + encodeURIComponent(n) : ''); // Name im Hash, landet nicht im Server-Log
		if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(u).then(function () { msg('Link kopiert. Schick ihn an Freunde oder dein Team, sie sehen dann deine Agenda.'); }); } else { window.prompt('Link', u); }
	});
	$('mc-ag-clear').addEventListener('click', function () { save([]); draw(); });

	/* Geteilte Agenda ?mcp=1,2#von=Name - nur ansehen, oben + unten "Eigene Agenda erstellen" */
	function btn(cls, txt, fn) { var b = el('button', cls, txt); b.type = 'button'; b.addEventListener('click', fn); return b; }
	function sharedView(ids) {
		var who = '', h = /[#&]von=([^&]*)/.exec(location.hash);
		try { who = h ? decodeURIComponent(h[1]).trim().slice(0, 40) : ''; } catch (e) {}
		var v = el('div', 'mc-ag-view');
		var leave = function () {
			history.replaceState(null, '', location.pathname);
			v.remove(); root.classList.remove('is-shared'); draw(); root.scrollIntoView();
		};
		var own = function () { var w = el('div', 'mc-ag-own'); w.appendChild(btn('mc-ag-go', 'Eigene Agenda erstellen', leave)); return w; };
		v.appendChild(own());
		v.appendChild(el('h3', 'mc-ag-vh', who ? 'Agenda von ' + who : 'Diese Agenda wurde mit dir geteilt'));
		v.appendChild(el('p', 'mc-ag-vsub', [ids.length + (ids.length === 1 ? ' Vortrag' : ' Vorträge'), cfg.event.date, cfg.event.loc].filter(Boolean).join(' · ')));
		var box = el('div', 'mc-ag-vlist');
		ids.map(function (i) { return byId[i]; }).sort(function (x, y) { return (x.start + x.stage).localeCompare(y.start + y.stage); }).forEach(function (s) {
			var c = el('div', 'mc-ag-vrow'); c.style.setProperty('--c', s.color);
			var top = el('div', 'mc-ag-ctop'); top.appendChild(el('span', 'mc-ag-stage', s.stage)); top.appendChild(el('span', 'mc-ag-when', s.time));
			c.appendChild(top); c.appendChild(el('strong', 'mc-ag-title', s.title));
			if (s.who) { c.appendChild(el('span', 'mc-ag-who', s.who)); }
			box.appendChild(c);
		});
		v.appendChild(box);
		var act = el('div', 'mc-ag-dl');
		var f = document.createElement('form'); f.method = 'post'; f.action = cfg.post;
		[['action', 'mc_myprog_ics'], ['ids', ids.join(',')]].forEach(function (p) { var i = document.createElement('input'); i.type = 'hidden'; i.name = p[0]; i.value = p[1]; f.appendChild(i); });
		var fb = el('button', 'mc-ag-ghost', 'In meinen Kalender'); fb.type = 'submit'; f.appendChild(fb);
		act.appendChild(f);
		act.appendChild(btn('mc-ag-ghost', 'Diese Vorträge in meine Agenda übernehmen', function () {
			var mine = load();
			save(mine.concat(ids.filter(function (i) { return mine.indexOf(i) < 0; }))); leave();
		}));
		v.appendChild(act);
		v.appendChild(own());
		root.classList.add('is-shared'); root.insertBefore(v, root.firstChild);
	}
	var q = /[?&]mcp=([\d,]+)/.exec(location.search);
	if (q) {
		var shared = q[1].split(',').map(Number).filter(function (i, n, a) { return byId[i] && a.indexOf(i) === n; });
		if (shared.length) { sharedView(shared); }
	}

	drawChips(); draw();
	pull(draw);
})();
