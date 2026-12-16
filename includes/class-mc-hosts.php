<?php
defined( 'ABSPATH' ) || exit;

// erlaubte Hosts (Domains) > Liste aus Einstellungen, Konstante MC_ALLOWED_HOSTS hat Vorrang
class MC_Hosts {

	// Standard aus der Ausgabe (includes/edition.php)
	public static function defaults(): string {
		return (string) mc_edition( 'hosts' );
	}

	// Text (Zeilen oder Komma) > saubere Liste in Kleinbuchstaben
	public static function parse( $text ): array {
		$out = array();
		foreach ( preg_split( '/[\s,;]+/', strtolower( (string) $text ) ) as $h ) {
			$h = preg_replace( '#^https?://#', '', trim( $h ) );
			$h = trim( (string) $h, '/' );
			if ( '' !== $h && 1 === preg_match( '/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/', $h ) ) {
				$out[] = $h;
			}
		}
		return array_values( array_unique( $out ) );
	}

	public static function allowed(): array {
		if ( defined( 'MC_ALLOWED_HOSTS' ) ) {
			$l = self::parse( is_array( MC_ALLOWED_HOSTS ) ? implode( ' ', MC_ALLOWED_HOSTS ) : (string) MC_ALLOWED_HOSTS );
		} else {
			$l = self::parse( MC_DB::setting( 'allowed_hosts', self::defaults() ) );
		}
		return (array) apply_filters( 'mc_allowed_hosts', $l );
	}

	public static function current(): string {
		return strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	}

	public static function ok(): bool {
		return in_array( self::current(), self::allowed(), true );
	}

	// Dev-Seite = Host beginnt mit dev. (oder alte Konstante MC_DEV_HOST)
	public static function is_dev( string $host = '' ): bool {
		$h = '' === $host ? self::current() : strtolower( $host );
		return str_starts_with( $h, 'dev.' ) || ( defined( 'MC_DEV_HOST' ) && '' !== MC_DEV_HOST && MC_DEV_HOST === $h );
	}
}
