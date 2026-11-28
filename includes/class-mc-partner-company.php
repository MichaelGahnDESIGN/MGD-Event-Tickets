<?php
defined( 'ABSPATH' ) || exit;

// Firma mit mehreren Rollen (Variante B): jede Rolle bleibt eine eigene Zeile (Paket, Jahr, Position),
// Name/Website/Logo sind für alle Zeilen der Firma gleich (company_id verbindet sie). Das Raster auf der Seite liest weiter einzelne Zeilen.
class MC_Partner_Company {

	const SHARED = array( 'name', 'url', 'logo_id', 'logo_url', 'logo_scale' );

	public static function init(): void {
		add_action( 'admin_post_mc_pc_roles', array( __CLASS__, 'roles' ) );
		add_action( 'admin_post_mc_pc_link', array( __CLASS__, 'link_action' ) );
		add_action( 'admin_post_mc_pc_unlink', array( __CLASS__, 'unlink_action' ) );
	}

	private static function t(): string {
		return MC_DB::t( 'partners' );
	}

	// alle Zeilen der Firma (inkl. der übergebenen), nach Nummer
	public static function group( array $row ): array {
		global $wpdb;
		if ( ! (int) $row['company_id'] ) {
			return array( $row );
		}
		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::t() . ' WHERE company_id = %d ORDER BY id ASC', (int) $row['company_id'] ), ARRAY_A ); // phpcs:ignore WordPress.DB
	}

	// company_id => Anzahl Zeilen (nur Firmen mit mehreren Rollen)
	public static function counts(): array {
		global $wpdb;
		$o = array();
		foreach ( (array) $wpdb->get_results( 'SELECT company_id, COUNT(*) AS n FROM ' . self::t() . ' WHERE company_id > 0 GROUP BY company_id', ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
			$o[ (int) $r['company_id'] ] = (int) $r['n'];
		}
		return $o;
	}

	// gemeinsame Felder dieser Zeile auf alle anderen Zeilen der Firma übertragen (nach jedem Speichern)
	public static function propagate( int $id ): void {
		global $wpdb;
		$r = MC_Partners::get( $id );
		if ( ! $r || ! (int) $r['company_id'] ) {
			return;
		}
		$d = array();
		foreach ( self::SHARED as $k ) {
			$d[ $k ] = $r[ $k ];
		}
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . self::t() . ' SET name = %s, url = %s, logo_id = %d, logo_url = %s, logo_scale = %d WHERE company_id = %d AND id <> %d', $d['name'], $d['url'], (int) $d['logo_id'], $d['logo_url'], (int) $d['logo_scale'], (int) $r['company_id'], $id ) ); // phpcs:ignore WordPress.DB
	}

	// Zeile $id zur Firma von $target dazunehmen (Daten der Ziel-Firma gelten)
	public static function link( int $id, int $target ): bool {
		global $wpdb;
		$a = MC_Partners::get( $id );
		$b = MC_Partners::get( $target );
		if ( ! $a || ! $b || $id === $target ) {
			return false;
		}
		$gid = (int) $b['company_id'] ? (int) $b['company_id'] : (int) $b['id'];
		$wpdb->update( self::t(), array( 'company_id' => $gid ), array( 'id' => (int) $b['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$d = array( 'company_id' => $gid );
		foreach ( self::SHARED as $k ) {
			$d[ $k ] = $b[ $k ];
		}
		$wpdb->update( self::t(), $d, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return true;
	}

	private static function guard( string $nonce ): int {
		if ( ! current_user_can( 'mc_manage_partners' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $nonce );
		return isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	}

	private static function back( int $id ): void {
		wp_safe_redirect( admin_url( 'admin.php?page=mc-partner&edit=' . $id ) );
		exit;
	}

	public static function link_action(): void {
		$id = self::guard( 'mc_pc_link' );
		$ok = self::link( $id, isset( $_POST['target'] ) ? absint( $_POST['target'] ) : 0 );
		MC_Actions::flash( $ok ? 'ok' : 'error', $ok ? __( 'Verbunden. Name, Logo und Website kommen jetzt von der Firma.', 'multichannel' ) : __( 'Bitte einen Eintrag wählen.', 'multichannel' ) );
		self::back( $id );
	}

	public static function unlink_action(): void {
		global $wpdb;
		$id  = self::guard( 'mc_pc_unlink' );
		$row = MC_Partners::get( $id );
		if ( $row && (int) $row['company_id'] ) {
			$gid = (int) $row['company_id'];
			$wpdb->update( self::t(), array( 'company_id' => 0 ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::tidy( $gid );
			MC_Actions::flash( 'ok', __( 'Dieser Eintrag ist wieder eine eigene Firma.', 'multichannel' ) );
		}
		self::back( $id );
	}

	// bleibt nur eine Zeile übrig, ist sie wieder allein
	private static function tidy( int $gid ): void {
		global $wpdb;
		if ( (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::t() . ' WHERE company_id = %d', $gid ) ) < 2 ) { // phpcs:ignore WordPress.DB
			$wpdb->update( self::t(), array( 'company_id' => 0 ), array( 'company_id' => $gid ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	}

	// Rollen anhaken: Zeile anlegen, ändern oder (wenn abgehakt) entfernen
	public static function roles(): void {
		global $wpdb;
		$id  = self::guard( 'mc_pc_roles' );
		$cur = MC_Partners::get( $id );
		if ( ! $cur ) {
			self::back( $id );
		}
		$gid = (int) $cur['company_id'] ? (int) $cur['company_id'] : (int) $cur['id'];
		if ( ! (int) $cur['company_id'] ) {
			$wpdb->update( self::t(), array( 'company_id' => $gid ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$cur['company_id'] = $gid;
		}
		$have = array();
		foreach ( self::group( $cur ) as $g ) {
			if ( ! isset( $have[ $g['kind'] ] ) ) {
				$have[ $g['kind'] ] = $g;
			}
		}
		$on   = isset( $_POST['role'] ) ? (array) wp_unslash( $_POST['role'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$pk   = isset( $_POST['pk'] ) ? (array) wp_unslash( $_POST['pk'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$yr   = isset( $_POST['yr'] ) ? (array) wp_unslash( $_POST['yr'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$so   = isset( $_POST['so'] ) ? (array) wp_unslash( $_POST['so'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$vi   = isset( $_POST['vi'] ) ? (array) wp_unslash( $_POST['vi'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$ru   = isset( $_POST['ru'] ) ? (array) wp_unslash( $_POST['ru'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$prof = MC_Partner_Profile::map();
		$msg  = array();
		$err  = array();
		foreach ( MC_Partners::kinds() as $k => $label ) {
			$vals = array(
				'package_id' => absint( $pk[ $k ] ?? 0 ),
				'event_year' => (int) ( $yr[ $k ] ?? 0 ),
				'sort_order' => (int) ( $so[ $k ] ?? 0 ),
				'visible'    => empty( $vi[ $k ] ) ? 0 : 1,
				'tier'       => empty( $ru[ $k ] ) ? 'aussteller' : 'rollup', // Rollup = eigener Filter im Frontend
			);
			if ( ! empty( $on[ $k ] ) ) {
				if ( isset( $have[ $k ] ) ) {
					$wpdb->update( self::t(), $vals, array( 'id' => (int) $have[ $k ]['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				} else {
					$new = $vals + array( 'kind' => $k, 'company_id' => $gid );
					foreach ( self::SHARED as $f ) {
						$new[ $f ] = $cur[ $f ];
					}
					$wpdb->insert( self::t(), $new ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$msg[] = sprintf( /* translators: %s: Rolle */ __( 'Rolle „%s“ angelegt', 'multichannel' ), $label );
				}
			} elseif ( isset( $have[ $k ] ) ) {
				$rid = (int) $have[ $k ]['id'];
				if ( $rid === $id ) {
					$err[] = sprintf( /* translators: %s: Rolle */ __( '„%s“ ist die Rolle dieser Seite und bleibt', 'multichannel' ), $label );
				} elseif ( isset( $prof[ $rid ] ) && 'profil' === $prof[ $rid ]['st'] ) {
					$err[] = sprintf( /* translators: %s: Rolle */ __( '„%s“ hat ein Profil und bleibt', 'multichannel' ), $label );
				} else {
					MC_Partners::delete( $rid );
					$msg[] = sprintf( /* translators: %s: Rolle */ __( 'Rolle „%s“ entfernt', 'multichannel' ), $label );
				}
			}
		}
		self::tidy( $gid );
		MC_Actions::flash( $err ? 'error' : 'ok', implode( '. ', array_merge( $msg ? $msg : array( __( 'Rollen gespeichert', 'multichannel' ) ), $err ) ) . '.' );
		self::back( $id );
	}
}
