/* Profile & Einladungen: Tabs, Suche, Filter, Sortierung */
(function () {
	'use strict';
	var bar = document.getElementById('mc-pfb');
	if (!bar) { return; }
	var q = document.getElementById('mc-pfb-q'), kind = document.getElementById('mc-pfb-kind'), cnt = document.getElementById('mc-pfb-count');
	var state = { tab: 'profiles', status: { profiles: '', invites: '' } };

	function pane() { return document.querySelector('.mc-pf-pane[data-pane="' + state.tab + '"]'); }

	// Filter anwenden
	function apply() {
		var p = pane(), rows = p ? p.querySelectorAll('tbody tr') : [], term = q.value.trim().toLowerCase(), shown = 0;
		Array.prototype.forEach.call(rows, function (r) {
			var ok = (!term || r.getAttribute('data-q').indexOf(term) > -1)
				&& (!kind.value || r.getAttribute('data-kind') === kind.value)
				&& (!state.status[state.tab] || r.getAttribute('data-status') === state.status[state.tab]);
			r.hidden = !ok;
			if (ok) { shown++; }
		});
		var none = p && p.querySelector('.mc-pf-none');
		if (none) { none.hidden = shown > 0 || !rows.length; }
		cnt.textContent = rows.length ? (shown + ' von ' + rows.length) : '';
	}

	function setTab(t) {
		state.tab = t;
		Array.prototype.forEach.call(bar.querySelectorAll('.mc-pfb-tab'), function (b) { b.classList.toggle('is-on', b.getAttribute('data-tab') === t); });
		Array.prototype.forEach.call(document.querySelectorAll('.mc-pf-pane'), function (s) { s.hidden = s.getAttribute('data-pane') !== t; });
		Array.prototype.forEach.call(bar.querySelectorAll('.mc-pfb-chips'), function (c) { c.hidden = c.getAttribute('data-for') !== t; });
		try { history.replaceState(null, '', '#' + t); } catch (e) { /* egal */ }
		apply();
	}

	Array.prototype.forEach.call(bar.querySelectorAll('.mc-pfb-tab'), function (b) { b.addEventListener('click', function () { setTab(b.getAttribute('data-tab')); }); });
	Array.prototype.forEach.call(bar.querySelectorAll('.mc-pfb-chips'), function (box) {
		box.addEventListener('click', function (e) {
			var c = e.target.closest('.mc-chip');
			if (!c) { return; }
			state.status[box.getAttribute('data-for')] = c.getAttribute('data-status');
			Array.prototype.forEach.call(box.querySelectorAll('.mc-chip'), function (x) { x.classList.toggle('is-on', x === c); });
			apply();
		});
	});
	q.addEventListener('input', apply);
	kind.addEventListener('change', apply);
	document.getElementById('mc-pfb-reset').addEventListener('click', function () {
		q.value = ''; kind.value = '';
		state.status = { profiles: '', invites: '' };
		Array.prototype.forEach.call(bar.querySelectorAll('.mc-pfb-chips'), function (box) {
			Array.prototype.forEach.call(box.querySelectorAll('.mc-chip'), function (x, i) { x.classList.toggle('is-on', i === 0); });
		});
		apply();
	});

	// Sortieren per Klick auf Spaltenkopf
	Array.prototype.forEach.call(document.querySelectorAll('.mc-pf-tbl th[data-sort]'), function (th) {
		th.addEventListener('click', function () {
			var tb = th.closest('table'), i = parseInt(th.getAttribute('data-sort'), 10), dir = th.getAttribute('data-dir') === 'asc' ? 'desc' : 'asc';
			var rows = Array.prototype.slice.call(tb.tBodies[0].rows);
			rows.sort(function (a, b) {
				var x = (a.cells[i].getAttribute('data-v') || a.cells[i].textContent).trim().toLowerCase(), y = (b.cells[i].getAttribute('data-v') || b.cells[i].textContent).trim().toLowerCase();
				return (x < y ? -1 : x > y ? 1 : 0) * (dir === 'asc' ? 1 : -1);
			});
			rows.forEach(function (r) { tb.tBodies[0].appendChild(r); });
			Array.prototype.forEach.call(tb.querySelectorAll('th'), function (h) { h.removeAttribute('data-dir'); });
			th.setAttribute('data-dir', dir);
		});
	});

	var h0 = location.hash.replace('#', '');
	setTab(['invites', 'approve', 'nolink'].indexOf(h0) > -1 ? h0 : 'profiles');
})();
