<?php
defined( 'ABSPATH' ) || exit;

// Sprachen + Textbausteine (wie Shopware Snippets) > Übersetzungen in Tabelle mc_i18n, greift per gettext-Filter
// Original = Deutsch im Code, Deutsch selbst ist auch änderbar (eigene Formulierung)
class MC_I18n {

	const BASE   = 'de_DE';
	const DOMAIN = 'multichannel';

	private static $map = null; // hash => Text für die aktuelle Sprache

	public static function init(): void {
		if ( ! mc_edition( 'i18n' ) ) {
			return; // private Ausgabe: aus, bestehende Seite bleibt 1:1
		}
		add_filter( 'gettext', array( __CLASS__, 'gettext' ), 20, 3 );
		add_filter( 'ngettext', array( __CLASS__, 'ngettext' ), 20, 5 );
	}

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'mc_i18n';
	}

	// Tabelle anlegen (aus MC_Install::create_tables)
	public static function create_table(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( 'CREATE TABLE ' . self::table() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			locale varchar(20) NOT NULL,
			hash char(32) NOT NULL,
			msgid text NOT NULL,
			msgstr text NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY loc_hash (locale,hash)
		) " . $wpdb->get_charset_collate() . ';' );
	}

	// Sprachen: code => [name, active]; Deutsch ist immer da
	public static function languages(): array {
		$l = (array) get_option( 'mc_languages', array() );
		$b = array( self::BASE => array( 'name' => 'Deutsch (Original)', 'active' => 1 ) );
		return array_merge( $b, array_diff_key( $l, $b ) );
	}

	public static function save_languages( array $l ): void {
		unset( $l[ self::BASE ] );
		update_option( 'mc_languages', $l, false );
	}

	public static function valid_code( string $c ): bool {
		return 1 === preg_match( '/^[a-z]{2,3}(_[A-Z]{2})?(_formal)?$/', $c );
	}

	// welche eingetragene Sprache passt zur WordPress-Sprache? (genau, sonst gleiche Sprachfamilie)
	public static function current(): string {
		$loc   = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		$langs = self::languages();
		if ( isset( $langs[ $loc ] ) ) {
			return ! empty( $langs[ $loc ]['active'] ) ? $loc : '';
		}
		foreach ( $langs as $code => $l ) {
			if ( substr( $code, 0, 2 ) === substr( $loc, 0, 2 ) && ! empty( $l['active'] ) ) {
				return $code;
			}
		}
		return '';
	}

	// Übersetzungen einer Sprache (Cache bis zum nächsten Speichern)
	public static function map( string $locale ): array {
		$key = 'mc_i18n_' . $locale;
		$m   = get_transient( $key );
		if ( is_array( $m ) ) {
			return $m;
		}
		global $wpdb;
		$m = array();
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT hash, msgstr FROM ' . self::table() . ' WHERE locale = %s', $locale ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
			$m[ $r['hash'] ] = $r['msgstr'];
		}
		set_transient( $key, $m, DAY_IN_SECONDS );
		return $m;
	}

	public static function flush( string $locale ): void {
		delete_transient( 'mc_i18n_' . $locale );
		self::$map = null;
	}

	private static function lookup( string $text ): ?string {
		if ( null === self::$map ) {
			$c         = self::current();
			self::$map = '' !== $c ? self::map( $c ) : array();
		}
		$h = md5( $text );
		return isset( self::$map[ $h ] ) ? self::$map[ $h ] : null;
	}

	public static function gettext( $tr, $text, $domain ) {
		if ( self::DOMAIN !== $domain ) {
			return $tr;
		}
		$t = self::lookup( (string) $text );
		return null !== $t ? $t : $tr;
	}

	public static function ngettext( $tr, $single, $plural, $n, $domain ) {
		if ( self::DOMAIN !== $domain ) {
			return $tr;
		}
		$t = self::lookup( (string) ( 1 === (int) $n ? $single : $plural ) );
		return null !== $t ? $t : $tr;
	}

	// alle Texte aus dem Plugin-Code einsammeln (Cache je Version)
	public static function catalog(): array {
		$key = 'mc_i18n_catalog_' . MC_VERSION;
		$c   = get_transient( $key );
		if ( is_array( $c ) && $c ) {
			return $c;
		}
		$c  = array();
		$fn = '(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e)';
		$q  = "'((?:[^'\\\\]|\\\\.)*)'";
		$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( MC_DIR, FilesystemIterator::SKIP_DOTS ) );
		foreach ( $it as $f ) {
			$rel = str_replace( MC_DIR, '', (string) $f );
			if ( 'php' !== $f->getExtension() || 0 === strpos( $rel, 'tools/' ) ) {
				continue;
			}
			$src  = (string) file_get_contents( (string) $f ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$area = self::area( $rel );
			preg_match_all( '/(?<![\w>$])' . $fn . '\(\s*' . $q . '\s*,\s*\'' . self::DOMAIN . '\'\s*\)/', $src, $m );
			preg_match_all( '/(?<![\w>$])_n\(\s*' . $q . '\s*,\s*' . $q . '\s*,[^;]*?\'' . self::DOMAIN . '\'/', $src, $n );
			$texts = array_merge( $m[1], $n[1], $n[2] );
			foreach ( $texts as $raw ) {
				$s = stripslashes( $raw ); // \' im Code > '
				$h = md5( $s );
				if ( ! isset( $c[ $h ] ) ) {
					$c[ $h ] = array( 's' => $s, 'a' => $area );
				} elseif ( $c[ $h ]['a'] !== $area && false === strpos( $c[ $h ]['a'], $area ) ) {
					$c[ $h ]['a'] .= ', ' . $area;
				}
			}
		}
		// sortieren ohne Platzhalter/Zeichen am Anfang (sonst stehen %1$d-Texte oben)
		$k = static fn( $s ) => (string) preg_replace( '/^(?:%(?:\d+\$)?[sdf]|\{[a-z_]+\}|[^\p{L}])+/u', '', $s );
		uasort( $c, static fn( $x, $y ) => strcasecmp( $k( $x['s'] ), $k( $y['s'] ) ) );
		set_transient( $key, $c, WEEK_IN_SECONDS );
		return $c;
	}

	// Bereich grob aus dem Dateinamen
	public static function area( string $rel ): string {
		if ( preg_match( '/mail|mailtext/', $rel ) ) {
			return 'Mails';
		}
		if ( 0 === strpos( $rel, 'admin/' ) || preg_match( '/admin|actions|settings|selftest|privacy|roles|stats|charts|export|bulk|help|updater|wizard|install|badge|coupons|caps|vvt|dupes|seed|i18n/', $rel ) ) {
			return 'Backend';
		}
		return 'Webseite';
	}

	// Platzhalter wie %s, %1$s, %d, {event} > sortierte Liste
	public static function placeholders( string $s ): array {
		preg_match_all( '/%(?:\d+\$)?[sdf]|\{[a-z_]+\}/', $s, $m );
		$p = $m[0];
		sort( $p );
		return $p;
	}

	// Übersetzungen einer Sprache aus der Tabelle (hash => Text)
	public static function rows( string $locale ): array {
		global $wpdb;
		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT hash, msgstr FROM ' . self::table() . ' WHERE locale = %s', $locale ), OBJECT_K ); // phpcs:ignore WordPress.DB
	}

	// speichern: leer (oder bei Deutsch = Original) löscht die Übersetzung
	public static function put( string $locale, string $hash, string $msgid, string $msgstr ): string {
		global $wpdb;
		$msgstr = trim( $msgstr );
		if ( '' === $msgstr || ( self::BASE === $locale && $msgstr === $msgid ) ) {
			$wpdb->delete( self::table(), array( 'locale' => $locale, 'hash' => $hash ) ); // phpcs:ignore WordPress.DB
			return 'del';
		}
		if ( self::placeholders( $msgid ) !== self::placeholders( $msgstr ) ) {
			return 'ph'; // Platzhalter passen nicht > nicht speichern
		}
		$wpdb->replace( self::table(), array( 'locale' => $locale, 'hash' => $hash, 'msgid' => $msgid, 'msgstr' => $msgstr, 'updated_at' => current_time( 'mysql' ) ) ); // phpcs:ignore WordPress.DB
		return 'ok';
	}

	public static function count( string $locale ): int {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table() . ' WHERE locale = %s', $locale ) ); // phpcs:ignore WordPress.DB
	}
}
