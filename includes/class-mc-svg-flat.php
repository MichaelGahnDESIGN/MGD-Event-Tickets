<?php
defined( 'ABSPATH' ) || exit;

// Divi säubert Admin-SVGs und wirft <style> + Verlaufs-Verweise weg > Logo ohne Farben.
// Darum vorher flach klopfen: CSS als Attribute an die Formen. Säubern tut Divi danach wie immer
class MC_SVG_Flat {

	// darf als Attribut direkt ans Element, Rest landet in style=""
	private const ATTR = array( 'alignment-baseline', 'baseline-shift', 'clip-path', 'clip-rule', 'color', 'display', 'dominant-baseline', 'fill', 'fill-opacity', 'fill-rule', 'filter', 'font-family', 'font-size', 'font-style', 'font-weight', 'letter-spacing', 'marker-end', 'marker-mid', 'marker-start', 'mask', 'opacity', 'overflow', 'paint-order', 'shape-rendering', 'stop-color', 'stop-opacity', 'stroke', 'stroke-dasharray', 'stroke-dashoffset', 'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'stroke-opacity', 'stroke-width', 'text-anchor', 'vector-effect', 'visibility' );

	// gibt die flache SVG zurück, im Zweifel unverändert
	public static function flat( string $svg ): string {
		if ( strlen( $svg ) > 2097152 || preg_match( '/<!\s*(?:DOCTYPE|ENTITY)/i', $svg ) ) {
			return $svg;
		}
		$prev = libxml_use_internal_errors( true );
		$dom  = new DOMDocument();
		$ok   = $dom->loadXML( $svg, LIBXML_NONET | LIBXML_NOCDATA );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		if ( ! $ok || ! $dom->documentElement || 'svg' !== $dom->documentElement->localName ) {
			return $svg;
		}
		$css = self::css( $dom );
		$did = null !== $css && self::inline( $dom, $css );
		$did = self::gradients( $dom ) || $did;
		if ( ! $did ) {
			return $svg;
		}
		$out = $dom->saveXML( $dom->documentElement );
		return $out ? $out : $svg;
	}

	// Stylesheet lesen: nur .klasse, #id, tag, tag.klasse. Sonst null = Finger weg
	private static function css( DOMDocument $dom ): ?array {
		$txt = '';
		foreach ( $dom->getElementsByTagName( 'style' ) as $s ) {
			$txt .= $s->textContent . "\n";
		}
		$txt = trim( (string) preg_replace( '#/\*.*?\*/#s', '', $txt ) );
		if ( '' === $txt || false !== strpos( $txt, '@' ) || ! preg_match_all( '/([^{}]+)\{([^{}]*)\}/', $txt, $m, PREG_SET_ORDER ) ) {
			return null;
		}
		$rules = array();
		foreach ( $m as $nr => $r ) {
			$decl = self::decl( $r[2] );
			foreach ( explode( ',', $r[1] ) as $sel ) {
				if ( ! preg_match( '/^([a-zA-Z][\w-]*)?(?:([.#])([\w-]+))?$/', trim( $sel ), $p ) || '' === $p[0] ) {
					return null;
				}
				$tag  = $p[1] ?? '';
				$art  = $p[2] ?? '';
				$gew  = ( '#' === $art ? 100 : ( '.' === $art ? 10 : 0 ) ) + ( '' !== $tag ? 1 : 0 );
				$rules[] = array( $gew, $nr, $tag, $art, $p[3] ?? '', $decl );
			}
		}
		usort(
			$rules,
			static function ( $a, $b ) {
				return array( $a[0], $a[1] ) <=> array( $b[0], $b[1] );
			}
		);
		return $rules;
	}

	private static function decl( string $css ): array {
		$out = array();
		foreach ( explode( ';', $css ) as $d ) {
			$p = explode( ':', $d, 2 );
			if ( 2 === count( $p ) && preg_match( '/^-?[a-z][a-z-]*$/', strtolower( trim( $p[0] ) ) ) ) {
				$out[ strtolower( trim( $p[0] ) ) ] = trim( str_ireplace( '!important', '', $p[1] ) );
			}
		}
		return $out;
	}

	// Regeln an die Elemente hängen, <style> danach raus
	private static function inline( DOMDocument $dom, array $rules ): bool {
		foreach ( iterator_to_array( $dom->getElementsByTagName( '*' ) ) as $el ) {
			$klassen = preg_split( '/\s+/', (string) $el->getAttribute( 'class' ), -1, PREG_SPLIT_NO_EMPTY );
			$werte   = array();
			foreach ( $rules as $r ) {
				list( , , $tag, $art, $name, $decl ) = $r;
				if ( ( '' === $tag || $tag === $el->localName )
					&& ( '' === $art || ( '.' === $art && in_array( $name, $klassen, true ) ) || ( '#' === $art && $el->getAttribute( 'id' ) === $name ) ) ) {
					$werte = array_merge( $werte, $decl );
				}
			}
			if ( ! $werte ) {
				continue;
			}
			$style = self::decl( (string) $el->getAttribute( 'style' ) ); // style="" schlägt Stylesheet
			foreach ( $werte as $k => $v ) {
				if ( isset( $style[ $k ] ) ) {
					continue;
				}
				if ( in_array( $k, self::ATTR, true ) ) {
					$el->setAttribute( $k, $v );
				} else {
					$style[ $k ] = $v;
				}
			}
			if ( $style ) {
				$txt = '';
				foreach ( $style as $k => $v ) {
					$txt .= $k . ':' . $v . ';';
				}
				$el->setAttribute( 'style', $txt );
			}
		}
		foreach ( iterator_to_array( $dom->getElementsByTagName( 'style' ) ) as $s ) {
			$s->parentNode->removeChild( $s );
		}
		return true;
	}

	// Verläufe mit href="#anderer" auflösen: Stops + fehlende Werte rüberkopieren
	private static function gradients( DOMDocument $dom ): bool {
		$alle = array();
		foreach ( array( 'linearGradient', 'radialGradient' ) as $t ) {
			foreach ( $dom->getElementsByTagName( $t ) as $g ) {
				$alle[ $g->getAttribute( 'id' ) ] = $g;
			}
		}
		$href = static function ( DOMElement $g ): string {
			$h = $g->getAttribute( 'href' );
			return ltrim( '' !== $h ? $h : $g->getAttributeNS( 'http://www.w3.org/1999/xlink', 'href' ), '#' );
		};
		$did = false;
		foreach ( $alle as $g ) {
			$ziel = $href( $g );
			$gesehen = array();
			while ( isset( $alle[ $ziel ] ) && ! isset( $gesehen[ $ziel ] ) ) {
				$gesehen[ $ziel ] = true;
				$q = $alle[ $ziel ];
				foreach ( $q->attributes as $a ) {
					if ( ! in_array( $a->localName, array( 'id', 'href' ), true ) && ! $g->hasAttribute( $a->nodeName ) ) {
						$g->setAttribute( $a->nodeName, $a->nodeValue );
					}
				}
				if ( 0 === $g->getElementsByTagName( 'stop' )->length ) {
					foreach ( $q->getElementsByTagName( 'stop' ) as $stop ) {
						$g->appendChild( $stop->cloneNode( true ) );
					}
				}
				$ziel = $href( $q );
			}
			if ( $gesehen ) {
				$g->removeAttribute( 'href' );
				$g->removeAttributeNS( 'http://www.w3.org/1999/xlink', 'href' );
				$did = true;
			}
		}
		return $did;
	}
}
