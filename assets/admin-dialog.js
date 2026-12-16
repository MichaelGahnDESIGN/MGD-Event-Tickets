/* Modal statt Browser-Abfrage: Bestätigen (data-mc-confirm) und Testmail Empfänger (data-mc-test) */
(function () {
	'use strict';
	var box, cur;

	// Fenster einmal bauen
	function build() {
		box = document.createElement('div');
		box.className = 'mc-dlg';
		box.hidden = true;
		box.innerHTML = '<div class="mc-dlg-win" role="dialog" aria-modal="true" aria-labelledby="mc-dlg-t">'
			+ '<h2 id="mc-dlg-t"></h2><p class="mc-dlg-text"></p>'
			+ '<p class="mc-dlg-in"><input type="email" placeholder="name@firma.de" autocomplete="off"><span class="mc-dlg-err"></span></p>'
			+ '<div class="mc-dlg-btns"><button type="button" class="button mc-dlg-no">Abbrechen</button> <button type="button" class="button button-primary mc-dlg-ok"></button></div></div>';
		document.body.appendChild(box);
		box.addEventListener('click', function (e) { if (e.target === box || e.target.classList.contains('mc-dlg-no')) { close(); } });
		box.querySelector('.mc-dlg-ok').addEventListener('click', ok);
		box.querySelector('input').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); ok(); } });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !box.hidden) { close(); } });
	}
	function close() { box.hidden = true; cur = null; }
	function open(o) {
		if (!box) { build(); }
		cur = o;
		box.querySelector('h2').textContent = o.title;
		box.querySelector('.mc-dlg-text').textContent = o.text;
		var inp = box.querySelector('input'), wrap = box.querySelector('.mc-dlg-in');
		wrap.style.display = o.input ? '' : 'none';
		inp.value = '';
		box.querySelector('.mc-dlg-err').textContent = '';
		var b = box.querySelector('.mc-dlg-ok');
		b.textContent = o.ok;
		b.className = 'button mc-dlg-ok ' + (o.danger ? 'mc-dlg-danger' : 'button-primary');
		box.hidden = false;
		(o.input ? inp : b).focus();
	}
	function ok() {
		if (!cur) { return; }
		var v = '', inp = box.querySelector('input');
		if (cur.input) {
			v = inp.value.trim();
			if (v !== '' && !inp.checkValidity()) { box.querySelector('.mc-dlg-err').textContent = 'Das ist keine gültige E-Mail-Adresse.'; return; }
		}
		var go = cur.go; close(); go(v);
	}

	// Formular abschicken, mit dem Wert des gedrückten Knopfs
	function submit(f, b) {
		if (f.requestSubmit) { f.requestSubmit(b); return; }
		if (b.name) { var h = document.createElement('input'); h.type = 'hidden'; h.name = b.name; h.value = b.value; f.appendChild(h); }
		f.submit();
	}

	// Für andere Skripte: window.mcConfirm({title,text,ok,go})
	window.mcConfirm = function (o) { open({ title: o.title || 'Wirklich?', text: o.text || '', ok: o.ok || 'Ja', danger: true, go: o.go }); };

	document.addEventListener('click', function (e) {
		var b = e.target.closest ? e.target.closest('[data-mc-confirm],[data-mc-test]') : null;
		if (!b || !b.form) { return; }
		e.preventDefault();
		var f = b.form;
		if (b.hasAttribute('data-mc-test')) {
			open({ title: 'Testmail senden', text: 'An welche E-Mail-Adresse soll die Testmail gehen? Leer lassen = an dich selbst.', input: true, ok: 'Testmail senden',
				go: function (v) { var t = f.querySelector('input[name=to]'); if (t) { t.value = v; } submit(f, b); } });
		} else {
			open({ title: b.getAttribute('data-mc-title') || 'Wirklich?', text: b.getAttribute('data-mc-confirm'), ok: b.getAttribute('data-mc-ok') || 'Ja', danger: true,
				go: function () { submit(f, b); } });
		}
	});
})();
