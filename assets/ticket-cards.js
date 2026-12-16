/* Kasse: Karten pro Ticket, Name + Firma aus den Rechnungsdaten vorbefüllen (bis man selbst tippt) */
(function () {
	'use strict';
	var d = document;
	function val(n) { var e = d.querySelector('[name="' + n + '"]'); return e ? e.value.trim() : ''; }
	function fill() {
		var full = [val('billing_first_name'), val('billing_last_name')].filter(Boolean).join(' ');
		var firma = val('billing_company');
		[].forEach.call(d.querySelectorAll('#mc-ck-cards input[data-mc-company]'), function (i) {
			if (i.getAttribute('data-dirty') !== '1') { i.value = firma; }
		});
		var first = d.querySelector('#mc-ck-cards input[data-mc-name="0"]'); // nur Ticket 1 = Käufer
		if (first && first.getAttribute('data-dirty') !== '1') { first.value = full; }
	}
	d.addEventListener('input', function (e) {
		var t = e.target;
		if (t.closest && t.closest('#mc-ck-cards')) { t.setAttribute('data-dirty', '1'); return; }
		if (/^billing_(first_name|last_name|company)$/.test(t.name || '')) { fill(); }
	});
	// Felder die schon beim Laden einen Wert haben (z. B. nach Fehlermeldung) gelten als selbst getippt
	[].forEach.call(d.querySelectorAll('#mc-ck-cards input[type=text]'), function (i) { if (i.value) { i.setAttribute('data-dirty', '1'); } });
	fill();
})();
