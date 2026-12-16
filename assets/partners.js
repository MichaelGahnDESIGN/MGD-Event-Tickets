/* Partner Logos: Leerraum im Bild wegrechnen und alle ähnlich groß darstellen */
(function () {
	'use strict';
	var d = document;
	var AREA = 0.42; // so viel von der Kachel darf ein quadratisches Logo füllen (Fläche)

	// sichtbaren Bereich (nicht transparent, nicht weiß) als Anteile 0..1 messen
	function measure(img) {
		var nw = img.naturalWidth || 0, nh = img.naturalHeight || 0;
		if (!nw || !nh) { return null; }
		var ar = nw / nh, S = 240;
		var cw = ar >= 1 ? S : Math.max(1, Math.round(S * ar)), ch = ar >= 1 ? Math.max(1, Math.round(S / ar)) : S;
		var c = d.createElement('canvas');
		c.width = cw; c.height = ch;
		var x = c.getContext('2d', { willReadFrequently: true });
		var data;
		try { x.drawImage(img, 0, 0, cw, ch); data = x.getImageData(0, 0, cw, ch).data; } catch (e) { return null; }
		var l = cw, t = ch, r = -1, b = -1;
		for (var py = 0; py < ch; py++) {
			for (var px = 0; px < cw; px++) {
				var i = (py * cw + px) * 4;
				if (data[i + 3] > 24 && (data[i] < 246 || data[i + 1] < 246 || data[i + 2] < 246)) {
					if (px < l) { l = px; } if (px > r) { r = px; } if (py < t) { t = py; } if (py > b) { b = py; }
				}
			}
		}
		if (r < 0) { return null; }
		return { l: l / cw, t: t / ch, r: (r + 1) / cw, b: (b + 1) / ch, ar: ar };
	}

	// Reserve für SVG: Safari (und Co.) verweigert manchmal das Messen am Original > SVG-Text holen, als data-Adresse laden und dort messen
	function measureSvg(url) {
		return fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) {
			return new Promise(function (ok) {
				var im = new Image();
				im.onload = function () { ok(measure(im)); };
				im.onerror = function () { ok(null); };
				im.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(t);
			});
		});
	}

	function place(box, img, m) {
		var W = box.clientWidth, H = box.clientHeight;
		if (!W || !H) { return; }
		var cw = (m.r - m.l) * m.ar, ch = (m.b - m.t); // sichtbarer Bereich, Bildhöhe = 1
		var fit = Math.min(W / cw, H / ch);
		var s = Math.min(fit, Math.sqrt(AREA * W * H / (cw * ch)) * 1.6); // Breite Logos bis zur Kachel, Quadrate nicht aufblasen
		s = Math.min(s, fit);
		s = s * (parseFloat(box.getAttribute('data-scale')) || 100) / 100; // Skalierung pro Logo (mehr Rand)
		if (!/\.svg(\?|$)/i.test(img.currentSrc || img.src)) { s = Math.min(s, 2.2 * img.naturalHeight); } // Pixelbilder nicht zu stark vergrößern
		var iw = m.ar * s, ih = s;
		img.style.cssText = 'position:absolute;max-width:none;width:' + iw.toFixed(1) + 'px;height:' + ih.toFixed(1) + 'px;left:' + (-m.l * iw + (W - cw * s) / 2).toFixed(1) + 'px;top:' + (-m.t * ih + (H - ch * s) / 2).toFixed(1) + 'px';
		box.classList.add('is-fit');
	}

	function run(img) {
		var box = img.closest('.mc-pt-box');
		if (!box) { return; }
		var go = function () {
			var m = img._mcm || (img._mcm = measure(img));
			if (m) { place(box, img, m); return; }
			if (/\.svg(\?|$)/i.test(img.currentSrc || img.src)) {
				measureSvg(img.currentSrc || img.src).then(function (mm) { if (mm) { img._mcm = mm; place(box, img, mm); } }).catch(function () {});
			}
		};
		if (img.complete && img.naturalWidth) { go(); } else { img.addEventListener('load', go, { once: true }); }
		if (window.ResizeObserver && !box._mcro) {
			box._mcro = new ResizeObserver(function () { if (img._mcm) { place(box, img, img._mcm); } });
			box._mcro.observe(box);
		}
	}

	[].forEach.call(d.querySelectorAll('.mc-pt-box img'), run);
	window.mcPtRun = run; // fürs Backend (Vorschau)
	window.mcPtPlace = function (box) { var i = box.querySelector('img'); if (i && i._mcm) { place(box, i, i._mcm); } };
})();
/* Filter Alle / Aussteller / Rollup */
(function () {
	'use strict';
	document.addEventListener('click', function (e) {
		var b = e.target.closest ? e.target.closest('.mc-pt-filter button') : null;
		if (!b) { return; }
		var bar = b.parentNode, f = b.getAttribute('data-f');
		[].forEach.call(bar.querySelectorAll('button'), function (x) { var on = x === b; x.classList.toggle('is-on', on); x.setAttribute('aria-pressed', on ? 'true' : 'false'); });
		var scope = bar.closest('.mc-pt') || bar.parentNode;
		[].forEach.call(scope.querySelectorAll('.mc-pt-tile'), function (t) { t.hidden = !(f === 'all' || t.getAttribute('data-tier') === f); });
		// Überschriften leerer Gruppen ausblenden
		[].forEach.call(scope.querySelectorAll('.mc-pt-grid'), function (g) {
			var h = g.previousElementSibling;
			if (h && h.classList.contains('mc-pt-title')) { h.hidden = !g.querySelector('.mc-pt-tile:not([hidden])'); }
		});
	});
})();
