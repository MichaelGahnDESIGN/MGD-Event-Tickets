/* Programm Tabs, Klick + Pfeile */
(function () {
	'use strict';
	document.querySelectorAll('.mc-prog.is-tabs').forEach(function (root) {
		var tabs = [].slice.call(root.querySelectorAll('[role=tab]')), panels = [].slice.call(root.querySelectorAll('[role=tabpanel]'));
		function show(i, focus) {
			tabs.forEach(function (t, k) { t.setAttribute('aria-selected', k === i ? 'true' : 'false'); t.tabIndex = k === i ? 0 : -1; });
			panels.forEach(function (p, k) { p.hidden = k !== i; });
			if (focus) { tabs[i].focus(); }
		}
		tabs.forEach(function (t, i) {
			t.addEventListener('click', function () { show(i, false); });
			t.addEventListener('keydown', function (e) {
				if (e.key === 'ArrowRight') { show((i + 1) % tabs.length, true); e.preventDefault(); }
				if (e.key === 'ArrowLeft') { show((i + tabs.length - 1) % tabs.length, true); e.preventDefault(); }
			});
		});
	});
})();
