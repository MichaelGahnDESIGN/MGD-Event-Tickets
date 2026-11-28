/* Ticket in den Warenkorb ohne Seitensprung + sichtbare Meldung (Toast) */
(function () {
	'use strict';
	var d = document;
	if (/[?&]et_fb=/.test(location.search) || d.body.classList.contains('et-fb')) { return; }
	var timer = 0;

	// Meldung unten mittig, Link zum Warenkorb
	function toast(ok) {
		var t = d.getElementById('mc-toast');
		if (!t) {
			t = d.createElement('div');
			t.id = 'mc-toast';
			t.setAttribute('role', 'status');
			t.setAttribute('aria-live', 'polite');
			d.body.appendChild(t);
		}
		var cart = d.querySelector('.et_pb_menu__cart-button');
		var href = cart && cart.getAttribute('href') ? cart.getAttribute('href') : '/warenkorb/';
		t.className = ok ? 'mc-toast-ok' : 'mc-toast-err';
		t.textContent = '';
		var s = d.createElement('span');
		s.textContent = ok ? 'Ticket wurde in den Warenkorb gelegt' : 'Das hat leider nicht geklappt. Bitte nochmal versuchen.';
		t.appendChild(s);
		if (ok) {
			var a = d.createElement('a');
			a.href = href;
			a.textContent = 'Zum Warenkorb';
			t.appendChild(a);
		}
		void t.offsetWidth; // Animation neu starten
		t.classList.add('is-on');
		clearTimeout(timer);
		timer = setTimeout(function () { t.classList.remove('is-on'); }, 7000);
	}

	d.addEventListener('click', function (e) {
		var b = e.target.closest ? e.target.closest('a.mc-tk-btn[href*="add-to-cart="]') : null;
		if (!b || e.metaKey || e.ctrlKey || e.shiftKey || e.button > 0 || !window.fetch) { return; }
		e.preventDefault();
		if (b.getAttribute('aria-busy') === 'true') { return; }
		b.setAttribute('aria-busy', 'true');
		// WooCommerce Ajax: meldet Fehler (Verkauf zu, kein Bestand) mit error:true
		var pid = (b.href.match(/[?&]add-to-cart=(\d+)/) || [])[1];
		var fd = new FormData();
		fd.append('product_id', pid || '0');
		fd.append('quantity', '1');
		fetch((window.wc_add_to_cart_params && window.wc_add_to_cart_params.wc_ajax_url ? window.wc_add_to_cart_params.wc_ajax_url.replace('%%endpoint%%', 'add_to_cart') : '/?wc-ajax=add_to_cart'), { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) {
				if (!r.ok) { throw new Error('http ' + r.status); }
				return r.json();
			})
			.then(function (j) {
				if (!j || j.error) { throw new Error('wc'); }
				toast(true);
				if (window.jQuery) { window.jQuery(d.body).trigger('wc_fragment_refresh'); }
				setTimeout(function () { if (window.mcCartRefresh) { window.mcCartRefresh(); } }, 200);
			})
			.catch(function () { location.href = b.href; }) // Notlösung: normaler Link
			.then(function () { b.removeAttribute('aria-busy'); });
	});
})();
