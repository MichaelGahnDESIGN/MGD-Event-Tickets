// Einstellungen Reiter: merkt sich den letzten, Suche springt per #Anker
(function () {
	'use strict';
	var box = document.querySelector('.mc-settings');
	if (!box) { return; }
	var tabs = [].slice.call(box.querySelectorAll('.mc-tabs button')),
		parts = [].slice.call(box.querySelectorAll('[data-mc-tab]')),
		save = box.querySelector('.mc-savebar'), KEY = 'mcSettingsTab';

	function known(id) { return tabs.some(function (b) { return b.getAttribute('data-tab') === id; }); }

	function show(id) {
		tabs.forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-tab') === id ? 'true' : 'false'); });
		parts.forEach(function (p) { p.classList.toggle('mc-off', p.getAttribute('data-mc-tab') !== id); });
		// Speichern nur wo das große Formular was zeigt
		if (save) { save.classList.toggle('mc-off', !box.querySelector('.mc-set-form [data-mc-tab="' + id + '"]')); }
		try { sessionStorage.setItem(KEY, id); } catch (e) { /* egal */ }
	}

	// #mc-tab-web oder #mc-updates > passender Reiter
	function fromHash() {
		var h = location.hash.slice(1), el, part;
		if (!h) { return ''; }
		if (h.indexOf('mc-tab-') === 0 && known(h.slice(7))) { return h.slice(7); }
		el = document.getElementById(h);
		part = el && el.closest('[data-mc-tab]');
		return part ? part.getAttribute('data-mc-tab') : '';
	}

	var start = fromHash();
	if (!start) {
		try { start = sessionStorage.getItem(KEY) || ''; } catch (e) { start = ''; }
	}
	box.classList.add('mc-js');
	show(known(start) ? start : 'event');

	tabs.forEach(function (b) { b.addEventListener('click', function () { show(b.getAttribute('data-tab')); }); });
	window.addEventListener('hashchange', function () { var id = fromHash(); if (id) { show(id); } });
	// Browser meckert über ein Feld in einem anderen Reiter > dahin wechseln
	box.addEventListener('invalid', function (e) { var p = e.target.closest('[data-mc-tab]'); if (p) { show(p.getAttribute('data-mc-tab')); } }, true);
})();
