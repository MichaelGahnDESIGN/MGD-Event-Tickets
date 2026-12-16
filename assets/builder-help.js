/* Builder-Hilfe: Knopf "Zum Bearbeiten" > Divi speichern > Ladebildschirm > Plugin-Backend im Hauptfenster
   läuft im Builder-iframe (app_window), Ladebildschirm kommt ins Hauptfenster > class-mc-builder-help.php */
(function () {
	'use strict';
	var cfg = window.mcVbHelp || { t: {} }, T = cfg.t || {};
	var HOOK = 'divi.rest.syncToServer.content.change';
	var TIMEOUT = 30000;
	var busy = false, lastBtn = null;

	function topWin() { try { return window.top.document ? window.top : window; } catch (e) { return window; } }

	// Klicks auf unseren Knopf nicht an Divi weitergeben (sonst wählt der das Modul aus)
	function isBtn(e) { return e.target && e.target.closest && e.target.closest('.mc-vb-edit'); }
	['mousedown', 'mouseup', 'pointerup', 'dblclick', 'keydown', 'keyup'].forEach(function (ev) {
		window.addEventListener(ev, function (e) {
			if (!isBtn(e)) { return; }
			if (/^key/.test(ev) && e.key !== 'Enter' && e.key !== ' ') { return; }
			e.stopPropagation(); e.stopImmediatePropagation();
		}, true);
	});
	function fire(e) {
		var b = isBtn(e);
		if (!b) { return; }
		e.preventDefault(); e.stopPropagation(); e.stopImmediatePropagation();
		lastBtn = b;
		go(b.getAttribute('data-mc-url'));
	}
	// Maus: schon beim Drücken, Divi fängt das Loslassen ab (kein click im Builder) - Tastatur kommt als click
	window.addEventListener('pointerdown', function (e) { if (e.button === 0) { fire(e); } else if (isBtn(e)) { e.stopPropagation(); } }, true);
	window.addEventListener('click', fire, true);

	// CSS auch oben rein, für den Ladebildschirm
	function css(doc) {
		if (!cfg.css || doc.getElementById('mc-vb-help-css')) { return; }
		var l = doc.createElement('link');
		l.id = 'mc-vb-help-css'; l.rel = 'stylesheet'; l.href = cfg.css;
		doc.head.appendChild(l);
	}

	function el(doc, tag, cls, txt) {
		var n = doc.createElement(tag);
		if (cls) { n.className = cls; }
		if (txt) { n.textContent = txt; }
		return n;
	}

	// Ladebildschirm bauen
	function overlay() {
		var w = topWin(), doc = w.document;
		css(doc);
		var ov = el(doc, 'div', 'mc-vb-ov');
		ov.setAttribute('role', 'alertdialog');
		ov.setAttribute('aria-modal', 'true');
		ov.setAttribute('aria-labelledby', 'mc-vb-ov-h');
		ov.setAttribute('aria-describedby', 'mc-vb-ov-p');
		var card = el(doc, 'div', 'mc-vb-ov-card');
		card.tabIndex = -1;
		var ico = el(doc, 'span', 'mc-vb-ov-ico', '⌛');
		ico.setAttribute('aria-hidden', 'true');
		var h = el(doc, 'h2', '', T.save || 'Seite wird gespeichert …'); h.id = 'mc-vb-ov-h';
		var p = el(doc, 'p', '', T.go || ''); p.id = 'mc-vb-ov-p'; p.setAttribute('aria-live', 'polite');
		var bar = el(doc, 'div', 'mc-vb-ov-bar'); bar.appendChild(el(doc, 'span'));
		bar.setAttribute('role', 'progressbar'); bar.setAttribute('aria-label', T.title || '');
		var btns = el(doc, 'div', 'mc-vb-ov-btns');
		var again = el(doc, 'button', '', T.again || 'Nochmal'); again.type = 'button';
		var cancel = el(doc, 'button', '', T.cancel || 'Abbrechen'); cancel.type = 'button';
		btns.appendChild(again); btns.appendChild(cancel);
		[ico, h, p, bar, btns].forEach(function (n) { card.appendChild(n); });
		ov.appendChild(card);
		doc.body.appendChild(ov);
		card.focus();
		var o = { ov: ov, h: h, p: p, again: again, cancel: cancel, win: w };
		cancel.addEventListener('click', function () { close(o); });
		again.addEventListener('click', function () { ov.classList.remove('is-err'); o.retry && o.retry(); });
		// Esc + Tab bleibt drin (nur im Fehlerfall gibts Knöpfe)
		ov.addEventListener('keydown', function (e) {
			if (!ov.classList.contains('is-err')) { e.preventDefault(); return; }
			if (e.key === 'Escape') { close(o); }
			if (e.key === 'Tab') {
				e.preventDefault();
				(doc.activeElement === again ? cancel : again).focus();
			}
		});
		return o;
	}

	function close(o) {
		if (o.ov.parentNode) { o.ov.parentNode.removeChild(o.ov); }
		busy = false;
		if (lastBtn) { lastBtn.focus(); }
	}

	function fail(o) {
		o.ov.classList.add('is-err');
		o.h.textContent = T.err || 'Speichern hat nicht geklappt.';
		o.p.textContent = T.errHelp || '';
		o.again.focus();
	}

	// Divi schreibt beim Verlassen eine Browser-Sicherung (sessionStorage) > beim Zurückkommen kommt dann "Browser-Backup wiederherstellen?"
	// ist ja gespeichert, also weg damit und beim pagehide nix neues schreiben lassen
	var BAK = 'divib5-vb-browser-backup';
	function noBackup() {
		try {
			if (window.divi.appUi.clearCurrentBrowserBackupSession) { window.divi.appUi.clearCurrentBrowserBackupSession(); }
			var ss = window.sessionStorage, i;
			for (i = ss.length - 1; i >= 0; i--) { if (String(ss.key(i)).indexOf(BAK) === 0) { ss.removeItem(ss.key(i)); } }
			var P = window.Storage.prototype, set = P.setItem;
			P.setItem = function (k) { if (String(k).indexOf(BAK) === 0) { return; } return set.apply(this, arguments); };
		} catch (e) { /* egal, dann fragt Divi halt */ }
	}

	function leave(o, url, msg) {
		o.h.textContent = msg;
		o.p.textContent = T.go || '';
		setTimeout(function () {
			if (window.divi.appUi.hasUnsavedChanges && window.divi.appUi.hasUnsavedChanges()) { fail(o); return; } // inzwischen was geändert
			noBackup();
			o.win.location.assign(url);
		}, 500);
	}

	// Hauptablauf
	function go(url) {
		if (busy || !url) { return; }
		busy = true;
		var o = overlay();
		var ui = window.divi && window.divi.appUi;
		var hooks = window.vendor && window.vendor.wp && window.vendor.wp.hooks;
		o.retry = run;
		run();

		function run() {
			o.h.textContent = T.save || '';
			o.p.textContent = T.go || '';
			if (!ui || typeof ui.savePageWithCurrentStatus !== 'function') { fail(o); return; }
			var dirty = typeof ui.hasUnsavedChanges === 'function' ? ui.hasUnsavedChanges() : true;
			if (!dirty) { leave(o, url, T.nochg || ''); return; }
			var done = false, t0 = Date.now(), timer, poll;
			function ok() {
				if (done) { return; }
				done = true; stop();
				leave(o, url, T.saved || '');
			}
			function stop() {
				clearTimeout(timer); clearInterval(poll);
				if (hooks) { hooks.removeAction(HOOK, 'mc-vb-help'); }
			}
			if (hooks && hooks.addAction) { hooks.addAction(HOOK, 'mc-vb-help', ok); }
			// ohne Hook: warten bis Divi nix Ungespeichertes mehr hat
			poll = setInterval(function () {
				if (!hooks && Date.now() - t0 > 1500 && !ui.hasUnsavedChanges()) { ok(); }
			}, 500);
			timer = setTimeout(function () { if (!done) { done = true; stop(); fail(o); } }, TIMEOUT);
			try { ui.savePageWithCurrentStatus(); } catch (e) { done = true; stop(); fail(o); }
		}
	}
}());
