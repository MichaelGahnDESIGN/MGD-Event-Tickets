<?php
defined( 'ABSPATH' ) || exit;

// Test-Tickets zum Scanner-Testen > ohne Bestellung, ohne Rechnung, ohne Mail, Nummer TEST-001
// erkennbar an order_id = 0, hängen unter order_item_id 0 (seq zählt hoch)
class MC_Test_Ticket {

	public static function init(): void {
		foreach ( array( 'create', 'pdf', 'reset', 'delete' ) as $a ) {
			add_action( 'admin_post_mc_test_ticket_' . $a, array( __CLASS__, $a ) );
		}
	}

	private static function guard( string $nonce ): void {
		if ( ! current_user_can( 'mc_manage_tickets' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $nonce );
	}

	// alle Test-Tickets
	public static function all(): array {
		global $wpdb;
		return (array) $wpdb->get_results( 'SELECT * FROM ' . MC_DB::t( 'tickets' ) . " WHERE order_id = 0 AND ticket_no LIKE 'TEST-%' ORDER BY id", ARRAY_A ); // phpcs:ignore WordPress.DB
	}

	private static function get( int $id ): ?array {
		global $wpdb;
		$t = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . MC_DB::t( 'tickets' ) . " WHERE id = %d AND order_id = 0 AND ticket_no LIKE 'TEST-%%'", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return $t ? $t : null;
	}

	private static function back(): void {
		wp_safe_redirect( admin_url( 'admin.php?page=mc-checkin#mc-test-ticket' ) );
		exit;
	}

	public static function create(): void {
		self::guard( 'mc_test_ticket_create' );
		global $wpdb;
		$t    = MC_DB::t( 'tickets' );
		$seq  = 1 + (int) $wpdb->get_var( "SELECT MAX(seq) FROM {$t} WHERE order_item_id = 0" ); // phpcs:ignore WordPress.DB
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$pid  = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		if ( $pid && ! in_array( $pid, MC_Tickets::product_ids(), true ) ) {
			$pid = 0; // nur echte Ticket-Produkte
		}
		$ok = $wpdb->insert( // phpcs:ignore WordPress.DB
			$t,
			array(
				'order_id'         => 0,
				'order_item_id'    => 0,
				'seq'              => $seq,
				'product_id'       => $pid,
				'code'             => bin2hex( random_bytes( 16 ) ),
				'vcard_code'       => bin2hex( random_bytes( 16 ) ),
				'ticket_no'        => 'TEST-' . str_pad( (string) $seq, 3, '0', STR_PAD_LEFT ),
				'attendee_name'    => '' !== $name ? $name : __( 'Test Scanner', 'multichannel' ),
				'attendee_company' => __( 'Test-Ticket (nicht gültig)', 'multichannel' ),
				'status'           => 'valid',
				'created_at'       => MC_DB::now(),
			)
		);
		MC_DB::audit( 'test_ticket_create', 'ticket', (int) $wpdb->insert_id );
		MC_Actions::flash( $ok ? 'ok' : 'error', $ok ? __( 'Test-Ticket erzeugt. Scannen per QR unten oder als PDF.', 'multichannel' ) : __( 'Test-Ticket konnte nicht angelegt werden.', 'multichannel' ) );
		self::back();
	}

	// PDF wie beim echten Ticket
	public static function pdf(): void {
		self::guard( 'mc_test_ticket_pdf' );
		$t = self::get( isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0 );
		if ( ! $t ) {
			wp_die( esc_html__( 'Test-Ticket nicht gefunden.', 'multichannel' ), '', array( 'response' => 404 ) );
		}
		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: inline; filename="' . strtolower( $t['ticket_no'] ) . '.pdf"' );
		header( 'X-Robots-Tag: noindex' );
		echo MC_Ticket_PDF::build( $t ); // phpcs:ignore WordPress.Security.EscapeOutput -- PDF-Daten
		exit;
	}

	// Check-in zurücksetzen (zum mehrfach Testen)
	public static function reset(): void {
		self::guard( 'mc_test_ticket_reset' );
		$t = self::get( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 );
		if ( $t ) {
			global $wpdb;
			$wpdb->update( MC_DB::t( 'tickets' ), array( 'checked_in_at' => null, 'checked_in_by' => 0 ), array( 'id' => (int) $t['id'] ) ); // phpcs:ignore WordPress.DB
			MC_Actions::flash( 'ok', __( 'Check-in zurückgesetzt. Das Test-Ticket kann wieder gescannt werden.', 'multichannel' ) );
		}
		self::back();
	}

	// löschen, auch die Scan-Protokolle dazu
	public static function delete(): void {
		self::guard( 'mc_test_ticket_delete' );
		$t = self::get( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 );
		if ( $t ) {
			global $wpdb;
			$wpdb->delete( MC_DB::t( 'checkins' ), array( 'ticket_id' => (int) $t['id'] ) ); // phpcs:ignore WordPress.DB
			$wpdb->delete( MC_DB::t( 'tickets' ), array( 'id' => (int) $t['id'] ) ); // phpcs:ignore WordPress.DB
			MC_DB::audit( 'test_ticket_delete', 'ticket', (int) $t['id'] );
			MC_Actions::flash( 'ok', __( 'Test-Ticket gelöscht.', 'multichannel' ) );
		}
		self::back();
	}
}
