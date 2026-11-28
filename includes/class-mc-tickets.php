<?php
defined( 'ABSPATH' ) || exit;

// Tickets (1 pro Teilnehmer) zu WC-Bestellungen
class MC_Tickets {

	// welche WC-Produkte sind Tickets?
	private static $ids = null;

	// alle Produkte vom Typ Ticket (egal ob veröffentlicht oder Entwurf)
	public static function product_ids(): array {
		if ( null !== self::$ids ) {
			return self::$ids;
		}
		if ( ! function_exists( 'wc_get_products' ) ) {
			return array();
		}
		self::$ids = array_values( array_filter( array_map( 'absint', (array) wc_get_products( array( 'type' => MC_Ticket_Type::TYPE, 'status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'limit' => -1, 'return' => 'ids' ) ) ) ) );
		return self::$ids;
	}

	public static function reset_ids(): void {
		self::$ids = null;
	}

	// Badge-Farben (vorgedruckt) - Standard = Farben der Messe, dazu Silber + Gold
	public static function badge_classes(): array {
		return array(
			'standard' => __( 'Standard (Farben der Messe)', 'multichannel' ),
			'silver'   => __( 'Silber', 'multichannel' ),
			'gold'     => __( 'Gold', 'multichannel' ),
		);
	}

	// Badge-Farbe zum Produkt
	public static function badge_class( int $product_id ): string {
		$map = (array) MC_DB::setting( 'badge_class', array() );
		$c   = isset( $map[ $product_id ] ) ? (string) $map[ $product_id ] : 'standard';
		return isset( self::badge_classes()[ $c ] ) ? $c : 'standard';
	}

	// Verpflegung pro Ticket
	public static function meals(): array {
		return array(
			'fleisch' => __( 'Fleisch', 'multichannel' ),
			'veggie'  => __( 'Veggie', 'multichannel' ),
		);
	}

	public static function meal_label( string $m ): string {
		return self::meals()[ $m ] ?? '';
	}

	public static function active_statuses(): array {
		return array_map( 'sanitize_key', (array) MC_DB::setting( 'ticket_statuses', array( 'processing', 'completed', 'on-hold' ) ) );
	}

	// Tickets einer Bestellung anlegen/nachziehen, mehrfach aufrufen ok
	public static function sync_order( WC_Order $order ): int {
		global $wpdb;
		$tbl     = MC_DB::t( 'tickets' );
		$ids     = self::product_ids();
		$created = 0;
		if ( empty( $ids ) ) {
			return 0;
		}
		$qr_mode = (string) $order->get_meta( '_mc_qr_mode' );
		$qr_url  = (string) $order->get_meta( '_mc_qr_url' );
		$vc      = (array) $order->get_meta( '_mc_vc' ); // eigene vCard Felder aus der Kasse
		$meals   = array_values( (array) $order->get_meta( '_mc_meals' ) ); // Verpflegung aus der Kasse, je Ticket in Reihenfolge
		$gi      = 0;
		$atts    = array_values( (array) $order->get_meta( '_mc_attendees' ) ); // Name/Firma/E-Mail je Ticket aus der Kasse
		$first   = true; // Wunsch aus der Kasse gilt fürs 1. Ticket (Käufer)
		$total   = 0;
		foreach ( $order->get_items() as $item ) {
			if ( in_array( (int) $item->get_product_id(), $ids, true ) ) {
				$total += max( 0, (int) $item->get_quantity() + (int) $order->get_qty_refunded_for_item( $item->get_id() ) );
			}
		}
		foreach ( $order->get_items() as $item_id => $item ) {
			$pid = (int) $item->get_product_id();
			if ( ! in_array( $pid, $ids, true ) ) {
				continue;
			}
			$qty = max( 0, (int) $item->get_quantity() + (int) $order->get_qty_refunded_for_item( $item_id ) ); // Erstattungen sind negativ
			for ( $seq = 1; $seq <= $qty; $seq++ ) {
				// bei nur 1 Ticket gleich Käufer als Teilnehmer eintragen
				$one  = ( 1 === $total );
				// erste Ticket + vCard: Felder aus der vCard Box nehmen
				$own  = $first && 'vcard' === $qr_mode && ! empty( $vc['name'] );
				$a_nm = $own ? (string) $vc['name'] : ( $one ? trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) : '' );
				$a_co = $own ? (string) ( $vc['company'] ?? '' ) : ( $one ? $order->get_billing_company() : '' );
				$a_io = 0;
				$a_em = $own ? (string) ( $vc['email'] ?? '' ) : ( $one ? $order->get_billing_email() : '' );
				$a_ph = $own ? (string) ( $vc['phone'] ?? '' ) : ( ( $one || $first ) ? $order->get_billing_phone() : '' );
				$ci   = isset( $atts[ $gi ] ) && is_array( $atts[ $gi ] ) ? $atts[ $gi ] : array();
				$q_mode = $first && in_array( $qr_mode, array( 'url', 'vcard' ), true ) ? $qr_mode : 'none';
				$q_url  = 'none' !== $q_mode ? $qr_url : '';
				if ( ! $own && ! empty( $ci['name'] ) ) { // Angaben aus der Karte in der Kasse
					$a_nm   = (string) $ci['name'];
					$a_co   = (string) ( $ci['company'] ?? '' );
					$a_em   = (string) ( $ci['email'] ?? '' );
					$a_io   = ! empty( $ci['info_ok'] ) ? 1 : 0;
					$a_ph   = (string) ( $ci['phone'] ?? '' );
					$q_mode = in_array( $ci['qr_mode'] ?? '', array( 'url', 'vcard' ), true ) ? (string) $ci['qr_mode'] : 'none';
					$q_url  = 'none' !== $q_mode ? (string) ( $ci['qr_url'] ?? '' ) : '';
				}
				$rows = $wpdb->query( // phpcs:ignore WordPress.DB
					$wpdb->prepare(
						"INSERT IGNORE INTO {$tbl} (order_id, order_item_id, seq, product_id, code, vcard_code, attendee_name, attendee_company, attendee_email, info_ok, attendee_phone, qr_mode, qr_url, meal, status, created_at) VALUES (%d, %d, %d, %d, %s, %s, %s, %s, %s, %d, %s, %s, %s, %s, 'valid', %s)",
						$order->get_id(),
						$item_id,
						$seq,
						$pid,
						bin2hex( random_bytes( 16 ) ),
						bin2hex( random_bytes( 16 ) ),
						$a_nm,
						$a_co,
						$a_em,
						$a_io,
						$a_ph,
						$q_mode,
						$q_url,
						isset( $meals[ $gi ] ) && isset( self::meals()[ $meals[ $gi ] ] ) ? (string) $meals[ $gi ] : '',
						MC_DB::now()
					)
				);
				$created += (int) $rows;
				if ( $rows ) { // neue Ticket-Nummer 2027-0001 ...
					MC_Ticket_No::assign( (int) $wpdb->insert_id );
				}
				if ( 'vcard' === $q_mode && $rows ) {
					MC_Privacy::consent( '' !== $a_em ? $a_em : (string) $order->get_billing_email(), 'vcard', true );
				}
				$first    = false;
				++$gi;
			}
			// stornierte wieder gültig, überzählige (Teil-Erstattung) stornieren
			$wpdb->query( $wpdb->prepare( "UPDATE {$tbl} SET status = 'valid' WHERE order_item_id = %d AND seq <= %d AND status = 'cancelled'", $item_id, $qty ) ); // phpcs:ignore WordPress.DB
			$wpdb->query( $wpdb->prepare( "UPDATE {$tbl} SET status = 'cancelled' WHERE order_item_id = %d AND seq > %d", $item_id, $qty ) ); // phpcs:ignore WordPress.DB
		}
		return $created;
	}

	// alle Tickets der Bestellung stornieren
	public static function cancel_order( int $order_id ): void {
		global $wpdb;
		$wpdb->update( MC_DB::t( 'tickets' ), array( 'status' => 'cancelled' ), array( 'order_id' => $order_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	public static function for_order( int $order_id ): array {
		global $wpdb;
		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . MC_DB::t( 'tickets' ) . ' WHERE order_id = %d ORDER BY order_item_id, seq', $order_id ), ARRAY_A ); // phpcs:ignore WordPress.DB
	}

	// Suche + Seiten Teilnehmerliste
	// Filter $f: product (ID), state (valid, cancelled, in, notin), named (1 = mit Name, 0 = ohne)
	public static function search( string $q, int $page = 1, int $per = 50, array $f = array() ): array {
		global $wpdb;
		$t     = MC_DB::t( 'tickets' );
		$where = array( '1=1' );
		$args  = array();
		if ( '' !== $q ) {
			$like    = '%' . $wpdb->esc_like( $q ) . '%';
			$where[] = '(attendee_name LIKE %s OR attendee_company LIKE %s OR attendee_email LIKE %s OR order_id = %d)';
			array_push( $args, $like, $like, $like, absint( $q ) );
		}
		if ( ! empty( $f['product'] ) ) {
			$where[] = 'product_id = %d';
			$args[]  = (int) $f['product'];
		}
		$state = $f['state'] ?? '';
		if ( 'cancelled' === $state ) {
			$where[] = "status = 'cancelled'";
		} elseif ( 'valid' === $state ) {
			$where[] = "status <> 'cancelled'";
		} elseif ( 'in' === $state ) {
			$where[] = "status <> 'cancelled' AND checked_in_at IS NOT NULL";
		} elseif ( 'notin' === $state ) {
			$where[] = "status <> 'cancelled' AND checked_in_at IS NULL";
		}
		if ( isset( $f['named'] ) && '' !== $f['named'] ) {
			$where[] = '1' === (string) $f['named'] ? "attendee_name <> ''" : "attendee_name = ''";
		}
		$w     = implode( ' AND ', $where );
		$total = (int) ( $args ? $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE {$w}", $args ) ) : $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE {$w}" ) ); // phpcs:ignore WordPress.DB
		$rows  = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE {$w} ORDER BY id DESC LIMIT %d OFFSET %d", array_merge( $args, array( $per, max( 0, ( $page - 1 ) * $per ) ) ) ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return array( $rows, $total );
	}

	// Zahlen fürs Dashboard
	// Zähler ohne Test-Tickets (order_id 0)
	public static function counts(): array {
		global $wpdb;
		$t = MC_DB::t( 'tickets' );
		return array(
			'total'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE order_id > 0 AND status <> 'cancelled'" ), // phpcs:ignore WordPress.DB
			'checkedin' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE order_id > 0 AND status <> 'cancelled' AND checked_in_at IS NOT NULL" ), // phpcs:ignore WordPress.DB
			'named'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE order_id > 0 AND status <> 'cancelled' AND attendee_name <> ''" ), // phpcs:ignore WordPress.DB
		);
	}

	// alte Bestellungen von vor dem Plugin einlesen
	public static function backfill( int $limit = 1000 ): array {
		$orders  = wc_get_orders(
			array(
				'status'  => self::active_statuses(),
				'limit'   => $limit,
				'orderby' => 'date',
				'order'   => 'DESC',
				'return'  => 'objects',
			)
		);
		$created = 0;
		foreach ( $orders as $o ) {
			$created += self::sync_order( $o );
		}
		return array( count( $orders ), $created );
	}
}
