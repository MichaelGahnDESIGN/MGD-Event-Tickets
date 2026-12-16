<?php
defined( 'ABSPATH' ) || exit;

// Animationen Frontend (Einblenden beim Scrollen, Hover, Hero-Intro)
// nicht im Divi Builder + Backend, bei "weniger Bewegung" bleibt alles ruhig
class MC_Motion {

	public static function init(): void {
		if ( is_admin() ) {
			return;
		}
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 30 );
		add_action( 'init', array( __CLASS__, 'slider_aus' ) );
		MC_Standplan::init();
		MC_Sponsor::init();
		add_filter( 'wc_add_to_cart_message_html', '__return_empty_string' ); // Hinweis im Warenkorb weg, der Toast sagt das schon
	}

	// alter Schieber bei den Programmeinblicken (kommt aus dem Dev Hilfs-Plugin mgd-design-original) aus
	public static function slider_aus(): void {
		remove_action( 'wp_footer', 'mgd_design_original_js', 50 );
	}

	public static function assets(): void {
		// Visual Builder + Vorschau auslassen
		if ( isset( $_GET['et_fb'] ) || isset( $_GET['PageSpeed'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		wp_enqueue_style( 'mc-motion', MC_URL . 'assets/motion.css', array(), MC_VERSION );
		wp_enqueue_style( 'mc-header-icons', MC_URL . 'assets/header-icons.css', array( 'mc-motion' ), MC_VERSION );
		wp_enqueue_style( 'mc-shop', MC_URL . 'assets/shop.css', array( 'mc-motion' ), MC_VERSION );
		wp_enqueue_script( 'mc-motion', MC_URL . 'assets/motion.js', array(), MC_VERSION, true );
		if ( is_front_page() ) {
			wp_enqueue_style( 'mc-program-cards', MC_URL . 'assets/program-cards.css', array( 'mc-motion' ), MC_VERSION );
			wp_enqueue_script( 'mc-program-cards', MC_URL . 'assets/program-cards.js', array(), MC_VERSION, true );
		}
		wp_enqueue_style( 'mc-standplan', MC_URL . 'assets/standplan.css', array( 'mc-motion' ), MC_VERSION );
		wp_enqueue_script( 'mc-standplan', MC_URL . 'assets/standplan.js', array(), MC_VERSION, true );
		wp_enqueue_script( 'mc-cart-toast', MC_URL . 'assets/cart-toast.js', array(), MC_VERSION, true );
		$a = self::anim(); // Hero-Animation nach Einstellung
		if ( 'welle' === $a ) {
			wp_enqueue_script( 'mc-motion-wave', MC_URL . 'assets/motion-wave.js', array(), MC_VERSION, true );
		} elseif ( 'neuro' === $a ) {
			wp_enqueue_script( 'mc-motion-neuro', MC_URL . 'assets/motion-neuro.js', array(), MC_VERSION, true );
		} elseif ( 'netz' === $a ) {
			wp_enqueue_script( 'mc-motion-net', MC_URL . 'assets/motion-net.js', array(), MC_VERSION, true );
		}
	}

	// Auswahl Hero-Animation
	public static function anims(): array {
		return array( 'netz' => __( 'Netz (Punkte und Linien)', 'multichannel' ), 'welle' => __( 'Lichtwelle (ruhig, reagiert auf die Maus)', 'multichannel' ), 'neuro' => __( 'Neuronales Netz mit Datenstrom (KI)', 'multichannel' ), 'aus' => __( 'Keine Animation', 'multichannel' ) );
	}

	public static function anim(): string {
		$a = (string) MC_DB::setting( 'hero_anim', 'netz' );
		return isset( self::anims()[ $a ] ) ? $a : 'netz';
	}
}
