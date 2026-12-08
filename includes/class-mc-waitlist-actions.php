<?php
defined( 'ABSPATH' ) || exit;

// Warteliste - Aktionen im Admin
class MC_Waitlist_Actions {

	public static function init(): void {
		foreach ( array( 'notify', 'delete', 'done', 'csv', 'add' ) as $a ) {
			add_action( 'admin_post_mc_wl_' . $a, array( __CLASS__, $a ) );
		}
	}

	// Rechte + Nonce prüfen
	private static function guard( string $nonce ): void {
		if ( ! current_user_can( 'mc_manage_tickets' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $nonce );
	}

	private static function back(): void {
		wp_safe_redirect( admin_url( 'admin.php?page=mc-warteliste' ) );
		exit;
	}

	// Wartende eines Produkts jetzt benachrichtigen (so viele wie Tickets frei)
	public static function notify(): void {
		self::guard( 'mc_wl_notify' );
		$pid = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$n   = $pid ? MC_Waitlist::process( $pid, true ) : 0;
		MC_DB::audit( 'waitlist_notify', 'product', $pid );
		/* translators: %d: Anzahl */
		MC_Actions::flash( $n ? 'ok' : 'error', $n ? sprintf( __( '%d Personen benachrichtigt.', 'multichannel' ), $n ) : __( 'Niemand benachrichtigt: Es sind keine Tickets frei oder niemand wartet (mehr).', 'multichannel' ) );
		self::back();
	}

	public static function done(): void {
		self::guard( 'mc_wl_done' );
		global $wpdb;
		$wpdb->update( MC_DB::t( 'waitlist' ), array( 'status' => 'done' ), array( 'id' => isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		MC_Actions::flash( 'ok', __( 'Als erledigt markiert.', 'multichannel' ) );
		self::back();
	}

	public static function delete(): void {
		self::guard( 'mc_wl_delete' );
		global $wpdb;
		$wpdb->delete( MC_DB::t( 'waitlist' ), array( 'id' => isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		MC_DB::audit( 'waitlist_delete', 'waitlist', 0 );
		MC_Actions::flash( 'ok', __( 'Eintrag gelöscht.', 'multichannel' ) );
		self::back();
	}

	// von Hand eintragen (z.B. Anruf)
	public static function add(): void {
		self::guard( 'mc_wl_add' );
		global $wpdb;
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$pid   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		if ( ! is_email( $email ) || ! in_array( $pid, MC_Tickets::product_ids(), true ) ) {
			MC_Actions::flash( 'error', __( 'Bitte Produkt und gültige E-Mail wählen.', 'multichannel' ) );
			self::back();
		}
		$wpdb->insert( MC_DB::t( 'waitlist' ), array( 'product_id' => $pid, 'name' => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '', 'email' => strtolower( $email ), 'qty' => isset( $_POST['qty'] ) ? max( 1, min( 10, absint( $_POST['qty'] ) ) ) : 1, 'status' => 'waiting', 'consent_at' => MC_DB::now(), 'created_at' => MC_DB::now() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		MC_Actions::flash( 'ok', __( 'Eingetragen. Bitte nur mit Einverständnis der Person.', 'multichannel' ) );
		self::back();
	}

	public static function csv(): void {
		self::guard( 'mc_wl_csv' );
		MC_DB::audit( 'waitlist_csv', 'waitlist', 0 );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="warteliste-' . wp_date( 'Ymd' ) . '.csv"' );
		$o = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $o, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fputcsv( $o, array( 'Ticketart', 'Name', 'E-Mail', 'Anzahl', 'Status', 'Eingetragen', 'Benachrichtigt' ), ';', '"', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		foreach ( MC_Waitlist::rows() as $r ) {
			fputcsv( $o, array_map( array( 'MC_Export', 'safe' ), array( get_the_title( (int) $r['product_id'] ), $r['name'], $r['email'], $r['qty'], $r['status'], $r['created_at'], (string) $r['notified_at'] ) ), ';', '"', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		fclose( $o ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
}
