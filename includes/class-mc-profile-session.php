<?php
defined( 'ABSPATH' ) || exit;

/* Vortrag im Speaker-Profil <> Programmpunkt (eine Quelle: das Programm)
   Speaker trägt Thema, Beschreibung und Wunsch-Stage ein > daraus wird ein Programmpunkt als ENTWURF (Vorschlag).
   Das Team legt Zeit + Stage fest und macht ihn sichtbar. Ab dann gilt das Programm, Profil zeigt dieselben Werte. */
class MC_Profile_Session {

	// Programmpunkt zu einem Profil (nur die, die aus einem Profil kommen)
	public static function find( int $profile_id ): ?array {
		if ( $profile_id <= 0 ) {
			return null;
		}
		global $wpdb;
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . MC_DB::t( 'sessions' ) . ' WHERE profile_id = %d ORDER BY id ASC LIMIT 1', $profile_id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return $r ? $r : null;
	}

	// Alle bestätigten Auftritte eines Profils: eigener Programmpunkt + alles, wo die Person als Sprecher verknüpft ist
	// Entwürfe und Pausen nie, die Liste geht so auf die öffentliche Profilseite
	public static function appearances( array $p ): array {
		$pid = (int) ( $p['id'] ?? 0 );
		$sid = (int) ( $p['speaker_id'] ?? 0 );
		if ( $pid <= 0 ) {
			return array();
		}
		global $wpdb;
		$link = $sid > 0 ? $wpdb->prepare( ' OR se.id IN ( SELECT session_id FROM ' . MC_DB::t( 'session_speaker' ) . ' WHERE speaker_id = %d )', $sid ) : ''; // phpcs:ignore WordPress.DB
		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT se.* FROM ' . MC_DB::t( 'sessions' ) . " se WHERE se.status = 'live' AND se.kind <> 'break' AND ( se.profile_id = %d", $pid ) . $link . ' ) ORDER BY ( se.starts_at IS NULL ) ASC, TIME(se.starts_at) ASC, se.id ASC', ARRAY_A ); // phpcs:ignore WordPress.DB
	}

	// Vorschläge von Speakern, die auf Bestätigung warten
	public static function proposals_count(): int {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . MC_DB::t( 'sessions' ) . " WHERE profile_id > 0 AND status = 'draft'" ); // phpcs:ignore WordPress.DB
	}

	// "11:30 – 12:00 Uhr" > array( '11:30', '12:00' ), sonst leer
	private static function parse_time( string $t ): array {
		if ( preg_match( '/(\d{1,2})[:.](\d{2})\s*(?:-|–|—|bis)\s*(\d{1,2})[:.](\d{2})/u', $t, $m ) ) {
			$a = sprintf( '%02d:%s', (int) $m[1], $m[2] );
			$b = sprintf( '%02d:%s', (int) $m[3], $m[4] );
			if ( (int) $m[1] < 24 && (int) $m[3] < 24 && (int) $m[2] < 60 && (int) $m[4] < 60 ) {
				return array( $a, $b );
			}
		}
		return array();
	}

	private static function stage_id( string $name ): int {
		foreach ( MC_Program::stages() as $st ) {
			if ( '' !== $name && $st['name'] === $name ) {
				return (int) $st['id'];
			}
		}
		return 0;
	}

	// Profil (Speaker) > Programmpunkt anlegen oder aktualisieren. Sichtbare Programmpunkte fasst das Profil nicht an (Programm gilt)
	public static function sync( array $p, bool $apply_live = false ): void {
		if ( empty( $p ) || MC_Profiles::SPEAKER !== $p['kind'] ) {
			return;
		}
		global $wpdb;
		$e     = MC_Profiles::effective( $p ); // auch die wartende Änderung zählt als Vorschlag
		$title = trim( (string) $e['talk_title'] );
		$s     = self::find( (int) $p['id'] );
		$sid   = (int) $p['speaker_id'];
		if ( $s && $sid ) { // Sprecher verknüpfen (falls das Profil erst später in die Sprecher-Liste kam)
			$wpdb->replace( MC_DB::t( 'session_speaker' ), array( 'session_id' => (int) $s['id'], 'speaker_id' => $sid, 'role' => '', 'sort_order' => 0 ), array( '%d', '%d', '%s', '%d' ) ); // phpcs:ignore WordPress.DB
		}
		if ( $s && 'live' === $s['status'] ) { // sichtbar: nur Team-Speichern bzw. Freigabe ($apply_live) zieht Titel + Beschreibung aus dem Profil nach, Stage/Zeit gehören dem Programm
			$live_t = trim( (string) $p['talk_title'] );
			if ( $apply_live && '' !== $live_t ) {
				$wpdb->update( MC_DB::t( 'sessions' ), array( 'title' => $live_t, 'description' => MC_Profile_Text::plain( (string) ( $p['talk_desc'] ?? '' ) ) ), array( 'id' => (int) $s['id'] ) ); // phpcs:ignore WordPress.DB
			}
			return;
		}
		if ( '' === $title ) {
			if ( $s ) { // Titel wieder leer: Vorschlag zurückziehen
				MC_Program::delete_session( (int) $s['id'] );
			}
			return;
		}
		$stage = self::stage_id( (string) $e['talk_stage'] );
		$desc  = MC_Profile_Text::plain( (string) ( $e['talk_desc'] ?? '' ) );
		$who   = (string) $p['name'] . ( '' !== (string) $p['company'] ? ' – ' . $p['company'] : '' );
		if ( $s ) {
			$data = array( 'title' => $title, 'description' => $desc, 'speakers_text' => mb_substr( $who, 0, 490 ) );
			if ( ! (int) $s['stage_id'] && $stage ) {
				$data['stage_id'] = $stage;
			}
			$wpdb->update( MC_DB::t( 'sessions' ), $data, array( 'id' => (int) $s['id'] ) ); // phpcs:ignore WordPress.DB
			return;
		}
		$day  = (string) MC_DB::setting( 'event_date', gmdate( 'Y-m-d' ) );
		$time = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $day ) ? self::parse_time( (string) $e['talk_time'] ) : array(); // ohne Veranstaltungsdatum keine Uhrzeit raten
		$wpdb->insert( // phpcs:ignore WordPress.DB
			MC_DB::t( 'sessions' ),
			array(
				'stage_id'      => $stage,
				'starts_at'     => $time ? $day . ' ' . $time[0] . ':00' : null,
				'ends_at'       => $time ? $day . ' ' . $time[1] . ':00' : null,
				'title'         => $title,
				'description'   => $desc,
				'kind'          => 'talk',
				'speakers_text' => mb_substr( $who, 0, 490 ),
				'status'        => 'draft',
				'profile_id'    => (int) $p['id'],
			)
		);
		$new = (int) $wpdb->insert_id;
		if ( $new && $sid ) {
			$wpdb->replace( MC_DB::t( 'session_speaker' ), array( 'session_id' => $new, 'speaker_id' => $sid, 'role' => '', 'sort_order' => 0 ), array( '%d', '%d', '%s', '%d' ) ); // phpcs:ignore WordPress.DB
		}
	}

	// Programmpunkt geändert (Titel, Beschreibung, Stage, Zeit) > Profil des Speakers zieht nach, damit überall dasselbe steht
	public static function push_to_profile( int $session_id ): void {
		global $wpdb;
		$s = MC_Program::session( $session_id );
		if ( ! $s || (int) $s['profile_id'] <= 0 || 'live' !== $s['status'] ) {
			return;
		}
		$p = MC_Profiles::get( (int) $s['profile_id'] );
		if ( ! $p ) {
			return;
		}
		$st   = MC_Program::stage( (int) $s['stage_id'] );
		$desc = (string) $s['description'];
		$vals = array(
			'talk_title' => (string) $s['title'],
			'talk_stage' => $st ? (string) $st['name'] : '',
			'talk_time'  => MC_Program::time_text( $s ),
		);
		if ( MC_Profile_Text::plain( (string) ( $p['talk_desc'] ?? '' ) ) !== $desc ) { // Text nur anfassen wenn er wirklich anders ist (Formatierung im Profil bleibt sonst)
			$vals['talk_desc'] = wp_kses_post( wpautop( esc_html( $desc ) ) );
		}
		$wpdb->update( MC_DB::t( 'profiles' ), $vals, array( 'id' => (int) $p['id'] ) ); // phpcs:ignore WordPress.DB
		$pend = json_decode( (string) $p['pending'], true ); // wartende Änderung nicht mit altem Stand überrollen lassen
		if ( is_array( $pend ) ) {
			$wpdb->update( MC_DB::t( 'profiles' ), array( 'pending' => wp_json_encode( array_merge( $pend, $vals ) ) ), array( 'id' => (int) $p['id'] ) ); // phpcs:ignore WordPress.DB
		}
		if ( class_exists( 'MC_Profile_Public' ) ) {
			MC_Profile_Public::reset();
		}
	}

	// Profil gelöscht: unbestätigten Vorschlag mitnehmen, sichtbare Programmpunkte bleiben (nur Verknüpfung lösen)
	public static function remove_for( int $profile_id ): void {
		global $wpdb;
		$s = self::find( $profile_id );
		if ( ! $s ) {
			return;
		}
		if ( 'live' === $s['status'] ) {
			$wpdb->update( MC_DB::t( 'sessions' ), array( 'profile_id' => 0 ), array( 'id' => (int) $s['id'] ) ); // phpcs:ignore WordPress.DB
			return;
		}
		MC_Program::delete_session( (int) $s['id'] );
	}

	// einmal beim Update: vorhandene Profile mit Vortrag werden zu Vorschlägen (Entwurf, nichts wird öffentlich)
	public static function backfill(): int {
		$n = 0;
		foreach ( MC_Profiles::all( MC_Profiles::SPEAKER ) as $p ) {
			$e = MC_Profiles::effective( $p );
			if ( '' === trim( (string) $e['talk_title'] ) || self::find( (int) $p['id'] ) ) {
				continue;
			}
			self::sync( $p );
			++$n;
		}
		return $n;
	}

	// einmal beim Update: Programm gilt, vorhandene sichtbare Punkte zuerst ins Profil übernehmen (sonst überschreibt ein altes Profil später das Programm)
	public static function pull_all(): void {
		global $wpdb;
		$ids = (array) $wpdb->get_col( 'SELECT id FROM ' . MC_DB::t( 'sessions' ) . " WHERE profile_id > 0 AND status = 'live'" ); // phpcs:ignore WordPress.DB
		foreach ( $ids as $id ) {
			self::push_to_profile( (int) $id );
		}
	}

	// Speaker-Profil im Modal: Skript + Profil-Stil laden
	public static function enqueue_modal(): void {
		wp_enqueue_style( 'mc-profile', MC_URL . 'assets/profile.css', array(), MC_VERSION );
		wp_enqueue_script( 'mc-speaker-modal', MC_URL . 'assets/speaker-modal.js', array(), MC_VERSION, true );
		wp_localize_script( 'mc-speaker-modal', 'mcSpeakerModal', array( 'close' => __( 'Schließen', 'multichannel' ), 'open' => __( 'Profil als eigene Seite öffnen', 'multichannel' ) ) );
	}

	// Profil-URLen der Sprecher (Speaker-ID > Profilseite), nur veröffentlichte Profile
	private static function profile_urls(): array {
		static $urls = null;
		if ( null === $urls ) {
			$urls = array();
			foreach ( MC_Profiles::all( MC_Profiles::SPEAKER, true ) as $p ) {
				if ( (int) $p['speaker_id'] ) {
					$urls[ (int) $p['speaker_id'] ] = MC_Profiles::url( $p );
				}
			}
		}
		return $urls;
	}

	// Sprecher eines Programmpunkts > [ [ 'Name – Firma', 'Profil-URL oder leer' ], ... ] (für Agenda-Liste per JS)
	public static function who_links( array $session ): array {
		$urls = self::profile_urls();
		$out  = array();
		foreach ( MC_Program::session_speakers( (int) $session['id'] ) as $sp ) {
			$out[] = array( $sp['name'] . ( '' !== $sp['company'] ? ' – ' . $sp['company'] : '' ), isset( $urls[ (int) $sp['id'] ] ) ? (string) $urls[ (int) $sp['id'] ] : '' );
		}
		return $out;
	}

	// Sprecher eines Programmpunkts als HTML, mit Link zur Profilseite wenn es eine gibt (Klasse mc-who-link: geht per JS im Modal auf)
	public static function who_html( array $session ): string {
		$out = array();
		foreach ( self::who_links( $session ) as $l ) {
			$t     = esc_html( $l[0] );
			$out[] = '' !== $l[1] ? '<a class="mc-who-link" href="' . esc_url( $l[1] ) . '">' . $t . '</a>' : $t;
		}
		return $out ? implode( ', ', $out ) : esc_html( (string) $session['speakers_text'] );
	}
}
