<?php
defined( 'ABSPATH' ) || exit;

// Mail Texte mit Formatierung (Editor): HTML Texte ins Mail-Design packen, Platzhalter sicher füllen
class MC_Mail_Rich {

	const MARK = '<!--mc-rich-->'; // Merker vorne am Text, dann baut der wp_mail Filter das fertige Mail
	private static $alt = '';

	public static function init(): void {
		add_filter( 'wp_mail', array( __CLASS__, 'subject_guard' ), 1 );
		add_filter( 'wp_mail', array( __CLASS__, 'wrap' ), 5 );
		add_action( 'phpmailer_init', array( __CLASS__, 'alt' ) );
	}

	// steht HTML drin (Editor) oder ist es normaler Text (alte Texte)?
	public static function is_rich( string $b ): bool {
		return (bool) preg_match( '/<(p|br|strong|b|em|i|u|ul|ol|li|a|h[1-4])[\s>\/]/i', $b );
	}

	public static function is_marked( string $b ): bool {
		return 0 === strpos( $b, self::MARK );
	}

	public static function unmark( string $b ): string {
		return 0 === strpos( $b, self::MARK ) ? substr( $b, strlen( self::MARK ) ) : $b;
	}

	// alter Text > HTML für den Editor (Leerzeile = Absatz, Zeile = Umbruch, Links klickbar)
	public static function to_html( string $t ): string {
		$t = trim( str_replace( "\r\n", "\n", $t ) );
		if ( '' === $t || self::is_rich( $t ) ) {
			return $t;
		}
		$out = '';
		foreach ( (array) preg_split( '/\n{2,}/', $t ) as $p ) {
			$p = trim( (string) $p );
			if ( '' === $p ) {
				continue;
			}
			$h    = nl2br( esc_html( $p ), false );
			$h    = preg_replace( '/(https?:\/\/[^\s<]+)/', '<a href="$1">$1</a>', $h );
			$out .= '<p>' . $h . "</p>\n";
		}
		return $out;
	}

	// HTML > einfacher Text (für Text-Teil der Mail, Plain-Mails)
	public static function to_plain( string $h ): string {
		$h = self::unmark( $h );
		$h = preg_replace_callback(
			'/<a [^>]*href="([^"]+)"[^>]*>(.*?)<\/a>/is',
			static function ( $m ) {
				$u = html_entity_decode( $m[1] );
				$t = trim( html_entity_decode( wp_strip_all_tags( $m[2] ) ) );
				return ( '' === $t || $t === $u ) ? $u : $t . ' (' . $u . ')';
			},
			$h
		);
		$h = preg_replace( '/<br\s*\/?>/i', "\n", (string) $h );
		$h = preg_replace( '/<\/(p|ul|ol|h[1-4])>/i', "\n\n", (string) $h );
		$h = preg_replace( '/<li[^>]*>/i', '- ', (string) $h );
		$h = preg_replace( '/<\/li>/i', "\n", (string) $h );
		$h = html_entity_decode( wp_strip_all_tags( (string) $h ), ENT_QUOTES, 'UTF-8' );
		return trim( (string) preg_replace( "/\n{3,}/", "\n\n", $h ) );
	}

	// Platzhalter füllen, Werte werden escaped (Kontaktformular etc.)
	public static function fill( string $h, array $vars ): string {
		$map = array();
		foreach ( $vars as $k => $v ) {
			$map[ '{' . $k . '}' ] = nl2br( esc_html( (string) $v ), false );
		}
		return strtr( $h, $map );
	}

	// Mail Stil: Absätze, Listen, Links, Zeile nur mit Link = Knopf
	// Textfarben (Hex => Name): Haupt- und dunkle Farbe aus den Einstellungen, dazu Mailtext und Rot
	public static function farben(): array {
		return array(
			strtoupper( MC_Colors::hex( 'primary', '#D9076D' ) ) => 'Hauptfarbe',
			strtoupper( MC_Colors::hex( 'dark', '#210035' ) )    => 'Dunkle Farbe',
			'#2B2B38' => 'Dunkel',
			'#D0021B' => 'Rot',
		);
	}

	// Einstellungen für den Editor (Farbwahl ohne freie Farbe)
	public static function mce_colors(): array {
		$map = array();
		foreach ( self::farben() as $hex => $name ) {
			$map[] = ltrim( $hex, '#' );
			$map[] = $name;
		}
		return array( 'textcolor_map' => wp_json_encode( $map ), 'textcolor_cols' => 5, 'textcolor_rows' => 1, 'custom_colors' => false ); // als JSON Text, sonst macht WP Buchstaben draus
	}

	// wp_kses_post + nur die 4 Farben als Inline-Style durchlassen
	public static function kses( string $h ): string {
		return wp_kses_post( self::colors( $h ) ); // kses IMMER als letzes, danach nix mehr am HTML drehen
	}

	// Farb Filter, über den HTML Parser statt Regex
	public static function colors( string $h ): string {
		$p = new WP_HTML_Tag_Processor( $h );
		while ( $p->next_tag() ) {
			$style = $p->get_attribute( 'style' );
			if ( null === $style ) {
				continue;
			}
			$keep = array();
			foreach ( explode( ';', is_string( $style ) ? $style : '' ) as $d ) {
				$d = trim( $d );
				if ( '' === $d ) {
					continue;
				}
				if ( preg_match( '/^(background[a-z-]*|color)\s*:\s*(.+)$/i', $d, $c ) ) {
					$hex = 'color' === strtolower( $c[1] ) ? self::to_hex( trim( $c[2] ) ) : '';
					if ( '' !== $hex ) {
						$keep[] = 'color:' . $hex;
					}
					continue;
				}
				$keep[] = $d;
			}
			if ( $keep ) {
				$p->set_attribute( 'style', implode( ';', $keep ) );
			} else {
				$p->remove_attribute( 'style' );
			}
		}
		return $p->get_updated_html();
	}

	// #hex oder rgb() -> erlaubter Hex-Wert oder leer
	private static function to_hex( string $v ): string {
		if ( preg_match( '/^rgb\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*\)$/i', $v, $r ) ) {
			$v = sprintf( '#%02X%02X%02X', min( 255, (int) $r[1] ), min( 255, (int) $r[2] ), min( 255, (int) $r[3] ) );
		}
		$v = strtoupper( $v );
		// alte Werte bleiben erlaubt, sonst verlieren gespeicherte Texte ihre Farbe
		return isset( self::farben()[ $v ] ) || in_array( $v, array( '#D9076D', '#210035' ), true ) ? $v : '';
	}

	public static function style( string $h, array $s ): string {
		$h = (string) preg_replace_callback(
			'#<p>\s*(?:<a [^>]*href="([^"]+)"[^>]*>(.*?)</a>|(https?://[^\s<]+))\s*</p>#is',
			static function ( $m ) use ( $s ) {
				$u = html_entity_decode( '' !== ( $m[1] ?? '' ) ? $m[1] : ( $m[3] ?? '' ) );
				$t = trim( html_entity_decode( wp_strip_all_tags( $m[2] ?? '' ) ) );
				if ( '' !== ( $m[1] ?? '' ) && '' !== $t && $t !== $u ) {
					return $m[0]; // Link mit eigenem Text bleibt normaler Link
				}
				return preg_match( '#^https?://#', $u ) ? MC_Mail_Design::text_to_html( $u, $s ) : $m[0];
			},
			$h
		);
		$h = preg_replace( '/<p>/i', '<p style="margin:0 0 18px">', $h );
		$h = preg_replace( '/<(ul|ol)>/i', '<$1 style="margin:0 0 18px;padding-left:22px">', (string) $h );
		return (string) preg_replace( '/<a (?![^>]*style=)/i', '<a style="color:' . esc_attr( $s['accent'] ) . ';font-weight:700" ', (string) $h );
	}

	// Sicherung: Mail ohne Betreff (oder mit dem Platzhalter Text) bekommt einen sinnvollen Betreff
	public static function subject_guard( $a ) {
		if ( ! is_array( $a ) ) {
			return $a;
		}
		$s = trim( (string) ( $a['subject'] ?? '' ) );
		if ( '' === $s || false !== strpos( $s, 'Betreff wird nicht gebraucht' ) ) {
			$a['subject'] = sprintf( /* translators: %s: Seitenname */ __( 'Nachricht von %s', 'multichannel' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
		}
		return $a;
	}

	// wp_mail Filter: Text mit Merker > fertiges HTML Mail (mit Design)
	public static function wrap( $a ) {
		if ( ! is_array( $a ) || 0 !== strpos( (string) ( $a['message'] ?? '' ), self::MARK ) ) {
			return $a;
		}
		$s    = MC_Mail_Design::settings();
		$body = self::unmark( (string) $a['message'] );
		$h    = $a['headers'] ?? array();
		$h    = is_array( $h ) ? $h : array_filter( array_map( 'trim', explode( "\n", str_replace( "\r\n", "\n", (string) $h ) ) ) );
		$h    = array_values( array_filter( $h, static fn( $l ) => ! preg_match( '/^content-type:/i', (string) $l ) ) );
		$h[]  = 'Content-Type: text/html; charset=UTF-8';
		self::$alt    = self::to_plain( $body );
		$inner        = self::style( $body, $s );
		$a['headers'] = $h;
		$a['message'] = ! empty( $s['enabled'] ) ? MC_Mail_Design::build( (string) ( $a['subject'] ?? '' ), $inner, $s ) : $inner;
		return $a;
	}

	public static function alt( $mailer ): void {
		if ( '' !== self::$alt && is_object( $mailer ) ) {
			$mailer->AltBody = self::$alt; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
			self::$alt       = '';
		}
	}
}
