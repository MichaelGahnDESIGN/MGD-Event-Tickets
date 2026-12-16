<?php
defined( 'ABSPATH' ) || exit;

// SVG Upload Check: Pixelbild, echter Text oder leer > sperren + Hinweis. CMYK/Pantone nur Tipp
class MC_SVG_Check {

	public static function init(): void {
		// ganz früh, sonst hat die Säuberung das Bild schon rausgeworfen
		add_filter( 'wp_handle_upload_prefilter', array( __CLASS__, 'prefilter' ), 1 );
		add_filter( 'wp_handle_sideload_prefilter', array( __CLASS__, 'prefilter' ), 1 );
	}

	// '' = ok, 'bild' = Foto/Pixelbild drin, 'schrift' = Text nicht in Pfaden, 'leer' = keine Zeichnung
	public static function problem( string $svg ): string {
		if ( "\xFF\xFE" === substr( $svg, 0, 2 ) || "\xFE\xFF" === substr( $svg, 0, 2 ) ) { // UTF-16
			$svg = (string) mb_convert_encoding( $svg, 'UTF-8', 'UTF-16' );
		}
		$svg = (string) preg_replace( '/<!--.*?-->/s', '', $svg );
		if ( preg_match( '#<\s*(?:[\w.-]+:)?image[\s/>]#i', $svg ) ) {
			return 'bild';
		}
		// eingebettete Fonts überleben die Säuberung nicht, also zählt jeder sichtbare Text
		if ( preg_match_all( '#<\s*((?:[\w.-]+:)?text)\b[^>]*?(?<!/)>(.*?)</\s*\1\s*>#is', $svg, $m ) ) {
			foreach ( $m[2] as $inhalt ) {
				$inhalt = strip_tags( str_replace( array( '<![CDATA[', ']]>' ), '', $inhalt ) );
				$inhalt = (string) preg_replace( '/[\s\x{00A0}\x{200B}]+/u', '', html_entity_decode( $inhalt, ENT_QUOTES | ENT_XML1, 'UTF-8' ) );
				if ( '' !== $inhalt ) {
					return 'schrift';
				}
			}
		}
		if ( ! preg_match( '#<\s*(?:[\w.-]+:)?(?:path|rect|circle|ellipse|line|polyline|polygon|use)[\s/>]#i', $svg ) ) {
			return 'leer';
		}
		return '';
	}

	// CMYK/Pantone Spuren > geht durch, nur Hinweis. SVG selbst ist immer RGB, darum best effort
	public static function farb_tipp( string $svg ): string {
		if ( ! preg_match( '#device-cmyk\s*\(|icc-color\s*\(|<\s*(?:[\w.-]+:)?color-profile|mode(?:="|>)CMYK|PANTONE[ _]+\d#i', $svg ) ) {
			return '';
		}
		return self::farb_text();
	}

	public static function farb_text(): string {
		return __( 'Hinweis zu den Farben: Die Datei enthält CMYK- oder Pantone-Angaben. Am Bildschirm werden daraus RGB-Farben, die leicht abweichen können. Bitte prüfe das Logo nach dem Speichern.', 'multichannel' );
	}

	// Text für den Nutzer, $png = Speaker oder Mediathek > PNG Hinweis
	public static function message( string $why, bool $png = true ): string {
		if ( 'schrift' === $why ) {
			$msg = __( 'SVG abgelehnt: Der Text ist noch als Schrift gespeichert. Die Schrift wird nicht mitgeliefert, das Logo sähe auf anderen Geräten anders aus.', 'multichannel' );
			$tip = __( 'Bitte den Text in Pfade umwandeln und neu als SVG speichern. Illustrator: „Schrift > In Pfade umwandeln“. Inkscape: „Pfad > Objekt in Pfad umwandeln“.', 'multichannel' );
			return $msg . ' ' . $tip . ( $png ? ' ' . __( 'Nur Speaker-Logos dürfen auch als PNG hochgeladen werden.', 'multichannel' ) : '' );
		}
		$msg = 'bild' === $why
			? __( 'SVG abgelehnt: Die Datei enthält ein Foto bzw. Pixelbild. Solche Bilder werden aus Sicherheitsgründen entfernt, das Logo wäre dann leer.', 'multichannel' )
			: __( 'SVG abgelehnt: Die Datei enthält keine Zeichnung, das Logo wäre leer.', 'multichannel' );
		$tip = __( 'Bitte eine echte Vektor-SVG verwenden (beim Grafiker oder Hersteller des Logos anfragen).', 'multichannel' );
		if ( $png ) { // PNG nur für Speaker, nie für Aussteller
			$tip .= ' ' . __( 'Nur Speaker-Logos dürfen auch als PNG hochgeladen werden.', 'multichannel' );
		}
		return $msg . ' ' . $tip;
	}

	// Mediathek + alle normalen WP Uploads
	public static function prefilter( $file ) {
		$name = (string) ( $file['name'] ?? '' );
		$tmp  = (string) ( $file['tmp_name'] ?? '' );
		if ( 'svg' !== strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) || '' === $tmp || ! is_readable( $tmp ) ) {
			return $file;
		}
		$svg = (string) file_get_contents( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$why = self::problem( $svg );
		if ( '' !== $why ) {
			$file['error'] = self::message( $why );
		} elseif ( current_user_can( 'manage_options' ) && is_writable( $tmp ) ) { // nur Admin Uploads säubert Divi
			$flach = MC_SVG_Flat::flat( $svg );
			if ( $flach !== $svg && false !== file_put_contents( $tmp, $flach ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
				clearstatcache( true, $tmp );
				$file['size'] = strlen( $flach );
			}
		}
		return $file;
	}
}
