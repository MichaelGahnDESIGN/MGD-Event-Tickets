<?php
defined( 'ABSPATH' ) || exit;

/* Mein Konto: Einstellungen + "Datenschutz & meine Daten" (Auskunft, Export, Löschung) */
class MC_Account {

	const EPS = array( 'meine-tickets' => 'Meine Tickets', 'einstellungen' => 'Einstellungen', 'meine-daten' => 'Datenschutz' );

	public static function init(): void {
		add_filter( 'woocommerce_get_query_vars', array( __CLASS__, 'vars' ) );
		add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'menu' ), 20 );
		add_filter( 'woocommerce_get_endpoint_url', array( __CLASS__, 'agenda_url' ), 10, 2 );
		add_action( 'woocommerce_account_meine-tickets_endpoint', array( __CLASS__, 'page_tickets' ) );
		add_action( 'woocommerce_account_einstellungen_endpoint', array( __CLASS__, 'page_settings' ) );
		add_action( 'woocommerce_account_meine-daten_endpoint', array( __CLASS__, 'page_privacy' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle' ), 5 );
		add_action( 'init', array( __CLASS__, 'flush_once' ), 99 );
	}

	public static function vars( array $v ): array {
		foreach ( array_keys( self::EPS ) as $e ) {
			$v[ $e ] = $e;
		}
		return $v;
	}

	// Rewrite-Reglen 1x pro Version neu schreiben
	public static function flush_once(): void {
		if ( get_option( 'mc_acc_rules' ) !== MC_VERSION ) {
			flush_rewrite_rules( false );
			update_option( 'mc_acc_rules', MC_VERSION, false );
		}
	}

	public static function menu( array $items ): array {
		$out = array(
			'dashboard'       => __( 'Übersicht', 'multichannel' ),
			'mc-agenda'       => __( 'Meine Agenda', 'multichannel' ),
			'edit-account'    => __( 'Mein Profil', 'multichannel' ),
			'meine-tickets'   => __( 'Meine Tickets', 'multichannel' ),
			'orders'          => __( 'Meine Bestellungen', 'multichannel' ),
			'edit-address'    => __( 'Adressen', 'multichannel' ),
			'einstellungen'   => __( 'Einstellungen', 'multichannel' ),
			'meine-daten'     => __( 'Datenschutz', 'multichannel' ),
			'customer-logout' => __( 'Abmelden', 'multichannel' ),
		);
		unset( $items['downloads'] );
		return $out + array_diff_key( $items, $out );
	}

	public static function agenda_url( $url, $endpoint ) {
		return 'mc-agenda' === $endpoint ? home_url( '/eigene-agenda-erstellen/' ) : $url;
	}

	private static function back( string $ep, string $msg, string $type = 'success' ): void {
		wc_add_notice( $msg, $type );
		wp_safe_redirect( wc_get_endpoint_url( $ep, '', wc_get_page_permalink( 'myaccount' ) ) );
		exit;
	}

	// Formulare auswerten, nur eingeloggt + Nonce
	public static function handle(): void {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['mc_acc'] ) || ! is_user_logged_in() ) {
			return;
		}
		$a = sanitize_key( wp_unslash( $_POST['mc_acc'] ) );
		if ( ! isset( $_POST['_mcnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_mcnonce'] ) ), 'mc_acc' ) ) {
			self::back( 'meine-daten', __( 'Die Seite war zu lange offen. Bitte noch einmal versuchen.', 'multichannel' ), 'error' );
		}
		$u = wp_get_current_user();
		if ( 'save_settings' === $a ) {
			$on = ! empty( $_POST['favs_on'] );
			update_user_meta( $u->ID, 'mc_favs_off', $on ? '' : '1' );
			if ( ! $on ) {
				delete_user_meta( $u->ID, MC_Favs::META );
			}
			self::back( 'einstellungen', __( 'Einstellungen gespeichert.', 'multichannel' ) );
		}
		if ( 'del_favs' === $a ) {
			delete_user_meta( $u->ID, MC_Favs::META );
			self::back( 'meine-daten', __( 'Deine gemerkten Programmpunkte wurden gelöscht.', 'multichannel' ) );
		}
		if ( in_array( $a, array( 'req_export', 'req_erase' ), true ) ) {
			$type = 'req_export' === $a ? 'export_personal_data' : 'remove_personal_data';
			$id   = wp_create_user_request( $u->user_email, $type );
			if ( is_wp_error( $id ) ) {
				self::back( 'meine-daten', __( 'Für diese Anfrage gibt es schon einen offenen Antrag (siehe unten).', 'multichannel' ), 'notice' );
			}
			wp_send_user_request( $id );
			self::back( 'meine-daten', __( 'Wir haben dir eine E-Mail geschickt. Bitte bestätige den Antrag über den Link in der E-Mail.', 'multichannel' ) );
		}
	}

	private static function nonce( string $action, string $label, string $class = 'mc-acc-btn' ): string {
		return '<form method="post" class="mc-acc-form"><input type="hidden" name="mc_acc" value="' . esc_attr( $action ) . '"><input type="hidden" name="_mcnonce" value="' . esc_attr( wp_create_nonce( 'mc_acc' ) ) . '"><button type="submit" class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</button></form>';
	}

	// Meine Tickets: alle Bestellungen mit Teilnehmer-Formular + PDF Download, jederzeit
	public static function page_tickets(): void {
		$orders = wc_get_orders( array( 'customer_id' => get_current_user_id(), 'status' => MC_Tickets::active_statuses(), 'limit' => 50, 'orderby' => 'date', 'order' => 'DESC' ) );
		$back   = wc_get_endpoint_url( 'meine-tickets', '', wc_get_page_permalink( 'myaccount' ) );
		$shown  = 0;
		echo '<h2>' . esc_html__( 'Meine Tickets', 'multichannel' ) . '</h2><p>' . esc_html__( 'Hier trägst du die Teilnehmer nach und lädst deine Tickets als PDF herunter. Das geht jederzeit.', 'multichannel' ) . '</p>';
		foreach ( $orders as $o ) {
			if ( empty( MC_Tickets::for_order( $o->get_id() ) ) ) {
				continue;
			}
			++$shown;
			echo '<h3 class="mc-ord-h">' . esc_html( sprintf( /* translators: %s Bestellnummer */ __( 'Bestellung #%s', 'multichannel' ), $o->get_order_number() ) ) . '</h3>';
			MC_WC::attendee_form( $o, $back );
		}
		if ( 0 === $shown ) {
			echo '<p>' . esc_html__( 'Du hast noch keine Tickets.', 'multichannel' ) . '</p>';
		}
	}

	public static function page_settings(): void {
		$on = '1' !== (string) get_user_meta( get_current_user_id(), 'mc_favs_off', true );
		echo '<div class="mc-acc-box"><h3>' . esc_html__( 'Einstellungen', 'multichannel' ) . '</h3><form method="post"><input type="hidden" name="mc_acc" value="save_settings"><input type="hidden" name="_mcnonce" value="' . esc_attr( wp_create_nonce( 'mc_acc' ) ) . '">'
			. '<label class="mc-acc-check"><input type="checkbox" name="favs_on" value="1"' . checked( $on, true, false ) . '> <span><strong>' . esc_html__( 'Meine Agenda in meinem Konto speichern', 'multichannel' ) . '</strong><br>' . esc_html__( 'Gemerkte Programmpunkte sind dann auf allen Geräten da. Wenn du das abschaltest, löschen wir die gespeicherte Auswahl aus deinem Konto. Im Browser bleibt sie erhalten.', 'multichannel' ) . '</span></label>'
			. '<p><button type="submit" class="mc-acc-btn">' . esc_html__( 'Speichern', 'multichannel' ) . '</button></p></form>'
			. '<p>' . esc_html__( 'Name, E-Mail-Adresse und Passwort änderst du unter', 'multichannel' ) . ' <a href="' . esc_url( wc_get_endpoint_url( 'edit-account' ) ) . '">' . esc_html__( 'Mein Profil', 'multichannel' ) . '</a>.</p></div>';
	}

	private static function row( string $what, string $val, string $why, string $how ): string {
		return '<tr><th scope="row">' . esc_html( $what ) . '</th><td>' . $val . '</td><td>' . esc_html( $why ) . '</td><td>' . esc_html( $how ) . '</td></tr>';
	}

	private static function requests( string $email ): string {
		$lab = array( 'request-pending' => 'wartet auf deine Bestätigung per E-Mail', 'request-confirmed' => 'bestätigt, wird von uns bearbeitet', 'request-completed' => 'erledigt', 'request-failed' => 'fehlgeschlagen' );
		$out = '';
		foreach ( get_posts( array( 'post_type' => 'user_request', 'post_status' => array_keys( $lab ), 'title' => $email, 'numberposts' => 10, 'orderby' => 'date', 'order' => 'DESC' ) ) as $p ) {
			$out .= '<li>' . esc_html( wp_date( 'd.m.Y', strtotime( $p->post_date ) ) . ' – ' . ( 'export_personal_data' === $p->post_name ? 'Datenauskunft/Export' : 'Löschung' ) . ': ' . ( $lab[ $p->post_status ] ?? '' ) ) . '</li>';
		}
		return $out ? '<h4>' . esc_html__( 'Deine Anträge', 'multichannel' ) . '</h4><ul>' . $out . '</ul>' : '';
	}

	public static function page_privacy(): void {
		$u   = wp_get_current_user();
		$fav = count( MC_Favs::ids( $u->ID ) );
		$ord = function_exists( 'wc_get_customer_order_count' ) ? (int) wc_get_customer_order_count( $u->ID ) : 0;
		$adr = trim( implode( ', ', array_filter( array( get_user_meta( $u->ID, 'billing_company', true ), trim( get_user_meta( $u->ID, 'billing_first_name', true ) . ' ' . get_user_meta( $u->ID, 'billing_last_name', true ) ), get_user_meta( $u->ID, 'billing_address_1', true ), trim( get_user_meta( $u->ID, 'billing_postcode', true ) . ' ' . get_user_meta( $u->ID, 'billing_city', true ) ), get_user_meta( $u->ID, 'billing_phone', true ) ) ) ) );
		$dse = get_privacy_policy_url();
		$t   = '<div class="mc-acc-box"><h3>' . esc_html__( 'Datenschutz & meine Daten', 'multichannel' ) . '</h3><p>' . esc_html__( 'Hier siehst du, welche Daten wir zu deinem Konto speichern, wofür wir sie brauchen und wie lange. Du kannst Auskunft, Export und Löschung beantragen.', 'multichannel' ) . '</p>'
			. '<div class="mc-acc-scroll"><table class="mc-acc-table"><thead><tr><th>' . esc_html__( 'Daten', 'multichannel' ) . '</th><th>' . esc_html__( 'Gespeichert', 'multichannel' ) . '</th><th>' . esc_html__( 'Wofür / Rechtsgrundlage', 'multichannel' ) . '</th><th>' . esc_html__( 'Wie lange', 'multichannel' ) . '</th></tr></thead><tbody>'
			. self::row( 'Kontodaten', esc_html( $u->display_name . ', ' . $u->user_email . ' (Benutzername ' . $u->user_login . ', angelegt ' . wp_date( 'd.m.Y', strtotime( $u->user_registered ) ) . ')' ), 'Anmeldung und Vertragsabwicklung, Art. 6 Abs. 1 lit. b DSGVO', 'bis zur Löschung deines Kontos' )
			. self::row( 'Rechnungsdaten', esc_html( '' !== $adr ? $adr : 'keine gespeichert' ), 'Rechnung und Tickets, Art. 6 Abs. 1 lit. b DSGVO', 'bis zur Löschung des Kontos' )
			. self::row( 'Bestellungen und Rechnungen', esc_html( $ord . ' Bestellung(en)' ), 'Vertrag und gesetzliche Aufbewahrung, Art. 6 Abs. 1 lit. b und c DSGVO', 'bis zu 10 Jahre (Steuerrecht), danach Löschung' )
			. self::row( 'Gemerkte Programmpunkte', esc_html( $fav . ' gemerkt' ), 'Deine Agenda auf allen Geräten, Art. 6 Abs. 1 lit. a DSGVO (Einwilligung, Einstellung abschaltbar)', 'bis du sie löschst oder das Konto gelöscht wird' )
			. '</tbody></table></div>'
			. '<h4>' . esc_html__( 'Direkt erledigen', 'multichannel' ) . '</h4><div class="mc-acc-actions">'
			. ( $fav ? self::nonce( 'del_favs', __( 'Gemerkte Programmpunkte jetzt löschen', 'multichannel' ), 'mc-acc-btn mc-acc-ghost' ) : '' )
			. '<a class="mc-acc-btn mc-acc-ghost" href="' . esc_url( wc_get_endpoint_url( 'edit-account' ) ) . '">' . esc_html__( 'Kontodaten ändern', 'multichannel' ) . '</a><a class="mc-acc-btn mc-acc-ghost" href="' . esc_url( wc_get_endpoint_url( 'einstellungen' ) ) . '">' . esc_html__( 'Einstellungen', 'multichannel' ) . '</a>'
			. '<a class="mc-acc-btn mc-acc-ghost cmplz-show-banner" href="#">' . esc_html__( 'Cookie-Einstellungen', 'multichannel' ) . '</a></div>'
			. '<h4>' . esc_html__( 'Deine Rechte (Art. 15–21 DSGVO)', 'multichannel' ) . '</h4>'
			. '<p>' . esc_html__( 'Du hast das Recht auf Auskunft, Berichtigung, Löschung, Einschränkung der Verarbeitung, Datenübertragbarkeit und Widerspruch. Aus Sicherheitsgründen bestätigst du Anträge per E-Mail. Wir bearbeiten sie innerhalb eines Monats.', 'multichannel' ) . '</p>'
			. '<div class="mc-acc-actions">' . self::nonce( 'req_export', __( 'Meine Daten als Datei anfordern', 'multichannel' ) ) . self::nonce( 'req_erase', __( 'Löschung meiner Daten beantragen', 'multichannel' ), 'mc-acc-btn mc-acc-ghost' ) . '</div>'
			. '<p class="mc-acc-small">' . esc_html__( 'Bestellungen und Rechnungen müssen wir aus steuerrechtlichen Gründen bis zu 10 Jahre aufbewahren. Sie werden dann nur gesperrt und nicht gelöscht. Alles andere löschen wir.', 'multichannel' ) . '</p>'
			. self::requests( $u->user_email )
			. '<p class="mc-acc-small">' . ( $dse ? '<a href="' . esc_url( $dse ) . '">' . esc_html__( 'Datenschutzerklärung', 'multichannel' ) . '</a> · ' : '' ) . '<a href="' . esc_url( home_url( '/kontakt/' ) ) . '">' . esc_html__( 'Kontakt zum Datenschutz', 'multichannel' ) . '</a> · ' . esc_html__( 'Du kannst dich auch bei der zuständigen Datenschutz-Aufsichtsbehörde beschweren (Art. 77 DSGVO).', 'multichannel' ) . '</p></div>';
		echo $t; // phpcs:ignore WordPress.Security.EscapeOutput -- Teile oben einzeln maskiert
		// Complianz hat keinen Link-Handler, Knopf klickt den schwebenden "Einwilligung verwalten" Button
		echo '<script>document.addEventListener("click",function(e){var a=e.target.closest(".cmplz-show-banner");if(!a){return}e.preventDefault();var b=document.querySelector("#cmplz-manage-consent .cmplz-manage-consent")||document.querySelector(".cmplz-manage-consent");if(b){b.click()}else{alert("Die Cookie-Einstellungen sind gerade nicht verfügbar.")}});</script>';
	}
}
