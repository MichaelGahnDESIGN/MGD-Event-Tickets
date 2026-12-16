<?php
defined( 'ABSPATH' ) || exit;

// Mail-Empfänger fürs Team: alle Besucher-Mails (Kontakt, Anfragen, Bestellungen, Konten) nur an 1 Adresse
// Ticketverkäufe zusätzlich an eine zweite, sonst bekommt keiner was
// Schalter in Multichannel > E-Mails > Empfänger & Angaben (Standard aus, damit beim Testen nix rausgeht)
class MC_Mail_Routing {

	public static function init(): void {
		add_action( 'admin_post_mc_save_mailroute', array( __CLASS__, 'save' ) );
		// WC Team-Mails (neue Bestellung, storniert, fehlgeschlagen)
		foreach ( array( 'new_order', 'cancelled_order', 'failed_order' ) as $id ) {
			add_filter( 'woocommerce_email_recipient_' . $id, array( __CLASS__, 'tickets' ), 99 );
		}
		// WP selbst: Admin-Adresse = Technik-Adresse (Updates, Login-Warnungen ...), ohne Technik-Adresse = Team
		add_filter( 'option_admin_email', array( __CLASS__, 'admin_mail' ), 99 );
		// was keine Technik ist, bleibt beim Team
		foreach ( array( 'new_withdrawal_request', 'deleted_withdrawal_request', 'sab_document_admin', 'low_stock', 'no_stock', 'backorder' ) as $id ) {
			add_filter( 'woocommerce_email_recipient_' . $id, array( __CLASS__, 'business' ), 99 );
		}
		add_filter( 'user_request_confirmed_email_to', array( __CLASS__, 'business' ), 99 );
		add_filter( 'wp_new_user_notification_email_admin', array( __CLASS__, 'new_user' ), 99 );
		// Hinweis im Dashboard solange Regel aus
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
	}

	// gelbe Warnung nur auf Multichannel-Seiten, wegklickbar (pro Nutzer)
	public static function notice(): void {
		if ( self::on() || ! current_user_can( 'mc_settings' ) ) {
			return;
		}
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( 0 !== strpos( $page, 'mc-' ) && 'multichannel' !== $page ) {
			return;
		}
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'mc-emails' === $page && 'test' === $tab ) {
			return; // dort steht die Regel selbst
		}
		$uid = get_current_user_id();
		if ( isset( $_GET['mc_hide_route'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'mc_hide_route' ) ) { // phpcs:ignore
			update_user_meta( $uid, 'mc_hide_route', 1 );
			return;
		}
		if ( get_user_meta( $uid, 'mc_hide_route', true ) ) {
			return;
		}
		$url  = admin_url( 'admin.php?page=mc-emails&tab=test#mc-mailroute' );
		$hide = wp_nonce_url( add_query_arg( 'mc_hide_route', 1 ), 'mc_hide_route' );
		echo '<div class="notice notice-info"><p><strong>' . esc_html__( 'Noch eine Sache vor dem Livegang:', 'multichannel' ) . '</strong> '
			. esc_html__( 'Mails an euch (Kontaktformular, Anfragen, neue Bestellungen) gehen gerade an die normale Admin-Adresse der Website. Trag unter E-Mails ein, wer sie bekommen soll. Zum Testen kannst du es so lassen.', 'multichannel' )
			. ' <a href="' . esc_url( $url ) . '">' . esc_html__( 'Jetzt eintragen', 'multichannel' ) . '</a> &middot; <a href="' . esc_url( $hide ) . '">' . esc_html__( 'Hinweis ausblenden', 'multichannel' ) . '</a></p></div>';
	}

	private static function on(): bool {
		return (bool) (int) MC_DB::setting( 'mail_route_on', 0 );
	}

	// Team-Hauptadresse (leer wenn Regel aus oder Adresse ungültig)
	public static function team(): string {
		$m = sanitize_email( (string) MC_DB::setting( 'mail_team', '' ) );
		return self::on() && is_email( $m ) ? $m : '';
	}

	// Adresse für technische Mails (leer wenn Regel aus oder nix eingetragen)
	public static function tech(): string {
		$m = sanitize_email( (string) MC_DB::setting( 'mail_tech', '' ) );
		return '' !== self::team() && is_email( $m ) ? $m : '';
	}

	public static function admin_mail( $v ) {
		$t = self::tech();
		return '' !== $t ? $t : ( '' !== self::team() ? self::team() : $v );
	}

	public static function business( $to ) {
		return '' !== self::tech() ? self::team() : $to;
	}

	public static function new_user( $mail ) {
		return is_array( $mail ) && '' !== self::tech() ? array_merge( $mail, array( 'to' => self::team() ) ) : $mail;
	}

	// Ticketverkäufe: Team + zweite Adresse
	public static function tickets( $r ) {
		$t = self::team();
		if ( '' === $t ) {
			return $r;
		}
		$x = sanitize_email( (string) MC_DB::setting( 'mail_tickets_extra', '' ) );
		return is_email( $x ) && 0 !== strcasecmp( $x, $t ) ? $t . ', ' . $x : $t;
	}

	public static function save(): void {
		if ( ! current_user_can( 'mc_settings' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mc_save_mailroute' );
		$cur   = (array) get_option( 'mc_settings', MC_Install::default_settings() );
		$team  = isset( $_POST['mail_team'] ) ? sanitize_email( wp_unslash( $_POST['mail_team'] ) ) : '';
		$extra = isset( $_POST['mail_tickets_extra'] ) ? sanitize_email( wp_unslash( $_POST['mail_tickets_extra'] ) ) : '';
		$tech  = isset( $_POST['mail_tech'] ) ? sanitize_email( wp_unslash( $_POST['mail_tech'] ) ) : '';
		$on    = ! empty( $_POST['mail_route_on'] ) ? 1 : 0;
		if ( $on && ! is_email( $team ) ) {
			MC_Actions::flash( 'error', __( 'Zum Einschalten bitte eine gültige Team-Adresse eintragen.', 'multichannel' ) );
		} else {
			update_option( 'mc_settings', array_merge( $cur, array( 'mail_route_on' => $on, 'mail_team' => $team, 'mail_tickets_extra' => $extra, 'mail_tech' => $tech ) ) );
			MC_DB::audit( 'mailroute_save', 'settings', 0 );
			MC_Actions::flash( 'ok', $on ? __( 'Gespeichert. Ab jetzt gehen Team-Mails nur an diese Adressen.', 'multichannel' ) : __( 'Gespeichert. Die Regel ist aus.', 'multichannel' ) );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=mc-emails&tab=test' ) );
		exit;
	}
}
