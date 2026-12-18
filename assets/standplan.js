/* Standplan im Modal: Menüpunkt #standplan und Links auf den Stadionplan (PDF) */
(function () {
	'use strict';
	var d = document;
	// Plan Zoom + Verschieben: Klick, Mausrad, Finger, Tasten
	function viewer(dlg, pic) {
		var view = d.createElement('div');
		var s = 1, x = 0, y = 0, max = 6, pts = {}, moved = 0, dist = 0;
		view.className = 'mc-sp-view';
		view.setAttribute('tabindex', '0');
		view.setAttribute('role', 'group');
		view.setAttribute('aria-label', 'Messeplan: Enter zoomt, Plus und Minus ändern die Größe, Pfeiltasten verschieben');
		pic.parentNode.insertBefore(view, pic);
		view.appendChild(pic);
		pic.draggable = false;

		function draw() {
			var w = pic.offsetWidth, h = pic.offsetHeight, l = pic.offsetLeft, t = pic.offsetTop;
			var vw = view.clientWidth, vh = view.clientHeight;
			// Plan bleibt im Rahmen, kleiner als Rahmen > mittig
			x = w * s <= vw ? (vw - w * s) / 2 - l : Math.min(-l, Math.max(vw - w * s - l, x));
			y = h * s <= vh ? (vh - h * s) / 2 - t : Math.min(-t, Math.max(vh - h * s - t, y));
			if (s === 1) { x = 0; y = 0; }
			pic.style.transform = 'translate(' + x + 'px,' + y + 'px) scale(' + s + ')';
			view.classList.toggle('is-zoom', s > 1);
		}
		// zoomen auf den Punkt unterm Zeiger
		function zoomAt(ns, cx, cy) {
			var r = view.getBoundingClientRect();
			var px = cx - r.left - pic.offsetLeft, py = cy - r.top - pic.offsetTop;
			ns = Math.min(max, Math.max(1, ns));
			x = px - (px - x) / s * ns;
			y = py - (py - y) / s * ns;
			s = ns;
			draw();
		}
		function mid(f) {
			var r = view.getBoundingClientRect();
			zoomAt(f, r.left + r.width / 2, r.top + r.height / 2);
		}
		function reset() { s = 1; pts = {}; draw(); }

		view.addEventListener('wheel', function (e) {
			// ganz rausgezoomt: runterscrollen geht ans Fenster
			if (s <= 1 && e.deltaY > 0 && !e.ctrlKey) { return; }
			e.preventDefault();
			var dy = e.deltaMode === 1 ? e.deltaY * 30 : e.deltaY;
			zoomAt(s * Math.exp(-dy * (e.ctrlKey ? 0.01 : 0.0022)), e.clientX, e.clientY);
		}, { passive: false });

		view.addEventListener('pointerdown', function (e) {
			if (e.button > 0) { return; }
			pts[e.pointerId] = { x: e.clientX, y: e.clientY };
			var n = Object.keys(pts).length;
			if (n === 1) { moved = 0; }
			dist = 0;
			if (view.setPointerCapture) { view.setPointerCapture(e.pointerId); }
		});
		view.addEventListener('pointermove', function (e) {
			var p = pts[e.pointerId];
			if (!p) { return; }
			var dx = e.clientX - p.x, dy = e.clientY - p.y;
			p.x = e.clientX; p.y = e.clientY;
			moved += Math.abs(dx) + Math.abs(dy);
			var k = Object.keys(pts);
			if (k.length === 2) { // zwei Finger
				var a = pts[k[0]], b = pts[k[1]], now = Math.hypot(a.x - b.x, a.y - b.y);
				if (dist) { zoomAt(s * now / dist, (a.x + b.x) / 2, (a.y + b.y) / 2); }
				dist = now;
				moved = 99;
				return;
			}
			if (s > 1) { x += dx; y += dy; draw(); }
		});
		function up(e) {
			if (!pts[e.pointerId]) { return; }
			delete pts[e.pointerId];
			dist = 0;
			// kurzer Klick ohne Ziehen = rein / raus
			if (e.type === 'pointerup' && moved < 6 && !Object.keys(pts).length) { zoomAt(s > 1 ? 1 : 2.5, e.clientX, e.clientY); }
		}
		view.addEventListener('pointerup', up);
		view.addEventListener('pointercancel', up);

		view.addEventListener('keydown', function (e) {
			var k = e.key, step = 60;
			if (k === 'Enter' || k === ' ') { mid(s > 1 ? 1 : 2.5); }
			else if (k === '+' || k === '=') { mid(s * 1.4); }
			else if (k === '-') { mid(s / 1.4); }
			else if (s > 1 && k === 'ArrowLeft') { x += step; draw(); }
			else if (s > 1 && k === 'ArrowRight') { x -= step; draw(); }
			else if (s > 1 && k === 'ArrowUp') { y += step; draw(); }
			else if (s > 1 && k === 'ArrowDown') { y -= step; draw(); }
			else { return; }
			e.preventDefault();
		});
		dlg.addEventListener('close', reset);
		window.addEventListener('resize', reset);
	}
	function init() {
		// PDF-Links außerhalb des Messeplans behalten ihr bisheriges Verhalten.
		[].forEach.call(d.querySelectorAll('a[href]'), function (a) {
			if (/\.pdf([?#]|$)/i.test(a.getAttribute('href')) || /mc_ticket_pdf/.test(a.getAttribute('href'))) {
				a.setAttribute('target', '_blank');
				a.setAttribute('rel', 'noopener noreferrer');
			}
		});
		var dlg = d.getElementById('mc-sp-dlg');
		if (!dlg || !dlg.showModal) { return; }
		function open() { if (!dlg.open) { dlg.showModal(); } }
		function close() { if (dlg.open) { dlg.close(); } }
		d.addEventListener('click', function (e) {
			var a = e.target.closest ? e.target.closest('a[href]') : null;
			if (!a || dlg.contains(a) || e.metaKey || e.ctrlKey || e.shiftKey || e.button > 0) { return; }
			var h = a.getAttribute('href') || '';
			if (/#standplan$/.test(h) || /(Stadion|Messe)plan[^/]*\.pdf/i.test(h)) { e.preventDefault(); open(); }
		});
		var pic = dlg.querySelector('.mc-sp-box img');
		if (pic && dlg.getAttribute('data-zoom') !== '0') { viewer(dlg, pic); }
		dlg.querySelector('.mc-sp-x').addEventListener('click', close);
		dlg.addEventListener('click', function (e) { if (e.target === dlg) { close(); } }); // Klick daneben
		if (location.hash === '#standplan') { open(); }

	}
	// Fenster steht im Footer erst nach dem Skript, deshalb erst nach dem Laden starten
	if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
