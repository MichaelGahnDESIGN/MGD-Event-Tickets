/* Mail-Texte: Live-Vorschau beim Tippen + Platzhalter einfügen */
(function () {
	'use strict';
	var form = document.getElementById('mc-txt-form'), frame = document.getElementById('mc-txt-frame');
	if (!form || !frame) { return; }
	var body = document.getElementById('mc-txt-body'), timer;

	function load() {
		if (window.tinyMCE) { window.tinyMCE.triggerSave(); } // Editor Inhalt ins Feld
		var fd = new FormData(form);
		fd.set('action', 'mc_mailtext_preview');
		fd.set('_ajax_nonce', window.mcMailTxt.nonce);
		fetch(window.mcMailTxt.ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { return r.text(); })
			.then(function (h) { frame.srcdoc = h; });
	}
	function later() { clearTimeout(timer); timer = setTimeout(load, 250); }
	form.addEventListener('input', later);
	// Editor (langer Infoblock) > Vorschau beim Tippen
	if (window.jQuery) {
		window.jQuery(document).on('tinymce-editor-init', function (e, ed) {
			if (ed.id === 'mc-txt-body') { ed.on('keyup change undo redo SetContent', later); }
		});
	}

	// Platzhalter an der Cursor-Stelle einfügen
	Array.prototype.forEach.call(document.querySelectorAll('.mc-ph'), function (b) {
		b.addEventListener('click', function () {
			var p = b.getAttribute('data-ph'), ed = window.tinyMCE && window.tinyMCE.get('mc-txt-body');
			if (ed && !ed.isHidden()) { ed.execCommand('mceInsertContent', false, p); later(); return; } // Editor
			var s = body.selectionStart || 0, e = body.selectionEnd || 0;
			body.value = body.value.slice(0, s) + p + body.value.slice(e);
			body.focus(); body.selectionStart = body.selectionEnd = s + p.length;
			later();
		});
	});
	load();
})();
