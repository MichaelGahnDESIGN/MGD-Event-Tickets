<?php
defined( 'ABSPATH' ) || exit;

// After-Work Sponsor Banner > Shortcode [mc_sponsor_aw]
class MC_Sponsor {

	public static function init(): void {
		add_shortcode( 'mc_sponsor_aw', array( __CLASS__, 'banner' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'css' ) );
	}

	public static function css(): void {
		wp_enqueue_style( 'mc-sponsor', MC_URL . 'assets/sponsor.css', array(), MC_VERSION );
	}

	public static function banner(): string {
		$o  = '<aside class="mc-sponsor" aria-label="' . esc_attr__( 'After-Work-Sponsor werden', 'multichannel' ) . '">';
		$o .= '<span class="mc-sponsor-tag">' . esc_html__( 'After-Work-Event', 'multichannel' ) . '</span>';
		$o .= '<h3>' . esc_html__( 'Deine Marke. Dein Auftritt. Unser After-Work-Event!', 'multichannel' ) . '</h3>';
		$o .= '<p>' . esc_html( sprintf( __( 'Du möchtest das After-Work-Event des %s als Sponsor unterstützen und dein Unternehmen in einem entspannten Networking-Umfeld präsentieren?', 'multichannel' ), MC_Event::name() ) ) . '</p>';
		$o .= '<p><strong>' . esc_html__( 'Dann werde After-Work-Sponsor und sei dabei!', 'multichannel' ) . '</strong></p>';
		$o .= '<p class="mc-sponsor-cta">👉 ' . esc_html__( 'Interesse? Sprich mich einfach an!', 'multichannel' ) . '</p>';
		$o .= '<a class="mc-sponsor-btn" href="' . esc_url( home_url( '/kontakt/' ) ) . '">' . esc_html__( 'Jetzt anfragen', 'multichannel' ) . '</a>';
		return $o . '</aside>';
	}
}
