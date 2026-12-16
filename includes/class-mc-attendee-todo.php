<?php
defined( 'ABSPATH' ) || exit;

// Teilnehmer fehlen noch > Badge (!) am Profil Button, Menüpunkt oben, Erinnerungsmail 1x pro Woche
class MC_Attendee_Todo {

	const META_LAST = '_mc_remind_last';
	const DAYS      = 7;          // Abstand der Erinnerungen
	const FIRST_AFTER = 2;        // erste Mail frühestens nach x Tagen
	const MAX_PER_RUN = 40;       // pro Lauf, damit der Mailserver nicht glüht

	public static function init(): void {
		add_action( 'mc_hourly', array( __CLASS__, 'remind_all' ) );
		add_action( 'admin_post_mc_remind', array( __CLASS__, 'remind_post' ) );
		// Bestellmail: Block "So geht es weiter" (Teilnehmer, PDF, Einlass)
		add_action( 'woocommerce_email_before_order_table', array( __CLASS__, 'mail_steps' ), 20, 4 );
	}

	// Event vorbei = keine Mails mehr
	private static function over(): bool {
		return time() > MC_Event::over_ts();
	}

	// Bestellung => Anzahl Tickets ohne Namen
	private static function missing_by_order(): array {
		global $wpdb;
		$t    = MC_DB::t( 'tickets' );
		$rows = (array) $wpdb->get_results( "SELECT order_id, COUNT(*) AS n FROM {$t} WHERE status <> 'cancelled' AND TRIM(attendee_name) = '' GROUP BY order_id", ARRAY_A ); // phpcs:ignore WordPress.DB
		$out  = array();
		foreach ( $rows as $r ) {
			$out[ (int) $r['order_id'] ] = (int) $r['n'];
		}
		return $out;
	}

	// für den eingeloggten Kunden: array( Anzahl, Link zur Bestellung ) oder null
	public static function for_user( int $uid ): ?array {
		if ( $uid < 1 || ! function_exists( 'wc_get_orders' ) ) {
			return null;
		}
		$miss = self::missing_by_order();
		if ( empty( $miss ) ) {
			return null;
		}
		$orders = wc_get_orders( array( 'customer_id' => $uid, 'status' => MC_Tickets::active_statuses(), 'limit' => 50, 'orderby' => 'date', 'order' => 'ASC' ) );
		$n      = 0;
		$link   = '';
		foreach ( $orders as $o ) {
			if ( isset( $miss[ $o->get_id() ] ) ) {
				$n += $miss[ $o->get_id() ];
				if ( '' === $link ) {
					$link = wc_get_endpoint_url( 'meine-tickets', '', wc_get_page_permalink( 'myaccount' ) );
				}
			}
		}
		return $n > 0 ? array( $n, $link ) : null;
	}

	// Link in der Mail: mit Konto > Bestellung im Konto (Login wird automatisch verlangt), Gast > Danke-Seite mit Schlüssel
	public static function mail_link( WC_Order $o ): string {
		return $o->get_customer_id() > 0 ? wc_get_endpoint_url( 'meine-tickets', '', wc_get_page_permalink( 'myaccount' ) ) : $o->get_checkout_order_received_url();
	}

	// stündlich: fällige Erinnerungen verschicken
	public static function remind_all(): void {
		if ( self::over() || ! function_exists( 'wc_get_order' ) ) {
			return;
		}
		$sent = 0;
		foreach ( self::missing_by_order() as $oid => $n ) {
			if ( $sent >= self::MAX_PER_RUN ) {
				break;
			}
			$o = wc_get_order( $oid );
			if ( ! $o || ! in_array( $o->get_status(), MC_Tickets::active_statuses(), true ) ) {
				continue;
			}
			$mail = (string) $o->get_billing_email();
			if ( ! is_email( $mail ) ) {
				continue;
			}
			$last = (int) $o->get_meta( self::META_LAST );
			$ref  = $last > 0 ? $last : ( $o->get_date_created() ? $o->get_date_created()->getTimestamp() : time() );
			$wait = ( $last > 0 ? self::DAYS : self::FIRST_AFTER ) * DAY_IN_SECONDS;
			if ( time() - $ref < $wait ) {
				continue;
			}
			self::send( $o, $n );
			++$sent;
		}
	}

	// eine Erinnerung verschicken (Zeitplan und Knopf im Backend nutzen das gleiche)
	public static function send( WC_Order $o, int $n ): bool {
		$mail = (string) $o->get_billing_email();
		if ( ! is_email( $mail ) ) {
			return false;
		}
		// erst Zeitstempel, dann Mail (lieber eine zu wenig als doppelt)
		$o->update_meta_data( self::META_LAST, time() );
		$o->save_meta_data();
		$first = trim( (string) $o->get_billing_first_name() );
		$t     = MC_Mail_Templates::render(
			'attendee_reminder',
			array(
				'anrede'     => '' !== $first ? 'Hallo ' . $first : 'Hallo',
				'anzahl'     => $n,
				'tickets'    => 1 === $n ? '1 Ticket' : $n . ' Tickets',
				'bestellung' => '#' . $o->get_order_number(),
				'link'       => self::mail_link( $o ),
			)
		);
		return (bool) wp_mail( $mail, $t['subject'], $t['body'] );
	}

	// Backend: Erinnerung für eine Bestellung jetzt schicken, 1 = ok, 0 = nichts zu tun
	public static function remind_order( int $order_id ): int {
		$o = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : false;
		$n = self::missing_by_order()[ $order_id ] ?? 0;
		if ( ! $o || $n < 1 || ! in_array( $o->get_status(), MC_Tickets::active_statuses(), true ) ) {
			return 0;
		}
		return self::send( $o, $n ) ? 1 : 0;
	}

	// Sammelaktion: Ticket-IDs > je Bestellung höchstens 1 Mail
	public static function remind_tickets( array $ticket_ids ): int {
		global $wpdb;
		$ticket_ids = array_values( array_filter( array_map( 'absint', $ticket_ids ) ) );
		if ( ! $ticket_ids ) {
			return 0;
		}
		$t   = MC_DB::t( 'tickets' );
		$in  = implode( ',', array_fill( 0, count( $ticket_ids ), '%d' ) );
		$ord = (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT order_id FROM {$t} WHERE id IN ({$in})", $ticket_ids ) ); // phpcs:ignore WordPress.DB
		$sent = 0;
		foreach ( $ord as $oid ) {
			$sent += self::remind_order( (int) $oid );
		}
		return $sent;
	}

	// Knopf Einzelaktion
	public static function remind_post(): void {
		if ( ! current_user_can( 'mc_manage_tickets' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mc_remind' );
		$oid = isset( $_POST['order'] ) ? absint( $_POST['order'] ) : 0;
		$ok  = self::remind_order( $oid );
		MC_Actions::flash( $ok ? 'ok' : 'error', $ok ? __( 'Erinnerung verschickt.', 'multichannel' ) : __( 'Keine Erinnerung nötig oder keine gültige E-Mail-Adresse.', 'multichannel' ) );
		MC_DB::audit( 'attendee_remind', 'order', $oid );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=mc-tickets' ) );
		exit;
	}

	// Label + Knopf fürs Backend (Teilnehmer fehlen), leer wenn alles eingetragen
	public static function admin_cell( int $order_id, int $missing = -1, bool $btn = true ): string {
		$n = $missing >= 0 ? $missing : ( self::missing_by_order()[ $order_id ] ?? 0 );
		if ( $n < 1 ) {
			return '';
		}
		$o    = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : false;
		$last = $o ? (int) $o->get_meta( self::META_LAST ) : 0;
		$h    = '<span class="mc-tag mc-tag-warn">' . esc_html( $btn ? sprintf( /* translators: %d Anzahl */ _n( '%d Name fehlt', '%d Namen fehlen', $n, 'multichannel' ), $n ) : __( 'Name fehlt', 'multichannel' ) ) . '</span>';
		if ( $btn && current_user_can( 'mc_manage_tickets' ) ) {
			$h .= ' <form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline"><input type="hidden" name="action" value="mc_remind"><input type="hidden" name="order" value="' . (int) $order_id . '">'
				. wp_nonce_field( 'mc_remind', '_wpnonce', true, false ) . '<button class="button button-small">' . esc_html__( 'Erinnerung', 'multichannel' ) . '</button></form>';
		}
		if ( $btn && $last > 0 ) {
			$h .= ' <small class="mc-muted" style="display:block;margin-top:4px">' . esc_html( sprintf( /* translators: %s Datum */ __( 'zuletzt erinnert: %s', 'multichannel' ), wp_date( 'd.m.Y', $last ) ) ) . '</small>';
		}
		return $h;
	}

	// Tickets ohne Namen (für die Kachel)
	public static function missing_total(): int {
		return (int) array_sum( self::missing_by_order() );
	}

	// hat die Bestellung Tickets? (Positionen prüfen, die Ticket-Zeilen gibt es beim Mailversand evtl. noch nicht)
	private static function has_tickets( WC_Order $o ): bool {
		$ids = MC_Tickets::product_ids();
		foreach ( $o->get_items() as $item ) {
			if ( in_array( (int) $item->get_product_id(), $ids, true ) ) {
				return true;
			}
		}
		return false;
	}

	// Block in Bestellbestätigung + Rechnungsmail (Kunde): Text aus E-Mails > Texte (order_steps)
	public static function mail_steps( $order, $sent_to_admin = false, $plain_text = false, $email = null ): void {
		// Box "So geht es weiter" ist aus den Bestellmails raus (Wunsch Kunde) > Code bleibt, falls sie wiederkommt
		if ( ! apply_filters( 'mc_mail_steps_show', false ) ) {
			return;
		}
		if ( $sent_to_admin || ! $order instanceof WC_Order || ! $email || ! in_array( $email->id, array( 'customer_processing_order', 'customer_on_hold_order' ), true ) || ! self::has_tickets( $order ) ) {
			return;
		}
		$link = self::mail_link( $order );
		$t    = MC_Mail_Templates::render( 'order_steps', array( 'link' => $link ) );
		if ( MC_Mail_Rich::is_marked( $t['body'] ) ) { // Text aus dem Editor
			$rb = MC_Mail_Rich::unmark( $t['body'] );
			if ( $plain_text ) {
				echo "\n" . MC_Mail_Rich::to_plain( $rb ) . "\n\n";
				return;
			}
			$s = MC_Mail_Design::settings();
			echo '<div style="margin:0 0 24px;padding:16px 18px;border-left:4px solid ' . esc_attr( (string) $s['accent'] ) . ';background:#f6f6f9;border-radius:6px">' . MC_Mail_Rich::style( $rb, $s ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			return;
		}
		if ( $plain_text ) {
			echo "\n" . str_replace( '{link}', $link, $t['body'] ) . "\n\n";
			return;
		}
		$acc   = (string) MC_Mail_Design::settings()['accent'];
		$btn   = '<p style="margin:16px 0 4px"><a href="' . esc_url( $link ) . '" style="display:inline-block;background:' . esc_attr( $acc ) . ';color:#ffffff;text-decoration:none;font-weight:700;padding:12px 28px;border-radius:100px">' . esc_html__( 'Teilnehmer eintragen', 'multichannel' ) . '</a></p>';
		$parts = array_filter( array_map( 'trim', preg_split( '/\R{2,}/', trim( $t['body'] ) ) ) );
		$out   = '';
		foreach ( $parts as $p ) {
			if ( '{link}' === $p || $p === $link ) {
				$out .= $btn;
				continue;
			}
			$out .= '<p style="margin:0 0 10px">' . nl2br( esc_html( $p ) ) . '</p>';
		}
		echo '<div style="margin:0 0 24px;padding:16px 18px;border-left:4px solid ' . esc_attr( $acc ) . ';background:#f6f6f9;border-radius:6px">' . $out . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- oben maskiert
	}
}
