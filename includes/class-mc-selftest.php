<?php
defined( 'ABSPATH' ) || exit;

// Selbsttest - Testbestellung > Tickets > QR > Check-in > Storno, danach alles wieder weg (Mails aus, Lager/Zähler zurückgesetzt)
// wp_redirect abfangen, sonst beendet der Formular-Handler den Test
class MC_Selftest_Stop extends Exception {}

class MC_Selftest {

	public static function init(): void {
		add_action( 'admin_post_mc_selftest', array( __CLASS__, 'run' ) );
	}

	// letzter Schritt als Spur, falls PHP komplett abstürzt
	private static function trace( string $t ): void {
		update_option( 'mc_selftest_trace', $t, false );
	}

	public static function trace_pub( string $t ): void {
		self::trace( $t );
	}

	private static function key(): string {
		return 'mc_selftest_' . get_current_user_id();
	}

	// Ergebnis letzte Prüfung (für Einstellungen)
	public static function show(): void {
		$r = get_transient( self::key() );
		$tr = (string) get_option( 'mc_selftest_trace', '' );
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="mc-actions-row"><input type="hidden" name="action" value="mc_selftest">';
		wp_nonce_field( 'mc_selftest' );
		echo '<button class="button">' . esc_html__( 'Selbsttest starten', 'multichannel' ) . '</button> <span class="mc-muted">' . esc_html__( 'Legt eine Testbestellung an, prüft Ticket, QR-Code, Check-in und Storno und löscht alles wieder. Es werden keine Mails verschickt.', 'multichannel' ) . '</span></form>';
		if ( ! is_array( $r ) && '' !== $tr ) {
			echo '<p class="mc-muted">' . esc_html( 'Letzter Lauf endete nach: ' . $tr ) . '</p>';
		}
		if ( is_array( $r ) ) {
			echo '<ul class="mc-selftest">';
			foreach ( $r as $row ) {
				echo '<li>' . ( $row[0] ? '✅ ' : '🚫 ' ) . esc_html( $row[1] ) . '</li>';
			}
			echo '</ul>';
		}
	}

	// Test starten
	public static function run(): void {
		if ( ! current_user_can( 'mc_settings' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mc_selftest' );
		// Selbsttest nur auf Dev (legt echte Bestellung an)
		if ( ! defined( 'MC_ALLOW_ANY_HOST' ) && ! MC_Hosts::is_dev() ) {
			wp_die( esc_html__( 'Der Selbsttest läuft nur auf der Dev-Seite.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		delete_transient( self::key() );
		self::trace( 'Start' );
		try {
			$r = self::steps();
		} catch ( Throwable $e ) {
			$r = array( array( false, 'Abbruch: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ')' ) );
		}
		set_transient( self::key(), $r, DAY_IN_SECONDS );
		MC_DB::audit( 'selftest', 'system', 0 );
		wp_safe_redirect( admin_url( 'admin.php?page=mc-einstellungen' ) );
		exit;
	}

	// Formular-Handler mit POST aufrufen > gibt Redirect-URL zurück
	public static function post( callable $fn, array $post ): string {
		self::trace( 'post ' . wp_json_encode( array_keys( $post ) ) );
		$keep = array( $_POST, $_REQUEST, $_SERVER['REQUEST_METHOD'] ?? null ); // phpcs:ignore WordPress.Security.NonceVerification
		$_POST    = $post;
		$_REQUEST = array_merge( $_REQUEST, $post );
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$hook = static function ( $l ) {
			throw new MC_Selftest_Stop( (string) $l );
		};
		add_filter( 'wp_redirect', $hook, 1 );
		$url = '';
		try {
			$fn();
		} catch ( MC_Selftest_Stop $e ) {
			$url = $e->getMessage();
		}
		remove_filter( 'wp_redirect', $hook, 1 );
		list( $_POST, $_REQUEST, $_SERVER['REQUEST_METHOD'] ) = $keep;
		return $url;
	}

	// Ticket Sammelaktion wie im Backend (mit Nonce), danach Zustand der Zeilen
	private static function bulk( string $kind, string $op, array $ids ): void {
		self::post( array( 'MC_Bulk', 'handle' ), array( 'kind' => $kind, 'op' => $op, 'ids' => $ids, '_wpnonce' => wp_create_nonce( 'mc_bulk' ) ) );
	}

	// alle Teilprüfungen
	private static function steps(): array {
		global $wpdb;
		$res = array();
		$ok  = static function ( bool $c, string $text ) use ( &$res ): bool {
			MC_Selftest::trace_pub( $text );
			$res[] = array( $c, $text );
			return $c;
		};
		$pids = MC_Tickets::product_ids();
		$prod = $pids ? wc_get_product( (int) $pids[0] ) : null;
		if ( ! $ok( (bool) $prod, 'Ticket-Produkt gewählt' ) ) {
			return $res;
		}
		$stock0 = $prod->get_manage_stock() ? $prod->get_stock_quantity() : null;
		$sales0 = (int) $prod->get_total_sales();
		$order  = null;
		$tids   = array();
		add_filter( 'pre_wp_mail', '__return_false' );
		try {
			$order = wc_create_order( array( 'status' => 'pending' ) );
			$order->add_product( $prod, 2 );
			$order->set_billing_first_name( 'Selbsttest' );
			$order->set_billing_last_name( 'Bitte löschen' );
			$order->set_billing_email( 'selbsttest@example.invalid' );
			$order->calculate_totals();
			$order->update_status( 'completed', 'Selbsttest' );
			$ok( (bool) $order->get_id(), 'Testbestellung angelegt (#' . $order->get_id() . ', 2 Tickets)' );

			$rows = MC_Tickets::for_order( $order->get_id() );
			$tids = wp_list_pluck( $rows, 'id' );
			$ok( 2 === count( $rows ), 'Bestellung erzeugt 2 Tickets' );
			$code = $rows ? (string) $rows[0]['code'] : '';
			$ok( 32 === strlen( $code ), 'Ticket hat einen 32-stelligen Code' );
			$ok( false !== strpos( MC_QR::svg( 'https://example.invalid/' . $code ), '<svg' ), 'QR-Code wird erzeugt' );
			$found = $code ? MC_Checkin::find( $code ) : null;
			$ok( $found && (int) $found['id'] === (int) $rows[0]['id'], 'Scanner findet das Ticket über den Code' );

			$call = static function ( string $c ) {
				$req = new WP_REST_Request( 'POST', '/multichannel/v1/checkin' );
				$req->set_param( 'code', $c );
				$d = rest_do_request( $req )->get_data();
				return is_array( $d ) && isset( $d['status'] ) ? (string) $d['status'] : 'fehler';
			};
			$ok( 'ok' === $call( $code ), 'Check-in klappt beim ersten Scan' );
			$ok( 'duplicate' === $call( $code ), 'Zweiter Scan wird als doppelt erkannt' );

			// Sammelaktionen an echten Tickets
			$tid = array_map( 'intval', $tids );
			self::bulk( 'ticket', 'in', $tid );
			$n1 = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . MC_DB::t( 'tickets' ) . ' WHERE checked_in_at IS NOT NULL AND id IN (' . implode( ',', $tid ) . ')' ); // phpcs:ignore WordPress.DB
			$ok( 2 === $n1, 'Sammelaktion „ist da“ markiert beide Tickets' );
			self::bulk( 'ticket', 'out', $tid );
			$n2 = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . MC_DB::t( 'tickets' ) . ' WHERE checked_in_at IS NOT NULL AND id IN (' . implode( ',', $tid ) . ')' ); // phpcs:ignore WordPress.DB
			$ok( 0 === $n2, 'Sammelaktion „Check-in zurücknehmen“ funktioniert' );
			self::bulk( 'ticket', 'in', $tid );
			self::post( array( 'MC_Bulk', 'undo' ), array( '_wpnonce' => wp_create_nonce( 'mc_bulk_undo' ) ) );
			$n3 = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . MC_DB::t( 'tickets' ) . ' WHERE checked_in_at IS NOT NULL AND id IN (' . implode( ',', $tid ) . ')' ); // phpcs:ignore WordPress.DB
			$ok( 0 === $n3, 'Rückgängig stellt den Zustand vor der Sammelaktion her' );
			$wpdb->query( 'UPDATE ' . MC_DB::t( 'tickets' ) . ' SET checked_in_at = NULL, checked_in_by = 0 WHERE id IN (' . implode( ',', $tid ) . ')' ); // phpcs:ignore WordPress.DB
			$order->update_status( 'cancelled', 'Selbsttest' );
			$after = MC_Tickets::for_order( $order->get_id() );
			$ok( count( $after ) > 0 && 'cancelled' === $after[0]['status'], 'Storno entwertet die Tickets' );
			$ok( 'cancelled' === $call( $code ), 'Stornierte Tickets lassen sich nicht einchecken' );
		} catch ( Throwable $e ) {
			$res[] = array( false, 'Abbruch: ' . $e->getMessage() );
		}
		// aufräumen
		if ( $order ) {
			$tids = array_unique( array_merge( $tids, wp_list_pluck( MC_Tickets::for_order( $order->get_id() ), 'id' ) ) );
			$order->delete( true );
		}
		if ( $tids ) {
			$in = implode( ',', array_map( 'absint', $tids ) );
			$wpdb->query( 'DELETE FROM ' . MC_DB::t( 'checkins' ) . " WHERE ticket_id IN ({$in})" ); // phpcs:ignore WordPress.DB
			$wpdb->query( 'DELETE FROM ' . MC_DB::t( 'tickets' ) . " WHERE id IN ({$in})" ); // phpcs:ignore WordPress.DB
		}
		if ( null !== $stock0 ) {
			wc_update_product_stock( $prod, $stock0, 'set' );
		}
		update_post_meta( $prod->get_id(), 'total_sales', $sales0 );
		remove_filter( 'pre_wp_mail', '__return_false' );
		$ok( true, 'Aufgeräumt: Testbestellung, Tickets, Lager und Verkaufszähler wie vorher' );
		return array_merge( $res, self::safe( 'sale_steps' ), self::safe( 'account_steps' ), self::safe( 'profile_steps' ) );
	}

	// Teilprüfung laufen lassen, Fehler als Ergebnis statt Absturz
	private static function safe( string $method ): array {
		try {
			self::trace( 'start ' . $method );
			return call_user_func( array( __CLASS__, $method ) );
		} catch ( Throwable $e ) {
			return array( array( false, 'Abbruch in ' . $method . ': ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ')' ) );
		}
	}

	// Einladung/Registrierung/Profil > class-mc-selftest-profiles.php
	private static function profile_steps(): array {
		return MC_Selftest_Profiles::steps();
	}

	// Verkaufszeit als Besucher (nicht eingeloggt): sichtbar, kaufbar, Shop-Abfrage
	private static function sale_steps(): array {
		$res  = array();
		$pids = MC_Tickets::product_ids();
		if ( ! $pids ) {
			return $res;
		}
		$pid  = (int) $pids[0];
		$prod = wc_get_product( $pid );
		$old  = array( get_post_meta( $pid, MC_Sale_Window::FROM, true ), get_post_meta( $pid, MC_Sale_Window::TO, true ) );
		$me   = get_current_user_id();
		$fmt  = MC_Sale_Window::FMT;
		$case = static function ( string $from, string $to ) use ( $pid, $prod, $fmt ): array {
			$from ? update_post_meta( $pid, MC_Sale_Window::FROM, $from ) : delete_post_meta( $pid, MC_Sale_Window::FROM );
			$to ? update_post_meta( $pid, MC_Sale_Window::TO, $to ) : delete_post_meta( $pid, MC_Sale_Window::TO );
			$vis  = (bool) apply_filters( 'woocommerce_product_is_visible', true, $pid );
			$buy  = (bool) apply_filters( 'woocommerce_is_purchasable', true, $prod );
			$args = array( 'post_type' => 'product', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => -1, 'meta_query' => array() ); // phpcs:ignore WordPress.DB.SlowDBQuery
			$q    = new WP_Query();
			$q->query_vars = $args;
			MC_Sale_Window::query( $q );
			$inq = in_array( $pid, (new WP_Query( $q->query_vars ))->posts, true );
			return array( $vis, $buy, $inq );
		};
		wp_set_current_user( 0 );
		$fut = wp_date( $fmt, time() + DAY_IN_SECONDS );
		$pas = wp_date( $fmt, time() - DAY_IN_SECONDS );
		$a   = $case( $fut, '' );
		$res[] = array( ! $a[0] && ! $a[1] && ! $a[2], 'Besucher: Ticket mit Start in der Zukunft ist unsichtbar, nicht kaufbar, nicht in der Shop-Liste' );
		$b   = $case( '', $pas );
		$res[] = array( ! $b[0] && ! $b[1] && ! $b[2], 'Besucher: abgelaufenes Ticket ist weg' );
		$c   = $case( $pas, $fut );
		$res[] = array( $c[0] && $c[1] && $c[2], 'Besucher: Ticket innerhalb der Zeit ist sichtbar und kaufbar' );
		$d   = $case( '', '' );
		$res[] = array( $d[0] && $d[1] && $d[2], 'Besucher: ohne Verkaufszeit ist das Ticket immer da' );
		wp_set_current_user( $me );
		$e   = $case( $fut, '' );
		$res[] = array( $e[0] && $e[1] && $e[2], 'Team (angemeldet) sieht und testet das Ticket trotzdem' );
		$old[0] ? update_post_meta( $pid, MC_Sale_Window::FROM, $old[0] ) : delete_post_meta( $pid, MC_Sale_Window::FROM );
		$old[1] ? update_post_meta( $pid, MC_Sale_Window::TO, $old[1] ) : delete_post_meta( $pid, MC_Sale_Window::TO );
		return $res;
	}

	// Kundenkonto - Einstellungen, Datenschutz-Anträge, Seite mit Cookie-Knopf
	private static function account_steps(): array {
		$res   = array();
		$me    = get_current_user_id();
		$login = 'mc_selftest_' . wp_generate_password( 6, false );
		$uid   = wp_insert_user( array( 'user_login' => $login, 'user_pass' => wp_generate_password( 24 ), 'user_email' => $login . '@example.invalid', 'role' => 'customer' ) );
		if ( is_wp_error( $uid ) ) {
			return array( array( false, 'Testkonto konnte nicht angelegt werden' ) );
		}
		$mails = array();
		add_filter(
			'pre_wp_mail',
			static function ( $r, $atts ) use ( &$mails ) {
				$mails[] = $atts;
				return true;
			},
			10,
			2
		);
		wp_set_current_user( $uid );
		// im Backend fehlen die Shop-Meldungen
		if ( ! function_exists( 'wc_add_notice' ) ) {
			include_once WC_ABSPATH . 'includes/wc-notice-functions.php';
		}
		if ( function_exists( 'wc_load_cart' ) && ! WC()->session ) {
			wc_load_cart();
		}
		try {
		$n   = static function () {
			return wp_create_nonce( 'mc_acc' );
		};
		$res[] = array( ! user_can( $uid, 'edit_posts' ) && ! MC_Access::may_backend( get_userdata( $uid ) ), 'Kunde hat kein Recht aufs Backend' );
		update_user_meta( $uid, MC_Favs::META, array() );
		self::post( array( 'MC_Account', 'handle' ), array( 'mc_acc' => 'save_settings', '_mcnonce' => $n() ) );
		$res[] = array( '1' === (string) get_user_meta( $uid, 'mc_favs_off', true ), 'Einstellung „Agenda im Konto speichern“ abschalten wird gespeichert' );
		self::post( array( 'MC_Account', 'handle' ), array( 'mc_acc' => 'save_settings', 'favs_on' => '1', '_mcnonce' => $n() ) );
		$res[] = array( '1' !== (string) get_user_meta( $uid, 'mc_favs_off', true ), 'Einstellung wieder einschalten klappt' );
		self::post( array( 'MC_Account', 'handle' ), array( 'mc_acc' => 'req_export', '_mcnonce' => $n() ) );
		$res[] = array( 1 === count( $mails ) && false !== strpos( (string) $mails[0]['message'], 'confirm_key' ), 'Antrag „Datenauskunft“ verschickt eine Bestätigungs-Mail mit Link' );
		self::post( array( 'MC_Account', 'handle' ), array( 'mc_acc' => 'req_erase', '_mcnonce' => $n() ) );
		$res[] = array( 2 === count( $mails ), 'Antrag „Löschung“ verschickt eine Bestätigungs-Mail mit Link' );
		self::post( array( 'MC_Account', 'handle' ), array( 'mc_acc' => 'req_export', '_mcnonce' => 'falsch' ) );
		$res[] = array( 2 === count( $mails ), 'Falsche Prüfnummer (Nonce) wird abgelehnt' );
		$reqs = get_posts( array( 'post_type' => 'user_request', 'post_status' => 'any', 'title' => $login . '@example.invalid', 'numberposts' => 10 ) );
		$res[] = array( 2 === count( $reqs ), 'Beide Anträge stehen als „wartet auf Bestätigung“ im Backend (Werkzeuge)' );
		ob_start();
		MC_Account::page_privacy();
		$html = ob_get_clean();
		$res[] = array( false !== strpos( $html, 'cmplz-show-banner' ) && false !== strpos( $html, 'Deine Anträge' ), 'Datenschutz-Seite zeigt Cookie-Knopf und die eigenen Anträge' );
		} catch ( Throwable $e ) {
			$res[] = array( false, 'Abbruch: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ')' );
		}
		// aufräumen
		foreach ( get_posts( array( 'post_type' => 'user_request', 'post_status' => 'any', 'title' => $login . '@example.invalid', 'numberposts' => 20 ) ) as $r ) {
			wp_delete_post( $r->ID, true );
		}
		wp_set_current_user( $me );
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $uid );
		$res[] = array( ! get_userdata( $uid ), 'Testkonto und Anträge wieder gelöscht' );
		return $res;
	}
}
