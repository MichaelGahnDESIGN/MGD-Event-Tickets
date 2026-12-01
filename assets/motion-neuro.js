/* Hero Animation: neuronales Netz mit Datenstrom (canvas) */
(function () {
	'use strict';
	var d = document;
	if (/[?&]et_fb=/.test(location.search) || d.body.classList.contains('et-fb')) { return; }
	if (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
	// Farben aus den Plugin-Variablen
	function v(n, f) { return (getComputedStyle(d.documentElement).getPropertyValue(n) || '').trim() || f; }
	var PR = v('--mc-primary-rgb', '45,82,196');
	var GLYPHS = '01{}<>/AI#=+*KI'.split('');

	function neuro(sec) {
		var cv = d.createElement('canvas'), cx = cv.getContext('2d');
		cv.className = 'mc-net';
		cv.setAttribute('aria-hidden', 'true');
		sec.insertBefore(cv, sec.firstChild);
		var W = 0, H = 0, dpr = Math.min(window.devicePixelRatio || 1, 1.5);
		var layers = [], links = [], bits = [], rain = [], running = false, visible = true, last = 0, t = 0;

		// Schichten: links Eingabe, Mitte versteckt, rechts Ausgabe
		function build() {
			var r = sec.getBoundingClientRect();
			W = Math.max(1, Math.round(r.width)); H = Math.max(1, Math.round(r.height));
			cv.width = W * dpr; cv.height = H * dpr; cv.style.width = W + 'px'; cv.style.height = H + 'px';
			cx.setTransform(dpr, 0, 0, dpr, 0, 0);
			var cols = W < 700 ? 4 : 6, sizes = W < 700 ? [4, 5, 5, 3] : [5, 7, 8, 7, 6, 4];
			layers = []; links = []; bits = [];
			for (var c = 0; c < cols; c++) {
				var n = sizes[c], col = [], x = W * (0.08 + 0.84 * c / (cols - 1));
				for (var i = 0; i < n; i++) {
					col.push({ x: x + (Math.random() - 0.5) * 30, y: H * (0.12 + 0.76 * (i + 0.5) / n) + (Math.random() - 0.5) * 20, ph: Math.random() * 6.28, act: 0 });
				}
				layers.push(col);
			}
			for (c = 0; c < layers.length - 1; c++) {
				layers[c].forEach(function (a) {
					layers[c + 1].forEach(function (b) { if (Math.random() < 0.55) { links.push({ a: a, b: b, w: 0.3 + Math.random() * 0.7 }); } });
				});
			}
			// Datenstrom im Hintergrund (Zeichen fallen langsam)
			rain = [];
			var m = Math.round(W / 38);
			for (i = 0; i < m; i++) { rain.push({ x: Math.random() * W, y: Math.random() * H, s: 0.25 + Math.random() * 0.6, g: GLYPHS[(Math.random() * GLYPHS.length) | 0], o: 0.05 + Math.random() * 0.12 }); }
		}

		// neues Datenpaket startet links
		function spawn() {
			var first = links.filter(function (l) { return layers[0].indexOf(l.a) > -1; });
			if (!first.length) { return; }
			var l = first[(Math.random() * first.length) | 0];
			bits.push({ l: l, p: 0, g: GLYPHS[(Math.random() * GLYPHS.length) | 0], sp: 0.010 + Math.random() * 0.012 });
		}

		function step(now) {
			if (!running) { return; }
			var dt = Math.min(3, (now - last) / 16.7); last = now; t += dt;
			cx.clearRect(0, 0, W, H);
			cx.font = '600 13px ui-monospace,Menlo,monospace';
			// Datenstrom
			rain.forEach(function (r) {
				r.y += r.s * dt; if (r.y > H + 10) { r.y = -10; r.x = Math.random() * W; r.g = GLYPHS[(Math.random() * GLYPHS.length) | 0]; }
				cx.fillStyle = 'rgba(255,255,255,' + r.o + ')'; cx.fillText(r.g, r.x, r.y);
			});
			// Verbindungen
			links.forEach(function (l) {
				var a = Math.max(l.a.act, l.b.act);
				cx.strokeStyle = 'rgba(' + PR + ',' + (0.10 + 0.08 * l.w + a * 0.45) + ')';
				cx.lineWidth = 0.6 + a * 1.4;
				cx.beginPath(); cx.moveTo(l.a.x, l.a.y); cx.lineTo(l.b.x, l.b.y); cx.stroke();
			});
			// Datenpakete wandern, am Ziel weiterleiten
			if (Math.random() < 0.06 * dt) { spawn(); }
			for (var i = bits.length - 1; i >= 0; i--) {
				var b = bits[i]; b.p += b.sp * dt;
				if (b.p >= 1) {
					b.l.b.act = 1;
					var next = links.filter(function (l) { return l.a === b.l.b; });
					if (next.length && Math.random() < 0.85) { b.l = next[(Math.random() * next.length) | 0]; b.p = 0; } else { bits.splice(i, 1); }
					continue;
				}
				var x = b.l.a.x + (b.l.b.x - b.l.a.x) * b.p, y = b.l.a.y + (b.l.b.y - b.l.a.y) * b.p;
				cx.shadowColor = 'rgba(' + PR + ',1)'; cx.shadowBlur = 10;
				cx.fillStyle = 'rgba(255,255,255,.95)'; cx.fillText(b.g, x - 4, y + 4);
				cx.shadowBlur = 0;
			}
			// Neuronen (pulsieren, leuchten bei Aktivität)
			layers.forEach(function (col) {
				col.forEach(function (n) {
					n.act *= Math.pow(0.95, dt);
					var r = 3 + Math.sin(t * 0.04 + n.ph) * 0.8 + n.act * 3;
					cx.shadowColor = 'rgba(' + PR + ',.9)'; cx.shadowBlur = 8 + n.act * 18;
					cx.fillStyle = 'rgba(' + PR + ',' + (0.55 + n.act * 0.45) + ')';
					cx.beginPath(); cx.arc(n.x, n.y, r, 0, 6.2832); cx.fill();
					cx.shadowBlur = 0; cx.fillStyle = 'rgba(255,255,255,' + (0.35 + n.act * 0.6) + ')';
					cx.beginPath(); cx.arc(n.x, n.y, r * 0.45, 0, 6.2832); cx.fill();
				});
			});
			requestAnimationFrame(step);
		}

		function go() { if (!running && visible && !d.hidden) { running = true; last = performance.now(); requestAnimationFrame(step); } }
		function stop() { running = false; }
		build();
		cv.style.opacity = '0';
		requestAnimationFrame(function () { cv.style.opacity = '1'; });
		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (es) { visible = es[0].isIntersecting; visible ? go() : stop(); }).observe(sec);
		}
		d.addEventListener('visibilitychange', function () { d.hidden ? stop() : go(); });
		var rz, lw = innerWidth;
		addEventListener('resize', function () { if (innerWidth === lw) { return; } lw = innerWidth; clearTimeout(rz); rz = setTimeout(build, 200); });
		go();
	}
	var hero = d.querySelector('.et-l--post .et_pb_section_0');
	if (hero && (hero.classList.contains('et_pb_section_parallax') || (getComputedStyle(hero).backgroundImage || 'none') !== 'none')) { neuro(hero); }
	[].forEach.call(d.querySelectorAll('.et-l--post .mc-netz'), function (s) { if (s !== hero) { neuro(s); } });
})();
