<?php
defined( 'ABSPATH' ) || exit;

// Sponsoren + Aussteller Admin-Aktionen, Import vorhandener Logos
class MC_Partners_Actions {

	public static function init(): void {
		foreach ( array( 'save', 'delete', 'save_package', 'delete_package', 'import' ) as $a ) {
			add_action( 'admin_post_mc_pt_' . $a, array( __CLASS__, $a ) );
		}
	}

	// Recht + Nonce prüfen
	private static function guard( string $nonce ): void {
		if ( ! current_user_can( 'mc_manage_partners' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $nonce );
	}

	private static function back( string $args = '' ): void {
		wp_safe_redirect( admin_url( 'admin.php?page=mc-partner' . $args ) );
		exit;
	}

	private static function done( $res, string $ok, string $fail_args ): void {
		if ( is_wp_error( $res ) ) {
			MC_Actions::flash( 'error', $res->get_error_message() );
			self::back( $fail_args );
		}
		MC_Actions::flash( 'ok', $ok );
	}

	public static function save(): void {
		self::guard( 'mc_pt_save' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$in = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! $id ) { // neuer Partner: sichtbar, Jahr der Messe, Rolle danach in Firma & Rollen
			$in += array( 'visible' => 1, 'event_year' => (int) MC_Event::year() );
		}
		self::done( MC_Partners::save( $in, $id ), __( 'Partner gespeichert.', 'multichannel' ), '&edit=' . ( $id ? $id : 'new' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		self::back();
	}

	public static function delete(): void {
		self::guard( 'mc_pt_delete' );
		MC_Partners::delete( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 );
		MC_Actions::flash( 'ok', __( 'Partner gelöscht.', 'multichannel' ) );
		self::back();
	}

	public static function save_package(): void {
		self::guard( 'mc_pt_save_package' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		self::done( MC_Partners::save_package( wp_unslash( $_POST ), $id ), __( 'Paket gespeichert.', 'multichannel' ), '&tab=packages&edit=' . ( $id ? $id : 'new' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		self::back( '&tab=packages' );
	}

	public static function delete_package(): void {
		self::guard( 'mc_pt_delete_package' );
		self::done( MC_Partners::delete_package( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 ), __( 'Paket gelöscht.', 'multichannel' ), '&tab=packages' );
		self::back( '&tab=packages' );
	}

	// Logos alte Startseite importieren (Aussteller + Medienpartner), Doppelte übersprungen
	public static function import(): void {
		self::guard( 'mc_pt_import' );
		global $wpdb;
		MC_Partners::seed_packages();
		$pk   = array();
		foreach ( MC_Partners::packages() as $p ) {
			$pk[ $p['name'] ] = (int) $p['id'];
		}
		$have = array();
		foreach ( (array) $wpdb->get_results( 'SELECT kind, logo_url FROM ' . MC_DB::t( 'partners' ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
			$have[ $r['kind'] . '|' . $r['logo_url'] ] = true;
		}
		$year = 2026; // Logos sind von der 2026er Ausstellerseite
		$base = trailingslashit( wp_upload_dir()['baseurl'] );
		$sets = array(
			array( 'partners-aussteller-1', 'exhibitor', 'Aussteller' ),
			array( 'partners-aussteller-2', 'exhibitor', 'Aussteller' ),
			array( 'partners-medien', 'media', '' ),
		);
		$new  = 0;
		$ord  = 0;
		foreach ( $sets as $set ) {
			$file = MC_DIR . 'assets/seed/' . $set[0] . '.json';
			$list = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions
			foreach ( (array) $list as $e ) {
				if ( isset( $have[ $set[1] . '|' . $e[2] ] ) ) {
					continue;
				}
				$have[ $set[1] . '|' . $e[2] ] = true;
				$full = ( 0 === strpos( $e[2], 'http' ) ) ? $e[2] : $base . $e[2];
				MC_Partners::save(
					array(
						'name'       => $e[0],
						'kind'       => $set[1],
						'package_id' => $pk[ $set[2] ] ?? 0,
						'logo_id'    => (int) attachment_url_to_postid( $full ),
						'logo_url'   => $e[2],
						'url'        => $e[1],
						'event_year' => $year,
						'sort_order' => 0,
						'visible'    => 1,
					)
				);
				++$new;
			}
		}
		MC_DB::audit( 'partners_import', 'partner', 0 );
		/* translators: %d: Anzahl */
		MC_Actions::flash( 'ok', sprintf( __( '%d Partner übernommen. Namen bitte prüfen (sie sind aus den Dateinamen abgeleitet).', 'multichannel' ), $new ) );
		self::back();
	}
}
