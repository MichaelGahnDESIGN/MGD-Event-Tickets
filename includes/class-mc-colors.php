<?php
defined( 'ABSPATH' ) || exit;

// Farben als Variablen (--mc-primary usw.) > Einstellungen "Hauptfarbe" + "Dunkle Farbe", Rest wird berechnet
// CSS hat überall var(--mc-..., alter Wert) > ohne Ausgabe hier bleibt alles wie vorher
class MC_Colors {

	public static function init(): void {
		add_action( 'wp_head', array( __CLASS__, 'print_tag' ), 1 );
		add_action( 'admin_head', array( __CLASS__, 'print_tag' ), 1 );
		add_action( 'login_head', array( __CLASS__, 'print_tag' ), 1 );
	}

	// gespeicherte Farbe oder Standard der Ausgabe
	private static function base( string $key ): string {
		$v = sanitize_hex_color( (string) MC_DB::setting( 'color_' . $key, '' ) );
		if ( $v ) {
			return strtolower( $v );
		}
		$e = (array) mc_edition( 'colors' );
		return strtolower( (string) ( $e[ $key ] ?? '' ) );
	}

	// eigene Farben gespeichert? (sonst bei MGD Messe gar nix ausgeben)
	public static function custom(): bool {
		return '' !== (string) MC_DB::setting( 'color_primary', '' ) || '' !== (string) MC_DB::setting( 'color_dark', '' );
	}

	public static function active(): bool {
		return self::custom() || (bool) mc_edition( 'colors_always' );
	}

	// "#d9076d" > array( 217, 7, 109 )
	public static function rgb( string $hex ): array {
		$h = ltrim( $hex, '#' );
		if ( 3 === strlen( $h ) ) {
			$h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
		}
		return array( hexdec( substr( $h, 0, 2 ) ), hexdec( substr( $h, 2, 2 ) ), hexdec( substr( $h, 4, 2 ) ) );
	}

	// zwei Farben mischen, $t = Anteil von $b (0..1)
	public static function mix( string $a, string $b, float $t ): string {
		$x = self::rgb( $a );
		$y = self::rgb( $b );
		$o = '#';
		for ( $i = 0; $i < 3; $i++ ) {
			$o .= str_pad( dechex( (int) round( $x[ $i ] + ( $y[ $i ] - $x[ $i ] ) * $t ) ), 2, '0', STR_PAD_LEFT );
		}
		return $o;
	}

	// ganze Palette (berechnet aus Haupt- und dunkler Farbe)
	public static function palette(): array {
		$p = self::base( 'primary' );
		$d = self::base( 'dark' );
		if ( ! $p || ! $d ) {
			return array();
		}
		return array(
			'primary'      => $p,
			'primary-rgb'  => implode( ',', self::rgb( $p ) ),
			'primary-dark' => self::mix( $p, '#000000', 0.18 ),
			'primary-light'=> self::mix( $p, '#ffffff', 0.45 ),
			'dark'         => $d,
			'dark-rgb'     => implode( ',', self::rgb( $d ) ),
			'dark-2'       => self::mix( $d, $p, 0.18 ),
			'dark-2-rgb'   => implode( ',', self::rgb( self::mix( $d, $p, 0.35 ) ) ), // Lichtschein, etwas kräftiger
		);
	}

	// echte Farbe für Mails, SVG usw. (dort gehen keine Variablen)
	public static function hex( string $name, string $fallback ): string {
		if ( ! self::active() ) {
			return $fallback;
		}
		$p = self::palette();
		return isset( $p[ $name ] ) && '#' === $p[ $name ][0] ? $p[ $name ] : $fallback;
	}

	public static function vars(): string {
		if ( ! self::active() ) {
			return '';
		}
		$o = '';
		foreach ( self::palette() as $k => $v ) {
			$o .= '--mc-' . $k . ':' . $v . ';';
		}
		return '' !== $o ? ':root{' . $o . '}' : '';
	}

	public static function style_tag(): string {
		$v = self::vars();
		return '' !== $v ? '<style id="mc-colors">' . $v . '</style>' : '';
	}

	// Hintergrundbild der Profilseiten: Einstellung, sonst Standard der Ausgabe
	public static function profile_bg(): string {
		$u = trim( (string) MC_DB::setting( 'profile_bg', '' ) );
		return esc_url_raw( '' !== $u ? $u : (string) mc_edition( 'profile_bg' ) );
	}

	public static function print_tag(): void {
		echo self::style_tag(); // phpcs:ignore WordPress.Security.EscapeOutput -- nur geprüfte Hex-Werte
		$bg = str_replace( array( '"', '\\', '<', '>', "\n" ), '', self::profile_bg() );
		if ( '' !== $bg ) {
			echo '<style id="mc-profile-bg">:root{--mc-profile-bg:url("' . $bg . '")}</style>'; // phpcs:ignore WordPress.Security.EscapeOutput -- esc_url_raw + ohne Anführungszeichen
		}
	}
}
