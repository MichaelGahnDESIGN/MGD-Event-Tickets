/* Standplan im Modal: Menüpunkt #standplan und Links auf den Stadionplan (PDF) */
(function () {
	'use strict';
	var d = document;
	function init() {
		var dlg = d.getElementById('mc-sp-dlg');
		if (!dlg || !dlg.showModal) { return; }
		function open() { if (!dlg.open) { dlg.showModal(); } }
		function close() { if (dlg.open) { dlg.close(); } }
		d.addEventListener('click', function (e) {
			var a = e.target.closest ? e.target.closest('a[href]') : null;
			if (!a || dlg.contains(a) || e.metaKey || e.ctrlKey || e.shiftKey || e.button > 0) { return; }
			var h = a.getAttribute('href') || '';
			if (/#standplan$/.test(h) || /(Stadion|Messe)plan[^/]*\.pdf/i.test(h)) { e.preventDefault(); open(); }
		});
		dlg.querySelector('.mc-sp-x').addEventListener('click', close);
		dlg.addEventListener('click', function (e) { if (e.target === dlg) { close(); } }); // Klick daneben
		if (location.hash === '#standplan') { open(); }
		// alle PDF Links (Standplan, Ticket PDF ...) in neuem Tab
		[].forEach.call(d.querySelectorAll('a[href]'), function (a) {
			if (/\.pdf([?#]|$)/i.test(a.getAttribute('href')) || /mc_ticket_pdf/.test(a.getAttribute('href'))) {
				a.setAttribute('target', '_blank');
				a.setAttribute('rel', 'noopener noreferrer');
			}
		});
	}
	// Fenster steht im Footer erst nach dem Skript, deshalb erst nach dem Laden starten
	if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
