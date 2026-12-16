<?php
defined( 'ABSPATH' ) || exit;

// Fehlende Verknüpfungen Programm <> Speaker-Profil: Info-Box im Backend + Liste zum Abarbeiten
// Ohne Verknüpfung kein Speaker-Button und kein Profil-Modal im Programm
class MC_Link_Check {

	public static function init(): void {
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'admin_post_mc_link_apply', array( __CLASS__, 'apply' ) );
		add_action( 'admin_post_mc_link_merge', array( __CLASS__, 'merge_action' ) );
	}

	// "Anna Muster – Firma (DE)" > "anna muster" (für den Namensvergleich)
	private static function norm( string $s ): string {
		$s = preg_replace( '/\s[–—-]\s.*$/u', '', $s ); // Firma hinter dem Strich weg
		$s = preg_replace( '/\(.*?\)/u', '', (string) $s );
		$s = strtolower( remove_accents( (string) $s ) );
		return trim( (string) preg_replace( '/[^a-z0-9]+/', ' ', $s ) );
	}

	// Namen aus dem Freitext der Programmzeile
	private static function names( string $text ): array {
		$out = array();
		foreach ( preg_split( '/\s*[,;]\s*/u', $text ) as $chunk ) {
			$chunk = (string) preg_replace( '/\s[–—-]\s.*$/u', '', (string) $chunk ); // erst Firma weg, sonst wird "SEO & AI Consulting" zum Namen
			foreach ( preg_split( '/\s+(?:&|\/|und)\s+/iu', $chunk ) as $part ) {
				$n = self::norm( (string) $part );
				if ( '' !== $n && ! in_array( $n, array( 'tba', 'tbd', 'tbc' ), true ) ) {
					$out[ $n ] = trim( (string) preg_replace( '/\s*\(.*?\)/u', '', (string) $part ) );
				}
			}
		}
		return $out;
	}

	// offene Fälle: je Person in einer Programmzeile ohne Profil-Verknüpfung
	// Rückgabe: [ [ session, name, profile|null, other (anderer Vorschlag des Profils) ] ]
	public static function open_items(): array {
		global $wpdb;
		$profiles = array();
		$by_sid   = array();
		foreach ( MC_Profiles::all( MC_Profiles::SPEAKER ) as $p ) {
			$profiles[ self::norm( (string) $p['name'] ) ] = $p;
			if ( (int) $p['speaker_id'] ) {
				$by_sid[ (int) $p['speaker_id'] ] = $p;
			}
		}
		$items = array();
		foreach ( MC_Program::sessions() as $s ) {
			if ( 'talk' !== $s['kind'] || self::is_moderation( (string) $s['title'] ) ) {
				continue;
			}
			$seen = array();
			foreach ( MC_Program::session_speakers( (int) $s['id'] ) as $sp ) {
				$n          = self::norm( (string) $sp['name'] );
				$seen[ $n ] = true;
				if ( isset( $by_sid[ (int) $sp['id'] ] ) ) {
					continue; // schon verknüpft
				}
				$items[] = self::item( $s, (string) $sp['name'], $profiles[ $n ] ?? null );
			}
			foreach ( self::names( (string) $s['speakers_text'] ) as $n => $label ) {
				if ( isset( $seen[ $n ] ) ) {
					continue;
				}
				$items[] = self::item( $s, $label, $profiles[ $n ] ?? null );
			}
		}
		return $items;
	}

	// Begrüßung, Verabschiedung usw. macht der Moderator, der braucht kein Speaker-Profil
	private static function is_moderation( string $title ): bool {
		return (bool) preg_match( '/^\s*(begrüßung|verabschiedung|eröffnung|moderation|welcome|closing)\b/iu', $title );
	}

	// Sofort verbindbar: Profil gefunden und der Punkt wartet nicht noch aufs Zusammenführen
	public static function ready( array $items, array $dups ): array {
		$wait = array();
		foreach ( $dups as $d ) {
			$wait[ (int) $d['session']['id'] . ':' . (int) $d['profile']['id'] ] = true;
		}
		return array_values( array_filter( $items, static function ( $it ) use ( $wait ) {
			return $it['profile'] && ! isset( $wait[ (int) $it['session']['id'] . ':' . (int) $it['profile']['id'] ] );
		} ) );
	}

	private static function item( array $s, string $name, ?array $p ): array {
		$other = null;
		if ( $p ) {
			$f = MC_Profile_Session::find( (int) $p['id'] );
			if ( $f && 'draft' === $f['status'] && (int) $f['id'] !== (int) $s['id'] ) {
				$other = $f; // das Profil hat schon einen eigenen Vorschlag (mögliches Doppel)
			}
		}
		return array( 'session' => $s, 'name' => $name, 'profile' => $p, 'other' => $other );
	}

	// Vermutlich doppelt: Speaker hat einen eigenen Vorschlag UND steht schon in einem anderen Vortrag
	// Rückgabe: [ [ profile, draft, session ] ]
	public static function duplicates(): array {
		$sessions = MC_Program::sessions();
		$out      = array();
		foreach ( MC_Profiles::all( MC_Profiles::SPEAKER ) as $p ) {
			$d = MC_Profile_Session::find( (int) $p['id'] );
			if ( ! $d || 'draft' !== $d['status'] ) {
				continue;
			}
			$n = self::norm( (string) $p['name'] );
			foreach ( $sessions as $s ) {
				if ( 'talk' !== $s['kind'] || (int) $s['profile_id'] > 0 || (int) $s['id'] === (int) $d['id'] ) {
					continue;
				}
				$names = self::names( (string) $s['speakers_text'] );
				if ( count( $names ) > 1 || count( MC_Program::session_speakers( (int) $s['id'] ) ) > 1 || preg_match( '/\b(panel|podium)/iu', (string) $s['title'] ) ) {
					continue; // Panels und Runden mit mehreren Leuten sind nie "derselbe Vortrag"
				}
				$hit = isset( $names[ $n ] );
				foreach ( MC_Program::session_speakers( (int) $s['id'] ) as $sp ) {
					$hit = $hit || self::norm( (string) $sp['name'] ) === $n || ( (int) $p['speaker_id'] && (int) $sp['id'] === (int) $p['speaker_id'] );
				}
				if ( $hit ) {
					$out[] = array( 'profile' => $p, 'draft' => $d, 'session' => $s );
				}
			}
		}
		return $out;
	}

	// Zusammenführen: Programmpunkt bleibt und gehört ab jetzt zum Profil, der Vorschlag verschwindet
	public static function merge( int $session_id, int $profile_id ): bool {
		global $wpdb;
		$pair = null;
		foreach ( self::duplicates() as $d ) {
			if ( (int) $d['session']['id'] === $session_id && (int) $d['profile']['id'] === $profile_id ) {
				$pair = $d;
			}
		}
		if ( ! $pair || ! self::link( $session_id, $profile_id ) ) {
			return false;
		}
		// Stand vorher merken (die letzten 20), falls mal der falsche Knopf gedrückt wurde
		$log   = array_slice( (array) get_option( 'mc_merge_log', array() ), -19 );
		$log[] = array( 'at' => time(), 'draft' => $pair['draft'], 'session' => $pair['session'], 'profile' => $pair['profile'] );
		update_option( 'mc_merge_log', $log, false );

		$set = array( 'profile_id' => $profile_id );
		if ( '' === trim( (string) $pair['session']['description'] ) ) { // Text vom Speaker nicht verlieren
			$set['description'] = (string) $pair['draft']['description'];
		}
		if ( preg_match( '/^(tba|tbd|tbc)?$/i', trim( (string) $pair['session']['title'] ) ) ) { // Platzhalter > Titel vom Speaker
			$set['title'] = (string) $pair['draft']['title'];
		}
		if ( false === $wpdb->update( MC_DB::t( 'sessions' ), $set, array( 'id' => $session_id ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return false;
		}
		MC_Program::delete_session( (int) $pair['draft']['id'] );
		MC_Profile_Session::push_to_profile( $session_id ); // macht nur bei sichtbaren Punkten etwas
		return true;
	}

	public static function merge_action(): void {
		if ( ! current_user_can( 'mc_manage_program' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mc_link_merge' );
		$ok = self::merge( absint( $_POST['session_id'] ?? 0 ), absint( $_POST['profile_id'] ?? 0 ) );
		MC_Actions::flash( $ok ? 'ok' : 'error', $ok ? __( 'Erledigt. Der Vortrag steht jetzt nur noch einmal im Programm.', 'multichannel' ) : __( 'Das hat nicht geklappt. Bitte die Seite neu laden und noch mal versuchen.', 'multichannel' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=mc-programm&tab=links' ) );
		exit;
	}

	// gelbe Info-Box auf Programm- und Speaker-Seite
	public static function notice(): void {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! in_array( $page, array( 'mc-programm', 'mc-profile' ), true ) || ! current_user_can( 'mc_manage_program' ) ) {
			return;
		}
		if ( 'mc-programm' === $page && isset( $_GET['tab'] ) && 'links' === $_GET['tab'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		// nur melden, wenn es wirklich was zu klicken gibt. Speaker ohne Profil sind kein Fehler
		$dups  = self::duplicates();
		$ready = count( self::ready( self::open_items(), $dups ) );
		$parts = array();
		if ( $dups ) {
			/* translators: %d: Anzahl */
			$parts[] = sprintf( _n( '%d Vortrag steht doppelt da.', '%d Vorträge stehen doppelt da.', count( $dups ), 'multichannel' ), count( $dups ) );
		}
		if ( $ready ) {
			/* translators: %d: Anzahl */
			$parts[] = sprintf( _n( '%d Speaker muss noch mit dem Programm verbunden werden.', '%d Speaker müssen noch mit dem Programm verbunden werden.', $ready, 'multichannel' ), $ready );
		}
		if ( ! $parts ) {
			return;
		}
		echo '<div class="notice notice-warning"><p><strong>' . esc_html( implode( ' ', $parts ) ) . '</strong> <a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=mc-programm&tab=links' ) ) . '">' . esc_html__( 'Zeig mir wie', 'multichannel' ) . '</a></p></div>';
	}

	// Verknüpfen: eine Zeile (session_id + profile_id) oder alle Vorschläge (all=1)
	public static function apply(): void {
		if ( ! current_user_can( 'mc_manage_program' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mc_link_apply' );
		$n = 0;
		if ( ! empty( $_POST['all'] ) ) {
			foreach ( self::ready( self::open_items(), self::duplicates() ) as $it ) { // Doppelte erst zusammenführen
				if ( self::link( (int) $it['session']['id'], (int) $it['profile']['id'] ) ) {
					++$n;
				}
			}
		} elseif ( self::link( absint( $_POST['session_id'] ?? 0 ), absint( $_POST['profile_id'] ?? 0 ) ) ) {
			$n = 1;
		}
		MC_Actions::flash( $n ? 'ok' : 'error', $n ? sprintf( /* translators: %d: Anzahl */ _n( 'Erledigt: %d Speaker verbunden.', 'Erledigt: %d Speaker verbunden.', $n, 'multichannel' ), $n ) : __( 'Das hat nicht geklappt (Programmpunkt oder Profil nicht gefunden).', 'multichannel' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=mc-programm&tab=links' ) );
		exit;
	}

	// Profil als Sprecher des Programmpunkts eintragen (nur Verknüpfung, Texte bleiben wie sie sind)
	public static function link( int $session_id, int $profile_id ): bool {
		global $wpdb;
		$s = MC_Program::session( $session_id );
		$p = MC_Profiles::get( $profile_id );
		if ( ! $s || ! $p || MC_Profiles::SPEAKER !== $p['kind'] ) {
			return false;
		}
		$sid = (int) $p['speaker_id'];
		if ( ! $sid || ! MC_Program::speaker( $sid ) ) {
			$sid = MC_Program::save_speaker( array( 'name' => $p['name'], 'company' => $p['company'], 'bio' => MC_Profile_Text::plain( (string) $p['text'] ), 'photo_id' => $p['photo_id'], 'url' => $p['website'] ) );
			if ( is_wp_error( $sid ) || ! $sid ) {
				return false;
			}
			$wpdb->update( MC_DB::t( 'profiles' ), array( 'speaker_id' => (int) $sid ), array( 'id' => $profile_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		$order = 0;
		$pn    = self::norm( (string) $p['name'] );
		foreach ( MC_Program::session_speakers( $session_id ) as $sp ) { // gleicher Name ohne Profil (alter Eintrag) ersetzen, nicht doppelt zeigen
			if ( (int) $sp['id'] !== $sid && self::norm( (string) $sp['name'] ) === $pn ) {
				$wpdb->delete( MC_DB::t( 'session_speaker' ), array( 'session_id' => $session_id, 'speaker_id' => (int) $sp['id'] ), array( '%d', '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		}
		$cnt = count( MC_Program::session_speakers( $session_id ) );
		$wpdb->replace( MC_DB::t( 'session_speaker' ), array( 'session_id' => $session_id, 'speaker_id' => $sid, 'role' => '', 'sort_order' => $order + $cnt ), array( '%d', '%d', '%s', '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( class_exists( 'MC_Profile_Public' ) ) {
			MC_Profile_Public::reset();
		}
		return true;
	}
}
