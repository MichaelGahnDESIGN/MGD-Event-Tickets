/* Mail-Design: Medien wählen + Live-Vorschau */
(function () {
	'use strict';
	var form = document.getElementById('mc-mail-form'), frame = document.getElementById('mc-mail-frame'), smp = document.getElementById('mc-sample');
	if (!form || !frame) { return; }
	var timer;

	// Vorschau laden (aktuelle Formularwerte)
	function load() {
		var fd = new FormData(form);
		fd.set('action', 'mc_mail_preview');
		fd.set('_ajax_nonce', window.mcMail.nonce);
		fd.set('sample', smp.value);
		fetch(window.mcMail.ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { return r.text(); })
			.then(function (h) { frame.srcdoc = h; });
	}
	function later() { clearTimeout(timer); timer = setTimeout(load, 250); }
	form.addEventListener('input', later);
	form.addEventListener('change', later);
	smp.addEventListener('change', load);

	// Medien-Auswahl
	function pick(t) {
		var m = wp.media({ title: 'Bild wählen', library: { type: 'image' }, multiple: false });
		m.on('select', function () {
			var a = m.state().get('selection').first().toJSON();
			document.getElementById('mc-' + t + '-id').value = a.id;
			var i = document.getElementById('mc-' + t + '-prev');
			i.src = (a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url);
			i.style.display = '';
			later();
		});
		m.open();
	}
	Array.prototype.forEach.call(document.querySelectorAll('.mc-pick'), function (b) {
		b.addEventListener('click', function () { pick(b.getAttribute('data-target')); });
	});
	Array.prototype.forEach.call(document.querySelectorAll('.mc-clear'), function (b) {
		b.addEventListener('click', function () {
			var t = b.getAttribute('data-target');
			document.getElementById('mc-' + t + '-id').value = 0;
			document.getElementById('mc-' + t + '-prev').style.display = 'none';
			later();
		});
	});
	load();
})();
