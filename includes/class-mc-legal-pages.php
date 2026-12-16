<?php
defined( 'ABSPATH' ) || exit;

// Rechtliche Seiten (Impressum, Datenschutz, AGB ...): ruhig und weiß, normale Schrift, kein rosa Lichtschein
class MC_Legal_Pages {

	const SLUGS = array( 'impressum', 'datenschutz', 'datenschutzerklaerung', 'agb', 'widerrufsbelehrung', 'versandarten', 'bezahlmoeglichkeiten', 'zahlungsarten', 'echtheit-von-bewertungen', 'cookie-richtlinie-eu' );

	public static function init(): void {
		add_filter( 'body_class', array( __CLASS__, 'body' ) );
		add_action( 'wp_head', array( __CLASS__, 'css' ), 30 );
	}

	public static function body( array $c ): array {
		if ( is_page( self::SLUGS ) ) {
			$c[] = 'mc-legal';
		}
		return $c;
	}

	public static function css(): void {
		if ( ! is_page( self::SLUGS ) ) {
			return;
		}
		echo '<style id="mc-legal-css">'
			. 'body.mc-legal .et_pb_section_0:before,body.mc-legal .et_pb_section:before{display:none!important}'
			. 'body.mc-legal #page-container,body.mc-legal #main-content,body.mc-legal .et_pb_section{background-color:#fff}'
			. 'body.mc-legal .entry-content,body.mc-legal .entry-content p,body.mc-legal .entry-content li,body.mc-legal .entry-content td,body.mc-legal .entry-content address,body.mc-legal .et_pb_text_inner,body.mc-legal .et_pb_text_inner p,body.mc-legal .et_pb_text_inner li{font-weight:400!important}'
			. 'body.mc-legal .entry-content strong,body.mc-legal .et_pb_text_inner strong,body.mc-legal .entry-content b{font-weight:700!important}'
			. '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}
