/* Individuelle E-Mail: Live-Vorschau, Empfänger zählen, vor dem Senden fragen */
(function () {
	'use strict';
	var form = document.getElementById('mc-cm-form'), frame = document.getElementById('mc-cm-frame');
	if (!form || !frame) { return; }
	var cnt = document.getElementById('mc-cm-count'), send = document.getElementById('mc-cm-send'), timer, n = 0;

	function load() {
		if (window.tinyMCE) { window.tinyMCE.triggerSave(); }
		var fd = new FormData(form);
		fd.set('action', 'mc_mailcustom_preview');
		fetch(window.mcMailCustom.ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { n = parseInt(r.headers.get('X-MC-Count') || '0', 10) || 0; return r.text(); })
			.then(function (h) { frame.srcdoc = h; cnt.textContent = n; send.disabled = (n < 1 || n > 200); });
	}
	function later() { clearTimeout(timer); timer = setTimeout(load, 300); }
	form.addEventListener('input', later);
	form.addEventListener('change', later);
	if (window.jQuery) {
		window.jQuery(document).on('tinymce-editor-init', function (e, ed) {
			if (ed.id === 'mc-cm-body') { ed.on('keyup change undo redo SetContent', later); }
		});
	}
	// nicht aus Versehen senden > Modal (admin-dialog.js), Text mit Anzahl
	function sendText() { send.setAttribute('data-mc-confirm', 'Die Mail wird an ' + n + ' Empfänger verschickt. Das kann man nicht zurücknehmen.'); }
	send.addEventListener('mouseenter', sendText); send.addEventListener('focus', sendText); send.addEventListener('mousedown', sendText);
	load();
})();
