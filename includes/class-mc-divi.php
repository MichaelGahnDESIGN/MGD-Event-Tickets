<?php
defined( 'ABSPATH' ) || exit;

// Divi 5: Modul "Messe-Liste". Zeigt die Listen des Messe-Plugins (Logo-Raster, Speaker, Programm, Agenda) als Divi-Modul.
// Die Inhalte und alle Einstellungen kommen weiter aus dem Plugin, das Modul ruft nur dieselben Funktionen auf wie die Shortcodes.
class MC_Divi {

	const TYPEN = array( 'partner', 'speaker', 'programm', 'agenda' );

	public static function init(): void {
		add_action( 'divi_module_library_modules_dependency_tree', array( __CLASS__, 'tree' ) );
		add_action( 'divi_visual_builder_assets_before_enqueue_scripts', array( __CLASS__, 'vb_assets' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'vb_css' ), 31 );
	}

	// Modul bei Divi anmelden (nur wenn Divi 5 da ist)
	public static function tree( $tree ): void {
		if ( ! interface_exists( 'ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface' ) ) {
			return;
		}
		require_once MC_DIR . 'includes/divi/class-mc-divi-messe-liste.php';
		$tree->add_dependency( new \MGD\Messe\Divi\MesseListe() );
	}

	// Editor-Skript nur im Visual Builder laden
	public static function vb_assets(): void {
		if ( ! ( function_exists( 'et_builder_d5_enabled' ) && et_builder_d5_enabled() && function_exists( 'et_core_is_fb_enabled' ) && et_core_is_fb_enabled() ) ) {
			return;
		}
		\ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
			array(
				'name'    => 'mgd-messe-liste-vb-script',
				'version' => MC_VERSION,
				'script'  => array(
					'src'                => MC_URL . 'assets/divi/messe-liste-vb.js',
					'deps'               => array( 'divi-module-library', 'divi-vendor-wp-hooks' ),
					'enqueue_top_window' => false,
					'enqueue_app_window' => true,
				),
			)
		);
	}

	// gleiche Schrift-Regel im Editor
	public static function vb_css(): void {
		if ( MC_Builder_Styles::in_builder() ) {
			wp_enqueue_style( 'mc-divi-messe-liste', MC_URL . 'assets/divi/messe-liste.css', array(), (string) filemtime( MC_DIR . 'assets/divi/messe-liste.css' ) );
		}
	}

	// Vorschau im Editor: fertiges HTML der Liste (nur für Konten, die Seiten bearbeiten dürfen)
	public static function rest(): void {
		register_rest_route(
			'mgd/v1',
			'/messe-liste',
			array(
				'methods'             => 'GET',
				'permission_callback' => static fn() => current_user_can( 'edit_posts' ),
				'callback'            => static function ( \WP_REST_Request $r ) {
					MC_Builder_Help::force( true ); // Vorschau im Builder auch markieren
					$h = self::liste_html( (array) $r->get_params() );
					MC_Builder_Help::force( false );
					return array( 'html' => $h );
				},
			)
		);
	}

	// aus den Modul-Einstellungen den passenden Shortcode bauen und ausführen (gleiche Funktionen wie auf den Seiten)
	public static function liste_html( array $o ): string {
		$typ = isset( $o['typ'] ) && in_array( $o['typ'], self::TYPEN, true ) ? (string) $o['typ'] : 'partner';
		switch ( $typ ) {
			case 'speaker':
				$leer = isset( $o['leer'] ) ? sanitize_text_field( (string) $o['leer'] ) : '';
				$sc   = '[mc_profile_liste kind="speaker"' . ( '' !== $leer ? ' leer="' . esc_attr( $leer ) . '"' : '' ) . ']';
				break;
			case 'programm':
				$sc = '[mc_programm layout="' . ( isset( $o['layout'] ) && 'list' === $o['layout'] ? 'list' : 'tabs' ) . '"]';
				break;
			case 'agenda':
				$sc = '[mc_agenda]';
				break;
			default:
				$kinds = array_keys( MC_Partners::kinds() );
				$kind  = isset( $o['kind'] ) && in_array( $o['kind'], $kinds, true ) ? (string) $o['kind'] : 'exhibitor';
				$cols  = isset( $o['columns'] ) ? max( 1, min( 6, (int) $o['columns'] ) ) : 6;
				$year  = isset( $o['year'] ) ? absint( $o['year'] ) : 0;
				$sc    = '[mc_partner kind="' . $kind . '" columns="' . $cols . '"' . ( $year ? ' year="' . $year . '"' : '' ) . ']';
		}
		return do_shortcode( $sc );
	}
}
