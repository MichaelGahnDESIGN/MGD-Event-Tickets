/* Programmeinblicke: 2x2 Karten, Kurztext + "Mehr Infos" > alles im Modal */
(function () {
	'use strict';
	var d = document;
	if (/[?&]et_fb=/.test(location.search) || d.body.classList.contains('et-fb')) { return; }
	var h = [].slice.call(d.querySelectorAll('h2')).filter(function (x) { return /einblicke/i.test(x.textContent); })[0];
	if (!h) { return; }
	var sec = h.closest('.et_pb_section');
	if (!sec) { return; }
	var cards = [].slice.call(sec.querySelectorAll('.et_pb_column')).filter(function (c) { return c.querySelector('h3') && c.querySelector('.et_pb_text_inner'); });
	if (!cards.length) { return; }
	var MIN_CHARS = 260; // so lange Kurztext, danach Schluss (max 2 Absätze)

	// ein Modal für alle Karten
	var dlg = d.createElement('dialog');
	dlg.className = 'mc-pc-dlg';
	dlg.setAttribute('aria-labelledby', 'mc-pc-title');
	var box = d.createElement('div');
	box.className = 'mc-pc-box';
	var x = d.createElement('button');
	x.type = 'button';
	x.className = 'mc-pc-x';
	x.setAttribute('aria-label', 'Schließen');
	x.textContent = '×';
	var tt = d.createElement('h3');
	tt.id = 'mc-pc-title';
	var body = d.createElement('div');
	body.className = 'mc-pc-body';
	box.appendChild(x);
	box.appendChild(tt);
	box.appendChild(body);
	dlg.appendChild(box);
	d.body.appendChild(dlg);
	function close() { if (dlg.open) { dlg.close(); } }
	x.addEventListener('click', close);
	dlg.addEventListener('click', function (e) { if (e.target === dlg) { close(); } }); // Klick daneben

	cards.forEach(function (c, i) {
		var inner = c.querySelector('.et_pb_text_inner');
		var paras = [].slice.call(inner.children);
		var shown = 0, chars = 0, cut = paras.length;
		for (var k = 0; k < paras.length; k++) {
			if (shown >= 2 || (shown >= 1 && chars >= MIN_CHARS)) { cut = k; break; }
			chars += paras[k].textContent.length;
			shown++;
		}
		c.classList.add('mc-pc', 'mc-pc-' + (i % 4));
		c.parentElement.classList.add('mc-pc-row');
		if (cut >= paras.length || paras.length <= 2) { return; } // nix zu kürzen, max 2 Absätze bleiben immer ganz
		var full = inner.cloneNode(true);
		for (var j = cut; j < paras.length; j++) { paras[j].classList.add('mc-pc-hide'); }
		var title = c.querySelector('h3').textContent.trim();
		var b = d.createElement('button');
		b.type = 'button';
		b.className = 'mc-pc-btn';
		b.setAttribute('aria-haspopup', 'dialog');
		b.textContent = 'Mehr Infos';
		b.setAttribute('aria-label', 'Mehr Infos: ' + title);
		b.addEventListener('click', function () {
			tt.textContent = title;
			body.textContent = '';
			[].slice.call(full.children).forEach(function (n) { body.appendChild(n.cloneNode(true)); });
			dlg.className = 'mc-pc-dlg mc-pc-' + (i % 4);
			if (dlg.showModal) { dlg.showModal(); } else { dlg.setAttribute('open', ''); }
			x.focus();
		});
		var mod = inner.closest('.et_pb_text') || inner;
		mod.parentNode.insertBefore(b, mod.nextSibling);
	});
})();
