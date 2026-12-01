/* Hero Animation: ruhiges Punktfeld wie eine Welle, reagiert auf die Maus (Licht + Verbindungen) */
(function () {
	'use strict';
	var d = document;
	if (/[?&]et_fb=/.test(location.search) || d.body.classList.contains('et-fb')) { return; }
	var still = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
	function v(n, f) { return (getComputedStyle(d.documentElement).getPropertyValue(n) || '').trim() || f; }
	var PR = v('--mc-primary-rgb', '45,82,196');
	// hellere Punktfarbe: Hauptfarbe 45 % Richtung Weiß
	var AC = v('--mc-accent-rgb', '255,188,0'); // Akzent (Gelb) fuer den Lichtschimmer
	var LT = PR.split(',').map(function (c) { return Math.round(+c + (255 - c) * 0.45); }).join(',');

	function wave(sec) {
		var cv = d.createElement('canvas'), cx = cv.getContext('2d');
		cv.className = 'mc-net';
		cv.setAttribute('aria-hidden', 'true');
		sec.insertBefore(cv, sec.firstChild);
		var W = 0, H = 0, dpr = Math.min(window.devicePixelRatio || 1, 1.5), pts = [], gap = 34, cols = 0, rows = 0;
		var m = { x: -9999, y: -9999, tx: -9999, ty: -9999, on: 0 }, running = false, visible = true, t = 0, last = 0;

		// Punktraster, perspektivisch (oben enger, unten weiter)
		function build() {
			var r = sec.getBoundingClientRect();
			W = Math.max(1, Math.round(r.width)); H = Math.max(1, Math.round(r.height));
			cv.width = W * dpr; cv.height = H * dpr; cv.style.width = W + 'px'; cv.style.height = H + 'px';
			cx.setTransform(dpr, 0, 0, dpr, 0, 0);
			gap = W < 700 ? 28 : 34;
			cols = Math.ceil(W / gap) + 2; rows = Math.ceil(H / gap) + 2; pts = [];
			for (var j = 0; j < rows; j++) {
				for (var i = 0; i < cols; i++) { pts.push({ i: i, j: j, x: 0, y: 0, a: 0 }); }
			}
		}

		function frame(now) {
			if (!running) { return; }
			var dt = Math.min(3, (now - last) / 16.7); last = now; t += dt * 0.006; // langsam
			// Maus weich nachziehen
			m.x += (m.tx - m.x) * 0.08 * dt; m.y += (m.ty - m.y) * 0.08 * dt;
			m.on += ((m.tx > -999 ? 1 : 0) - m.on) * 0.05 * dt;
			cx.clearRect(0, 0, W, H);
			// Polarlicht: zwei weiche Schleier ziehen langsam
			cx.globalCompositeOperation = 'lighter';
			var au = [
				{ x: W * (0.30 + Math.sin(t * 0.9) * 0.18), y: H * (0.35 + Math.cos(t * 0.7) * 0.12), r: Math.max(W, H) * 0.55, c: PR, a: 0.20 },
				{ x: W * (0.72 + Math.cos(t * 0.6) * 0.16), y: H * (0.60 + Math.sin(t * 0.8) * 0.14), r: Math.max(W, H) * 0.45, c: LT, a: 0.12 },
				{ x: W * (0.55 + Math.sin(t * 0.5 + 2) * 0.25), y: H * (0.20 + Math.sin(t * 0.4) * 0.1), r: Math.max(W, H) * 0.28, c: AC, a: 0.045 }
			];
			au.forEach(function (o) {
				var gr = cx.createRadialGradient(o.x, o.y, 0, o.x, o.y, o.r);
				gr.addColorStop(0, 'rgba(' + o.c + ',' + o.a + ')'); gr.addColorStop(1, 'rgba(' + o.c + ',0)');
				cx.fillStyle = gr; cx.fillRect(0, 0, W, H);
			});
			// Lichtstreif gleitet alle paar Sekunden schräg durch
			var cyc = (t * 0.55) % 3.2, sx = -0.3 + cyc * 0.55; // 0..1.46 Breite, Rest Pause
			var beam = sx > -0.25 && sx < 1.25 ? W * sx : -9999;
			if (beam > -9999) {
				cx.save(); cx.translate(beam, 0); cx.rotate(-0.35);
				var bw = Math.max(120, W * 0.12), bg = cx.createLinearGradient(-bw, 0, bw, 0);
				bg.addColorStop(0, 'rgba(255,255,255,0)'); bg.addColorStop(0.5, 'rgba(' + LT + ',0.10)'); bg.addColorStop(1, 'rgba(255,255,255,0)');
				cx.fillStyle = bg; cx.fillRect(-bw, -H, bw * 2, H * 3); cx.restore();
			}
			cx.globalCompositeOperation = 'source-over';
			var R = Math.min(260, W * 0.28), near = [];
			for (var k = 0; k < pts.length; k++) {
				var p = pts[k];
				var bx = (p.i - 1) * gap, by = (p.j - 1) * gap;
				// zwei sanfte Wellen überlagert
				var z = Math.sin(p.i * 0.32 + t * 2.1) * 0.6 + Math.cos(p.j * 0.27 - t * 1.6) * 0.6 + Math.sin((p.i + p.j) * 0.18 + t) * 0.4;
				var x = bx + Math.sin(t + p.j * 0.2) * 3, y = by + z * 7;
				// Maus: Punkte weichen leicht aus und leuchten
				var dx = x - m.x, dy = y - m.y, dist = Math.sqrt(dx * dx + dy * dy), f = 0;
				if (dist < R) { f = (1 - dist / R) * m.on; x += dx / (dist || 1) * f * 14; y += dy / (dist || 1) * f * 14; }
				p.x = x; p.y = y;
				var bdx = beam > -9999 ? Math.abs((x - beam) + (y - H / 2) * 0.36) : 9999; // Abstand zum schraegen Streif
				var lit = bdx < 140 ? (1 - bdx / 140) * 0.45 : 0;
				var a = 0.16 + (z + 1.6) * 0.09 + f * 0.7 + lit;
				var s = 1 + (z + 1.6) * 0.35 + f * 2.2 + lit * 1.4;
				cx.fillStyle = 'rgba(' + LT + ',' + Math.min(0.95, a) + ')';
				cx.beginPath(); cx.arc(x, y, s, 0, 6.2832); cx.fill();
				if (f > 0.35) { near.push(p); }
			}
			// feine Verbindungen nur nahe der Maus (wie aktive Gedanken)
			cx.lineWidth = 0.8;
			for (var a1 = 0; a1 < near.length; a1++) {
				for (var b1 = a1 + 1; b1 < near.length; b1++) {
					var A = near[a1], B = near[b1];
					if (Math.abs(A.i - B.i) + Math.abs(A.j - B.j) === 1) {
						cx.strokeStyle = 'rgba(255,255,255,' + (0.22 * m.on) + ')';
						cx.beginPath(); cx.moveTo(A.x, A.y); cx.lineTo(B.x, B.y); cx.stroke();
					}
				}
			}
			// weicher Lichtschein unter der Maus
			if (m.on > 0.02) {
				var g = cx.createRadialGradient(m.x, m.y, 0, m.x, m.y, R);
				g.addColorStop(0, 'rgba(' + PR + ',' + (0.22 * m.on) + ')'); g.addColorStop(1, 'rgba(' + PR + ',0)');
				cx.fillStyle = g; cx.fillRect(m.x - R, m.y - R, R * 2, R * 2);
			}
			if (!still) { requestAnimationFrame(frame); }
		}

		function go() { if (!running && visible && !d.hidden) { running = true; last = performance.now(); requestAnimationFrame(frame); } }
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
		sec.addEventListener('pointermove', function (e) {
			var r = sec.getBoundingClientRect(); m.tx = e.clientX - r.left; m.ty = e.clientY - r.top;
			if (still) { running = false; go(); }
		}, { passive: true });
		sec.addEventListener('pointerleave', function () { m.tx = -9999; m.ty = -9999; });
		go();
	}
	var hero = d.querySelector('.et-l--post .et_pb_section_0');
	if (hero && (hero.classList.contains('et_pb_section_parallax') || (getComputedStyle(hero).backgroundImage || 'none') !== 'none')) { wave(hero); }
	// nur im Hero, die anderen dunklen Abschnitte haben ein ruhiges Hintergrundbild
})();
