/* Kompakte Programmliste: nur tatsächlich abgeschnittene Texte öffnen die vollständige Beschreibung. */
(function () {
	'use strict';
	document.querySelectorAll('.mc-prog.is-compact').forEach(function (root) {
		var dialog = root.querySelector('.mc-prog-details');
		// Ohne Dialog-Unterstützung bleibt der vollständige Text in der Liste lesbar.
		if (!dialog || typeof dialog.showModal !== 'function') { return; }
		var buttons = Array.from(root.querySelectorAll('.mc-prog-more'));
		var previous = null;
		root.classList.add('has-details');

		function update() {
			buttons.forEach(function (button) {
				var desc = button.previousElementSibling;
				button.hidden = !desc || desc.scrollHeight <= desc.clientHeight + 1;
			});
		}

		function text(row, selector) {
			var element = row.querySelector(selector);
			return element ? element.textContent.trim() : '';
		}

		buttons.forEach(function (button) {
			button.addEventListener('click', function () {
				var row = button.closest('.mc-prog-row');
				var stage = row.closest('.mc-prog-box');
				dialog.querySelector('.mc-prog-details-title').textContent = text(row, '.mc-prog-title');
				dialog.querySelector('.mc-prog-details-meta').textContent = [text(stage, '.mc-prog-head :is(h2,h3,h4)'), text(row, '.mc-prog-time')].filter(Boolean).join(' · ');
				var who = text(row, '.mc-prog-who');
				dialog.querySelector('.mc-prog-details-speaker').textContent = who.replace(/^\(|\)$/g, '');
				dialog.querySelector('.mc-prog-details-text').textContent = text(row, '.mc-prog-desc');
				previous = button;
				dialog.showModal();
				dialog.scrollTop = 0;
			});
		});
		dialog.querySelector('.mc-prog-details-close').addEventListener('click', function () { dialog.close(); });
		dialog.addEventListener('click', function (event) { if (event.target === dialog) { dialog.close(); } });
		dialog.addEventListener('close', function () { if (previous) { previous.focus({preventScroll: true}); previous = null; } });

		update();
		if (document.fonts && document.fonts.ready) { document.fonts.ready.then(update); }
		if (typeof ResizeObserver === 'function') {
			var observer = new ResizeObserver(update);
			root.querySelectorAll('.mc-prog-box').forEach(function (box) { observer.observe(box); });
		} else {
			window.addEventListener('resize', update);
		}
	});
})();
