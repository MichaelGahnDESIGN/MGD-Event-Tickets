/* Partner Backend: Logo wählen, entfernen, Vorschau mit Regler */
(function () {
	'use strict';
	var d = document;
	var img = d.getElementById('mc-logo-prev'), box = d.getElementById('mc-pv-box');
	var idf = d.getElementById('mc-logo-id'), rg = d.getElementById('mc-pv-scale'), out = d.getElementById('mc-pv-out');
	if (!img || !box) { return; }

	// Regler > Vorschau sofort neu setzen
	function scl() {
		box.setAttribute('data-scale', rg.value);
		out.textContent = rg.value + ' %';
		if (window.mcPtPlace) { window.mcPtPlace(box); }
	}
	if (rg) { rg.addEventListener('input', scl); }

	// neues Bild in Vorschau
	function show(url) {
		img._mcm = null; // neu messen
		img.style.cssText = '';
		box.classList.remove('is-fit');
		img.hidden = !url;
		if (url) { img.src = url; if (window.mcPtRun) { window.mcPtRun(img); } }
	}

	var pick = d.getElementById('mc-pick-logo'), clr = d.getElementById('mc-clear-logo'), urlf = d.getElementById('mc-logo-url'), frame;
	// Knopf-Texte: ersetzen wenn schon ein Logo da ist, Entfernen nur dann sichtbar
	function labels(has) {
		if (pick) { pick.textContent = has ? pick.getAttribute('data-replace') : pick.getAttribute('data-new'); }
		if (clr) { clr.hidden = !has; }
	}
	if (pick) {
		pick.addEventListener('click', function (e) {
			e.preventDefault();
			if (!window.wp || !wp.media) { return; }
			if (!frame) {
				frame = wp.media({ title: 'Logo wählen', button: { text: 'Dieses Logo nehmen' }, library: { type: 'image/svg+xml' }, multiple: false });
				frame.on('select', function () {
					var a = frame.state().get('selection').first().toJSON();
					if (a.mime !== 'image/svg+xml') { window.alert('Aussteller-Logos bitte nur als SVG.'); return; } // auch frisch hochgeladenes
					idf.value = a.id;
					if (urlf) { urlf.value = ''; } // alte Adresse weg, sonst bleibt sie als Reserve stehen
					show(a.url);
					labels(true);
				});
			}
			frame.open();
		});
	}
	if (clr) {
		clr.addEventListener('click', function (e) {
			e.preventDefault();
			function weg() { idf.value = 0; if (urlf) { urlf.value = ''; } show(''); labels(false); }
			// erst im Modal bestätigen (admin-dialog.js), sonst direkt
			if (window.mcConfirm) { window.mcConfirm({ title: 'Logo entfernen?', text: 'Das Logo wird aus diesem Partner entfernt. Das Bild in der Mediathek bleibt erhalten. Gelöscht wird erst beim Speichern.', ok: 'Ja, entfernen', go: weg }); } else { weg(); }
		});
	}
})();
