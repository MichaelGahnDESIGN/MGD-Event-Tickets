<?php
defined( 'ABSPATH' ) || exit;

// Custom Code: eigenes CSS / JS / HTML pro Website > nur Admins, mit Bestätigung, Revisionen, Export/Import
// kein PHP! Notschalter: ?mc_codes=aus (nur für Admins) lädt die Seite ohne eigenen Code
class MC_Custom_Code {

	const OPT  = 'mc_custom_code';
	const REV  = 'mc_custom_code_rev';
	const KEEP = 10; // so viele Revisionen

	public static function parts(): array {
		return array(
			'css'       => array( __( 'CSS (Webseite)', 'multichannel' ), __( 'Aussehen der Webseite. Wird im Kopf jeder Seite geladen.', 'multichannel' ) ),
			'js'        => array( __( 'JavaScript (Webseite)', 'multichannel' ), __( 'Läuft am Ende jeder Seite. Ohne <script>-Klammern eintragen.', 'multichannel' ) ),
			'head'      => array( __( 'Kopfbereich (HTML)', 'multichannel' ), __( 'HTML im <head>, z. B. Meta-Angaben oder Schrift-Links.', 'multichannel' ) ),
			'footer'    => array( __( 'Fußbereich (HTML)', 'multichannel' ), __( 'HTML vor </body>.', 'multichannel' ) ),
			'admin_css' => array( __( 'Backend-CSS', 'multichannel' ), __( 'Aussehen im Admin-Bereich.', 'multichannel' ) ),
		);
	}

	public static function init(): void {
		add_action( 'wp_head', array( __CLASS__, 'out_head' ), 99 );
		add_action( 'wp_footer', array( __CLASS__, 'out_footer' ), 99 );
		add_action( 'admin_head', array( __CLASS__, 'out_admin' ), 99 );
		foreach ( array( 'save', 'restore', 'export', 'import', 'fx' ) as $a ) {
			add_action( 'admin_post_mc_code_' . $a, array( __CLASS__, $a ) );
		}
	}

	// darf bearbeiten: Admin mit Recht auf ungefiltertes HTML
	public static function can(): bool {
		return current_user_can( 'manage_options' ) && current_user_can( 'unfiltered_html' );
	}

	public static function get(): array {
		$c = (array) get_option( self::OPT, array() );
		$o = array();
		foreach ( array_keys( self::parts() ) as $k ) {
			$o[ $k ] = (string) ( $c[ $k ] ?? '' );
		}
		return $o;
	}

	// Notschalter für Admins
	private static function off(): bool {
		return isset( $_GET['mc_codes'] ) && 'aus' === $_GET['mc_codes'] && current_user_can( 'manage_options' ); // phpcs:ignore WordPress.Security.NonceVerification
	}

	private static function builder(): bool {
		return isset( $_GET['et_fb'] ); // phpcs:ignore WordPress.Security.NonceVerification -- im Visual Builder nix eigenes laden
	}

	public static function out_head(): void {
		if ( self::off() || self::builder() ) {
			return;
		}
		$c = self::get();
		if ( '' !== trim( $c['css'] ) ) {
			echo "\n<style id=\"mc-custom-css\">\n" . str_ireplace( '</style', '<\/style', $c['css'] ) . "\n</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- Admin-Code (unfiltered_html)
		}
		if ( '' !== trim( $c['head'] ) ) {
			echo "\n" . $c['head'] . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- Admin-Code (unfiltered_html)
		}
	}

	public static function out_footer(): void {
		if ( self::off() || self::builder() ) {
			return;
		}
		$c = self::get();
		if ( '' !== trim( $c['footer'] ) ) {
			echo "\n" . $c['footer'] . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- Admin-Code (unfiltered_html)
		}
		if ( '' !== trim( $c['js'] ) ) {
			echo "\n<script id=\"mc-custom-js\">\n" . str_ireplace( '</script', '<\/script', $c['js'] ) . "\n</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- Admin-Code (unfiltered_html)
		}
	}

	public static function out_admin(): void {
		$c = self::get();
		if ( ! self::off() && '' !== trim( $c['admin_css'] ) ) {
			echo "\n<style id=\"mc-custom-admin-css\">\n" . str_ireplace( '</style', '<\/style', $c['admin_css'] ) . "\n</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- Admin-Code (unfiltered_html)
		}
	}

	private static function guard( string $nonce ): void {
		if ( ! self::can() ) {
			wp_die( esc_html__( 'Nur Admins dürfen eigenen Code bearbeiten.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $nonce );
	}

	private static function back( string $tab = 'css' ): void {
		wp_safe_redirect( admin_url( 'admin.php?page=mc-code&tab=' . rawurlencode( $tab ) ) );
		exit;
	}

	// neuen Stand speichern, alten als Revision merken
	private static function store( array $new, string $why ): void {
		$old  = self::get();
		$revs = (array) get_option( self::REV, array() );
		array_unshift( $revs, array( 't' => time(), 'u' => wp_get_current_user()->display_name, 'why' => $why, 'c' => $old ) );
		update_option( self::REV, array_slice( $revs, 0, self::KEEP ), false );
		update_option( self::OPT, $new, false );
		MC_DB::audit( 'custom_code_' . $why, 'settings', 0 );
	}

	private static function confirmed(): bool {
		return ! empty( $_POST['confirm'] ); // phpcs:ignore WordPress.Security.NonceVerification -- guard() prüft vorher
	}

	public static function save(): void {
		self::guard( 'mc_code_save' );
		$tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : 'css';
		if ( ! isset( self::parts()[ $tab ] ) ) {
			self::back();
		}
		if ( ! self::confirmed() ) {
			MC_Actions::flash( 'error', __( 'Nicht gespeichert: Bitte bestätige, dass du weißt, was du tust.', 'multichannel' ) );
			self::back( $tab );
		}
		$new         = self::get();
		$new[ $tab ] = isset( $_POST['code'] ) ? str_replace( "\r\n", "\n", (string) wp_unslash( $_POST['code'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- roher Code für Admins mit unfiltered_html
		self::store( $new, 'save' );
		MC_Actions::flash( 'ok', __( 'Code gespeichert. Der vorige Stand liegt unter „Revisionen“. Prüfe die Webseite. Geht etwas kaputt: Adresse mit ?mc_codes=aus öffnen.', 'multichannel' ) );
		self::back( $tab );
	}

	public static function restore(): void {
		self::guard( 'mc_code_restore' );
		$i    = isset( $_POST['rev'] ) ? absint( $_POST['rev'] ) : -1;
		$revs = (array) get_option( self::REV, array() );
		if ( ! isset( $revs[ $i ]['c'] ) || ! self::confirmed() ) {
			MC_Actions::flash( 'error', __( 'Nicht wiederhergestellt (Bestätigung fehlt oder Revision gibt es nicht).', 'multichannel' ) );
			self::back( 'rev' );
		}
		self::store( (array) $revs[ $i ]['c'], 'restore' );
		MC_Actions::flash( 'ok', __( 'Revision wiederhergestellt. Der Stand davor ist jetzt selbst eine Revision.', 'multichannel' ) );
		self::back( 'rev' );
	}

	// Reiter "Eingebaute Effekte": nur diese zwei Werte
	public static function fx(): void {
		self::guard( 'mc_code_fx' );
		$s   = (array) get_option( 'mc_settings', array() );
		$a   = isset( $_POST['hero_anim'] ) ? sanitize_key( wp_unslash( $_POST['hero_anim'] ) ) : 'netz';
		$s['hero_anim']   = isset( MC_Motion::anims()[ $a ] ) ? $a : 'netz';
		$s['site_tweaks'] = empty( $_POST['site_tweaks'] ) ? 0 : 1;
		update_option( 'mc_settings', $s, false );
		MC_DB::audit( 'custom_code_fx', 'settings', 0 );
		MC_Actions::flash( 'ok', __( 'Effekte gespeichert.', 'multichannel' ) );
		self::back( 'fx' );
	}

	public static function export(): void {
		self::guard( 'mc_code_export' );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="custom-code-' . sanitize_title( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) . '-' . gmdate( 'Y-m-d-His' ) . '.json"' );
		echo wp_json_encode( array( 'mgd_custom_code' => 1, 'site' => home_url(), 'time' => gmdate( 'c' ), 'code' => self::get() ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		exit;
	}

	public static function import(): void {
		self::guard( 'mc_code_import' );
		$f = isset( $_FILES['file']['tmp_name'] ) ? (string) $_FILES['file']['tmp_name'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$j = ( '' !== $f && is_uploaded_file( $f ) && (int) ( $_FILES['file']['size'] ?? 0 ) < MB_IN_BYTES ) ? json_decode( (string) file_get_contents( $f ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! self::confirmed() || ! is_array( $j ) || empty( $j['mgd_custom_code'] ) || ! is_array( $j['code'] ?? null ) ) {
			MC_Actions::flash( 'error', __( 'Nicht eingespielt: Bestätigung fehlt oder die Datei ist kein Custom-Code-Export.', 'multichannel' ) );
			self::back( 'io' );
		}
		$new = self::get();
		foreach ( array_keys( self::parts() ) as $k ) {
			if ( isset( $j['code'][ $k ] ) && is_string( $j['code'][ $k ] ) ) {
				$new[ $k ] = str_replace( "\r\n", "\n", $j['code'][ $k ] );
			}
		}
		self::store( $new, 'import' );
		MC_Actions::flash( 'ok', __( 'Export eingespielt. Der vorige Stand liegt unter „Revisionen“.', 'multichannel' ) );
		self::back( 'io' );
	}
}
