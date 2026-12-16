/* Kasse: vCard Box + Modal für AGB/Datenschutz */
(function () {
	'use strict';

	// vCard Box zeigen wenn QR = vcard
	// Kasse: eigene Felder (aus Rechnungsdaten vorbefüllt, änderbar) | Ticket: die Felder des Tickets wandern in die Box
	var BILL = { name: ['billing_first_name', 'billing_last_name'], company: ['billing_company'], email: ['billing_email'], phone: ['billing_phone'] };
	var TFIELDS = ['[name]', '[company]', '[email]', '[phone]', '[qr_url]'];
	var SHORT = { '[name]': 'Name', '[company]': 'Firma', '[email]': 'E-Mail', '[phone]': 'Telefon', '[qr_url]': 'Website' };

	function bill(f, k) {
		return BILL[k].map(function (n) { var e = f.querySelector('[name="' + n + '"]'); return e ? e.value.trim() : ''; }).filter(Boolean).join(' ');
	}

	function prefill(f, box) {
		Object.keys(BILL).forEach(function (k) {
			var i = box.querySelector('[name="mc_vc_' + k + '"]');
			if (i && i.getAttribute('data-dirty') !== '1') { i.value = bill(f, k); }
		});
	}

	// Feld in eine Box schieben / zurück (Platzhalter merkt die alte Stelle), optional mit kurzem Label
	function park(l, wrap, short) {
		if (!l || l._mcPh) { return; }
		l._mcPh = document.createComment('mc');
		l.parentNode.insertBefore(l._mcPh, l);
		if (short && l.firstChild && l.firstChild.nodeType === 3) { l._mcTxt = l.firstChild.nodeValue; l.firstChild.nodeValue = short; }
		wrap.appendChild(l);
	}
	function unpark(l) {
		if (!l || !l._mcPh) { return; }
		if (l._mcTxt !== undefined && l.firstChild) { l.firstChild.nodeValue = l._mcTxt; l._mcTxt = undefined; }
		l._mcPh.parentNode.insertBefore(l, l._mcPh);
		l._mcPh.remove();
		l._mcPh = null;
	}
	function setBox(scope, kind, on) {
		var box = scope.querySelector('.mc-vcard-box[data-kind="' + kind + '"]');
		if (!box) { return null; }
		box.hidden = !on;
		var ck = box.querySelector('input[type=checkbox]');
		if (ck) { ck.required = on; }
		return box;
	}

	function syncCheckout(sel) {
		var f = sel.closest('form');
		if (!f) { return; }
		var vc = setBox(f, 'vcard', sel.value === 'vcard');
		var ub = setBox(f, 'url', sel.value === 'url');
		var outer = f.querySelector('#mc_qr_url_field');
		if (sel.value === 'url' && ub) {
			park(outer, ub.querySelector('.mc-vcard-fields'));
			var lb = outer && outer.querySelector('label');
			if (lb && lb.firstChild && lb.firstChild.nodeType === 3) { lb.firstChild.nodeValue = 'Website'; }
			if (lb) { Array.prototype.forEach.call(lb.querySelectorAll('.optional'), function (o) { o.hidden = true; }); }
		} else {
			unpark(outer);
			Array.prototype.forEach.call(f.querySelectorAll('#mc_qr_url_field .optional'), function (o) { o.hidden = false; });
		}
		if (outer) { outer.hidden = sel.value === 'vcard' || sel.value === 'none'; } // bei Kein QR-Code gibts keine Website-Abfrage
		var hint = f.querySelector('#mc-badge-fields .mc-a-hint');
		if (hint) { hint.hidden = sel.value === 'none'; }
		if (sel.value === 'vcard' && vc) { prefill(f, vc); }
	}

	function syncTicket(sel) {
		var fs = sel.closest('fieldset.mc-a-ticket, fieldset.mc-ck-card');
		if (!fs) { return; }
		var vc = setBox(fs, 'vcard', sel.value === 'vcard');
		var ub = setBox(fs, 'url', sel.value === 'url');
		TFIELDS.forEach(function (n) {
			var i = fs.querySelector('[name$="' + n + '"]'), l = i && i.closest('label');
			if (sel.value === 'vcard' && vc && (!fs.classList.contains('mc-ck-card') || n === '[phone]' || n === '[qr_url]')) { park(l, vc.querySelector('.mc-vcard-fields'), SHORT[n]); } // Kasse: Name/Firma/E-Mail bleiben oben stehen
			else if (sel.value === 'url' && ub && n === '[qr_url]') { park(l, ub.querySelector('.mc-vcard-fields'), SHORT[n]); }
			else { unpark(l); }
		});
		// Kein QR-Code = keine Zusatzfelder, Erklärtext weg; Stern bei Website nur bei Link
		Array.prototype.forEach.call(fs.querySelectorAll('.mc-a-qrhint'), function (h) { h.hidden = sel.value === 'none'; });
		Array.prototype.forEach.call(fs.querySelectorAll('.mc-ck-star'), function (st) { st.hidden = sel.value !== 'url'; });
	}

	function sync(sel) { (sel.name === 'mc_qr_mode' ? syncCheckout : syncTicket)(sel); }

	var SEL = 'select[name="mc_qr_mode"],select[name$="[qr_mode]"]';
	function syncAll() { Array.prototype.forEach.call(document.querySelectorAll(SEL), sync); }

	document.addEventListener('change', function (e) { if (e.target.matches && e.target.matches(SEL)) { sync(e.target); } });
	document.addEventListener('input', function (e) {
		var t = e.target;
		if (t.name && t.name.indexOf('mc_vc_') === 0) { t.setAttribute('data-dirty', t.value ? '1' : '0'); return; }
		var f = t.closest && t.closest('form.checkout'), sel = f && f.querySelector('select[name="mc_qr_mode"]');
		if (sel && sel.value === 'vcard' && t.name && t.name.indexOf('billing_') === 0) { prefill(f, f.querySelector('.mc-vcard-box')); }
	});
	if (window.jQuery) { window.jQuery(document.body).on('updated_checkout', syncAll); }
	syncAll();

	// Kasse: Firma + Verpflegung von Ticket 1 übernehmen (spart Tipparbeit bei vielen Tickets)
	function addCopy() {
		var cards = document.querySelectorAll('#mc-ck-cards fieldset.mc-ck-card');
		Array.prototype.forEach.call(cards, function (c, i) {
			if (i === 0 || c.querySelector('.mc-ck-copy')) { return; }
			var b = document.createElement('button');
			b.type = 'button'; b.className = 'mc-ck-copy'; b.textContent = 'Firma und Verpflegung von Ticket 1 übernehmen';
			b.addEventListener('click', function () {
				var co = cards[0].querySelector('[name$="[company]"]'), mine = c.querySelector('[name$="[company]"]');
				if (co && mine) { mine.value = co.value; }
				var r = cards[0].querySelector('[name$="[meal]"]:checked');
				if (r) { var t = c.querySelector('[name$="[meal]"][value="' + r.value + '"]'); if (t) { t.checked = true; } }
			});
			var lg = c.querySelector('legend');
			c.insertBefore(b, lg ? lg.nextSibling : c.firstChild);
		});
	}
	addCopy();

	// Modal
	var PATH = /^\/(agb|datenschutz|datenschutzerklaerung|widerruf[a-z-]*|impressum|versandarten)\/?$/i;
	var cache = {}, modal, lastFocus;

	function build() {
		modal = document.createElement('div');
		modal.className = 'mc-modal';
		modal.hidden = true;
		modal.innerHTML = '<div class="mc-modal-win" role="dialog" aria-modal="true" aria-labelledby="mc-modal-t"><div class="mc-modal-head"><h2 id="mc-modal-t"></h2><button type="button" class="mc-modal-x">Schließen</button></div><div class="mc-modal-body" tabindex="0"></div></div>';
		document.body.appendChild(modal);
		modal.addEventListener('click', function (e) { if (e.target === modal || e.target.classList.contains('mc-modal-x')) { close(); } });
		document.addEventListener('keydown', function (e) { if (!modal.hidden && e.key === 'Escape') { close(); } });
	}

	function close() { modal.hidden = true; document.documentElement.style.overflow = ''; if (lastFocus) { lastFocus.focus(); } }

	// nur Text-Inhalt der Seite, ohne Scripte/Formulare/Handler
	function clean(html) {
		var d = new DOMParser().parseFromString(html, 'text/html');
		var src = d.querySelector('#main-content article') || d.querySelector('.entry-content') || d.querySelector('article') || d.querySelector('#main-content') || d.body;
		src.querySelectorAll('script,style,iframe,form,noscript,link,object,embed,header,nav').forEach(function (n) { n.remove(); });
		src.querySelectorAll('*').forEach(function (n) {
			Array.prototype.slice.call(n.attributes).forEach(function (a) {
				if (/^on/i.test(a.name) || (/^(href|src)$/i.test(a.name) && /^\s*javascript:/i.test(a.value))) { n.removeAttribute(a.name); }
			});
		});
		return src.innerHTML;
	}

	function open(a) {
		if (!modal) { build(); }
		lastFocus = a;
		modal.querySelector('h2').textContent = (a.textContent || '').trim() || 'Information';
		var body = modal.querySelector('.mc-modal-body');
		body.textContent = 'Lade …';
		modal.hidden = false;
		document.documentElement.style.overflow = 'hidden';
		modal.querySelector('.mc-modal-x').focus();
		var u = a.href;
		if (cache[u]) { body.innerHTML = cache[u]; return; }
		fetch(u, { credentials: 'same-origin' }).then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.text(); }).then(function (t) {
			cache[u] = clean(t);
			body.innerHTML = cache[u];
			body.scrollTop = 0;
		}).catch(function () { close(); window.open(u, '_blank', 'noopener'); });
	}

	document.addEventListener('click', function (e) {
		if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey) { return; }
		var a = e.target.closest && e.target.closest('a[href]');
		if (!a || a.origin !== location.origin || !PATH.test(a.pathname)) { return; }
		if (!a.closest('form.checkout, .mc-attendees, .mc-vcard-box, .woocommerce-order, .woocommerce-MyAccount-content')) { return; }
		e.preventDefault();
		open(a);
	});
})();
