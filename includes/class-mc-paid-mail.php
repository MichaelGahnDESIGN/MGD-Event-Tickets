<?php
defined( 'ABSPATH' ) || exit;

// Mail "Ticket freigeschaltet" - einmal, wenn eine Rechnungs-Bestellung auf bezahlt springt (Wartestellung > In Bearbeitung / Abgeschlossen)
class MC_Paid_Mail {

	public static function init(): void {
		// erst nach dem Anlegen der Tickets (die kommen bei status_changed, Prio 20)
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'on_status' ), 30, 3 );
	}

	// Zahlung kommt an: vobapay macht pending/failed > bezahlt, Handarbeit im Backend on-hold > bezahlt
	public static function on_status( $order_id, $from, $to ): void {
		if ( in_array( $to, array( 'processing', 'completed' ), true ) && in_array( $from, array( 'on-hold', 'pending', 'failed' ), true ) ) {
			self::send( $order_id );
		}
	}

	// nur mit Tickets, nur einmal pro Bestellung
	public static function send( $order_id ): void {
		$o = wc_get_order( (int) $order_id );
		if ( ! $o || $o->get_meta( '_mc_paid_mail' ) || ! is_email( $o->get_billing_email() ) || ! MC_Tickets::for_order( $o->get_id() ) ) {
			return;
		}
		$link = $o->get_customer_id() > 0 ? wc_get_endpoint_url( 'meine-tickets', '', wc_get_page_permalink( 'myaccount' ) ) : $o->get_checkout_order_received_url();
		$name = trim( $o->get_billing_first_name() );
		$r    = MC_Mail_Templates::render( 'ticket_paid', array( 'anrede' => '' !== $name ? 'Hallo ' . $name : 'Hallo', 'link' => $link, 'nummern' => MC_Ticket_No::mail_line( $o->get_id() ) ) );
		$ok   = wp_mail( $o->get_billing_email(), $r['subject'], $r['body'] ); // Design kommt über MC_Mail_Design
		if ( $ok ) {
			$o->update_meta_data( '_mc_paid_mail', 1 );
			$o->save();
		}
	}
}
