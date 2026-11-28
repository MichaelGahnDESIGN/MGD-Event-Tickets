<?php
defined( 'ABSPATH' ) || exit;

// Badge-Vorlagen: Maße, Bogen-Raster, Elemente (Name, Firma, QR ...)
class MC_Badge_Tpl {

	// Seitenformate in mm (Breite x Höhe, hochkant)
	public static function pages(): array {
		return array(
			'a4'    => array( __( 'A4 hochkant', 'multichannel' ), 210, 297 ),
			'a4q'   => array( __( 'A4 quer', 'multichannel' ), 297, 210 ),
			'a5'    => array( __( 'A5 hochkant', 'multichannel' ), 148, 210 ),
			'a6'    => array( __( 'A6 hochkant', 'multichannel' ), 105, 148 ),
			'label' => array( __( 'Etikettendrucker (Seite = Schild)', 'multichannel' ), 0, 0 ),
		);
	}

	// Feldtypen die auf ein Schild dürfen
	public static function types(): array {
		return array(
			'name'    => __( 'Name', 'multichannel' ),
			'company' => __( 'Firma', 'multichannel' ),
			'product' => __( 'Ticketart', 'multichannel' ),
			'event'   => __( 'Veranstaltung', 'multichannel' ),
			'qr'      => __( 'Ticket-QR (Einlass-Code)', 'multichannel' ),
			'linkqr'  => __( 'QR mit Link/vCard (nur wenn gewünscht)', 'multichannel' ),
			'code'    => __( 'Kurz-Code', 'multichannel' ),
			'nr'      => __( 'Ticket-Nummer (z. B. 2027-0001)', 'multichannel' ),
			'text'    => __( 'Freier Text', 'multichannel' ),
		);
	}

	public static function all(): array {
		global $wpdb;
		$rows = (array) $wpdb->get_results( 'SELECT * FROM ' . MC_DB::t( 'badge_templates' ) . ' ORDER BY id ASC', ARRAY_A ); // phpcs:ignore WordPress.DB
		return array_map( array( __CLASS__, 'hydrate' ), $rows );
	}

	public static function get( int $id ): ?array {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . MC_DB::t( 'badge_templates' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return $row ? self::hydrate( $row ) : null;
	}

	// JSON-Felder auspacken
	private static function hydrate( array $r ): array {
		$m          = json_decode( (string) $r['margins'], true );
		$l          = json_decode( (string) $r['layout'], true );
		$r['m']     = wp_parse_args( is_array( $m ) ? $m : array(), array( 'page' => 'a4', 'top' => 0, 'left' => 0, 'gap_x' => 0, 'gap_y' => 0 ) );
		$r['els']   = ( is_array( $l ) && isset( $l['elements'] ) && is_array( $l['elements'] ) ) ? $l['elements'] : array();
		return $r;
	}

	// Seitengröße in mm (bei "label" = Schildgröße)
	public static function page_size( array $t ): array {
		$p = self::pages()[ $t['m']['page'] ] ?? self::pages()['a4'];
		return ( 0 === $p[1] ) ? array( (float) $t['width_mm'], (float) $t['height_mm'] ) : array( (float) $p[1], (float) $p[2] );
	}

	// Zahl in Grenzen halten
	private static function num( $v, float $min, float $max, float $def = 0 ): float {
		$v = str_replace( ',', '.', (string) $v );
		return is_numeric( $v ) ? max( $min, min( $max, (float) $v ) ) : $def;
	}

	// Formular -> sauberes Datenpaket, oder WP_Error
	public static function save( array $in, int $id = 0 ) {
		global $wpdb;
		$name = sanitize_text_field( $in['name'] ?? '' );
		if ( '' === $name ) {
			return new WP_Error( 'mc_tpl', __( 'Bitte einen Namen für die Vorlage eintragen.', 'multichannel' ) );
		}
		$page = isset( $in['page'] ) && isset( self::pages()[ $in['page'] ] ) ? (string) $in['page'] : 'a4';
		$w    = self::num( $in['width_mm'] ?? 90, 10, 400, 90 );
		$h    = self::num( $in['height_mm'] ?? 55, 10, 400, 55 );
		$cols = (int) self::num( $in['cols'] ?? 1, 1, 12, 1 );
		$rows = (int) self::num( $in['rows_n'] ?? 1, 1, 30, 1 );
		$m    = array(
			'page'  => $page,
			'top'   => self::num( $in['top'] ?? 0, 0, 200 ),
			'left'  => self::num( $in['left'] ?? 0, 0, 200 ),
			'gap_x' => self::num( $in['gap_x'] ?? 0, 0, 50 ),
			'gap_y' => self::num( $in['gap_y'] ?? 0, 0, 50 ),
		);
		if ( 'label' === $page ) {
			$cols = 1;
			$rows = 1;
			$m    = array_merge( $m, array( 'top' => 0, 'left' => 0, 'gap_x' => 0, 'gap_y' => 0 ) );
		}
		// passt das Raster auf die Seite?
		list( $pw, $ph ) = self::page_size( array( 'm' => $m, 'width_mm' => $w, 'height_mm' => $h ) );
		if ( $m['left'] + $cols * $w + ( $cols - 1 ) * $m['gap_x'] > $pw + 0.01 || $m['top'] + $rows * $h + ( $rows - 1 ) * $m['gap_y'] > $ph + 0.01 ) {
			return new WP_Error( 'mc_tpl', __( 'Das Raster ist größer als die Seite. Bitte Spalten, Zeilen, Maße oder Ränder prüfen.', 'multichannel' ) );
		}

		$els = array();
		if ( isset( $in['el'] ) && is_array( $in['el'] ) ) {
			foreach ( $in['el'] as $e ) {
				if ( ! is_array( $e ) || ! isset( $e['type'] ) || ! isset( self::types()[ $e['type'] ] ) ) {
					continue;
				}
				$color = isset( $e['color'] ) ? sanitize_hex_color( (string) $e['color'] ) : '';
				$els[] = array(
					'type'  => (string) $e['type'],
					'x'     => self::num( $e['x'] ?? 0, 0, 400 ),
					'y'     => self::num( $e['y'] ?? 0, 0, 400 ),
					'w'     => self::num( $e['w'] ?? 20, 1, 400, 20 ),
					'h'     => self::num( $e['h'] ?? 8, 1, 400, 8 ),
					'size'  => self::num( $e['size'] ?? 12, 4, 150, 12 ),
					'bold'  => empty( $e['bold'] ) ? 0 : 1,
					'upper' => empty( $e['upper'] ) ? 0 : 1,
					'wrap'  => empty( $e['wrap'] ) ? 0 : 1,
					'align' => in_array( $e['align'] ?? '', array( 'left', 'center', 'right' ), true ) ? $e['align'] : 'left',
					'color' => $color ? $color : '#000000',
					'text'  => sanitize_text_field( $e['text'] ?? '' ),
				);
			}
		}
		$data = array(
			'name'      => $name,
			'width_mm'  => $w,
			'height_mm' => $h,
			'cols'      => $cols,
			'rows_n'    => $rows,
			'margins'   => wp_json_encode( $m ),
			'layout'    => wp_json_encode( array( 'elements' => $els ) ),
		);
		$tbl = MC_DB::t( 'badge_templates' );
		if ( $id > 0 ) {
			$wpdb->update( $tbl, $data, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			MC_DB::audit( 'badge_template_update', 'badge_template', $id );
			return $id;
		}
		$wpdb->insert( $tbl, $data ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		MC_DB::audit( 'badge_template_create', 'badge_template', (int) $wpdb->insert_id );
		return (int) $wpdb->insert_id;
	}

	public static function delete( int $id ): void {
		global $wpdb;
		$wpdb->delete( MC_DB::t( 'badge_templates' ), array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		MC_DB::audit( 'badge_template_delete', 'badge_template', $id );
	}

	// Standard-Vorlagen (Muster): FIRMA fett GROSS, Name drunter, QR rechts, s/w
	public static function seed(): void {
		global $wpdb;
		$tbl  = MC_DB::t( 'badge_templates' );
		$have = (array) $wpdb->get_col( "SELECT name FROM {$tbl}" ); // phpcs:ignore WordPress.DB
		// Elemente: Typ, x, y, w, h, Schrift (pt), fett, Ausrichtung, GROSS, Umbruch
		$el   = static function ( string $type, float $x, float $y, float $w, float $h, float $size, int $bold = 0, int $upper = 0, int $wrap = 0 ): array {
			return array( 'type' => $type, 'x' => $x, 'y' => $y, 'w' => $w, 'h' => $h, 'size' => $size, 'bold' => $bold, 'upper' => $upper, 'wrap' => $wrap, 'align' => 'left', 'color' => '#000000', 'text' => '' );
		};
		$mk = static function ( float $dx, float $dy ) use ( $el ): array {
			return array(
				$el( 'company', 6.5 + $dx, 9 + $dy, 58, 13, 21, 1, 1, 1 ),
				$el( 'name', 6.5 + $dx, 23 + $dy, 58, 9, 20 ),
				$el( 'linkqr', 68 + $dx, 6.5 + $dy, 25, 25, 0 ),
			);
		};
		$sets = array(
			array( 'name' => 'Aufkleber 99,1 × 38,1 mm (A4, 14 pro Bogen, Avery L7163 / J8163 und Gleichformate)', 'width_mm' => 99.1, 'height_mm' => 38.1, 'cols' => 2, 'rows_n' => 7, 'page' => 'a4', 'top' => 15.15, 'left' => 4.65, 'gap_x' => 2.5, 'gap_y' => 0, 'el' => $mk( 0, 0 ) ),
			array( 'name' => 'Direktdruck auf Badge A6 105 × 148 mm (weiße Fläche), 1 pro Blatt', 'width_mm' => 105, 'height_mm' => 148, 'cols' => 1, 'rows_n' => 1, 'page' => 'a6', 'top' => 0, 'left' => 0, 'gap_x' => 0, 'gap_y' => 0, 'el' => $mk( 2.5, 62.5 ) ),
			array( 'name' => 'Direktdruck auf Badge A6 (weiße Fläche), 4 pro A4', 'width_mm' => 105, 'height_mm' => 148, 'cols' => 2, 'rows_n' => 2, 'page' => 'a4', 'top' => 0.5, 'left' => 0, 'gap_x' => 0, 'gap_y' => 0, 'el' => $mk( 2.5, 62.5 ) ),
		);
		foreach ( $sets as $s ) {
			if ( ! in_array( $s['name'], $have, true ) ) {
				self::save( $s );
			}
		}
	}

	// einmalig beim Umbau aufs neue Muster, die 3 Standard-Vorlagen neu anlegen
	public static function reseed(): void {
		global $wpdb;
		$tbl = MC_DB::t( 'badge_templates' );
		$wpdb->query( "DELETE FROM {$tbl} WHERE name LIKE 'Aufkleber 99,1%' OR name LIKE 'Direktdruck auf Badge A6%'" ); // phpcs:ignore WordPress.DB
		self::seed();
	}
}
