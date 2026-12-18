<?php
defined( 'ABSPATH' ) || exit;

// Anbindung WooCommerce - Tickets bei Bestellung, Teilnehmer-Formular
class MC_WC {

	public static function init(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				static function () {
					echo '<div class="notice notice-error"><p>' . esc_html( mc_brand() . ' braucht WooCommerce. Bitte WooCommerce aktivieren.' ) . '</p></div>';
				}
			);
			return;
		}
		MC_Ticket_Type::init(); // Produkttyp Ticket
		// Zahlart-Texte (Kasse + Seite Zahlungsarten) vom vobapay-Plugin überschreiben, die dortigen Standardtexte sind veraltet
		add_action(
			'woocommerce_init',
			static function () {
				$map = array(
					'vp_creditcard'  => __( 'Du gibst deine Kartendaten auf der sicheren Seite von vobapay ein. Wenn nötig, fragt deine Bank zur Sicherheit nach (3-D-Secure).', 'multichannel' ),
					'vp_paypal'      => __( 'Du wirst zu PayPal weitergeleitet und bestätigst dort die Zahlung.', 'multichannel' ),
					'vp_openbanking' => __( 'Du wählst deine Bank und gibst die Zahlung in deinem Online-Banking frei. Wir sehen deine IBAN nicht.', 'multichannel' ),
				);
				foreach ( WC()->payment_gateways()->payment_gateways() as $id => $g ) {
					if ( isset( $map[ $id ] ) ) {
						$g->description = $map[ $id ];
					}
				}
			},
			30
		);
		// Store-API Kasse zu, jede Methode ausser GET (sonst sind B2B-Haken und Teilnehmerfelder umgehbar)
		add_filter( 'rest_pre_dispatch', static function ( $r, $srv, $req ) {
			if ( 'GET' !== $req->get_method() && preg_match( '#^/wc/store(?:/v\d+)?/checkout#i', (string) $req->get_route() ) ) { // Gross/Klein egal, mit und ohne v1
				return new WP_Error( 'mc_checkout', 'Bitte die normale Kasse benutzen.', array( 'status' => 403 ) );
			}
			return $r;
		}, 10, 3 );
		MC_Checkout::init();
		MC_Ticket_Requests::init();
		MC_Vcard_Box::init();
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'on_status' ), 20, 3 );
		add_action(
			'woocommerce_order_refunded',
			static function ( $order_id ) {
				$o = wc_get_order( (int) $order_id );
				// nur bei aktiver Bestellung nachziehen, sonst wird ein Storno wieder aufgehoben
				if ( $o && in_array( $o->get_status(), MC_Tickets::active_statuses(), true ) ) {
					MC_Tickets::sync_order( $o ); // Teil-Erstattung > zu viele Tickets stornieren
				}
			},
			20
		);
		add_action( 'woocommerce_trash_order', array( 'MC_Tickets', 'cancel_order' ), 10, 1 );
		add_action(
			'woocommerce_untrash_order',
			static function ( $order_id ) {
				$o = wc_get_order( (int) $order_id );
				if ( $o && in_array( $o->get_status(), MC_Tickets::active_statuses(), true ) ) {
					MC_Tickets::sync_order( $o );
				}
			},
			20
		);
		add_action( 'woocommerce_before_delete_order', array( __CLASS__, 'on_delete' ), 10, 1 );
		add_action( 'woocommerce_order_details_after_order_table', array( __CLASS__, 'attendee_form' ), 20 );
		add_action( 'admin_post_nopriv_mc_attendees', array( __CLASS__, 'save_attendees' ) );
		add_action( 'admin_post_mc_attendees', array( __CLASS__, 'save_attendees' ) );
		add_action( 'admin_post_nopriv_mc_attendee_change', array( __CLASS__, 'attendee_change' ) );
		add_action( 'admin_post_mc_attendee_change', array( __CLASS__, 'attendee_change' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	// CSS/JS
	public static function assets(): void {
		if ( function_exists( 'is_account_page' ) && ( is_account_page() || is_order_received_page() ) ) {
			wp_enqueue_style( 'mc-front', MC_URL . 'assets/front.css', array(), MC_VERSION );
		}
	}

	// Bestellstatus geändert > Tickets anlegen oder entwerten
	public static function on_status( $order_id, $from, $to ): void {
		$order = wc_get_order( (int) $order_id );
		if ( ! $order ) {
			return;
		}
		if ( in_array( $to, MC_Tickets::active_statuses(), true ) ) {
			MC_Tickets::sync_order( $order );
		} elseif ( in_array( $to, array( 'cancelled', 'refunded', 'failed', 'trash' ), true ) ) {
			MC_Tickets::cancel_order( (int) $order_id );
		}
	}

	// Bestellung endgültig gelöscht (z.B. WC-Löschfrist) > Teilnehmerdaten anonymisieren
	public static function on_delete( $order_id ): void {
		$ids = wp_list_pluck( MC_Tickets::for_order( (int) $order_id ), 'id' );
		if ( $ids ) {
			MC_Tickets::cancel_order( (int) $order_id );
			MC_Privacy::anonymize( $ids );
		}
	}

	// darf die Person die Bestellung sehen? (Konto-Besitzer, Bestell-Key oder Verwalter)
	public static function can_access( WC_Order $order, string $key ): bool {
		if ( current_user_can( 'edit_shop_orders' ) || current_user_can( 'mc_manage_tickets' ) ) {
			return true;
		}
		if ( is_user_logged_in() && $order->get_customer_id() > 0 && $order->get_customer_id() === get_current_user_id() ) {
			return true;
		}
		return '' !== $key && hash_equals( (string) $order->get_order_key(), $key );
	}

	// Formular unter Bestellübersicht (Danke-Seite + Mein Konto)
	public static function attendee_form( $order, string $back = '' ): void {
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		// Codes nur für Besteller / Team, nicht bei "Bestellung verfolgen". $back kommt aus Mein-Tickets (schon geprüft)
		// phpcs:ignore WordPress.Security.NonceVerification
		$url_key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		if ( '' === $back && ! self::can_access( $order, is_order_received_page() ? $url_key : '' ) ) {
			return;
		}
		$tickets = MC_Tickets::for_order( $order->get_id() );
		if ( empty( $tickets ) ) {
			return;
		}
		$return = '' !== $back ? $back : ( is_order_received_page() ? $order->get_checkout_order_received_url() : $order->get_view_order_url() );
		// phpcs:ignore WordPress.Security.NonceVerification
		$saved = isset( $_GET['mc_saved'] );
		// Einlass-Code (QR, Code, Ticket als PDF) auf "Bestellung eingegangen": Einstellung, Standard aus. Kundenkonto zeigt ihn immer
		$show_entry = ! is_order_received_page() || (bool) MC_DB::setting( 'entry_online', 0 );
		?>
		<section class="mc-attendees">
			<h2><?php esc_html_e( 'Deine Tickets', 'multichannel' ); ?></h2>
			<?php if ( isset( $_GET['mc_vc_fehlt'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?><p class="mc-a-hint" style="color:#b00020"><?php esc_html_e( 'Das Ticket wurde noch nicht gespeichert. Bitte den Haken im pinken Rahmen („Link" oder „vCard") setzen.', 'multichannel' ); ?></p><?php endif; ?>
			<?php if ( isset( $_GET['mc_qr_err'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?><p class="mc-a-hint" style="color:#b00020"><?php echo esc_html( sprintf( /* translators: Ticketnummern */ __( 'Ticket %s wurde noch nicht gespeichert: Bei „Link" brauchen wir eine gültige Website (mit https://, höchstens 100 Zeichen), bei „Kontaktkarte" Name und E-Mail.', 'multichannel' ), sanitize_text_field( wp_unslash( $_GET['mc_qr_err'] ) ) ) ); ?></p><?php endif; ?>
				<?php if ( $saved ) : ?><p class="mc-a-ok"><?php esc_html_e( 'Gespeichert.', 'multichannel' ); ?></p><?php endif; ?>
			<?php if ( isset( $_GET['mc_save_err'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?><p class="mc-a-hint" role="alert"><?php esc_html_e( 'Ein Ticket konnte nicht gespeichert werden. Bitte prüfe Name, Firma, E-Mail und Verpflegung. Bereits gespeicherte Tickets können nur auf Anfrage geändert werden.', 'multichannel' ); ?></p><?php endif; ?>
			<?php
			// phpcs:ignore WordPress.Security.NonceVerification
			$chg = isset( $_GET['mc_chg'] ) ? sanitize_key( wp_unslash( $_GET['mc_chg'] ) ) : '';
			if ( 'ok' === $chg ) :
				?><p class="mc-a-ok"><?php esc_html_e( 'Deine Anfrage ist angekommen. Wir prüfen sie und melden uns bei dir.', 'multichannel' ); ?></p><?php elseif ( 'bremse' === $chg ) : ?><p class="mc-a-hint" style="color:#b00020"><?php esc_html_e( 'Das waren gerade zu viele Anfragen. Bitte versuche es später noch einmal.', 'multichannel' ); ?></p><?php elseif ( '' !== $chg ) : ?><p class="mc-a-hint" style="color:#b00020"><?php esc_html_e( 'Die Anfrage konnte nicht gesendet werden. Bitte alle Felder ausfüllen und noch einmal versuchen.', 'multichannel' ); ?></p><?php endif; ?>
			<p><?php esc_html_e( 'Noch nicht ausgefüllte Tickets kannst du hier einmalig vervollständigen. Prüfe deine Angaben vor dem Speichern. Änderungen sind anschließend nur auf Anfrage möglich.', 'multichannel' ); ?> <a href="<?php echo esc_url( MC_Ticket_Requests::contact_url() ); ?>"><?php esc_html_e( 'Storno oder Änderung anfragen', 'multichannel' ); ?></a></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="mc_attendees">
				<input type="hidden" name="id" value="<?php echo esc_attr( $order->get_id() ); ?>">
				<input type="hidden" name="key" value="<?php echo esc_attr( $order->get_order_key() ); ?>">
				<input type="hidden" name="return" value="<?php echo esc_url( $return ); ?>">
				<?php wp_nonce_field( 'mc_attendees_' . $order->get_id() ); ?>
				<?php $has_editable = false; ?>
				<?php foreach ( $tickets as $n => $t ) : ?>
					<?php
					$locked = ! MC_Ticket_Requests::editable( $t );
					$has_editable = $has_editable || ! $locked;
					?>
					<fieldset class="mc-a-ticket" <?php disabled( $locked ); ?>>
						<legend><?php echo esc_html( sprintf( /* translators: 1: Nummer, 2: Produkt */ __( 'Ticket %1$d: %2$s', 'multichannel' ), $n + 1, get_the_title( (int) $t['product_id'] ) ) . ( '' !== (string) ( $t['ticket_no'] ?? '' ) ? ' – Nr. ' . $t['ticket_no'] : '' ) ); ?>
							<?php if ( 'cancelled' === $t['status'] ) : ?><em><?php esc_html_e( '(storniert)', 'multichannel' ); ?></em><?php endif; ?></legend>
						<h4 class="mc-a-grp"><?php esc_html_e( 'Teilnehmer', 'multichannel' ); ?></h4>
							<label><?php esc_html_e( 'Name', 'multichannel' ); ?><input type="text" name="ticket[<?php echo esc_attr( (int) $t['id'] ); ?>][name]" value="<?php echo esc_attr( $t['attendee_name'] ); ?>"></label>
						<label><?php esc_html_e( 'Firma', 'multichannel' ); ?><input type="text" name="ticket[<?php echo esc_attr( (int) $t['id'] ); ?>][company]" value="<?php echo esc_attr( $t['attendee_company'] ); ?>"></label>
						<label><?php esc_html_e( 'E-Mail des Teilnehmers', 'multichannel' ); ?><input type="email" name="ticket[<?php echo esc_attr( (int) $t['id'] ); ?>][email]" value="<?php echo esc_attr( $t['attendee_email'] ); ?>"></label>
						<?php if ( $locked && 'valid' === $t['status'] ) : ?><p class="mc-a-hint"><?php esc_html_e( 'Dieses Ticket ist für Änderungen gesperrt. Bitte wende dich für Änderungen an das Veranstaltungsteam.', 'multichannel' ); ?></p><?php endif; ?>
						<label class="mc-ck-info"><input type="checkbox" name="ticket[<?php echo esc_attr( (int) $t['id'] ); ?>][info_ok]" value="1" <?php checked( ! empty( $t['info_ok'] ) ); ?>> <?php esc_html_e( 'An diese Adresse dürfen wichtige Infos zur Veranstaltung gesendet werden', 'multichannel' ); ?></label>
						<h4 class="mc-a-grp"><?php esc_html_e( 'Verpflegung', 'multichannel' ); ?></h4>
							<?php if ( '' !== (string) ( $t['meal'] ?? '' ) ) : // schon gewählt = fest ?>
							<p class="mc-a-meal"><strong><?php echo esc_html( MC_Tickets::meal_label( (string) $t['meal'] ) ); ?></strong> <small><?php esc_html_e( '(bei der Bestellung gewählt, kann nur auf Anfrage geändert werden.)', 'multichannel' ); ?></small></p>
							<?php else : // alte Tickets ohne Wahl: einmal wählen ?>
							<label><?php esc_html_e( 'Was möchtest du essen? (danach nur auf Anfrage änderbar)', 'multichannel' ); ?><select name="ticket[<?php echo esc_attr( (int) $t['id'] ); ?>][meal]"><option value="">–</option><?php foreach ( MC_Tickets::meals() as $mk => $ml ) : ?><option value="<?php echo esc_attr( $mk ); ?>" <?php selected( (string) ( $t['meal'] ?? '' ), $mk ); ?>><?php echo esc_html( $ml ); ?></option><?php endforeach; ?></select></label>
							<?php endif; ?>
						<h4 class="mc-a-grp"><?php esc_html_e( 'Namensschild & Kontaktkarte (freiwillig)', 'multichannel' ); ?></h4>
							<label class="mc-ck-opt"><?php esc_html_e( 'Telefon (nur für die Kontaktkarte)', 'multichannel' ); ?><input type="tel" name="ticket[<?php echo esc_attr( (int) $t['id'] ); ?>][phone]" value="<?php echo esc_attr( $t['attendee_phone'] ); ?>"></label>
						<label><?php esc_html_e( 'QR-Code auf dem Namensschild', 'multichannel' ); ?>
							<select name="ticket[<?php echo esc_attr( (int) $t['id'] ); ?>][qr_mode]">
								<option value="none" <?php selected( $t['qr_mode'], 'none' ); ?>><?php esc_html_e( 'Kein QR-Code', 'multichannel' ); ?></option>
								<option value="url" <?php selected( $t['qr_mode'], 'url' ); ?>><?php esc_html_e( 'Link zu meiner Website', 'multichannel' ); ?></option>
								<option value="vcard" <?php selected( $t['qr_mode'], 'vcard' ); ?>><?php esc_html_e( 'Meine Kontaktkarte (vCard)', 'multichannel' ); ?></option>
							</select></label>
						<label class="mc-ck-opt"><?php esc_html_e( 'Website (für den Link oder die Kontaktkarte)', 'multichannel' ); ?><input type="url" placeholder="https://" name="ticket[<?php echo esc_attr( (int) $t['id'] ); ?>][qr_url]" value="<?php echo esc_attr( $t['qr_url'] ); ?>"></label>
						<?php echo MC_Vcard_Box::box( 'ticket[' . (int) $t['id'] . '][url_ok]', 'url' === $t['qr_mode'], 'ticket', 'url' ); // phpcs:ignore WordPress.Security.EscapeOutput -- eigenes HTML ?>
						<?php echo MC_Vcard_Box::box( 'ticket[' . (int) $t['id'] . '][vcard_ok]', 'vcard' === $t['qr_mode'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- eigenes HTML ?>
						<p class="mc-a-hint mc-a-qrhint" <?php echo 'none' === $t['qr_mode'] ? 'hidden' : ''; ?>><?php esc_html_e( 'Wer den QR-Code auf deinem Namensschild scannt, sieht deine Website bzw. kann deine Kontaktkarte speichern. Bei „Kontaktkarte" sind Name, Firma, E-Mail, Telefon und Website dann für jeden abrufbar, der den Code scannt. Bitte nur wählen, wenn du das möchtest.', 'multichannel' ); ?></p>
						<?php if ( ! $show_entry ) : // Einlass-Code auf der Online-Bestätigung aus (Einstellung), im Kundenkonto immer da ?>
						<?php elseif ( 'cancelled' !== $t['status'] && ! $order->is_paid() ) : ?>
							<p class="mc-a-hint"><?php esc_html_e( 'Der Einlass-QR-Code erscheint hier, sobald die Zahlung eingegangen ist.', 'multichannel' ); ?></p>
						<?php elseif ( 'cancelled' !== $t['status'] ) : ?>
							<div class="mc-a-qr">
								<?php echo MC_QR::svg( (string) $t['code'], 4 ); // phpcs:ignore WordPress.Security.EscapeOutput -- eigenes SVG ?>
								<span><?php esc_html_e( 'Dein Einlass-Code. Bitte am Eingang zeigen.', 'multichannel' ); ?><br><code><?php echo esc_html( implode( '-', str_split( substr( (string) $t['code'], 0, 12 ), 4 ) ) ); ?></code><br><a class="button" target="_blank" rel="noopener" href="<?php echo esc_url( MC_Ticket_Pdf::url( (int) $t['id'], $order ) ); ?>"><?php esc_html_e( 'Ticket als PDF', 'multichannel' ); ?></a></span>
							</div>
						<?php endif; ?>
					</fieldset>
				<?php endforeach; ?>
				<?php if ( $has_editable ) : ?><p><button type="submit" class="button"><?php esc_html_e( 'Ticketdaten verbindlich speichern', 'multichannel' ); ?></button></p><?php endif; ?>
			</form>
			<?php
			foreach ( $tickets as $n => $t ) {
				MC_Ticket_Requests::withdrawal_form( $order, $t, $return, $n + 1 );
				if ( $t['checked_in_at'] || 'cancelled' === $t['status'] || '' === trim( (string) $t['attendee_name'] ) ) {
					continue;
				}
				?>
				<details class="mc-a-chg">
					<summary><?php echo esc_html( sprintf( /* translators: %d: Nummer */ __( 'Teilnehmerwechsel anfragen: Ticket %d', 'multichannel' ), $n + 1 ) ); ?></summary>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="mc_attendee_change">
						<input type="hidden" name="id" value="<?php echo esc_attr( $order->get_id() ); ?>">
						<input type="hidden" name="key" value="<?php echo esc_attr( $order->get_order_key() ); ?>">
						<input type="hidden" name="ticket" value="<?php echo esc_attr( (int) $t['id'] ); ?>">
						<input type="hidden" name="return" value="<?php echo esc_url( $return ); ?>">
						<?php wp_nonce_field( 'mc_attchg_' . $order->get_id() ); ?>
						<p class="mc-a-hint"><?php echo esc_html( sprintf( /* translators: %s: Name */ __( 'Bisher eingetragen: %s. Wer soll stattdessen teilnehmen?', 'multichannel' ), (string) $t['attendee_name'] ) ); ?></p>
						<label><?php esc_html_e( 'Neuer Name', 'multichannel' ); ?><input type="text" name="new_name" required maxlength="120"></label>
						<label><?php esc_html_e( 'Firma', 'multichannel' ); ?><input type="text" name="new_company" maxlength="120"></label>
						<label><?php esc_html_e( 'E-Mail der neuen Person', 'multichannel' ); ?><input type="email" name="new_email" required></label>
						<label><?php esc_html_e( 'Nachricht an uns (optional)', 'multichannel' ); ?><textarea name="note" rows="2" maxlength="500"></textarea></label>
						<p><button type="submit" class="button"><?php esc_html_e( 'Anfrage senden', 'multichannel' ); ?></button></p>
					</form>
				</details>
				<?php
			}
			?>
		</section>
		<?php
	}

	// Anfrage Teilnehmerwechsel: Mail ans Team, Notiz an der Bestellung, im Backend ändert das Team den Teilnehmer
	public static function attendee_change(): void {
		$id     = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$key    = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
		$tid    = isset( $_POST['ticket'] ) ? absint( $_POST['ticket'] ) : 0;
		$return = isset( $_POST['return'] ) ? esc_url_raw( wp_unslash( $_POST['return'] ) ) : home_url( '/' );
		if ( 0 !== strpos( $return, trailingslashit( home_url() ) ) ) {
			$return = home_url( '/' );
		}
		$go = static function ( string $st ) use ( $return ) {
			wp_safe_redirect( add_query_arg( 'mc_chg', $st, $return ) );
			exit;
		};
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'mc_attchg_' . $id ) ) {
			$go( 'err' );
		}
		$order = wc_get_order( $id );
		if ( ! $order || ! self::can_access( $order, $key ) ) {
			wp_die( esc_html__( 'Kein Zugriff auf diese Bestellung.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		// Bremse: 10 Anfragen / Stunde pro Adresse
		$lk = 'mc_chg_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
		$ln = (int) get_transient( $lk );
		set_transient( $lk, $ln + 1, HOUR_IN_SECONDS );
		if ( $ln >= 10 ) {
			$go( 'bremse' );
		}
		$ticket = null;
		foreach ( MC_Tickets::for_order( $id ) as $t ) {
			if ( (int) $t['id'] === $tid ) {
				$ticket = $t;
			}
		}
		$name  = sanitize_text_field( wp_unslash( $_POST['new_name'] ?? '' ) );
		$comp  = sanitize_text_field( wp_unslash( $_POST['new_company'] ?? '' ) );
		$mail  = sanitize_email( wp_unslash( $_POST['new_email'] ?? '' ) );
		$note  = sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) );
		if ( ! $ticket || $ticket['checked_in_at'] || 'cancelled' === $ticket['status'] || '' === $name || ! is_email( $mail ) ) {
			$go( 'err' );
		}
		$to = MC_Mail_Routing::team();
		if ( '' === $to ) {
			$to = (string) get_option( 'admin_email' );
		}
		$no  = '' !== (string) ( $ticket['ticket_no'] ?? '' ) ? (string) $ticket['ticket_no'] : '#' . (int) $ticket['id'];
		$t   = MC_Mail_Templates::render(
			'attendee_change_team',
			array(
				'bestellung' => (string) $order->get_order_number(),
				'ticket'     => $no,
				'kaeufer'    => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() . ( '' !== $order->get_billing_company() ? ', ' . $order->get_billing_company() : '' ) ),
				'alt'        => trim( (string) $ticket['attendee_name'] . ' / ' . (string) $ticket['attendee_company'] . ' / ' . (string) $ticket['attendee_email'] ),
				'neu'        => trim( $name . ' / ' . $comp . ' / ' . $mail ),
				'nachricht'  => '' !== $note ? $note : '-',
				'link'       => admin_url( 'admin.php?page=mc-tickets' ),
			)
		);
		$buyer = sanitize_email( (string) $order->get_billing_email() );
		$hdr   = is_email( $buyer ) ? array( 'Reply-To: ' . str_replace( array( ',', ';', '<', '>', '"' ), ' ', trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) ) . ' <' . $buyer . '>' ) : array();
		$sent  = wp_mail( $to, $t['subject'], $t['body'], $hdr );
		$order->add_order_note( sprintf( 'Teilnehmerwechsel angefragt (Ticket %s): neu %s', $no, trim( $name . ' / ' . $comp . ' / ' . $mail ) ) );
		MC_DB::audit( 'attendee_change_request', 'ticket', (int) $ticket['id'] );
		$go( $sent ? 'ok' : 'err' );
	}

	// Teilnehmer speichern
	public static function save_attendees(): void {
		$id     = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$key    = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
		$return = isset( $_POST['return'] ) ? esc_url_raw( wp_unslash( $_POST['return'] ) ) : home_url( '/' );
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'mc_attendees_' . $id ) ) {
			wp_die( esc_html__( 'Die Seite war zu lange offen. Bitte zurück und noch einmal versuchen.', 'multichannel' ), '', array( 'response' => 403, 'back_link' => true ) );
		}
		$order = wc_get_order( $id );
		if ( ! $order || ! self::can_access( $order, $key ) ) {
			wp_die( esc_html__( 'Kein Zugriff auf diese Bestellung.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		global $wpdb;
		$posted = ( isset( $_POST['ticket'] ) && is_array( $_POST['ticket'] ) ) ? wp_unslash( $_POST['ticket'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$vcard_fehlt = false;
		$qr_err      = array();
		$nr          = 0;
		$saved       = false;
		$save_err    = false;
		foreach ( MC_Tickets::for_order( $id ) as $t ) {
			++$nr;
			if ( ! isset( $posted[ $t['id'] ] ) || ! is_array( $posted[ $t['id'] ] ) ) {
				continue;
			}
			if ( ! MC_Ticket_Requests::editable( $t ) ) {
				$save_err = true;
				continue;
			}
			$p     = array_map( static function ( $v ) { return is_scalar( $v ) ? (string) $v : ''; }, $posted[ $t['id'] ] ); // nur Text, keine Listen
			$name = sanitize_text_field( $p['name'] ?? '' );
			if ( '' === trim( $name ) ) {
				continue; // Leere Tickets bleiben für die erstmalige Personalisierung offen.
			}
			$email = sanitize_email( $p['email'] ?? '' );
			$company = sanitize_text_field( $p['company'] ?? '' );
			$meal = '' !== (string) ( $t['meal'] ?? '' ) ? (string) $t['meal'] : (string) ( $p['meal'] ?? '' );
			if ( '' === $company || ! is_email( $email ) || ! isset( MC_Tickets::meals()[ $meal ] ) ) {
				$save_err = true;
				continue; // Erst speichern, wenn die Pflichtangaben vollständig sind.
			}
			$mode  = in_array( $p['qr_mode'] ?? '', array( 'url', 'vcard' ), true ) ? $p['qr_mode'] : 'none';
			$url   = esc_url_raw( trim( (string) ( $p['qr_url'] ?? '' ) ), array( 'http', 'https' ) );
			if ( '' !== MC_Vcard_Box::qr_error( $mode, $url, (string) ( $p['name'] ?? '' ), $email ) ) { // gleiche Regeln wie in der Kasse
				$qr_err[] = $nr;
				continue; // Fehler korrigieren können, bevor das Ticket endgültig gespeichert wird.
			}
			if ( 'none' === $mode ) { // ohne QR keine Zusatzfelder
				$url = '';
			}
			// vCard nur mit Haken (neu gewählt) - sonst aus lassen + Hinweis
			if ( 'url' === $mode && 'url' !== $t['qr_mode'] && empty( $p['url_ok'] ) || 'vcard' === $mode && 'vcard' !== $t['qr_mode'] && empty( $p['vcard_ok'] ) ) {
				$vcard_fehlt = true;
				continue;
			}
			$updated = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				MC_DB::t( 'tickets' ),
				array(
					'attendee_name'    => $name,
					'attendee_company' => $company,
					'attendee_email'   => $email,
					'info_ok'          => ( is_email( $email ) && ! empty( $p['info_ok'] ) ) ? 1 : 0,
					'attendee_phone'   => sanitize_text_field( $p['phone'] ?? '' ),
					'qr_mode'          => $mode,
					'qr_url'           => $url,
					'meal'             => $meal, // einmal gewählt = fest
				),
				array(
					'id'       => (int) $t['id'],
					'order_id' => $id,
					// Atomar nur erstmalig speichern, auch bei parallelen Aufrufen.
					'attendee_name' => (string) $t['attendee_name'],
					'checked_in_at' => null,
					'anonymized_at' => null,
					'status' => 'valid',
				)
			);
			if ( 1 === $updated ) {
				$saved = true;
				// vCard = freiwillige Einwilligung, festhalten bzw. widerrufen
				// nur bei echter Änderung, Widerruf für die Mail die vorher am Ticket stand
				if ( 'vcard' === $mode && 'vcard' !== $t['qr_mode'] ) {
					MC_Privacy::consent( is_email( $email ) ? $email : (string) $order->get_billing_email(), 'vcard', true );
				} elseif ( 'vcard' !== $mode && 'vcard' === $t['qr_mode'] ) {
					MC_Privacy::consent( '' !== (string) $t['attendee_email'] ? (string) $t['attendee_email'] : (string) $order->get_billing_email(), 'vcard', false );
				}
			} else {
				$save_err = true;
			}
		}
		$q = array();
		if ( $saved ) {
			$q['mc_saved'] = 1;
		}
		if ( $save_err ) {
			$q['mc_save_err'] = 1;
		}
		if ( $vcard_fehlt ) {
			$q['mc_vc_fehlt'] = 1;
		}
		if ( $qr_err ) {
			$q['mc_qr_err'] = implode( ',', $qr_err );
		}
		wp_safe_redirect( add_query_arg( $q, $return ) );
		exit;
	}
}
