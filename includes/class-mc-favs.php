<?php
defined( 'ABSPATH' ) || exit;

// Favoriten (gemerkte Programmpunkte) für eingeloggte Nutzer, im Benutzerkonto gespeichert
class MC_Favs {

	const META = 'mc_favs';

	public static function init(): void {
		add_action( 'wp_ajax_mc_favs_get', array( __CLASS__, 'ajax_get' ) );
		add_action( 'wp_ajax_mc_favs_set', array( __CLASS__, 'ajax_set' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'eraser' ) );
	}

	// Favoriten-IDs eines Users
	public static function ids( int $uid ): array {
		$a = get_user_meta( $uid, self::META, true );
		return is_array( $a ) ? array_values( array_map( 'intval', $a ) ) : array();
	}

	// nur echte sichtbare Programmpunkte, max 200
	private static function clean( array $in ): array {
		$ok = MC_MyProgram::all();
		$out = array();
		foreach ( array_slice( array_unique( array_filter( array_map( 'absint', $in ) ) ), 0, 200 ) as $id ) {
			if ( isset( $ok[ $id ] ) ) {
				$out[] = $id;
			}
		}
		return $out;
	}

	public static function config(): array {
		return array(
			'in'    => is_user_logged_in() && '1' !== (string) get_user_meta( get_current_user_id(), 'mc_favs_off', true ),
			'uid'   => get_current_user_id(),
			'ajax'  => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'mc_favs' ),
			'login' => wp_login_url( get_permalink() ? get_permalink() : home_url( '/' ) ),
			'konto' => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' ),
		);
	}

	// Settings für myprogram.js
	public static function script_config( string $handle = 'mc-myprogram' ): void {
		wp_add_inline_script( $handle, 'window.mcFav=' . wp_json_encode( self::config() ) . ';', 'before' );
	}

	private static function check(): void {
		if ( ! is_user_logged_in() || '1' === (string) get_user_meta( get_current_user_id(), 'mc_favs_off', true ) || ! check_ajax_referer( 'mc_favs', '_wpnonce', false ) ) {
			wp_send_json_error( null, 403 );
		}
	}

	public static function ajax_get(): void {
		self::check();
		wp_send_json_success( self::clean( self::ids( get_current_user_id() ) ) );
	}

	public static function ajax_set(): void {
		self::check();
		$raw = isset( $_POST['ids'] ) ? sanitize_text_field( wp_unslash( $_POST['ids'] ) ) : '';
		$ids = self::clean( '' === $raw ? array() : explode( ',', $raw ) );
		update_user_meta( get_current_user_id(), self::META, $ids );
		wp_send_json_success( $ids );
	}

	public static function exporter( array $list ): array {
		$list['mc-favs'] = array(
			'exporter_friendly_name' => __( 'Gemerkte Programmpunkte', 'multichannel' ),
			'callback'               => static function ( $email ) {
				$u    = get_user_by( 'email', $email );
				$data = array();
				if ( $u ) {
					$all = MC_MyProgram::all();
					foreach ( self::ids( $u->ID ) as $id ) {
						if ( isset( $all[ $id ] ) ) {
							$data[] = array( 'name' => __( 'Programmpunkt', 'multichannel' ), 'value' => $all[ $id ]['time'] . ' – ' . $all[ $id ]['title'] );
						}
					}
				}
				return array( 'data' => $data ? array( array( 'group_id' => 'mc-favs', 'group_label' => __( 'Gemerkte Programmpunkte', 'multichannel' ), 'item_id' => 'mc-favs-1', 'data' => $data ) ) : array(), 'done' => true );
			},
		);
		return $list;
	}

	public static function eraser( array $list ): array {
		$list['mc-favs'] = array(
			'eraser_friendly_name' => __( 'Gemerkte Programmpunkte', 'multichannel' ),
			'callback'             => static function ( $email ) {
				$u = get_user_by( 'email', $email );
				$n = 0;
				if ( $u && self::ids( $u->ID ) ) {
					delete_user_meta( $u->ID, self::META );
					$n = 1;
				}
				return array( 'items_removed' => $n, 'items_retained' => 0, 'messages' => array(), 'done' => true );
			},
		);
		return $list;
	}
}
