<?php
defined( 'ABSPATH' ) || exit;

/* Öffentliche Ausgabe: Updates macht nur der Baukasten (MC_Kit) über theme.michael-gahn.de, hier bleiben Icon, Status und "Nach Updates suchen"
   Ausgabe mit Token: Updates aus dem privaten GitHub Repo (MGD-Messe-WordPress) über die normalen WordPress Update-Filter
   Jede Website braucht ein nur lesendes GitHub-Token: im Backend unter Einstellungen > Updates
   oder (hat Vorrang) in der wp-config.php: define( 'MGD_MESSE_GITHUB_TOKEN', 'github_pat_...' );
   Ohne Token bleibt das Plugin einfach auf seinem Stand. Das Token geht nie an einen anderen Server. */
final class MC_Updater {

	// Repo, Slug, ZIP-Name aus der Ausgabe (edition.php)
	private static function repo(): string {
		return (string) mc_edition( 'repo' );
	}

	private static function api(): string {
		return 'https://api.github.com/repos/' . self::repo();
	}

	private static function slug(): string {
		return (string) mc_edition( 'slug' );
	}

	// öffentliches Repo braucht kein Token
	private static function needs_token(): bool {
		return (bool) mc_edition( 'token' );
	}

	private const CACHE_KEY      = 'mgd_messe_github_release';
	private const OPT_TOKEN      = 'mc_updater_token';
	private const CACHE_TTL      = 43200; // 12 Std., schont das GitHub Limit
	private const TIMEOUT        = 8;

	public static function init(): void {
		// GitHub nur noch bei der Ausgabe mit Token
		if ( self::needs_token() ) {
			add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'inject_update' ) );
			add_filter( 'plugins_api', array( __CLASS__, 'plugin_info' ), 20, 3 );
			add_filter( 'upgrader_pre_download', array( __CLASS__, 'download' ), 10, 2 );
			add_action( 'admin_post_mc_save_update_token', array( __CLASS__, 'save_token' ) );
		}
		add_action( 'admin_post_mc_update_check', array( __CLASS__, 'check_now' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( MC_FILE ), array( __CLASS__, 'links' ) );
		add_action( 'admin_head-plugins.php', array( __CLASS__, 'list_icon' ) );
	}

	// Icon vor dem Namen in der Pluginliste
	public static function list_icon(): void {
		$sel = 'tr[data-plugin="' . esc_attr( plugin_basename( MC_FILE ) ) . '"] .plugin-title strong';
		echo '<style>' . $sel . '::before{content:"";display:inline-block;width:40px;height:40px;margin:0 12px 0 0;vertical-align:middle;background:url(' . esc_url( MC_URL . (string) mc_edition( 'icon' ) ) . ') center/contain no-repeat}</style>' . "\n"; // Icon Pluginliste
	}

	// Token: erst wp-config (hat Vorrang), sonst aus den Einstellungen im Backend
	private static function token(): string {
		if ( defined( 'MGD_MESSE_GITHUB_TOKEN' ) && is_string( MGD_MESSE_GITHUB_TOKEN ) && '' !== trim( MGD_MESSE_GITHUB_TOKEN ) ) {
			return trim( MGD_MESSE_GITHUB_TOKEN );
		}
		return trim( (string) get_option( self::OPT_TOKEN, '' ) );
	}

	// woher kommt das Token? config | backend | none
	public static function token_source(): string {
		if ( defined( 'MGD_MESSE_GITHUB_TOKEN' ) && is_string( MGD_MESSE_GITHUB_TOKEN ) && '' !== trim( MGD_MESSE_GITHUB_TOKEN ) ) {
			return 'config';
		}
		return '' !== trim( (string) get_option( self::OPT_TOKEN, '' ) ) ? 'backend' : 'none';
	}

	// nur die letzten 4 Zeichen zeigen, nie das ganze Token
	public static function token_hint(): string {
		$t = self::token();
		return '' === $t ? '' : '…' . substr( $t, -4 );
	}

	// Backend: Token speichern oder entfernen
	public static function save_token(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mc_save_update_token' );
		$back = admin_url( 'admin.php?page=mc-einstellungen' );
		if ( ! empty( $_POST['remove'] ) ) {
			delete_option( self::OPT_TOKEN );
			delete_site_transient( self::CACHE_KEY ); delete_site_transient( self::CACHE_KEY . '_vorab' ); delete_site_transient( self::CACHE_KEY . '_err' ); delete_site_transient( self::CACHE_KEY . '_vorab_err' ); // Fehler-Pause auch weg
			delete_site_transient( 'update_plugins' );
			MC_Actions::flash( 'ok', __( 'Token entfernt. Automatische Updates sind aus.', 'multichannel' ) );
			wp_safe_redirect( $back );
			exit;
		}
		$t = isset( $_POST['token'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['token'] ) ) ) : '';
		if ( '' !== $t && ! preg_match( '/^[A-Za-z0-9_]{20,255}$/', $t ) ) {
			MC_Actions::flash( 'error', __( 'Das sieht nicht wie ein GitHub-Token aus (nur Buchstaben, Zahlen und _). Bitte noch einmal ganz kopieren.', 'multichannel' ) );
			wp_safe_redirect( $back );
			exit;
		}
		if ( '' !== $t ) {
			update_option( self::OPT_TOKEN, $t, false );
		}
		delete_site_transient( self::CACHE_KEY ); delete_site_transient( self::CACHE_KEY . '_vorab' ); delete_site_transient( self::CACHE_KEY . '_err' ); delete_site_transient( self::CACHE_KEY . '_vorab_err' ); // Fehler-Pause auch weg
		delete_site_transient( 'update_plugins' );
		$r = self::latest( true );
		if ( '' === self::token() ) {
			MC_Actions::flash( 'error', __( 'Kein Token eingetragen.', 'multichannel' ) );
		} elseif ( empty( $r ) ) {
			MC_Actions::flash( 'error', __( 'Token gespeichert, aber GitHub antwortet nicht mit einem Release. Ist das Token richtig und darf es das Repo lesen?', 'multichannel' ) . self::why() );
		} else {
			MC_Actions::flash( 'ok', sprintf( /* translators: %s Version */ __( 'Verbindung zu GitHub klappt. Neueste Version dort: %s', 'multichannel' ), $r['version'] ) );
		}
		wp_safe_redirect( $back );
		exit;
	}

	// Grund des letzten Fehlers (leer wenn keiner bekannt)
	private static function why(): string {
		$w = get_site_transient( self::CACHE_KEY . '_why' );
		return is_string( $w ) && '' !== $w ? ' (' . $w . ')' : '';
	}

	// Cache vom Baukasten, gleicher Name wie in Kit/Platform/WordPress/Updater.php
	private static function kit_cache(): string {
		return 'mgd_kit_upd_' . str_replace( '-', '_', (string) mc_edition( 'product' ) );
	}

	// Stand in Klartext (für Einstellungen)
	public static function status_text(): string {
		if ( ! self::needs_token() ) {
			$t = get_site_transient( 'update_plugins' ); // das weiß WordPress schon, keine eigene Abfrage
			$u = is_object( $t ) ? ( $t->response[ plugin_basename( MC_FILE ) ]->new_version ?? '' ) : '';
			return is_string( $u ) && '' !== $u && version_compare( $u, MC_VERSION, '>' )
				? sprintf( /* translators: %s Version */ __( 'Version %s ist verfügbar. Unter „Plugins“ aktualisieren.', 'multichannel' ), $u )
				: sprintf( /* translators: %s Version */ __( 'Installiert ist Version %s. Neue Versionen kommen von theme.michael-gahn.de und erscheinen unter „Plugins“.', 'multichannel' ), MC_VERSION );
		}
		if ( self::needs_token() && '' === self::token() ) {
			return 'Automatische Updates sind noch nicht eingerichtet: Bitte ein nur lesendes GitHub-Token eintragen (Hilfe-Knopf (i) neben der Überschrift).';
		}
		$r = self::latest();
		if ( empty( $r ) ) {
			return 'Updates sind eingerichtet. GitHub ist gerade nicht erreichbar oder es gibt noch keinen Release.' . self::why();
		}
		return version_compare( $r['version'], MC_VERSION, '>' )
			? sprintf( 'Version %s ist verfügbar. Unter „Plugins“ aktualisieren.', $r['version'] )
			: 'Updates sind eingerichtet. Das Plugin ist auf dem neuesten Stand (' . MC_VERSION . ').';
	}

	// Link in der Pluginliste: sofort nach Updates suchen
	public static function links( array $l ): array {
		$l[] = '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mc_update_check' ), 'mc_update_check' ) ) . '">' . esc_html__( 'Nach Updates suchen', 'multichannel' ) . '</a>';
		return $l;
	}

	public static function check_now(): void {
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mc_update_check' );
		delete_site_transient( self::kit_cache() );
		delete_site_transient( self::CACHE_KEY ); delete_site_transient( self::CACHE_KEY . '_vorab' ); delete_site_transient( self::CACHE_KEY . '_err' ); delete_site_transient( self::CACHE_KEY . '_vorab_err' ); // Fehler-Pause auch weg
		delete_site_transient( 'update_plugins' );
		wp_safe_redirect( admin_url( 'plugins.php?mc_checked=1' ) );
		exit;
	}

	// Antwort der GitHub API prüfen: Version + exakt passendes ZIP
	public static function normalize_release( array $rel ): array {
		$v = self::version( $rel['tag_name'] ?? '' );
		if ( '' === $v || ! is_array( $rel['assets'] ?? null ) ) {
			return array();
		}
		$pkg = self::find_asset( $rel['assets'], $v );
		return '' === $pkg ? array() : array( 'version' => $v, 'package' => $pkg );
	}

	public static function inject_update( $t ) {
		if ( ! is_object( $t ) || empty( $t->checked ) || ( self::needs_token() && '' === self::token() ) ) {
			return $t;
		}
		$r = self::latest();
		if ( empty( $r ) || ! version_compare( $r['version'], MC_VERSION, '>' ) ) {
			return $t;
		}
		$file = plugin_basename( MC_FILE );
		if ( ! isset( $t->response ) || ! is_array( $t->response ) ) {
			$t->response = array();
		}
		$t->response[ $file ] = (object) array(
			'slug'         => self::slug(),
			'plugin'       => $file,
			'new_version'  => $r['version'],
			'url'          => 'https://github.com/' . self::repo(),
			'package'      => $r['package'],
			'requires'     => '6.5',
			'requires_php' => '8.0',
			'icons'        => self::icons(),
		);
		return $t;
	}

	// Plugin-Icon (Update-Liste) aus der Ausgabe
	private static function icons(): array {
		$u = MC_URL . (string) mc_edition( 'icon' );
		return array( 'svg' => $u, 'default' => $u );
	}

	public static function plugin_info( $res, $action, $args ) {
		if ( 'plugin_information' !== $action || ! is_object( $args ) || self::slug() !== ( $args->slug ?? '' ) ) {
			return $res;
		}
		$r = ( self::needs_token() && '' === self::token() ) ? array() : self::latest();
		return (object) array(
			'name'          => 'MGD Messe',
			'slug'          => self::slug(),
			'version'       => $r['version'] ?? MC_VERSION,
			'requires'      => '6.5',
			'requires_php'  => '8.0',
			'author'        => '<a href="https://michael-gahn.de/" target="_blank" rel="noopener noreferrer">Michael Gahn DESIGN</a>',
			'homepage'      => 'https://michael-gahn.de/',
			'download_link' => $r['package'] ?? '',
			'icons'         => self::icons(),
			'sections'      => array(
				'description' => '<p>Messe-Plugin für WooCommerce: Teilnehmer, QR-Tickets, Check-in, Badges, Programm, Sponsoren, Statistik und Datenschutz.</p>',
				'changelog'   => '<p>Siehe CHANGELOG.md im Repository.</p>',
			),
		);
	}

	// Download aus dem privaten Repo: erst API Adresse mit Token (ohne Weiterleitung), dann signierte Adresse ohne Token
	private static function github_host( string $url ): bool {
		$p = wp_parse_url( $url );
		$h = strtolower( (string) ( $p['host'] ?? '' ) );
		if ( 'https' !== ( $p['scheme'] ?? '' ) || isset( $p['user'] ) || isset( $p['port'] ) ) {
			return false;
		}
		return 'github.com' === $h || 'api.github.com' === $h || str_ends_with( $h, '.githubusercontent.com' ) || 'githubusercontent.com' === $h;
	}

	public static function download( $reply, $package ) {
		if ( false !== $reply || ! is_string( $package ) || ! self::expected_url( $package ) ) {
			return $reply;
		}
		$a = wp_safe_remote_get( $package, array( 'timeout' => self::TIMEOUT, 'redirection' => 0, 'headers' => self::head( 'application/octet-stream' ) ) );
		$z = wp_remote_retrieve_header( $a, 'location' );
		if ( is_wp_error( $a ) || ! is_string( $z ) || ! self::github_host( $z ) ) {
			return new WP_Error( 'mgd_messe_download', 'Das Update-Paket konnte nicht von GitHub geladen werden. Ist das Token noch gültig?' );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		return download_url( $z, 300 );
	}

	private static function head( string $accept ): array {
		$h = array(
			'Accept'               => $accept,
			'X-GitHub-Api-Version' => '2022-11-28',
			'User-Agent'           => 'MGD-Messe/' . MC_VERSION,
		);
		if ( '' !== self::token() ) { // ohne Token nur bei öffentlichem Repo
			$h['Authorization'] = 'Bearer ' . self::token();
		}
		return $h;
	}

	// Update-Kanal: stable = nur "Latest" (wie bisher), vorab = auch Pre-releases (nur für Testseiten)
	public static function channel(): string {
		return 'vorab' === (string) MC_DB::setting( 'update_channel', 'stable' ) ? 'vorab' : 'stable';
	}

	// neuester Release, höchstens alle 12 Std. von GitHub ($fresh = Cache ignorieren)
	private static function latest( bool $fresh = false ): array {
		$key = 'vorab' === self::channel() ? self::CACHE_KEY . '_vorab' : self::CACHE_KEY; // stable behält den alten Schlüssel
		$c   = get_site_transient( $key );
		if ( ! $fresh && is_array( $c ) && isset( $c['version'] ) ) {
			return $c;
		}
		if ( get_site_transient( $key . '_err' ) ) { // bei Fehler 10 Min Ruhe
			return array();
		}
		$url = 'vorab' === self::channel() ? self::api() . '/releases?per_page=15' : self::api() . '/releases/latest';
		$r   = wp_safe_remote_get( $url, array( 'timeout' => self::TIMEOUT, 'headers' => self::head( 'application/vnd.github+json' ) ) );
		if ( is_wp_error( $r ) || 200 !== wp_remote_retrieve_response_code( $r ) ) {
			// Grund merken, damit die Meldung im Backend was Konkretes sagt
			$why = is_wp_error( $r ) ? 'Verbindung: ' . $r->get_error_message() : 'GitHub antwortet mit HTTP ' . wp_remote_retrieve_response_code( $r );
			set_site_transient( $key . '_err', 1, 600 );
			set_site_transient( self::CACHE_KEY . '_why', substr( $why, 0, 200 ), 600 );
			return array();
		}
		$d   = json_decode( wp_remote_retrieve_body( $r ), true );
		$rel = array();
		if ( is_array( $d ) && 'vorab' === self::channel() ) {
			$rel = self::best_release( $d );
		} elseif ( is_array( $d ) ) {
			$rel = self::normalize_release( $d );
		}
		if ( ! empty( $rel ) ) {
			set_site_transient( $key, $rel, self::CACHE_TTL );
		}
		return $rel;
	}

	// aus der Liste die höchste gültige Version nehmen (Entwürfe nie)
	public static function best_release( array $list ): array {
		$best = array();
		foreach ( $list as $item ) {
			if ( ! is_array( $item ) || ! empty( $item['draft'] ) ) {
				continue;
			}
			$n = self::normalize_release( $item );
			if ( $n && ( ! $best || version_compare( $n['version'], $best['version'], '>' ) ) ) {
				$best = $n;
			}
		}
		return $best;
	}

	// nur 3-teilige Versionen wie 1.2.3
	private static function version( $tag ): string {
		if ( ! is_string( $tag ) ) {
			return '';
		}
		$v = ltrim( trim( $tag ), 'vV' );
		return 1 === preg_match( '/^(?:0|[1-9]\d*)\.(?:0|[1-9]\d*)\.(?:0|[1-9]\d*)$/', $v ) ? $v : '';
	}

	private static function find_asset( array $assets, string $v ): string {
		$name = self::slug() . '-' . $v . '.zip';
		foreach ( $assets as $a ) {
			if ( is_array( $a ) && $name === ( $a['name'] ?? null ) && is_string( $a['url'] ?? null ) && self::expected_url( $a['url'] ) ) {
				return $a['url'];
			}
		}
		return '';
	}

	// nur HTTPS Adressen der Asset API genau dieses Repos
	private static function expected_url( string $url ): bool {
		$p = wp_parse_url( $url );
		if ( ! is_array( $p ) || array_intersect_key( $p, array_flip( array( 'port', 'user', 'pass', 'query', 'fragment' ) ) ) ) {
			return false;
		}
		return 'https' === ( $p['scheme'] ?? '' )
			&& 'api.github.com' === strtolower( (string) ( $p['host'] ?? '' ) )
			&& 1 === preg_match( '#^/repos/' . preg_quote( self::repo(), '#' ) . '/releases/assets/\d+$#', (string) ( $p['path'] ?? '' ) );
	}
}
