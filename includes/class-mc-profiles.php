<?php
defined( 'ABSPATH' ) || exit;

// Profile Speaker + Aussteller (Daten, Slug, Abgleich mit Programm + Partnern)
class MC_Profiles {

	const SPEAKER = 'speaker';
	const EXHIBITOR = 'exhibitor';

	public static function init(): void {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'eraser' ) );
		MC_Speaker_Contact::init();
	}

	// Social Media: key => [Name, Domain]
	public static function socials(): array {
		return array(
			'linkedin'  => array( 'LinkedIn', 'linkedin.com' ),
			'xing'      => array( 'Xing', 'xing.com' ),
			'instagram' => array( 'Instagram', 'instagram.com' ),
			'facebook'  => array( 'Facebook', 'facebook.com' ),
			'x'         => array( 'X (Twitter)', 'x.com' ),
			'youtube'   => array( 'YouTube', 'youtube.com' ),
		);
	}

	// Rolle des Kontos. Hat jemand beides (Speaker + Aussteller), gilt die zuletzt gewählte
	public static function role_of( $user ): string {
		$roles = $user ? (array) $user->roles : array();
		$spk   = in_array( 'mc_speaker', $roles, true );
		$exh   = in_array( 'mc_exhibitor', $roles, true );
		if ( $spk && $exh ) {
			$act = (string) get_user_meta( (int) $user->ID, 'mc_active_kind', true );
			return self::EXHIBITOR === $act ? self::EXHIBITOR : self::SPEAKER;
		}
		if ( $spk ) {
			return self::SPEAKER;
		}
		return $exh ? self::EXHIBITOR : '';
	}

	// alle Rollen (Arten) die das Konto hat
	public static function kinds_of( $user ): array {
		$roles = $user ? (array) $user->roles : array();
		$out   = array();
		if ( in_array( 'mc_speaker', $roles, true ) ) {
			$out[] = self::SPEAKER;
		}
		if ( in_array( 'mc_exhibitor', $roles, true ) ) {
			$out[] = self::EXHIBITOR;
		}
		return $out;
	}

	public static function kind_label( string $kind ): string {
		return self::SPEAKER === $kind ? __( 'Speaker', 'multichannel' ) : __( 'Aussteller', 'multichannel' );
	}

	// Lesen
	public static function get( int $id ): ?array {
		global $wpdb;
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . MC_DB::t( 'profiles' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return $r ? $r : null;
	}

	// Profil zum Konto. Ohne Art: das der aktiven Rolle (sonst irgendeins)
	public static function by_user( int $uid, string $kind = '' ): ?array {
		global $wpdb;
		if ( '' === $kind ) {
			$u    = get_userdata( $uid );
			$kind = $u && count( self::kinds_of( $u ) ) > 1 ? self::role_of( $u ) : '';
		}
		$where = $wpdb->prepare( 'user_id = %d', $uid ); // phpcs:ignore WordPress.DB
		if ( '' !== $kind ) {
			$where .= $wpdb->prepare( ' AND kind = %s', $kind ); // phpcs:ignore WordPress.DB
		}
		$r = $wpdb->get_row( 'SELECT * FROM ' . MC_DB::t( 'profiles' ) . ' WHERE ' . $where . ' ORDER BY id ASC LIMIT 1', ARRAY_A ); // phpcs:ignore WordPress.DB
		return $r ? $r : null;
	}

	public static function by_slug( string $slug, string $kind ): ?array {
		global $wpdb;
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . MC_DB::t( 'profiles' ) . ' WHERE slug = %s AND kind = %s', $slug, $kind ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return $r ? $r : null;
	}

	public static function by_partner( int $partner_id ): ?array {
		global $wpdb;
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . MC_DB::t( 'profiles' ) . ' WHERE partner_id = %d AND kind = %s', $partner_id, self::EXHIBITOR ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return $r ? $r : null;
	}

	public static function all( string $kind = '', bool $public = false ): array {
		global $wpdb;
		$w = array( '1=1' );
		if ( '' !== $kind ) {
			$w[] = $wpdb->prepare( 'kind = %s', $kind ); // phpcs:ignore WordPress.DB
		}
		if ( $public ) {
			$w[] = "visible = 1 AND published = 1 AND name <> ''";
		}
		return (array) $wpdb->get_results( 'SELECT * FROM ' . MC_DB::t( 'profiles' ) . ' WHERE ' . implode( ' AND ', $w ) . ' ORDER BY name ASC LIMIT 500', ARRAY_A ); // phpcs:ignore WordPress.DB
	}

	// öffentliche URL, Aussteller nur mit Profilseite
	public static function url( array $p ): string {
		return home_url( '/' . ( self::SPEAKER === $p['kind'] ? 'speaker' : 'aussteller' ) . '/' . rawurlencode( $p['slug'] ) . '/' );
	}

	public static function edit_url(): string {
		return home_url( '/mein-profil/' );
	}

	public static function links( array $p ): array {
		$a = json_decode( (string) $p['socials'], true );
		return is_array( $a ) ? $a : array();
	}

	// Schreiben
	// Slug eindeutig machen
	private static function slug( string $name, string $kind, int $ignore = 0 ): string {
		global $wpdb;
		$base = sanitize_title( $name );
		$base = '' !== $base ? $base : 'profil';
		$slug = $base;
		$i    = 2;
		while ( (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . MC_DB::t( 'profiles' ) . ' WHERE slug = %s AND kind = %s AND id <> %d', $slug, $kind, $ignore ) ) > 0 ) { // phpcs:ignore WordPress.DB
			$slug = $base . '-' . $i++;
		}
		return $slug;
	}

	public static function create( int $uid, string $kind, string $name, int $partner_id = 0, int $speaker_id = 0 ): int {
		global $wpdb;
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			MC_DB::t( 'profiles' ),
			self::from_link( $kind, $partner_id, $speaker_id ) + array(
				'user_id'    => $uid,
				'kind'       => $kind,
				'slug'       => self::slug( $name, $kind ),
				'name'       => $name,
				'mode'       => 'profile',
				'visible'    => 1,
				'published'  => 0, // neu = Entwurf, freigeben nur das Team
				'partner_id' => $partner_id,
				'speaker_id' => $speaker_id,
				'updated_at' => MC_DB::now(),
			)
		);
		$id = (int) $wpdb->insert_id;
		self::sync( (array) self::get( $id ) );
		return $id;
	}

	// vorhandene Daten aus Programm bzw. Partnerliste mitnehmen, sonst überschreibt der Abgleich sie leer
	private static function from_link( string $kind, int $partner_id, int $speaker_id ): array {
		if ( self::SPEAKER === $kind && $speaker_id && ( $s = MC_Program::speaker( $speaker_id ) ) ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition
			return array( 'company' => (string) $s['company'], 'text' => (string) $s['bio'], 'website' => (string) $s['url'], 'photo_id' => (int) $s['photo_id'] );
		}
		if ( self::EXHIBITOR === $kind && $partner_id && ( $p = MC_Partners::get( $partner_id ) ) ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition
			return array( 'company' => (string) $p['name'], 'website' => (string) $p['url'], 'logo_id' => (int) $p['logo_id'], 'mode' => 'link' );
		}
		return array();
	}

	// Felder, die Aussteller/Speaker selbst ändern (bei veröffentlichten Profilen erst nach Freigabe online)
	const PENDING_KEYS = array( 'name', 'company', 'text', 'website', 'mode', 'socials', 'photo_id', 'logo_id', 'talk_title', 'talk_stage', 'talk_time', 'talk_link', 'talk_link_label', 'talk_desc' );

	// Profil mit der wartenden Änderung drüber (so sieht die Person es im Editor)
	public static function effective( array $p ): array {
		$j = json_decode( (string) ( $p['pending'] ?? '' ), true );
		return is_array( $j ) ? array_merge( $p, array_intersect_key( $j, array_flip( self::PENDING_KEYS ) ) ) : $p;
	}

	public static function has_pending( array $p ): bool {
		return is_array( json_decode( (string) ( $p['pending'] ?? '' ), true ) );
	}

	// Zeilen-Daten aus dem Formular bauen
	private static function row_from( array $p, array $d ): array {
		return array(
			'name'       => $d['name'],
			'company'    => $d['company'],
			'text'       => $d['text'],
			'website'    => $d['website'],
			'mode'       => 'link' === $d['mode'] ? 'link' : 'profile',
			'socials'    => wp_json_encode( $d['socials'] ),
			'photo_id'   => $d['photo_id'],
			'logo_id'    => $d['logo_id'],
			'talk_title' => (string) ( $d['talk_title'] ?? $p['talk_title'] ),
			'talk_stage' => (string) ( $d['talk_stage'] ?? $p['talk_stage'] ),
			'talk_time'  => (string) ( $d['talk_time'] ?? $p['talk_time'] ),
			'talk_link'  => (string) ( $d['talk_link'] ?? $p['talk_link'] ),
			'talk_link_label' => (string) ( $d['talk_link_label'] ?? $p['talk_link_label'] ),
			'talk_desc' => (string) ( $d['talk_desc'] ?? ( $p['talk_desc'] ?? '' ) ),
		);
	}

	// $d: name, company, text, website, mode, socials(array), photo_id, logo_id  (Team: gilt sofort, wartende Änderung fällt weg)
	public static function save( int $id, array $d ): void {
		global $wpdb;
		$p = self::get( $id );
		if ( ! $p ) {
			return;
		}
		self::discard_pending( $id );
		$row               = self::row_from( $p, $d );
		$row['updated_at'] = MC_DB::now();
		if ( $row['name'] !== $p['name'] ) {
			$row['slug'] = self::slug( $row['name'], $p['kind'], $id );
		}
		$wpdb->update( MC_DB::t( 'profiles' ), $row, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		self::sync( (array) self::get( $id ) );
	}

	// Speichern durch die Person selbst. Entwurf: gleich in die Zeile, nichts öffentlich. Veröffentlicht: nur als Änderung merken, Team gibt frei
	// Rückgabe true = Änderung wartet auf Freigabe
	public static function save_user( int $id, array $d ): bool {
		global $wpdb;
		$p = self::get( $id );
		if ( ! $p ) {
			return false;
		}
		$base = self::effective( $p );
		$row  = self::row_from( $base, $d );
		if ( ! empty( $p['published'] ) ) {
			$wpdb->update( MC_DB::t( 'profiles' ), array( 'pending' => wp_json_encode( $row ), 'pending_at' => MC_DB::now() ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			MC_Profile_Session::sync( (array) self::get( $id ) ); // Vorschlag im Programm mitziehen
			return true;
		}
		$row['updated_at'] = MC_DB::now();
		$row['pending']    = null;
		$row['pending_at'] = null;
		if ( $row['name'] !== $p['name'] ) {
			$row['slug'] = self::slug( $row['name'], $p['kind'], $id );
		}
		$wpdb->update( MC_DB::t( 'profiles' ), $row, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( class_exists( 'MC_Profile_Public' ) ) {
			MC_Profile_Public::reset();
		}
		MC_Profile_Session::sync( (array) self::get( $id ) ); // Vorschlag im Programm mitziehen
		return false;
	}

	// Team gibt die wartende Änderung frei: jetzt erst in die Zeile und öffentlich
	public static function approve_pending( int $id ): bool {
		global $wpdb;
		$p = self::get( $id );
		$j = $p ? json_decode( (string) $p['pending'], true ) : null;
		if ( ! $p || ! is_array( $j ) ) {
			return false;
		}
		$row               = array_intersect_key( $j, array_flip( self::PENDING_KEYS ) );
		$row['updated_at'] = MC_DB::now();
		$row['pending']    = null;
		$row['pending_at'] = null;
		if ( isset( $row['name'] ) && $row['name'] !== $p['name'] ) {
			$row['slug'] = self::slug( (string) $row['name'], (string) $p['kind'], $id );
		}
		foreach ( array( 'photo_id', 'logo_id' ) as $k ) { // ersetzte alte Dateien erst jetzt löschen
			if ( isset( $row[ $k ] ) && (int) $p[ $k ] && (int) $p[ $k ] !== (int) $row[ $k ] ) {
				MC_Profile_Upload::drop( (int) $p[ $k ], (int) $p['user_id'] );
			}
		}
		$wpdb->update( MC_DB::t( 'profiles' ), $row, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		self::sync( (array) self::get( $id ) );
		return true;
	}

	// wartende Änderung verwerfen (neue, noch nie online gewesene Dateien weg)
	public static function discard_pending( int $id ): void {
		global $wpdb;
		$p = self::get( $id );
		$j = $p ? json_decode( (string) $p['pending'], true ) : null;
		if ( ! $p || ! is_array( $j ) ) {
			return;
		}
		foreach ( array( 'photo_id', 'logo_id' ) as $k ) {
			if ( isset( $j[ $k ] ) && (int) $j[ $k ] && (int) $j[ $k ] !== (int) $p[ $k ] ) {
				MC_Profile_Upload::drop( (int) $j[ $k ], (int) $p['user_id'] );
			}
		}
		$wpdb->update( MC_DB::t( 'profiles' ), array( 'pending' => null, 'pending_at' => null ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	// was ist anders? Liste für die Freigabe im Backend
	public static function pending_changes( array $p ): array {
		$j = json_decode( (string) ( $p['pending'] ?? '' ), true );
		if ( ! is_array( $j ) ) {
			return array();
		}
		$lbl = array( 'name' => 'Name', 'company' => 'Firma', 'text' => 'Text', 'website' => 'Website / Logo-Link', 'mode' => 'Profil oder Nur-Link', 'socials' => 'Social Links', 'photo_id' => 'Foto', 'logo_id' => 'Logo', 'talk_title' => 'Vortrag', 'talk_stage' => 'Stage', 'talk_time' => 'Zeit', 'talk_link' => 'Vortrag-Link', 'talk_link_label' => 'Vortrag-Link-Text', 'talk_desc' => 'Vortragsbeschreibung' );
		$out = array();
		foreach ( $lbl as $k => $l ) {
			if ( isset( $j[ $k ] ) && (string) $j[ $k ] !== (string) $p[ $k ] ) {
				$out[] = $l;
			}
		}
		return $out;
	}

	public static function set_visible( int $id, bool $on ): void {
		global $wpdb;
		$wpdb->update( MC_DB::t( 'profiles' ), array( 'visible' => $on ? 1 : 0 ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$pp = self::get( $id );
		if ( $pp && self::EXHIBITOR === $pp['kind'] && (int) $pp['partner_id'] ) { // Logo-Raster folgt dem Einblenden/Ausblenden
			$wpdb->update( MC_DB::t( 'partners' ), array( 'visible' => $on ? 1 : 0 ), array( 'id' => (int) $pp['partner_id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		self::sync( (array) self::get( $id ) );
	}

	// Entwurf <> veröffentlicht (nur Team)
	public static function set_published( int $id, bool $on ): void {
		global $wpdb;
		$wpdb->update( MC_DB::t( 'profiles' ), array( 'published' => $on ? 1 : 0 ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $on && self::approve_pending( $id ) ) { // wartende Änderung geht mit online (macht den Abgleich selbst)
			return;
		}
		self::sync( (array) self::get( $id ) );
	}

	// Programm-Sprecher / Logo-Raster Aussteller abgleichen
	public static function sync( array $p ): void {
		global $wpdb;
		if ( class_exists( 'MC_Profile_Public' ) ) {
			MC_Profile_Public::reset();
		}
		if ( empty( $p ) ) {
			return;
		}
		$t = MC_DB::t( 'profiles' );
		if ( self::SPEAKER === $p['kind'] ) {
			$sid = MC_Program::save_speaker(
				array( 'name' => $p['name'], 'company' => $p['company'], 'bio' => MC_Profile_Text::plain( (string) $p['text'] ), 'photo_id' => $p['photo_id'], 'url' => $p['website'] ),
				(int) $p['speaker_id']
			);
			if ( ! is_wp_error( $sid ) && (int) $sid !== (int) $p['speaker_id'] ) {
				$wpdb->update( $t, array( 'speaker_id' => (int) $sid ), array( 'id' => (int) $p['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
			MC_Profile_Session::sync( (array) self::get( (int) $p['id'] ), true ); // Vortrag > Programmpunkt (Team-Speichern/Freigabe: gilt auch für sichtbare Punkte)
			return;
		}
		$old  = (int) $p['partner_id'] ? MC_Partners::get( (int) $p['partner_id'] ) : null;
		if ( ! $old && ! (int) $p['user_id'] ) { // nur bei Team-Profilen: schon ein Logo-Eintrag mit gleichem Namen oder gleicher Website? dann den nehmen, nicht doppelt anlegen
			$old = self::find_partner( '' !== $p['company'] ? (string) $p['company'] : (string) $p['name'], (string) $p['website'], (int) $p['id'] );
			if ( $old ) {
				$wpdb->update( $t, array( 'partner_id' => (int) $old['id'] ), array( 'id' => (int) $p['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$p['partner_id'] = (int) $old['id'];
			}
		}
		$pid_old = $old ? (int) $p['partner_id'] : 0; // Partner gelöscht > neu anlegen
		$name = '' !== $p['company'] ? $p['company'] : $p['name'];
		if ( '' === $name ) {
			return;
		}
		$pid = MC_Partners::save(
			array(
				'name'       => $name,
				'kind'       => 'exhibitor',
				'tier'       => $old ? (string) $old['tier'] : 'aussteller',
				'package_id' => $old ? (int) $old['package_id'] : 3,
				'logo_id'    => (int) $p['logo_id'] ? (int) $p['logo_id'] : ( $old ? (int) $old['logo_id'] : 0 ),
				'logo_url'   => $old && ! (int) $p['logo_id'] ? $old['logo_url'] : '',
				'url'        => $p['website'],
				'event_year' => $old && (int) $old['event_year'] ? (int) $old['event_year'] : (int) gmdate( 'Y' ) + ( (int) gmdate( 'n' ) > 6 ? 1 : 0 ),
				'sort_order' => $old ? (int) $old['sort_order'] : 0,
				'visible'    => $old ? (int) $old['visible'] : ( (int) $p['user_id'] ? 0 : (int) $p['visible'] ), // vom Team versteckt bleibt versteckt, neue Einträge von Ausstellern erst nach Freigabe
				'logo_scale' => $old ? (int) $old['logo_scale'] : 100,
			),
			$pid_old
		);
		if ( ! is_wp_error( $pid ) && (int) $pid !== (int) $p['partner_id'] ) {
			$wpdb->update( $t, array( 'partner_id' => (int) $pid ), array( 'id' => (int) $p['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	}

	// vorhandenen Aussteller-Logo-Eintrag finden (Name ohne Groß/Klein, oder gleiche Website-Domain), nicht von anderem Profil belegt
	private static function find_partner( string $name, string $url, int $self_id ): ?array {
		global $wpdb;
		$host = static function ( string $u ): string {
			$h = (string) wp_parse_url( $u, PHP_URL_HOST );
			return strtolower( preg_replace( '/^www\./', '', $h ) );
		};
		$mine = $host( $url );
		foreach ( (array) $wpdb->get_results( 'SELECT * FROM ' . MC_DB::t( 'partners' ) . " WHERE kind = 'exhibitor' ORDER BY id ASC", ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
			$taken = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . MC_DB::t( 'profiles' ) . ' WHERE partner_id = %d AND id <> %d', (int) $r['id'], $self_id ) ); // phpcs:ignore WordPress.DB
			if ( $taken ) {
				continue;
			}
			if ( strtolower( trim( (string) $r['name'] ) ) === strtolower( trim( $name ) ) || ( '' !== $mine && $host( (string) $r['url'] ) === $mine ) ) {
				return $r;
			}
		}
		return null;
	}

	// Profil löschen (optional mit Konto), Sprecher + Partner bleiben
	public static function delete( int $id, bool $with_user ): void {
		global $wpdb;
		$p = self::get( $id );
		if ( ! $p ) {
			return;
		}
		self::discard_pending( $id );
		MC_Profile_Session::remove_for( $id );
		foreach ( array( 'photo_id', 'logo_id' ) as $k ) {
			$att = (int) $p[ $k ];
			// bei Team-Konten Bilder liegen lassen, Mediathek gehört allen
			if ( $att && (int) get_post_field( 'post_author', $att ) === (int) $p['user_id'] && ! user_can( (int) $p['user_id'], 'edit_posts' ) ) {
				wp_delete_attachment( $att, true );
			}
		}
		$deleted = $wpdb->delete( MC_DB::t( 'profiles' ), array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( false !== $deleted ) {
			MC_Speaker_Contact::remove_profile( $id );
		}
		if ( $with_user && (int) $p['user_id'] ) {
			$u = get_userdata( (int) $p['user_id'] );
			if ( $u && self::role_of( $u ) ) {
				// hängt noch ein anderes Profil am Konto, nur die Rolle dieser Art wegnehmen
				if ( self::by_user( (int) $p['user_id'], 'speaker' === $p['kind'] ? 'exhibitor' : 'speaker' ) ) {
					$u->remove_role( 'speaker' === $p['kind'] ? 'mc_speaker' : 'mc_exhibitor' );
					return;
				}
				// nur reine Profil-Konten löschen, sonst nur die Profil-Rolle wegnehmen
				$extra = array_diff( (array) $u->roles, array( 'mc_speaker', 'mc_exhibitor' ) );
				if ( ! $extra && ! user_can( $u, 'edit_posts' ) ) {
					require_once ABSPATH . 'wp-admin/includes/user.php';
					wp_delete_user( (int) $p['user_id'] );
				} else {
					$u->remove_role( 'mc_speaker' );
					$u->remove_role( 'mc_exhibitor' );
				}
			}
		}
	}

	// alle Profile eines Kontos (kann Speaker + Aussteller sein)
	private static function all_of( string $email ): array {
		global $wpdb;
		$u = get_user_by( 'email', $email );
		if ( ! $u ) {
			return array();
		}
		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . MC_DB::t( 'profiles' ) . ' WHERE user_id = %d ORDER BY id', $u->ID ), ARRAY_A ); // phpcs:ignore WordPress.DB
	}

	// Datenschutz Auskunft + Löschung
	public static function exporter( array $list ): array {
		$list['mc-profiles'] = array(
			'exporter_friendly_name' => __( 'Profil (Speaker/Aussteller)', 'multichannel' ),
			'callback'               => static function ( $email ) {
				$groups = array();
				foreach ( self::all_of( (string) $email ) as $p ) {
					$data = array();
					foreach ( array( 'name' => 'Name', 'company' => 'Firma', 'text' => 'Text', 'website' => 'Website' ) as $k => $l ) {
						$data[] = array( 'name' => $l, 'value' => (string) $p[ $k ] );
					}
					foreach ( self::links( $p ) as $k => $v ) {
						$data[] = array( 'name' => $k, 'value' => (string) $v );
					}
					$groups[] = array( 'group_id' => 'mc-profile', 'group_label' => __( 'Profil', 'multichannel' ), 'item_id' => 'mc-profile-' . $p['id'], 'data' => $data );
				}
				return array( 'data' => $groups, 'done' => true );
			},
		);
		return $list;
	}

	public static function eraser( array $list ): array {
		$list['mc-profiles'] = array(
			'eraser_friendly_name' => __( 'Profil (Speaker/Aussteller)', 'multichannel' ),
			'callback'             => static function ( $email ) {
				$n = 0;
				foreach ( self::all_of( (string) $email ) as $p ) {
					self::delete( (int) $p['id'], false );
					++$n;
				}
				return array( 'items_removed' => $n, 'items_retained' => 0, 'messages' => array(), 'done' => true );
			},
		);
		return $list;
	}
}
