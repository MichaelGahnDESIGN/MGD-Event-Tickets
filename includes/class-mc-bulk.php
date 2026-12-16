<?php
defined( 'ABSPATH' ) || exit;

/* Sammelaktionen (Bulk) Admin-Listen: Programm, Partner, Tickets, Warteliste, Rabatt-Codes
   Checkboxen hängen per form-Attribut an eigenem Formular, sonst stören die Einzel-Formulare in den Zeilen */
class MC_Bulk {

	const MAX = 500;

	public static function init(): void {
		add_action( 'admin_post_mc_bulk', array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_mc_bulk_undo', array( __CLASS__, 'undo' ) );
	}

	// Recht pro Liste
	private static function cap( string $kind ): string {
		$map = array(
			'session' => 'mc_manage_program',
			'partner' => 'mc_manage_partners',
			'ticket'  => 'mc_manage_tickets',
			'wait'    => 'mc_manage_tickets',
			'coupon'  => 'edit_shop_coupons',
		);
		return $map[ $kind ] ?? '';
	}

	// Leiste über Tabelle, $ops Wert => Name, del-Werte fragen nach
	public static function bar( string $kind, array $ops ): void {
		$id = 'mc-bulk-' . $kind;
		echo '<form id="' . esc_attr( $id ) . '" class="mc-bulk" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="mc_bulk"><input type="hidden" name="kind" value="' . esc_attr( $kind ) . '">';
		wp_nonce_field( 'mc_bulk' );
		echo '<select name="op" aria-label="' . esc_attr__( 'Sammelaktion', 'multichannel' ) . '"><option value="">' . esc_html__( 'Sammelaktion für Auswahl …', 'multichannel' ) . '</option>';
		foreach ( $ops as $v => $l ) {
			echo '<option value="' . esc_attr( $v ) . '"' . ( 0 === strpos( (string) $v, 'del' ) ? ' data-danger="1"' : '' ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select> <button class="button">' . esc_html__( 'Anwenden', 'multichannel' ) . '</button> <span class="mc-muted mc-bulk-n"></span></form>';
	}

	// Checkbox Kopf (alle)
	public static function all( string $kind ): string {
		return '<input type="checkbox" class="mc-bulk-all" data-form="mc-bulk-' . esc_attr( $kind ) . '" aria-label="' . esc_attr__( 'Alle auswählen', 'multichannel' ) . '">';
	}

	// Checkbox Zeile, $label = Name für Vorschau vorm Löschen
	public static function cb( string $kind, int $id, string $label = '' ): string {
		return '<input type="checkbox" class="mc-bulk-cb" name="ids[]" value="' . esc_attr( $id ) . '" data-label="' . esc_attr( $label ) . '" form="mc-bulk-' . esc_attr( $kind ) . '">';
	}

	// Tabelle pro Liste fürs Backup
	private static function tkey( string $kind ): string {
		$map = array( 'session' => 'sessions', 'partner' => 'partners', 'ticket' => 'tickets', 'wait' => 'waitlist' );
		return $map[ $kind ] ?? '';
	}

	private static function undo_key(): string {
		return 'mc_undo_' . get_current_user_id();
	}

	// Backup vor Sammelaktion, 1 Std gültig
	private static function snap( string $kind, array $ids, string $op ): void {
		global $wpdb;
		$snap = array( 'kind' => $kind, 'n' => count( $ids ), 'op' => $op, 'rows' => array(), 'links' => array(), 'post' => array() );
		if ( 'coupon' === $kind ) {
			foreach ( $ids as $id ) {
				if ( 'shop_coupon' === get_post_type( $id ) ) { // nur echte Rabatt-Codes merken
					$snap['post'][ $id ] = get_post_status( $id );
				}
			}
		} elseif ( self::tkey( $kind ) ) {
			$in = self::in( $ids );
			$cols = ( 'del' !== $op && 'remind' !== $op ) ? ( array( 'ticket' => ( 'unprint' === $op ? 'id, badge_printed_at' : 'id, checked_in_at, checked_in_by' ), 'partner' => 'id, visible, package_id, tier, event_year' )[ $kind ] ?? '*' ) : '*'; // nur Spalten die die Aktion ändert (sonst werden spätere Änderungen überschrieben)
			$snap['rows'] = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT ' . $cols . ' FROM ' . MC_DB::t( self::tkey( $kind ) ) . " WHERE id IN ({$in})", $ids ), ARRAY_A ); // phpcs:ignore WordPress.DB
			if ( 'session' === $kind ) {
				$snap['links'] = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . MC_DB::t( 'session_speaker' ) . " WHERE session_id IN ({$in})", $ids ), ARRAY_A ); // phpcs:ignore WordPress.DB
			}
		}
		set_transient( self::undo_key(), $snap, HOUR_IN_SECONDS );
	}

	// Rückgängig-Knopf, kommt unter jede Meldung
	public static function undo_box(): void {
		$s = get_transient( self::undo_key() );
		if ( ! is_array( $s ) ) {
			return;
		}
		echo '<form class="mc-flash mc-flash-ok" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mc_bulk_undo">';
		wp_nonce_field( 'mc_bulk_undo' );
		/* translators: %d: Anzahl */
		echo esc_html( sprintf( __( 'Letzte Sammelaktion: %d Einträge.', 'multichannel' ), (int) $s['n'] ) ) . ' <button class="button">' . esc_html__( 'Rückgängig', 'multichannel' ) . '</button></form>';
	}

	public static function undo(): void {
		check_admin_referer( 'mc_bulk_undo' );
		$s = get_transient( self::undo_key() );
		$back = wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=multichannel' );
		if ( ! is_array( $s ) || ! current_user_can( self::cap( (string) $s['kind'] ) ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		global $wpdb;
		$n = 0;
		if ( $s['post'] ) {
			foreach ( $s['post'] as $id => $st ) {
				if ( 'shop_coupon' !== get_post_type( (int) $id ) || ! current_user_can( 'edit_shop_coupon', (int) $id ) ) { // Rechte Check pro Code
					continue;
				}
				if ( 'trash' === get_post_status( (int) $id ) ) {
					wp_untrash_post( (int) $id );
				}
				wp_update_post( array( 'ID' => (int) $id, 'post_status' => $st ) );
				++$n;
			}
		}
		$t = self::tkey( (string) $s['kind'] );
		foreach ( $s['rows'] as $r ) {
			$tb = MC_DB::t( $t );
			$ex = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$tb} WHERE id = %d", $r['id'] ) ); // phpcs:ignore WordPress.DB
			$ex ? $wpdb->update( $tb, $r, array( 'id' => $r['id'] ) ) : $wpdb->insert( $tb, $r ); // phpcs:ignore WordPress.DB
			++$n;
		}
		foreach ( $s['links'] as $l ) {
			$wpdb->replace( MC_DB::t( 'session_speaker' ), $l ); // phpcs:ignore WordPress.DB
		}
		delete_transient( self::undo_key() );
		MC_DB::audit( 'bulk_undo_' . $s['kind'], (string) $s['kind'], 0, (string) $n );
		/* translators: %d: Anzahl */
		MC_Actions::flash( 'ok', sprintf( __( 'Rückgängig gemacht (%d Einträge).', 'multichannel' ), $n ) );
		wp_safe_redirect( $back );
		exit;
	}

	private static function in( array $ids ): string {
		return implode( ',', array_fill( 0, count( $ids ), '%d' ) );
	}

	public static function handle(): void {
		$kind = isset( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : '';
		$cap  = self::cap( $kind );
		if ( '' === $cap || ! current_user_can( $cap ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mc_bulk' );
		$back = wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=multichannel' );
		$op   = isset( $_POST['op'] ) ? sanitize_text_field( wp_unslash( $_POST['op'] ) ) : '';
		$ids  = isset( $_POST['ids'] ) && is_array( $_POST['ids'] ) ? array_map( 'absint', wp_unslash( $_POST['ids'] ) ) : array();
		$ids  = array_slice( array_values( array_unique( array_filter( $ids ) ) ), 0, self::MAX );
		if ( '' === $op || ! $ids ) {
			MC_Actions::flash( 'error', __( 'Bitte Einträge ankreuzen und eine Sammelaktion wählen.', 'multichannel' ) );
			wp_safe_redirect( $back );
			exit;
		}
		self::snap( $kind, $ids, $op );
		$n = (int) call_user_func( array( __CLASS__, 'do_' . $kind ), $op, $ids );
		if ( ! $n || 'remind' === $op ) { // Mails sind raus, das lässt sich nicht zurückdrehen
			delete_transient( self::undo_key() );
		}
		MC_DB::audit( 'bulk_' . $kind . '_' . substr( preg_replace( '/[^a-z0-9_:]/', '', $op ), 0, 30 ), $kind, 0, (string) $n );
		/* translators: %d: Anzahl */
		MC_Actions::flash( $n ? 'ok' : 'error', $n ? sprintf( __( 'Sammelaktion erledigt (%d Einträge).', 'multichannel' ), $n ) : __( 'Nichts geändert.', 'multichannel' ) );
		wp_safe_redirect( $back );
		exit;
	}

	// Programmpunkte
	private static function do_session( string $op, array $ids ): int {
		global $wpdb;
		$t = MC_DB::t( 'sessions' );
		if ( 'live' === $op || 'draft' === $op ) {
			return (int) $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET status = %s WHERE id IN (" . self::in( $ids ) . ')', array_merge( array( $op ), $ids ) ) ); // phpcs:ignore WordPress.DB
		}
		if ( 0 === strpos( $op, 'stage:' ) && MC_Program::stage( (int) substr( $op, 6 ) ) ) {
			return (int) $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET stage_id = %d WHERE id IN (" . self::in( $ids ) . ')', array_merge( array( (int) substr( $op, 6 ) ), $ids ) ) ); // phpcs:ignore WordPress.DB
		}
		if ( 'del' === $op ) {
			array_map( array( 'MC_Program', 'delete_session' ), $ids );
			return count( $ids );
		}
		return 0;
	}

	// Partner
	private static function do_partner( string $op, array $ids ): int {
		global $wpdb;
		$t = MC_DB::t( 'partners' );
		if ( 'show' === $op || 'hide' === $op ) {
			return (int) $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET visible = %d WHERE id IN (" . self::in( $ids ) . ')', array_merge( array( 'show' === $op ? 1 : 0 ), $ids ) ) ); // phpcs:ignore WordPress.DB
		}
		if ( 0 === strpos( $op, 'pkg:' ) && ( 'pkg:0' === $op || MC_Partners::package( (int) substr( $op, 4 ) ) ) ) {
			return (int) $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET package_id = %d WHERE id IN (" . self::in( $ids ) . ')', array_merge( array( (int) substr( $op, 4 ) ), $ids ) ) ); // phpcs:ignore WordPress.DB
		}
		if ( 0 === strpos( $op, 'tier:' ) && isset( MC_Partners::tiers()[ substr( $op, 5 ) ] ) ) {
			return (int) $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET tier = %s WHERE id IN (" . self::in( $ids ) . ')', array_merge( array( substr( $op, 5 ) ), $ids ) ) ); // phpcs:ignore WordPress.DB
		}
		if ( 0 === strpos( $op, 'year:' ) && (int) substr( $op, 5 ) >= 2020 && (int) substr( $op, 5 ) <= 2100 ) {
			return (int) $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET event_year = %d WHERE id IN (" . self::in( $ids ) . ')', array_merge( array( (int) substr( $op, 5 ) ), $ids ) ) ); // phpcs:ignore WordPress.DB
		}
		if ( 'del' === $op ) {
			array_map( array( 'MC_Partners', 'delete' ), $ids );
			return count( $ids );
		}
		return 0;
	}

	// Tickets: Check-in von Hand setzen/zurück, stornierte bleiben wie sie sind
	private static function do_ticket( string $op, array $ids ): int {
		global $wpdb;
		$t = MC_DB::t( 'tickets' );
		if ( 'in' === $op ) {
			return (int) $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET checked_in_at = %s, checked_in_by = %d WHERE checked_in_at IS NULL AND status <> 'cancelled' AND id IN (" . self::in( $ids ) . ')', array_merge( array( MC_DB::now(), get_current_user_id() ), $ids ) ) ); // phpcs:ignore WordPress.DB
		}
		if ( 'out' === $op ) {
			return (int) $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET checked_in_at = NULL, checked_in_by = 0 WHERE checked_in_at IS NOT NULL AND id IN (" . self::in( $ids ) . ')', $ids ) ); // phpcs:ignore WordPress.DB
		}
		if ( 'remind' === $op ) {
			return MC_Attendee_Todo::remind_tickets( $ids ); // Erinnerung Teilnehmer, je Bestellung 1 Mail
		}
		if ( 'unprint' === $op ) {
			return (int) $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET badge_printed_at = NULL WHERE id IN (" . self::in( $ids ) . ')', $ids ) ); // phpcs:ignore WordPress.DB
		}
		return 0;
	}

	// Warteliste
	private static function do_wait( string $op, array $ids ): int {
		global $wpdb;
		$t = MC_DB::t( 'waitlist' );
		if ( 'done' === $op ) {
			return (int) $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET status = 'done' WHERE id IN (" . self::in( $ids ) . ')', $ids ) ); // phpcs:ignore WordPress.DB
		}
		if ( 'del' === $op ) {
			return (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$t} WHERE id IN (" . self::in( $ids ) . ')', $ids ) ); // phpcs:ignore WordPress.DB
		}
		return 0;
	}

	// Rabatt-Codes = WC-Gutscheine
	private static function do_coupon( string $op, array $ids ): int {
		$n = 0;
		foreach ( $ids as $id ) {
			if ( 'shop_coupon' !== get_post_type( $id ) || ! current_user_can( 'del' === $op ? 'delete_shop_coupon' : 'edit_shop_coupon', $id ) ) { // Rechte Check pro Code
				continue;
			}
			if ( 'del' === $op ) {
				MC_Coupons::delete( $id );
				++$n;
			} elseif ( 'pause' === $op || 'on' === $op ) {
				wp_update_post( array( 'ID' => $id, 'post_status' => 'on' === $op ? 'publish' : 'draft' ) );
				++$n;
			}
		}
		return $n;
	}
}
