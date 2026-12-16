/* Badges Admin - Auswahl + Vorlagen-Editor Vorschau */
(function () {
	'use strict';
	var all = document.getElementById('mc-all');
	if (all) {
		all.addEventListener('change', function () {
			document.querySelectorAll('.mc-pick').forEach(function (c) { c.checked = all.checked; });
		});
	}

	var body = document.getElementById('mc-els-body'), prev = document.getElementById('mc-preview'), form = document.getElementById('mc-tpl-form');
	if (!body || !prev || !form || !window.MC_BADGE) { return; }
	var S = window.MC_BADGE, nextIdx = body.querySelectorAll('tr.mc-el').length + 100;

	function num(v, d) { v = parseFloat(String(v).replace(',', '.')); return isNaN(v) ? d : v; }

	/* Vorschau (mm > px) */
	function draw() {
		var w = num(form.elements.width_mm.value, 90), h = num(form.elements.height_mm.value, 55);
		var sc = Math.min(6, 380 / w);
		prev.style.width = (w * sc) + 'px'; prev.style.height = (h * sc) + 'px'; prev.textContent = '';
		body.querySelectorAll('tr.mc-el').forEach(function (tr) {
			var g = function (n) { return tr.querySelector('[name$="[' + n + ']"]'); };
			var type = g('type').value, d = document.createElement('div');
			d.className = 'mc-pe';
			d.style.left = (num(g('x').value, 0) * sc) + 'px'; d.style.top = (num(g('y').value, 0) * sc) + 'px';
			d.style.width = (num(g('w').value, 10) * sc) + 'px'; d.style.height = (num(g('h').value, 5) * sc) + 'px';
			if (type === 'qr' || type === 'linkqr') { d.innerHTML = S.qr; }
			else {
				var txt = type === 'text' ? g('text').value : (S.sample[type] || '');
				d.textContent = g('upper') && g('upper').checked ? txt.toUpperCase() : txt;
				if (g('wrap') && g('wrap').checked) { d.style.whiteSpace = 'normal'; d.style.wordBreak = 'break-word'; }
				d.style.fontSize = (num(g('size').value, 12) * 0.3528 * sc) + 'px';
				d.style.fontWeight = g('bold').checked ? '700' : '400';
				d.style.textAlign = g('align').value; d.style.color = g('color').value;
			}
			prev.appendChild(d);
		});
	}

	form.addEventListener('input', function (e) { if (e.target.hasAttribute('data-live')) { draw(); } });
	form.addEventListener('change', function (e) { if (e.target.hasAttribute('data-live')) { draw(); } });
	form.addEventListener('click', function (e) {
		if (e.target.classList.contains('mc-del-el')) { e.target.closest('tr').remove(); draw(); }
	});
	document.getElementById('mc-add-el').addEventListener('click', function () {
		var t = document.getElementById('mc-row-tpl'), tmp = document.createElement('tbody');
		tmp.innerHTML = t.innerHTML.replace(/__I__/g, String(nextIdx++));
		body.appendChild(tmp.firstElementChild); draw();
	});
	draw();
})();
