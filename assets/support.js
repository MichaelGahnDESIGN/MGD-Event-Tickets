/* Support Modal - Nonce erst beim Öffnen holen, Senden per fetch */
(function () {
	'use strict';
	var btn = document.getElementById('mc-sup-open'), m = document.getElementById('mc-sup-modal');
	if (!btn || !m || !window.MC_SUP) { return; }
	document.body.appendChild(m); /* aus dem Footer raus, sonst Probleme mit fixed */
	var f = document.getElementById('mc-sup-form'), msg = document.getElementById('mc-sup-msg'), nonce = '', last = null;
	function say(t, ok) { msg.textContent = t; msg.hidden = !t; msg.className = 'mc-sup-msg' + (ok ? ' is-ok' : ''); }
	function open() {
		last = document.activeElement; say('');
		f.elements.seite.value = window.location.href.split('#')[0];
		m.hidden = false; document.documentElement.style.overflow = 'hidden';
		fetch(MC_SUP.ajax + '?action=mc_support_nonce', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) { nonce = (j && j.data && j.data.n) || ''; }).catch(function () {});
		setTimeout(function () { f.elements.name.focus(); }, 30);
	}
	function close() { m.hidden = true; document.documentElement.style.overflow = ''; if (last && last.focus) { last.focus(); } }
	btn.addEventListener('click', open);
	document.getElementById('mc-sup-close').addEventListener('click', close);
	m.addEventListener('click', function (e) { if (e.target === m) { close(); } });
	document.addEventListener('keydown', function (e) {
		if (m.hidden) { return; }
		if (e.key === 'Escape') { close(); return; }
		// Fokus Falle: Tab bleibt im Fenster
		if (e.key === 'Tab') {
			var els = [].filter.call(m.querySelectorAll('a[href],button:not([disabled]),input:not([type=hidden]):not([tabindex="-1"]),textarea,select'), function (x) { return x.offsetParent !== null; });
			if (!els.length) { return; }
			var first = els[0], lastEl = els[els.length - 1];
			if (e.shiftKey && (document.activeElement === first || !m.contains(document.activeElement))) { e.preventDefault(); lastEl.focus(); }
			else if (!e.shiftKey && (document.activeElement === lastEl || !m.contains(document.activeElement))) { e.preventDefault(); first.focus(); }
		}
	});
	f.addEventListener('submit', function (e) {
		e.preventDefault();
		if (!f.checkValidity()) { f.reportValidity(); return; }
		var b = f.querySelector('.mc-sup-send'), d = new FormData(f);
		d.append('action', 'mc_support_send'); d.append('n', nonce);
		b.disabled = true; say('');
		fetch(MC_SUP.ajax, { method: 'POST', body: d, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
			var t = (j && j.data && j.data.m) || '';
			if (j && j.success) { say(t, true); f.reset(); setTimeout(close, 3500); } else { say(t || 'Das hat leider nicht geklappt. Bitte noch mal versuchen.'); }
		}).catch(function () { say('Keine Verbindung. Bitte noch mal versuchen.'); }).then(function () { b.disabled = false; });
	});
}());
