/* Kasse: bei Fehlern zum obersten Fehler scrollen + rot umrahmen, AGB Haken neben den Unternehmer Haken */
(function ($) {
	'use strict';
	if (!$) { return; }
	var $body = $(document.body);

	// WooCommerce scrollt sonst zum Meldungs-Kasten, das machen wir selber
	$.scroll_to_notices = function () {};

	// AGB Haken direkt vor den Unternehmer Haken (beide beieinander über dem Button)
	// WooCommerce baut den Zahlungsbereich bei Änderungen neu auf, dann wäre der Haken weg > Kopie merken und wieder einsetzen
	var saved = null;
	function snap() {
		var t = document.querySelector('.wc-gzd-checkbox-placeholder-legal');
		if (t) { var c = t.querySelector('input[type=checkbox]'); saved = { html: t.outerHTML, checked: !!(c && c.checked) }; }
	}
	function move() {
		var b = document.getElementById('mc_b2b_field');
		if (!b) { return; }
		var t = document.querySelector('.wc-gzd-checkbox-placeholder-legal');
		if (!t && saved) {
			var d = document.createElement('div');
			d.innerHTML = saved.html;
			t = d.firstElementChild;
			var c = t.querySelector('input[type=checkbox]');
			if (c) { c.checked = saved.checked; }
		}
		if (t && b.previousElementSibling !== t) { b.parentNode.insertBefore(t, b); }
	}
	$body.on('update_checkout', snap);
	$body.on('updated_checkout', function () { move(); snap(); });
	$(snap);

	function sichtbar(e) {
		while (e && e !== document.body && !(e.offsetWidth || e.offsetHeight || e.getClientRects().length)) { e = e.parentElement; }
		return e && e !== document.body ? e : null;
	}

	// Feld zum Fehler finden (data-id = Feldname oder Feld-ID)
	function ziel(id) {
		if (!id) { return null; }
		var e = document.getElementById(id + '_field') || document.getElementById(id) || document.querySelector('[name="' + id.replace(/"/g, '') + '"]');
		if (!e) { return null; }
		var w = e.closest('.form-row, .mc-ck-meal, .mc-ck-qr') || e;
		return sichtbar(w);
	}

	$body.on('checkout_error', function () {
		$('.mc-err').removeClass('mc-err');
		var list = [];
		$('.woocommerce-error li, .woocommerce-NoticeGroup-checkout li').each(function () {
			var t = ziel(this.getAttribute('data-id'));
			if (t && list.indexOf(t) < 0) { list.push(t); }
		});
		if (!list.length) { // keine Zuordnung: zum Meldungs-Kasten
			var n = $('.woocommerce-NoticeGroup-checkout, .woocommerce-error').first();
			if (n.length) { $('html, body').stop().animate({ scrollTop: Math.max(0, n.offset().top - 120) }, 400); }
			return;
		}
		list.forEach(function (t) { t.classList.add('mc-err'); });
		var top = list.reduce(function (a, b) { return a.getBoundingClientRect().top <= b.getBoundingClientRect().top ? a : b; }); // immer der oberste
		$('html, body').stop().animate({ scrollTop: Math.max(0, $(top).offset().top - 130) }, 400);
		var f = top.querySelector('input:not([type=hidden]), select, textarea');
		if (f) { try { f.focus({ preventScroll: true }); } catch (e) { f.focus(); } }
	});

	// Rahmen weg sobald das Feld bearbeitet wird
	$body.on('input change', '.mc-err input, .mc-err select, .mc-err textarea', function () {
		$(this).closest('.mc-err').removeClass('mc-err');
	});
})(window.jQuery);
