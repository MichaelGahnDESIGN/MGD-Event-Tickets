<?php
defined( 'ABSPATH' ) || exit;

// Formulare der Seite "Sprachen": Texte speichern, Sprachen anlegen/ändern/löschen, CSV
class MC_I18n_Actions {

	// Excel: Zelle mit = + - @ würde als Formel laufen > beim Export ein ' davor, beim Import wieder weg
	private static function cell( string $v ): string {
		return '' !== $v && false !== strpos( "=+-@\t\r", $v[0] ) ? "'" . $v : $v;
	}

	private static function uncell( string $v ): string {
		return 1 === preg_match( "/^'[=+\-@\t\r]/", $v ) ? substr( $v, 1 ) : $v;
	}

	public static function init(): void {
		if ( ! mc_edition( 'i18n' ) ) {
			return;
		}
		foreach ( array( 'save', 'add', 'edit', 'del', 'export', 'import' ) as $a ) {
			add_action( 'admin_post_mc_i18n_' . $a, array( __CLASS__, $a ) );
		}
	}

	private static function guard( string $nonce, string $field = '_wpnonce' ): void {
		if ( ! current_user_can( 'mc_settings' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $nonce, $field );
	}

	private static function lang(): string {
		$l = isset( $_REQUEST['lang'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['lang'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return isset( MC_I18n::languages()[ $l ] ) ? $l : MC_I18n::BASE;
	}

	// zurück zur Liste, Filter bleiben
	private static function back( string $lang, array $extra = array() ): void {
		$keep = array();
		foreach ( array( 'q', 'f', 'area', 'p' ) as $k ) {
			if ( isset( $_POST[ $k ] ) && '' !== $_POST[ $k ] ) { // phpcs:ignore WordPress.Security.NonceVerification
				$keep[ $k ] = sanitize_text_field( wp_unslash( $_POST[ $k ] ) ); // phpcs:ignore WordPress.Security.NonceVerification
			}
		}
		wp_safe_redirect( add_query_arg( array_merge( array( 'page' => 'mc-sprachen', 'lang' => $lang ), $keep, $extra ), admin_url( 'admin.php' ) ) );
		exit;
	}

	// Texte einer Seite speichern
	public static function save(): void {
		self::guard( 'mc_i18n_save' );
		$lang = self::lang();
		$cat  = MC_I18n::catalog();
		$in   = isset( $_POST['t'] ) && is_array( $_POST['t'] ) ? wp_unslash( $_POST['t'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$have = MC_I18n::rows( $lang );
		$n    = array( 'ok' => 0, 'del' => 0, 'ph' => 0 );
		$bad  = array();
		foreach ( $in as $hash => $val ) {
			$hash = preg_replace( '/[^a-f0-9]/', '', (string) $hash );
			if ( ! isset( $cat[ $hash ] ) ) {
				continue;
			}
			$val = wp_kses_post( (string) $val ); // HTML wie im Original erlaubt, kein Script
			$old = isset( $have[ $hash ] ) ? (string) $have[ $hash ]->msgstr : '';
			if ( trim( $val ) === $old ) {
				continue; // nix geändert
			}
			$r = MC_I18n::put( $lang, $hash, $cat[ $hash ]['s'], $val );
			++$n[ $r ];
			if ( 'ph' === $r ) {
				$bad[] = $cat[ $hash ]['s'];
			}
		}
		MC_I18n::flush( $lang );
		$msg = sprintf( /* translators: 1: gespeichert, 2: entfernt */ __( 'Gespeichert: %1$d, zurückgesetzt: %2$d.', 'multichannel' ), $n['ok'], $n['del'] );
		if ( $bad ) {
			$msg .= ' ' . sprintf( /* translators: %s: Texte */ __( 'Nicht gespeichert, weil Platzhalter wie %%s oder {event} fehlen oder anders sind: %s', 'multichannel' ), '„' . implode( '", „', array_slice( $bad, 0, 5 ) ) . '"' );
		}
		MC_Actions::flash( $bad ? 'error' : 'ok', $msg );
		self::back( $lang );
	}

	public static function add(): void {
		self::guard( 'mc_i18n_add' );
		$code = isset( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '';
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$all  = MC_I18n::languages();
		if ( ! MC_I18n::valid_code( $code ) ) {
			MC_Actions::flash( 'error', __( 'Der Sprach-Code sieht nicht richtig aus. Beispiele: en_US, fr_FR, nl_NL.', 'multichannel' ) );
			self::back( MC_I18n::BASE );
		}
		if ( isset( $all[ $code ] ) ) {
			MC_Actions::flash( 'error', __( 'Diese Sprache gibt es schon.', 'multichannel' ) );
			self::back( $code );
		}
		$all[ $code ] = array( 'name' => '' !== $name ? $name : $code, 'active' => 1 );
		MC_I18n::save_languages( $all );
		MC_Actions::flash( 'ok', __( 'Sprache angelegt. Jetzt die Texte übersetzen.', 'multichannel' ) );
		self::back( $code );
	}

	public static function edit(): void {
		self::guard( 'mc_i18n_edit' );
		$lang = self::lang();
		$all  = MC_I18n::languages();
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		if ( MC_I18n::BASE !== $lang ) {
			$all[ $lang ] = array( 'name' => '' !== $name ? $name : $lang, 'active' => empty( $_POST['active'] ) ? 0 : 1 );
			MC_I18n::save_languages( $all );
			MC_I18n::flush( $lang );
		}
		MC_Actions::flash( 'ok', __( 'Sprache gespeichert.', 'multichannel' ) );
		self::back( $lang );
	}

	public static function del(): void {
		self::guard( 'mc_i18n_del', '_wpnonce_del' );
		$lang = self::lang();
		if ( MC_I18n::BASE !== $lang ) {
			global $wpdb;
			$wpdb->delete( MC_I18n::table(), array( 'locale' => $lang ) ); // phpcs:ignore WordPress.DB
			$all = MC_I18n::languages();
			unset( $all[ $lang ] );
			MC_I18n::save_languages( $all );
			MC_I18n::flush( $lang );
			MC_Actions::flash( 'ok', __( 'Sprache und ihre Übersetzungen gelöscht.', 'multichannel' ) );
		}
		self::back( MC_I18n::BASE );
	}

	// CSV: schluessel, bereich, original, uebersetzung
	public static function export(): void {
		self::guard( 'mc_i18n_export' );
		$lang = self::lang();
		$rows = MC_I18n::rows( $lang );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="sprache-' . $lang . '.csv"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- BOM für Excel
		fputcsv( $out, array( 'schluessel', 'bereich', 'original', 'uebersetzung' ), ';', '"', '' );
		foreach ( MC_I18n::catalog() as $h => $e ) {
			fputcsv( $out, array( $h, $e['a'], self::cell( $e['s'] ), self::cell( isset( $rows[ $h ] ) ? (string) $rows[ $h ]->msgstr : '' ) ), ';', '"', '' );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	public static function import(): void {
		self::guard( 'mc_i18n_import' );
		$lang = self::lang();
		$file = isset( $_FILES['csv']['tmp_name'] ) ? (string) $_FILES['csv']['tmp_name'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( '' === $file || ! is_uploaded_file( $file ) || (int) ( $_FILES['csv']['size'] ?? 0 ) > 5 * MB_IN_BYTES ) {
			MC_Actions::flash( 'error', __( 'Bitte eine CSV-Datei wählen (höchstens 5 MB).', 'multichannel' ) );
			self::back( $lang );
		}
		$cat = MC_I18n::catalog();
		$by  = array();
		foreach ( $cat as $h => $e ) {
			$by[ $e['s'] ] = $h; // auch über den Originaltext finden
		}
		$n  = array( 'ok' => 0, 'del' => 0, 'ph' => 0, 'skip' => 0 );
		$fh = fopen( $file, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$first = (string) fgets( $fh );
		$sep   = substr_count( $first, ';' ) >= substr_count( $first, ',' ) ? ';' : ',';
		while ( false !== ( $r = fgetcsv( $fh, 0, $sep, '"', '' ) ) ) {
			if ( count( $r ) < 4 ) {
				continue;
			}
			$h = preg_replace( '/[^a-f0-9]/', '', (string) $r[0] );
			if ( ! isset( $cat[ $h ] ) ) {
				$h = $by[ self::uncell( (string) $r[2] ) ] ?? '';
			}
			$r[3] = self::uncell( (string) $r[3] );
			if ( '' === $h || '' === trim( (string) $r[3] ) ) {
				++$n['skip'];
				continue;
			}
			++$n[ MC_I18n::put( $lang, $h, $cat[ $h ]['s'], wp_kses_post( (string) $r[3] ) ) ];
		}
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		MC_I18n::flush( $lang );
		MC_Actions::flash( $n['ph'] ? 'error' : 'ok', sprintf( /* translators: 1-3: Anzahl */ __( 'Import fertig: %1$d übernommen, %2$d übersprungen, %3$d mit falschen Platzhaltern nicht übernommen.', 'multichannel' ), $n['ok'], $n['skip'], $n['ph'] ) );
		self::back( $lang );
	}
}
