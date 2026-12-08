<?php
defined( 'ABSPATH' ) || exit;

// Partner-Export - Liste als CSV, Logos als ZIP (mit Liste)
class MC_Partners_Export {

	public static function init(): void {
		add_action( 'admin_post_mc_pt_csv', array( __CLASS__, 'csv' ) );
		add_action( 'admin_post_mc_pt_zip', array( __CLASS__, 'zip' ) );
	}

	public static function url( string $what, string $kind = '' ): string {
		return wp_nonce_url( add_query_arg( array( 'action' => 'mc_pt_' . $what, 'kind' => $kind ), admin_url( 'admin-post.php' ) ), 'mc_pt_export' );
	}

	private static function guard(): array {
		if ( ! current_user_can( 'mc_manage_partners' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mc_pt_export' );
		$kind = isset( $_GET['kind'] ) ? sanitize_key( wp_unslash( $_GET['kind'] ) ) : '';
		return MC_Partners::all( '' !== $kind ? array( 'kind' => $kind ) : array() );
	}

	// Logo-Datei auf der Platte (Mediathek oder Uploads-Pfad)
	private static function logo_file( array $p ): string {
		if ( (int) $p['logo_id'] ) {
			$f = get_attached_file( (int) $p['logo_id'] );
			if ( $f && is_readable( $f ) ) {
				return $f;
			}
		}
		$l = (string) $p['logo_url'];
		if ( '' !== $l && 0 !== strpos( $l, 'http' ) ) {
			$f = trailingslashit( wp_upload_dir()['basedir'] ) . ltrim( $l, '/' );
			// nur echte Bilder aus dem Uploads Ordner, sonst wandern auch Exporte/Logs ins ZIP
			$real = realpath( $f );
			$base = realpath( wp_upload_dir()['basedir'] );
			$ext  = strtolower( pathinfo( $f, PATHINFO_EXTENSION ) );
			if ( $real && $base && 0 === strpos( $real, $base . DIRECTORY_SEPARATOR ) && in_array( $ext, array( 'svg', 'png', 'jpg', 'jpeg', 'webp', 'gif' ), true ) && is_readable( $real ) ) {
				return $real;
			}
		}
		return '';
	}

	private static function lines( array $rows, array $files = array() ): array {
		$out = array( array( 'Name', 'Art', 'Paket', 'Website', 'Jahr', 'Sichtbar', 'Logo-Datei' ) );
		foreach ( $rows as $p ) {
			$out[] = array(
				$p['name'],
				MC_Partners::kinds()[ $p['kind'] ] ?? $p['kind'],
				(string) $p['package_name'],
				$p['url'],
				(int) $p['event_year'],
				$p['visible'] ? 'ja' : 'nein',
				$files[ (int) $p['id'] ] ?? '',
			);
		}
		return $out;
	}

	private static function csv_text( array $lines ): string {
		$h = fopen( 'php://temp', 'w+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $h, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		foreach ( $lines as $l ) {
			fputcsv( $h, array_map( array( 'MC_Export', 'safe' ), $l ), ';', '"', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		rewind( $h );
		$t = (string) stream_get_contents( $h );
		fclose( $h ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return $t;
	}

	public static function csv(): void {
		$rows = self::guard();
		MC_DB::audit( 'partners_csv', 'partner', count( $rows ) );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="partner-' . wp_date( 'Ymd' ) . '.csv"' );
		echo self::csv_text( self::lines( $rows ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	public static function zip(): void {
		$rows = self::guard();
		if ( ! class_exists( 'ZipArchive' ) ) {
			wp_die( esc_html__( 'Auf diesem Server fehlt die ZIP-Erweiterung (ZipArchive). Bitte beim Hoster aktivieren lassen.', 'multichannel' ), '', array( 'back_link' => true ) );
		}
		$tmp = wp_tempnam( 'mc-logos' );
		$z   = new ZipArchive();
		if ( true !== $z->open( $tmp, ZipArchive::OVERWRITE ) ) {
			wp_die( esc_html__( 'ZIP konnte nicht erstellt werden.', 'multichannel' ) );
		}
		$used  = array();
		$files = array();
		foreach ( $rows as $p ) {
			$src = self::logo_file( $p );
			if ( '' === $src ) {
				continue;
			}
			$ext  = strtolower( pathinfo( $src, PATHINFO_EXTENSION ) );
			$base = sanitize_file_name( $p['name'] ) ?: 'partner-' . (int) $p['id'];
			$name = $base . '.' . $ext;
			for ( $i = 2; isset( $used[ strtolower( $name ) ] ); $i++ ) {
				$name = $base . '-' . $i . '.' . $ext;
			}
			$used[ strtolower( $name ) ] = true;
			$z->addFile( $src, 'logos/' . $name );
			$files[ (int) $p['id'] ] = 'logos/' . $name;
		}
		$z->addFromString( 'partner-liste.csv', self::csv_text( self::lines( $rows, $files ) ) );
		$z->close();
		MC_DB::audit( 'partners_zip', 'partner', count( $files ) );
		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="partner-logos-' . wp_date( 'Ymd' ) . '.zip"' );
		header( 'Content-Length: ' . filesize( $tmp ) );
		readfile( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		wp_delete_file( $tmp );
		exit;
	}
}
