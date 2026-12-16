/* Mein Programm - Merken (localStorage), Liste, ICS, PDF, Link */
(function () {
	'use strict';
	var KEY = 'mc_myprog';
	function load() { try { var a = JSON.parse(localStorage.getItem(KEY) || '[]'); return Array.isArray(a) ? a.map(Number).filter(Boolean) : []; } catch (e) { return []; } }
	var F = window.mcFav || {}, tm;
	/* eingeloggt: zusätzlich im Konto speichern */
	function push(a) {
		if (!F.in) { return; }
		clearTimeout(tm);
		tm = setTimeout(function () {
			var b = new FormData(); b.append('action', 'mc_favs_set'); b.append('_wpnonce', F.nonce); b.append('ids', a.join(','));
			fetch(F.ajax, { method: 'POST', body: b, credentials: 'same-origin' });
		}, 400);
	}
	function save(a) { try { localStorage.setItem(KEY, JSON.stringify(a)); } catch (e) {} push(a); }
	/* eingeloggt: Konto holen, 1. Mal mit Browser zusammenführen */
	function pull(done) {
		if (!F.in) { done(); return; }
		fetch(F.ajax + '?action=mc_favs_get&_wpnonce=' + F.nonce, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
			if (j && j.success) {
				var flag = KEY + '_u' + F.uid, first = false, m = j.data.map(Number);
				try { first = !localStorage.getItem(flag); localStorage.setItem(flag, '1'); } catch (e) {}
				if (first) { load().forEach(function (i) { if (m.indexOf(i) < 0) { m.push(i); } }); }
				save(m);
			}
			done();
		}).catch(done);
	}

	/* Merken-Sterne im Programm */
	var stars = document.querySelectorAll('.mc-star');
	var bar = document.getElementById('mc-prog-bar');
	function paintStars() {
		var ids = load();
		stars.forEach(function (b) {
			var on = ids.indexOf(Number(b.getAttribute('data-id'))) > -1;
			b.setAttribute('aria-pressed', on ? 'true' : 'false');
			b.textContent = on ? '★ In deiner Agenda' : '☆ Zur Agenda';
		});
		if (bar) { bar.querySelector('.mc-prog-count').textContent = ids.length + (ids.length === 1 ? ' Vortrag gemerkt' : ' Vorträge gemerkt'); bar.hidden = ids.length === 0; }
	}
	stars.forEach(function (b) {
		b.addEventListener('click', function () {
			var id = Number(b.getAttribute('data-id')), ids = load(), i = ids.indexOf(id);
			if (i > -1) { ids.splice(i, 1); } else { ids.push(id); }
			save(ids); paintStars();
		});
	});
	paintStars();
	pull(function () { paintStars(); if (window.mcRender) { window.mcRender(); } });

	/* Seite Mein Programm */
	var root = document.getElementById('mc-mine');
	if (!root) { return; }
	var cfg = JSON.parse(root.getAttribute('data-cfg')), T = cfg.i18n, byId = {};
	cfg.sessions.forEach(function (s) { byId[s.id] = s; });
	var list = document.getElementById('mc-mine-list'), note = document.getElementById('mc-mine-note');

	function mins(t) { var m = /^(\d+):(\d+)/.exec(t || ''); return m ? Number(m[1]) * 60 + Number(m[2]) : null; }
	function span(s) { var a = mins(s.start), b = mins(s.end); if (a === null) { return null; } return [a, b === null ? a + 30 : b]; }

	// Liste zeichnen + Überschneidung + ids für ICS/PDF
	function render() {
		var ids = load().filter(function (i) { return byId[i]; });
		var rows = ids.map(function (i) { return byId[i]; }).sort(function (a, b) { return (a.start + a.stage).localeCompare(b.start + b.stage); });
		list.textContent = '';
		if (!rows.length) { var li = document.createElement('li'); li.className = 'mc-mine-empty'; li.textContent = T.empty; list.appendChild(li); }
		rows.forEach(function (s) {
			var clash = rows.some(function (o) { if (o === s) { return false; } var a = span(s), b = span(o); return a && b && a[0] < b[1] && b[0] < a[1]; });
			var li = document.createElement('li'); li.className = 'mc-mine-row' + (clash ? ' is-clash' : '');
			var t = document.createElement('span'); t.className = 'mc-prog-time'; t.textContent = s.time + ' · ' + s.stage;
			var m = document.createElement('div'); m.className = 'mc-prog-main';
			var ti = document.createElement('strong'); ti.className = 'mc-prog-title'; ti.textContent = s.title; m.appendChild(ti);
			if (s.who) {
				var w = document.createElement('span'); w.className = 'mc-prog-who'; w.appendChild(document.createTextNode('('));
				if (s.links && s.links.length) { // Namen anklickbar > Profil im Modal (speaker-modal.js)
					s.links.forEach(function (l, i) {
						if (i) { w.appendChild(document.createTextNode(', ')); }
						if (l[1]) { var a = document.createElement('a'); a.className = 'mc-who-link'; a.href = l[1]; a.textContent = l[0]; w.appendChild(a); } else { w.appendChild(document.createTextNode(l[0])); }
					});
				} else { w.appendChild(document.createTextNode(s.who)); }
				w.appendChild(document.createTextNode(')')); m.appendChild(w);
			}
			if (clash) { var c = document.createElement('em'); c.className = 'mc-prog-note'; c.textContent = '⚠ ' + T.conflict; m.appendChild(c); }
			var x = document.createElement('button'); x.type = 'button'; x.className = 'mc-btn mc-btn-ghost mc-mine-x'; x.textContent = T.remove;
			x.addEventListener('click', function () { save(load().filter(function (i) { return i !== s.id; })); render(); });
			li.appendChild(t); li.appendChild(m); li.appendChild(x); list.appendChild(li);
		});
		var csv = ids.join(',');
		document.querySelectorAll('#mc-mine-ics input[name=ids], #mc-mine-pdf input[name=ids]').forEach(function (i) { i.value = csv; });
		var dis = !rows.length;
		document.querySelectorAll('#mc-mine-ics button, #mc-mine-pdf button').forEach(function (b) { b.disabled = dis; });
	}

	document.getElementById('mc-mine-clear').addEventListener('click', function () { save([]); render(); });
	document.getElementById('mc-mine-share').addEventListener('click', function () {
		var u = location.origin + location.pathname + '?mcp=' + load().join(',');
		if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(u).then(function () { note.hidden = false; note.textContent = T.copied; }); }
		else { window.prompt('Link', u); }
	});

	/* Auswahl aus Link ?mcp= */
	var q = /[?&]mcp=([\d,]+)/.exec(location.search);
	if (q) {
		var shared = q[1].split(',').map(Number).filter(function (i) { return byId[i]; });
		if (shared.length) {
			note.hidden = false; note.textContent = T.shared + ' ';
			var b = document.createElement('button'); b.type = 'button'; b.className = 'mc-btn'; b.textContent = T.take;
			b.addEventListener('click', function () { save(shared); note.hidden = true; render(); });
			note.appendChild(b);
		}
	}
	window.mcRender = render;
	render();
})();
