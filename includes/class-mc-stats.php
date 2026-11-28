<?php
defined( 'ABSPATH' ) || exit;

/* Auswertungen fürs Dashboard - liest WC-Bestellungen mit Ticket-Produkten + Plugin-Tabellen */
class MC_Stats {

	// Bestellstatus-Gruppen
	const PAID = array( 'wc-processing', 'wc-completed' );
	const OPEN = array( 'wc-on-hold', 'wc-pending' );
	const LOST = array( 'wc-cancelled', 'wc-refunded', 'wc-failed' );

	private static function hpos(): bool {
		return class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
	}

	// Zeitraum > Startdatum, leer = alles
	public static function since( string $range ): string {
		switch ( $range ) {
			case '30':
				return gmdate( 'Y-m-d 00:00:00', strtotime( '-30 days' ) );
			case '90':
				return gmdate( 'Y-m-d 00:00:00', strtotime( '-90 days' ) );
			case 'year':
				return gmdate( 'Y-01-01 00:00:00' );
			default:
				return '';
		}
	}

	// Positionen aller Ticket-Produkte (order_id, status, date, product_id, qty, net, tax)
	private static function lines( string $since ): array {
		global $wpdb;
		$ids = MC_Tickets::product_ids();
		if ( empty( $ids ) ) {
			return array();
		}
		$in   = implode( ',', array_map( 'absint', $ids ) );
		$oi   = $wpdb->prefix . 'woocommerce_order_items';
		$im   = $wpdb->prefix . 'woocommerce_order_itemmeta';
		if ( self::hpos() ) {
			$join = "JOIN {$wpdb->prefix}wc_orders o ON o.id = oi.order_id AND o.type = 'shop_order'";
			$cols = 'o.status AS status, o.date_created_gmt AS dt';
			$cond = $since ? $wpdb->prepare( ' AND o.date_created_gmt >= %s', $since ) : '';
		} else {
			$join = "JOIN {$wpdb->posts} o ON o.ID = oi.order_id AND o.post_type = 'shop_order'";
			$cols = 'o.post_status AS status, o.post_date_gmt AS dt';
			$cond = $since ? $wpdb->prepare( ' AND o.post_date_gmt >= %s', $since ) : '';
		}
		$sql = "SELECT oi.order_id, oi.order_item_id, pm.meta_value AS product_id, {$cols},
			MAX(CASE WHEN im.meta_key = '_qty' THEN im.meta_value END) AS qty,
			MAX(CASE WHEN im.meta_key = '_line_total' THEN im.meta_value END) AS net,
			MAX(CASE WHEN im.meta_key = '_line_tax' THEN im.meta_value END) AS tax
			FROM {$oi} oi
			{$join}
			JOIN {$im} pm ON pm.order_item_id = oi.order_item_id AND pm.meta_key = '_product_id'
			JOIN {$im} im ON im.order_item_id = oi.order_item_id AND im.meta_key IN ('_qty','_line_total','_line_tax')
			WHERE oi.order_item_type = 'line_item' AND pm.meta_value IN ({$in}) AND o.status NOT IN ('trash','auto-draft') {$cond}
			GROUP BY oi.order_item_id, pm.meta_value, status, dt";
		$sql = str_replace( 'o.status NOT IN', self::hpos() ? 'o.status NOT IN' : 'o.post_status NOT IN', $sql );
		return (array) $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	// Gutscheine der Ticket-Bestellungen, Code => [Bestellungen, Rabatt]
	private static function coupons( array $order_ids ): array {
		global $wpdb;
		$out = array();
		$oi  = $wpdb->prefix . 'woocommerce_order_items';
		$im  = $wpdb->prefix . 'woocommerce_order_itemmeta';
		foreach ( array_chunk( array_map( 'absint', $order_ids ), 400 ) as $chunk ) {
			$in   = implode( ',', $chunk );
			$rows = (array) $wpdb->get_results( "SELECT oi.order_id, oi.order_item_name AS code, m.meta_value AS disc FROM {$oi} oi LEFT JOIN {$im} m ON m.order_item_id = oi.order_item_id AND m.meta_key = 'discount_amount' WHERE oi.order_item_type = 'coupon' AND oi.order_id IN ({$in})", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL
			foreach ( $rows as $r ) {
				$c = strtoupper( (string) $r['code'] );
				if ( ! isset( $out[ $c ] ) ) {
					$out[ $c ] = array( 0, 0.0 );
				}
				++$out[ $c ][0];
				$out[ $c ][1] += (float) $r['disc'];
			}
		}
		uasort(
			$out,
			static function ( $a, $b ) {
				return $b[0] <=> $a[0];
			}
		);
		return $out;
	}

	// alles für die Seite, 5 Min Cache
	public static function summary( string $range ): array {
		$key = 'mc_stats_' . md5( $range . wp_json_encode( MC_Tickets::product_ids() ) );
		$hit = get_transient( $key );
		if ( is_array( $hit ) ) {
			return $hit;
		}
		$since = self::since( $range );
		$lines = self::lines( $since );
		$s     = array(
			'paid'      => array( 'orders' => 0, 'tickets' => 0, 'net' => 0.0, 'gross' => 0.0 ),
			'open'      => array( 'orders' => 0, 'tickets' => 0, 'net' => 0.0, 'gross' => 0.0 ),
			'lost'      => array( 'orders' => 0, 'tickets' => 0 ),
			'by_day'    => array(),
			'by_prod'   => array(),
			'by_class'  => array(),
			'coupons'   => array(),
			'checkins'  => array(),
			'scans'     => array(),
			'orders_ok' => array(),
		);
		$seen = array();
		foreach ( $lines as $r ) {
			$st  = (string) $r['status'];
			$grp = in_array( $st, self::PAID, true ) ? 'paid' : ( in_array( $st, self::OPEN, true ) ? 'open' : ( in_array( $st, self::LOST, true ) ? 'lost' : '' ) );
			if ( '' === $grp ) {
				continue;
			}
			$qty = (int) $r['qty'];
			$net = (float) $r['net'];
			$tax = (float) $r['tax'];
			$oid = (int) $r['order_id'];
			if ( ! isset( $seen[ $grp ][ $oid ] ) ) {
				$seen[ $grp ][ $oid ] = true;
				++$s[ $grp ]['orders'];
			}
			$s[ $grp ]['tickets'] += $qty;
			if ( 'lost' === $grp ) {
				continue;
			}
			$s[ $grp ]['net']   += $net;
			$s[ $grp ]['gross'] += $net + $tax;
			$s['orders_ok'][ $oid ] = true;
			$pid = (int) $r['product_id'];
			if ( 'paid' === $grp ) {
				$day = substr( (string) $r['dt'], 0, 10 );
				if ( ! isset( $s['by_day'][ $day ] ) ) {
					$s['by_day'][ $day ] = array( 0, 0.0 );
				}
				$s['by_day'][ $day ][0] += $qty;
				$s['by_day'][ $day ][1] += $net;
			}
			if ( ! isset( $s['by_prod'][ $pid ] ) ) {
				$s['by_prod'][ $pid ] = array( 'name' => get_the_title( $pid ), 'qty' => 0, 'net' => 0.0, 'class' => MC_Tickets::badge_class( $pid ) );
			}
			$s['by_prod'][ $pid ]['qty'] += $qty;
			$s['by_prod'][ $pid ]['net'] += $net;
			$cl                           = MC_Tickets::badge_class( $pid );
			$s['by_class'][ $cl ]         = ( $s['by_class'][ $cl ] ?? 0 ) + $qty;
		}
		ksort( $s['by_day'] );
		uasort(
			$s['by_prod'],
			static function ( $a, $b ) {
				return $b['qty'] <=> $a['qty'];
			}
		);
		$s['coupons'] = self::coupons( array_keys( $s['orders_ok'] ) );
		unset( $s['orders_ok'] );

		// Check-ins aus Plugin
		global $wpdb;
		$t               = MC_DB::t( 'tickets' );
		$s['tickets']    = MC_Tickets::counts();
		$s['by_hour']    = array_fill( 0, 24, 0 );
		foreach ( (array) $wpdb->get_results( "SELECT HOUR(checked_in_at) AS h, COUNT(*) AS n FROM {$t} WHERE checked_in_at IS NOT NULL GROUP BY h", ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
			$s['by_hour'][ (int) $r['h'] ] = (int) $r['n'];
		}
		foreach ( (array) $wpdb->get_results( 'SELECT result, COUNT(*) AS n FROM ' . MC_DB::t( 'checkins' ) . ' GROUP BY result', ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
			$s['scans'][ $r['result'] ] = (int) $r['n'];
		}
		set_transient( $key, $s, 5 * MINUTE_IN_SECONDS );
		return $s;
	}
}
