<?php
defined( 'ABSPATH' ) || exit;

// Storno- und Änderungsanfragen laufen über das Veranstaltungsteam.
class MC_Ticket_Requests {

	// Merkt die tatsächlich gerenderte Germanized-Bestellbestätigung für diese Ausgabe.
	private static ?WC_Order $confirmation_notice_order = null;

	public static function init(): void {
		// WooCommerce verwendet diesen Filter für den Stornolink und die serverseitige Prüfung.
		add_filter( 'woocommerce_valid_order_statuses_for_cancel', array( __CLASS__, 'cancel_statuses' ), PHP_INT_MAX, 2 );
		add_filter( 'woocommerce_my_account_my_orders_actions', array( __CLASS__, 'account_actions' ), PHP_INT_MAX, 2 );
		add_action( 'woocommerce_review_order_before_submit', array( __CLASS__, 'checkout_notice' ), 6 );
		add_action( 'woocommerce_order_details_after_order_table', array( __CLASS__, 'order_notice' ), 15 );
		add_action( 'woocommerce_email_before_order_table', array( __CLASS__, 'email_notice' ), 15, 4 );
		add_filter( 'woocommerce_gzd_order_confirmation_email_text', array( __CLASS__, 'confirmation_notice' ), PHP_INT_MAX, 2 );
		add_action( 'admin_post_mc_ticket_withdraw', array( __CLASS__, 'withdraw' ) );
		add_action( 'admin_post_nopriv_mc_ticket_withdraw', array( __CLASS__, 'withdraw' ) );
	}

	// Auch unbezahlte Bestellungen ohne angelegte Ticket-Datensätze erkennen.
	public static function is_ticket_order( $order ): bool {
		if ( ! $order instanceof WC_Order ) {
			return false;
		}
		$ids = MC_Tickets::product_ids();
		foreach ( $order->get_items() as $item ) {
			if ( in_array( (int) $item->get_product_id(), $ids, true ) ) {
				return true;
			}
		}
		return ! empty( MC_Tickets::for_order( $order->get_id() ) );
	}

	public static function cancel_statuses( array $statuses, $order ): array {
		return self::is_ticket_order( $order ) ? array() : $statuses;
	}

	public static function account_actions( array $actions, $order ): array {
		if ( self::is_ticket_order( $order ) ) {
			unset( $actions['cancel'] );
			if ( ! $order->has_status( array( 'cancelled', 'refunded' ) ) ) {
				$actions['mc_request'] = array( 'url' => self::contact_url(), 'name' => __( 'Storno / Änderung anfragen', 'multichannel' ) );
			}
		}
		return $actions;
	}

	public static function contact_url(): string {
		return home_url( '/kontakt/' );
	}

	public static function notice(): string {
		return __( 'Stornierungen sind nur auf Anfrage möglich. Nach dem Speichern der Ticketdaten sind auch Änderungen (z. B. Teilnehmer, Verpflegung oder Namensschild) nur auf Anfrage möglich. Bitte wende dich mit deiner Bestellnummer an unser Veranstaltungsteam.', 'multichannel' );
	}

	private static function notice_html(): string {
		return '<p class="mc-ticket-request-hint"><strong>' . esc_html__( 'Storno und Ticketänderungen', 'multichannel' ) . '</strong><br>' . esc_html( self::notice() ) . ' <a href="' . esc_url( self::contact_url() ) . '">' . esc_html__( 'Kontakt zum Veranstaltungsteam', 'multichannel' ) . '</a></p>';
	}

	public static function checkout_notice(): void {
		if ( MC_Meal::units() ) {
			echo self::notice_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- gesäubertes HTML
		}
	}

	public static function order_notice( $order ): void {
		if ( self::is_ticket_order( $order ) && ! $order->has_status( array( 'cancelled', 'refunded' ) ) ) {
			echo self::notice_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- gesäubertes HTML
		}
	}

	// Germanized blendet diesen Text oberhalb der Bestelltabelle ein. Nur wenn dort der
	// gesonderte Anfrage-Hinweis gerendert wurde, entfällt der zusätzliche Hinweis am Ende.
	public static function confirmation_notice( string $text, $order ): string {
		self::$confirmation_notice_order = $order instanceof WC_Order && false !== strpos( $text, 'mc-ticket-request-summary' ) && false !== strpos( $text, 'nur auf Anfrage' ) ? $order : null;
		return $text;
	}

	public static function email_notice( $order, $sent_to_admin, $plain_text, $email ): void {
		$has_confirmation_notice = $order === self::$confirmation_notice_order;
		self::$confirmation_notice_order = null;
		if ( $sent_to_admin || ! $email || ! self::is_ticket_order( $order ) || $order->has_status( array( 'cancelled', 'refunded' ) ) ) {
			return;
		}
		if ( $has_confirmation_notice && 'customer_processing_order' === ( $email->id ?? '' ) ) {
			return; // Der individuelle Hinweis steht bereits oberhalb der Bestelltabelle.
		}
		if ( $plain_text ) {
			echo "\n" . self::notice() . "\n" . esc_url_raw( self::contact_url() ) . "\n\n";
		} else {
			echo self::notice_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- gesäubertes HTML
		}
	}

	// Individuell gespeicherte Mailtexte behalten und den Pflicht-Hinweis anhängen.
	public static function append_to_mail( string $body ): string {
		if ( MC_Mail_Rich::is_marked( $body ) ) {
			return $body . self::notice_html();
		}
		return $body . "\n\n" . self::notice() . "\n" . self::contact_url();
	}

	// Freiwillige Einwilligungen können unabhängig von Ticketänderungen widerrufen werden.
	public static function withdrawal_form( WC_Order $order, array $ticket, string $return, int $number ): void {
		if ( self::editable( $ticket ) || 'valid' !== $ticket['status'] || ( empty( $ticket['info_ok'] ) && 'none' === $ticket['qr_mode'] ) ) {
			return;
		}
		?>
		<details class="mc-a-chg">
			<summary><?php echo esc_html( sprintf( __( 'Einwilligung widerrufen: Ticket %d', 'multichannel' ), $number ) ); ?></summary>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="mc_ticket_withdraw">
				<input type="hidden" name="id" value="<?php echo esc_attr( $order->get_id() ); ?>">
				<input type="hidden" name="key" value="<?php echo esc_attr( $order->get_order_key() ); ?>">
				<input type="hidden" name="ticket" value="<?php echo esc_attr( $ticket['id'] ); ?>">
				<input type="hidden" name="return" value="<?php echo esc_url( $return ); ?>">
				<?php wp_nonce_field( 'mc_withdraw_' . $order->get_id() ); ?>
				<?php if ( 'none' !== $ticket['qr_mode'] ) : ?><button class="button" type="submit" name="withdraw" value="qr"><?php esc_html_e( 'QR-Code / Kontaktkarte deaktivieren', 'multichannel' ); ?></button><?php endif; ?>
				<?php if ( ! empty( $ticket['info_ok'] ) ) : ?><button class="button" type="submit" name="withdraw" value="info"><?php esc_html_e( 'Einwilligung für Veranstaltungsinfos widerrufen', 'multichannel' ); ?></button><?php endif; ?>
			</form>
		</details>
		<?php
	}

	// Ausschließlich die gewählte Einwilligung zurücknehmen. Änderungen oder neue Einwilligungen sind hier ausgeschlossen.
	public static function withdraw(): void {
		$id = absint( $_POST['id'] ?? 0 );
		$tid = absint( $_POST['ticket'] ?? 0 );
		$key = sanitize_text_field( wp_unslash( $_POST['key'] ?? '' ) );
		$order = wc_get_order( $id );
		if ( ! $order || ! MC_WC::can_access( $order, $key ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ?? '' ) ), 'mc_withdraw_' . $id ) ) {
			wp_die( esc_html__( 'Kein Zugriff auf diese Bestellung.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		$action = sanitize_key( wp_unslash( $_POST['withdraw'] ?? '' ) );
		if ( ! in_array( $action, array( 'qr', 'info' ), true ) ) {
			wp_die( esc_html__( 'Ungültige Anfrage.', 'multichannel' ), '', array( 'response' => 400 ) );
		}
		$success = false;
		global $wpdb;
		foreach ( MC_Tickets::for_order( $id ) as $ticket ) {
			if ( (int) $ticket['id'] !== $tid || 'valid' !== $ticket['status'] ) {
				continue;
			}
			$where = array( 'id' => $tid, 'order_id' => $id, 'status' => 'valid' );
			if ( 'qr' === $action ) {
				$updated = $wpdb->update( MC_DB::t( 'tickets' ), array( 'qr_mode' => 'none', 'qr_url' => '' ), $where + array( 'qr_mode' => $ticket['qr_mode'] ) );
				$success = false !== $updated;
				if ( 1 === $updated && 'vcard' === $ticket['qr_mode'] ) {
					MC_Privacy::consent( $ticket['attendee_email'] ?: $order->get_billing_email(), 'vcard', false );
				}
			} elseif ( 'info' === $action ) {
				$success = false !== $wpdb->update( MC_DB::t( 'tickets' ), array( 'info_ok' => 0 ), $where );
			}
			break;
		}
		wp_safe_redirect( add_query_arg( $success ? 'mc_saved' : 'mc_save_err', 1, wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['return'] ?? '' ) ), $order->get_view_order_url() ) ) );
		exit;
	}

	// Der Name kennzeichnet bereits ausgefüllte Tickets, auch aus älteren Bestellungen.
	public static function editable( array $ticket ): bool {
		return '' === trim( (string) $ticket['attendee_name'] ) && empty( $ticket['checked_in_at'] ) && empty( $ticket['anonymized_at'] ) && 'valid' === $ticket['status'];
	}
}
