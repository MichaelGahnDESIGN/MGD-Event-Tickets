<?php
defined( 'ABSPATH' ) || exit;

// Ticket-Nummer 2027-0001 (Jahr der Messe + fortlaufend). Der geheime Code im QR bleibt extra und zufällig!
class MC_Ticket_No {

	// nächste Nummer, Zähler pro Jahr atomar in der DB (kein Doppel bei 2 Bestellungen gleichzeitig)
	public static function next(): string {
		global $wpdb;
		$y   = MC_Event::year();
		$key = 'mc_tno_' . $y;
		add_option( $key, 0, '', false );
		$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = LAST_INSERT_ID(option_value + 1) WHERE option_name = %s", $key ) ); // phpcs:ignore WordPress.DB
		$n = (int) $wpdb->get_var( 'SELECT LAST_INSERT_ID()' ); // phpcs:ignore WordPress.DB
		wp_cache_delete( $key, 'options' );
		wp_cache_delete( 'alloptions', 'options' );
		return self::format( (string) MC_DB::setting( 'ticket_prefix', '' ), $y, $n, (int) MC_DB::setting( 'ticket_digits', 4 ) );
	}

	// Format: [Präfix]Jahr-0001 (Standard ohne Präfix und 4 Stellen = wie bisher 2027-0001)
	public static function format( string $prefix, string $year, int $n, int $digits = 4 ): string {
		$prefix = substr( (string) preg_replace( '/[^A-Za-z0-9-]/', '', $prefix ), 0, 6 );
		$digits = max( 3, min( 6, $digits ) );
		return $prefix . $year . '-' . str_pad( (string) $n, $digits, '0', STR_PAD_LEFT );
	}

	// frisches Ticket bekommt seine Nummer (nur wenn noch keine da)
	public static function assign( int $id ): void {
		global $wpdb;
		$t = MC_DB::t( 'tickets' );
		if ( '' === (string) $wpdb->get_var( $wpdb->prepare( "SELECT ticket_no FROM {$t} WHERE id = %d", $id ) ) ) { // phpcs:ignore WordPress.DB
			$wpdb->update( $t, array( 'ticket_no' => self::next() ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
		}
	}

	// Zeile für Mails: Deine Ticket-Nummern: 2027-0001, 2027-0002 (leer wenn keine)
	public static function mail_line( int $order_id ): string {
		$n = array();
		foreach ( MC_Tickets::for_order( $order_id ) as $t ) {
			if ( '' !== (string) $t['ticket_no'] && 'cancelled' !== $t['status'] ) {
				$n[] = (string) $t['ticket_no'];
			}
		}
		return $n ? ( count( $n ) > 1 ? 'Deine Ticket-Nummern: ' : 'Deine Ticket-Nummer: ' ) . implode( ', ', $n ) . "\n\n" : '';
	}

	// alte Tickets ohne Nummer nachziehen (nach Update)
	public static function backfill(): void {
		global $wpdb;
		$t = MC_DB::t( 'tickets' );
		foreach ( (array) $wpdb->get_col( "SELECT id FROM {$t} WHERE ticket_no = '' ORDER BY id" ) as $id ) { // phpcs:ignore WordPress.DB
			self::assign( (int) $id );
		}
	}
}
