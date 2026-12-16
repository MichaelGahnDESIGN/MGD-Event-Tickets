<?php
defined( 'ABSPATH' ) || exit;

// Offline-Scanner - Teilnehmerliste fürs Gerät (roster) + Abgleich nach Rückkehr ins Netz (sync)
class MC_Roster {

	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	// REST-Routen
	public static function routes(): void {
		$perm = static function () {
			return MC_Caps::can_scan();
		};
		register_rest_route( 'multichannel/v1', '/roster', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'roster' ), 'permission_callback' => $perm ) );
		register_rest_route( 'multichannel/v1', '/sync', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'sync' ), 'permission_callback' => $perm ) );
	}

	// Offline-Daten aufm Handy laufen 7 Tage nach Eventtag ab (Unix-Sek, 0 = kein Datum)
	public static function expires(): int {
		$d  = (string) MC_DB::setting( 'event_date', '' );
		$ts = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ? strtotime( $d . ' 23:59:59 +7 days' ) : 0;
		return $ts ? (int) $ts : time() + 14 * DAY_IN_SECONDS; // ohne Datum 14 Tage ab Download
	}

	// alle Tickets mit dem Nötigsten für Anzeige, Suche, Offline-Check-in
	public static function roster(): WP_REST_Response {
		global $wpdb;
		$rows  = (array) $wpdb->get_results( 'SELECT t.id, t.code, t.order_id, t.product_id, t.attendee_name, t.attendee_company, t.status, t.checked_in_at, t.checked_in_by FROM ' . MC_DB::t( 'tickets' ) . ' t ORDER BY t.attendee_company ASC, t.attendee_name ASC, t.id ASC', ARRAY_A ); // phpcs:ignore WordPress.DB
		$prods = array();
		$paid  = array();
		$users = array();
		$out   = array();
		foreach ( $rows as $r ) {
			$pid = (int) $r['product_id'];
			if ( ! isset( $prods[ $pid ] ) ) {
				$prods[ $pid ] = array( get_the_title( $pid ), MC_Tickets::badge_class( $pid ) );
			}
			$oid = (int) $r['order_id'];
			if ( ! isset( $paid[ $oid ] ) ) {
				$o            = wc_get_order( $oid );
				$paid[ $oid ] = $o ? array( $o->is_paid(), '#' . $o->get_order_number() ) : array( false, '#' . $oid );
			}
			$by = (int) $r['checked_in_by'];
			if ( $by && ! isset( $users[ $by ] ) ) {
				$u            = get_userdata( $by );
				$users[ $by ] = $u ? $u->display_name : '';
			}
			$out[] = array(
				'id'      => (int) $r['id'],
				'h'       => hash( 'sha256', (string) $r['code'] ), // nur Hash, nie der Code selbst
				'name'    => $r['attendee_name'],
				'company' => $r['attendee_company'],
				'product' => $prods[ $pid ][0],
				'cls'     => $prods[ $pid ][1],
				'order'   => $paid[ $oid ][1],
				'paid'    => $paid[ $oid ][0],
				'status'  => $r['status'],
				'in'      => $r['checked_in_at'] ? (string) $r['checked_in_at'] : '',
				'by'      => $by ? $users[ $by ] : '',
			);
		}
		MC_DB::audit( 'roster_download', 'ticket', count( $out ) );
		return new WP_REST_Response( array( 'tickets' => $out, 'now' => MC_DB::now(), 'exp' => self::expires(), 'stats' => MC_Checkin::stats() ) );
	}

	// Offline Check-ins übernehmen [ { code, ts } ] > Ergebnis je Eintrag
	public static function sync( WP_REST_Request $req ): WP_REST_Response {
		global $wpdb;
		$items   = (array) $req->get_param( 'items' );
		$results = array();
		$now     = time();
		if ( MC_Checkin::throttled() ) { // Scan-Bremse auch beim Sync
			return new WP_REST_Response( array( 'results' => array(), 'stats' => MC_Checkin::stats() ), 429 );
		}
		foreach ( array_slice( $items, 0, 500 ) as $it ) {
			$id   = isset( $it['id'] ) ? (int) $it['id'] : 0;
			$code = isset( $it['code'] ) ? sanitize_text_field( (string) $it['code'] ) : '';
			$ts   = isset( $it['ts'] ) ? (int) $it['ts'] : $now; // Sekunden
			if ( $ts > $now || $ts < $now - 3 * DAY_IN_SECONDS ) {
				$ts = $now;
			}
			if ( $id > 0 ) {
				$t = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . MC_DB::t( 'tickets' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
			} else {
				$t = MC_Checkin::find( $code ); // alte Handys mit Code in der Queue
			}
			if ( ! $t ) {
				$results[] = array( 'id' => $id, 'status' => 'unknown' );
				continue;
			}
			if ( 'cancelled' === $t['status'] ) {
				$results[] = array( 'id' => (int) $t['id'], 'status' => 'cancelled' );
				continue;
			}
			// Code inzwischen getauscht (anderer Teilnehmer) > Ticket nicht als benutzt buchen
			if ( ! empty( $it['h'] ) && ! hash_equals( hash( 'sha256', (string) $t['code'] ), (string) $it['h'] ) ) {
				$results[] = array( 'id' => (int) $t['id'], 'status' => 'oldcode' );
				continue;
			}
			$o = wc_get_order( (int) $t['order_id'] );
			if ( $o && ! $o->is_paid() && ! ( ! empty( $it['f'] ) && current_user_can( 'mc_manage_tickets' ) ) ) { // erzwungen nur durch Verwalter
				$results[] = array( 'id' => (int) $t['id'], 'status' => 'unpaid' ); // offene Zahlung nie automatisch übernehmen
				continue;
			}
			$done = $wpdb->query( // phpcs:ignore WordPress.DB
				$wpdb->prepare(
					'UPDATE ' . MC_DB::t( 'tickets' ) . " SET checked_in_at = %s, checked_in_by = %d WHERE id = %d AND status = 'valid' AND checked_in_at IS NULL",
					wp_date( 'Y-m-d H:i:s', $ts ),
					get_current_user_id(),
					(int) $t['id']
				)
			);
			$wpdb->insert( MC_DB::t( 'checkins' ), array( 'ticket_id' => (int) $t['id'], 'result' => 1 === (int) $done ? 'ok' : 'duplicate', 'scanned_by' => get_current_user_id(), 'scanned_at' => wp_date( 'Y-m-d H:i:s', $ts ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$results[] = array( 'id' => (int) $t['id'], 'status' => 1 === (int) $done ? 'ok' : 'duplicate' );
		}
		MC_DB::audit( 'offline_sync', 'ticket', count( $results ) );
		return new WP_REST_Response( array( 'results' => $results, 'stats' => MC_Checkin::stats() ) );
	}
}
