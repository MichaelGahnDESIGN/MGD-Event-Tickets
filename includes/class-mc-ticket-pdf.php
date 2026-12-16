<?php
defined( 'ABSPATH' ) || exit;

/* Ticket als PDF (A4) mit QR-Code, Link im Käufer-Bereich "Ihre Tickets"
   Aufruf: admin-post.php?action=mc_ticket_pdf&id=<Ticket>&key=<Bestell-Schlüssel> */
class MC_Ticket_Pdf {

	// Farben für das PDF (ohne #), Standard wie bisher
	private static function dark(): string {
		return ltrim( MC_Colors::hex( 'dark', '#12111D' ), '#' );
	}

	private static function pink(): string {
		return ltrim( MC_Colors::hex( 'primary', '#D9076D' ), '#' );
	}

	public static function init(): void {
		add_action( 'admin_post_mc_ticket_pdf', array( __CLASS__, 'serve' ) );
		add_action( 'admin_post_nopriv_mc_ticket_pdf', array( __CLASS__, 'serve' ) );
	}

	// Link-Code pro Ticket (nicht mehr über den Bestell-Schlüssel, sonst kann man id +/- 1 abklopfen)
	private static function sig( int $ticket_id, string $code ): string {
		return hash_hmac( 'sha256', $ticket_id . '|' . $code, wp_salt( 'auth' ) );
	}

	public static function url( int $ticket_id, WC_Order $order ): string {
		global $wpdb;
		$code = (string) $wpdb->get_var( $wpdb->prepare( 'SELECT code FROM ' . MC_DB::t( 'tickets' ) . ' WHERE id = %d', $ticket_id ) ); // phpcs:ignore WordPress.DB
		return add_query_arg(
			array(
				'action' => 'mc_ticket_pdf',
				'id'     => $ticket_id,
				't'      => self::sig( $ticket_id, $code ),
			),
			admin_url( 'admin-post.php' )
		);
	}

	public static function serve(): void {
		global $wpdb;
		// phpcs:disable WordPress.Security.NonceVerification -- Zugriff über Bestell-Schlüssel / Konto
		$id  = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$sig = isset( $_GET['t'] ) ? sanitize_text_field( wp_unslash( $_GET['t'] ) ) : '';
		// phpcs:enable
		$t     = $id ? $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . MC_DB::t( 'tickets' ) . ' WHERE id = %d', $id ), ARRAY_A ) : null; // phpcs:ignore WordPress.DB
		$order = $t ? wc_get_order( (int) $t['order_id'] ) : null;
		// alles Unpassende sofort 404, sonst kann man Ticket-Nummern abklopfen
		if ( ! $t || ! $order || 'cancelled' === $t['status'] || ! ( ( '' !== $sig && hash_equals( self::sig( $id, (string) $t['code'] ), $sig ) ) || MC_WC::can_access( $order, '' ) ) || ! $order->is_paid() ) {
			wp_die( esc_html__( 'Ticket nicht gefunden oder noch nicht bezahlt.', 'multichannel' ), '', array( 'response' => 404 ) );
		}
		MC_DB::audit( 'ticket_pdf', 'ticket', $id );
		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: attachment; filename="ticket-' . ( preg_replace( '/[^A-Za-z0-9-]/', '', (string) ( $t['ticket_no'] ?? '' ) ) ?: (int) $t['id'] ) . '.pdf"' );
		header( 'X-Robots-Tag: noindex' );
		echo self::build( $t ); // phpcs:ignore WordPress.Security.EscapeOutput -- PDF-Daten
		exit;
	}

	public static function build( array $t ): string {
		$p     = new MC_PDF();
		$name  = MC_Event::name();
		$date  = MC_Event::date_iso();
		$place = MC_Event::location();
		$when  = date_i18n( 'j. F Y', (int) strtotime( $date ) );
		$p->add_page();
		// Kopf mit Rand, Drucker schneiden sonst ab, alles mittig
		$p->rect( 30, 30, 535, 150, self::dark() );
		$p->rect( 30, 180, 535, 6, self::pink() );
		$p->text_color( 'FFFFFF' );
		// Logo aus assets/ticket-logo.bin, sonst Name als Text
		if ( is_readable( MC_DIR . 'assets/ticket-logo.bin' ) ) {
			$p->image( MC_DIR . 'assets/ticket-logo.bin', 147.5, 48, 300 );
		} else {
			$p->text( 297.5, 90, $name, 34, true, 'c' );
		}
		$p->text( 297.5, 146, $when . '  |  ' . $place, 14, false, 'c' );
		$p->text( 297.5, 168, 'Eintrittskarte', 12, false, 'c' );
		// Ticketart + Person
		$p->text_color( self::dark() );
		$p->text( 297.5, 240, get_the_title( (int) $t['product_id'] ), 20, true, 'c' );
		$who = '' !== $t['attendee_name'] ? $t['attendee_name'] : 'Name noch nicht eingetragen';
		$sz  = 26;
		while ( $sz > 14 && $p->width( $who, $sz, true ) > 500 ) {
			--$sz;
		}
		$p->text( 297.5, 280, $who, $sz, true, 'c' );
		if ( '' !== $t['attendee_company'] ) {
			$p->text( 297.5, 307, $t['attendee_company'], 15, false, 'c' );
		}
		// QR, Modul für Modul als Rechteck
		$m    = MC_QR::matrix( (string) $t['code'] );
		$n    = count( $m );
		$mod  = floor( 230 / ( $n + 8 ) * 10 ) / 10;
		$box  = ( $n + 8 ) * $mod;
		$left = ( 595 - $box ) / 2;
		$top  = 350;
		$p->rect( $left, $top, $box, $box, 'FFFFFF' );
		foreach ( $m as $y => $row ) {
			foreach ( $row as $x => $on ) {
				if ( $on ) {
					$p->rect( $left + ( $x + 4 ) * $mod, $top + ( $y + 4 ) * $mod, $mod + 0.2, $mod + 0.2, '000000' );
				}
			}
		}
		$p->line( $left, $top, $left + $box, $top, 0.5 );
		$p->line( $left, $top + $box, $left + $box, $top + $box, 0.5 );
		$p->line( $left, $top, $left, $top + $box, 0.5 );
		$p->line( $left + $box, $top, $left + $box, $top + $box, 0.5 );
		$p->text( 297.5, $top + $box + 28, implode( '-', str_split( strtoupper( substr( (string) $t['code'], 0, 12 ) ), 4 ) ), 16, true, 'c' );
		if ( '' !== (string) ( $t['ticket_no'] ?? '' ) ) {
			$p->text( 297.5, $top + $box + 62, 'Ticket-Nr. ' . $t['ticket_no'], 12, false, 'c' );
		}
		$p->text( 297.5, $top + $box + 46, 'Diesen QR-Code am Einlass zeigen (Handy oder Ausdruck).', 11, false, 'c' );
		// Hinweise
		$y = $top + $box + 90;
		$p->line( 60, $y - 20, 535, $y - 20, 0.5 );
		foreach ( array( 'Das Ticket ist personengebunden. Bitte einen amtlichen Lichtbildausweis mitbringen.', 'Der Einlass beginnt um ' . MC_Event::doors() . ' Uhr. Jedes Ticket gilt nur für einen Einlass.', 'Anfahrt, Programm und Hausordnung: ' . MC_Event::host(), 'Veranstalter: ' . MC_Event::organizer() ) as $line ) {
			$p->text( 297.5, $y, $line, 11, false, 'c' );
			$y += 18;
		}
		return $p->output();
	}
}
