/* Barrierefreiheit: Mobile Menü als Button, rosa Text auf dunkel heller */
(function () {
	'use strict';
	function ready(f) { if (document.readyState !== 'loading') { f(); } else { document.addEventListener('DOMContentLoaded', f); } }

	// Divi Burger = span ohne Rolle > echter Button
	function burger() {
		[].forEach.call(document.querySelectorAll('.mobile_menu_bar'), function (b) {
			if (b.getAttribute('role')) { return; }
			b.setAttribute('role', 'button');
			b.setAttribute('tabindex', '0');
			b.setAttribute('aria-label', 'Menü');
			b.setAttribute('aria-expanded', 'false');
			var nav = b.closest('.mobile_nav');
			function sync() { b.setAttribute('aria-expanded', nav && nav.classList.contains('opened') ? 'true' : 'false'); }
			b.addEventListener('keydown', function (e) {
				if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); b.click(); setTimeout(sync, 60); }
			});
			b.addEventListener('click', function () { setTimeout(sync, 60); });
			if (nav && window.MutationObserver) { new MutationObserver(sync).observe(nav, { attributes: true, attributeFilter: ['class'] }); }
		});
	}

	// Luminanz 0..1 aus rgb()
	function lum(c) {
		var m = c.match(/[\d.]+/g); if (!m) { return 1; }
		var v = m.slice(0, 3).map(function (x) { x = x / 255; return x <= 0.03928 ? x / 12.92 : Math.pow((x + 0.055) / 1.055, 2.4); });
		return 0.2126 * v[0] + 0.7152 * v[1] + 0.0722 * v[2];
	}
	function bgOf(el) {
		for (var e = el; e && e.nodeType === 1; e = e.parentElement) {
			var c = getComputedStyle(e).backgroundColor;
			if (c && c !== 'transparent' && !/rgba\(\s*\d+,\s*\d+,\s*\d+,\s*0\s*\)/.test(c)) { return c; }
		}
		return 'rgb(18,17,29)'; // Seite ist dunkel
	}
	// Rosa #D9076D auf dunklem Grund hat nur 3,7:1 > #FF5C9E
	function pink() {
		[].forEach.call(document.querySelectorAll('body *'), function (e) {
			if (e.children.length || !e.textContent.trim() || e.closest('.mgd-notification-center, mgd-barrierefrei')) { return; }
			if (getComputedStyle(e).color !== 'rgb(217, 7, 109)') { return; }
			if (lum(bgOf(e)) < 0.2) { e.style.setProperty('color', 'var(--mc-primary-light,#FF5C9E)', 'important'); }
		});
	}

	// Formular Fehlermeldung (role=alert) mit leeren Pflichtfeldern verbinden (aria-invalid + aria-describedby)
	function formErrors() {
		[].forEach.call(document.querySelectorAll('.mc-pf-err[role=alert]'), function (er, i) {
			var f = er.closest('form') || (er.parentElement && er.parentElement.querySelector('form'));
			if (!f) { return; }
			if (!er.id) { er.id = 'mc-a11y-err-' + i; }
			[].forEach.call(f.querySelectorAll('input[required],textarea[required],select[required]'), function (x) {
				var bad = x.type === 'checkbox' ? !x.checked : !x.value.trim() || (x.type === 'email' && !x.checkValidity());
				if (bad) { x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', er.id); }
			});
		});
	}

	ready(function () { burger(); formErrors(); setTimeout(pink, 300); setTimeout(pink, 1800); });
}());
