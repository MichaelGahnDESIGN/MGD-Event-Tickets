<?php
defined( 'ABSPATH' ) || exit;

/* Sponsoren, Aussteller, Medienpartner + Pakete */
class MC_Partners {

	public static function kinds(): array {
		return array(
			'exhibitor' => __( 'Aussteller', 'multichannel' ),
			'sponsor'   => __( 'Sponsor', 'multichannel' ),
			'media'     => __( 'Medienpartner', 'multichannel' ),
			'powered'   => __( 'Powered by (Hauptsponsor)', 'multichannel' ),
			'afterwork' => __( 'After-Work-Event-Partner', 'multichannel' ),
		);
	}

	// Aussteller oder Rollup (Rollup = eigener Filter im Frontend)
	public static function tiers(): array {
		return array(
			'aussteller' => __( 'Aussteller', 'multichannel' ),
			'rollup'     => __( 'Rollup', 'multichannel' ),
		);
	}

	// Pakete
	public static function packages(): array {
		global $wpdb;
		return (array) $wpdb->get_results( 'SELECT * FROM ' . MC_DB::t( 'packages' ) . ' ORDER BY sort_order ASC, id ASC', ARRAY_A ); // phpcs:ignore WordPress.DB
	}

	public static function package( int $id ): ?array {
		global $wpdb;
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . MC_DB::t( 'packages' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return $r ? $r : null;
	}

	public static function save_package( array $in, int $id = 0 ) {
		global $wpdb;
		$name = sanitize_text_field( $in['name'] ?? '' );
		if ( '' === $name ) {
			return new WP_Error( 'mc_pt', __( 'Bitte einen Namen für das Paket eintragen.', 'multichannel' ) );
		}
		$data = array(
			'name'       => $name,
			'sort_order' => (int) ( $in['sort_order'] ?? 0 ),
			'logo_size'  => max( 60, min( 400, (int) ( $in['logo_size'] ?? 150 ) ) ),
		);
		if ( $id > 0 ) {
			$wpdb->update( MC_DB::t( 'packages' ), $data, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return $id;
		}
		$wpdb->insert( MC_DB::t( 'packages' ), $data ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->insert_id;
	}

	public static function delete_package( int $id ) {
		global $wpdb;
		$n = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . MC_DB::t( 'partners' ) . ' WHERE package_id = %d', $id ) ); // phpcs:ignore WordPress.DB
		if ( $n > 0 ) {
			return new WP_Error( 'mc_pt', __( 'In diesem Paket liegen noch Partner. Bitte erst die Partner in ein anderes Paket legen.', 'multichannel' ) );
		}
		$wpdb->delete( MC_DB::t( 'packages' ), array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return true;
	}

	// Standard-Pakete wenn noch keine da, Namen + Größen kann man ändern
	public static function seed_packages(): void {
		if ( ! empty( self::packages() ) ) {
			return;
		}
		self::save_package( array( 'name' => 'Premium-Partner', 'sort_order' => 1, 'logo_size' => 220 ) );
		self::save_package( array( 'name' => 'Partner', 'sort_order' => 2, 'logo_size' => 180 ) );
		self::save_package( array( 'name' => 'Aussteller', 'sort_order' => 3, 'logo_size' => 150 ) );
	}

	// Partner
	// Standard alphabetisch nach Name, "Reihenfolge" > 0 steht davor (angepinnt). $by_package = erst nach Paket sortieren
	public static function all( array $f = array(), bool $by_package = false ): array {
		global $wpdb;
		$where = array( '1=1' );
		$args  = array();
		if ( ! empty( $f['kind'] ) && isset( self::kinds()[ $f['kind'] ] ) ) {
			$where[] = 'p.kind = %s';
			$args[]  = $f['kind'];
		}
		if ( ! empty( $f['tier'] ) && isset( self::tiers()[ $f['tier'] ] ) ) {
			$where[] = 'p.tier = %s';
			$args[]  = $f['tier'];
		}
		if ( ! empty( $f['package'] ) ) {
			$where[] = 'p.package_id = %d';
			$args[]  = (int) $f['package'];
		}
		if ( ! empty( $f['year'] ) ) {
			$where[] = 'p.event_year = %d';
			$args[]  = (int) $f['year'];
		}
		if ( ! empty( $f['visible'] ) ) {
			$where[] = 'p.visible = 1';
		}
		if ( ! empty( $f['q'] ) ) {
			$where[] = 'p.name LIKE %s';
			$args[]  = '%' . $wpdb->esc_like( $f['q'] ) . '%';
		}
		$sql = 'SELECT p.*, k.name AS package_name, k.logo_size, k.sort_order AS pk_order FROM ' . MC_DB::t( 'partners' ) . ' p LEFT JOIN ' . MC_DB::t( 'packages' ) . ' k ON k.id = p.package_id WHERE ' . implode( ' AND ', $where ) . ' ORDER BY ' . ( $by_package ? 'COALESCE(k.sort_order, 999) ASC, ' : '' ) . '(p.sort_order = 0) ASC, p.sort_order ASC, p.name ASC LIMIT 1000'; // phpcs:ignore WordPress.DB
		return (array) ( $args ? $wpdb->get_results( $wpdb->prepare( $sql, $args ), ARRAY_A ) : $wpdb->get_results( $sql, ARRAY_A ) ); // phpcs:ignore WordPress.DB
	}

	public static function get( int $id ): ?array {
		global $wpdb;
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . MC_DB::t( 'partners' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return $r ? $r : null;
	}

	public static function save( array $in, int $id = 0 ) {
		global $wpdb;
		$name = sanitize_text_field( $in['name'] ?? '' );
		if ( '' === $name ) {
			return new WP_Error( 'mc_pt', __( 'Bitte einen Namen eintragen.', 'multichannel' ) );
		}
		$old      = $id > 0 ? self::get( $id ) : null; // fehlen Art/Rollup/Paket im Formular, bleibt der alte Wert
		$logo_url = trim( (string) ( $in['logo_url'] ?? '' ) );
		$logo_url = ( 0 === strpos( $logo_url, 'http' ) ) ? esc_url_raw( $logo_url ) : sanitize_text_field( $logo_url );
		$data     = array(
			'name'       => $name,
			'kind'       => isset( self::kinds()[ $in['kind'] ?? '' ] ) ? (string) $in['kind'] : ( $old ? (string) $old['kind'] : 'exhibitor' ),
			'tier'       => isset( self::tiers()[ $in['tier'] ?? '' ] ) ? (string) $in['tier'] : ( $old ? (string) $old['tier'] : 'aussteller' ),
			'package_id' => array_key_exists( 'package_id', $in ) ? absint( $in['package_id'] ) : ( $old ? (int) $old['package_id'] : 0 ),
			'logo_id'    => absint( $in['logo_id'] ?? 0 ),
			'logo_url'   => substr( $logo_url, 0, 255 ),
			'url'        => esc_url_raw( (string) ( $in['url'] ?? '' ), array( 'http', 'https' ) ),
			'event_year' => array_key_exists( 'event_year', $in ) || ! $old ? (int) ( $in['event_year'] ?? 0 ) : (int) $old['event_year'],
			'sort_order' => array_key_exists( 'sort_order', $in ) || ! $old ? (int) ( $in['sort_order'] ?? 0 ) : (int) $old['sort_order'],
			'visible'    => array_key_exists( 'visible', $in ) || ! $old ? ( empty( $in['visible'] ) ? 0 : 1 ) : (int) $old['visible'],
			'logo_scale' => max( 40, min( 100, (int) ( $in['logo_scale'] ?? 100 ) ) ), // 100 = füllt die Kachel, weniger = mehr Rand
		);
		if ( $id > 0 ) {
			$wpdb->update( MC_DB::t( 'partners' ), $data, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			MC_Partner_Company::propagate( $id ); // Name/Logo/Website auch bei den anderen Rollen der Firma
			return $id;
		}
		$wpdb->insert( MC_DB::t( 'partners' ), $data ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->insert_id;
	}

	public static function delete( int $id ): void {
		global $wpdb;
		$wpdb->delete( MC_DB::t( 'partners' ), array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	// Bild-URL fürs Raster, Mediathek oder gespeicherte URL
	public static function logo_src( array $p ): string {
		if ( (int) $p['logo_id'] ) {
			$u = wp_get_attachment_image_url( (int) $p['logo_id'], 'medium_large' );
			if ( ! $u ) {
				$u = wp_get_attachment_url( (int) $p['logo_id'] );
			}
			if ( $u ) {
				return $u;
			}
		}
		$l = (string) $p['logo_url'];
		if ( '' === $l ) {
			return '';
		}
		return ( 0 === strpos( $l, 'http' ) ) ? $l : trailingslashit( wp_upload_dir()['baseurl'] ) . ltrim( $l, '/' );
	}
}
