<?php
defined( 'ABSPATH' ) || exit;

// Rechtliche Links im Fuß aller Mails. Quelle: Menü "Footer – Rechtliches" (Design > Menüs), Impressum + Datenschutz sind immer dabei
class MC_Mail_Legal {

	const MENU = 'Footer – Rechtliches';

	// Liste [Titel, URL]
	public static function items( array $s ): array {
		$out = array();
		$m   = wp_get_nav_menu_object( self::MENU );
		if ( $m ) {
			foreach ( (array) wp_get_nav_menu_items( $m->term_id ) as $i ) {
				$out[] = array( wp_strip_all_tags( (string) $i->title ), (string) $i->url );
			}
		}
		if ( ! $out ) {
			$out = array( array( 'AGB', '/agb/' ), array( 'Datenschutz', '/datenschutz/' ) );
		}
		// Pflicht: Impressum + Datenschutz
		foreach ( array( 'impressum' => 'Impressum', 'datenschutz' => 'Datenschutz' ) as $slug => $label ) {
			$have = false;
			foreach ( $out as $o ) {
				$have = $have || false !== stripos( $o[1] . ' ' . $o[0], $slug );
			}
			if ( ! $have ) {
				$out[] = array( $label, '/' . $slug . '/' );
			}
		}
		// weitere Links aus dem Design (Text|Adresse), ohne Doppelte
		foreach ( preg_split( '/\n/', (string) ( $s['footer_links'] ?? '' ) ) as $row ) {
			$p = array_map( 'trim', explode( '|', $row, 2 ) );
			if ( 2 === count( $p ) && '' !== $p[0] && '' !== $p[1] ) {
				$out[] = $p;
			}
		}
		$seen = array();
		$res  = array();
		foreach ( $out as $o ) {
			$u   = 0 === strpos( $o[1], 'http' ) ? $o[1] : home_url( $o[1] );
			$key = untrailingslashit( preg_replace( '#^https?://(www\.)?#', '', $u ) );
			if ( isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;
			$res[]        = array( $o[0], $u );
		}
		return $res;
	}

	// Links als HTML, Farbe je nach Untergrund (weiß auf dunklem Fuß)
	public static function html( array $s, string $color = '#ffffff' ): string {
		$l = array();
		foreach ( self::items( $s ) as $o ) {
			$l[] = '<a href="' . esc_url( $o[1] ) . '" style="color:' . esc_attr( $color ) . ';text-decoration:underline">' . esc_html( $o[0] ) . '</a>';
		}
		return implode( ' &nbsp;·&nbsp; ', $l );
	}

	// Text-Fassung (für die einfache Text-Version)
	public static function plain( array $s ): string {
		$l = array();
		foreach ( self::items( $s ) as $o ) {
			$l[] = $o[0] . ': ' . $o[1];
		}
		return implode( "\n", $l );
	}
}
