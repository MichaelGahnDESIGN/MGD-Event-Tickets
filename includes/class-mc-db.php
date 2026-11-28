<?php
defined( 'ABSPATH' ) || exit;

// Helfer - Tabellen, Geld, Protokoll
class MC_DB {

	// Tabellenname mit Prefix
	public static function t( string $key ): string {
		global $wpdb;
		return $wpdb->prefix . 'mc_' . $key;
	}

	// aktuelle Zeit (WP-Zeitzone)
	public static function now(): string {
		return current_time( 'mysql' );
	}

	// "1.299,50" / "79" / "79.5" > Cent
	public static function cents( string $in ): int {
		$s = trim( str_replace( array( '€', ' ' ), '', $in ) );
		if ( false !== strpos( $s, ',' ) ) {
			$s = str_replace( '.', '', $s );
			$s = str_replace( ',', '.', $s );
		}
		$v = (float) $s;
		return $v > 0 ? (int) round( $v * 100 ) : 0;
	}

	public static function money( int $cents ): string {
		return number_format_i18n( $cents / 100, 2 ) . ' €';
	}

	// ins Protokoll nur Metadaten, nie Inhalte
	public static function audit( string $action, string $type = '', int $id = 0, string $subject = '' ): void {
		global $wpdb;
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::t( 'audit_log' ),
			array(
				'user_id'     => get_current_user_id(),
				'action'      => substr( $action, 0, 60 ),
				'object_type' => substr( $type, 0, 40 ),
				'object_id'   => $id,
				'subject'     => $subject,
				'created_at'  => self::now(),
			),
			array( '%d', '%s', '%s', '%d', '%s', '%s' )
		);
	}

	public static function setting( string $key, $default = '' ) {
		$all = get_option( 'mc_settings', array() );
		if ( is_array( $all ) && array_key_exists( $key, $all ) ) {
			return $all[ $key ];
		}
		// noch nicht gespeichert > Plugin-Standard
		$std = MC_Install::default_settings();
		return array_key_exists( $key, $std ) ? $std[ $key ] : $default;
	}

	// Länder Rechnungsadresse (ISO-Code => Name)
	public static function countries(): array {
		return array(
			'DE' => 'Deutschland', 'AT' => 'Österreich', 'CH' => 'Schweiz', 'NL' => 'Niederlande', 'BE' => 'Belgien',
			'LU' => 'Luxemburg', 'FR' => 'Frankreich', 'IT' => 'Italien', 'ES' => 'Spanien', 'PT' => 'Portugal',
			'PL' => 'Polen', 'CZ' => 'Tschechien', 'DK' => 'Dänemark', 'SE' => 'Schweden', 'FI' => 'Finnland',
			'IE' => 'Irland', 'GB' => 'Vereinigtes Königreich', 'HU' => 'Ungarn', 'RO' => 'Rumänien', 'GR' => 'Griechenland',
			'SK' => 'Slowakei', 'SI' => 'Slowenien', 'HR' => 'Kroatien', 'BG' => 'Bulgarien', 'LT' => 'Litauen',
			'LV' => 'Lettland', 'EE' => 'Estland', 'US' => 'USA',
		);
	}
}
