<?php
defined( 'ABSPATH' ) || exit;

/* Mini PDF-Writer, nur Text + Linien, Helvetica. Reicht für Rechnungen, keine Lib nötig */
class MC_PDF {

	const W = 595;
	const H = 842;

	private $pages = array();
	private $cur   = -1;
	private $tc    = '0 0 0'; // Textfarbe rgb 0-1
	private $img   = null; // Bild (Palette + Flate), nur 1 pro PDF

	// Zeichenbreiten ASCII 32..126, pro 1000 Einheiten
	private static $helv = array( 278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556, 1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556, 333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, 556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584 );
	private static $bold = array( 278, 333, 474, 556, 556, 889, 722, 238, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 333, 333, 584, 584, 584, 611, 975, 722, 722, 722, 722, 667, 611, 778, 722, 278, 556, 722, 611, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 333, 278, 333, 584, 556, 333, 556, 611, 556, 611, 556, 333, 611, 611, 278, 278, 556, 278, 889, 611, 611, 611, 611, 389, 556, 333, 611, 556, 778, 556, 556, 500, 389, 280, 389, 584 );

	public function add_page(): void {
		$this->pages[] = '';
		$this->cur     = count( $this->pages ) - 1;
	}

	// UTF-8 > Windows-1252 damit ä ö ü ß € stimmen
	private static function enc( string $s ): string {
		if ( function_exists( 'mb_convert_encoding' ) ) {
			$o = mb_convert_encoding( $s, 'Windows-1252', 'UTF-8' );
		} else {
			$o = (string) iconv( 'UTF-8', 'Windows-1252//TRANSLIT', $s );
		}
		return str_replace( array( '\\', '(', ')', "\r" ), array( '\\\\', '\\(', '\\)', '' ), $o );
	}

	public function width( string $s, float $size, bool $bold = false ): float {
		$t = $bold ? self::$bold : self::$helv;
		$w = 0;
		foreach ( preg_split( '//u', $s, -1, PREG_SPLIT_NO_EMPTY ) as $ch ) {
			$o  = ord( $ch[0] );
			$w += ( 1 === strlen( $ch ) && $o >= 32 && $o <= 126 ) ? $t[ $o - 32 ] : 556;
		}
		return $w * $size / 1000;
	}

	// y von oben gemessen, $align l/r/c (x = dann rechter Rand bzw. Mitte)
	public function text( float $x, float $y, string $s, float $size = 10, bool $bold = false, string $align = 'l' ): void {
		if ( 'r' === $align ) {
			$x -= $this->width( $s, $size, $bold );
		} elseif ( 'c' === $align ) {
			$x -= $this->width( $s, $size, $bold ) / 2;
		}
		$this->pages[ $this->cur ] .= sprintf( "%s rg BT /%s %.1F Tf %.2F %.2F Td (%s) Tj ET\n", $this->tc, $bold ? 'F2' : 'F1', $size, $x, self::H - $y, self::enc( $s ) );
	}

	// Textfarbe Hex (z.B. FFFFFF)
	public function text_color( string $hex ): void {
		$this->tc = self::rgb( $hex );
	}

	private static function rgb( string $hex ): string {
		$hex = ltrim( $hex, '#' );
		return sprintf( '%.3F %.3F %.3F', hexdec( substr( $hex, 0, 2 ) ) / 255, hexdec( substr( $hex, 2, 2 ) ) / 255, hexdec( substr( $hex, 4, 2 ) ) / 255 );
	}

	// Rechteck gefüllt, y von oben
	public function rect( float $x, float $y, float $w, float $h, string $hex = '000000' ): void {
		$this->pages[ $this->cur ] .= sprintf( "%s rg %.2F %.2F %.2F %.2F re f\n", self::rgb( $hex ), $x, self::H - $y - $h, $w, $h );
	}

	// Logo aus .bin (Breite, Höhe, Farbanzahl, Palette, zlib-Daten), y von oben, Höhe aus Breite
	public function image( string $file, float $x, float $y, float $w ): void {
		$b = is_readable( $file ) ? (string) file_get_contents( $file ) : '';
		if ( strlen( $b ) < 10 ) {
			return;
		}
		$h = unpack( 'nw/nh/Cn', $b );
		$n = (int) $h['n'];
		if ( ! $this->img ) {
			$this->img = array( 'w' => (int) $h['w'], 'h' => (int) $h['h'], 'n' => $n, 'pal' => bin2hex( substr( $b, 5, $n * 3 ) ), 'data' => substr( $b, 5 + $n * 3 ) );
		}
		$ph                       = $w * $h['h'] / $h['w'];
		$this->pages[ $this->cur ] .= sprintf( "q %.2F 0 0 %.2F %.2F %.2F cm /Im1 Do Q\n", $w, $ph, $x, self::H - $y - $ph );
	}

	public function line( float $x1, float $y1, float $x2, float $y2, float $w = 0.5 ): void {
		$this->pages[ $this->cur ] .= sprintf( "%.2F w %.2F %.2F m %.2F %.2F l S\n", $w, $x1, self::H - $y1, $x2, self::H - $y2 );
	}

	public function output(): string {
		$objs   = array();
		$objs[] = '<< /Type /Catalog /Pages 2 0 R >>';
		$kids   = array();
		for ( $i = 0; $i < count( $this->pages ); $i++ ) {
			$kids[] = ( 5 + $i * 2 ) . ' 0 R';
		}
		$objs[] = '<< /Type /Pages /Kids [' . implode( ' ', $kids ) . '] /Count ' . count( $this->pages ) . ' >>';
		$objs[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
		$objs[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
		foreach ( $this->pages as $i => $content ) {
			$objs[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >>' . ( $this->img ? ' /XObject << /Im1 ' . ( 5 + count( $this->pages ) * 2 ) . ' 0 R >>' : '' ) . ' >> /Contents ' . ( 6 + $i * 2 ) . ' 0 R >>';
			$objs[] = '<< /Length ' . strlen( $content ) . " >>\nstream\n" . $content . 'endstream';
		}
		if ( $this->img ) {
			$i      = $this->img;
			$objs[] = '<< /Type /XObject /Subtype /Image /Width ' . $i['w'] . ' /Height ' . $i['h'] . ' /ColorSpace [/Indexed /DeviceRGB ' . ( $i['n'] - 1 ) . ' <' . $i['pal'] . '>] /BitsPerComponent 8 /Filter /FlateDecode /Length ' . strlen( $i['data'] ) . " >>\nstream\n" . $i['data'] . "\nendstream";
		}
		$pdf  = "%PDF-1.4\n";
		$offs = array();
		foreach ( $objs as $n => $o ) {
			$offs[ $n ] = strlen( $pdf );
			$pdf       .= ( $n + 1 ) . " 0 obj\n" . $o . "\nendobj\n";
		}
		$xref = strlen( $pdf );
		$pdf .= "xref\n0 " . ( count( $objs ) + 1 ) . "\n0000000000 65535 f \n";
		foreach ( $offs as $o ) {
			$pdf .= sprintf( "%010d 00000 n \n", $o );
		}
		$pdf .= 'trailer << /Size ' . ( count( $objs ) + 1 ) . ' /Root 1 0 R >>' . "\nstartxref\n" . $xref . "\n%%EOF";
		return $pdf;
	}
}
