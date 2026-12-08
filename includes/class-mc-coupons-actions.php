<?php
defined( 'ABSPATH' ) || exit;

/* Rabatt-Codes, Formular-Aktionen im Admin */
class MC_Coupons_Actions {

	public static function init(): void {
		foreach ( array( 'save', 'delete', 'send', 'csv', 'duplicate' ) as $a ) {
			add_action( 'admin_post_mc_cp_' . $a, array( __CLASS__, $a ) );
		}
	}

	private static function guard( string $nonce, string $cap = 'edit_shop_coupons' ): void {
		if ( ! current_user_can( $cap ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $nonce );
	}

	private static function back( string $args = '' ): void {
		wp_safe_redirect( admin_url( 'admin.php?page=mc-rabatt' . $args ) );
		exit;
	}

	public static function save(): void {
		self::guard( 'mc_cp_save' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( $id && ! current_user_can( 'edit_shop_coupon', $id ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		$res = MC_Coupons::save( wp_unslash( $_POST ), $id ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- wird in save() bereinigt
		if ( is_wp_error( $res ) ) {
			MC_Actions::flash( 'error', $res->get_error_message() );
			self::back( '&edit=' . ( $id ? $id : 'new' ) );
		}
		MC_Actions::flash( 'ok', __( 'Rabatt-Code gespeichert.', 'multichannel' ) );
		self::back();
	}

	// Duplizieren > neuer Entwurf, gleich zum Bearbeiten springen
	public static function duplicate(): void {
		self::guard( 'mc_cp_duplicate' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( ! $id || ! current_user_can( 'edit_shop_coupon', $id ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		$new = MC_Coupons::duplicate( $id );
		if ( is_wp_error( $new ) ) {
			MC_Actions::flash( 'error', $new->get_error_message() );
			self::back();
		}
		MC_Actions::flash( 'ok', __( 'Kopie als Entwurf angelegt. Code und Einstellungen kannst du jetzt anpassen, aktiv wird sie erst, wenn du sie veröffentlichst.', 'multichannel' ) );
		self::back( '&edit=' . (int) $new );
	}

	public static function delete(): void {
		self::guard( 'mc_cp_delete' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( ! $id || ! current_user_can( 'delete_shop_coupon', $id ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		MC_Coupons::delete( $id );
		MC_Actions::flash( 'ok', __( 'Rabatt-Code in den Papierkorb gelegt (in WooCommerce wiederherstellbar).', 'multichannel' ) );
		self::back();
	}

	public static function send(): void {
		self::guard( 'mc_cp_send' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( ! $id || ! current_user_can( 'edit_shop_coupon', $id ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		$emails = array();
		foreach ( preg_split( '/[\s,;]+/', isset( $_POST['to'] ) ? sanitize_textarea_field( wp_unslash( $_POST['to'] ) ) : '' ) as $m ) {
			$m = sanitize_email( $m );
			if ( is_email( $m ) ) {
				$emails[] = strtolower( $m );
			}
		}
		if ( empty( $emails ) ) {
			MC_Actions::flash( 'error', __( 'Bitte mindestens eine gültige E-Mail-Adresse eintragen.', 'multichannel' ) );
			self::back( '&send=' . $id );
		}
		$subject = isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '';
		$body    = isset( $_POST['body'] ) ? sanitize_textarea_field( wp_unslash( $_POST['body'] ) ) : '';
		$todo    = count( $emails );
		list( $sent, $fail ) = MC_Coupons::send( $id, $emails, $subject, $body, ! empty( $_POST['unique'] ), ! empty( $_POST['restrict'] ) );
		/* translators: 1: gesendet, 2: fehlgeschlagen */
		$msg = sprintf( __( '%1$d E-Mails gesendet, %2$d fehlgeschlagen.', 'multichannel' ), $sent, $fail );
		if ( $sent + $fail < $todo ) {
			$msg .= ' ' . sprintf( __( '%d Adressen nicht verschickt (Grenze: 100 pro Versand, Tageslimit je Nutzer).', 'multichannel' ), $todo - $sent - $fail );
		}
		MC_Actions::flash( ( $fail || $sent + $fail < $todo ) ? 'error' : 'ok', $msg );
		self::back();
	}

	public static function csv(): void {
		self::guard( 'mc_cp_csv' );
		MC_DB::audit( 'coupons_csv', 'coupon', 0 );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="rabatt-codes-' . wp_date( 'Ymd' ) . '.csv"' );
		$o = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $o, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fputcsv( $o, array( 'Code', 'Art', 'Wert', 'Gültig bis', 'Genutzt', 'Limit gesamt', 'Limit je Person', 'Notiz', 'Status', 'Link' ), ';', '"', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		foreach ( MC_Coupons::all() as $c ) {
			fputcsv( $o, array_map( array( 'MC_Export', 'safe' ), array( $c['code'], $c['kind'], $c['amount'], $c['expires'], $c['used'], $c['limit'], $c['limit_u'], $c['note'], $c['status'], MC_Coupons::link( $c['code'] ) ) ), ';', '"', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		fclose( $o ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
}
