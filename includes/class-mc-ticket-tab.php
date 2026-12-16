<?php
defined( 'ABSPATH' ) || exit;

// Lasche "Ticket kaufen" am rechten Rand, mittig, auf jeder Seite (nicht im Builder, nicht in Kasse/Warenkorb)
class MC_Ticket_Tab {

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'css' ) );
		add_action( 'wp_footer', array( __CLASS__, 'out' ), 5 );
	}

	// nur zeigen wenn es Sinn macht
	private static function show(): bool {
		if ( is_admin() || is_feed() || is_embed() || is_404() ) {
			return false;
		}
		if ( function_exists( 'et_core_is_fb_enabled' ) && et_core_is_fb_enabled() ) {
			return false;
		}
		if ( isset( $_GET['et_fb'] ) || get_query_var( 'mc_scanner', '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return false;
		}
		if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ) ) { // beim Kaufen nicht ablenken
			return false;
		}
		return true;
	}

	public static function url(): string {
		return (string) apply_filters( 'mc_ticket_tab_url', home_url( '/tickets/' ) );
	}

	public static function css(): void {
		if ( self::show() ) {
			wp_enqueue_style( 'mc-ticket-tab', MC_URL . 'assets/ticket-tab.css', array(), (string) filemtime( MC_DIR . 'assets/ticket-tab.css' ) );
		}
	}

	public static function out(): void {
		if ( ! self::show() ) {
			return;
		}
		// Symbol zuletzt im Code, weil die Lasche gedreht ist (steht dann oben)
		$ico = '<svg class="mc-tix-ico" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 9a2 2 0 0 0 0 6v3a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1v-3a2 2 0 0 1 0-6V6a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1z"/><path d="M14 5v2M14 11v2M14 17v2"/></svg>';
		echo '<a class="mc-tix-tab" href="' . esc_url( self::url() ) . '"><span class="mc-tix-t">' . esc_html__( 'Ticket kaufen', 'multichannel' ) . '</span>' . $ico . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}
