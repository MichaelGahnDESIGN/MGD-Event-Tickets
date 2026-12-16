<?php
defined( 'ABSPATH' ) || exit;

// EPS Wächter: 1x am Tag Ubuntu Meldungen zu Ghostscript holen. Server hinterher > EPS aus + Mail
class MC_EPS_Guard {

	const HOOK   = 'mc_eps_guard';
	const OPTION = 'mc_eps_guard';
	const URL    = 'https://ubuntu.com/security/notices.json?details=ghostscript&limit=20&release=';
	const BAU    = 864000;  // Paket wird meist ein paar Tage VOR der Meldung gebaut (10 Tage)
	const GNADE  = 259200;  // Hoster bekommt 3 Tage Zeit zum Einspielen
	const BLIND  = 1209600; // 14 Tage keine Antwort > sicherheitshalber aus

	public static function init(): void {
		add_action( self::HOOK, array( __CLASS__, 'check' ) );
		add_action( 'init', array( __CLASS__, 'plan' ) );
	}

	public static function plan(): void {
		$an  = MC_EPS::enabled();
		$hat = wp_next_scheduled( self::HOOK );
		if ( $an && ! $hat ) {
			wp_schedule_event( time() + 60, 'daily', self::HOOK );
		} elseif ( ! $an && $hat ) {
			wp_clear_scheduled_hook( self::HOOK );
		}
	}

	public static function check(): void {
		if ( ! MC_EPS::enabled() ) {
			delete_option( self::OPTION ); // beim nächsten Einschalten frisch anfangen
			return;
		}
		$s = self::state();
		if ( empty( $s['since'] ) ) {
			$s['since'] = time();
		}
		$name = self::codename( (string) @file_get_contents( '/etc/os-release' ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
		$s['system'] = $name;
		if ( '' !== $name ) {
			// eigener User-Agent, sonst schickt WordPress die Adresse der Seite mit
			$r = wp_remote_get( self::URL . $name, array( 'timeout' => 15, 'user-agent' => 'MGD-EPS-Check' ) );
			$n = 200 === (int) wp_remote_retrieve_response_code( $r ) ? self::neueste( json_decode( wp_remote_retrieve_body( $r ), true ), $name ) : null;
			if ( $n ) {
				$s['checked'] = time();
				$s['latest']  = $n['date'];
				$s['usn']     = $n['id'];
			}
		}
		$grund = self::grund( $s, self::stand(), time() );
		if ( '' !== $grund && ( $s['mail'] ?? '' ) !== $grund . ( $s['usn'] ?? '' ) ) { // nur einmal je Meldung
			$s['mail'] = $grund . ( $s['usn'] ?? '' );
			wp_mail(
				get_option( 'admin_email' ),
				__( 'EPS-Upload wurde zur Sicherheit abgeschaltet', 'multichannel' ),
				self::erklaerung( $grund, $s ) . "\n\n" . __( 'Bitte beim Hoster nachfragen, ob Ghostscript aktualisiert wird. Sobald das passiert ist, geht EPS von selbst wieder. SVG und PNG gehen weiter.', 'multichannel' )
			);
		}
		update_option( self::OPTION, $s, false );
	}

	private static function state(): array {
		return (array) get_option( self::OPTION, array() );
	}

	// '' = alles gut. Rechnet immer mit dem aktuellen Dateidatum, heilt also von selbst
	public static function sperre(): string {
		return self::grund( self::state(), self::stand(), time() );
	}

	public static function grund( array $s, int $stand, int $jetzt ): string {
		$latest = (int) ( $s['latest'] ?? 0 );
		if ( $latest && $stand && $stand < $latest - self::BAU && $jetzt > $latest + self::GNADE ) {
			return 'alt';
		}
		$zuletzt = max( (int) ( $s['checked'] ?? 0 ), (int) ( $s['since'] ?? 0 ) );
		if ( '' !== (string) ( $s['system'] ?? '' ) && $zuletzt && $jetzt - $zuletzt > self::BLIND ) {
			return 'blind';
		}
		return '';
	}

	// Bau Datum vom installierten Ghostscript (Paketdateien tragen das Datum vom Bau)
	public static function stand(): int {
		$zeit = 0;
		foreach ( array_merge( array( '/usr/bin/gs' ), (array) glob( '/usr/lib/*-linux-gnu/libgs.so*' ) ) as $f ) {
			$zeit = max( $zeit, (int) @filemtime( (string) $f ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		return $zeit;
	}

	// nur Ubuntu hat die Meldungen in dem Format, sonst ''
	public static function codename( string $os ): string {
		if ( ! preg_match( '/^ID="?ubuntu"?\s*$/m', $os ) || ! preg_match( '/^VERSION_CODENAME="?([a-z]+)"?\s*$/m', $os, $m ) ) {
			return '';
		}
		return $m[1];
	}

	// jüngste Meldung die wirklich ein Ghostscript Paket für diese Ubuntu Version hat
	public static function neueste( $json, string $name ): ?array {
		$best = null;
		foreach ( (array) ( $json['notices'] ?? array() ) as $n ) {
			$pakete = array_column( (array) ( $n['release_packages'][ $name ] ?? array() ), 'name' );
			$date   = (int) strtotime( (string) ( $n['published'] ?? '' ) );
			if ( $date && array_intersect( $pakete, array( 'ghostscript', 'libgs10', 'libgs9' ) ) && ( ! $best || $date > $best['date'] ) ) {
				$best = array( 'date' => $date, 'id' => preg_replace( '/[^A-Z0-9-]/', '', (string) ( $n['id'] ?? '' ) ) );
			}
		}
		return $best;
	}

	private static function erklaerung( string $grund, array $s ): string {
		if ( 'alt' === $grund ) {
			return sprintf( /* translators: 1: Meldung, 2: Datum, 3: Datum */ __( 'Zu Ghostscript gibt es die Sicherheitsmeldung %1$s vom %2$s. Die Datei auf dem Server ist vom %3$s, also älter.', 'multichannel' ), $s['usn'] ?? '', wp_date( 'd.m.Y', (int) $s['latest'] ), wp_date( 'd.m.Y', self::stand() ) );
		}
		return __( 'Seit über 14 Tagen ließ sich nicht prüfen, ob es neue Sicherheitsmeldungen zu Ghostscript gibt.', 'multichannel' );
	}

	// Zeile unter dem Schalter in den Einstellungen
	public static function status(): string {
		if ( ! MC_EPS::enabled() ) {
			return __( 'EPS ist aus.', 'multichannel' );
		}
		$s     = self::state();
		$grund = self::sperre();
		if ( '' !== $grund ) {
			return __( 'GESPERRT:', 'multichannel' ) . ' ' . self::erklaerung( $grund, $s );
		}
		if ( ! MC_EPS::available() ) {
			return __( 'Nicht möglich: Auf diesem Server fehlen Ghostscript, pdftocairo oder die nötigen Rechte.', 'multichannel' );
		}
		if ( empty( $s['since'] ) ) {
			return __( 'Aktiv. Der erste Sicherheits-Check läuft in Kürze.', 'multichannel' );
		}
		if ( '' === (string) ( $s['system'] ?? '' ) ) {
			return __( 'Aktiv, aber ohne Wächter: Dieses Betriebssystem kann nicht automatisch geprüft werden.', 'multichannel' );
		}
		return empty( $s['checked'] )
			? __( 'Aktiv. Die Sicherheitsmeldungen waren noch nicht abrufbar.', 'multichannel' )
			: sprintf( /* translators: 1: Datum, 2: Meldung, 3: Datum */ __( 'Aktiv und geprüft am %1$s. Neueste Meldung: %2$s vom %3$s, der Server ist auf Stand.', 'multichannel' ), wp_date( 'd.m.Y', (int) $s['checked'] ), $s['usn'], wp_date( 'd.m.Y', (int) $s['latest'] ) );
	}
}
