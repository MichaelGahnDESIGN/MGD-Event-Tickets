<?php
defined( 'ABSPATH' ) || exit;

// Mail-Vorlagen (Betreff + Text) mit Platzhaltern, bearbeitbar unter Multichannel > E-Mails > Texte
class MC_Mail_Templates {

	const OPT = 'mc_mail_texts';
	const OFF = 'mc_mail_off'; // ausgeschaltete Mails (Schlüssel => 1)

	// Mails, die gerade gesperrt sind (Hash aus Betreff + Text)
	private static array $blocked = array();
	private static bool $skip     = false; // aktuelle Mail nicht senden

	public static function init(): void {
		add_action( 'admin_post_mc_mailtext_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_mc_mail_toggle', array( __CLASS__, 'toggle' ) ); // Reiter Aktiv / aus
		add_action( 'admin_post_mc_mailtext_reset', array( __CLASS__, 'reset' ) );
		add_action( 'admin_post_mc_mailtext_test', array( __CLASS__, 'test' ) );
		add_action( 'wp_ajax_mc_mailtext_preview', array( __CLASS__, 'preview' ) );
		add_action( 'wp_ajax_mc_mail_show', array( __CLASS__, 'show' ) ); // Vorschau-Modal in der Liste
		// Mail aus > nicht senden. Erkannt wird VOR Design/Editor (die ändern den Text), gestoppt bei pre_wp_mail
		add_filter( 'wp_mail', array( __CLASS__, 'mark' ), 0 );
		add_filter( 'pre_wp_mail', array( __CLASS__, 'gate' ), 10 );
	}

	// Aktiv? Standard ja
	public static function active( string $k ): bool {
		return empty( ( (array) get_option( self::OFF, array() ) )[ $k ] );
	}

	public static function set_active( string $k, bool $on ): void {
		$o = (array) get_option( self::OFF, array() );
		if ( $on ) {
			unset( $o[ $k ] );
		} else {
			$o[ $k ] = 1;
		}
		update_option( self::OFF, $o, false );
	}

	private static function hash( string $subject, string $body ): string {
		return md5( $subject . "\n" . $body );
	}

	// Vorlage aus > genau diese Mail vormerken (auch für Mails, die nicht über render() laufen)
	public static function block_if_off( string $key, string $subject, string $body ): void {
		if ( ! self::active( $key ) ) {
			self::$blocked[ self::hash( $subject, $body ) ] = 1;
		}
	}

	// erster wp_mail Filter: hier ist der Text noch unverändert (Test-Mails haben "[Test]" im Betreff und gehen durch)
	public static function mark( $atts ) {
		$m          = $atts['message'] ?? '';
		self::$skip = isset( self::$blocked[ self::hash( (string) ( $atts['subject'] ?? '' ), is_array( $m ) ? '' : (string) $m ) ] );
		return $atts;
	}

	public static function gate( $pre ) {
		$skip       = self::$skip;
		self::$skip = false;
		return $skip ? true : $pre;
	}

	// Alle Vorlagen: Schlüssel => Name, Gruppe, Betreff, Text, Platzhalter (Name => Beispiel)
	public static function all(): array {
		$link = home_url( '/profil-anlegen/?einladung=abc123' );
		$inv  = "{anrede},\n\n%s\n\nSo geht es (3 Minuten):\n1. Unten auf den Knopf klicken.\n2. Ein Passwort wählen.\n3. Foto, Text und Thema eintragen.\n\n{link}\n\n{konto_hinweis}Deine Seite ist zuerst nur ein Entwurf. Wir schauen kurz drüber und schalten sie dann für alle frei.\nDer Link ist nur für dich. Bitte nicht weitergeben.\n\nBis bald in {stadt}\nDas {team}";
		$ev   = MC_Event::name();
		$host = MC_Event::host();
		$date = MC_Event::date_de();
		$city = MC_Event::city();
		$inv  = str_replace( array( '{stadt}', '{team}' ), array( $city, MC_Event::team() ), $inv );
		$wl   = MC_Waitlist::defaults();
		$iv   = array( 'anrede' => 'Hallo Erika', 'name' => 'Erika', 'link' => $link, 'konto_hinweis' => '' );
		$base = array(
			'invite_speaker'    => array( 'Einladung Speaker', 'An Besucher und Partner', 'Dein Profil auf ' . $host . ' (Speaker)', sprintf( $inv, 'du bist als Speaker beim ' . $ev . ' am ' . $date . ' in ' . $city . ' dabei. Jetzt brauchen wir kurz ein paar Angaben von dir.' ), $iv ),
			'invite_exhibitor'  => array( 'Einladung Aussteller', 'An Besucher und Partner', 'Dein Profil auf ' . $host . ' (Aussteller)', sprintf( $inv, 'ihr seid als Aussteller beim ' . $ev . ' am ' . $date . ' in ' . $city . ' dabei. Jetzt brauchen wir kurz ein paar Angaben von euch.' ), $iv ),
			'profile_waiting'   => array( 'Profil wartet auf Freigabe', 'Intern (ans Team)', 'Bitte prüfen: Profil von {name} wartet auf Freigabe', "Hallo,\n\n{name} ({art}) hat ein Profil ausgefüllt. Es ist noch nicht auf der Webseite. Bitte schau kurz drüber und gib es frei.\n\n{link}\n\nSo geht es (ca. 2 Minuten):\n1. Auf den Knopf klicken und einloggen.\n2. Name, Firma, Foto, Logo und Text ansehen. Wichtig: Der Name stimmt, das Foto ist scharf, im Text steht keine Werbung und kein Fehler.\n3. Alles gut? Dann auf „Veröffentlichen“ klicken. Passt etwas nicht? Auf „Bearbeiten“ klicken und selbst korrigieren, oder der Person kurz schreiben. Dann einfach als Entwurf lassen.\n\nDanach: Das Profil erscheint auf der Webseite und die Person bekommt automatisch eine Mail.", array( 'name' => 'Erika Muster', 'art' => 'Speaker', 'link' => admin_url( 'admin.php?page=mc-profile&pruefen=1' ) ) ),
			'profile_changed'   => array( 'Profil geändert (wartet auf Freigabe)', 'Intern (ans Team)', 'Änderung wartet auf Freigabe: {name}', "Hallo,\n\n{name} ({art}) hat das Profil geändert. Die Änderung ist noch NICHT online, auf der Webseite steht weiter die alte Version. Bitte schau kurz drüber.\n\n{link}\n\nAlles gut? Auf „Änderung freigeben“ klicken, dann ist sie online. Passt etwas nicht? Auf „Verwerfen“ klicken oder die Person kurz anschreiben.", array( 'name' => 'Erika Muster', 'art' => 'Speaker', 'link' => admin_url( 'admin.php?page=mc-profile&pruefen=1' ) ) ),
			'profile_saved'     => array( 'Profil: Wir prüfen es (an Speaker/Aussteller)', 'An Besucher und Partner', 'Wir prüfen dein Profil', "{anrede},\n\ndanke, dein Profil ist bei uns angekommen. Wir schauen kurz drüber und schalten es dann frei.\n\nDu musst nichts weiter tun. Du hörst von uns, sobald dein Profil online ist.\n\nBis dahin kannst du deine Angaben jederzeit ändern:\n\n{link}\n\nBis bald in " . $city . "\nDas " . MC_Event::team(), array( 'anrede' => 'Hallo Erika', 'link' => MC_Profiles::edit_url() ) ),
			'profile_online'    => array( 'Profil: Ist online (an Speaker/Aussteller)', 'An Besucher und Partner', 'Dein Profil ist online', "{anrede},\n\ngute Nachrichten: Dein Profil ist jetzt auf " . $host . " online. Alle können es sehen.\n\n{link}\n\nDu musst nichts weiter tun. Wenn du etwas ändern möchtest, geht das jederzeit in deinem Konto.\n\nBis bald in " . $city . "\nDas " . MC_Event::team(), array( 'anrede' => 'Hallo Erika', 'link' => home_url( '/speaker/erika-muster/' ) ) ),
			'attendee_change_team' => array( 'Teilnehmerwechsel-Anfrage', 'Intern (ans Team)', '[' . $ev . '] Teilnehmerwechsel angefragt: Bestellung {bestellung}', "Bestellung: {bestellung}\nTicket: {ticket}\nKäufer: {kaeufer}\n\nBisher: {alt}\nNeu: {neu}\n\nNachricht: {nachricht}\n\nÄndern im Backend (" . mc_brand() . " → Tickets → Bearbeiten): {link}", array( 'bestellung' => '18999', 'ticket' => '2027-0001', 'kaeufer' => 'Erika Muster, Muster GmbH', 'alt' => 'Max Alt / Muster GmbH / max@example.com', 'neu' => 'Eva Neu / Muster GmbH / eva@example.com', 'nachricht' => 'Max ist krank.', 'link' => admin_url( 'admin.php?page=mc-tickets' ) ) ),
			'support_team'      => array( 'Support-Meldung (Problem melden)', 'Intern (ans Team)', '[' . $ev . '] Support: Problem von {name}', "Name: {name}\nE-Mail: {email}\nSeite: {seite}\n\n{text}", array( 'name' => 'Erika Muster', 'email' => 'erika@example.com', 'seite' => home_url( '/tickets/' ), 'text' => 'Der Knopf in der Kasse reagiert nicht.' ) ),
			'contact_team'      => array( 'Kontaktformular', 'Intern (ans Team)', '[' . $ev . '] Kontakt: {thema} von {name}', "Name: {name}\nFirma: {firma}\nE-Mail: {email}\nThema: {thema}\n\n{text}", array( 'name' => 'Erika Muster', 'firma' => 'Muster GmbH', 'email' => 'erika@example.com', 'thema' => 'Allgemein', 'text' => 'Hallo, ich habe eine Frage zum Event.' ) ),
			'waitlist_confirm'  => array( 'Warteliste: Bitte bestätigen', 'An Besucher und Partner', $wl['wl_confirm_subject'], $wl['wl_confirm_body'], array( 'name' => 'Erika Muster', 'event' => $ev, 'ticket' => 'Early-Bird-Ticket', 'link' => home_url( '/?mc_wl_confirm=1' ) ) ),
			'waitlist_notify'   => array( 'Warteliste: Tickets wieder da', 'An Besucher und Partner', $wl['wl_notify_subject'], $wl['wl_notify_body'], array( 'name' => 'Erika Muster', 'event' => $ev, 'ticket' => 'Early-Bird-Ticket', 'link' => home_url( '/tickets/' ) ) ),
			'coupon_default'    => array( 'Rabatt-Code (Standardtext im Versandformular)', 'An Besucher und Partner', 'Dein Rabatt-Code für den {event}', "Hallo,\n\nfür den {event} bekommst du einen Rabatt: {rabatt}.\n\nDein Code: {code}\nDirekt einlösen: {link}\nGültig bis: {gueltig}\n\nViele Grüße\n{absender}", array( 'event' => $ev, 'rabatt' => '20 %', 'code' => 'CODE-ABC123', 'link' => home_url( '/?rabatt=CODE-ABC123' ), 'gueltig' => MC_Event::date_de(), 'absender' => 'Max Beispiel' ) ),
			'exhibitor_team'    => array( 'Ausstelleranfrage', 'Intern (ans Team)', '[' . $ev . '] Ausstelleranfrage: {firma}', "Firma: {firma}\nAnsprechpartner: {name}\nE-Mail: {email}\nTelefon: {tel}\nWebsite: {url}\nStandgröße: {groesse}\n\n{text}", array( 'firma' => 'Muster GmbH', 'name' => 'Erika Muster', 'email' => 'erika@example.com', 'tel' => '0221 123456', 'url' => 'https://example.com', 'groesse' => 'ca. 6 m²', 'text' => 'Wir möchten gern ausstellen.' ) ),
			'order_steps'       => array( 'Bestellmail: So geht es weiter', 'An Besucher und Partner', '(Betreff wird nicht gebraucht)', "So geht es weiter:\n1. Teilnehmer eintragen: Trag für jedes Ticket den Namen der Person ein, die teilnimmt. Der Name kommt auf das Namensschild. Noch nicht ausgefüllte Tickets kannst du auch später einmalig vervollständigen.\n2. Ticket herunterladen: Direkt nach der Zahlung kannst du jedes Ticket als PDF herunterladen. Ein Ausdruck ist nicht nötig.\n\n{link}", array( 'link' => home_url( '/mein-konto/meine-tickets/' ) ) ),
			'attendee_reminder' => array( 'Erinnerung: Teilnehmer eintragen', 'An Besucher und Partner', 'Bitte trag die Teilnehmer für deine Tickets ein', "{anrede},\n\nfür deine Bestellung {bestellung} fehlen noch die Namen von {tickets}. Ohne Namen können wir die Namensschilder nicht drucken.\n\nDas dauert nur eine Minute. Unten auf den Knopf klicken, einloggen und die Namen eintragen.\n\n{link}\n\nDiese Erinnerung kommt einmal pro Woche, bis alle Namen eingetragen sind.\n\nBis bald in " . $city . "\nDas " . MC_Event::team() . "", array( 'anrede' => 'Hallo Erika', 'anzahl' => '2', 'tickets' => '2 Tickets', 'bestellung' => '#1234', 'link' => home_url( '/mein-konto/' ) ) ),
			'ticket_paid'       => array( 'Ticket freigeschaltet (nach Zahlung)', 'An Besucher und Partner', 'Dein Ticket ist freigeschaltet', "{anrede},\n\ndeine Zahlung ist bei uns angekommen. Deine Tickets sind jetzt freigeschaltet.\n\n{nummern}Über den Link unten kannst du jedes Ticket als PDF herunterladen und die Teilnehmer eintragen (falls noch nicht geschehen). Ein Ausdruck ist nicht nötig.\n\n{link}", array( 'anrede' => 'Hallo Erika', 'link' => home_url( '/mein-konto/meine-tickets/' ), 'nummern' => "Deine Ticket-Nummer: 2027-0001\n\n" ) ),
		);
		return array_merge( $base, MC_Mail_Woo::entries() ); // plus Shop-Mails
	}

	public static function labels(): array {
		return array(
			'anrede'        => 'Anrede, z. B. „Hallo Erika“ (leer = nur „Hallo“)',
			'name'          => 'Name',
			'link'          => 'Persönlicher Link (wird in der Mail zum Knopf)',
			'konto_hinweis' => 'Hinweis „Konto gibt es schon“ (nur wenn zutrifft)',
			'art'           => 'Art (Speaker/Aussteller)',
			'firma'         => 'Firma',
			'email'         => 'E-Mail',
			'thema'         => 'Thema',
			'text'          => 'Nachricht',
			'tel'           => 'Telefon',
			'url'           => 'Website',
			'groesse'       => 'Standgröße',
			'event'         => 'Name der Veranstaltung',
			'ticket'        => 'Name des Tickets',
			'rabatt'        => 'Höhe des Rabatts',
			'code'          => 'Rabatt-Code',
			'gueltig'       => 'Gültig bis',
			'absender'      => 'Name des Absenders',
			'anzahl'        => 'Anzahl fehlender Teilnehmer (Zahl)',
			'tickets'       => 'Fehlende Tickets, z. B. „2 Tickets“',
			'bestellung'    => 'Bestellnummer',
			'nummern'       => 'Ticket-Nummern, z. B. „Deine Ticket-Nummer: 2027-0001“ (leer, wenn es noch keine gibt)',
		);
	}

	// gespeicherte Fassung oder Standard
	public static function get( string $key ): array {
		$all = self::all();
		if ( ! isset( $all[ $key ] ) ) {
			return array( 'subject' => '', 'body' => '' );
		}
		if ( 0 === strpos( $key, 'wc_' ) ) {
			return MC_Mail_Woo::get( $key );
		}
		$wk = self::wl_map();
		if ( isset( $wk[ $key ] ) ) {
			$sj = trim( (string) MC_DB::setting( $wk[ $key ][0], '' ) );
			$bd = trim( (string) MC_DB::setting( $wk[ $key ][1], '' ) );
			return array( 'subject' => '' !== $sj ? $sj : $all[ $key ][2], 'body' => '' !== $bd ? $bd : $all[ $key ][3] );
		}
		$o = (array) get_option( self::OPT, array() );
		$s = isset( $o[ $key ]['subject'] ) && '' !== trim( (string) $o[ $key ]['subject'] ) ? (string) $o[ $key ]['subject'] : $all[ $key ][2];
		$b = isset( $o[ $key ]['body'] ) && '' !== trim( (string) $o[ $key ]['body'] ) ? (string) $o[ $key ]['body'] : $all[ $key ][3];
		return array( 'subject' => $s, 'body' => $b );
	}

	// Warteliste-Texte liegen weiter in den Einstellungen (wl_*), damit beide Editoren dasselbe zeigen
	private static function wl_map(): array {
		return array( 'waitlist_confirm' => array( 'wl_confirm_subject', 'wl_confirm_body' ), 'waitlist_notify' => array( 'wl_notify_subject', 'wl_notify_body' ) );
	}

	private static function put( string $k, string $subject, string $body ): void {
		if ( 0 === strpos( $k, 'wc_' ) ) {
			MC_Mail_Woo::put( $k, $subject, $body );
			return;
		}
		$wk = self::wl_map();
		if ( isset( $wk[ $k ] ) ) {
			$cur = (array) get_option( 'mc_settings', MC_Install::default_settings() );
			update_option( 'mc_settings', array_merge( $cur, array( $wk[ $k ][0] => $subject, $wk[ $k ][1] => $body ) ), false );
			return;
		}
		$o = (array) get_option( self::OPT, array() );
		if ( '' === $subject && '' === $body ) {
			unset( $o[ $k ] );
		} else {
			$o[ $k ] = array( 'subject' => $subject, 'body' => $body );
		}
		update_option( self::OPT, $o, false );
	}

	// geändert? (für das ✎ in der Liste)
	public static function is_custom( string $k ): bool {
		if ( 0 === strpos( $k, 'wc_' ) ) {
			return MC_Mail_Woo::is_custom( $k );
		}
		$wk = self::wl_map();
		if ( isset( $wk[ $k ] ) ) {
			return '' !== trim( (string) MC_DB::setting( $wk[ $k ][0], '' ) ) || '' !== trim( (string) MC_DB::setting( $wk[ $k ][1], '' ) );
		}
		return isset( ( (array) get_option( self::OPT, array() ) )[ $k ] );
	}

	// Platzhalter {name} ersetzen. Unbekannte bleiben stehen
	public static function fill( string $text, array $vars ): string {
		$map = array();
		foreach ( $vars as $k => $v ) {
			$map[ '{' . $k . '}' ] = (string) $v;
		}
		return strtr( $text, $map );
	}

	public static function render( string $key, array $vars ): array {
		$t = self::get( $key );
		if ( MC_Mail_Rich::is_rich( $t['body'] ) ) { // Text aus dem Editor: HTML, Werte escaped
			$r = array( 'subject' => self::fill( $t['subject'], $vars ), 'body' => MC_Mail_Rich::MARK . MC_Mail_Rich::fill( $t['body'], $vars ) );
		} else {
			$r = array( 'subject' => self::fill( $t['subject'], $vars ), 'body' => self::fill( $t['body'], $vars ) );
		}
		if ( in_array( $key, array( 'ticket_paid', 'attendee_reminder' ), true ) ) {
			$r['body'] = MC_Ticket_Requests::append_to_mail( $r['body'] );
		}
		self::block_if_off( $key, $r['subject'], $r['body'] );
		return $r;
	}

	private static function guard( string $nonce ): void {
		if ( ! current_user_can( 'mc_settings' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $nonce );
	}

	private static function key_from_post(): string {
		$k = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return isset( self::all()[ $k ] ) ? $k : 'invite_speaker';
	}

	private static function back( string $k ): void {
		wp_safe_redirect( admin_url( 'admin.php?page=mc-emails&tab=texte&vorlage=' . $k ) );
		exit;
	}

	// Schalter im Reiter "Aktiv / aus"
	public static function toggle(): void {
		self::guard( 'mc_mail_toggle' );
		$k = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
		if ( isset( self::all()[ $k ] ) ) {
			$on = ! empty( $_POST['on'] );
			self::set_active( $k, $on );
			MC_DB::audit( 'mail_toggle', 'settings', 0 );
			MC_Actions::flash( 'ok', sprintf( /* translators: %s: Mail */ $on ? __( 'Mail „%s" ist jetzt aktiv.', 'multichannel' ) : __( 'Mail „%s" ist jetzt aus.', 'multichannel' ), self::all()[ $k ][0] ) );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=mc-emails&tab=aktiv' ) );
		exit;
	}

	public static function save(): void {
		self::guard( 'mc_mailtext_save' );
		$k = self::key_from_post();
		if ( ! empty( $_POST['mail_active_field'] ) ) { // Haken "Aktiv" (nur wo es ihn gibt)
			self::set_active( $k, ! empty( $_POST['mail_active'] ) );
		}
		$bd = isset( $_POST['body'] ) ? wp_unslash( $_POST['body'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		self::put( $k, isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '', MC_Mail_Rich::kses( $bd ) ); // Texte kommen aus dem Editor (HTML)
		MC_DB::audit( 'mailtext_template_save', 'settings', 0 );
		MC_Actions::flash( 'ok', __( 'Mail-Text gespeichert.', 'multichannel' ) );
		self::back( $k );
	}

	public static function reset(): void {
		self::guard( 'mc_mailtext_reset' );
		$k = self::key_from_post();
		self::put( $k, '', '' );
		MC_Actions::flash( 'ok', __( 'Wieder auf den Standardtext gesetzt.', 'multichannel' ) );
		self::back( $k );
	}

	// Testmail mit der gespeicherten Fassung an den eigenen Account
	public static function test(): void {
		self::guard( 'mc_mailtext_test' );
		$k  = self::key_from_post();
		$r  = self::render( $k, self::all()[ $k ][4] );
		$u  = wp_get_current_user();
		$sj = $r['subject'];
		if ( in_array( $k, array( MC_Mail_Woo::GZD, 'order_steps' ), true ) ) { // Textteile: Betreff der Bestellbestätigung
			$pk = self::get( 'wc_customer_processing_order' );
			$sj = self::fill( $pk['subject'], self::all()['wc_customer_processing_order'][4] );
		}
		$to = isset( $_POST['to'] ) ? sanitize_email( wp_unslash( $_POST['to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$to = is_email( $to ) ? $to : $u->user_email;
		MC_Mail_Design::test_gate( $to );
		$ok = wp_mail( $to, '[Test] ' . $sj, $r['body'] );
		MC_Actions::flash( $ok ? 'ok' : 'error', $ok ? sprintf( /* translators: %s: Mail */ __( 'Testmail an %s gesendet.', 'multichannel' ), $to ) : __( 'Testmail konnte nicht gesendet werden.', 'multichannel' ) );
		self::back( $k );
	}

	// Live-Vorschau mit den Werten aus dem Editor (noch ungespeichert)
	public static function preview(): void {
		check_ajax_referer( 'mc_mailtext_preview' );
		if ( ! current_user_can( 'mc_settings' ) ) {
			wp_die( '', '', array( 'response' => 403 ) );
		}
		$k  = self::key_from_post();
		$v  = self::all()[ $k ][4];
		$sj = isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '';
		$s  = MC_Mail_Design::settings();
		header( 'Content-Type: text/html; charset=UTF-8' );
		$bd = MC_Mail_Rich::kses( isset( $_POST['body'] ) ? wp_unslash( $_POST['body'] ) : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$tt = MC_Mail_Woo::GZD === $k ? '' : self::fill( $sj, $v );
		echo MC_Mail_Design::build( $tt, MC_Mail_Rich::style( MC_Mail_Rich::fill( $bd, $v ), $s ), $s ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	// gespeicherte Fassung als fertige Mail (Liste > Vorschau-Modal), mit Beispielwerten
	public static function show(): void {
		check_ajax_referer( 'mc_mail_show' );
		if ( ! current_user_can( 'mc_settings' ) ) {
			wp_die( '', '', array( 'response' => 403 ) );
		}
		$k = isset( $_GET['key'] ) ? sanitize_key( wp_unslash( $_GET['key'] ) ) : '';
		if ( ! isset( self::all()[ $k ] ) ) {
			wp_die( '', '', array( 'response' => 404 ) );
		}
		$v = self::all()[ $k ][4];
		$t = self::get( $k );
		$s = MC_Mail_Design::settings();
		$bd = MC_Mail_Rich::kses( MC_Mail_Rich::to_html( (string) $t['body'] ) );
		header( 'Content-Type: text/html; charset=UTF-8' );
		echo MC_Mail_Design::build( self::fill( $t['subject'], $v ), MC_Mail_Rich::style( MC_Mail_Rich::fill( $bd, $v ), $s ), $s ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}
}
