<?php
defined( 'ABSPATH' ) || exit;

// WLAN + Social-Links für die Bestell-Mail. Platzhalter {mc_wlan} {mc_eventlinks} {mc_linkedin} {mc_facebook}
class MC_Mailtext {

	const KEYS = array( 'wifi_user', 'wifi_pass', 'link_linkedin', 'link_facebook' );

	public static function init(): void {
		// Platzhalter erst beim Versand ersetzen, im Editor bleiben sie stehen
		add_filter( 'woocommerce_mail_content', array( __CLASS__, 'replace' ), 20 );
		// Kunden können keine eigenen {mc_...} Platzhalter einschleusen (sonst steht das WLAN Passwort früher in der Mail)
		add_filter( 'woocommerce_checkout_posted_data', array( __CLASS__, 'defuse' ) );
		add_action( 'admin_post_mc_save_mailtext', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_mc_save_wltext', array( __CLASS__, 'save_wl' ) );
	}

	// {mc_ in Texten aus dem Checkout entschärfen
	public static function defuse( $data ) {
		foreach ( (array) $data as $k => $v ) {
			if ( is_string( $v ) && false !== strpos( $v, '{mc_' ) ) {
				$data[ $k ] = str_replace( '{mc_', '{ mc_', $v );
			}
		}
		return $data;
	}

	// Platzhalter ersetzen
	public static function replace( $html ): string {
		$html = (string) $html;
		if ( false === strpos( $html, '{mc_' ) ) {
			return $html;
		}
		return strtr(
			$html,
			array(
				'{mc_wlan}'       => self::wlan(),
				'{mc_eventlinks}' => self::eventlinks(),
				'{mc_linkedin}'   => self::link( 'link_linkedin', 'LinkedIn' ),
				'{mc_facebook}'   => self::link( 'link_facebook', 'Facebook' ),
			)
		);
	}

	// WLAN-Zeile (leer = Hinweis)
	private static function wlan(): string {
		$u = trim( (string) MC_DB::setting( 'wifi_user', '' ) );
		$p = trim( (string) MC_DB::setting( 'wifi_pass', '' ) );
		if ( '' === $u && '' === $p ) {
			return esc_html__( 'Die WLAN-Zugangsdaten bekommst du rechtzeitig vor der Messe.', 'multichannel' );
		}
		return esc_html__( 'Benutzername:', 'multichannel' ) . ' <strong>' . esc_html( $u ) . '</strong> &amp; ' . esc_html__( 'Passwort:', 'multichannel' ) . ' <strong>' . esc_html( $p ) . '</strong>';
	}

	private static function link( string $key, string $label ): string {
		$url = trim( (string) MC_DB::setting( $key, '' ) );
		return '' === $url ? '' : '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $label ) . '</a>';
	}

	// "LinkedIn oder Facebook" nur was gepflegt ist
	private static function eventlinks(): string {
		$out = array_filter( array( self::link( 'link_linkedin', 'LinkedIn' ), self::link( 'link_facebook', 'Facebook' ) ) );
		return $out ? implode( ' ' . esc_html__( 'oder', 'multichannel' ) . ' ', $out ) : esc_html__( 'folgt in Kürze', 'multichannel' );
	}

	public static function save(): void {
		if ( ! current_user_can( 'mc_settings' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mc_save_mailtext' );
		$cur = (array) get_option( 'mc_settings', MC_Install::default_settings() );
		$new = array();
		foreach ( self::KEYS as $k ) {
			$v = isset( $_POST[ $k ] ) ? wp_unslash( $_POST[ $k ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			// Links nur mit https, WLAN normaler Text
			$new[ $k ] = 0 === strpos( $k, 'link_' ) ? ( 0 === strpos( trim( $v ), 'https://' ) ? esc_url_raw( trim( $v ) ) : '' ) : sanitize_text_field( $v );
		}
		update_option( 'mc_settings', array_merge( $cur, $new ), false );
		MC_DB::audit( 'mailtext_update', 'settings', 0 );
		MC_Actions::flash( 'ok', __( 'WLAN und Links gespeichert.', 'multichannel' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=mc-emails&tab=test' ) );
		exit;
	}

	// Warteliste-Mails Betreff + Text (leer = Standardtext)
	public static function save_wl(): void {
		if ( ! current_user_can( 'mc_settings' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mc_save_wltext' );
		$cur = (array) get_option( 'mc_settings', MC_Install::default_settings() );
		$new = array();
		foreach ( array_keys( MC_Waitlist::defaults() ) as $k ) {
			$v         = isset( $_POST[ $k ] ) ? wp_unslash( $_POST[ $k ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$v         = false !== strpos( $k, 'subject' ) ? sanitize_text_field( $v ) : sanitize_textarea_field( $v );
			$new[ $k ] = $v === MC_Waitlist::defaults()[ $k ] ? '' : $v;
		}
		update_option( 'mc_settings', array_merge( $cur, $new ), false );
		MC_DB::audit( 'waitlist_text_update', 'settings', 0 );
		MC_Actions::flash( 'ok', __( 'Mail-Texte der Warteliste gespeichert.', 'multichannel' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=mc-emails&tab=test' ) );
		exit;
	}
}
