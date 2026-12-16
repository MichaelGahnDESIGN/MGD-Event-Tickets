<?php
defined( 'ABSPATH' ) || exit;

// Admin-Menü + Seiten
class MC_Admin {

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		MC_Wizard::init(); // Einrichtungs-Assistent
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_head', array( __CLASS__, 'menu_css' ) );
	}

	// Seiten slug => [Titel, Recht, Phase, Kurzbeschreibung]
	public static function pages(): array {
		$p = array(
			'multichannel'     => array( __( 'Übersicht', 'multichannel' ), 'mc_view_dashboard', 8, __( 'Verkäufe, Umsatz, Ticketarten, Rabatte und Check-ins auf einen Blick.', 'multichannel' ) ),
			'mc-bestellungen'  => array( __( 'Verkauf', 'multichannel' ), 'mc_manage_orders', 4, __( 'Bestellungen, Rabatte und Rechnungen laufen in WooCommerce. Hier sind die Abkürzungen und der Export.', 'multichannel' ) ),
			'mc-tickets'       => array( __( 'Tickets & Teilnehmer', 'multichannel' ), 'mc_manage_tickets', 4, __( 'Welche Produkte sind Tickets, wer nimmt teil.', 'multichannel' ) ),
			'mc-badges'        => array( __( 'Badges', 'multichannel' ), 'mc_print_badges', 5, __( 'Etiketten-Vorlagen und Druck mit QR-Code.', 'multichannel' ) ),
			'mc-warteliste'    => array( __( 'Warteliste', 'multichannel' ), 'mc_manage_tickets', 2, __( 'Wer wartet auf ausverkaufte Tickets.', 'multichannel' ) ),
			'mc-rabatt'        => array( __( 'Rabatt-Codes', 'multichannel' ), 'edit_shop_coupons', 2, __( 'Codes anlegen, Rabatt-Link, per E-Mail versenden.', 'multichannel' ) ),
			'mc-checkin'       => array( __( 'Check-in', 'multichannel' ), 'mc_checkin', 4, __( 'Scanner für den Einlass und Check-in-Stand.', 'multichannel' ) ),
			'mc-programm'      => array( __( 'Programm', 'multichannel' ), 'mc_manage_program', 6, __( 'Stages, Zeitslots und Sprecher.', 'multichannel' ) ),
			'mc-partner'       => array( __( 'Sponsoren & Aussteller', 'multichannel' ), 'mc_manage_partners', 7, __( 'Logos, Links und Pakete für das Logo-Raster.', 'multichannel' ) ),
			'mc-profile'       => array( __( 'Speaker', 'multichannel' ), 'mc_manage_partners', 6, __( 'Speaker anlegen oder einladen. Daraus entstehen Speaker-Übersicht und Speaker-Seiten.', 'multichannel' ) ),
			'mc-profile-ex'    => array( __( 'Aussteller-Profile', 'multichannel' ), 'mc_manage_partners', 6, __( 'Aussteller zum Profil einladen.', 'multichannel' ) ),
			'mc-messeplan'     => array( __( 'Messeplan', 'multichannel' ), 'mc_settings', 4, __( 'Messeplan als PDF hochladen und überall austauschen.', 'multichannel' ) ),
			'mc-emails'        => array( __( 'E-Mails', 'multichannel' ), 'mc_settings', 4, __( 'Design aller Mails der Website mit Live-Vorschau.', 'multichannel' ) ),
			'mc-rollen'        => array( __( 'Rollen & Rechte', 'multichannel' ), 'manage_options', 9, str_replace( 'Multichannel', mc_brand(), __( 'Wer darf im Bereich Multichannel was? Rollen und Rechte einstellen, eigene Rollen anlegen.', 'multichannel' ) ) ),
			'mc-datenschutz'   => array( __( 'Datenschutz', 'multichannel' ), 'mc_privacy', 9, __( 'Verarbeitungsverzeichnis, Einwilligungen, Löschfristen, Auskunft und Protokoll.', 'multichannel' ) ),
			'mc-einstellungen' => array( __( 'Einstellungen', 'multichannel' ), 'mc_settings', 4, __( 'Veranstaltung, Ticket-Status und Aufbewahrung.', 'multichannel' ) ),
		);
		$p = array_slice( $p, 0, -1, true ) + array( 'mc-code' => array( __( 'Custom Code', 'multichannel' ), 'manage_options', 9, __( 'Eigenes CSS, JavaScript und HTML für diese Website, mit Revisionen.', 'multichannel' ) ) ) + array_slice( $p, -1, 1, true );
		if ( mc_edition( 'i18n' ) ) { // Sprachen nur in der Ausgabe mit Übersetzung
			$p = array_slice( $p, 0, -1, true ) + array( 'mc-sprachen' => array( __( 'Sprachen', 'multichannel' ), 'mc_settings', 9, __( 'Alle Texte ändern und in weitere Sprachen übersetzen.', 'multichannel' ) ) ) + array_slice( $p, -1, 1, true );
		}
		return $p;
	}

	// Menü aufbauen
	public static function menu(): void {
		$pages = self::pages();
		// Hauptmenü am 1. Recht das der Nutzer hat, sonst kein Menü
		$parent_cap = '';
		foreach ( $pages as $p ) {
			if ( current_user_can( $p[1] ) ) {
				$parent_cap = $p[1];
				break;
			}
		}
		if ( '' === $parent_cap ) {
			return;
		}
		add_menu_page( mc_brand(), mc_brand(), $parent_cap, 'multichannel', array( __CLASS__, 'render' ), self::icon(), 26 );
		foreach ( $pages as $slug => $p ) {
			add_submenu_page( 'multichannel', $p[0] . ' – ' . mc_brand(), $p[0], $p[1], $slug, array( __CLASS__, 'render' ) );
		}
	}

	// Menüpunkt "Multichannel" auffällig: pink, Hover/Aktiv pinker Grund + weiße Schrift (egal welches Admin-Farbschema)
	public static function menu_css(): void {
		$ico = self::icon();
		$m   = '#adminmenu #toplevel_page_multichannel';
		echo '<style id="mc-menu-css">'
			. $m . ' > a.menu-top,' . $m . ' > a.menu-top .wp-menu-name{color:var(--mc-primary-light,#F0338F)!important;font-weight:700}'
			. $m . ',' . $m . '.wp-has-current-submenu,' . $m . '.current,' . $m . '.opensub,' . $m . ' .wp-menu-arrow{background:transparent!important}'
			. $m . ' > a.menu-top{box-shadow:inset 0 0 0 2px var(--mc-primary,#D9076D)!important;border-radius:8px;margin:3px 6px;width:auto!important}'
			. $m . ' .wp-menu-image{background-image:none!important}'
			. $m . ' .wp-menu-image:before{content:""!important;display:block!important;font-family:inherit!important;width:20px;height:20px;margin:7px auto 0;padding:0;background:currentColor;-webkit-mask:url("' . $ico . '") center/contain no-repeat;mask:url("' . $ico . '") center/contain no-repeat;color:var(--mc-primary-light,#F0338F)!important}'
			. $m . ':hover > a.menu-top,' . $m . ' > a.menu-top:focus,' . $m . '.wp-has-current-submenu > a.menu-top,' . $m . '.current > a.menu-top,' . $m . '.opensub > a.menu-top{background:var(--mc-primary,#D9076D)!important;color:#fff!important}'
			. $m . ':hover > a.menu-top .wp-menu-name,' . $m . ' > a.menu-top:focus .wp-menu-name,' . $m . '.wp-has-current-submenu > a.menu-top .wp-menu-name,' . $m . '.current > a.menu-top .wp-menu-name,' . $m . '.opensub > a.menu-top .wp-menu-name{color:#fff!important}'
			. $m . ':hover .wp-menu-image:before,' . $m . ' > a.menu-top:focus .wp-menu-image:before,' . $m . '.wp-has-current-submenu .wp-menu-image:before,' . $m . '.current .wp-menu-image:before,' . $m . '.opensub .wp-menu-image:before{color:#fff!important}'
			. $m . ' .wp-submenu li.current a,' . $m . ' .wp-submenu li.current a:hover{color:#fff!important;font-weight:700}'
			. $m . '.wp-has-current-submenu .wp-submenu,' . $m . '.opensub .wp-submenu{box-shadow:inset 0 0 0 2px var(--mc-primary,#D9076D)!important;border-radius:8px;margin:4px 6px 6px!important;padding:6px 0!important;width:auto!important}'
			. $m . ' .wp-submenu a:hover,' . $m . ' .wp-submenu a:focus{color:var(--mc-primary-light,#F0338F)!important}'
			. '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	// Ticket-Icon als SVG
	private static function icon(): string {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="#a7aaad" d="M2 5a1 1 0 011-1h14a1 1 0 011 1v2.2a2.8 2.8 0 000 5.6V15a1 1 0 01-1 1H3a1 1 0 01-1-1v-2.2a2.8 2.8 0 000-5.6z"/></svg>';
		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	}

	// CSS/JS nur auf unseren Seiten
	public static function assets( string $hook ): void {
		if ( false === strpos( $hook, 'multichannel' ) && false === strpos( $hook, 'mc-' ) ) {
			return;
		}
		wp_enqueue_style( 'mc-admin', MC_URL . 'assets/admin.css', array(), MC_VERSION );
		wp_enqueue_style( 'mc-admin-switch', MC_URL . 'assets/admin-switch.css', array( 'mc-admin' ), MC_VERSION ); // An/Aus Schalter
		wp_enqueue_style( 'mc-admin-scroll', MC_URL . 'assets/admin-scroll.css', array( 'mc-admin' ), MC_VERSION ); // Tabellen: Scroll Leiste immer sichtbar
		// Sammelaktionen + Suche in Einstellungen
		wp_enqueue_script( 'mc-admin-tools', MC_URL . 'assets/admin-tools.js', array(), MC_VERSION, true );
		wp_add_inline_script( 'mc-admin-tools', 'window.mcSearchIdx=' . wp_json_encode( MC_Settings_Search::index() ) . ';', 'before' );
		if ( false !== strpos( $hook, 'mc-einstellungen' ) ) {
			wp_enqueue_media(); // Rahmen-Auswahl SharePic
			wp_enqueue_style( 'mc-settings', MC_URL . 'assets/settings.css', array( 'mc-admin' ), MC_VERSION ); // Reiter + Karten
			wp_enqueue_script( 'mc-settings', MC_URL . 'assets/settings.js', array(), MC_VERSION, true );
		}
		if ( false !== strpos( $hook, 'mc-partner' ) ) {
			wp_enqueue_media();
			wp_enqueue_style( 'mc-partners', MC_URL . 'assets/partners.css', array(), MC_VERSION );
			wp_enqueue_script( 'mc-admin-dialog', MC_URL . 'assets/admin-dialog.js', array(), MC_VERSION, true ); // Modal Bestätigen
			wp_enqueue_script( 'mc-partners', MC_URL . 'assets/partners.js', array(), MC_VERSION, true );
			wp_enqueue_script( 'mc-partners-admin', MC_URL . 'assets/partners-admin.js', array( 'mc-partners', 'mc-admin-dialog' ), MC_VERSION, true );
		}
		if ( false !== strpos( $hook, 'mc-profile' ) ) {
			wp_enqueue_script( 'mc-profiles-admin', MC_URL . 'assets/profiles-admin.js', array(), MC_VERSION, true );
		}
		if ( false !== strpos( $hook, 'mc-emails' ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'mc-mail-design', MC_URL . 'assets/mail-design.js', array(), MC_VERSION, true );
			wp_localize_script( 'mc-mail-design', 'mcMail', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'mc_mail_preview' ) ) );
			wp_enqueue_script( 'mc-admin-dialog', MC_URL . 'assets/admin-dialog.js', array(), MC_VERSION, true ); // Modals Bestätigen + Testmail
			wp_enqueue_script( 'mc-mail-texte', MC_URL . 'assets/mail-texte.js', array(), MC_VERSION, true );
			wp_enqueue_script( 'mc-mail-custom', MC_URL . 'assets/mail-custom.js', array(), MC_VERSION, true );
			wp_localize_script( 'mc-mail-custom', 'mcMailCustom', array( 'ajax' => admin_url( 'admin-ajax.php' ) ) );
			wp_localize_script( 'mc-mail-texte', 'mcMailTxt', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'mc_mailtext_preview' ) ) );
		}
		if ( false !== strpos( $hook, 'mc-badges' ) ) {
			wp_enqueue_script( 'mc-badges', MC_URL . 'assets/badges.js', array(), MC_VERSION, true );
		}
		// Roboto liegt lokal in uploads (mu-plugin mgd-roboto-lokal), nix von Google
		$base = trailingslashit( wp_upload_dir()['baseurl'] ) . 'fonts-lokal/roboto/';
		$face = '@font-face{font-family:"Roboto";font-weight:400;font-display:swap;src:url("' . esc_url( $base . 'Roboto-Regular-400.woff2' ) . '") format("woff2")}'
			. '@font-face{font-family:"Roboto";font-weight:700;font-display:swap;src:url("' . esc_url( $base . 'Roboto-Bold-700.woff2' ) . '") format("woff2")}';
		wp_add_inline_style( 'mc-admin', $face );
	}

	// Seite ausgeben
	public static function render(): void {
		$slug  = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'multichannel'; // phpcs:ignore WordPress.Security.NonceVerification
		$pages = self::pages();
		// Einlass-Konto hat kein Dashboard-Recht > gleich zu Check-in
		if ( 'multichannel' === $slug && ! current_user_can( 'mc_view_dashboard' ) && current_user_can( 'mc_checkin' ) ) {
			$slug = 'mc-checkin';
		}
		if ( 'multichannel' === $slug && ! current_user_can( 'mc_view_dashboard' ) && ! current_user_can( 'mc_checkin' ) && current_user_can( 'edit_shop_coupons' ) ) {
			$slug = 'mc-rabatt';
		}
		if ( ! isset( $pages[ $slug ] ) ) {
			wp_die( esc_html__( 'Seite nicht gefunden.', 'multichannel' ) );
		}
		[ $title, $cap, $phase, $desc ] = $pages[ $slug ];
		if ( ! current_user_can( $cap ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		$tables = ( 'multichannel' === $slug ) ? self::table_status() : array();
		$checks = ( 'multichannel' === $slug ) ? self::wc_checks() : array();
		$views  = array(
			'multichannel'     => 'dashboard.php',
			'mc-tickets'       => 'tickets.php',
			'mc-bestellungen'  => 'sales.php',
			'mc-checkin'       => 'checkin.php',
			'mc-badges'        => 'badges.php',
			'mc-programm'      => 'program.php',
			'mc-rabatt'        => 'coupons.php',
			'mc-warteliste'    => 'waitlist.php',
			'mc-partner'       => 'partners.php',
			'mc-profile'       => 'profiles.php',
			'mc-profile-ex'    => 'profiles.php',
			'mc-emails'        => 'emails.php',
			'mc-rollen'        => 'roles.php',
			'mc-datenschutz'   => 'privacy.php',
			'mc-einstellungen' => 'settings.php',
			'mc-sprachen'      => 'languages.php',
			'mc-code'          => 'custom-code.php',
			'mc-messeplan'     => 'messeplan.php',
		);
		include MC_DIR . 'admin/views/' . ( $views[ $slug ] ?? 'page.php' );
	}

	// Übersicht: sind alle Tabellen da?
	private static function table_status(): array {
		global $wpdb;
		$out = array();
		foreach ( MC_Install::table_names() as $key => $name ) {
			$found       = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$out[ $key ] = ( $found === $name );
		}
		return $out;
	}

	// WC-Status für die Übersicht
	private static function wc_checks(): array {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$hpos = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
		return array(
			__( 'WooCommerce', 'multichannel' )            => class_exists( 'WooCommerce' ) ? 'v' . WC()->version : '',
			__( 'Germanized Pro (Rechnungen, E-Rechnung)', 'multichannel' ) => is_plugin_active( 'woocommerce-germanized-pro/woocommerce-germanized-pro.php' ) ? 'ja' : '',
			__( 'Zahlung Nets Easy', 'multichannel' )      => is_plugin_active( 'dibs-easy-for-woocommerce/dibs-easy-for-woocommerce.php' ) ? 'ja' : '',
			__( 'Ticket-Produkte gewählt', 'multichannel' ) => count( MC_Tickets::product_ids() ) ? (string) count( MC_Tickets::product_ids() ) : '',
			__( 'Bestelltabelle (HPOS)', 'multichannel' )  => $hpos ? 'an' : 'aus',
		);
	}
}
