<?php
defined( 'ABSPATH' ) || exit;

// Kleine Härtung (Scan 25.11./26.11.): Nutzerliste per REST nicht öffentlich, Referrer-Policy, HSTS
class MC_Hardening {

	public static function init(): void {
		add_filter( 'rest_endpoints', array( __CLASS__, 'rest_users' ) );
		add_filter( 'wp_headers', array( __CLASS__, 'headers' ) );
	}

	// /wp/v2/users nur für eingeloggte mit Recht, sonst weg (sonst sieht jeder die Autoren-Namen)
	public static function rest_users( $endpoints ) {
		if ( ! current_user_can( 'list_users' ) ) {
			foreach ( array_keys( (array) $endpoints ) as $route ) {
				if ( 0 === strpos( (string) $route, '/wp/v2/users' ) && 0 !== strpos( (string) $route, '/wp/v2/users/me' ) ) {
					unset( $endpoints[ $route ] );
				}
			}
		}
		return $endpoints;
	}

	// Referrer-Policy sparsam, HSTS nur über https (1 Jahr, ohne Unterdomains)
	public static function headers( $h ) {
		$h['Referrer-Policy'] = 'strict-origin-when-cross-origin';
		if ( is_ssl() && mc_site_tweaks() ) { // HSTS nicht jeder Seite aufzwingen
			$h['Strict-Transport-Security'] = 'max-age=31536000';
		}
		return $h;
	}
}
