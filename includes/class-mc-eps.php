<?php
defined( 'ABSPATH' ) || exit;

// EPS Logo > SVG: Ghostscript macht Pfade, pdftocairo macht die SVG. Nur für eingeladene Profile
class MC_EPS {

	const TIMEOUT = '/usr/bin/timeout';
	const GS      = '/usr/bin/gs';
	const CAIRO   = '/usr/bin/pdftocairo';
	const PRLIMIT = '/usr/bin/prlimit';
	const MAX_EPS = 5242880; // 5 MB
	const PRO_STD = 10;      // Umwandlungen je Konto und Stunde

	// Schalter in den Einstellungen, Standard je Ausgabe (includes/edition.php)
	public static function enabled(): bool {
		return (bool) MC_DB::setting( 'eps_upload', (int) mc_edition( 'eps_upload' ) );
	}

	// Schalter an + Wächter zufrieden + Werkzeuge auf dem Server, sonst wird EPS gar nicht angeboten
	public static function available(): bool {
		$ok = self::enabled() && '' === MC_EPS_Guard::sperre() && function_exists( 'proc_open' ) && function_exists( 'proc_close' )
			&& @is_executable( self::TIMEOUT ) && @is_executable( self::PRLIMIT ) && @is_executable( self::GS ) && @is_executable( self::CAIRO ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return (bool) apply_filters( 'mc_eps_enabled', $ok );
	}

	// SVG als Text zurück, sonst WP_Error mit Hinweis für den Nutzer
	public static function to_svg( string $file, int $uid ) {
		if ( ! self::available() ) {
			return self::err( __( 'EPS-Dateien können hier nicht verarbeitet werden. Bitte eine SVG hochladen.', 'multichannel' ) );
		}
		if ( (int) filesize( $file ) > self::MAX_EPS ) {
			return self::err( __( 'Die EPS-Datei ist größer als 5 MB.', 'multichannel' ) );
		}
		$eps = self::ps_teil( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( '' === $eps ) {
			return self::err( __( 'Das ist keine gültige EPS-Datei.', 'multichannel' ) );
		}
		$zahl = (int) get_transient( 'mc_eps_n_' . $uid );
		if ( $zahl >= self::PRO_STD ) { // sonst könnte jemand den Server beschäftigen
			return self::err( __( 'Zu viele EPS-Uploads in kurzer Zeit. Bitte versuche es in einer Stunde nochmal.', 'multichannel' ) );
		}
		set_transient( 'mc_eps_n_' . $uid, $zahl + 1, HOUR_IN_SECONDS );

		$dir = trailingslashit( get_temp_dir() ) . 'mc-eps-' . wp_generate_password( 20, false );
		if ( ! @mkdir( $dir, 0700 ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
			return self::err( __( 'Die EPS-Datei konnte nicht verarbeitet werden.', 'multichannel' ) );
		}
		// immer nur eine Umwandlung gleichzeitig, sonst geht dem Server der Speicher aus
		$sperre = fopen( trailingslashit( get_temp_dir() ) . 'mc-eps.lock', 'c' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		try {
			if ( ! $sperre || ! flock( $sperre, LOCK_EX | LOCK_NB ) ) {
				return self::err( __( 'Gerade wird schon eine EPS-Datei verarbeitet. Bitte gleich nochmal speichern.', 'multichannel' ) );
			}
			return self::convert( $eps, $dir );
		} finally {
			if ( $sperre ) {
				fclose( $sperre ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			}
			self::weg( $dir );
		}
	}

	// Temp-Ordner komplett weg, auch Punkt-Dateien und Unterordner
	private static function weg( string $dir ): void {
		$alles = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
		foreach ( $alles as $f ) {
			$f->isDir() && ! $f->isLink() ? @rmdir( $f->getPathname() ) : wp_delete_file( $f->getPathname() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
		}
		@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
	}

	private static function convert( string $eps, string $dir ) {
		file_put_contents( $dir . '/in.eps', $eps ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		// -dSAFER sperrt Dateizugriff und Befehle, -dNoOutputFonts macht aus Schrift Pfade
		list( $rc, $log ) = self::run( array( self::GS, '-dSAFER', '-dBATCH', '-dNOPAUSE', '-dNOPLATFONTS', '-dEPSCrop', '-dNoOutputFonts', '-sDEVICE=pdfwrite', '-o', $dir . '/out.pdf', $dir . '/in.eps' ), $dir );
		if ( 124 === $rc || 137 === $rc ) {
			return self::err( __( 'Die EPS-Datei ist zu aufwendig. Bitte das Logo als SVG speichern.', 'multichannel' ) );
		}
		$font = self::fehlende_schrift( $log );
		if ( null !== $font ) {
			return self::err(
				__( 'EPS abgelehnt: Eine Schrift ist nicht in der Datei eingebettet, das Logo sähe anders aus.', 'multichannel' ) . ' '
				. ( '' !== $font ? sprintf( /* translators: %s: Name der Schrift */ __( 'Betroffen: %s.', 'multichannel' ), $font ) . ' ' : '' )
				. __( 'Bitte den Text in Pfade umwandeln (Illustrator: „Schrift > In Pfade umwandeln“) und die Datei neu speichern.', 'multichannel' )
			);
		}
		if ( 0 !== $rc || ! is_file( $dir . '/out.pdf' ) ) {
			return self::err( __( 'Die EPS-Datei konnte nicht umgewandelt werden. Bitte das Logo als SVG speichern.', 'multichannel' ) );
		}
		list( $rc ) = self::run( array( self::CAIRO, '-svg', '-f', '1', '-l', '1', $dir . '/out.pdf', $dir . '/out.svg' ), $dir );
		if ( 0 !== $rc || ! is_file( $dir . '/out.svg' ) ) {
			return self::err( __( 'Die EPS-Datei konnte nicht umgewandelt werden. Bitte das Logo als SVG speichern.', 'multichannel' ) );
		}
		if ( (int) filesize( $dir . '/out.svg' ) > MC_Profile_Upload::MAX_SVG ) {
			return self::err( __( 'Das Logo wird als SVG größer als 1 MB. Bitte eine einfachere Logo-Datei verwenden.', 'multichannel' ) );
		}
		return (string) file_get_contents( $dir . '/out.svg' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}

	// ohne Shell, mit leerer Umgebung, Zeit- und Speichergrenze
	private static function run( array $cmd, string $dir ): array {
		$grenze = array( self::TIMEOUT, '-k', '5', '20', self::PRLIMIT, '--as=536870912', '--fsize=52428800' );
		$p = proc_open( // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
			array_merge( $grenze, $cmd ),
			array(
				0 => array( 'file', '/dev/null', 'r' ),
				1 => array( 'pipe', 'w' ),
				2 => array( 'redirect', 1 ),
			),
			$io,
			$dir,
			array( 'PATH' => '/usr/bin:/bin', 'HOME' => $dir, 'TMPDIR' => $dir, 'LC_ALL' => 'C' )
		);
		if ( ! is_resource( $p ) ) {
			return array( -1, '' );
		}
		$log = '';
		while ( ! feof( $io[1] ) ) {
			$teil = (string) fread( $io[1], 8192 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( strlen( $log ) < 65536 ) {
				$log .= $teil;
			}
		}
		fclose( $io[1] ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return array( proc_close( $p ), $log );
	}

	// reiner PostScript-Teil, '' wenn es keine EPS ist
	public static function ps_teil( string $data ): string {
		if ( "\xC5\xD0\xD3\xC6" === substr( $data, 0, 4 ) && strlen( $data ) > 30 ) { // EPS mit Vorschaubild (DOS Kopf)
			$v    = unpack( 'Voff/Vlen', substr( $data, 4, 8 ) );
			$data = (string) substr( $data, $v['off'], $v['len'] );
		}
		// %pipe% Filter ist nur Kosmetik (leicht zu umgehen), geschützt wird durch -dSAFER
		if ( ! preg_match( '/^%!PS-Adobe-[\d.]+\s+EPSF-[\d.]+/', $data ) || false !== stripos( $data, '%pipe%' ) ) {
			return '';
		}
		return $data;
	}

	// null = alle Schriften da, sonst Name (oder '' wenn Ghostscript ihn nicht nennt)
	public static function fehlende_schrift( string $log ): ?string {
		if ( preg_match( '/Substituting (?:CID )?font \S+ for ([\w+.,-]{1,60}?)\.?\s/', $log, $m ) ) {
			return $m[1];
		}
		return preg_match( '/Substituting |Can\'t find |Didn\'t find this font|Loading [\w+.-]+ font from /', $log ) ? '' : null;
	}

	// CMYK oder Sonderfarben in der EPS?
	public static function hat_cmyk( string $eps ): bool {
		return (bool) preg_match( '/^%%(?:CMYKCustomColor|DocumentCustomColors):[ \t]*\S|^%%DocumentProcessColors:.*\b(?:Cyan|Magenta|Yellow)\b|PANTONE[ _]+\d|(?:(?<![\w.])\d*\.?\d+\s+){4}setcmykcolor/m', self::ps_teil( $eps ) );
	}

	private static function err( string $text ): WP_Error {
		return new WP_Error( 'up', $text );
	}
}
