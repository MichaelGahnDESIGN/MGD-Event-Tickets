<?php
defined( 'ABSPATH' ) || exit;

// Cookie Banner (Complianz): Buttons gleichwertig, Links hell, Texte auf "Sie" (formal Übersetzung)
class MC_Cookie_Banner {

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'css' ), 100 );
		add_filter( 'load_textdomain_mofile', array( __CLASS__, 'formal' ), 10, 2 );
	}

	// Complianz Texte (Banner, Cookie-Richtlinie) auf "Sie": nimmt die offizielle de_DE_formal Übersetzung, wenn sie da ist
	public static function formal( $mofile, $domain ) {
		if ( 'complianz-gdpr' === $domain && false !== strpos( (string) $mofile, '-de_DE.mo' ) ) {
			$f = str_replace( '-de_DE.mo', '-de_DE_formal.mo', (string) $mofile );
			if ( file_exists( $f ) ) {
				return $f;
			}
		}
		return $mofile;
	}

	public static function css(): void {
		if ( is_admin() ) {
			return;
		}
		wp_enqueue_style( 'mc-cookie-banner', MC_URL . 'assets/cookie-banner.css', array(), (string) filemtime( MC_DIR . 'assets/cookie-banner.css' ) );
	}
}
