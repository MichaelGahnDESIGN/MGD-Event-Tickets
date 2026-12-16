<?php
defined( 'ABSPATH' ) || exit;

/* Formular-Aktionen im Admin (admin-post) */
class MC_Actions {

	public static function init(): void {
		foreach ( array( 'save_settings', 'save_products', 'backfill' ) as $a ) {
			add_action( 'admin_post_mc_' . $a, array( __CLASS__, $a ) );
		}
	}

	// Meldung für nächste Seite merken
	public static function flash( string $type, string $msg ): void {
		set_transient( 'mc_flash_' . get_current_user_id(), array( $type, $msg ), 60 );
	}

	public static function show_flash(): void {
		$key = 'mc_flash_' . get_current_user_id();
		$f   = get_transient( $key );
		if ( is_array( $f ) ) {
			delete_transient( $key );
			printf( '<div class="mc-flash mc-flash-%s">%s</div>', esc_attr( $f[0] ), esc_html( $f[1] ) );
		}
		if ( class_exists( 'MC_Bulk' ) ) {
			MC_Bulk::undo_box();
		}
	}

	private static function back( string $page ): void {
		wp_safe_redirect( admin_url( 'admin.php?page=' . $page ) );
		exit;
	}

	// Recht + Nonce prüfen, sonst Abbruch
	private static function guard( string $cap, string $nonce ): void {
		if ( ! current_user_can( $cap ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $nonce );
	}

	public static function save_settings(): void {
		self::guard( 'mc_settings', 'mc_save_settings' );
		$cur      = (array) get_option( 'mc_settings', MC_Install::default_settings() );
		$statuses = array_keys( wc_get_order_statuses() );
		$chosen   = array();
		if ( isset( $_POST['ticket_statuses'] ) && is_array( $_POST['ticket_statuses'] ) ) {
			foreach ( wp_unslash( $_POST['ticket_statuses'] ) as $s ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				$s = 'wc-' . preg_replace( '/^wc-/', '', sanitize_key( $s ) );
				if ( in_array( $s, $statuses, true ) ) {
					$chosen[] = substr( $s, 3 );
				}
			}
		}
		$date = isset( $_POST['event_date'] ) ? sanitize_text_field( wp_unslash( $_POST['event_date'] ) ) : '';
		$new  = array(
			'event_name'            => isset( $_POST['event_name'] ) ? sanitize_text_field( wp_unslash( $_POST['event_name'] ) ) : '',
			'myprog_url'            => isset( $_POST['myprog_url'] ) ? sanitize_text_field( wp_unslash( $_POST['myprog_url'] ) ) : '/eigene-agenda-erstellen/',
			'code_link_target'      => isset( $_POST['code_link_target'] ) ? sanitize_text_field( wp_unslash( $_POST['code_link_target'] ) ) : '/tickets/',
			'waitlist_auto'         => empty( $_POST['waitlist_auto'] ) ? 0 : 1,
			'entry_online'          => empty( $_POST['entry_online'] ) ? 0 : 1,
			'event_short'           => isset( $_POST['event_short'] ) ? sanitize_text_field( wp_unslash( $_POST['event_short'] ) ) : '',
			'event_venue'           => isset( $_POST['event_venue'] ) ? sanitize_text_field( wp_unslash( $_POST['event_venue'] ) ) : '',
			'event_city'            => isset( $_POST['event_city'] ) ? sanitize_text_field( wp_unslash( $_POST['event_city'] ) ) : '',
			'event_street'          => isset( $_POST['event_street'] ) ? sanitize_text_field( wp_unslash( $_POST['event_street'] ) ) : '',
			'event_zip'             => isset( $_POST['event_zip'] ) ? sanitize_text_field( wp_unslash( $_POST['event_zip'] ) ) : '',
			'event_organizer'       => isset( $_POST['event_organizer'] ) ? sanitize_text_field( wp_unslash( $_POST['event_organizer'] ) ) : '',
			'event_doors'           => isset( $_POST['event_doors'] ) ? sanitize_text_field( wp_unslash( $_POST['event_doors'] ) ) : '',
			'event_tagline'         => isset( $_POST['event_tagline'] ) ? sanitize_text_field( wp_unslash( $_POST['event_tagline'] ) ) : '',
			'event_description'     => isset( $_POST['event_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['event_description'] ) ) : '',
			'event_date'            => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : (string) MC_DB::setting( 'event_date', '' ),
			'retention_orders_y'    => isset( $_POST['retention_orders_y'] ) ? max( 1, absint( $_POST['retention_orders_y'] ) ) : 10,
			'retention_attendees_m' => isset( $_POST['retention_attendees_m'] ) ? max( 1, absint( $_POST['retention_attendees_m'] ) ) : 12,
			'standplan_img'         => isset( $_POST['standplan_img'] ) ? esc_url_raw( wp_unslash( $_POST['standplan_img'] ) ) : '',
			'standplan_pdf'         => isset( $_POST['standplan_pdf'] ) ? esc_url_raw( wp_unslash( $_POST['standplan_pdf'] ) ) : '',
			'standplan_text'        => isset( $_POST['standplan_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['standplan_text'] ) ) : '',
			'ticket_statuses'       => $chosen ? $chosen : array( 'processing', 'completed' ),
		);
		// Marke, Hosts, Ticket-Format, Update-Kanal (nur wenn im Formular da)
		if ( isset( $_POST['brand_name'] ) ) {
			$new['brand_name'] = sanitize_text_field( wp_unslash( $_POST['brand_name'] ) );
		}
		if ( isset( $_POST['allowed_hosts'] ) ) {
			$hosts               = MC_Hosts::parse( sanitize_textarea_field( wp_unslash( $_POST['allowed_hosts'] ) ) );
			$new['allowed_hosts'] = implode( "\n", array_unique( array_merge( $hosts, array( MC_Hosts::current() ) ) ) ); // eigener Host bleibt immer drin
		}
		if ( isset( $_POST['ticket_prefix'] ) ) {
			$new['ticket_prefix'] = substr( (string) preg_replace( '/[^A-Za-z0-9-]/', '', wp_unslash( $_POST['ticket_prefix'] ) ), 0, 6 ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		}
		if ( isset( $_POST['ticket_digits'] ) ) {
			$new['ticket_digits'] = max( 3, min( 6, absint( $_POST['ticket_digits'] ) ) );
		}
		if ( isset( $_POST['update_channel'] ) ) {
			$new['update_channel'] = 'vorab' === sanitize_key( wp_unslash( $_POST['update_channel'] ) ) ? 'vorab' : 'stable';
		}
		foreach ( array( 'b2b_only', 'empty_cart_redirect', 'site_tweaks', 'eps_upload' ) as $k ) {
			if ( isset( $_POST[ $k ] ) ) {
				$new[ $k ] = empty( $_POST[ $k ] ) ? 0 : 1;
			}
		}
		// Farben: Haken "Standard" = nix speichern (dann alte Werte aus dem Code)
		if ( isset( $_POST['color_primary'] ) ) {
			$def                 = ! empty( $_POST['color_default'] );
			$new['color_primary'] = $def ? '' : (string) sanitize_hex_color( wp_unslash( $_POST['color_primary'] ) );
			$new['color_dark']    = $def ? '' : (string) sanitize_hex_color( wp_unslash( $_POST['color_dark'] ?? '' ) );
		}
		if ( isset( $_POST['profile_bg'] ) ) {
			$new['profile_bg'] = esc_url_raw( wp_unslash( $_POST['profile_bg'] ) );
		}
		$new['event_location'] = trim( ( '' !== $new['event_venue'] ? $new['event_venue'] : MC_Event::venue() ) . ', ' . ( '' !== $new['event_city'] ? $new['event_city'] : MC_Event::city() ) ); // alter Schlüssel bleibt gefüllt
		update_option( 'mc_settings', array_merge( $cur, $new ), false );
		if ( isset( $new['eps_upload'] ) && (int) ( $cur['eps_upload'] ?? -1 ) !== $new['eps_upload'] ) {
			MC_EPS_Guard::check(); // beim Umschalten gleich prüfen
		}
		MC_Caps::add_roles(); // Rollen-Namen folgen dem Menünamen
		delete_site_transient( 'mgd_messe_github_release_vorab' );
		MC_DB::audit( 'settings_update', 'settings', 0 );
		self::flash( 'ok', __( 'Einstellungen gespeichert.', 'multichannel' ) );
		self::back( 'mc-einstellungen' );
	}

	// welche WC-Produkte sind Tickets
	public static function save_products(): void {
		self::guard( 'mc_manage_tickets', 'mc_save_products' );
		$ids = array();
		if ( isset( $_POST['products'] ) && is_array( $_POST['products'] ) ) {
			$ids = array_values( array_filter( array_map( 'absint', wp_unslash( $_POST['products'] ) ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		}
		// Haken = veröffentlicht, ohne Haken = Entwurf (nur Produkte aus der Liste, Papierkorb/privat bleiben)
		$all = function_exists( 'wc_get_products' ) ? wc_get_products( array( 'limit' => 200, 'status' => array( 'publish', 'draft' ) ) ) : array();
		foreach ( $all as $prod ) {
			$want = in_array( $prod->get_id(), $ids, true ) ? 'publish' : 'draft';
			if ( $prod->get_status() !== $want ) {
				$prod->set_status( $want );
				$prod->save();
			}
		}
		$cur                    = (array) get_option( 'mc_settings', MC_Install::default_settings() );
		$classes                = array();
		if ( isset( $_POST['bclass'] ) && is_array( $_POST['bclass'] ) ) {
			foreach ( wp_unslash( $_POST['bclass'] ) as $pid => $c ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				$c = sanitize_key( $c );
				if ( absint( $pid ) && isset( MC_Tickets::badge_classes()[ $c ] ) && 'standard' !== $c ) {
					$classes[ absint( $pid ) ] = $c;
				}
			}
		}
		$cur['badge_class']     = $classes;
		update_option( 'mc_settings', $cur, false );
		MC_DB::audit( 'ticket_products_update', 'settings', 0 );
		self::flash( 'ok', __( 'Produkte gespeichert.', 'multichannel' ) );
		self::back( 'mc-tickets' );
	}

	// alte Bestellungen einlesen
	public static function backfill(): void {
		self::guard( 'mc_manage_tickets', 'mc_backfill' );
		list( $orders, $created ) = MC_Tickets::backfill();
		MC_DB::audit( 'tickets_backfill', 'ticket', 0 );
		/* translators: 1: Bestellungen, 2: Tickets */
		self::flash( 'ok', sprintf( __( '%1$d Bestellungen geprüft, %2$d neue Tickets angelegt.', 'multichannel' ), $orders, $created ) );
		self::back( 'mc-tickets' );
	}
}
