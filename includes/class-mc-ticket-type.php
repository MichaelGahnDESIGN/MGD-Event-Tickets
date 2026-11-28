<?php
defined( 'ABSPATH' ) || exit;

// Produkttyp "Ticket" bei WooCommerce (Produktdaten > Typ). Nur Produkte vom Typ Ticket bekommen Teilnehmer, QR-Code, PDF.
// Normale Produkte (einfach, gruppiert, extern, variabel) bleiben ganz normale Produkte.
class MC_Ticket_Type {

	const TYPE = 'mc_ticket';

	public static function init(): void {
		// früh, bevor WooCommerce Produkte lädt
		add_filter( 'product_type_selector', array( __CLASS__, 'selector' ) );
		add_filter( 'woocommerce_product_class', array( __CLASS__, 'product_class' ), 10, 2 );
		add_filter( 'woocommerce_data_stores', array( __CLASS__, 'store' ) );
		add_filter( 'woocommerce_add_to_cart_handler', array( __CLASS__, 'handler' ) ); // wie ein einfaches Produkt in den Warenkorb
		add_action( 'woocommerce_mc_ticket_add_to_cart', 'woocommerce_simple_add_to_cart' );
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'tabs' ) );
		add_action( 'admin_footer', array( __CLASS__, 'admin_js' ) );
		add_action( 'init', array( __CLASS__, 'migrate_once' ), 40 );
	}

	// Ticket ganz oben in der Auswahl
	public static function selector( $types ) {
		return array_merge( array( self::TYPE => __( 'Ticket', 'multichannel' ) ), (array) $types );
	}

	public static function product_class( $class, $type ) {
		return self::TYPE === $type ? 'WC_Product_MC_Ticket' : $class;
	}

	public static function store( $stores ) {
		$stores['product-' . self::TYPE] = 'WC_Product_Data_Store_CPT';
		return $stores;
	}

	public static function handler( $h ) {
		return self::TYPE === $h ? 'simple' : $h;
	}

	// Tabs (Allgemein, Lager ...) wie beim einfachen Produkt
	public static function tabs( $tabs ) {
		foreach ( (array) $tabs as $k => $t ) {
			if ( isset( $t['class'] ) && is_array( $t['class'] ) && in_array( 'show_if_simple', $t['class'], true ) ) {
				$tabs[ $k ]['class'][] = 'show_if_' . self::TYPE;
			}
		}
		return $tabs;
	}

	// Felder wie beim einfachen Produkt zeigen, bei neuem Produkt gleich "Ticket" vorwählen (Standard)
	public static function admin_js(): void {
		$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $s || 'product' !== $s->id ) {
			return;
		}
		?>
		<script>
		jQuery(function($){
			$('.show_if_simple').addClass('show_if_mc_ticket');
			var sel=$('#product-type');
			if($('body').hasClass('post-new-php') && sel.val()==='simple'){ sel.val('mc_ticket'); } // neue Produkte = Ticket
			sel.trigger('change');
		});
		</script>
		<?php
	}

	// einmalig: alle vorhandenen einfachen Produkte werden Tickets (Standard bei der ersten Messe)
	public static function migrate_once(): void {
		if ( get_option( 'mc_ticket_type_v1' ) || ! function_exists( 'wc_get_products' ) ) {
			return;
		}
		$ids = (array) wc_get_products( array( 'type' => 'simple', 'status' => array( 'publish', 'draft', 'pending', 'private' ), 'limit' => -1, 'return' => 'ids' ) );
		foreach ( $ids as $id ) {
			wp_set_object_terms( (int) $id, self::TYPE, 'product_type' );
		}
		MC_Tickets::reset_ids();
		update_option( 'mc_ticket_type_v1', 1, false );
	}
}

// die Produktklasse gibt es erst, wenn WooCommerce da ist
add_action(
	'plugins_loaded',
	static function () {
		if ( class_exists( 'WC_Product_Simple' ) && ! class_exists( 'WC_Product_MC_Ticket' ) ) {
			class WC_Product_MC_Ticket extends WC_Product_Simple { // phpcs:ignore
				public function get_type() {
					return 'mc_ticket';
				}
			}
		}
	},
	30
);
