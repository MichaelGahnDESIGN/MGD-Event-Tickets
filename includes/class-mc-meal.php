<?php
defined( 'ABSPATH' ) || exit;

// Kasse: Verpflegung je Ticket (Veggie / Fleisch) + Telefon freiwillig
class MC_Meal {

	public static function init(): void {
		add_action( 'woocommerce_before_order_notes', array( __CLASS__, 'cards' ) ); // Karten pro Ticket bei Zusätzliche Informationen
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'woocommerce_checkout_process', array( __CLASS__, 'validate' ) );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'save' ), 10, 2 );
		add_filter( 'woocommerce_billing_fields', array( __CLASS__, 'phone_optional' ), PHP_INT_MAX );
		add_filter( 'woocommerce_billing_fields', array( __CLASS__, 'mail_label' ), PHP_INT_MAX ); // Rechnungs-Mail Label
		add_filter( 'woocommerce_form_field_args', array( __CLASS__, 'phone_args' ), PHP_INT_MAX, 3 ); // letzte Absicherung beim Zeichnen
		add_filter( 'woocommerce_form_field', array( __CLASS__, 'phone_html' ), PHP_INT_MAX, 4 ); // Stern weg, "(optional)" hin
		add_filter( 'woocommerce_get_country_locale_default', array( __CLASS__, 'locale_phone' ), PHP_INT_MAX ); // Länderdaten für address-i18n.js (setzt sonst den Stern wieder)
		add_filter( 'woocommerce_get_country_locale', array( __CLASS__, 'locale_all' ), PHP_INT_MAX );
		add_filter( 'option_woocommerce_checkout_phone_field', static function () { return 'optional'; } ); // WooCommerce Einstellung
	}

	// Telefon = freiwillig (auch gegen Germanized, daher spät)
	public static function phone_optional( array $f ): array {
		if ( isset( $f['billing_phone'] ) ) {
			$f['billing_phone']['required'] = false;
		}
		return $f;
	}

	// Label Rechnungs-E-Mail
	public static function mail_label( array $f ): array {
		if ( isset( $f['billing_email'] ) ) {
			$f['billing_email']['label'] = __( 'E-Mail-Adresse für den Rechnungsempfang', 'multichannel' );
		}
		return $f;
	}

	// Länderdaten: Telefon nie Pflicht
	public static function locale_phone( $l ) {
		if ( is_array( $l ) && isset( $l['phone'] ) && is_array( $l['phone'] ) ) {
			$l['phone']['required'] = false;
		}
		return $l;
	}

	public static function locale_all( $all ) {
		if ( ! is_array( $all ) ) {
			return $all;
		}
		foreach ( $all as $cc => $l ) {
			$all[ $cc ] = self::locale_phone( $l );
		}
		return $all;
	}

	// fertiges HTML vom Telefon Feld: Pflicht-Stern raus
	public static function phone_html( $field, $key, $args, $value ) {
		if ( 'billing_phone' !== $key || ! is_string( $field ) ) {
			return $field;
		}
		$field = preg_replace( '/<span class="required"[^>]*>\*<\/span>/', '<span class="optional">(optional)</span>', $field );
		return str_replace( 'validate-required', '', $field );
	}

	// Telefon Feld: nicht als Pflicht zeichnen
	public static function phone_args( $args, $key, $value ) {
		if ( 'billing_phone' === $key && is_array( $args ) ) {
			$args['required'] = false;
			if ( ! empty( $args['class'] ) && is_array( $args['class'] ) ) {
				$args['class'] = array_values( array_diff( $args['class'], array( 'validate-required' ) ) );
			}
			if ( isset( $args['input_class'] ) && is_array( $args['input_class'] ) ) {
				$args['input_class'] = array_values( array_diff( $args['input_class'], array( 'validate-required' ) ) );
			}
		}
		return $args;
	}

	// ein Eintrag je Ticket im Warenkorb: array( Nummer => Produktname )
	public static function units(): array {
		$out = array();
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return $out;
		}
		$ids = MC_Tickets::product_ids();
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( ! in_array( (int) $item['product_id'], $ids, true ) ) {
				continue;
			}
			for ( $i = 0; $i < (int) $item['quantity']; $i++ ) {
				$out[] = get_the_title( (int) $item['product_id'] );
			}
		}
		return $out;
	}

	// JS: Name/Firma aus den Rechnungsdaten vorbefüllen
	public static function assets(): void {
		if ( function_exists( 'is_checkout' ) && is_checkout() && ! is_order_received_page() ) {
			wp_enqueue_script( 'mc-ticket-cards', MC_URL . 'assets/ticket-cards.js', array(), MC_VERSION, true );
		}
	}

	// gepostete Karten (gesäubert): array( n => array( name, company, email, phone, meal, qr_mode, qr_url, ok ) )
	private static function posted_cards(): array {
		// phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput -- Kasse prüft Nonce, unten gesäubert
		$raw = isset( $_POST['mc_tk'] ) && is_array( $_POST['mc_tk'] ) ? wp_unslash( $_POST['mc_tk'] ) : array();
		$out = array();
		foreach ( self::units() as $n => $title ) {
			$r    = isset( $raw[ $n ] ) && is_array( $raw[ $n ] ) ? array_map( static function ( $v ) { return is_scalar( $v ) ? (string) $v : ''; }, $raw[ $n ] ) : array(); // nur Text
			$meal = sanitize_key( $r['meal'] ?? '' );
			$mode = sanitize_key( $r['qr_mode'] ?? 'none' );
			$mode = in_array( $mode, array( 'url', 'vcard' ), true ) ? $mode : 'none';
			$out[ $n ] = array(
				'name'    => sanitize_text_field( $r['name'] ?? '' ),
				'company' => sanitize_text_field( $r['company'] ?? '' ),
				'email'   => sanitize_email( $r['email'] ?? '' ),
				'info_ok' => ! empty( $r['info_ok'] ),
				'phone'   => sanitize_text_field( $r['phone'] ?? '' ),
				'meal'    => isset( MC_Tickets::meals()[ $meal ] ) ? $meal : '',
				'qr_mode' => $mode,
				'qr_url'  => 'none' === $mode ? '' : esc_url_raw( trim( (string) ( $r['qr_url'] ?? '' ) ), array( 'http', 'https' ) ),
				'ok'      => 'url' === $mode ? ! empty( $r['url_ok'] ) : ( 'vcard' === $mode && ! empty( $r['vcard_ok'] ) ),
			);
		}
		return $out;
	}

	// eine Karte je Ticket: Teilnehmer, Verpflegung, QR-Code auf dem Namensschild
	public static function cards(): void {
		$units = self::units();
		if ( ! $units ) {
			return;
		}
		$post = self::posted_cards();
		echo '<div id="mc-ck-cards"><h3>' . esc_html__( 'Teilnehmer und Verpflegung', 'multichannel' ) . '</h3><p class="mc-ck-hint">' . esc_html__( 'Trage für jedes Ticket die Person ein, die teilnimmt. Du kannst Tickets auch für deine Mitarbeiter kaufen. Bitte prüfe alle Angaben sorgfältig. Nach der Bestellung sind Änderungen an ausgefüllten Tickets nur auf Anfrage möglich.', 'multichannel' ) . '</p>';
		foreach ( $units as $n => $title ) {
			$v = $post[ $n ] ?? array();
			$k = 'mc_tk[' . (int) $n . ']';
			echo '<fieldset class="mc-ck-card"><legend>' . esc_html( sprintf( /* translators: 1: Nummer, 2: Produkt */ __( 'Ticket %1$d: %2$s', 'multichannel' ), $n + 1, $title ) ) . '</legend><div class="mc-ck-grid">';
			echo '<label>' . esc_html__( 'Name', 'multichannel' ) . ' <abbr class="required">*</abbr><input type="text" name="' . esc_attr( $k ) . '[name]" value="' . esc_attr( $v['name'] ?? '' ) . '" autocomplete="off" data-mc-name="' . (int) $n . '"></label>';
			echo '<label>' . esc_html__( 'Firma', 'multichannel' ) . ' <abbr class="required">*</abbr><input type="text" name="' . esc_attr( $k ) . '[company]" value="' . esc_attr( $v['company'] ?? '' ) . '" autocomplete="off" data-mc-company></label>';
			echo '<label class="mc-ck-wide">' . esc_html__( 'E-Mail-Adresse des Teilnehmers', 'multichannel' ) . ' <abbr class="required">*</abbr><input type="email" name="' . esc_attr( $k ) . '[email]" value="' . esc_attr( $v['email'] ?? '' ) . '" autocomplete="off"><span class="mc-ck-info"><input type="checkbox" name="' . esc_attr( $k ) . '[info_ok]" value="1"' . checked( ! empty( $v['info_ok'] ), true, false ) . '> ' . esc_html__( 'An diese Adresse dürfen wichtige Infos zur Veranstaltung gesendet werden (die teilnehmende Person ist hier direkt erreichbar).', 'multichannel' ) . '</span></label>';
			// Telefon + Website: nur sichtbar wenn gebraucht (checkout.js schiebt sie in die Box)
			echo '<label class="mc-ck-opt">' . esc_html__( 'Telefon (freiwillig)', 'multichannel' ) . '<input type="tel" name="' . esc_attr( $k ) . '[phone]" value="' . esc_attr( $v['phone'] ?? '' ) . '" autocomplete="off"></label>';
			echo '<label class="mc-ck-opt">' . esc_html__( 'Website', 'multichannel' ) . ' <abbr class="required mc-ck-star">*</abbr><input type="url" placeholder="https://" name="' . esc_attr( $k ) . '[qr_url]" value="' . esc_attr( $v['qr_url'] ?? '' ) . '" autocomplete="off"></label>';
			echo '</div><div class="mc-ck-meal"><span>' . esc_html__( 'Verpflegung', 'multichannel' ) . ' <abbr class="required">*</abbr></span>';
			foreach ( MC_Tickets::meals() as $key => $label ) {
				echo '<label class="mc-meal-opt"><input type="radio" name="' . esc_attr( $k ) . '[meal]" value="' . esc_attr( $key ) . '"' . checked( $v['meal'] ?? '', $key, false ) . '> <b>' . esc_html( $label ) . '</b></label>';
			}
			$mode = $v['qr_mode'] ?? 'none';
			echo '</div><div class="mc-ck-qr"><label>' . esc_html__( 'QR-Code auf dem Namensschild', 'multichannel' ) . '<select name="' . esc_attr( $k ) . '[qr_mode]">';
			foreach ( array( 'none' => __( 'Kein QR-Code', 'multichannel' ), 'url' => __( 'Link zu meiner Website', 'multichannel' ), 'vcard' => __( 'Meine Kontaktkarte (vCard)', 'multichannel' ) ) as $mk => $ml ) {
				echo '<option value="' . esc_attr( $mk ) . '"' . selected( $mode, $mk, false ) . '>' . esc_html( $ml ) . '</option>';
			}
			echo '</select></label>';
			echo MC_Vcard_Box::box( $k . '[url_ok]', 'url' === $mode && ! empty( $v['ok'] ), 'ticket', 'url' ); // phpcs:ignore WordPress.Security.EscapeOutput -- eigenes HTML
			echo MC_Vcard_Box::box( $k . '[vcard_ok]', 'vcard' === $mode && ! empty( $v['ok'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- eigenes HTML
			echo '</div></fieldset>';
		}
		echo '</div>';
	}

	// Pflicht je Ticket: Name, Firma, Verpflegung; QR nur mit Zustimmung
	public static function validate(): void {
		foreach ( self::posted_cards() as $n => $c ) {
			$nr   = $n + 1;
			$errs = array(); // Text => Feldname (für Scrollen + roten Rahmen)
			$k    = 'mc_tk[' . $n . ']';
			if ( '' === $c['name'] ) {
				$errs[] = array( __( 'Bitte trage bei Ticket %d den Namen ein.', 'multichannel' ), $k . '[name]' );
			}
			if ( '' === $c['company'] ) {
				$errs[] = array( __( 'Bitte trage bei Ticket %d die Firma ein.', 'multichannel' ), $k . '[company]' );
			}
			if ( '' === $c['meal'] ) {
				$errs[] = array( __( 'Bitte wähle bei Ticket %d Veggie oder Fleisch.', 'multichannel' ), $k . '[meal]' );
			}
			// phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput -- Kasse prüft Nonce
			if ( '' === $c['email'] ) {
				$errs[] = array( empty( $_POST['mc_tk'][ $n ]['email'] ) ? __( 'Bitte trage bei Ticket %d die E-Mail-Adresse des Teilnehmers ein.', 'multichannel' ) : __( 'Die E-Mail-Adresse des Teilnehmers bei Ticket %d sieht nicht richtig aus.', 'multichannel' ), $k . '[email]' );
			}
			// QR-Code: Regeln wie in Mein Konto (Link = gültige Website, Kontaktkarte = Name + E-Mail, Kein QR = keine Abfrage)
			$qe = MC_Vcard_Box::qr_error( $c['qr_mode'], $c['qr_url'], $c['name'], $c['email'] );
			if ( 'url_lang' === $qe ) {
				$errs[] = array( __( 'Der Link bei Ticket %d ist zu lang für den QR-Code (höchstens 100 Zeichen).', 'multichannel' ), $k . '[qr_url]' );
			} elseif ( 'url' === $qe ) {
				$errs[] = array( __( 'Bitte trage bei Ticket %d eine gültige Website ein (mit https://) oder wähle „Kein QR-Code".', 'multichannel' ), $k . '[qr_url]' );
			} elseif ( 'vcard' === $qe ) {
				$errs[] = array( __( 'Für die Kontaktkarte braucht Ticket %d Name und E-Mail-Adresse.', 'multichannel' ), $k . ( '' === $c['name'] ? '[name]' : '[email]' ) );
			}
			if ( 'none' !== $c['qr_mode'] && ! $c['ok'] ) {
				$errs[] = array( __( 'Bitte stimme bei Ticket %d der Speicherung für den QR-Code zu (Haken im Rahmen) oder wähle „Kein QR-Code".', 'multichannel' ), $k . ( 'url' === $c['qr_mode'] ? '[url_ok]' : '[vcard_ok]' ) );
			}
			foreach ( $errs as $e ) {
				wc_add_notice( sprintf( $e[0], $nr ), 'error', array( 'id' => $e[1] ) );
			}
		}
	}

	// in der Bestellung merken
	public static function save( $order, $data ): void {
		$cards = self::posted_cards();
		if ( ! $cards ) {
			return;
		}
		$order->update_meta_data( '_mc_attendees', array_values( $cards ) );
		$order->update_meta_data( '_mc_meals', array_values( wp_list_pluck( $cards, 'meal' ) ) );
	}
}
