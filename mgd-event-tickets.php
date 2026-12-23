<?php
/**
 * Plugin Name:       MGD Event Tickets
 * Plugin URI:        https://github.com/MichaelGahnDESIGN/MGD-Event-Tickets
 * Description:       Tickets mit QR-Code für WooCommerce: Teilnehmer, Check-in-Scanner, Badges, Programm, Sponsoren, Statistik und Datenschutz. Für Messen, Konferenzen und Events.
 * Version:           1.7.20
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Requires Plugins:  woocommerce
 * Author:            Michael Gahn DESIGN
 * Author URI:        https://michael-gahn.de/
 * License:           GPL-2.0-or-later
 * Text Domain:       multichannel
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

// Konstanten
define( 'MC_VERSION', '1.7.20' );
define( 'MC_DB_VERSION', '38' );
define( 'MC_FILE', __FILE__ );
define( 'MC_DIR', plugin_dir_path( __FILE__ ) );
define( 'MC_URL', plugin_dir_url( __FILE__ ) );
// Plugin läuft nur auf Dev-Host - woanders testen > define( 'MC_ALLOW_ANY_HOST', true ) in wp-config
// Website-Anpassungen (Divi-Feinschliff, Animationen, Lasche, Cookie-Optik, a11y-Fixes, HSTS) an? Einstellung, Standard aus der Ausgabe
function mc_site_tweaks(): bool {
	return class_exists( 'MC_DB' ) && (bool) MC_DB::setting( 'site_tweaks', 0 );
}
// Ausgabe (privat / öffentlich) > includes/edition.php
function mc_edition( string $key = '' ) {
	static $e = null;
	if ( null === $e ) {
		$e = (array) require MC_DIR . 'includes/edition.php';
	}
	return '' === $key ? $e : ( $e[ $key ] ?? '' );
}
// Name im Backend-Menü: 1. Konstante MC_BRAND (wp-config), 2. Einstellung "Name im Backend-Menü", 3. leer = Veranstaltungsname, 4. Standard der Ausgabe
function mc_brand(): string {
	$b = defined( 'MC_BRAND' ) ? trim( (string) MC_BRAND ) : '';
	if ( '' === $b && class_exists( 'MC_DB' ) ) {
		$s = MC_DB::setting( 'brand_name', null ); // null = nie gespeichert (alte Seite) > bleibt Standard
		if ( null !== $s ) {
			$b = trim( (string) $s );
			if ( '' === $b ) {
				$b = trim( (string) MC_DB::setting( 'event_name', '' ) );
			}
		}
	}
	return (string) apply_filters( 'mc_brand', '' !== $b ? $b : (string) mc_edition( 'brand' ) );
}
// alte Konstante bleibt (Kompatibilität), Hosts kommen jetzt aus MC_Hosts
define( 'MC_DEV_HOST', (string) mc_edition( 'dev_host' ) );

require_once MC_DIR . 'includes/class-mc-caps.php';
require_once MC_DIR . 'includes/class-mc-hosts.php';
require_once MC_DIR . 'includes/class-mc-colors.php';
require_once MC_DIR . 'includes/class-mc-custom-code.php';
require_once MC_DIR . 'includes/class-mc-i18n.php';
require_once MC_DIR . 'includes/class-mc-i18n-actions.php';
require_once MC_DIR . 'includes/class-mc-db.php';
require_once MC_DIR . 'includes/class-mc-event.php';
require_once MC_DIR . 'includes/class-mc-install.php';
require_once MC_DIR . 'includes/class-mc-tickets.php';
require_once MC_DIR . 'includes/class-mc-qr.php';
require_once MC_DIR . 'includes/class-mc-ticket-type.php';
require_once MC_DIR . 'includes/class-mc-standplan.php';
require_once MC_DIR . 'includes/class-mc-messeplan-display.php';
require_once MC_DIR . 'includes/class-mc-messeplan.php';
require_once MC_DIR . 'includes/class-mc-ticket-no.php';
require_once MC_DIR . 'includes/class-mc-meal.php';
require_once MC_DIR . 'includes/class-mc-sponsor.php';
require_once MC_DIR . 'includes/class-mc-exhibitor-admin.php';
if ( is_readable( MC_DIR . 'includes/class-mc-partners-seed.php' ) ) { // Partner-Vorlagen nur in der privaten Ausgabe
	require_once MC_DIR . 'includes/class-mc-partners-seed.php';
}
require_once MC_DIR . 'includes/class-mc-checkout.php';
require_once MC_DIR . 'includes/class-mc-vcard-box.php';
require_once MC_DIR . 'includes/class-mc-design.php';
require_once MC_DIR . 'includes/class-mc-motion.php';
require_once MC_DIR . 'includes/class-mc-agenda.php';
require_once MC_DIR . 'includes/class-mc-speaker-contact.php';
require_once MC_DIR . 'includes/class-mc-profiles.php';
require_once MC_DIR . 'includes/class-mc-profile-roles.php';
require_once MC_DIR . 'includes/class-mc-profile-upload.php';
require_once MC_DIR . 'includes/class-mc-svg-check.php';
require_once MC_DIR . 'includes/class-mc-svg-flat.php';
require_once MC_DIR . 'includes/class-mc-eps.php';
require_once MC_DIR . 'includes/class-mc-eps-guard.php';
require_once MC_DIR . 'includes/class-mc-invites.php';
require_once MC_DIR . 'includes/class-mc-profile-register.php';
require_once MC_DIR . 'includes/class-mc-profile-edit.php';
require_once MC_DIR . 'includes/class-mc-profile-public.php';
require_once MC_DIR . 'includes/class-mc-mail-routing.php';
require_once MC_DIR . 'includes/class-mc-contact.php';
require_once MC_DIR . 'includes/class-mc-exhibitor.php';
require_once MC_DIR . 'includes/class-mc-footer.php';
require_once MC_DIR . 'includes/class-mc-mail-design.php';
require_once MC_DIR . 'includes/class-mc-mail-legal.php';
require_once MC_DIR . 'includes/class-mc-legal-pages.php';
require_once MC_DIR . 'includes/class-mc-mail-templates.php';
require_once MC_DIR . 'includes/class-mc-wording.php';
require_once MC_DIR . 'includes/class-mc-mail-rich.php';
require_once MC_DIR . 'includes/class-mc-mail-custom.php';
require_once MC_DIR . 'includes/class-mc-profile-talk.php';
require_once MC_DIR . 'includes/class-mc-profile-session.php';
require_once MC_DIR . 'includes/class-mc-profile-notify.php';
require_once MC_DIR . 'includes/class-mc-link-check.php';
require_once MC_DIR . 'includes/class-mc-speaker-admin.php';
require_once MC_DIR . 'includes/class-mc-profile-existing.php';
require_once MC_DIR . 'includes/class-mc-sharepic.php';
require_once MC_DIR . 'includes/class-mc-seo.php';
require_once MC_DIR . 'includes/class-mc-selftest-profiles.php';
require_once MC_DIR . 'includes/class-mc-favs.php';
require_once MC_DIR . 'includes/class-mc-access.php';
require_once MC_DIR . 'includes/class-mc-attendee-todo.php';
require_once MC_DIR . 'includes/class-mc-updater.php';
require_once MC_DIR . 'includes/class-mc-kit.php';
require_once MC_DIR . 'includes/class-mc-profile-menu.php';
require_once MC_DIR . 'includes/class-mc-account.php';
require_once MC_DIR . 'includes/class-mc-salewindow.php';
require_once MC_DIR . 'includes/class-mc-bulk.php';
require_once MC_DIR . 'includes/class-mc-help.php';
require_once MC_DIR . 'includes/class-mc-selftest.php';
require_once MC_DIR . 'includes/class-mc-settings-search.php';
require_once MC_DIR . 'includes/class-mc-ticket-requests.php';
require_once MC_DIR . 'includes/class-mc-wc.php';
require_once MC_DIR . 'includes/class-mc-mailtext.php';
require_once MC_DIR . 'includes/class-mc-paid-mail.php';
require_once MC_DIR . 'includes/class-mc-mail-woo.php';
require_once MC_DIR . 'includes/class-mc-ticket-pdf.php';
require_once MC_DIR . 'includes/class-mc-checkin.php';
require_once MC_DIR . 'includes/class-mc-roster.php';
require_once MC_DIR . 'includes/class-mc-checkin-admin.php';
require_once MC_DIR . 'includes/class-mc-test-ticket.php';
require_once MC_DIR . 'includes/class-mc-scanner-login.php';
require_once MC_DIR . 'includes/class-mc-scanner.php';
require_once MC_DIR . 'includes/class-mc-vcard.php';
require_once MC_DIR . 'includes/class-mc-program.php';
require_once MC_DIR . 'includes/class-mc-program-actions.php';
require_once MC_DIR . 'includes/class-mc-program-io.php';
require_once MC_DIR . 'includes/class-mc-program-front.php';
require_once MC_DIR . 'includes/class-mc-waitlist.php';
require_once MC_DIR . 'includes/class-mc-waitlist-actions.php';
require_once MC_DIR . 'includes/class-mc-coupons.php';
require_once MC_DIR . 'includes/class-mc-coupons-actions.php';
require_once MC_DIR . 'includes/class-mc-pdf.php';
require_once MC_DIR . 'includes/class-mc-myprogram.php';
require_once MC_DIR . 'includes/class-mc-partners.php';
require_once MC_DIR . 'includes/class-mc-partner-dupes.php';
require_once MC_DIR . 'includes/class-mc-partner-profile.php';
require_once MC_DIR . 'includes/class-mc-partner-company.php';
require_once MC_DIR . 'includes/class-mc-profile-text.php';
require_once MC_DIR . 'includes/class-mc-roles-admin.php';
require_once MC_DIR . 'includes/class-mc-builder-styles.php';
require_once MC_DIR . 'includes/class-mc-builder-help.php';
require_once MC_DIR . 'includes/class-mc-divi.php';
require_once MC_DIR . 'includes/class-mc-support.php';
require_once MC_DIR . 'includes/class-mc-cookie-banner.php';
require_once MC_DIR . 'includes/class-mc-ticket-tab.php';
require_once MC_DIR . 'includes/class-mc-a11y.php';
require_once MC_DIR . 'includes/class-mc-hardening.php';
require_once MC_DIR . 'includes/class-mc-profile-account.php';
require_once MC_DIR . 'includes/class-mc-profile-link.php';
require_once MC_DIR . 'includes/class-mc-partners-actions.php';
require_once MC_DIR . 'includes/class-mc-partners-front.php';
require_once MC_DIR . 'includes/class-mc-partners-export.php';
require_once MC_DIR . 'includes/class-mc-privacy.php';
require_once MC_DIR . 'includes/class-mc-media-privacy.php';
require_once MC_DIR . 'includes/class-mc-vvt.php';
require_once MC_DIR . 'includes/class-mc-privacy-actions.php';
require_once MC_DIR . 'includes/class-mc-stats.php';
require_once MC_DIR . 'includes/class-mc-charts.php';
require_once MC_DIR . 'includes/class-mc-badge-tpl.php';
require_once MC_DIR . 'includes/class-mc-badge-print.php';
require_once MC_DIR . 'includes/class-mc-ticket-edit.php';
require_once MC_DIR . 'includes/class-mc-export.php';
require_once MC_DIR . 'includes/class-mc-actions.php';
require_once MC_DIR . 'includes/class-mc-wizard.php';
require_once MC_DIR . 'includes/class-mc-admin.php';

register_activation_hook( __FILE__, array( 'MC_Install', 'activate' ) );
register_deactivation_hook( __FILE__, static function () {
	wp_clear_scheduled_hook( 'mc_daily' );
	wp_clear_scheduled_hook( 'mc_hourly' );
	wp_clear_scheduled_hook( 'mc_sale_tick' );
	wp_clear_scheduled_hook( 'mc_eps_guard' );
} );

// HPOS Kompatibilität WooCommerce
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', MC_FILE, true );
		}
	}
);

// Start erst nach WooCommerce
add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'multichannel', false, dirname( plugin_basename( MC_FILE ) ) . '/languages' );
		MC_I18n::init(); // Sprachen / eigene Texte (nur wenn in der Ausgabe an)
		MC_I18n_Actions::init();
		MC_Colors::init(); // Farben als Variablen
		MC_Custom_Code::init(); // eigener Code pro Website
		MC_Messeplan::init(); // Messeplan Upload + austauschen
		MC_SVG_Check::init(); // SVG mit Pixelbild sperren
		MC_EPS_Guard::init(); // Ghostscript Sicherheitsmeldungen
		MC_Design::init();
		if ( mc_site_tweaks() ) {
			MC_Motion::init();
		}
		MC_Agenda::init();
		MC_Profiles::init();
		MC_Profile_Roles::init();
		MC_Invites::init();
		MC_Profile_Register::init();
		MC_Profile_Edit::init();
		MC_Profile_Public::init();
		MC_Mail_Routing::init();
		MC_Contact::init();
		MC_Exhibitor::init();
		MC_Footer::init();
		MC_Mail_Design::init();
		MC_Mail_Woo::init(); // gleicher Kopf/Fuß für WooCommerce Mails
		MC_Mail_Templates::init();
		if ( mc_site_tweaks() ) {
			MC_Wording::init(); // Rabatt statt Gutschein
		}
		MC_Mail_Rich::init(); // Mails mit Editor Text
		if ( mc_site_tweaks() ) {
			MC_Legal_Pages::init();
		}
		MC_Profile_Notify::init();
		MC_Link_Check::init(); // Info-Box fehlende Verknüpfungen
		MC_Profile_Account::init(); // Konto-Suche beim Tippen
		MC_Profile_Link::init(); // Konto mit Profil verknüpfen
		MC_Partner_Dupes::init();
		MC_Partner_Profile::init();
		MC_Partner_Company::init();
		MC_Roles_Admin::init();
		MC_Builder_Styles::init();
		MC_Builder_Help::init(); // Builder Markierung + Zum Bearbeiten Knopf
		MC_Divi::init(); // Divi 5 Modul Messe-Liste
		MC_Support::init(); // Support Leiste + Problem melden
		if ( mc_site_tweaks() ) {
			MC_Cookie_Banner::init(); // Cookie Banner gleichwertige Buttons
		}
		if ( mc_site_tweaks() ) {
			MC_Ticket_Tab::init(); // Lasche Ticket kaufen
		}
		if ( mc_site_tweaks() ) {
			MC_A11y::init(); // Barrierefreiheit Fixes
		}
		MC_Hardening::init(); // REST Nutzerliste zu, Referrer-Policy, HSTS
		MC_Speaker_Admin::init();
		MC_Exhibitor_Admin::init();
		MC_Sharepic::init();
		MC_Seo::init();
		MC_Favs::init();
		MC_Access::init();
		MC_Attendee_Todo::init();
		MC_Updater::init();
		MC_Kit::init(); // Baukasten MGD Tools
		MC_Profile_Menu::init();
		MC_Account::init();
		MC_Sale_Window::init();
		MC_WC::init();
		MC_Mailtext::init();
		MC_Paid_Mail::init(); // Mail Ticket freigeschaltet
		MC_Ticket_Pdf::init();
		MC_Checkin::init();
		MC_Roster::init();
		MC_Scanner::init();
		MC_VCard::init();
		MC_Program_Front::init();
		MC_MyProgram::init();
		if ( class_exists( 'WooCommerce' ) ) {
			MC_Coupons::init();
			MC_Waitlist::init();
		}
		MC_Partners_Front::init();
		MC_Privacy::init();
		MC_Media_Privacy::init();
		if ( is_admin() ) {
			MC_Admin::init();
			MC_Bulk::init();
			MC_Selftest::init();
			MC_Actions::init();
			MC_Export::init();
			MC_Badge_Print::init();
			MC_Ticket_Edit::init();
			MC_Program_Actions::init();
			MC_Program_IO::init();
			MC_Coupons_Actions::init();
			MC_Mail_Custom::init();
			MC_Waitlist_Actions::init();
			MC_Checkin_Admin::init();
			MC_Test_Ticket::init(); // Test-Tickets zum Scanner testen
			MC_Partners_Actions::init();
			MC_Partners_Export::init();
			MC_Privacy_Actions::init();
		}
	},
	20
);

// DB Updates erst bei init
add_action( 'init', array( 'MC_Install', 'maybe_upgrade' ), 20 );
