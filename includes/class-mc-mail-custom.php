<?php
defined( 'ABSPATH' ) || exit;

// Individuelle E-Mail: eigener Text im Mail-Design, Empfänger wählen oder eintippen (E-Mails > Individuelle E-Mail)
class MC_Mail_Custom {

	const CAP = 200; // max. Empfänger pro Versand
	const LOG = 'mc_mail_custom_log';

	public static function init(): void {
		add_action( 'admin_post_mc_mailcustom_send', array( __CLASS__, 'send' ) );
		add_action( 'admin_post_mc_mailcustom_test', array( __CLASS__, 'test' ) );
		add_action( 'wp_ajax_mc_mailcustom_preview', array( __CLASS__, 'preview' ) );
	}

	private static function guard( bool $ajax = false ): void {
		if ( ! current_user_can( 'mc_settings' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		$ajax ? check_ajax_referer( 'mc_mailcustom' ) : check_admin_referer( 'mc_mailcustom' );
	}

	// Teilnehmer mit E-Mail für die Auswahlliste
	public static function attendees(): array {
		global $wpdb;
		return (array) $wpdb->get_results( 'SELECT id, attendee_name, attendee_company, attendee_email FROM ' . MC_DB::t( 'tickets' ) . " WHERE status <> 'cancelled' AND attendee_email <> '' ORDER BY attendee_name ASC LIMIT 1000", ARRAY_A ); // phpcs:ignore WordPress.DB
	}

	// Empfänger aus Gruppen, Auswahl und freien Adressen (ohne Doppelte)
	public static function recipients( array $in ): array {
		global $wpdb;
		$t   = MC_DB::t( 'tickets' );
		$out = array();
		$add = static function ( string $m ) use ( &$out ): void {
			$m = strtolower( trim( $m ) );
			if ( is_email( $m ) ) {
				$out[ $m ] = true;
			}
		};
		if ( ! empty( $in['grp_info'] ) ) { // nur mit Haken "wichtige Infos"
			foreach ( (array) $wpdb->get_col( "SELECT attendee_email FROM {$t} WHERE status <> 'cancelled' AND info_ok = 1 AND attendee_email <> ''" ) as $m ) { // phpcs:ignore WordPress.DB
				$add( (string) $m );
			}
		}
		if ( ! empty( $in['grp_buyers'] ) && function_exists( 'wc_get_order' ) ) {
			foreach ( (array) $wpdb->get_col( "SELECT DISTINCT order_id FROM {$t} WHERE status <> 'cancelled'" ) as $oid ) { // phpcs:ignore WordPress.DB
				$o = wc_get_order( (int) $oid );
				if ( $o ) {
					$add( (string) $o->get_billing_email() );
				}
			}
		}
		$ids = array_filter( array_map( 'absint', (array) ( $in['pick'] ?? array() ) ) );
		if ( $ids ) {
			$ph = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
			foreach ( (array) $wpdb->get_col( $wpdb->prepare( "SELECT attendee_email FROM {$t} WHERE id IN ({$ph})", $ids ) ) as $m ) { // phpcs:ignore WordPress.DB
				$add( (string) $m );
			}
		}
		foreach ( (array) preg_split( '/[\s,;]+/', (string) ( $in['free'] ?? '' ) ) as $m ) {
			$add( (string) $m );
		}
		return array_keys( $out );
	}

	// fertiges Mail HTML: Header + eigener Text + Footer
	public static function html( string $subject, string $body, bool $h1 ): string {
		$s  = MC_Mail_Design::settings();
		$in = MC_Mail_Rich::style( MC_Mail_Rich::kses( $body ), $s );
		return MC_Mail_Design::build( $h1 ? $subject : '', (string) $in, $s );
	}

	// Entwurf kurz merken, falls beim Senden was fehlt (Text soll nicht weg sein)
	private static function back( array $in, string $type, string $msg ): void {
		set_transient( 'mc_mc_draft_' . get_current_user_id(), array_intersect_key( $in, array_flip( array( 'subject', 'body', 'free', 'h1', 'grp_info', 'grp_buyers', 'pick' ) ) ), 1800 );
		MC_Actions::flash( $type, $msg );
		wp_safe_redirect( admin_url( 'admin.php?page=mc-emails&tab=frei' ) );
		exit;
	}

	public static function draft(): array {
		return (array) get_transient( 'mc_mc_draft_' . get_current_user_id() );
	}

	public static function log(): array {
		return array_slice( (array) get_option( self::LOG, array() ), 0, 15 );
	}

	public static function send(): void {
		self::guard();
		$in = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
		$sj = sanitize_text_field( (string) ( $in['subject'] ?? '' ) );
		$bd = (string) ( $in['body'] ?? '' );
		$to = self::recipients( $in );
		if ( '' === $sj || '' === trim( wp_strip_all_tags( $bd ) ) ) {
			self::back( $in, 'error', __( 'Bitte Betreff und Text ausfüllen.', 'multichannel' ) );
		}
		if ( ! $to ) {
			self::back( $in, 'error', __( 'Kein Empfänger gewählt (oder keine gültige Adresse).', 'multichannel' ) );
		}
		if ( count( $to ) > self::CAP ) {
			self::back( $in, 'error', sprintf( /* translators: %d: Anzahl */ __( 'Zu viele Empfänger (%d). Pro Versand sind höchstens 200 erlaubt.', 'multichannel' ), count( $to ) ) );
		}
		$html = self::html( $sj, $bd, ! empty( $in['h1'] ) );
		$ok   = 0;
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		foreach ( $to as $m ) { // jeder bekommt seine eigene Mail, keiner sieht die anderen
			if ( wp_mail( $m, $sj, $html, array( 'Content-Type: text/html; charset=UTF-8' ) ) ) {
				++$ok;
			}
		}
		$log = self::log();
		array_unshift( $log, array( 'time' => current_time( 'mysql' ), 'subject' => $sj, 'ok' => $ok, 'all' => count( $to ), 'user' => wp_get_current_user()->display_name ) );
		update_option( self::LOG, array_slice( $log, 0, 15 ), false );
		MC_DB::audit( 'mail_custom_send', 'settings', 0 );
		delete_transient( 'mc_mc_draft_' . get_current_user_id() );
		MC_Actions::flash( $ok === count( $to ) ? 'ok' : 'error', sprintf( /* translators: 1: gesendet, 2: gesamt */ __( 'Mail an %1$d von %2$d Empfängern gesendet.', 'multichannel' ), $ok, count( $to ) ) );
		wp_safe_redirect( admin_url( 'admin.php?page=mc-emails&tab=frei' ) );
		exit;
	}

	// Testmail an den eigenen Account
	public static function test(): void {
		self::guard();
		$in = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
		$sj = sanitize_text_field( (string) ( $in['subject'] ?? '' ) );
		$u  = wp_get_current_user();
		$to = sanitize_email( (string) ( $in['to'] ?? '' ) );
		$to = is_email( $to ) ? $to : $u->user_email;
		MC_Mail_Design::test_gate( $to );
		$ok = wp_mail( $to, '[Test] ' . $sj, self::html( $sj, (string) ( $in['body'] ?? '' ), ! empty( $in['h1'] ) ), array( 'Content-Type: text/html; charset=UTF-8' ) );
		self::back( $in, $ok ? 'ok' : 'error', $ok ? sprintf( /* translators: %s: Mail */ __( 'Testmail an %s gesendet.', 'multichannel' ), $to ) : __( 'Testmail konnte nicht gesendet werden.', 'multichannel' ) );
	}

	// Live-Vorschau + Anzahl Empfänger (Header X-MC-Count)
	public static function preview(): void {
		self::guard( true );
		$in = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
		$sj = sanitize_text_field( (string) ( $in['subject'] ?? '' ) );
		$bd = (string) ( $in['body'] ?? '' );
		header( 'X-MC-Count: ' . count( self::recipients( $in ) ) );
		header( 'Content-Type: text/html; charset=UTF-8' );
		echo self::html( $sj, '' === trim( wp_strip_all_tags( $bd ) ) ? '<p><em>' . esc_html__( 'Hier erscheint dein Text.', 'multichannel' ) . '</em></p>' : $bd, ! empty( $in['h1'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}
}
