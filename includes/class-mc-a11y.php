<?php
defined( 'ABSPATH' ) || exit;

// Barrierefreiheit Fixes (Scan 25.11.): Viewport Zoom, Logo Alt, Warenkorb Name, Skip-Link, main, Mobile Menü, Fokus
class MC_A11y {

	public static function init(): void {
		if ( is_admin() ) {
			return;
		}
		add_action( 'template_redirect', array( __CLASS__, 'start_buffer' ), 1 );
		add_action( 'wp_body_open', array( __CLASS__, 'skip_link' ), 1 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 30 );
	}

	public static function assets(): void {
		wp_enqueue_style( 'mc-a11y', MC_URL . 'assets/a11y.css', array(), (string) filemtime( MC_DIR . 'assets/a11y.css' ) );
		wp_enqueue_script( 'mc-a11y', MC_URL . 'assets/a11y.js', array(), (string) filemtime( MC_DIR . 'assets/a11y.js' ), true );
	}

	// Skip-Link als erstes Element
	public static function skip_link(): void {
		echo '<a class="mc-skip" href="#main-content">' . esc_html__( 'Zum Inhalt springen', 'multichannel' ) . '</a>';
	}

	// Ausgabe des Frontends nachbessern (Divi gibt Viewport, Logo und Warenkorb fest aus)
	public static function start_buffer(): void {
		if ( wp_doing_ajax() || is_feed() || is_embed() || is_robots() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_customize_preview() ) {
			return;
		}
		ob_start( array( __CLASS__, 'fix_html' ) );
	}

	public static function fix_html( $h ) {
		$h = (string) $h;
		if ( false === strpos( $h, '<html' ) ) {
			return $h;
		}
		// Zoom auf Handys erlauben
		$h = (string) preg_replace( '/<meta\s+name=["\']viewport["\'][^>]*>/i', '<meta name="viewport" content="width=device-width, initial-scale=1">', $h, 1 );
		// Logo im Menü ohne alt (auch alt=""), erkannt am Divi Logo-Container statt am Dateinamen
		$h = (string) preg_replace_callback(
			'/<div class="et_pb_menu__logo">\s*(?:<a\b[^>]*>\s*)?\K<img\b[^>]*>/i',
			static function ( $m ) {
				$neu = ' alt="' . esc_attr( MC_Event::name() ) . ' – zur Startseite"';
				if ( false === stripos( $m[0], ' alt=' ) ) {
					return (string) preg_replace( '/<img\b/i', '<img' . $neu, $m[0], 1 );
				}
				return (string) preg_replace( '/\salt=(["\'])\s*\1/i', $neu, $m[0], 1 );
			},
			$h
		);
		// Warenkorb Link ohne Namen
		$h = (string) preg_replace_callback(
			'/<a\b[^>]*et_pb_menu__cart-button[^>]*>/i',
			static function ( $m ) {
				return false === stripos( $m[0], 'aria-label' ) ? (string) preg_replace( '/<a\b/i', '<a aria-label="Warenkorb"', $m[0], 1 ) : $m[0];
			},
			$h
		);
		// Profil Seiten: der allgemeine Seitentitel "Profil" ist eine zweite H1 > raus, die Firma im Profil ist die H1
		if ( false !== strpos( $h, 'mc-pf-page' ) ) {
			$h = (string) preg_replace( '#<h1 class="entry-title main_title">[^<]*</h1>#', '', $h, 1 );
		}
		// Inhaltsbereich als main (Ziel vom Skip-Link)
		if ( false === stripos( $h, '<main' ) && false === strpos( $h, 'role="main"' ) ) {
			$h = (string) preg_replace( '/<div id="main-content"/', '<div id="main-content" role="main" tabindex="-1"', $h, 1 );
		}
		return $h;
	}
}
