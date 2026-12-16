<?php
defined( 'ABSPATH' ) || exit;

// Im Divi-Editor sieht man Listen (Aussteller, Speaker, Agenda ...) sonst ohne Gestaltung: das CSS wird dort erst beim Rendern
// der Seite nachgeladen. Hier laden wir es NUR im Editor (Divi Visual Builder) gleich mit. Öffentliche Seiten bleiben wie sie sind.
class MC_Builder_Styles {

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'load' ), 30 );
	}

	// läuft nur im Visual Builder (Adresse mit et_fb=1)
	public static function in_builder(): bool {
		if ( function_exists( 'et_core_is_fb_enabled' ) && et_core_is_fb_enabled() ) {
			return true;
		}
		return isset( $_GET['et_fb'] ) && current_user_can( 'edit_posts' ); // phpcs:ignore WordPress.Security.NonceVerification
	}

	public static function load(): void {
		if ( is_admin() || ! self::in_builder() ) {
			return;
		}
		// bewusst NICHT dabei: motion.css, shop.css, standplan.css (die schalten sich im Editor absichtlich ab)
		foreach ( array( 'partners', 'profile', 'profile-empty', 'agenda', 'program', 'program-cards' ) as $f ) {
			wp_enqueue_style( 'mc-vb-' . $f, MC_URL . 'assets/' . $f . '.css', array(), MC_VERSION );
		}
	}
}
