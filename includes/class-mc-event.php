<?php
defined( 'ABSPATH' ) || exit;

// Veranstaltungsdaten zentral > alles aus Einstellungen, Standard aus der Ausgabe (edition.php)
class MC_Event {

	// Standardwert aus der Ausgabe
	private static function d( string $key ): string {
		$d = (array) mc_edition( 'defaults' );
		return (string) ( $d[ $key ] ?? '' );
	}

	private static function s( string $key, string $fallback = '' ): string {
		$v = trim( (string) MC_DB::setting( $key, $fallback ) );
		return '' !== $v ? $v : $fallback;
	}

	public static function name(): string {
		return self::s( 'event_name', self::d( 'event_name' ) );
	}

	// Team Name für Mails und Hinweise: "Name-Team"
	public static function team(): string {
		return self::name() . '-Team';
	}

	// Kurzname / Hashtag-Basis, z. B. EVT27
	public static function short(): string {
		return self::s( 'event_short', self::d( 'event_short' ) );
	}

	public static function hashtags(): string {
		$tags = array( ltrim( self::short(), '#' ), preg_replace( '/\s+/', '', self::name() ) );
		// Bei identischem Kurznamen hat der konfigurierte Hashtag Vorrang.
		if ( '' !== $tags[0] && 0 === strcasecmp( $tags[0], str_replace( '-', '', $tags[1] ) ) ) {
			return '#' . $tags[0];
		}
		return implode( ' ', array_map( static fn( $x ) => '#' . $x, array_filter( $tags, 'strlen' ) ) ); // leere weg
	}

	public static function date_iso(): string {
		$d = self::s( 'event_date', self::d( 'event_date' ) );
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ? $d : gmdate( 'Y' ) . '-12-31'; // ohne Datum: Jahresende
	}

	public static function date_de(): string {
		return wp_date( 'd.m.Y', strtotime( self::date_iso() . ' 12:00:00' ) );
	}

	public static function year(): string {
		return substr( self::date_iso(), 0, 4 );
	}

	// Name + Jahr, z. B. "Messe 2027"
	public static function name_year(): string {
		return trim( self::name() . ' ' . self::title_year() );
	}

	// Die Ausgabe kann die Jahreszahl auf Datumsangaben beschränken.
	public static function title_year(): string {
		return get_option( 'mc_event_year_in_title', '1' ) ? self::year() : '';
	}

	// Ende der Veranstaltung + 1 Tag: danach keine Erinnerungsmails mehr
	public static function over_ts(): int {
		return (int) strtotime( self::date_iso() . ' 00:00:00 +1 day' );
	}

	public static function venue(): string {
		return self::s( 'event_venue', self::d( 'event_venue' ) );
	}

	public static function city(): string {
		return self::s( 'event_city', self::d( 'event_city' ) );
	}

	public static function street(): string {
		return self::s( 'event_street', self::d( 'event_street' ) );
	}

	public static function zip(): string {
		return self::s( 'event_zip', self::d( 'event_zip' ) );
	}

	// "Halle, Stadt"
	public static function location(): string {
		return implode( ', ', array_filter( array( self::venue(), self::city() ), 'strlen' ) ); // leere Teile weg
	}

	// "Datum · Halle · Stadt"
	public static function line(): string {
		return implode( ' · ', array_filter( array( self::date_de(), self::venue(), self::city() ), 'strlen' ) );
	}

	public static function tagline(): string {
		return self::s( 'event_tagline', self::d( 'event_tagline' ) );
	}

	public static function description(): string {
		return self::s( 'event_description', self::d( 'event_description' ) );
	}

	// Platzhalter in Texten ersetzen: {event} {team} {host} {year} {city}
	public static function t( string $text ): string {
		return str_replace( array( '{team}', '{host}', '{event}', '{year}', '{city}' ), array( self::team(), self::host(), self::name(), self::year(), self::city() ), $text );
	}

	// Veranstalter für Ticket-PDF
	public static function organizer(): string {
		return self::s( 'event_organizer', self::d( 'event_organizer' ) );
	}

	// Einlass ab, z. B. 9 (Uhr)
	public static function doors(): string {
		return self::s( 'event_doors', self::d( 'event_doors' ) );
	}

	// Domain der Website ohne https, z. B. messe.de
	public static function host(): string {
		$h = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		return '' !== $h ? preg_replace( '/^www\./', '', $h ) : (string) mc_edition( 'host' );
	}
}
