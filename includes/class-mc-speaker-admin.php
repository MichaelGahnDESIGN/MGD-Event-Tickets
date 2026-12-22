<?php
defined( 'ABSPATH' ) || exit;

// Speaker im Backend anlegen + bearbeiten (Team). Daraus entstehen Speaker-Übersicht und Profilseiten.
class MC_Speaker_Admin {

	public static function init(): void {
		add_action( 'admin_post_mc_spk_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_mc_spk_delete_team', array( __CLASS__, 'drop' ) );
	}

	private static function guard( string $nonce ): void {
		if ( ! current_user_can( 'mc_manage_partners' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $nonce );
	}

	private static function back( string $q = '' ): void {
		wp_safe_redirect( admin_url( 'admin.php?page=mc-profile' . $q ) );
		exit;
	}

	private static function post( string $k, int $max = 190 ): string {
		$v = isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return function_exists( 'mb_substr' ) ? mb_substr( $v, 0, $max ) : substr( $v, 0, $max );
	}

	private static function url( string $k ): string {
		$v = isset( $_POST[ $k ] ) ? trim( sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( '' !== $v && ! preg_match( '#^https?://#i', $v ) ) {
			$v = 'https://' . $v;
		}
		return '' === $v ? '' : substr( esc_url_raw( $v, array( 'http', 'https' ) ), 0, 250 );
	}

	// Speichern (neu: id = 0)
	public static function save(): void {
		self::guard( 'mc_spk_save' );
		$id   = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$name = self::post( 'name', 120 );
		if ( '' === $name ) {
			MC_Actions::flash( 'error', __( 'Bitte einen Namen eintragen.', 'multichannel' ) );
			self::back( '&edit=' . $id );
		}
		$p = $id ? MC_Profiles::get( $id ) : null;
		if ( $p && MC_Profiles::SPEAKER !== $p['kind'] ) {
			self::back();
		}
		if ( $id && ! $p ) {
			self::back();
		}
		if ( ! $p ) {
			$id = MC_Profiles::create( 0, MC_Profiles::SPEAKER, $name );
			$p  = MC_Profiles::get( $id );
		}
		$soc = array();
		foreach ( MC_Profiles::socials() as $k => $s ) {
			$v = isset( $_POST['soc'][ $k ] ) ? trim( sanitize_text_field( wp_unslash( $_POST['soc'][ $k ] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			if ( '' !== $v ) {
				$u = esc_url_raw( preg_match( '#^https?://#i', $v ) ? $v : 'https://' . $v, array( 'http', 'https' ) );
				if ( '' !== $u ) {
					$soc[ $k ] = substr( $u, 0, 200 );
				}
			}
		}
		$stage = self::post( 'talk_stage', 120 );
		$ok    = false;
		foreach ( MC_Program::stages() as $st ) {
			$ok = $ok || $st['name'] === $stage;
		}
		$text = isset( $_POST['text'] ) ? MC_Profile_Text::clean( wp_unslash( $_POST['text'] ) ) : (string) ( $p['text'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$long = MC_Profile_Text::too_long( $text );
		if ( $long ) { // zu lang: alten Text behalten
			$text = (string) ( $p['text'] ?? '' );
		}
		$desc = MC_Profile_Talk::rich( 'talk_desc' );
		if ( MC_Profile_Text::too_long( $desc ) ) { // Beschreibung zu lang: alte behalten
			$long = true;
			$desc = (string) ( $p['talk_desc'] ?? '' );
		}
		MC_Profiles::save(
			$id,
			array(
				'name'            => $name,
				'company'         => self::post( 'company', 120 ),
				'text'            => $text,
				'website'         => self::url( 'website' ),
				'mode'            => 'profile',
				'socials'         => $soc,
				'photo_id'        => isset( $_POST['photo_id'] ) ? absint( $_POST['photo_id'] ) : 0,
				'logo_id'         => isset( $_POST['logo_id'] ) ? absint( $_POST['logo_id'] ) : 0,
				'talk_title'      => self::post( 'talk_title', 180 ),
				'talk_stage'      => $ok ? $stage : '',
				'talk_time'       => self::post( 'talk_time', 100 ),
				'talk_link'       => self::url( 'talk_link' ),
				'talk_link_label' => self::post( 'talk_link_label', 100 ),
				'talk_desc'       => $desc,
			)
		);
		MC_Profiles::set_published( $id, ! empty( $_POST['published'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$err  = '';
		if ( isset( $_POST['internal_contact_email'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- guard() prüft Rechte und Nonce.
			$saved = MC_Speaker_Contact::save( $id, wp_unslash( $_POST['internal_contact_email'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Validierung im Speicherdienst.
			if ( is_wp_error( $saved ) ) {
				$err = $saved->get_error_message();
			}
		}
		$mail = isset( $_POST['account_mail'] ) ? sanitize_email( wp_unslash( $_POST['account_mail'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! empty( $_POST['account_unlink'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			MC_Profile_Account::unlink( $id );
		} elseif ( '' !== $mail ) {
			$account_err = MC_Profile_Account::assign( $id, MC_Profiles::SPEAKER, $mail );
			$err = trim( $err . ' ' . $account_err );
		}
		if ( $long ) {
			$err .= ( '' !== $err ? ' ' : '' ) . sprintf( __( 'Der Text ist länger als %d Zeichen (ohne Formatierung) und wurde nicht geändert.', 'multichannel' ), MC_Profile_Text::MAX );
		}
		MC_DB::audit( 'speaker_admin_save', 'profile', $id );
		if ( '' !== $err ) {
			MC_Actions::flash( 'error', __( 'Speaker gespeichert, aber: ', 'multichannel' ) . $err );
			self::back();
		}
		MC_Actions::flash( 'ok', __( 'Speaker gespeichert.', 'multichannel' ) );
		self::back();
	}

	// Team-Speaker ohne Konto löschen
	public static function drop(): void {
		self::guard( 'mc_spk_delete_team' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$p  = MC_Profiles::get( $id );
		if ( $p && 0 === (int) $p['user_id'] ) {
			MC_Profiles::delete( $id, false );
			MC_DB::audit( 'speaker_admin_delete', 'profile', $id );
			MC_Actions::flash( 'ok', __( 'Speaker gelöscht.', 'multichannel' ) );
		}
		self::back();
	}
}
