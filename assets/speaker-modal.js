/* Speaker-Profil im Modal (Programm, Stages, Meine Agenda). Ohne JS oder bei Fehler: ganz normaler Link zur Profilseite */
(function () {
	'use strict';
	var cfg = window.mcSpeakerModal || { close: 'Schließen', open: 'Profil als eigene Seite öffnen' };
	var cache = {}, last = null, box = null;

	function close() {
		if (!box) { return; }
		document.removeEventListener('keydown', onKey, true);
		box.remove(); box = null;
		document.documentElement.classList.remove('mc-modal-open');
		if (last && last.focus) { last.focus(); }
	}
	function onKey(e) {
		if (!box) { return; }
		if (e.key === 'Escape') { e.preventDefault(); close(); return; }
		if (e.key === 'Tab') { // Fokus im Modal halten
			var f = [].slice.call(box.querySelectorAll('a[href],button:not([disabled])')).filter(function (x) { return x.offsetParent !== null; });
			if (!f.length) { return; }
			var first = f[0], lastEl = f[f.length - 1];
			if (e.shiftKey && document.activeElement === first) { e.preventDefault(); lastEl.focus(); }
			else if (!e.shiftKey && document.activeElement === lastEl) { e.preventDefault(); first.focus(); }
		}
	}
	function show(url, art, name) {
		close();
		box = document.createElement('div'); box.className = 'mc-modal';
		var dlg = document.createElement('div'); dlg.className = 'mc-modal-dlg'; dlg.setAttribute('role', 'dialog'); dlg.setAttribute('aria-modal', 'true'); dlg.setAttribute('aria-label', name);
		var x = document.createElement('button'); x.type = 'button'; x.className = 'mc-modal-x'; x.setAttribute('aria-label', cfg.close); x.textContent = '×';
		x.addEventListener('click', close);
		var body = document.createElement('div'); body.className = 'mc-modal-body'; body.appendChild(art);
		var foot = document.createElement('p'); foot.className = 'mc-modal-foot';
		var a = document.createElement('a'); a.href = url; a.textContent = cfg.open; foot.appendChild(a);
		dlg.appendChild(x); dlg.appendChild(body); dlg.appendChild(foot); box.appendChild(dlg);
		box.addEventListener('mousedown', function (e) { if (e.target === box) { close(); } });
		document.body.appendChild(box);
		document.documentElement.classList.add('mc-modal-open');
		document.addEventListener('keydown', onKey, true);
		x.focus();
	}
	function load(url) {
		if (cache[url]) { return Promise.resolve(cache[url]); }
		return fetch(url, { credentials: 'same-origin' }).then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.text(); }).then(function (html) {
			var doc = new DOMParser().parseFromString(html, 'text/html'), art = doc.querySelector('.mc-pf-page');
			if (!art) { throw new Error('kein Profil'); }
			// nur Anzeige: Entwurfs-Hinweis, Bearbeiten-Knopf und Agenda-Knöpfe (die gehören in die Liste) raus
			[].forEach.call(art.querySelectorAll('.mc-pf-draft,.mc-pf-own,.mc-pf-agenda,.mc-star,script'), function (n) { n.remove(); });
			var h1 = art.querySelector('h1');
			cache[url] = { art: art, name: h1 ? h1.textContent : '' };
			return cache[url];
		});
	}
	document.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('a.mc-who-link');
		if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || !window.fetch || !window.DOMParser) { return; }
		e.preventDefault();
		last = a;
		var url = a.href;
		load(url).then(function (r) { show(url, r.art.cloneNode(true), r.name); }, function () { location.href = url; }); // Fehler: normal öffnen
	});
})();
