/* Agenda PNG (canvas) */
(function () {
	'use strict';
	var W = 1080;
	// Farbe aus CSS-Variable (--mc-...), sonst alter Wert
	function mcC(n, f) {
		var v = getComputedStyle(document.documentElement).getPropertyValue('--mc-' + n).trim();
		return v || f;
	}

	// Zufall mit Seed, Netz immer gleich
	function rnd(seed) { var s = seed; return function () { s = (s * 16807) % 2147483647; return s / 2147483647; }; }

	// Umbruch, max Zeilen
	function wrap(x, text, maxW, maxLines) {
		var words = String(text).split(/\s+/), lines = [], cur = '', i, t;
		for (i = 0; i < words.length; i++) {
			t = cur ? cur + ' ' + words[i] : words[i];
			if (x.measureText(t).width > maxW && cur) { lines.push(cur); cur = words[i]; } else { cur = t; }
		}
		if (cur) { lines.push(cur); }
		if (lines.length > maxLines) {
			lines = lines.slice(0, maxLines);
			var l = lines[maxLines - 1];
			while (x.measureText(l + '…').width > maxW && l.length > 1) { l = l.slice(0, -1); }
			lines[maxLines - 1] = l.replace(/[\s,.;:-]+$/, '') + '…';
		}
		return lines;
	}

	// 1 Zeile kürzen
	function one(x, text, maxW) {
		var t = String(text);
		if (x.measureText(t).width <= maxW) { return t; }
		while (x.measureText(t + '…').width > maxW && t.length > 1) { t = t.slice(0, -1); }
		return t + '…';
	}

	// rundes Rect
	function rr(x, px, py, w, h, r) {
		x.beginPath(); x.moveTo(px + r, py); x.arcTo(px + w, py, px + w, py + h, r); x.arcTo(px + w, py + h, px, py + h, r); x.arcTo(px, py + h, px, py, r); x.arcTo(px, py, px + w, py, r); x.closePath();
	}

	// Netz Deko
	function net(x, x0, y0, w, h, seed, n) {
		var r = rnd(seed), pts = [], i, j, a, b, d;
		for (i = 0; i < n; i++) { pts.push([x0 + r() * w, y0 + r() * h]); }
		x.lineWidth = 1.5;
		for (i = 0; i < n; i++) {
			for (j = i + 1; j < n; j++) {
				a = pts[i]; b = pts[j]; d = Math.hypot(a[0] - b[0], a[1] - b[1]);
				if (d < 190) { x.strokeStyle = 'rgba(200,200,230,' + (0.22 * (1 - d / 190)) + ')'; x.beginPath(); x.moveTo(a[0], a[1]); x.lineTo(b[0], b[1]); x.stroke(); }
			}
		}
		for (i = 0; i < n; i++) {
			x.fillStyle = i % 6 === 0 ? 'rgba(235,42,136,.9)' : 'rgba(230,230,250,.55)';
			x.beginPath(); x.arc(pts[i][0], pts[i][1], i % 6 === 0 ? 4.5 : 2.6, 0, 6.2832); x.fill();
		}
	}

	/* rows: [{time,stage,color,title,who}], o: {name,event:{..}} */
	window.mcAgendaImage = function (rows, o) {
		var F = 'Roboto, Arial, sans-serif', ev = o.event || {}, PAD = 64;
		var m = document.createElement('canvas').getContext('2d');
		m.font = '700 32px ' + F;
		var layout = rows.map(function (s) {
			var tl = wrap(m, s.title, 640, 2);
			m.font = '400 23px ' + F;
			var who = s.who ? one(m, s.who, 640) : '';
			m.font = '700 32px ' + F;
			return { s: s, tl: tl, who: who, h: 38 + tl.length * 40 + (who ? 34 : 0) + 14 };
		});
		var headerHeight = 360, foot = 210, gap = 18, H = headerHeight + foot, i;
		layout.forEach(function (l) { H += l.h + gap; });
		// Bei langen Agenden die komplette Zeichnung in die maximale Bildhöhe
		// einpassen. Nur die Canvas-Höhe zu begrenzen schneidet unten Karten ab.
		var scale = Math.min(1, 7000 / H);
		var c = document.createElement('canvas');
		c.width = Math.ceil(W * scale);
		c.height = Math.min(H, 7000);
		var x = c.getContext('2d');
		x.scale(c.width / W, c.height / H);

		// Hintergrund
		var g = x.createLinearGradient(0, 0, 0, H); g.addColorStop(0, '#0d0c16'); g.addColorStop(1, '#1b0f2e');
		x.fillStyle = g; x.fillRect(0, 0, W, H);
		var r1 = x.createRadialGradient(120, 80, 0, 120, 80, 640); r1.addColorStop(0, 'rgba(' + mcC('primary-rgb', '217,7,109') + ',.42)'); r1.addColorStop(1, 'rgba(' + mcC('primary-rgb', '217,7,109') + ',0)');
		x.fillStyle = r1; x.fillRect(0, 0, W, 900);
		var r2 = x.createRadialGradient(W - 80, H - 120, 0, W - 80, H - 120, 620); r2.addColorStop(0, 'rgba(110,60,200,.38)'); r2.addColorStop(1, 'rgba(110,60,200,0)');
		x.fillStyle = r2; x.fillRect(0, H - 900, W, 900);
		net(x, 0, 0, W, headerHeight - 20, 7, 26);
		net(x, 0, H - foot, W, foot, 11, 14);

		x.textBaseline = 'alphabetic';
		// Kopf
		x.fillStyle = mcC('primary-light', '#ff5c9e'); x.font = '700 26px ' + F;
		if (x.letterSpacing !== undefined) { x.letterSpacing = '6px'; }
		x.fillText(o.name ? ('AGENDA VON ' + o.name).toUpperCase() : 'MEINE AGENDA', PAD, 112);
		if (x.letterSpacing !== undefined) { x.letterSpacing = '0px'; }
		// Name der Messe: endet er auf "day" wird der Teil heller (wie das Logo), sonst alles pink
		var nm = ev.name || 'Event', tail = /day$/i.test(nm) ? nm.slice(-3) : '', prefix = tail ? nm.slice(0, -3) : nm;
		x.font = '700 96px ' + F; x.fillStyle = mcC('primary', '#d9076d'); x.fillText(prefix, PAD, 214);
		var w1 = x.measureText(prefix).width; x.fillStyle = '#ececf4'; x.fillText(tail, PAD + w1, 214);
		if (ev.year) {
			var w2 = x.measureText(tail).width; x.fillStyle = '#fff'; x.font = '700 96px ' + F; x.fillText(' ' + ev.year, PAD + w1 + w2, 214);
		}
		x.fillStyle = '#c9c9d8'; x.font = '400 31px ' + F;
		x.fillText((ev.date || '') + '  ·  ' + (ev.loc || ''), PAD, 272);
		x.fillStyle = 'rgba(255,255,255,.18)'; x.fillRect(PAD, 312, W - PAD * 2, 2);

		// Vorträge
		// Die Karten beginnen unter dem Kopf. Der Markenname ist kein Zahlenwert.
		var y = headerHeight;
		layout.forEach(function (l) {
			var s = l.s;
			rr(x, PAD - 20, y, W - PAD * 2 + 40, l.h, 24); x.fillStyle = 'rgba(255,255,255,.07)'; x.fill();
			x.save(); rr(x, PAD - 20, y, W - PAD * 2 + 40, l.h, 24); x.clip(); x.fillStyle = s.color || mcC('primary-light', '#e6267f'); x.fillRect(PAD - 20, y, 9, l.h); x.restore();
			x.fillStyle = '#fff'; x.font = '700 32px ' + F; x.fillText(s.time.replace(/ Uhr$/, '').replace(' – ', '–'), PAD + 10, y + 56);
			x.fillStyle = s.color || mcC('primary-light', '#e6267f'); x.font = '700 21px ' + F;
			if (x.letterSpacing !== undefined) { x.letterSpacing = '2px'; }
			x.fillText(String(s.stage).toUpperCase(), PAD + 10, y + 92);
			if (x.letterSpacing !== undefined) { x.letterSpacing = '0px'; }
			var ty = y + 56;
			x.fillStyle = '#fff'; x.font = '700 32px ' + F;
			l.tl.forEach(function (t) { x.fillText(t, PAD + 330, ty); ty += 40; });
			if (l.who) { x.fillStyle = '#b9b9cc'; x.font = '400 23px ' + F; x.fillText(l.who, PAD + 330, ty - 2); }
			y += l.h + gap;
		});

		// Fuss
		x.fillStyle = '#fff'; x.font = '700 40px ' + F; x.fillText(rows.length + (rows.length === 1 ? ' Vortrag' : ' Vorträge') + ' auf meiner Liste', PAD, H - 116);
		x.fillStyle = mcC('primary-light', '#ff5c9e'); x.font = '700 30px ' + F; x.fillText('Meet me at ' + (ev.tag || '') + '  ·  ' + (ev.host || ''), PAD, H - 66);
		return c;
	};
})();
