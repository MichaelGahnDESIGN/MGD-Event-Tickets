<?php
defined( 'ABSPATH' ) || exit;

// Verknüpfung Aussteller-Eintrag (Sponsoren & Aussteller) <> Profil: Status, Website-Link/Profilseite wählen, vorhandenes Profil zuweisen
class MC_Partner_Profile {

	public static function init(): void {
		add_action( 'admin_post_mc_pp_mode', array( __CLASS__, 'mode' ) );
		add_action( 'admin_post_mc_pp_assign', array( __CLASS__, 'assign' ) );
	}

	// partner_id => array( 'st' => profil|eingeladen, 'profile' => Zeile|null, 'sent' => Datum ), fehlt = noch keine Einladung
	public static function map(): array {
		global $wpdb;
		$m = array();
		foreach ( (array) $wpdb->get_results( 'SELECT link_id, MAX(created_at) AS sent FROM ' . MC_DB::t( 'invites' ) . " WHERE kind = 'exhibitor' AND link_id > 0 GROUP BY link_id", ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
			$m[ (int) $r['link_id'] ] = array( 'st' => 'eingeladen', 'profile' => null, 'sent' => (string) $r['sent'] );
		}
		foreach ( MC_Profiles::all( MC_Profiles::EXHIBITOR ) as $p ) {
			if ( (int) $p['partner_id'] ) {
				$m[ (int) $p['partner_id'] ] = array( 'st' => 'profil', 'profile' => $p, 'sent' => $m[ (int) $p['partner_id'] ]['sent'] ?? '' );
			}
		}
		return $m;
	}

	public static function state( int $pid ): array {
		return self::map()[ $pid ] ?? array( 'st' => 'neu', 'profile' => null, 'sent' => '' );
	}

	private static function guard( string $nonce ): int {
		if ( ! current_user_can( 'mc_manage_partners' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $nonce );
		return isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	}

	private static function back( int $pid ): void {
		wp_safe_redirect( admin_url( 'admin.php?page=mc-partner&edit=' . $pid ) );
		exit;
	}

	// Logo im Raster führt auf Website-Link oder Profilseite (gilt für das verknüpfte Profil)
	public static function mode(): void {
		global $wpdb;
		$pid  = self::guard( 'mc_pp_mode' );
		$mode = isset( $_POST['mode'] ) && 'profile' === $_POST['mode'] ? 'profile' : 'link'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$st   = self::state( $pid );
		if ( $st['profile'] ) {
			$wpdb->update( MC_DB::t( 'profiles' ), array( 'mode' => $mode ), array( 'id' => (int) $st['profile']['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			MC_Profile_Public::reset();
			MC_Actions::flash( 'ok', 'profile' === $mode ? __( 'Das Logo führt jetzt auf die Profilseite.', 'multichannel' ) : __( 'Das Logo führt jetzt auf die Website.', 'multichannel' ) );
		}
		self::back( $pid );
	}

	// vorhandenes Profil diesem Eintrag zuweisen
	public static function assign(): void {
		global $wpdb;
		$pid = self::guard( 'mc_pp_assign' );
		$p   = MC_Profiles::get( isset( $_POST['profile_id'] ) ? absint( $_POST['profile_id'] ) : 0 );
		if ( $pid && $p && MC_Profiles::EXHIBITOR === $p['kind'] && MC_Partners::get( $pid ) ) {
			$wpdb->update( MC_DB::t( 'profiles' ), array( 'partner_id' => $pid, 'mode' => 'profile' ), array( 'id' => (int) $p['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			MC_Profiles::set_published( (int) $p['id'], ! empty( $p['published'] ) ); // stößt den Abgleich an, Status bleibt
			MC_DB::audit( 'profile_assign', 'profile', (int) $p['id'] );
			MC_Actions::flash( 'ok', __( 'Profil zugewiesen. Name, Logo und Website des Eintrags folgen jetzt dem Profil.', 'multichannel' ) );
		}
		self::back( $pid );
	}
}
