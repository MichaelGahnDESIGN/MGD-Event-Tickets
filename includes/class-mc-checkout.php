<?php
defined( 'ABSPATH' ) || exit;

// WC-Kasse - Wunsch "QR-Code aufs Namensschild" beim Bestellen abfragen
class MC_Checkout {

	public static function init(): void {
		MC_Meal::init(); // Verpflegung + Telefon optional
		// graues Platzhalter-Bild bei Artikeln ohne Bild weg - vorerst
		add_filter( 'woocommerce_placeholder_img', '__return_empty_string' );
		add_action( 'wp_head', array( __CLASS__, 'hide_placeholder_css' ) );
		// nur Unternehmer - Firma Pflicht + Haken
		add_filter( 'woocommerce_checkout_fields', array( __CLASS__, 'company_required' ), PHP_INT_MAX ); // ganz am Ende, sonst ändern andere Plugins (Germanized) wieder
		add_action( 'woocommerce_review_order_before_submit', array( __CLASS__, 'ticket_hint' ), 5 );
		add_action( 'woocommerce_review_order_before_submit', array( __CLASS__, 'b2b_box' ) );
		add_action( 'woocommerce_checkout_process', array( __CLASS__, 'validate' ) );
		add_action( 'woocommerce_gzd_run_legal_checkboxes', array( __CLASS__, 'merge_haendler' ) ); // Händler Haken steckt im Unternehmer Haken
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'error_js' ) );
		add_action( 'template_redirect', array( __CLASS__, 'empty_cart_redirect' ) ); // leerer Warenkorb > Ticket Seite
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'save' ), 10, 2 );
	}

	// Schalter aus den Einstellungen
	private static function b2b(): bool {
		return (bool) MC_DB::setting( 'b2b_only', 0 );
	}

	// Kasse/Warenkorb ohne Artikel > zur Ticket Seite (Danke-Seite, Bezahlen und Builder bleiben)
	public static function empty_cart_redirect(): void {
		if ( ! MC_DB::setting( 'empty_cart_redirect', 0 ) || is_admin() || wp_doing_ajax() || isset( $_GET['et_fb'] ) || ! function_exists( 'is_checkout' ) || ! WC()->cart ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		if ( ! ( is_checkout() || is_cart() ) || is_wc_endpoint_url( 'order-received' ) || is_wc_endpoint_url( 'order-pay' ) || ! WC()->cart->is_empty() ) {
			return;
		}
		$ziel = (string) MC_DB::setting( 'code_link_target', '/tickets/' );
		wp_safe_redirect( home_url( '' !== $ziel ? $ziel : '/tickets/' ) );
		exit;
	}

	// nur wenn Ticket im Warenkorb
	private static function has_ticket(): bool {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return false;
		}
		$ids = MC_Tickets::product_ids();
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( in_array( (int) $item['product_id'], $ids, true ) ) {
				return true;
			}
		}
		return false;
	}

	// leere Bild-Box weg, sonst bleibt Lücke
	public static function hide_placeholder_css(): void {
		echo '<style>.wc-gzd-cart-item-thumbnail:empty,.woocommerce-placeholder{display:none!important}</style>' . "\n";
	}

	// Firma Pflicht (nur mit Ticket im Warenkorb), alle Rechnungsfelder Pflicht außer Telefon
	public static function company_required( array $f ): array {
		if ( ! self::b2b() ) {
			return $f; // Verkauf an alle: WooCommerce-Standard
		}
		if ( self::has_ticket() && isset( $f['billing']['billing_company'] ) ) {
			$f['billing']['billing_company']['required'] = true;
		}
		if ( isset( $f['billing'] ) ) {
			foreach ( $f['billing'] as $k => $fld ) {
				if ( 'billing_phone' === $k ) {
					$f['billing'][ $k ]['required'] = false;
				} elseif ( 'billing_address_2' !== $k ) { // Adresszusatz bleibt freiwillig
					$f['billing'][ $k ]['required'] = true;
				}
			}
		}
		return $f;
	}

	// Hinweis richtiges Ticket - nach Produktkategorie (haendler-tickets / dienstleister-tickets)
	public static function ticket_hint(): void {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}
		$haendler = false;
		$dienst   = false;
		foreach ( WC()->cart->get_cart() as $item ) {
			$id       = (int) $item['product_id'];
			$haendler = $haendler || has_term( 'haendler-tickets', 'product_cat', $id );
			$dienst   = $dienst || has_term( 'dienstleister-tickets', 'product_cat', $id );
		}
		$hint = mc_edition( 'b2b_hint' ); // Texte nur in der privaten Ausgabe (edition.php)
		if ( ( ! $haendler && ! $dienst ) || ! is_array( $hint ) ) {
			return;
		}
		echo '<div class="mc-ticket-hint" style="border-left:4px solid var(--mc-primary-light,#e6007e);background:rgba(var(--mc-primary-rgb,230,0,126),.08);padding:12px 16px;margin:0 0 16px;border-radius:6px">';
		echo '<strong>' . esc_html( $hint['title'] ) . '</strong>';
		foreach ( $haendler ? (array) $hint['haendler'] : array() as $p ) {
			echo '<p style="margin:6px 0 0">' . esc_html( $p ) . '</p>';
		}
		if ( $dienst ) {
			echo '<p style="margin:6px 0 0">' . esc_html( $hint['dienst'] ) . '</p>';
		}
		echo '<p style="margin:6px 0 0">' . esc_html( $hint['unsicher'] ) . '</p></div>';
	}

	// Kasse: bei Fehlern zum obersten Fehler scrollen + rot umrahmen, AGB Haken neben den Unternehmer Haken
	public static function error_js(): void {
		if ( function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url() ) {
			wp_enqueue_style( 'mc-checkout-err', MC_URL . 'assets/checkout-fehler.css', array(), MC_VERSION );
			wp_enqueue_script( 'mc-checkout-err', MC_URL . 'assets/checkout-fehler.js', array( 'jquery', 'wc-checkout' ), MC_VERSION, true );
		}
	}

	// Germanized Haken "Händler" aus: der Text steht jetzt im Unternehmer Haken (nur 2 Haken in der Kasse)
	public static function merge_haendler( $manager ): void {
		if ( ! self::b2b() ) {
			return;
		}
		if ( is_object( $manager ) && method_exists( $manager, 'get_checkbox' ) ) {
			$cb = $manager->get_checkbox( 'haendler' );
			if ( $cb && method_exists( $cb, 'set_is_enabled' ) ) {
				$cb->set_is_enabled( false );
			}
		}
	}

	// Händler Ticket im Warenkorb?
	private static function has_haendler(): bool {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return false;
		}
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( has_term( 'haendler-tickets', 'product_cat', (int) $item['product_id'] ) ) {
				return true;
			}
		}
		return false;
	}

	// Haken Unternehmer direkt über Bestell-Button
	public static function b2b_box(): void {
		if ( ! self::b2b() || ! self::has_ticket() ) {
			return;
		}
		echo '<p class="form-row validate-required" id="mc_b2b_field"><label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox"><input type="checkbox" class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" name="mc_b2b" value="1"> <span>' . esc_html( MC_Event::t( __( 'Ich bestelle als Unternehmer im Sinne von § 14 BGB (gewerblich oder selbständig beruflich). Tickets für den {event} gibt es nur für Unternehmer.', 'multichannel' ) ) . ( self::has_haendler() ? ' ' . __( 'Außerdem bestätige ich, dass mein Unternehmen ausschließlich im Warenhandel bzw. in der Herstellung und im Vertrieb von Waren tätig ist und keine gewerblichen Dienstleistungen für andere Unternehmen anbietet. Ich habe die Bedingungen zur Ticketberechtigung gelesen und verstanden.', 'multichannel' ) : '' ) ) . '&nbsp;<abbr class="required" title="' . esc_attr__( 'erforderlich', 'multichannel' ) . '">*</abbr></span></label></p>';
	}

	public static function validate(): void {
		// phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce prüft den Nonce der Kasse selbst
		if ( self::b2b() && self::has_ticket() && empty( $_POST['mc_b2b'] ) ) {
			wc_add_notice( __( 'Tickets gibt es nur für Unternehmer. Bitte bestätige, dass du als Unternehmer bestellst.', 'multichannel' ), 'error', array( 'id' => 'mc_b2b' ) );
		}
	}

	// in der Bestellung speichern
	public static function save( $order, $data ): void {
		// Bestätigung merken (Nachweis)
		// phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce prüft den Nonce der Kasse selbst
		if ( ! empty( $_POST['mc_b2b'] ) ) {
			$order->update_meta_data( '_mc_b2b_confirmed', gmdate( 'c' ) );
			if ( self::has_haendler() ) {
				$order->update_meta_data( '_mc_haendler_confirmed', gmdate( 'c' ) ); // Nachweis Händler Bestätigung (früher Germanized Haken)
			}
		}
	}
}
