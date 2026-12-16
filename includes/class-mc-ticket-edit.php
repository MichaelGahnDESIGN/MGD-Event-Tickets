<?php
defined( 'ABSPATH' ) || exit;

// Teilnehmer im Backend ändern (Name, Firma, E-Mail, Telefon, Verpflegung) - Liste Multichannel > Tickets
class MC_Ticket_Edit {

	public static function init(): void {
		add_action( 'admin_post_mc_ticket_edit', array( __CLASS__, 'save' ) );
	}

	// kleines Formular unter dem Namen (aufklappbar)
	public static function form( array $r ): string {
		if ( ! current_user_can( 'mc_manage_tickets' ) || 'cancelled' === $r['status'] ) {
			return '';
		}
		$id = (int) $r['id'];
		$h  = '<details class="mc-edit"><summary>' . esc_html__( 'Bearbeiten', 'multichannel' ) . '</summary>';
		$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		$h .= '<input type="hidden" name="action" value="mc_ticket_edit"><input type="hidden" name="id" value="' . $id . '">';
		$h .= wp_nonce_field( 'mc_ticket_edit_' . $id, '_wpnonce', true, false );
		foreach ( array( 'name' => array( 'Name', 'text' ), 'company' => array( 'Firma', 'text' ), 'email' => array( 'E-Mail', 'email' ), 'phone' => array( 'Telefon', 'tel' ) ) as $k => $d ) {
			$h .= '<label>' . esc_html( $d[0] ) . '<input type="' . esc_attr( $d[1] ) . '" name="' . esc_attr( $k ) . '" value="' . esc_attr( (string) $r[ 'attendee_' . $k ] ) . '"></label>';
		}
		if ( current_user_can( 'manage_options' ) ) { // Verpflegung ändern nur Admins
			$h .= '<label>' . esc_html__( 'Verpflegung', 'multichannel' ) . '<select name="meal"><option value="">–</option>';
			foreach ( MC_Tickets::meals() as $mk => $ml ) {
				$h .= '<option value="' . esc_attr( $mk ) . '"' . selected( (string) ( $r['meal'] ?? '' ), $mk, false ) . '>' . esc_html( $ml ) . '</option>';
			}
			$h .= '</select></label>';
		} else {
			$h .= '<p><small>' . esc_html__( 'Verpflegung', 'multichannel' ) . ': ' . esc_html( MC_Tickets::meal_label( (string) ( $r['meal'] ?? '' ) ) ) . ' (' . esc_html__( 'nur Admins dürfen das ändern', 'multichannel' ) . ')</small></p>';
		}
		if ( '' !== trim( (string) $r['attendee_name'] ) ) {
			$h .= '<label><input type="checkbox" name="new_code" value="1" checked> ' . esc_html__( 'Bei neuem Namen: alten Einlass-Code sperren (Haken raus, wenn du nur einen Tippfehler korrigierst)', 'multichannel' ) . '</label>';
		}
		$h .= '<button class="button button-primary">' . esc_html__( 'Speichern', 'multichannel' ) . '</button></form></details>';
		return $h;
	}

	public static function save(): void {
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( ! current_user_can( 'mc_manage_tickets' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mc_ticket_edit_' . $id );
		global $wpdb;
		$tbl = MC_DB::t( 'tickets' );
		$t   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tbl} WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		if ( ! $t || 'cancelled' === $t['status'] ) {
			wp_die( esc_html__( 'Ticket nicht gefunden oder storniert.', 'multichannel' ), '', array( 'back_link' => true ) );
		}
		$mail = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$meal = isset( $_POST['meal'] ) ? sanitize_key( wp_unslash( $_POST['meal'] ) ) : '';
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$old  = trim( (string) $t['attendee_name'] );
		// andere Person = neue Codes, sonst kommt der alte Teilnehmer noch rein
		$norm  = static function ( $n ) { return mb_strtolower( trim( (string) preg_replace( '/\s+/u', ' ', $n ) ) ); }; // nur Groß/klein ist kein Wechsel
		$fresh = ! empty( $_POST['new_code'] ) && '' !== $old && $norm( $name ) !== $norm( $old ) && ! $t['checked_in_at'];
		if ( $fresh && 'vcard' === ( $t['qr_mode'] ?? '' ) ) { // vCard Einwilligung der alten Person widerrufen
			$o   = wc_get_order( (int) $t['order_id'] );
			$was = '' !== (string) $t['attendee_email'] ? (string) $t['attendee_email'] : ( $o ? (string) $o->get_billing_email() : '' );
			if ( '' !== $was ) {
				MC_Privacy::consent( $was, 'vcard', false );
			}
		}
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$tbl,
			array(
				'attendee_name'    => $name,
				'attendee_company' => isset( $_POST['company'] ) ? sanitize_text_field( wp_unslash( $_POST['company'] ) ) : '',
				'attendee_email'   => is_email( $mail ) ? $mail : '',
				'info_ok'          => ( is_email( $mail ) && $mail === (string) $t['attendee_email'] ) ? (int) $t['info_ok'] : 0, // neue Adresse = Einwilligung gilt nicht mehr
				'attendee_phone'   => isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '',
				'meal'             => ( current_user_can( 'manage_options' ) && isset( MC_Tickets::meals()[ $meal ] ) ) ? $meal : (string) ( $t['meal'] ?? '' ), // nur Admins
			) + ( $fresh ? array( 'code' => bin2hex( random_bytes( 16 ) ), 'vcard_code' => bin2hex( random_bytes( 16 ) ), 'qr_mode' => 'none', 'qr_url' => '' ) : array() ),
			array( 'id' => $id )
		);
		MC_DB::audit( $fresh ? 'ticket_edit_newcode' : 'ticket_edit', 'ticket', $id );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=mc-tickets' ) );
		exit;
	}
}
