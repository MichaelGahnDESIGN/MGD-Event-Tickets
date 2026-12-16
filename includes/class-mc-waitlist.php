<?php
defined( 'ABSPATH' ) || exit;

// Warteliste für ausverkaufte Tickets - Formular auf Produktseite, Benachrichtigung, Verwaltung
class MC_Waitlist {

	public static function init(): void {
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'form' ), 31 );
		add_action( 'admin_post_nopriv_mc_wl_join', array( __CLASS__, 'join' ) );
		add_action( 'admin_post_mc_wl_join', array( __CLASS__, 'join' ) );
		add_action( 'woocommerce_product_set_stock', array( __CLASS__, 'on_stock' ), 20, 1 );
		add_action( 'woocommerce_update_product', array( __CLASS__, 'on_update' ), 20, 1 );
		add_action( 'mc_hourly', array( __CLASS__, 'process_all' ) );
		add_action( 'template_redirect', array( __CLASS__, 'confirm' ), 1 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	// CSS/JS fürs Formular
	public static function assets(): void {
		if ( function_exists( 'is_product' ) && is_product() ) {
			wp_enqueue_style( 'mc-front', MC_URL . 'assets/front.css', array(), MC_VERSION );
		}
	}

	// wie viele Tickets noch frei? null = unbegrenzt/unbekannt, 0 = ausverkauft
	public static function available( WC_Product $p ): ?int {
		if ( ! $p->is_in_stock() ) {
			return 0;
		}
		if ( $p->managing_stock() && null !== $p->get_stock_quantity() ) {
			return max( 0, (int) $p->get_stock_quantity() );
		}
		return null;
	}

	// ---- Formular Produktseite
	public static function form(): void {
		global $product;
		if ( ! $product instanceof WC_Product || ! in_array( $product->get_id(), MC_Tickets::product_ids(), true ) || 0 !== self::available( $product ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification
		$res = isset( $_GET['mc_wl'] ) ? sanitize_key( wp_unslash( $_GET['mc_wl'] ) ) : '';
		?>
		<section class="mc-attendees mc-waitlist">
			<h3><?php esc_html_e( 'Ausverkauft? Auf die Warteliste', 'multichannel' ); ?></h3>
			<?php if ( 'ok' === $res ) : ?><p class="mc-a-ok"><?php esc_html_e( 'Fast geschafft: Wir haben dir eine E-Mail geschickt. Bitte klicke dort auf den Bestätigungs-Link, dann stehst du auf der Warteliste.', 'multichannel' ); ?></p>
			<?php elseif ( 'confirmed' === $res ) : ?><p class="mc-a-ok"><?php esc_html_e( 'Danke, deine E-Mail ist bestätigt. Du stehst auf der Warteliste und wir schreiben dir, sobald wieder Tickets frei sind.', 'multichannel' ); ?></p>
			<?php elseif ( '' !== $res ) : ?><p class="mc-a-flash"><?php esc_html_e( 'Das hat nicht geklappt. Bitte alle Felder ausfüllen und der Datenschutzhinweis zustimmen.', 'multichannel' ); ?></p><?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mc-a-ticket">
				<input type="hidden" name="action" value="mc_wl_join"><input type="hidden" name="product_id" value="<?php echo esc_attr( $product->get_id() ); ?>"><input type="hidden" name="return" value="<?php echo esc_url( get_permalink( $product->get_id() ) ); ?>">
				<?php wp_nonce_field( 'mc_wl_join' ); ?>
				<div style="position:absolute;left:-9999px" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
				<label><?php esc_html_e( 'Name', 'multichannel' ); ?><input type="text" name="name" required autocomplete="name"></label>
				<label><?php esc_html_e( 'E-Mail', 'multichannel' ); ?><input type="email" name="email" required autocomplete="email"></label>
				<label><?php esc_html_e( 'Wie viele Tickets?', 'multichannel' ); ?><input type="number" name="qty" min="1" max="10" value="1"></label>
				<label class="mc-wide"><input type="checkbox" name="consent" value="1" required> <?php esc_html_e( 'Ich möchte per E-Mail benachrichtigt werden, wenn Tickets frei werden. Meine Angaben werden dafür gespeichert und nach der Veranstaltung gelöscht. Siehe Datenschutzerklärung.', 'multichannel' ); ?></label>
				<p class="mc-wide"><button type="submit" class="button"><?php esc_html_e( 'Auf die Warteliste', 'multichannel' ); ?></button></p>
			</form>
		</section>
		<?php
	}

	// Anmeldung
	public static function join(): void {
		$return = isset( $_POST['return'] ) ? esc_url_raw( wp_unslash( $_POST['return'] ) ) : home_url( '/' );
		$fail   = static function () use ( $return ) {
			wp_safe_redirect( add_query_arg( 'mc_wl', 'fail', $return ) );
			exit;
		};
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'mc_wl_join' ) || ! empty( $_POST['website'] ) ) {
			$fail();
		}
		// Bremse 10 Anmeldungen/Std pro Adresse
		$k = 'mc_wl_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
		$n = (int) get_transient( $k );
		if ( $n >= 10 ) {
			$fail();
		}
		set_transient( $k, $n + 1, HOUR_IN_SECONDS );

		$pid   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$name  = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$name  = trim( mb_substr( preg_replace( '~(https?://|www\.)\S*~i', '', $name ), 0, 60 ) ); // keine Links im Namen (landet in der Mail)
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$qty   = isset( $_POST['qty'] ) ? max( 1, min( 10, absint( $_POST['qty'] ) ) ) : 1;
		if ( ! in_array( $pid, MC_Tickets::product_ids(), true ) || '' === $name || ! is_email( $email ) || empty( $_POST['consent'] ) ) {
			$fail();
		}
		global $wpdb;
		$t   = MC_DB::t( 'waitlist' );
		$old = $wpdb->get_row( $wpdb->prepare( "SELECT id, status FROM {$t} WHERE product_id = %d AND email = %s AND status IN ('waiting','pending')", $pid, strtolower( $email ) ), ARRAY_A ); // phpcs:ignore WordPress.DB
		if ( $old && 'waiting' === $old['status'] ) {
			// schon bestätigt: nichts ändern und keine Mail (sonst sieht man ob die Adresse bekannt ist, und fremde Einträge bleiben heil)
		} else {
			// Double-Opt-In, Eintrag zählt erst nach Klick auf den Mail-Link
			if ( $old ) {
				$wid = (int) $old['id'];
				$wpdb->update( $t, array( 'qty' => $qty, 'name' => $name, 'created_at' => MC_DB::now() ), array( 'id' => $wid ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			} else {
				$wpdb->insert( $t, array( 'product_id' => $pid, 'name' => $name, 'email' => strtolower( $email ), 'qty' => $qty, 'status' => 'pending', 'created_at' => MC_DB::now() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wid = (int) $wpdb->insert_id;
			}
			// pro Adresse höchstens 1 Bestätigungsmail pro Stunde (gegen Mail-Bombing)
			$mk = 'mc_wlm_' . md5( strtolower( $email ) );
			if ( $wid && ! get_transient( $mk ) ) {
				set_transient( $mk, 1, HOUR_IN_SECONDS );
				self::mail_confirm( $wid, $name, strtolower( $email ), $pid );
			}
		}
		wp_safe_redirect( add_query_arg( 'mc_wl', 'ok', $return ) );
		exit;
	}

	// ---- Double-Opt-In
	// Standardtexte der 2 Mails (im Backend änderbar). Platzhalter {name} {event} {ticket} {link}
	public static function defaults(): array {
		return array(
			'wl_confirm_subject' => 'Bitte bestätigen: Warteliste für den {event}',
			'wl_confirm_body'    => "Hallo {name},\n\ndu (oder jemand mit deiner E-Mail-Adresse) hast dich für den {event} auf die Warteliste eingetragen ({ticket}).\n\nBitte bestätige mit diesem Link:\n{link}\n\nWenn du das nicht warst, ignoriere diese E-Mail einfach. Dann passiert nichts und wir löschen deine Adresse nach zwei Tagen wieder.",
			'wl_notify_subject'  => 'Tickets für den {event} wieder verfügbar',
			'wl_notify_body'     => "Hallo {name},\n\ngute Nachrichten: Für den {event} sind wieder Tickets frei ({ticket}).\n\nHier kannst du bestellen:\n{link}\n\nBitte beeil dich, die Tickets sind nur begrenzt verfügbar und nicht reserviert.\n\nDu bekommst diese E-Mail, weil du dich auf die Warteliste eingetragen hast.",
		);
	}

	private static function text( string $key, string $name, string $ticket, string $link ): string {
		$t = trim( (string) MC_DB::setting( $key, '' ) );
		if ( '' === $t ) {
			$t = self::defaults()[ $key ];
		}
		if ( MC_Mail_Rich::is_rich( $t ) ) { // Text aus dem Editor
			return MC_Mail_Rich::MARK . MC_Mail_Rich::fill( $t, array( 'name' => $name, 'event' => MC_Event::name(), 'ticket' => $ticket, 'link' => $link ) );
		}
		return strtr( $t, array( '{name}' => $name, '{event}' => MC_Event::name(), '{ticket}' => $ticket, '{link}' => $link ) );
	}

	private static function token( int $id, string $email ): string {
		return hash_hmac( 'sha256', $id . '|' . strtolower( $email ), wp_salt( 'auth' ) );
	}

	private static function mail_confirm( int $id, string $name, string $email, int $pid ): void {
		$link = add_query_arg( array( 'mc_wl_confirm' => $id, 't' => self::token( $id, $email ) ), get_permalink( $pid ) );
		$tit  = get_the_title( $pid );
		$sj   = self::text( 'wl_confirm_subject', $name, $tit, $link );
		$body = self::text( 'wl_confirm_body', $name, $tit, $link );
		MC_Mail_Templates::block_if_off( 'waitlist_confirm', $sj, $body );
		wp_mail( $email, $sj, $body, array( 'Content-Type: text/plain; charset=UTF-8' ) );
	}

	// Klick auf Bestätigungs-Link
	public static function confirm(): void {
		// phpcs:ignore WordPress.Security.NonceVerification -- Token statt Nonce (Link per Mail)
		if ( ! isset( $_GET['mc_wl_confirm'], $_GET['t'] ) ) {
			return;
		}
		global $wpdb;
		$id  = absint( $_GET['mc_wl_confirm'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$tok = sanitize_text_field( wp_unslash( $_GET['t'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$t   = MC_DB::t( 'waitlist' );
		$w   = $id ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d", $id ), ARRAY_A ) : null; // phpcs:ignore WordPress.DB
		if ( ! $w || ! hash_equals( self::token( (int) $w['id'], (string) $w['email'] ), $tok ) ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}
		if ( 'pending' === $w['status'] ) {
			$wpdb->update( $t, array( 'status' => 'waiting', 'consent_at' => MC_DB::now() ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			MC_Privacy::consent( (string) $w['email'], 'waitlist', true );
		}
		wp_safe_redirect( add_query_arg( 'mc_wl', 'confirmed', get_permalink( (int) $w['product_id'] ) ) );
		exit;
	}

	// ---- Daten
	public static function rows( array $f = array() ): array {
		global $wpdb;
		$where = array( '1=1' );
		$args  = array();
		if ( ! empty( $f['product'] ) ) {
			$where[] = 'product_id = %d';
			$args[]  = (int) $f['product'];
		}
		if ( ! empty( $f['status'] ) ) {
			$where[] = 'status = %s';
			$args[]  = $f['status'];
		}
		if ( ! empty( $f['q'] ) ) {
			$where[] = '(name LIKE %s OR email LIKE %s)';
			$like    = '%' . $wpdb->esc_like( $f['q'] ) . '%';
			array_push( $args, $like, $like );
		}
		$sql = 'SELECT * FROM ' . MC_DB::t( 'waitlist' ) . ' WHERE ' . implode( ' AND ', $where ) . ' ORDER BY product_id, id LIMIT 1000'; // phpcs:ignore WordPress.DB
		return (array) ( $args ? $wpdb->get_results( $wpdb->prepare( $sql, $args ), ARRAY_A ) : $wpdb->get_results( $sql, ARRAY_A ) ); // phpcs:ignore WordPress.DB
	}

	// ---- Benachrichtigen
	public static function on_stock( $product ): void {
		if ( $product instanceof WC_Product && (bool) MC_DB::setting( 'waitlist_auto', 1 ) ) {
			self::process( $product->get_id() );
		}
	}

	public static function on_update( $id ): void {
		if ( (bool) MC_DB::setting( 'waitlist_auto', 1 ) ) {
			self::process( (int) $id );
		}
	}

	// alle Produkte durchgehen (Cron)
	public static function process_all(): void {
		global $wpdb;
		// unbestätigte nach 2 Tagen weg
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . MC_DB::t( 'waitlist' ) . " WHERE status = 'pending' AND created_at < DATE_SUB(%s, INTERVAL 2 DAY)", MC_DB::now() ) ); // phpcs:ignore WordPress.DB
		// 7 Tage nach dem Event weg, so steht es am Formular. Neuere Einträge (nächste Messe) bleiben
		$ev = (string) MC_DB::setting( 'event_date', '' );
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $ev ) && wp_date( 'Y-m-d' ) > gmdate( 'Y-m-d', strtotime( $ev . ' +7 days' ) ) ) {
			$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . MC_DB::t( 'waitlist' ) . ' WHERE created_at <= %s', $ev . ' 23:59:59' ) ); // phpcs:ignore WordPress.DB
		}
		if ( ! (bool) MC_DB::setting( 'waitlist_auto', 1 ) ) {
			return;
		}
		foreach ( (array) $wpdb->get_col( 'SELECT DISTINCT product_id FROM ' . MC_DB::t( 'waitlist' ) . " WHERE status = 'waiting'" ) as $pid ) { // phpcs:ignore WordPress.DB
			self::process( (int) $pid );
		}
	}

	// pro Produkt so viele Wartende (der Reihe nach) wie Tickets frei sind. Rückgabe = Anzahl Mails
	public static function process( int $pid, bool $force = false ): int {
		static $busy = array();
		if ( isset( $busy[ $pid ] ) || ! in_array( $pid, MC_Tickets::product_ids(), true ) ) {
			return 0;
		}
		$busy[ $pid ] = true;
		$p            = wc_get_product( $pid );
		if ( ! $p ) {
			return 0;
		}
		$free = self::available( $p );
		if ( 0 === $free ) {
			return 0;
		}
		global $wpdb;
		$t    = MC_DB::t( 'waitlist' );
		$sent = 0;
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE product_id = %d AND status = 'waiting' ORDER BY id ASC", $pid ), ARRAY_A ) as $w ) { // phpcs:ignore WordPress.DB
			if ( null !== $free && ( (int) $w['qty'] > $free ) ) {
				continue;
			}
			if ( self::mail( $w, $p ) ) {
				$wpdb->update( $t, array( 'status' => 'notified', 'notified_at' => MC_DB::now() ), array( 'id' => (int) $w['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				++$sent;
				if ( null !== $free ) {
					$free -= (int) $w['qty'];
					if ( $free <= 0 ) {
						break;
					}
				}
			}
		}
		return $sent;
	}

	private static function mail( array $w, WC_Product $p ): bool {
		$link = get_permalink( $p->get_id() );
		$hdr  = array( 'Content-Type: text/plain; charset=UTF-8' );
		$sj   = self::text( 'wl_notify_subject', $w['name'], $p->get_name(), $link );
		$body = self::text( 'wl_notify_body', $w['name'], $p->get_name(), $link );
		MC_Mail_Templates::block_if_off( 'waitlist_notify', $sj, $body );
		return wp_mail( $w['email'], $sj, $body, $hdr );
	}
}
