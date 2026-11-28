// Admin: Sammelaktionen + Einstellungen-Suche
( function () {
	// Bulk - alle auswählen, Zähler, Lösch-Warnung
	document.querySelectorAll( '.mc-bulk-all' ).forEach( function ( all ) {
		var form = document.getElementById( all.dataset.form );
		var cbs = function () { return document.querySelectorAll( '.mc-bulk-cb[form="' + all.dataset.form + '"]' ); };
		var count = function () {
			var n = 0; cbs().forEach( function ( c ) { if ( c.checked ) { n++; } } );
			var el = form && form.querySelector( '.mc-bulk-n' );
			if ( el ) { el.textContent = n ? n + ' ausgewählt' : ''; }
		};
		all.addEventListener( 'change', function () { cbs().forEach( function ( c ) { c.checked = all.checked; } ); count(); } );
		cbs().forEach( function ( c ) { c.addEventListener( 'change', count ); } );
		if ( form ) {
			form.addEventListener( 'submit', function ( e ) {
				var n = 0; cbs().forEach( function ( c ) { if ( c.checked ) { n++; } } );
				var sel = form.querySelector( 'select[name=op]' );
				if ( ! n || ! sel.value ) { e.preventDefault(); alert( 'Bitte Einträge ankreuzen und eine Sammelaktion wählen.' ); return; }
				if ( sel.options[ sel.selectedIndex ].dataset.danger ) {
					var names = []; cbs().forEach( function ( c ) { if ( c.checked ) { names.push( c.dataset.label || ( '#' + c.value ) ); } } );
					var show = names.slice( 0, 8 ).join( '\n• ' ) + ( names.length > 8 ? '\n… und ' + ( names.length - 8 ) + ' weitere' : '' );
					if ( ! confirm( n + ' Einträge wirklich löschen?\n\n• ' + show + '\n\n(Danach 1 Stunde lang „Rückgängig“ möglich.)' ) ) { e.preventDefault(); }
				}
			} );
		}
	} );
	// Hilfe-Fenster (i)
	document.querySelectorAll( '.mc-help-btn' ).forEach( function ( b ) {
		var d = document.getElementById( b.dataset.dlg );
		b.addEventListener( 'click', function () { if ( d && d.showModal ) { d.showModal(); } } );
		if ( d ) {
			d.addEventListener( 'click', function ( e ) { if ( e.target === d || ( e.target.dataset && e.target.dataset.close ) ) { d.close(); } } );
		}
	} );
	// Suche in Einstellungen
	var inp = document.getElementById( 'mc-ssearch' ), list = document.getElementById( 'mc-ssearch-res' );
	if ( ! inp || ! window.mcSearchIdx ) { return; }
	inp.addEventListener( 'input', function () {
		var q = inp.value.trim().toLowerCase(), words = q.split( /\s+/ ).filter( Boolean );
		list.innerHTML = '';
		if ( ! words.length ) { list.hidden = true; return; }
		var hits = window.mcSearchIdx.filter( function ( i ) {
			var hay = ( i.t + ' ' + i.k + ' ' + i.g ).toLowerCase();
			return words.every( function ( w ) { return hay.indexOf( w ) > -1; } );
		} ).slice( 0, 8 );
		if ( ! hits.length ) { list.innerHTML = '<li class="mc-none">Nichts gefunden.</li>'; }
		hits.forEach( function ( i ) {
			var li = document.createElement( 'li' ), a = document.createElement( 'a' ), s = document.createElement( 'small' );
			a.href = i.u; a.textContent = i.t; s.textContent = i.g; li.appendChild( a ); li.appendChild( s ); list.appendChild( li );
		} );
		list.hidden = false;
	} );
	inp.addEventListener( 'keydown', function ( e ) {
		if ( 'Enter' === e.key ) { var a = list.querySelector( 'a' ); if ( a ) { location.href = a.href; } }
		if ( 'Escape' === e.key ) { list.hidden = true; }
	} );
}() );
