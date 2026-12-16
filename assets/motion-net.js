/* Hero Netz Animation canvas */
(function () {
	'use strict';
	// Farbe aus --mc-primary-rgb, sonst altes Pink
	var PR = (getComputedStyle(document.documentElement).getPropertyValue('--mc-primary-rgb') || '').trim() || '235,42,136';
	var d = document;
	if (/[?&]et_fb=/.test(location.search) || d.body.classList.contains('et-fb')) { return; }
	if (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
	// canvas pro Section
	function net(sec) {
		var cv = d.createElement('canvas'), cx = cv.getContext('2d');
		cv.className = 'mc-net';
		cv.setAttribute('aria-hidden', 'true');
		sec.insertBefore(cv, sec.firstChild);

		var W = 0, H = 0, dpr = Math.min(window.devicePixelRatio || 1, 1.5), nodes = [], pulses = [], mouse = { x: -999, y: -999, on: false };
		var running = false, visible = true, last = 0, nextPulse = 0, LINK = 160;

		// Knoten setzen
		function build() {
			var r = sec.getBoundingClientRect();
			W = Math.max(1, Math.round(r.width)); H = Math.max(1, Math.round(r.height));
			cv.width = W * dpr; cv.height = H * dpr; cv.style.width = W + 'px'; cv.style.height = H + 'px';
			cx.setTransform(dpr, 0, 0, dpr, 0, 0);
			var n = Math.round(Math.min(130, Math.max(36, (W * H) / 11000)));
			LINK = W < 700 ? 110 : 160;
			nodes = [];
			for (var i = 0; i < n; i++) {
				nodes.push({
					x: Math.random() * W, y: Math.random() * H,
					vx: (Math.random() - 0.5) * 0.28, vy: (Math.random() - 0.5) * 0.28,
					r: 1.2 + Math.random() * 1.8, hot: Math.random() < 0.13, ph: Math.random() * 6.28
				});
			}
		}

		// Frame
		function step(t) {
			if (!running) { return; }
			var dt = Math.min(48, t - last) / 16.7; last = t;
			cx.clearRect(0, 0, W, H);
			var i, j, a, b, dx, dy, dist, al;
			for (i = 0; i < nodes.length; i++) {
				a = nodes[i];
				a.x += a.vx * dt; a.y += a.vy * dt;
				if (a.x < -20 || a.x > W + 20) { a.vx *= -1; }
				if (a.y < -20 || a.y > H + 20) { a.vy *= -1; }
				if (mouse.on) {
					dx = mouse.x - a.x; dy = mouse.y - a.y; dist = Math.sqrt(dx * dx + dy * dy);
					if (dist < 220 && dist > 1) { a.x += (dx / dist) * 0.35 * dt; a.y += (dy / dist) * 0.35 * dt; }
				}
			}
			cx.lineWidth = 1;
			for (i = 0; i < nodes.length; i++) {
				a = nodes[i];
				for (j = i + 1; j < nodes.length; j++) {
					b = nodes[j]; dx = a.x - b.x; dy = a.y - b.y;
					if (dx > LINK || dx < -LINK || dy > LINK || dy < -LINK) { continue; }
					dist = Math.sqrt(dx * dx + dy * dy);
					if (dist > LINK) { continue; }
					al = (1 - dist / LINK) * 0.4;
					cx.strokeStyle = (a.hot || b.hot) ? 'rgba(' + PR + ',' + (al * 1.5) + ')' : 'rgba(196,196,224,' + al + ')';
					cx.beginPath(); cx.moveTo(a.x, a.y); cx.lineTo(b.x, b.y); cx.stroke();
				}
				if (mouse.on) {
					dx = a.x - mouse.x; dy = a.y - mouse.y; dist = Math.sqrt(dx * dx + dy * dy);
					if (dist < 200) {
						cx.strokeStyle = 'rgba(' + PR + ',' + ((1 - dist / 200) * 0.55) + ')';
						cx.beginPath(); cx.moveTo(a.x, a.y); cx.lineTo(mouse.x, mouse.y); cx.stroke();
					}
				}
			}
			// Knoten
			for (i = 0; i < nodes.length; i++) {
				a = nodes[i];
				if (a.hot) {
					cx.shadowColor = 'rgba(' + PR + ',.9)'; cx.shadowBlur = 14; cx.fillStyle = 'rgba(' + PR + ',.95)';
				} else {
					cx.shadowBlur = 0; cx.fillStyle = 'rgba(235,235,250,.75)';
				}
				cx.beginPath(); cx.arc(a.x, a.y, a.hot ? a.r + 0.8 : a.r, 0, 6.2832); cx.fill();
				if (a.hot) {
					var q = ((t / 1800) + a.ph) % 1;
					cx.shadowBlur = 0; cx.strokeStyle = 'rgba(' + PR + ',' + (0.5 * (1 - q)) + ')';
					cx.beginPath(); cx.arc(a.x, a.y, a.r + 2 + q * 20, 0, 6.2832); cx.stroke();
				}
			}
			cx.shadowBlur = 0;
			// Lichtimpulse auf Linien
			if (t > nextPulse && pulses.length < 6) {
				nextPulse = t + 500 + Math.random() * 900;
				a = nodes[(Math.random() * nodes.length) | 0];
				var best = null, bd = LINK;
				for (j = 0; j < nodes.length; j++) {
					b = nodes[j]; if (b === a) { continue; }
					dx = a.x - b.x; dy = a.y - b.y; dist = Math.sqrt(dx * dx + dy * dy);
					if (dist < bd && Math.random() < 0.4) { best = b; bd = dist; }
				}
				if (best) { pulses.push({ a: a, b: best, p: 0 }); }
			}
			for (i = pulses.length - 1; i >= 0; i--) {
				var u = pulses[i]; u.p += 0.017 * dt;
				if (u.p >= 1) { pulses.splice(i, 1); continue; }
				var px = u.a.x + (u.b.x - u.a.x) * u.p, py = u.a.y + (u.b.y - u.a.y) * u.p;
				cx.shadowColor = 'rgba(255,255,255,.95)'; cx.shadowBlur = 12; cx.fillStyle = '#fff';
				cx.beginPath(); cx.arc(px, py, 2.2, 0, 6.2832); cx.fill();
			}
			cx.shadowBlur = 0;
			requestAnimationFrame(step);
		}

		// Start/Stop
		function go() { if (!running && visible && !d.hidden) { running = true; last = performance.now(); requestAnimationFrame(step); } }
		function stop() { running = false; }

		build();
		cv.style.opacity = '0';
		requestAnimationFrame(function () { cv.style.opacity = '1'; });
		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (es) { visible = es[0].isIntersecting; visible ? go() : stop(); }).observe(sec);
		}
		d.addEventListener('visibilitychange', function () { d.hidden ? stop() : go(); });
		var rz;
		var lw = innerWidth; // nur bei neuer Breite neu bauen (Adressleiste am Handy)
		addEventListener('resize', function () { if (innerWidth === lw) { return; } lw = innerWidth; clearTimeout(rz); rz = setTimeout(build, 200); });
		sec.addEventListener('pointermove', function (e) {
			var r = sec.getBoundingClientRect(); mouse.x = e.clientX - r.left; mouse.y = e.clientY - r.top; mouse.on = true;
		}, { passive: true });
		sec.addEventListener('pointerleave', function () { mouse.on = false; });
		go();
	}
	var hero = d.querySelector('.et-l--post .et_pb_section_0');
	if (hero && (hero.classList.contains('et_pb_section_parallax') || (getComputedStyle(hero).backgroundImage || 'none') !== 'none')) { net(hero); }
	[].forEach.call(d.querySelectorAll('.et-l--post .mc-netz'), function (s) { if (s !== hero) { net(s); } });
})();
