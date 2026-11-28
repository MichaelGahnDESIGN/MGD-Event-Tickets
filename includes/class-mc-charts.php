<?php
defined( 'ABSPATH' ) || exit;

/* Kleine SVG-Diagramme ohne Lib */
class MC_Charts {

	// Säulen, $data = [ [Beschriftung, Wert], ... ]
	public static function bars( array $data, string $label, string $color = '', int $w = 640, int $h = 220 ): string {
		$color = '' !== $color ? $color : MC_Colors::hex( 'primary', '#D9076D' ); // Standard = Hauptfarbe
		if ( empty( $data ) ) {
			return '<p class="mc-muted">' . esc_html__( 'Noch keine Daten.', 'multichannel' ) . '</p>';
		}
		$max   = max( 1, (float) max( array_column( $data, 1 ) ) );
		$n     = count( $data );
		$left  = 36;
		$bot   = 26;
		$plotw = $w - $left - 8;
		$ploth = $h - $bot - 14;
		$bw    = $plotw / $n;
		$out   = '<svg class="mc-chart" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="' . esc_attr( $label ) . '" preserveAspectRatio="xMidYMid meet">';
		// Hilfslinien
		for ( $i = 0; $i <= 4; $i++ ) {
			$y    = 8 + $ploth - $ploth * $i / 4;
			$out .= '<line x1="' . $left . '" y1="' . $y . '" x2="' . ( $w - 8 ) . '" y2="' . $y . '" stroke="#e9e9e9"/>';
			$out .= '<text x="' . ( $left - 6 ) . '" y="' . ( $y + 4 ) . '" text-anchor="end" font-size="11" fill="#6b6b6b">' . esc_html( self::short( $max * $i / 4 ) ) . '</text>';
		}
		$step = max( 1, (int) ceil( $n / 8 ) );
		foreach ( $data as $i => $d ) {
			$bh   = $ploth * ( (float) $d[1] / $max );
			$x    = $left + $i * $bw + $bw * 0.15;
			$out .= '<rect x="' . round( $x, 1 ) . '" y="' . round( 8 + $ploth - $bh, 1 ) . '" width="' . round( $bw * 0.7, 1 ) . '" height="' . round( $bh, 1 ) . '" rx="2" fill="' . esc_attr( $color ) . '"><title>' . esc_html( $d[0] . ': ' . self::short( (float) $d[1] ) ) . '</title></rect>';
			if ( 0 === $i % $step ) {
				$out .= '<text x="' . round( $left + $i * $bw + $bw / 2, 1 ) . '" y="' . ( $h - 8 ) . '" text-anchor="middle" font-size="11" fill="#6b6b6b">' . esc_html( $d[0] ) . '</text>';
			}
		}
		return $out . '</svg>';
	}

	// Balken waagerecht, $data = [ [Name, Wert, Farbe?], ... ]
	public static function hbars( array $data, string $label, string $color = '' ): string {
		$color = '' !== $color ? $color : MC_Colors::hex( 'primary', '#D9076D' ); // Standard = Hauptfarbe
		if ( empty( $data ) ) {
			return '<p class="mc-muted">' . esc_html__( 'Noch keine Daten.', 'multichannel' ) . '</p>';
		}
		$max = max( 1, (float) max( array_column( $data, 1 ) ) );
		$h   = 30 * count( $data ) + 8;
		$out = '<svg class="mc-chart" viewBox="0 0 640 ' . $h . '" role="img" aria-label="' . esc_attr( $label ) . '">';
		foreach ( $data as $i => $d ) {
			$y    = 4 + $i * 30;
			$bw   = 300 * ( (float) $d[1] / $max );
			$col  = $d[2] ?? $color;
			$out .= '<text x="0" y="' . ( $y + 17 ) . '" font-size="13" fill="#333">' . esc_html( mb_strimwidth( (string) $d[0], 0, 34, '…' ) ) . '</text>';
			$out .= '<rect x="250" y="' . ( $y + 4 ) . '" width="' . round( max( 2, $bw ), 1 ) . '" height="18" rx="3" fill="' . esc_attr( $col ) . '"/>';
			$out .= '<text x="' . round( 256 + max( 2, $bw ), 1 ) . '" y="' . ( $y + 17 ) . '" font-size="13" font-weight="700" fill="' . esc_attr( MC_Colors::hex( 'dark', '#12111D' ) ) . '">' . esc_html( self::short( (float) $d[1] ) ) . '</text>';
		}
		return $out . '</svg>';
	}

	private static function short( float $v ): string {
		return ( $v >= 1000 ) ? number_format_i18n( $v / 1000, 1 ) . 'k' : number_format_i18n( $v, $v == (int) $v ? 0 : 1 ); // phpcs:ignore Universal.Operators.StrictComparisons
	}
}
