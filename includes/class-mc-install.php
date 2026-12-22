<?php
defined( 'ABSPATH' ) || exit;

// Install: Aktivierung, Tabellen, Updates
class MC_Install {

	// erlaubte Hosts: Dev + Livegang (mit und ohne www)
	public static function host_ok(): bool {
		// frische Installation (noch keine Einstellungen) > jeder Host ok, wird unten eingetragen
		if ( false === get_option( 'mc_settings', false ) ) {
			return true;
		}
		return MC_Hosts::ok();
	}

	// Aktivierung, nur auf Dev- oder Live-Host erlaubt
	public static function activate(): void {
		if ( ! defined( 'MC_ALLOW_ANY_HOST' ) ) {
			if ( ! self::host_ok() ) {
				wp_die(
					esc_html( 'Das Plugin ' . mc_brand() . ' ist für diese Adresse (' . MC_Hosts::current() . ') nicht freigegeben und wurde nicht aktiviert. Adresse bei den erlaubten Hosts eintragen (Konstante MC_ALLOWED_HOSTS in der wp-config.php).' ),
					'',
					array( 'back_link' => true )
				);
			}
		}
		self::create_tables();
		if ( ! MC_Speaker_Contact::table_exists() ) {
			wp_die( esc_html__( 'Die Tabelle für interne Speaker-Kontaktdaten konnte nicht angelegt werden.', 'multichannel' ) );
		}
		self::profiles_user_key();
		self::schedule();
		MC_Caps::add_roles();
		MC_Profile_Roles::add_roles();
		MC_Profile_Roles::ensure_pages();
		MC_Profile_Public::rules();
		flush_rewrite_rules( false );
		MC_Scanner::rule();
		MC_VCard::rule();
		MC_Badge_Tpl::seed();
		flush_rewrite_rules( false );
		// frische Installation: aktueller Host erlaubt, Menüname = Veranstaltungsname, Assistent zeigen
		$fresh = false === get_option( 'mc_settings', false );
		add_option( 'mc_settings', self::default_settings(), '', false );
		if ( $fresh ) {
			$cur = (array) get_option( 'mc_settings', array() );
			update_option( 'mc_settings', array_merge( $cur, array(
				'allowed_hosts' => implode( "\n", array_unique( array_merge( MC_Hosts::parse( MC_Hosts::defaults() ), array( MC_Hosts::current() ) ) ) ),
				'brand_name'    => '',
			) ), false );
			add_option( 'mc_wizard', array( 'pending' => 1 ), '', false );
		}
		update_option( 'mc_db_version', MC_DB_VERSION );
	}

	// Cron einplanen (Aktivierung + Update)
	public static function schedule(): void {
		if ( ! wp_next_scheduled( 'mc_hourly' ) ) {
			wp_schedule_event( time() + 600, 'hourly', 'mc_hourly' );
		}
		if ( ! wp_next_scheduled( 'mc_daily' ) ) {
			wp_schedule_event( time() + 300, 'daily', 'mc_daily' );
		}
		if ( ! wp_next_scheduled( 'mc_sale_tick' ) ) {
			wp_schedule_event( time() + 60, 'hourly', 'mc_sale_tick' );
		}
	}

	// alten UNIQUE-Index auf profiles.user_id entfernen (Team-Speaker haben user_id 0)
	private static function profiles_user_key(): void {
		global $wpdb;
		$t   = MC_DB::t( 'profiles' );
		$idx = $wpdb->get_row( $wpdb->prepare( "SHOW INDEX FROM $t WHERE Key_name = %s", 'user_id' ), ARRAY_A ); // phpcs:ignore WordPress.DB
		if ( $idx && 0 === (int) $idx['Non_unique'] ) {
			$wpdb->query( "ALTER TABLE $t DROP INDEX user_id, ADD INDEX user_id (user_id)" ); // phpcs:ignore WordPress.DB
		}
	}

	// bei jedem Start, macht nur was wenn DB-Version alt
	public static function maybe_upgrade(): void {
		$old = (string) get_option( 'mc_db_version', '0' );
		if ( $old === MC_DB_VERSION ) {
			return;
		}
		// Lock gegen doppelte Migration (zwei Requests gleichzeitig)
		if ( ! add_option( 'mc_upgrade_lock', time(), '', false ) ) {
			if ( time() - (int) get_option( 'mc_upgrade_lock' ) < 300 ) {
				return;
			}
			update_option( 'mc_upgrade_lock', time(), false );
		}
		if ( (int) $old > 0 && (int) $old < 4 ) {
			self::retire_own_shop();
		}
		if ( (int) $old < 33 ) { // Redakteur: Scanner nicht mehr automatisch, altes Häkchen aus Rollen & Rechte (war nur der alte Standard) weg
			$rc = (array) get_option( 'mc_role_caps', array() );
			if ( isset( $rc['editor']['mc_checkin'] ) ) {
				unset( $rc['editor']['mc_checkin'] );
				update_option( 'mc_role_caps', $rc, false );
			}
		}
		self::create_tables();
		if ( (int) $old < 38 && ! MC_Speaker_Contact::table_exists() ) {
			// Bei einem vorübergehenden Datenbankfehler bleibt die alte Version bestehen und die Migration wird erneut versucht.
			delete_option( 'mc_upgrade_lock' );
			return;
		}
		if ( (int) $old < 36 && class_exists( 'MC_Profile_Session' ) ) { // Vorträge aus Profilen als Vorschläge ins Programm (Entwurf, nichts wird öffentlich)
			MC_Profile_Session::backfill();
		}
		if ( (int) $old < 37 && class_exists( 'MC_Profile_Session' ) ) { // Programm gilt: Profile der sichtbaren Vorträge angleichen
			MC_Profile_Session::pull_all();
		}
		MC_Ticket_No::backfill();
		self::profiles_user_key();
		MC_Caps::add_roles();
		MC_Profile_Roles::add_roles();
		MC_Profile_Roles::ensure_pages();
		MC_Profile_Public::rules();
		flush_rewrite_rules( false );
		update_option( 'mc_settings', array_merge( self::default_settings(), (array) get_option( 'mc_settings', array() ) ), false );
		if ( (int) $old < 29 ) {
			global $wpdb; // alte Tickets: Adresse war schon für Infos gedacht
			$wpdb->query( 'UPDATE ' . MC_DB::t( 'tickets' ) . " SET info_ok = 1 WHERE attendee_email <> ''" ); // phpcs:ignore WordPress.DB
		}
		if ( (int) $old < 28 ) {
			MC_Invites::cleanup_legacy(); // alte Einladungen aufräumen
		}
		if ( class_exists( 'MC_Partners_Seed' ) ) {
			MC_Partners_Seed::migrate( (int) $old ); // alte Partner-Vorlagen (nur private Ausgabe)
		}
		if ( (int) $old < 15 ) {
			// Partner jetzt alphabetisch, alte Import-Positionen weg
			global $wpdb;
			$wpdb->query( 'UPDATE ' . MC_DB::t( 'partners' ) . ' SET sort_order = 0' ); // phpcs:ignore WordPress.DB
		}
		if ( (int) $old < 14 ) {
			// eigener vCard-Code pro Ticket (nicht der Einlass-Code)
			global $wpdb;
			foreach ( (array) $wpdb->get_col( 'SELECT id FROM ' . MC_DB::t( 'tickets' ) . " WHERE vcard_code = ''" ) as $tid ) { // phpcs:ignore WordPress.DB
				$wpdb->update( MC_DB::t( 'tickets' ), array( 'vcard_code' => bin2hex( random_bytes( 16 ) ) ), array( 'id' => (int) $tid ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		}
		if ( (int) $old < 12 ) {
			// Logos aus Import alte Startseite = Aussteller 2026
			global $wpdb;
			$wpdb->query( 'UPDATE ' . MC_DB::t( 'partners' ) . " SET event_year = 2026 WHERE event_year = 2027 AND logo_url REGEXP '^20[0-9]{2}/'" ); // phpcs:ignore WordPress.DB
		}
		if ( (int) $old < 9 ) {
			MC_Badge_Tpl::reseed();
		}
		MC_Badge_Tpl::seed();
		MC_Partners::seed_packages();
		self::schedule();
		MC_VCard::rule();
		flush_rewrite_rules( false ); // wegen /scanner und /vcard
		update_option( 'mc_db_version', MC_DB_VERSION );
		delete_option( 'mc_upgrade_lock' );
	}

	// Umbau auf WooCommerce: alte Shop-Tabellen nur umbenennen (nix löschen), eigene Seiten in Papierkorb
	private static function retire_own_shop(): void {
		global $wpdb;
		foreach ( array( 'ticket_types', 'orders', 'order_items', 'tickets', 'discount_codes', 'discount_uses', 'invoices' ) as $n ) {
			$from = $wpdb->prefix . 'mc_' . $n;
			$to   = $wpdb->prefix . 'mc_alt_' . $n;
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $from ) ) === $from && $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $to ) ) !== $to ) { // phpcs:ignore WordPress.DB
				$wpdb->query( "RENAME TABLE {$from} TO {$to}" ); // phpcs:ignore WordPress.DB
			}
		}
		$pages = (array) get_option( 'mc_pages', array() );
		foreach ( $pages as $id ) {
			if ( $id && get_post( (int) $id ) ) {
				wp_trash_post( (int) $id );
			}
		}
		delete_option( 'mc_pages' );
		// Käufer-Rolle weg (jetzt WC-Kunden), nur entfernen wenn keiner sie hat
		if ( empty( get_users( array( 'role' => 'mc_buyer', 'number' => 1, 'fields' => 'ID' ) ) ) ) {
			remove_role( 'mc_buyer' );
		}
	}

	// Standard-Einstellungen
	public static function default_settings(): array {
		$ed = (array) mc_edition( 'defaults' );
		return array(
			'event_name'            => $ed['event_name'],
			'allowed_hosts'         => MC_Hosts::defaults(),
			'ticket_prefix'         => '',
			'ticket_digits'         => 4,
			'update_channel'        => 'stable',
			'b2b_only'              => (int) ( $ed['b2b_only'] ?? 0 ),
			'empty_cart_redirect'   => (int) ( $ed['empty_cart_redirect'] ?? 0 ),
			'site_tweaks'           => (int) ( $ed['site_tweaks'] ?? 0 ),
			'hero_anim'             => 'netz',
			'mail_route_on'         => 0,
			'mail_team'             => '',
			'mail_tickets_extra'    => '',
			'mail_tech'             => '',
			'event_date'            => $ed['event_date'],
			'event_location'        => $ed['event_location'],
			'event_short'           => $ed['event_short'],
			'event_venue'           => $ed['event_venue'],
			'event_city'            => $ed['event_city'],
			'event_street'          => $ed['event_street'],
			'event_zip'             => $ed['event_zip'],
			'event_organizer'       => $ed['event_organizer'],
			'event_doors'           => $ed['event_doors'],
			'event_tagline'         => $ed['event_tagline'],
			'event_description'     => $ed['event_description'],
			'myprog_url'            => '/eigene-agenda-erstellen/',
			'code_link_target'      => '/tickets/',
			'waitlist_auto'         => 1,
			'entry_online'          => 0,
			'retention_orders_y'    => 10,
			'retention_attendees_m' => 12,
			'ticket_products'       => array(),
			'ticket_statuses'       => array( 'processing', 'completed', 'on-hold' ),
		);
	}

	public static function table_names(): array {
		global $wpdb;
		$names = array( 'tickets', 'checkins', 'stages', 'sessions', 'speakers', 'session_speaker', 'packages', 'partners', 'badge_templates', 'consents', 'audit_log', 'waitlist', 'profiles', 'speaker_contacts', 'invites' );
		$out   = array();
		foreach ( $names as $n ) {
			$out[ $n ] = $wpdb->prefix . 'mc_' . $n;
		}
		return $out;
	}

	// Tabellen anlegen/updaten
	public static function create_tables(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		$t = self::table_names();

		$sql = array();

		// 1 Ticket pro Person, hängt an WC-Bestellposition
		$sql[] = "CREATE TABLE {$t['tickets']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			order_id bigint(20) unsigned NOT NULL,
			order_item_id bigint(20) unsigned NOT NULL,
			seq smallint(5) unsigned NOT NULL DEFAULT 1,
			product_id bigint(20) unsigned NOT NULL,
			code char(32) NOT NULL,
			ticket_no varchar(20) NOT NULL DEFAULT '',
			vcard_code char(32) NOT NULL DEFAULT '',
			attendee_name varchar(190) NOT NULL DEFAULT '',
			attendee_company varchar(190) NOT NULL DEFAULT '',
			attendee_email varchar(190) NOT NULL DEFAULT '',
			info_ok tinyint(1) NOT NULL DEFAULT 0,
			attendee_phone varchar(60) NOT NULL DEFAULT '',
			qr_mode varchar(10) NOT NULL DEFAULT 'none',
			qr_url varchar(255) NOT NULL DEFAULT '',
			meal varchar(10) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'valid',
			checked_in_at datetime NULL,
			checked_in_by bigint(20) unsigned NOT NULL DEFAULT 0,
			badge_printed_at datetime NULL,
			anonymized_at datetime NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY code (code),
			KEY ticket_no (ticket_no),
			UNIQUE KEY item_seq (order_item_id,seq),
			KEY order_id (order_id),
			KEY product_id (product_id),
			KEY status (status)
		) $c;";

		$sql[] = "CREATE TABLE {$t['checkins']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			ticket_id bigint(20) unsigned NOT NULL DEFAULT 0,
			result varchar(20) NOT NULL,
			scanned_by bigint(20) unsigned NOT NULL DEFAULT 0,
			scanned_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY ticket_id (ticket_id),
			KEY scanned_at (scanned_at)
		) $c;";

		$sql[] = "CREATE TABLE {$t['stages']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(190) NOT NULL,
			room varchar(190) NOT NULL DEFAULT '',
			color varchar(9) NOT NULL DEFAULT '',
			hours varchar(60) NOT NULL DEFAULT '',
			sort_order int(11) NOT NULL DEFAULT 0,
			PRIMARY KEY  (id)
		) $c;";

		$sql[] = "CREATE TABLE {$t['sessions']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			stage_id bigint(20) unsigned NOT NULL DEFAULT 0,
			starts_at datetime NULL,
			ends_at datetime NULL,
			title varchar(255) NOT NULL,
			description text NULL,
			kind varchar(20) NOT NULL DEFAULT 'talk',
			time_label varchar(60) NOT NULL DEFAULT '',
			speakers_text varchar(500) NOT NULL DEFAULT '',
			note varchar(255) NOT NULL DEFAULT '',
			sort_order int(11) NOT NULL DEFAULT 0,
			status varchar(20) NOT NULL DEFAULT 'draft',
			profile_id bigint(20) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY stage_id (stage_id),
			KEY profile_id (profile_id),
			KEY starts_at (starts_at)
		) $c;";

		$sql[] = "CREATE TABLE {$t['speakers']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(190) NOT NULL,
			company varchar(190) NOT NULL DEFAULT '',
			bio text NULL,
			photo_id bigint(20) unsigned NOT NULL DEFAULT 0,
			url varchar(255) NOT NULL DEFAULT '',
			PRIMARY KEY  (id)
		) $c;";

		$sql[] = "CREATE TABLE {$t['session_speaker']} (
			session_id bigint(20) unsigned NOT NULL,
			speaker_id bigint(20) unsigned NOT NULL,
			role varchar(60) NOT NULL DEFAULT '',
			sort_order int(11) NOT NULL DEFAULT 0,
			PRIMARY KEY  (session_id,speaker_id)
		) $c;";

		$sql[] = "CREATE TABLE {$t['packages']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(120) NOT NULL,
			sort_order int(11) NOT NULL DEFAULT 0,
			logo_size int(11) NOT NULL DEFAULT 100,
			PRIMARY KEY  (id)
		) $c;";

		$sql[] = "CREATE TABLE {$t['partners']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(190) NOT NULL,
			kind varchar(20) NOT NULL DEFAULT 'exhibitor',
			tier varchar(10) NOT NULL DEFAULT 'aussteller',
			package_id bigint(20) unsigned NOT NULL DEFAULT 0,
			logo_id bigint(20) unsigned NOT NULL DEFAULT 0,
			logo_url varchar(255) NOT NULL DEFAULT '',
			url varchar(255) NOT NULL DEFAULT '',
			event_year smallint(6) NOT NULL DEFAULT 0,
			sort_order int(11) NOT NULL DEFAULT 0,
			visible tinyint(1) NOT NULL DEFAULT 1,
			logo_scale smallint(6) NOT NULL DEFAULT 100,
			company_id bigint(20) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY kind (kind),
			KEY company_id (company_id)
		) $c;";

		$sql[] = "CREATE TABLE {$t['badge_templates']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(120) NOT NULL,
			width_mm decimal(6,2) NOT NULL DEFAULT 90.00,
			height_mm decimal(6,2) NOT NULL DEFAULT 55.00,
			cols tinyint(3) unsigned NOT NULL DEFAULT 1,
			rows_n tinyint(3) unsigned NOT NULL DEFAULT 1,
			margins longtext NULL,
			layout longtext NULL,
			PRIMARY KEY  (id)
		) $c;";

		$sql[] = "CREATE TABLE {$t['consents']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			email_hash char(64) NOT NULL,
			purpose varchar(60) NOT NULL,
			text_version varchar(40) NOT NULL DEFAULT '',
			given_at datetime NOT NULL,
			withdrawn_at datetime NULL,
			PRIMARY KEY  (id),
			KEY email_hash (email_hash)
		) $c;";

		// Warteliste ausverkaufte Tickets
		$sql[] = "CREATE TABLE {$t['waitlist']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			product_id bigint(20) unsigned NOT NULL,
			name varchar(190) NOT NULL DEFAULT '',
			email varchar(190) NOT NULL DEFAULT '',
			qty smallint(5) unsigned NOT NULL DEFAULT 1,
			status varchar(12) NOT NULL DEFAULT 'waiting',
			consent_at datetime NULL,
			created_at datetime NOT NULL,
			notified_at datetime NULL,
			PRIMARY KEY  (id),
			KEY product_id (product_id),
			KEY email (email),
			KEY status (status)
		) $c;";

		// Protokoll nur Metadaten, nie Inhalte
		$sql[] = "CREATE TABLE {$t['profiles']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			kind varchar(20) NOT NULL DEFAULT 'speaker',
			slug varchar(190) NOT NULL,
			name varchar(190) NOT NULL DEFAULT '',
			company varchar(190) NOT NULL DEFAULT '',
			text text NULL,
			website varchar(255) NOT NULL DEFAULT '',
			socials text NULL,
			mode varchar(10) NOT NULL DEFAULT 'profile',
			photo_id bigint(20) unsigned NOT NULL DEFAULT 0,
			logo_id bigint(20) unsigned NOT NULL DEFAULT 0,
			partner_id bigint(20) unsigned NOT NULL DEFAULT 0,
			speaker_id bigint(20) unsigned NOT NULL DEFAULT 0,
			visible tinyint(1) NOT NULL DEFAULT 1,
			published tinyint(1) NOT NULL DEFAULT 1,
			talk_title varchar(190) NOT NULL DEFAULT '',
			talk_stage varchar(120) NOT NULL DEFAULT '',
			talk_time varchar(120) NOT NULL DEFAULT '',
			talk_link varchar(255) NOT NULL DEFAULT '',
			talk_link_label varchar(120) NOT NULL DEFAULT '',
			talk_desc text NULL,
			pending longtext NULL,
			pending_at datetime NULL,
			updated_at datetime NULL,
			PRIMARY KEY  (id),
			KEY user_id (user_id),
			KEY slug (slug),
			KEY partner_id (partner_id),
			KEY speaker_id (speaker_id)
		) $c;";

		// Die interne Kontaktadresse gehört bewusst nicht zu den öffentlichen Profildaten.
		$sql[] = "CREATE TABLE {$t['speaker_contacts']} (
			profile_id bigint(20) unsigned NOT NULL,
			email varchar(254) NOT NULL,
			PRIMARY KEY  (profile_id),
			KEY email (email(191))
		) $c;";

		$sql[] = "CREATE TABLE {$t['invites']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			token varchar(64) NOT NULL,
			kind varchar(20) NOT NULL DEFAULT 'speaker',
			link_id bigint(20) unsigned NOT NULL DEFAULT 0,
			name varchar(190) NOT NULL DEFAULT '',
			email varchar(190) NOT NULL DEFAULT '',
			created_at datetime NULL,
			expires_at datetime NULL,
			used_at datetime NULL,
			active tinyint(1) NOT NULL DEFAULT 1,
			used_by bigint(20) unsigned NOT NULL DEFAULT 0,
			created_by bigint(20) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY token (token)
		) $c;";

		$sql[] = "CREATE TABLE {$t['audit_log']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			action varchar(60) NOT NULL,
			object_type varchar(40) NOT NULL DEFAULT '',
			object_id bigint(20) unsigned NOT NULL DEFAULT 0,
			subject char(64) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY user_id (user_id),
			KEY subject (subject),
			KEY created_at (created_at)
		) $c;";

		foreach ( $sql as $s ) {
			dbDelta( $s );
		}
		MC_I18n::create_table(); // Sprachen / Textbausteine
	}
}
