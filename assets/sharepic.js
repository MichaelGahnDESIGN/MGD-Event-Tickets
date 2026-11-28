/* SharePic Generator - läuft komplett im Browser, kein Upload */
(function () {
	'use strict';
	// Farbe aus CSS-Variable (--mc-...), sonst alter Wert
	function mcC(n, f) {
		var v = getComputedStyle(document.documentElement).getPropertyValue('--mc-' + n).trim();
		return v || f;
	}
	var W = 1080, H = 1350, MAXSRC = 2400, MAXMB = 25;

	document.querySelectorAll('.mc-sp').forEach(init);

	function init(root) {
		var $ = function (s) { return root.querySelector(s); };
		var cv = $('.mc-sp-canvas'), ctx = cv.getContext('2d');
		var fileIn = $('.mc-sp-file'), drop = $('.mc-sp-drop'), ctrl = $('.mc-sp-ctrl'), zoomEl = $('.mc-sp-zoom');
		var dl = $('.mc-sp-dl'), shareBtn = $('.mc-sp-share'), again = $('.mc-sp-again'), msg = $('.mc-sp-msg');
		var copyBtn = $('.mc-sp-copy'), textEl = $('.mc-sp-text');
		var frame = null, hole = { cx: 552, cy: 661, r: 450 }; // Fallback, wird aus Rahmen gemessen
		var src = null, zoom = 1, ox = 0, oy = 0;

		function say(t, bad) { msg.textContent = t || ''; msg.classList.toggle('is-bad', !!bad); }

		// Loch im Rahmen messen (transparente Mitte), neuer Rahmen geht dann ohne Zahlen
		function measure(img) {
			try {
				var c = document.createElement('canvas'); c.width = W; c.height = H;
				var x = c.getContext('2d'); x.drawImage(img, 0, 0, W, H);
				var d = x.getImageData(0, 0, W, H).data;
				var start = -1, i, px;
				for (i = 0; i < W / 2; i++) { // von Mitte nach aussen
					px = (Math.round(H * 0.48) * W + Math.round(W / 2) + i) * 4 + 3;
					if (d[px] < 128) { start = px >> 2; break; }
				}
				if (start < 0) { return; }
				var seen = new Uint8Array(W * H), st = [start], p, q, qx, minx = W, maxx = 0, miny = H, maxy = 0, n = 0;
				seen[start] = 1;
				while (st.length) {
					p = st.pop(); n++;
					var xx = p % W, yy = (p / W) | 0;
					if (xx < minx) { minx = xx; } if (xx > maxx) { maxx = xx; }
					if (yy < miny) { miny = yy; } if (yy > maxy) { maxy = yy; }
					var nb = [xx > 0 ? p - 1 : -1, xx < W - 1 ? p + 1 : -1, p - W, p + W];
					for (i = 0; i < 4; i++) {
						q = nb[i];
						if (q >= 0 && q < W * H && !seen[q] && d[q * 4 + 3] < 128) { seen[q] = 1; st.push(q); }
					}
				}
				if (n < 20000) { return; } // zu klein > unsicher
				hole = { cx: (minx + maxx) / 2, cy: (miny + maxy) / 2, r: Math.max(maxx - minx, maxy - miny) / 2 + 4 };
			} catch (e) { /* Fallback bleibt */ }
		}

		// Foto muss Kreis immer füllen
		function dims() {
			var min = hole.r * 2 * zoom, ar = src.width / src.height;
			return ar >= 1 ? { w: min * ar, h: min } : { w: min, h: min / ar };
		}
		function clamp() {
			var d = dims(), mx = Math.max(0, d.w / 2 - hole.r), my = Math.max(0, d.h / 2 - hole.r);
			ox = Math.min(mx, Math.max(-mx, ox));
			oy = Math.min(my, Math.max(-my, oy));
		}

		// Platzhalter ohne Foto
		function placeholder() {
			var g = ctx.createLinearGradient(0, hole.cy - hole.r, 0, hole.cy + hole.r);
			g.addColorStop(0, mcC('dark-2', '#2a0e46')); g.addColorStop(1, mcC('dark', '#12111d'));
			ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
			ctx.fillStyle = 'rgba(255,255,255,.16)'; // Silhouette
			ctx.beginPath(); ctx.arc(hole.cx, hole.cy - hole.r * 0.2, hole.r * 0.26, 0, Math.PI * 2); ctx.fill();
			ctx.beginPath(); ctx.ellipse(hole.cx, hole.cy + hole.r * 0.82, hole.r * 0.5, hole.r * 0.42, 0, 0, Math.PI * 2); ctx.fill();
		}

		// alles zeichnen
		function draw() {
			ctx.clearRect(0, 0, W, H);
			if (src) {
				var d = dims();
				ctx.save();
				ctx.beginPath(); ctx.arc(hole.cx, hole.cy, hole.r, 0, Math.PI * 2); ctx.clip();
				ctx.fillStyle = mcC('dark', '#12111d'); ctx.fillRect(0, 0, W, H);
				ctx.drawImage(src, hole.cx - d.w / 2 + ox, hole.cy - d.h / 2 + oy, d.w, d.h);
				ctx.restore();
			} else {
				placeholder();
			}
			if (frame) { ctx.drawImage(frame, 0, 0, W, H); }
		}

		// Rahmen laden
		var fi = new Image();
		fi.onload = function () { frame = fi; measure(fi); draw(); };
		fi.onerror = function () { say('Der Rahmen konnte nicht geladen werden. Bitte Seite neu laden.', true); };
		fi.src = root.getAttribute('data-frame');
		draw();

		// Foto laden, auf max 2400px verkleinert (Speicher)
		function load(file) {
			say('');
			if (!file) { return; }
			if (!/^image\/(jpeg|png|webp|gif)$/.test(file.type)) {
				say('Bitte ein Foto als JPG, PNG oder WebP nehmen. (iPhone: Einstellungen > Kamera > Formate > "Maximale Kompatibilität")', true); return;
			}
			if (file.size > MAXMB * 1048576) { say('Das Foto ist größer als ' + MAXMB + ' MB. Bitte ein kleineres nehmen.', true); return; }
			var url = URL.createObjectURL(file), im = new Image();
			im.onload = function () {
				var k = Math.min(1, MAXSRC / Math.max(im.naturalWidth, im.naturalHeight));
				var c = document.createElement('canvas');
				c.width = Math.max(1, Math.round(im.naturalWidth * k)); c.height = Math.max(1, Math.round(im.naturalHeight * k));
				c.getContext('2d').drawImage(im, 0, 0, c.width, c.height);
				URL.revokeObjectURL(url);
				src = c; zoom = 1; ox = 0; oy = 0; zoomEl.value = 100;
				ctrl.hidden = false; drop.classList.add('has-image'); dl.disabled = false; cv.classList.add('is-live');
				draw();
				say('Foto geladen. Ziehe es an die richtige Stelle.');
			};
			im.onerror = function () { URL.revokeObjectURL(url); say('Dieses Foto konnte nicht gelesen werden. Bitte ein anderes versuchen.', true); };
			im.src = url;
		}

		fileIn.addEventListener('change', function () { load(fileIn.files && fileIn.files[0]); fileIn.value = ''; });
		['dragenter', 'dragover'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('is-over'); }); });
		['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('is-over'); }); });
		drop.addEventListener('drop', function (e) { load(e.dataTransfer && e.dataTransfer.files[0]); });
		again.addEventListener('click', function () { fileIn.click(); });

		// Zoom Regler
		function setZoom(z) { zoom = Math.min(3, Math.max(1, z)); zoomEl.value = Math.round(zoom * 100); clamp(); draw(); }
		zoomEl.addEventListener('input', function () { setZoom(zoomEl.value / 100); });

		// Drag Maus/Finger, 2 Finger = Zoom
		var ptr = {}, last = 0;
		function scale() { return cv.getBoundingClientRect().width / W; }
		cv.addEventListener('pointerdown', function (e) {
			if (!src) { return; }
			cv.setPointerCapture(e.pointerId); ptr[e.pointerId] = { x: e.clientX, y: e.clientY }; last = 0;
		});
		cv.addEventListener('pointermove', function (e) {
			if (!ptr[e.pointerId]) { return; }
			var ids = Object.keys(ptr), s = scale(), p = ptr[e.pointerId];
			if (ids.length === 2) {
				ptr[e.pointerId] = { x: e.clientX, y: e.clientY };
				var a = ptr[ids[0]], b = ptr[ids[1]], dist = Math.hypot(a.x - b.x, a.y - b.y);
				if (last) { setZoom(zoom * dist / last); }
				last = dist; return;
			}
			ox += (e.clientX - p.x) / s; oy += (e.clientY - p.y) / s;
			ptr[e.pointerId] = { x: e.clientX, y: e.clientY };
			clamp(); draw();
		});
		function up(e) { delete ptr[e.pointerId]; last = 0; }
		cv.addEventListener('pointerup', up); cv.addEventListener('pointercancel', up);
		// Strg/Cmd + Mausrad zoomt, normales Scrollen bleibt frei
		cv.addEventListener('wheel', function (e) {
			if (!src || !(e.ctrlKey || e.metaKey)) { return; }
			e.preventDefault(); setZoom(zoom * (e.deltaY < 0 ? 1.06 : 0.94));
		}, { passive: false });
		// Tastatur Pfeile + / -
		cv.addEventListener('keydown', function (e) {
			if (!src) { return; }
			var st = 20, k = e.key, used = true;
			if (k === 'ArrowLeft') { ox -= st; } else if (k === 'ArrowRight') { ox += st; }
			else if (k === 'ArrowUp') { oy -= st; } else if (k === 'ArrowDown') { oy += st; }
			else if (k === '+' || k === '=') { setZoom(zoom * 1.08); return e.preventDefault(); }
			else if (k === '-') { setZoom(zoom / 1.08); return e.preventDefault(); }
			else { used = false; }
			if (used) { e.preventDefault(); clamp(); draw(); }
		});

		// Download PNG
		function blob(cb) { cv.toBlob(cb, 'image/png'); }
		dl.addEventListener('click', function () {
			if (!src) { return; }
			blob(function (b) {
				if (!b) { say('Das Bild konnte nicht erstellt werden.', true); return; }
				var a = document.createElement('a'), u = URL.createObjectURL(b);
				a.href = u; a.download = root.getAttribute('data-file') || 'Sharepic.png';
				document.body.appendChild(a); a.click(); a.remove();
				setTimeout(function () { URL.revokeObjectURL(u); }, 4000);
				say('Fertig! Dein SharePic liegt in deinen Downloads. Poste es mit dem Text unten.');
			});
		});

		// Teilen nur wo es geht (Handy)
		if (navigator.canShare && navigator.share) {
			try {
				var test = new File([new Blob(['x'])], 'x.png', { type: 'image/png' });
				if (navigator.canShare({ files: [test] })) { shareBtn.hidden = false; }
			} catch (e) { /* kein Share */ }
		}
		shareBtn.addEventListener('click', function () {
			if (!src) { say('Bitte zuerst ein Foto auswählen.', true); return; }
			blob(function (b) {
				var f = new File([b], root.getAttribute('data-file') || 'Sharepic.png', { type: 'image/png' });
				navigator.share({ files: [f], text: root.getAttribute('data-text') || '' }).catch(function () { /* abgebrochen */ });
			});
		});

		// Netzwerk-Links: fertiges Bild vorher in die Zwischenablage (dann im Beitrag einfügen)
		Array.prototype.forEach.call(root.querySelectorAll('.mc-sp-links a'), function (a) {
			a.addEventListener('click', function () {
				if (!src) { say('Tipp: Erst ein Foto wählen, dann wird dein SharePic fürs Einfügen bereitgelegt.'); return; }
				if (!(navigator.clipboard && window.ClipboardItem)) { say('Lade dein SharePic herunter und hänge es im Netzwerk an den Beitrag an.'); return; }
				var p = new Promise(function (res, rej) { blob(function (b) { b ? res(b) : rej(); }); });
				navigator.clipboard.write([new ClipboardItem({ 'image/png': p })]).then(
					function () { say('Dein SharePic ist kopiert. Im Beitrag einfach einfügen (Strg+V bzw. Cmd+V). Den Text findest du unten.'); },
					function () { say('Kopieren ging nicht. Bitte SharePic herunterladen und im Beitrag anhängen.', true); }
				);
			});
		});

		// Text kopieren
		copyBtn.addEventListener('click', function () {
			var t = textEl.value;
			function ok() { say('Text kopiert.'); }
			if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(t).then(ok, fb); } else { fb(); }
			function fb() { textEl.select(); try { document.execCommand('copy'); ok(); } catch (e) { say('Bitte den Text markieren und selbst kopieren.', true); } }
		});
	}
})();

/* Hero-Karte Tilt zur Maus/Finger */
(function () {
	'use strict';
	if (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
	document.querySelectorAll('.mc-sph-visual').forEach(function (v) {
		var t = v.querySelector('.mc-sph-tilt');
		if (!t) { return; }
		v.addEventListener('pointermove', function (e) {
			var r = v.getBoundingClientRect(), px = (e.clientX - r.left) / r.width - 0.5, py = (e.clientY - r.top) / r.height - 0.5;
			t.style.setProperty('--ry', (px * 18).toFixed(1) + 'deg');
			t.style.setProperty('--rx', (-py * 14).toFixed(1) + 'deg');
		});
		v.addEventListener('pointerleave', function () { t.style.setProperty('--ry', '0deg'); t.style.setProperty('--rx', '0deg'); });
	});
})();
