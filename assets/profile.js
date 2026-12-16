/* Profil-Editor - Vorschau, Zeichenzähler, Modus Link/Profil */
(function () {
	'use strict';
	var form = document.getElementById('mc-pf-form');
	if (!form) { return; }

	// Zeichenzähler
	var ta = document.getElementById('mc-pf-text'), n = document.getElementById('mc-pf-n');
	if (ta && n) { var c = function () { n.textContent = ta.value.length; }; ta.addEventListener('input', c); c(); }

	// Bild-Vorschau, Logos nur SVG (Limit 1MB/4MB)
	[].forEach.call(form.querySelectorAll('input[type=file]'), function (inp) {
		inp.addEventListener('change', function () {
			var f = inp.files && inp.files[0], img = form.querySelector('.' + inp.getAttribute('data-prev'));
			if (!f) { return; }
			var png = inp.getAttribute('data-png') && /\.png$/i.test(f.name); // Speaker dürfen PNG-Logos
			var eps = inp.getAttribute('data-eps') && /\.eps$/i.test(f.name); // wird auf dem Server zu SVG
			if (inp.getAttribute('data-svg') && !png && !eps && !/\.svg$/i.test(f.name)) { alert(inp.getAttribute('data-png') ? 'Logos bitte als SVG- oder PNG-Datei hochladen.' : 'Logos bitte nur als SVG-Datei hochladen.'); inp.value = ''; return; }
			if (f.size > (eps ? 5242880 : inp.getAttribute('data-svg') && !png ? 1048576 : 4194304)) { alert('Die Datei ist zu groß.'); inp.value = ''; return; }
			if (img && eps) { img.hidden = true; } // EPS kann der Browser nicht zeigen
			else if (img) { img.src = URL.createObjectURL(f); img.hidden = false; }
		});
	});

	// Speaker: Foto oder Logo mindestens eins
	var ph = form.querySelector('input[name=photo]'), lg = form.querySelector('input[name=logo]');
	if (ph && lg) {
		form.addEventListener('submit', function (e) {
			function has(inp, cls, rm) {
				var im = form.querySelector('.' + cls), r = form.querySelector('input[name=' + rm + ']');
				return (inp.files && inp.files.length) || (im && !im.hidden && im.getAttribute('src') && !(r && r.checked));
			}
			if (!has(ph, 'mc-pf-prev-photo', 'remove_photo') && !has(lg, 'mc-pf-prev-logo', 'remove_logo')) {
				e.preventDefault();
				alert('Bitte lade mindestens ein Foto oder ein Firmenlogo hoch. Eins von beidem reicht.');
			}
		});
	}

	// bei Nur Link Text + Social ausblenden
	var radios = form.querySelectorAll('input[name=mode]'), box = form.querySelector('.mc-pf-profile-only');
	function mode() {
		if (!radios.length || !box) { return; }
		var v = form.querySelector('input[name=mode]:checked');
		box.hidden = !!(v && v.value === 'link');
	}
	[].forEach.call(radios, function (r) { r.addEventListener('change', mode); });
	mode();
})();
