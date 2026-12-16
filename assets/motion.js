/* Scroll-Animationen: Einblenden, Fortschrittsbalken, Footer-Link aktiv */
(function () {
	'use strict';
	var d = document, root = d.documentElement, rm = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
	if (/[?&]et_fb=/.test(location.search) || d.body.classList.contains('et-fb')) { return; }
	root.classList.add('mc-js');

	// Warenkorb voll = Klasse am body, Header-Icon leuchtet (Cookie von WooCommerce)
	function cartFull() { d.body.classList.toggle('mc-cart-full', /(?:^|;\s*)woocommerce_items_in_cart=[1-9]/.test(d.cookie)); cartCount(); }

	// Anzahl am Warenkorb Button (kleiner Kreis), Zahl kommt aus der WooCommerce Store API
	function cartBadge(n) {
		var b = d.querySelector('.et_pb_menu__cart-button');
		if (!b) { return; }
		var s = b.querySelector('.mc-cart-badge');
		if (!(n > 0)) { if (s) { s.remove(); } b.removeAttribute('aria-label'); return; }
		if (!s) { s = d.createElement('span'); s.className = 'mc-cart-badge'; s.setAttribute('aria-hidden', 'true'); b.appendChild(s); }
		s.textContent = n > 99 ? '99+' : String(n);
		b.setAttribute('aria-label', 'Warenkorb, ' + n + (n === 1 ? ' Ticket' : ' Tickets'));
	}
	function cartCount() {
		if (!/(?:^|;\s*)woocommerce_items_in_cart=[1-9]/.test(d.cookie) || !window.fetch) { cartBadge(0); return; }
		fetch('/wp-json/wc/store/v1/cart', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
			.then(function (r) { return r.ok ? r.json() : null; })
			.then(function (c) { if (c && typeof c.items_count === 'number') { cartBadge(c.items_count); } })
			.catch(function () {});
	}
	window.mcCartRefresh = cartFull;
	cartFull();
	if (window.jQuery) { window.jQuery(d.body).on('added_to_cart removed_from_cart updated_cart_totals wc_fragments_refreshed wc_fragments_loaded', function () { setTimeout(cartFull, 150); }); }

	// Ticket-Icon an Buttons, als Span weil Divi ::before selbst nutzt
	[].forEach.call(d.querySelectorAll('a.et_pb_button, .mc-tk-btn:not(.mc-tk-off), .single_add_to_cart_button'), function (b) {
		if (b.querySelector('.mc-ico')) { return; }
		if (b.matches('a.et_pb_button') && !/ticket/i.test(b.textContent)) { return; }
		var i = d.createElement('span'); i.className = 'mc-ico'; i.setAttribute('aria-hidden', 'true'); b.insertBefore(i, b.firstChild);
	});

	// Footer Link aktuelle Seite
	[].forEach.call(d.querySelectorAll('.et-l--footer a[href]'), function (a) {
		try { if (a.pathname.replace(/\/$/, '') === location.pathname.replace(/\/$/, '') && a.hash === '') { a.classList.add('mc-current'); } } catch (e) {}
	});

	// Fortschrittsbalken
	var bar = d.createElement('div'); bar.id = 'mc-progress'; d.body.appendChild(bar);
	var tick = false;
	function prog() {
		var h = root.scrollHeight - innerHeight;
		bar.style.transform = 'scaleX(' + (h > 0 ? Math.min(1, scrollY / h) : 0) + ')';
		tick = false;
	}
	addEventListener('scroll', function () { if (!tick) { tick = true; requestAnimationFrame(prog); } }, { passive: true });
	prog();

	if (rm || !('IntersectionObserver' in window)) { root.classList.remove('mc-js'); return; }

	// Was einblenden - Warenkorb/Kasse/Konto bleiben ruhig (Formulare)
	var calm = /woocommerce-(cart|checkout|account)/.test(d.body.className);
	if (calm) { return; }
	var sel = [
		'.et-l--post .et_pb_section:not(.et_pb_section_0) .et_pb_module:not(.et_pb_menu):not(.et_pb_countdown_timer)',
		'.mc-usp .et_pb_icon_list_item', '.mc-vorteil', '.mc-pt-tile', '.mc-tk-card',
		'.woocommerce ul.products li.product', '.single-product .product .summary',
		'.mc-prog-row'
	].join(',');
	var skip = '.et_pb_tabs_controls,.et_pb_tab,.et_pb_toggle_content,.et_pb_slider,.swiper,.et_pb_menu,.et-l--header,.et-l--footer,[data-animation-style],.et_animated';
	var io = new IntersectionObserver(function (es) {
		es.forEach(function (e) {
			if (e.isIntersecting) { e.target.classList.add('mc-in'); io.unobserve(e.target); }
		});
	}, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });

	var nodes = [].filter.call(d.querySelectorAll(sel), function (el) {
		// nur sichtbare, versteckte Tabs nie anfassen
		if (el.closest(skip) && !el.matches('.mc-pt-tile,.mc-vorteil')) { return false; }
		if (!el.getClientRects().length) { return false; }
		return true;
	});
	nodes.forEach(function (el) {
		var p = el.parentElement, i = 0, s = el;
		while ((s = s.previousElementSibling)) { if (s.classList && s.classList.contains('mc-rv')) { i++; } }
		el.style.setProperty('--mc-d', Math.min(i, 8) * 70 + 'ms');
		el.classList.add('mc-rv');
		if (el.matches('.mc-pt-tile,.et_pb_image')) { el.classList.add('mc-zoom'); }
		io.observe(el);
	});
	// nach Scrollen Rest einblenden (schnelles Scrollen)
	var idle;
	addEventListener('scroll', function () {
		clearTimeout(idle);
		idle = setTimeout(function () {
			[].forEach.call(d.querySelectorAll('.mc-rv:not(.mc-in)'), function (el) {
				var r = el.getBoundingClientRect();
				if (r.top < innerHeight * 0.96 && r.bottom > 0) { el.classList.add('mc-in'); io.unobserve(el); }
			});
		}, 160);
	}, { passive: true });
	// Sicherheitsnetz nach 4s, falls was nicht auslöst
	setTimeout(function () { [].forEach.call(d.querySelectorAll('.mc-rv:not(.mc-in)'), function (el) { var r = el.getBoundingClientRect(); if (r.top < innerHeight) { el.classList.add('mc-in'); } }); }, 4000);
})();
