<?php
defined( 'ABSPATH' ) || exit;

// Aussteller im Backend selbst anlegen (Team), später einladen oder Konto zuweisen
class MC_Exhibitor_Admin {

	public static function init(): void {
		add_action( 'admin_post_mc_ex_save', array( __CLASS__, 'save' ) );
	}

	private static function back( string $q = '' ): void {
		wp_safe_redirect( admin_url( 'admin.php?page=mc-profile-ex' . $q ) );
		exit;
	}

	private static function txt( string $k, int $max ): string {
		$v = isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return mb_substr( $v, 0, $max );
	}

	private static function link( string $v ): string {
		$v = trim( $v );
		if ( '' !== $v && ! preg_match( '#^https?://#i', $v ) ) {
			$v = 'https://' . $v;
		}
		return '' === $v ? '' : substr( esc_url_raw( $v, array( 'http', 'https' ) ), 0, 250 );
	}

	public static function save(): void {
		if ( ! current_user_can( 'mc_manage_partners' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mc_ex_save' );
		$id   = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$firm = self::txt( 'company', 120 );
		if ( '' === $firm ) {
			MC_Actions::flash( 'error', __( 'Bitte den Firmennamen eintragen.', 'multichannel' ) );
			self::back( '&edit=' . $id );
		}
		$p = $id ? MC_Profiles::get( $id ) : null;
		if ( $p && MC_Profiles::EXHIBITOR !== $p['kind'] ) {
			self::back();
		}
		if ( ! $p ) {
			$id = MC_Profiles::create( 0, MC_Profiles::EXHIBITOR, $firm );
			$p  = (array) MC_Profiles::get( $id );
		}
		$soc = array();
		foreach ( MC_Profiles::socials() as $k => $s ) {
			$u = self::link( isset( $_POST['soc'][ $k ] ) ? sanitize_text_field( wp_unslash( $_POST['soc'][ $k ] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			if ( '' !== $u ) {
				$soc[ $k ] = $u;
			}
		}
		$text = isset( $_POST['text'] ) ? MC_Profile_Text::clean( wp_unslash( $_POST['text'] ) ) : (string) $p['text']; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$long = MC_Profile_Text::too_long( $text );
		if ( $long ) { // zu lang: alten Text behalten, Rest wird gespeichert
			$text = (string) $p['text'];
		}
		MC_Profiles::save(
			$id,
			array(
				'name'     => $firm,
				'company'  => $firm,
				'text'     => $text,
				'website'  => self::link( isset( $_POST['website'] ) ? sanitize_text_field( wp_unslash( $_POST['website'] ) ) : '' ), // phpcs:ignore WordPress.Security.NonceVerification
				'mode'     => isset( $_POST['mode'] ) && 'profile' === $_POST['mode'] ? 'profile' : 'link', // phpcs:ignore WordPress.Security.NonceVerification
				'socials'  => $soc,
				'photo_id' => 0,
				'logo_id'  => isset( $_POST['logo_id'] ) ? absint( $_POST['logo_id'] ) : 0,
			)
		);
		MC_Profiles::set_published( $id, ! empty( $_POST['published'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		MC_Profiles::set_visible( $id, empty( $_POST['hide'] ) ); // Verstecken: überall ausblenden // phpcs:ignore WordPress.Security.NonceVerification
		$p = (array) MC_Profiles::get( $id );
		global $wpdb;
		if ( (int) $p['partner_id'] ) { // Logo-Raster folgt dem Haken Veröffentlicht
			$wpdb->update( MC_DB::t( 'partners' ), array( 'visible' => ( empty( $_POST['published'] ) || ! empty( $_POST['hide'] ) ) ? 0 : 1 ), array( 'id' => (int) $p['partner_id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.Security.NonceVerification
		}
		if ( (int) $p['partner_id'] && isset( MC_Partners::tiers()[ $_POST['tier'] ?? '' ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$wpdb->update( MC_DB::t( 'partners' ), array( 'tier' => (string) $_POST['tier'] ), array( 'id' => (int) $p['partner_id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		}
		$mail = self::txt( 'account_mail', 190 );
		$err  = '';
		if ( ! empty( $_POST['account_unlink'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			MC_Profile_Account::unlink( $id );
		} elseif ( '' !== $mail ) {
			$err = MC_Profile_Account::assign( $id, MC_Profiles::EXHIBITOR, $mail );
		}
		if ( $long ) {
			$err .= ( '' !== $err ? ' ' : '' ) . sprintf( __( 'Der Text ist länger als %d Zeichen (ohne Formatierung) und wurde nicht geändert.', 'multichannel' ), MC_Profile_Text::MAX );
		}
		MC_DB::audit( 'exhibitor_admin_save', 'profile', $id );
		if ( '' !== $err ) {
			MC_Actions::flash( 'error', __( 'Aussteller gespeichert, aber: ', 'multichannel' ) . $err );
			self::back( '&edit=' . $id );
		}
		MC_Actions::flash( 'ok', __( 'Aussteller gespeichert.', 'multichannel' ) );
		self::back();
	}
}
