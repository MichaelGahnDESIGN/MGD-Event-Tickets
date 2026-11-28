<?php
defined( 'ABSPATH' ) || exit;

// Footer Helfer: [mc_menu id="61"] gibt ein WP-Menü als einfache Liste aus (kein Hamburger wie beim Divi Menü-Modul)
// CSS dazu > assets/footer.css
class MC_Footer {

	public static function init(): void {
		add_shortcode( 'mc_menu', array( __CLASS__, 'menu' ) );
		if ( mc_site_tweaks() ) { // Footer-Optik nur mit Website-Anpassungen
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
		}
	}

	public static function assets(): void {
		wp_enqueue_style( 'mc-footer', MC_URL . 'assets/footer.css', array(), MC_VERSION );
	}

	public static function menu( $atts ): string {
		$a    = shortcode_atts( array( 'id' => 0, 'class' => '' ), $atts, 'mc_menu' );
		$menu = wp_get_nav_menu_object( absint( $a['id'] ) );
		if ( ! $menu ) {
			return '';
		}
		$html = wp_nav_menu(
			array(
				'menu'        => $menu,
				'container'   => false,
				'menu_class'  => 'mc-fmenu ' . sanitize_html_class( (string) $a['class'] ),
				'fallback_cb' => '__return_empty_string',
				'echo'        => false,
				'depth'       => 1,
			)
		);
		return '<nav class="mc-fnav" aria-label="' . esc_attr( $menu->name ) . '">' . $html . '</nav>';
	}
}
