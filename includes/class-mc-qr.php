<?php
defined( 'ABSPATH' ) || exit;

/* QR-Code Generator, lokal ohne Lib - Byte-Modus, EC M, Version 1-6 (max 106 Zeichen) */
class MC_QR {

	// Tabelle pro Version: Daten-CW, EC-CW je Block, Blöcke, Ausrichtung-Mitte
	private const V = array(
		1 => array( 16, 10, 1, 0 ),
		2 => array( 28, 16, 1, 18 ),
		3 => array( 44, 26, 1, 22 ),
		4 => array( 64, 18, 2, 26 ),
		5 => array( 86, 24, 2, 30 ),
		6 => array( 108, 16, 4, 34 ),
	);

	private $size;
	private $m;   // Module true/false
	private $fn;  // Funktionsmodule, nicht maskieren

	// Matrix aus Text (bool[][])
	public static function matrix( string $text ): array {
		$qr = new self();
		return $qr->build( $text );
	}

	// SVG fertig, Modulgröße $px, Rand 4 Module
	public static function svg( string $text, int $px = 4, int $quiet = 4 ): string {
		$m   = self::matrix( $text );
		$n   = count( $m );
		$dim = ( $n + 2 * $quiet ) * $px;
		$d   = '';
		foreach ( $m as $y => $row ) {
			foreach ( $row as $x => $on ) {
				if ( $on ) {
					$d .= 'M' . ( ( $x + $quiet ) * $px ) . ',' . ( ( $y + $quiet ) * $px ) . 'h' . $px . 'v' . $px . 'h-' . $px . 'z';
				}
			}
		}
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $dim . ' ' . $dim . '" width="' . $dim . '" height="' . $dim . '" shape-rendering="crispEdges" role="img" aria-label="QR-Code"><rect width="100%" height="100%" fill="#fff"/><path d="' . $d . '" fill="#000"/></svg>';
	}

	private function build( string $text ): array {
		$len = strlen( $text );
		$ver = 0;
		foreach ( array( 1 => 14, 2 => 26, 3 => 42, 4 => 62, 5 => 84, 6 => 106 ) as $v => $cap ) {
			if ( $len <= $cap ) {
				$ver = $v;
				break;
			}
		}
		if ( 0 === $ver ) {
			return array();
		}
		list( $dcw, $ecw, $blocks ) = self::V[ $ver ];

		// Daten Bits
		$bits = '0100' . str_pad( decbin( $len ), 8, '0', STR_PAD_LEFT );
		foreach ( str_split( $text ) as $ch ) {
			$bits .= str_pad( decbin( ord( $ch ) ), 8, '0', STR_PAD_LEFT );
		}
		$bits .= str_repeat( '0', min( 4, $dcw * 8 - strlen( $bits ) ) );
		$bits .= str_repeat( '0', ( 8 - strlen( $bits ) % 8 ) % 8 );
		$data  = array_map( 'bindec', str_split( $bits, 8 ) );
		for ( $pad = 0xEC; count( $data ) < $dcw; $pad = ( 0xEC === $pad ) ? 0x11 : 0xEC ) {
			$data[] = $pad;
		}

		// Blöcke + Reed-Solomon
		$per    = intdiv( $dcw, $blocks );
		$dblk   = array();
		$eblk   = array();
		$gen    = self::rs_generator( $ecw );
		for ( $b = 0; $b < $blocks; $b++ ) {
			$chunk  = array_slice( $data, $b * $per, $per );
			$dblk[] = $chunk;
			$eblk[] = self::rs_remainder( $chunk, $gen );
		}
		$final = array();
		for ( $i = 0; $i < $per; $i++ ) {
			foreach ( $dblk as $blk ) {
				$final[] = $blk[ $i ];
			}
		}
		for ( $i = 0; $i < $ecw; $i++ ) {
			foreach ( $eblk as $blk ) {
				$final[] = $blk[ $i ];
			}
		}
		$stream = '';
		foreach ( $final as $cw ) {
			$stream .= str_pad( decbin( $cw ), 8, '0', STR_PAD_LEFT );
		}
		$stream .= str_repeat( '0', $ver > 1 ? 7 : 0 );

		// beste Maske suchen
		$best = null;
		$bpen = PHP_INT_MAX;
		for ( $mask = 0; $mask < 8; $mask++ ) {
			$this->frame( $ver );
			$this->place( $stream, $mask );
			$this->format( $mask );
			$pen = $this->penalty();
			if ( $pen < $bpen ) {
				$bpen = $pen;
				$best = $this->m;
			}
		}
		return $best;
	}

	private function set( int $x, int $y, bool $v ): void {
		$this->m[ $y ][ $x ]  = $v;
		$this->fn[ $y ][ $x ] = true;
	}

	// Gerüst leer - Suchmuster, Timing, Ausrichtung
	private function frame( int $ver ): void {
		$n          = 17 + 4 * $ver;
		$this->size = $n;
		$this->m    = array_fill( 0, $n, array_fill( 0, $n, false ) );
		$this->fn   = array_fill( 0, $n, array_fill( 0, $n, false ) );
		for ( $i = 0; $i < $n; $i++ ) {
			$this->set( 6, $i, 0 === $i % 2 );
			$this->set( $i, 6, 0 === $i % 2 );
		}
		foreach ( array( array( 3, 3 ), array( $n - 4, 3 ), array( 3, $n - 4 ) ) as $c ) {
			for ( $dy = -4; $dy <= 4; $dy++ ) {
				for ( $dx = -4; $dx <= 4; $dx++ ) {
					$d = max( abs( $dx ), abs( $dy ) );
					$x = $c[0] + $dx;
					$y = $c[1] + $dy;
					if ( $x >= 0 && $x < $n && $y >= 0 && $y < $n ) {
						$this->set( $x, $y, 2 !== $d && 4 !== $d );
					}
				}
			}
		}
		$a = self::V[ $ver ][3];
		if ( $a > 0 ) {
			for ( $dy = -2; $dy <= 2; $dy++ ) {
				for ( $dx = -2; $dx <= 2; $dx++ ) {
					$this->set( $a + $dx, $a + $dy, 1 !== max( abs( $dx ), abs( $dy ) ) );
				}
			}
		}
		// Platz fürs Format
		for ( $i = 0; $i < 9; $i++ ) {
			$this->fn[8][ $i ] = true;
			$this->fn[ $i ][8] = true;
		}
		for ( $i = 0; $i < 8; $i++ ) {
			$this->fn[ $n - 1 - $i ][8] = true;
			$this->fn[8][ $n - 1 - $i ] = true;
		}
		$this->set( 8, $n - 8, true ); // dunkles Modul
	}

	// Zickzack Daten setzen + maskieren
	private function place( string $bits, int $mask ): void {
		$n = $this->size;
		$i = 0;
		$t = strlen( $bits );
		for ( $right = $n - 1; $right >= 1; $right -= 2 ) {
			if ( 6 === $right ) {
				$right = 5;
			}
			for ( $v = 0; $v < $n; $v++ ) {
				for ( $j = 0; $j < 2; $j++ ) {
					$x  = $right - $j;
					$up = 0 === ( ( $right + 1 ) & 2 );
					$y  = $up ? $n - 1 - $v : $v;
					if ( ! $this->fn[ $y ][ $x ] ) {
						$bit = ( $i < $t ) && '1' === $bits[ $i ];
						++$i;
						$this->m[ $y ][ $x ] = $bit !== self::mask_bit( $mask, $x, $y );
					}
				}
			}
		}
	}

	private static function mask_bit( int $mask, int $x, int $y ): bool {
		switch ( $mask ) {
			case 0:
				return 0 === ( $x + $y ) % 2;
			case 1:
				return 0 === $y % 2;
			case 2:
				return 0 === $x % 3;
			case 3:
				return 0 === ( $x + $y ) % 3;
			case 4:
				return 0 === ( intdiv( $x, 3 ) + intdiv( $y, 2 ) ) % 2;
			case 5:
				return 0 === $x * $y % 2 + $x * $y % 3;
			case 6:
				return 0 === ( $x * $y % 2 + $x * $y % 3 ) % 2;
			default:
				return 0 === ( ( $x + $y ) % 2 + $x * $y % 3 ) % 2;
		}
	}

	// Format-Info (EC M + Maske)
	private function format( int $mask ): void {
		$n    = $this->size;
		$data = $mask; // M = 00
		$rem  = $data;
		for ( $i = 0; $i < 10; $i++ ) {
			$rem = ( $rem << 1 ) ^ ( ( $rem >> 9 ) * 0x537 );
		}
		$bits = ( ( $data << 10 ) | $rem ) ^ 0x5412;
		$b    = static function ( int $i ) use ( $bits ): bool {
			return 1 === ( ( $bits >> $i ) & 1 );
		};
		for ( $i = 0; $i <= 5; $i++ ) {
			$this->set( 8, $i, $b( $i ) );
		}
		$this->set( 8, 7, $b( 6 ) );
		$this->set( 8, 8, $b( 7 ) );
		$this->set( 7, 8, $b( 8 ) );
		for ( $i = 9; $i < 15; $i++ ) {
			$this->set( 14 - $i, 8, $b( $i ) );
		}
		for ( $i = 0; $i < 8; $i++ ) {
			$this->set( $n - 1 - $i, 8, $b( $i ) );
		}
		for ( $i = 8; $i < 15; $i++ ) {
			$this->set( 8, $n - 15 + $i, $b( $i ) );
		}
		$this->set( 8, $n - 8, true );
	}

	// Strafpunkte Maskenwahl (Regel 1, 2, 4)
	private function penalty(): int {
		$n   = $this->size;
		$res = 0;
		for ( $pass = 0; $pass < 2; $pass++ ) {
			for ( $a = 0; $a < $n; $a++ ) {
				$run  = 1;
				for ( $b = 1; $b < $n; $b++ ) {
					$cur  = $pass ? $this->m[ $b ][ $a ] : $this->m[ $a ][ $b ];
					$prev = $pass ? $this->m[ $b - 1 ][ $a ] : $this->m[ $a ][ $b - 1 ];
					if ( $cur === $prev ) {
						++$run;
						if ( 5 === $run ) {
							$res += 3;
						} elseif ( $run > 5 ) {
							++$res;
						}
					} else {
						$run = 1;
					}
				}
			}
		}
		for ( $y = 0; $y < $n - 1; $y++ ) {
			for ( $x = 0; $x < $n - 1; $x++ ) {
				$c = $this->m[ $y ][ $x ];
				if ( $c === $this->m[ $y ][ $x + 1 ] && $c === $this->m[ $y + 1 ][ $x ] && $c === $this->m[ $y + 1 ][ $x + 1 ] ) {
					$res += 3;
				}
			}
		}
		$dark = 0;
		foreach ( $this->m as $row ) {
			$dark += count( array_filter( $row ) );
		}
		$k    = (int) ( abs( $dark * 20 - $n * $n * 10 ) / ( $n * $n ) );
		return $res + $k * 10;
	}

	// Reed-Solomon GF(256), Polynom 0x11D
	private static function mul( int $a, int $b ): int {
		static $exp = null, $log = null;
		if ( null === $exp ) {
			$exp = array();
			$log = array();
			$x   = 1;
			for ( $i = 0; $i < 255; $i++ ) {
				$exp[ $i ] = $x;
				$log[ $x ] = $i;
				$x        <<= 1;
				if ( $x & 0x100 ) {
					$x ^= 0x11D;
				}
			}
		}
		if ( 0 === $a || 0 === $b ) {
			return 0;
		}
		return $exp[ ( $log[ $a ] + $log[ $b ] ) % 255 ];
	}

	private static function rs_generator( int $deg ): array {
		$g = array( 1 );
		$r = 1;
		for ( $i = 0; $i < $deg; $i++ ) {
			$next = array_fill( 0, count( $g ) + 1, 0 );
			foreach ( $g as $j => $c ) {
				$next[ $j ]     ^= self::mul( $c, $r );
				$next[ $j + 1 ] ^= $c;
			}
			$g = $next;
			$r = self::mul( $r, 2 );
		}
		// höchster Koeff. zuerst, ohne führende 1
		return array_slice( array_reverse( $g ), 1 );
	}

	private static function rs_remainder( array $data, array $gen ): array {
		$rem = array_fill( 0, count( $gen ), 0 );
		foreach ( $data as $b ) {
			$f = $b ^ array_shift( $rem );
			$rem[] = 0;
			foreach ( $gen as $i => $c ) {
				$rem[ $i ] ^= self::mul( $c, $f );
			}
		}
		return $rem;
	}
}
