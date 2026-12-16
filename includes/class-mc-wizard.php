<?php
defined( 'ABSPATH' ) || exit;

// Einrichtungs-Assistent für neue Installationen (3 Schritte), versteckte Seite mc-wizard
class MC_Wizard {

	// Schritt > Felder (Name => Typ)
	private const STEPS = array(
		1 => array( 'color_primary' => 'x', 'color_dark' => 'x', 'brand_name' => 't', 'event_name' => 't', 'event_short' => 't', 'event_date' => 'd', 'event_venue' => 't', 'event_city' => 't', 'event_street' => 't', 'event_zip' => 't', 'event_organizer' => 't', 'event_tagline' => 't' ),
		2 => array( 'b2b_only' => 'b', 'allowed_hosts' => 'h', 'ticket_prefix' => 'p', 'ticket_digits' => 'n' ),
		3 => array( 'mail_team' => 't', 'update_channel' => 'c' ),
	);

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_mc_wizard', array( __CLASS__, 'save' ) );
		add_action( 'admin_init', array( __CLASS__, 'first_run' ) );
	}

	// versteckte Seite (kein Menüpunkt)
	public static function menu(): void {
		add_submenu_page( null, 'Einrichtung', 'Einrichtung', 'mc_settings', 'mc-wizard', array( __CLASS__, 'render' ) );
	}

	public static function url( int $step = 1 ): string {
		return admin_url( 'admin.php?page=mc-wizard&step=' . $step );
	}

	// frische Installation: einmal zum Assistenten leiten
	public static function first_run(): void {
		$w = get_option( 'mc_wizard', array() );
		if ( empty( $w['pending'] ) || wp_doing_ajax() || ! current_user_can( 'mc_settings' ) || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			return;
		}
		update_option( 'mc_wizard', array( 'pending' => 0, 'shown' => time() ), false );
		wp_safe_redirect( self::url() );
		exit;
	}

	// Wert säubern je Typ
	public static function clean( string $type, $v ) {
		$v = is_string( $v ) ? wp_unslash( $v ) : '';
		switch ( $type ) {
			case 'd':
				return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
			case 'h':
				return implode( "\n", MC_Hosts::parse( $v ) );
			case 'p':
				return substr( (string) preg_replace( '/[^A-Za-z0-9-]/', '', $v ), 0, 6 );
			case 'n':
				return max( 3, min( 6, absint( $v ) ) );
			case 'b':
				return empty( $v ) ? 0 : 1;
			case 'x':
				return (string) sanitize_hex_color( $v );
			case 'c':
				return 'vorab' === $v ? 'vorab' : 'stable';
			default:
				return sanitize_text_field( $v );
		}
	}

	public static function save(): void {
		if ( ! current_user_can( 'mc_settings' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mc_wizard' );
		$step = max( 1, min( 3, (int) ( $_POST['step'] ?? 1 ) ) );
		$cur  = (array) get_option( 'mc_settings', array() );
		foreach ( self::STEPS[ $step ] as $key => $type ) {
			if ( ! isset( $_POST[ $key ] ) ) {
				continue; // nur was im Formular war, nie fremde Felder leeren
			}
			$val = self::clean( $type, $_POST[ $key ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			if ( 'h' === $type ) {
				$val = implode( "\n", array_unique( array_merge( MC_Hosts::parse( $val ), array( MC_Hosts::current() ) ) ) );
			}
			if ( 'd' === $type && '' === $val ) {
				continue;
			}
			$cur[ $key ] = $val;
		}
		update_option( 'mc_settings', $cur, false );
		MC_Caps::add_roles(); // Rollen-Namen folgen dem Menünamen
		delete_site_transient( 'mgd_messe_github_release_vorab' );
		if ( ! empty( $_POST['skip'] ) || $step >= 3 ) {
			update_option( 'mc_wizard', array( 'pending' => 0, 'done' => time() ), false );
			MC_Actions::flash( 'ok', __( 'Einrichtung gespeichert. Alles lässt sich unter Einstellungen ändern.', 'multichannel' ) );
			wp_safe_redirect( admin_url( 'admin.php?page=mc-einstellungen' ) );
			exit;
		}
		wp_safe_redirect( self::url( $step + 1 ) );
		exit;
	}

	public static function render(): void {
		if ( ! current_user_can( 'mc_settings' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		$step  = max( 1, min( 3, (int) ( $_GET['step'] ?? 1 ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$title = sprintf( /* translators: %d: Schritt */ __( 'Einrichtung, Schritt %d von 3', 'multichannel' ), $step );
		include MC_DIR . 'admin/views/wizard.php';
	}
}
