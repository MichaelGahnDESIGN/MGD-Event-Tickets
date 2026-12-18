<?php
defined( 'ABSPATH' ) || exit;

/* Datenschutz - Personensuche, Auskunft Art. 15, Anonymisieren, Einwilligungen, WP Exporter/Eraser, Textvorschlag */
class MC_Privacy {

	public static function init(): void {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
		add_action( 'admin_init', array( __CLASS__, 'policy_text' ) );
		add_action( 'mc_daily', array( __CLASS__, 'daily' ) );
	}

	// E-Mail nur als Hash
	public static function hash( string $email ): string {
		$k = (string) get_option( 'mc_hash_key', '' );
		if ( '' === $k ) {
			$k = wp_generate_password( 64, true, true );
			add_option( 'mc_hash_key', $k, '', false );
		}
		return hash_hmac( 'sha256', strtolower( trim( $email ) ), $k );
	}

	// Einwilligungen
	public static function consent( string $email, string $purpose, bool $given ): void {
		global $wpdb;
		if ( ! is_email( $email ) ) {
			return;
		}
		$t    = MC_DB::t( 'consents' );
		$h    = self::hash( $email );
		$open = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE email_hash = %s AND purpose = %s AND withdrawn_at IS NULL ORDER BY id DESC LIMIT 1", $h, $purpose ) ); // phpcs:ignore WordPress.DB
		if ( $given && ! $open ) {
			$wpdb->insert( $t, array( 'email_hash' => $h, 'purpose' => $purpose, 'text_version' => 'v1', 'given_at' => MC_DB::now() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		} elseif ( ! $given && $open ) {
			$wpdb->update( $t, array( 'withdrawn_at' => MC_DB::now() ), array( 'id' => $open ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	}

	// Person finden, Tickets + WC-Bestellungen
	public static function find( string $email ): array {
		global $wpdb;
		$email   = strtolower( trim( $email ) );
		$tickets = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . MC_DB::t( 'tickets' ) . ' WHERE attendee_email = %s ORDER BY id', $email ), ARRAY_A ); // phpcs:ignore WordPress.DB
		$orders  = function_exists( 'wc_get_orders' ) ? wc_get_orders( array( 'billing_email' => $email, 'limit' => 200, 'return' => 'objects' ) ) : array();
		foreach ( $orders as $o ) {
			foreach ( MC_Tickets::for_order( $o->get_id() ) as $t ) {
				$tickets[ 'o' . $t['id'] ] = $t; // Tickets aus Bestellungen der Person
			}
		}
		$tickets = array_values( array_unique( $tickets, SORT_REGULAR ) );
		$cons    = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT purpose, text_version, given_at, withdrawn_at FROM ' . MC_DB::t( 'consents' ) . ' WHERE email_hash = %s ORDER BY id', self::hash( $email ) ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return array( 'email' => $email, 'tickets' => $tickets, 'orders' => $orders, 'consents' => $cons );
	}

	// Ticket gehört der Person? eigene Mail oder Käufer = Teilnehmer
	public static function is_own( array $t, array $orders, string $email ): bool {
		if ( strtolower( (string) $t['attendee_email'] ) === strtolower( $email ) ) {
			return true;
		}
		foreach ( $orders as $o ) {
			if ( (int) $t['order_id'] === $o->get_id() && strtolower( trim( $o->get_billing_first_name() . ' ' . $o->get_billing_last_name() ) ) === strtolower( trim( (string) $t['attendee_name'] ) ) ) {
				return true;
			}
		}
		return false;
	}

	// Auskunft als Array, ohne Ticket-Codes
	public static function dossier( string $email, bool $authority = false ): array {
		global $wpdb;
		$d    = self::find( $email );
		$out  = array(
			'erstellt'      => MC_DB::now(),
			'person_email'  => $d['email'],
			'verantwortlich' => (string) MC_DB::setting( 'seller_name', get_bloginfo( 'name' ) ),
			'bestellungen'  => array(),
			'tickets'       => array(),
			'einwilligungen' => $d['consents'],
			'check_ins'     => array(),
			'warteliste'    => array(),
		);
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT product_id, name, qty, status, created_at FROM ' . MC_DB::t( 'waitlist' ) . ' WHERE email = %s', $d['email'] ), ARRAY_A ) as $w ) { // phpcs:ignore WordPress.DB
			$out['warteliste'][] = array( 'ticket' => get_the_title( (int) $w['product_id'] ), 'name' => $w['name'], 'anzahl' => (int) $w['qty'], 'status' => $w['status'], 'seit' => $w['created_at'] );
		}
		foreach ( $d['orders'] as $o ) {
			$items = array();
			foreach ( $o->get_items() as $i ) {
				$items[] = $i->get_quantity() . 'x ' . $i->get_name();
			}
			$out['bestellungen'][] = array(
				'nummer'  => $o->get_order_number(),
				'datum'   => $o->get_date_created() ? $o->get_date_created()->date( 'Y-m-d H:i' ) : '',
				'status'  => wc_get_order_status_name( $o->get_status() ),
				'name'    => trim( $o->get_billing_first_name() . ' ' . $o->get_billing_last_name() ),
				'firma'   => $o->get_billing_company(),
				'adresse' => trim( $o->get_billing_address_1() . ', ' . $o->get_billing_postcode() . ' ' . $o->get_billing_city() . ', ' . $o->get_billing_country() ),
				'telefon' => $o->get_billing_phone(),
				'summe'   => $o->get_total(),
				'zahlart' => $o->get_payment_method_title(),
				'artikel' => $items,
			);
		}
		foreach ( $d['tickets'] as $t ) {
			if ( ! self::is_own( $t, $d['orders'], $d['email'] ) ) {
				// Kollegen aus Bestellung, nur Nötigstes ohne Kontaktdaten
				$out['tickets'][] = array( 'ticket_nr' => (int) $t['id'], 'bestellung' => (int) $t['order_id'], 'produkt' => get_the_title( (int) $t['product_id'] ), 'hinweis' => 'Ticket für eine andere Person, deren Daten hier nicht ausgegeben werden.' );
				continue;
			}
			$out['tickets'][] = array(
				'ticket_nr'        => (int) $t['id'],
				'bestellung'       => (int) $t['order_id'],
				'produkt'          => get_the_title( (int) $t['product_id'] ),
				'name'             => $t['attendee_name'],
				'firma'            => $t['attendee_company'],
				'email'            => $t['attendee_email'],
				'telefon'          => $t['attendee_phone'],
				'qr_wunsch'        => $t['qr_mode'],
				'qr_link'          => $t['qr_url'],
				'status'           => $t['status'],
				'eingecheckt'      => $t['checked_in_at'],
				'badge_gedruckt'   => $t['badge_printed_at'],
				'anonymisiert_am'  => $t['anonymized_at'],
			);
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT result, scanned_at FROM ' . MC_DB::t( 'checkins' ) . ' WHERE ticket_id = %d ORDER BY id', (int) $t['id'] ), ARRAY_A ) as $c ) { // phpcs:ignore WordPress.DB
				$out['check_ins'][] = array( 'ticket_nr' => (int) $t['id'], 'ergebnis' => $c['result'], 'zeit' => $c['scanned_at'] );
			}
		}
		if ( $authority ) {
			// Behörden-Export, dazu wer wann exportiert hat
			$out['export_protokoll'] = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT a.created_at AS zeit, a.action AS aktion, u.display_name AS konto FROM ' . MC_DB::t( 'audit_log' ) . " a LEFT JOIN {$wpdb->users} u ON u.ID = a.user_id WHERE a.subject = %s ORDER BY a.id", self::hash( $email ) ), ARRAY_A ); // phpcs:ignore WordPress.DB
		}
		return $out;
	}

	// Teilnehmerdaten anonymisieren, Zahlen + Check-in bleiben. Rückgabe Anzahl
	public static function anonymize( array $ticket_ids ): int {
		global $wpdb;
		$n      = 0;
		$orders = array(); // Bestellung > Daten vor dem Leeren, für die Kopien an der Bestellung
		foreach ( array_map( 'absint', $ticket_ids ) as $id ) {
			$old = $wpdb->get_row( $wpdb->prepare( 'SELECT order_id, attendee_name, attendee_company, attendee_email FROM ' . MC_DB::t( 'tickets' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
			if ( $old && (int) $old['order_id'] ) {
				$orders[ (int) $old['order_id'] ][] = $old;
			}
			$r = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				MC_DB::t( 'tickets' ),
				array(
					'attendee_name'    => '',
					'attendee_company' => '',
					'attendee_email'   => '',
					'attendee_phone'   => '',
					'qr_mode'          => 'none',
					'qr_url'           => '',
					'anonymized_at'    => MC_DB::now(),
				),
				array( 'id' => $id )
			);
			$n += (int) $r;
		}
		foreach ( $orders as $oid => $people ) {
			self::scrub_order( $oid, $people );
		}
		return $n;
	}

	private static function norm( $v ): string {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( trim( (string) $v ) ) : strtolower( trim( (string) $v ) );
	}

	// gleiche Person? Mail, ohne Mail Name + Firma
	private static function same( array $card, array $person ): bool {
		$a = self::norm( $card['email'] ?? '' );
		$b = self::norm( $person['attendee_email'] ?? '' );
		if ( '' !== $a && '' !== $b ) {
			return $a === $b;
		}
		$name = self::norm( $card['name'] ?? '' );
		return '' !== $name && $name === self::norm( $person['attendee_name'] ?? '' ) && self::norm( $card['company'] ?? '' ) === self::norm( $person['attendee_company'] ?? '' );
	}

	// Teilnehmer-Kopien aus der Kasse leeren. Rechnungsdaten bleiben, Plätze bleiben (Tickets hängen am Index)
	private static function scrub_order( int $order_id, array $people ): void {
		global $wpdb;
		$order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;
		if ( ! $order ) {
			return;
		}
		$left    = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . MC_DB::t( 'tickets' ) . ' WHERE order_id = %d AND anonymized_at IS NULL', $order_id ) ); // phpcs:ignore WordPress.DB
		$match   = static function ( array $card ) use ( $people, $left ) {
			if ( 0 === $left ) {
				return true;
			}
			foreach ( $people as $p ) {
				if ( self::same( $card, $p ) ) {
					return true;
				}
			}
			return false;
		};
		$changed = false;
		$cards   = $order->get_meta( '_mc_attendees' );
		if ( is_array( $cards ) && $cards ) {
			foreach ( $cards as $i => $c ) {
				if ( ! is_array( $c ) || ! $match( $c ) ) {
					continue;
				}
				foreach ( array( 'name', 'company', 'email', 'phone', 'qr_url' ) as $k ) {
					if ( ! empty( $c[ $k ] ) ) {
						$cards[ $i ][ $k ] = '';
						$changed           = true;
					}
				}
			}
			if ( $changed ) {
				$order->update_meta_data( '_mc_attendees', $cards );
			}
		}
		$vc = $order->get_meta( '_mc_vc' );
		if ( is_array( $vc ) && $vc && $match( $vc ) ) {
			$order->delete_meta_data( '_mc_vc' );
			$order->delete_meta_data( '_mc_qr_url' );
			$changed = true;
		} elseif ( 0 === $left && '' !== (string) $order->get_meta( '_mc_qr_url' ) ) {
			$order->delete_meta_data( '_mc_qr_url' );
			$changed = true;
		}
		if ( $changed ) {
			$order->save();
		}
	}

	// WP-Werkzeuge (Werkzeuge > Pers. Daten exportieren/löschen)
	public static function register_exporter( array $list ): array {
		$list['multichannel'] = array(
			'exporter_friendly_name' => mc_brand() . ' (Tickets, Teilnehmer, Einwilligungen)',
			'callback'               => array( __CLASS__, 'wp_export' ),
		);
		return $list;
	}

	public static function register_eraser( array $list ): array {
		$list['multichannel'] = array(
			'eraser_friendly_name' => mc_brand() . ' (Teilnehmerdaten anonymisieren)',
			'callback'             => array( __CLASS__, 'wp_erase' ),
		);
		return $list;
	}

	public static function wp_export( string $email, int $page = 1 ): array {
		$d     = self::dossier( $email );
		$items = array();
		foreach ( $d['tickets'] as $t ) {
			$data = array();
			foreach ( array( 'produkt' => __( 'Ticket', 'multichannel' ), 'name' => __( 'Name', 'multichannel' ), 'firma' => __( 'Firma', 'multichannel' ), 'email' => __( 'E-Mail', 'multichannel' ), 'telefon' => __( 'Telefon', 'multichannel' ), 'qr_wunsch' => __( 'QR-Wunsch', 'multichannel' ), 'qr_link' => __( 'QR-Link', 'multichannel' ), 'eingecheckt' => __( 'Eingecheckt', 'multichannel' ) ) as $k => $label ) {
				if ( '' !== (string) $t[ $k ] ) {
					$data[] = array( 'name' => $label, 'value' => (string) $t[ $k ] );
				}
			}
			$items[] = array( 'group_id' => 'multichannel-tickets', 'group_label' => __( 'Tickets und Teilnehmer', 'multichannel' ), 'item_id' => 'mc-ticket-' . $t['ticket_nr'], 'data' => $data );
		}
		foreach ( $d['einwilligungen'] as $i => $c ) {
			$items[] = array(
				'group_id' => 'multichannel-consents', 'group_label' => __( 'Einwilligungen', 'multichannel' ), 'item_id' => 'mc-consent-' . $i,
				'data'     => array( array( 'name' => __( 'Zweck', 'multichannel' ), 'value' => $c['purpose'] ), array( 'name' => __( 'Erteilt', 'multichannel' ), 'value' => $c['given_at'] ), array( 'name' => __( 'Widerrufen', 'multichannel' ), 'value' => (string) $c['withdrawn_at'] ) ),
			);
		}
		MC_DB::audit( 'privacy_wp_export', 'person', 0, self::hash( $email ) );
		return array( 'data' => $items, 'done' => true );
	}

	public static function wp_erase( string $email, int $page = 1 ): array {
		$d   = self::find( $email );
		$ids = array();
		$kept = 0;
		foreach ( $d['tickets'] as $t ) {
			$own = ( strtolower( (string) $t['attendee_email'] ) === strtolower( $email ) );
			if ( ! $own ) {
				foreach ( $d['orders'] as $o ) {
					if ( (int) $t['order_id'] === $o->get_id() && strtolower( trim( $o->get_billing_first_name() . ' ' . $o->get_billing_last_name() ) ) === strtolower( trim( (string) $t['attendee_name'] ) ) ) {
						$own = true;
					}
				}
			}
			if ( $own && empty( $t['anonymized_at'] ) ) {
				$ids[] = (int) $t['id'];
			} elseif ( ! $own && '' !== trim( (string) $t['attendee_name'] ) ) {
				++$kept;
			}
		}
		$n = self::anonymize( $ids );
		global $wpdb;
		$wpdb->delete( MC_DB::t( 'waitlist' ), array( 'email' => strtolower( $email ) ), array( '%s' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		self::consent( $email, 'vcard', false );
		self::consent( $email, 'waitlist', false );
		MC_DB::audit( 'privacy_wp_erase', 'person', $n, self::hash( $email ) );
		$msgs = array();
		if ( $kept > 0 ) {
			/* translators: %d: Anzahl */
			$msgs[] = sprintf( __( '%d Tickets mit anderen Teilnehmern aus den Bestellungen dieser Person bleiben bis zur Löschfrist erhalten (andere betroffene Personen).', 'multichannel' ), $kept );
		}
		return array( 'items_removed' => $n > 0, 'items_retained' => $kept > 0, 'messages' => $msgs, 'done' => true );
	}

	// Textvorschlag Datenschutzerklärung
	public static function policy_text(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$t  = '<h2>' . esc_html__( 'Tickets, Teilnehmer und Einlass', 'multichannel' ) . '</h2>';
		$t .= '<p>' . esc_html__( 'Beim Ticketkauf speichern wir Ihre Bestelldaten (Name, Firma, Adresse, E-Mail, Zahlungsart) zur Vertragsabwicklung. Für jedes Ticket tragen Sie oder Ihre Kollegen einen Teilnehmernamen ein. Diese Angaben nutzen wir für Namensschilder und den Einlass (Art. 6 Abs. 1 lit. b und f DSGVO). Am Eingang wird der QR-Code Ihres Tickets gescannt und der Zeitpunkt des Einlasses gespeichert, damit ein Ticket nicht doppelt genutzt werden kann. Teilnehmerdaten werden spätestens 12 Monate nach der Veranstaltung anonymisiert, Bestell- und Rechnungsdaten bleiben aus steuerrechtlichen Gründen 10 Jahre gespeichert.', 'multichannel' ) . '</p>';
		$t .= '<h2>' . esc_html__( 'QR-Code auf dem Namensschild (freiwillig)', 'multichannel' ) . '</h2>';
		$t .= '<p>' . esc_html__( 'Wenn Sie es wünschen, drucken wir einen QR-Code auf Ihr Namensschild, der auf Ihre Website verweist oder Ihre Kontaktkarte (vCard mit Name, Firma, E-Mail, Telefon, Website) abrufbar macht. Das geschieht nur auf Ihren ausdrücklichen Wunsch (Art. 6 Abs. 1 lit. a DSGVO). Sie können Ihre Einwilligung jederzeit im Ticketformular widerrufen. Die Kontaktkarte ist dann nicht mehr abrufbar.', 'multichannel' ) . '</p>';
		wp_add_privacy_policy_content( mc_brand(), wp_kses_post( wpautop( $t ) ) );
	}

	// Fristen, täglich prüfen (löscht nie von selbst)
	public static function due_cutoff(): string {
		$m = max( 1, (int) MC_DB::setting( 'retention_attendees_m', 12 ) );
		return gmdate( 'Y-m-d', strtotime( (string) MC_DB::setting( 'event_date', gmdate( 'Y-m-d' ) ) . ' +' . $m . ' months' ) );
	}

	public static function due_tickets(): array {
		global $wpdb;
		if ( gmdate( 'Y-m-d' ) < self::due_cutoff() ) {
			return array();
		}
		// nur Tickets von vor dem Eventtag, die für die nächste Messe bleiben
		$until = (string) MC_DB::setting( 'event_date', gmdate( 'Y-m-d' ) ) . ' 23:59:59';
		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . MC_DB::t( 'tickets' ) . " WHERE anonymized_at IS NULL AND created_at <= %s AND (attendee_name <> '' OR attendee_email <> '' OR attendee_company <> '')", $until ) ) ); // phpcs:ignore WordPress.DB
	}

	// stornierte Tickets mit Personendaten, Zweck weg
	public static function cancelled_with_data(): array {
		global $wpdb;
		return array_map( 'intval', (array) $wpdb->get_col( 'SELECT id FROM ' . MC_DB::t( 'tickets' ) . " WHERE status = 'cancelled' AND anonymized_at IS NULL AND (attendee_name <> '' OR attendee_email <> '' OR attendee_company <> '' OR attendee_phone <> '')" ) ); // phpcs:ignore WordPress.DB
	}

	public static function daily(): void {
		update_option( 'mc_retention_due', count( self::due_tickets() ), false );
	}
}
