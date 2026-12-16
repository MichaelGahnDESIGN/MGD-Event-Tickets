<?php
defined( 'ABSPATH' ) || exit;

/* Check-in REST für den Scanner - Ticket suchen, "ist da" setzen, Doppelscan melden */
class MC_Checkin {

	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes(): void {
		// nur Zahlen, kein Protokolleintrag
		register_rest_route(
			'multichannel/v1',
			'/stats',
			array(
				'methods'             => 'GET',
				'callback'            => static function () {
					return new WP_REST_Response( array( 'stats' => self::stats() ) );
				},
				'permission_callback' => static function () {
					return MC_Caps::can_scan();
				},
			)
		);
		foreach ( array( 'lookup', 'checkin', 'undo' ) as $r ) {
			register_rest_route(
				'multichannel/v1',
				'/' . $r,
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'rest_' . $r ),
					'permission_callback' => static function () use ( $r ) {
						return 'undo' === $r ? ( MC_Caps::can_scan() && current_user_can( 'mc_manage_tickets' ) ) : MC_Caps::can_scan();
					},
					'args'                => array(
						'force' => array(
							'type'    => 'boolean',
							'default' => false,
						),
						'code' => array(
							'type'              => 'string',
							'required'          => true,
							'sanitize_callback' => 'sanitize_text_field',
						),
					),
				)
			);
		}
	}

	// Eingabe > Ticket (QR-Inhalt, Link mit Code oder erste 12+ Zeichen vom Code)
	public static function find( string $input ) {
		global $wpdb;
		$t   = MC_DB::t( 'tickets' );
		$in  = strtolower( trim( $input ) );
		if ( preg_match( '/[0-9a-f]{32}/', $in, $m ) ) {
			$in = $m[0];
		}
		$in = preg_replace( '/[^0-9a-f]/', '', $in );
		if ( strlen( $in ) < 12 ) {
			return null;
		}
		if ( 32 === strlen( $in ) ) {
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE code = %s", $in ), ARRAY_A ); // phpcs:ignore WordPress.DB
			return $row ? $row : null;
		}
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE code LIKE %s LIMIT 2", $wpdb->esc_like( $in ) . '%' ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return ( 1 === count( $rows ) ) ? $rows[0] : null;
	}

	private static function log( int $ticket_id, string $result ): void {
		global $wpdb;
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			MC_DB::t( 'checkins' ),
			array(
				'ticket_id'  => $ticket_id,
				'result'     => $result,
				'scanned_by' => get_current_user_id(),
				'scanned_at' => MC_DB::now(),
			)
		);
	}

	// Bestellung noch nicht bezahlt?
	private static function unpaid( array $t ): bool {
		$o = function_exists( 'wc_get_order' ) ? wc_get_order( (int) $t['order_id'] ) : null;
		return $o && ! $o->is_paid();
	}

	// Ticket-Infos fürs Dispaly, ohne Code
	public static function describe( array $t ): array {
		$order = function_exists( 'wc_get_order' ) ? wc_get_order( (int) $t['order_id'] ) : null;
		$by    = (int) $t['checked_in_by'] ? get_userdata( (int) $t['checked_in_by'] ) : null;
		return array(
			'id'          => (int) $t['id'],
			'name'        => (string) $t['attendee_name'],
			'company'     => (string) $t['attendee_company'],
			'product'     => get_the_title( (int) $t['product_id'] ),
			'order'       => $order ? '#' . $order->get_order_number() : '#' . (int) $t['order_id'],
			'unpaid'      => $order && ! $order->is_paid(),
			'checked_in'  => $t['checked_in_at'] ? (string) $t['checked_in_at'] : '',
			'checked_by'  => $by ? $by->display_name : '',
			'short'       => implode( '-', str_split( substr( (string) $t['code'], 0, 12 ), 4 ) ),
		);
	}

	public static function stats(): array {
		$c = MC_Tickets::counts();
		return array(
			'in'    => $c['checkedin'],
			'total' => $c['total'],
		);
	}

	// Bremse 300 pro 5 Min und Nutzer
	public static function throttled(): bool {
		$k = 'mc_scan_' . get_current_user_id();
		$n = (int) get_transient( $k );
		if ( $n >= 300 ) {
			return true;
		}
		set_transient( $k, $n + 1, 5 * MINUTE_IN_SECONDS );
		return false;
	}

	private static function reply( string $status, string $msg, ?array $t = null ): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'status'  => $status,
				'message' => $msg,
				'ticket'  => $t ? self::describe( $t ) : null,
				'stats'   => self::stats(),
			)
		);
	}

	// nur nachschauen
	public static function rest_lookup( WP_REST_Request $req ) {
		if ( self::throttled() ) {
			return new WP_Error( 'mc_rate', __( 'Zu viele Scans in kurzer Zeit.', 'multichannel' ), array( 'status' => 429 ) );
		}
		$t = self::find( (string) $req['code'] );
		if ( ! $t ) {
			self::log( 0, 'invalid' );
			return self::reply( 'unknown', __( 'Ticket nicht gefunden.', 'multichannel' ) );
		}
		if ( 'cancelled' === $t['status'] ) {
			self::log( (int) $t['id'], 'cancelled' );
			return self::reply( 'cancelled', __( 'Ticket ist storniert.', 'multichannel' ), $t );
		}
		if ( $t['checked_in_at'] ) {
			self::log( (int) $t['id'], 'duplicate' );
			return self::reply( 'duplicate', __( 'Achtung: Dieses Ticket wurde schon eingecheckt!', 'multichannel' ), $t );
		}
		if ( self::unpaid( $t ) ) {
			return self::reply( 'unpaid', __( 'Zahlung noch offen! Bitte klären.', 'multichannel' ), $t );
		}
		return self::reply( 'ready', __( 'Ticket gültig.', 'multichannel' ), $t );
	}

	// "ist da" setzen, atomar damit 2 Scans gleichzeitig nicht beide gewinnen
	public static function rest_checkin( WP_REST_Request $req ) {
		global $wpdb;
		if ( self::throttled() ) {
			return new WP_Error( 'mc_rate', __( 'Zu viele Scans in kurzer Zeit.', 'multichannel' ), array( 'status' => 429 ) );
		}
		$t = self::find( (string) $req['code'] );
		if ( ! $t ) {
			self::log( 0, 'invalid' );
			return self::reply( 'unknown', __( 'Ticket nicht gefunden.', 'multichannel' ) );
		}
		// stornierte zuerst, sonst kommt "Zahlung offen" bei stornierter Bestellung
		if ( 'cancelled' === $t['status'] ) {
			self::log( (int) $t['id'], 'cancelled' );
			return self::reply( 'cancelled', __( 'Ticket ist storniert.', 'multichannel' ), $t );
		}
		// Zahlung offen: nur Verwalter dürfen trotzdem einchecken
		if ( self::unpaid( $t ) && ! $t['checked_in_at'] ) {
			if ( empty( $req['force'] ) ) {
				self::log( (int) $t['id'], 'unpaid' );
				return self::reply( 'unpaid', __( 'Zahlung noch offen! Bitte klären.', 'multichannel' ), $t );
			}
			if ( ! current_user_can( 'mc_manage_tickets' ) ) {
				return new WP_Error( 'mc_forbidden', __( 'Dafür fehlt dir das Recht.', 'multichannel' ), array( 'status' => 403 ) );
			}
		}
		$done = $wpdb->query( // phpcs:ignore WordPress.DB
			$wpdb->prepare(
				'UPDATE ' . MC_DB::t( 'tickets' ) . " SET checked_in_at = %s, checked_in_by = %d WHERE id = %d AND status = 'valid' AND checked_in_at IS NULL",
				MC_DB::now(),
				get_current_user_id(),
				(int) $t['id']
			)
		);
		$t = self::find( (string) $t['code'] );
		if ( 1 === (int) $done ) {
			self::log( (int) $t['id'], 'ok' );
			return self::reply( 'ok', __( 'Eingecheckt. Viel Spaß!', 'multichannel' ), $t );
		}
		if ( 'cancelled' === $t['status'] ) {
			self::log( (int) $t['id'], 'cancelled' );
			return self::reply( 'cancelled', __( 'Ticket ist storniert.', 'multichannel' ), $t );
		}
		self::log( (int) $t['id'], 'duplicate' );
		return self::reply( 'duplicate', __( 'Achtung: Dieses Ticket wurde schon eingecheckt!', 'multichannel' ), $t );
	}

	// "ist da" zurück, nur Verwalter
	public static function rest_undo( WP_REST_Request $req ) {
		global $wpdb;
		if ( self::throttled() ) {
			return new WP_Error( 'mc_rate', __( 'Zu viele Scans in kurzer Zeit.', 'multichannel' ), array( 'status' => 429 ) );
		}
		$t = self::find( (string) $req['code'] );
		if ( ! $t ) {
			return self::reply( 'unknown', __( 'Ticket nicht gefunden.', 'multichannel' ) );
		}
		$wpdb->update( MC_DB::t( 'tickets' ), array( 'checked_in_at' => null, 'checked_in_by' => 0 ), array( 'id' => (int) $t['id'] ), array( '%s', '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		self::log( (int) $t['id'], 'undo' );
		MC_DB::audit( 'checkin_undo', 'ticket', (int) $t['id'] );
		return self::reply( 'undone', __( 'Check-in zurückgenommen.', 'multichannel' ), self::find( (string) $t['code'] ) );
	}
}
