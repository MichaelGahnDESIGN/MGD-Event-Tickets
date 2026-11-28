<?php
defined( 'ABSPATH' ) || exit;

// Check-in im Backend: Zahlen, Liste mit Suche/Filter, Ein-/Auschecken per Klick
class MC_Checkin_Admin {

	public static function init(): void {
		add_action( 'admin_post_mc_ci_set', array( __CLASS__, 'set' ) );
	}

	public static function set(): void {
		if ( ! current_user_can( 'mc_checkin' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mc_ci_set' );
		global $wpdb;
		$id  = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$to  = ( isset( $_POST['to'] ) && 'out' === $_POST['to'] ) ? 'out' : 'in';
		$t   = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . MC_DB::t( 'tickets' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		$msg = __( 'Ticket nicht gefunden.', 'multichannel' );
		if ( $t ) {
			if ( 'out' === $to ) {
				if ( ! current_user_can( 'mc_manage_tickets' ) ) {
					wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
				}
				$wpdb->update( MC_DB::t( 'tickets' ), array( 'checked_in_at' => null, 'checked_in_by' => 0 ), array( 'id' => $id ), array( '%s', '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				MC_DB::audit( 'checkin_undo', 'ticket', $id );
				$msg = __( 'Check-in zurückgenommen.', 'multichannel' );
			} else {
				$o = wc_get_order( (int) $t['order_id'] );
				if ( 'valid' !== $t['status'] || $t['checked_in_at'] ) {
					$msg = __( 'Das Ticket ist storniert oder schon eingecheckt.', 'multichannel' );
				} elseif ( $o && ! $o->is_paid() && ! current_user_can( 'mc_manage_tickets' ) ) {
					$msg = __( 'Zahlung noch offen. Nur Verwalter dürfen das erzwingen.', 'multichannel' );
				} else {
					// atomar wie im Scanner: nur der erste Klick zählt
					$done = $wpdb->query( $wpdb->prepare( 'UPDATE ' . MC_DB::t( 'tickets' ) . " SET checked_in_at = %s, checked_in_by = %d WHERE id = %d AND status = 'valid' AND checked_in_at IS NULL", MC_DB::now(), get_current_user_id(), $id ) ); // phpcs:ignore WordPress.DB
					if ( 1 === (int) $done ) {
						$wpdb->insert( MC_DB::t( 'checkins' ), array( 'ticket_id' => $id, 'result' => 'ok', 'scanned_by' => get_current_user_id(), 'scanned_at' => MC_DB::now() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						$msg = __( 'Eingecheckt.', 'multichannel' );
					} else {
						$msg = __( 'Das Ticket ist storniert oder schon eingecheckt.', 'multichannel' );
					}
				}
			}
		}
		MC_Actions::flash( 'ok', $msg );
		$back = isset( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : admin_url( 'admin.php?page=mc-checkin' );
		wp_safe_redirect( $back );
		exit;
	}

	// Zahlen fürs Dashboard
	public static function numbers(): array {
		global $wpdb;
		$t   = MC_DB::t( 'tickets' );
		$out = array( 'prod' => array(), 'cls' => array(), 'hour' => array_fill( 0, 24, 0 ) );
		foreach ( (array) $wpdb->get_results( "SELECT product_id, COUNT(*) AS n, SUM(checked_in_at IS NOT NULL) AS i FROM {$t} WHERE status <> 'cancelled' GROUP BY product_id", ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
			$pid                  = (int) $r['product_id'];
			$out['prod'][ $pid ] = array( (int) $r['n'], (int) $r['i'] );
			$c                    = MC_Tickets::badge_class( $pid );
			$out['cls'][ $c ]     = array( ( $out['cls'][ $c ][0] ?? 0 ) + (int) $r['n'], ( $out['cls'][ $c ][1] ?? 0 ) + (int) $r['i'] );
		}
		foreach ( (array) $wpdb->get_results( "SELECT HOUR(checked_in_at) AS h, COUNT(*) AS n FROM {$t} WHERE checked_in_at IS NOT NULL GROUP BY h", ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
			$out['hour'][ (int) $r['h'] ] = (int) $r['n'];
		}
		return $out;
	}

	// Teilnehmerliste gefiltert + Seiten
	public static function list( array $f, int $page, int $per = 50 ): array {
		global $wpdb;
		$t     = MC_DB::t( 'tickets' );
		$where = array( '1=1' );
		$args  = array();
		if ( '' !== $f['q'] ) {
			$like    = '%' . $wpdb->esc_like( $f['q'] ) . '%';
			$where[] = '(attendee_name LIKE %s OR attendee_company LIKE %s OR attendee_email LIKE %s OR order_id = %d)';
			array_push( $args, $like, $like, $like, absint( $f['q'] ) );
		}
		if ( 'in' === $f['status'] ) {
			$where[] = "checked_in_at IS NOT NULL AND status <> 'cancelled'";
		} elseif ( 'notin' === $f['status'] ) {
			$where[] = "checked_in_at IS NULL AND status = 'valid'";
		} elseif ( 'cancelled' === $f['status'] ) {
			$where[] = "status = 'cancelled'";
		}
		if ( $f['product'] ) {
			$where[] = 'product_id = %d';
			$args[]  = $f['product'];
		}
		if ( '' !== $f['cls'] ) {
			$ids     = array_filter( MC_Tickets::product_ids(), static function ( $p ) use ( $f ) {
				return MC_Tickets::badge_class( (int) $p ) === $f['cls'];
			} );
			$where[] = $ids ? 'product_id IN (' . implode( ',', array_map( 'absint', $ids ) ) . ')' : '1=0';
		}
		$w     = implode( ' AND ', $where );
		$total = (int) ( $args ? $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE {$w}", $args ) ) : $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE {$w}" ) ); // phpcs:ignore WordPress.DB
		$rows  = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE {$w} ORDER BY attendee_company ASC, attendee_name ASC, id ASC LIMIT %d OFFSET %d", array_merge( $args, array( $per, max( 0, ( $page - 1 ) * $per ) ) ) ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return array( $rows, $total );
	}
}
