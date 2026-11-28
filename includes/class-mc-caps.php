<?php
defined( 'ABSPATH' ) || exit;

// Rollen + Rechte
class MC_Caps {

	// Recht => Beschreibung
	public static function all(): array {
		return array(
			'mc_view_dashboard'  => __( 'Statistik sehen', 'multichannel' ),
			'mc_manage_orders'   => __( 'Verkauf ansehen (Links zu WooCommerce)', 'multichannel' ),
			'mc_manage_tickets'  => __( 'Tickets und Teilnehmer verwalten', 'multichannel' ),
			'mc_export'          => __( 'Käufe und Teilnehmer exportieren (CSV/JSON)', 'multichannel' ),
			'mc_print_badges'    => __( 'Badges drucken', 'multichannel' ),
			'mc_checkin'         => __( 'Scanner und Check-in benutzen', 'multichannel' ),
			'mc_manage_program'  => __( 'Stages, Programm und Sprecher verwalten', 'multichannel' ),
			'mc_manage_partners' => __( 'Sponsoren und Aussteller verwalten', 'multichannel' ),
			'mc_privacy'         => __( 'Datenschutz-Bereich', 'multichannel' ),
			'mc_settings'        => __( 'Einstellungen', 'multichannel' ),
		);
	}

	// Scanner: Admin, Redakteur + MC-Verwalter, aber nur mit Recht mc_checkin (Redakteur nur wenn in Rollen & Rechte angehakt)
	public static function can_scan(): bool {
		$u = wp_get_current_user();
		return $u && $u->exists() && array_intersect( array( 'administrator', 'editor', 'mc_manager' ), (array) $u->roles ) && user_can( $u, 'mc_checkin' );
	}

	// WC-Rechte Gutscheine (Rabatt-Codes)
	public static function coupon_caps(): array {
		return array(
			'edit_shop_coupons', 'read_shop_coupon', 'publish_shop_coupons', 'delete_shop_coupons',
			'edit_others_shop_coupons', 'edit_published_shop_coupons', 'delete_published_shop_coupons',
			'read_private_shop_coupons', 'edit_private_shop_coupons',
		);
	}

	// WC-Rechte Bestellungen (ansehen + bearbeiten)
	public static function order_caps(): array {
		return array(
			'edit_shop_orders', 'read_shop_order', 'publish_shop_orders', 'edit_others_shop_orders',
			'edit_published_shop_orders', 'read_private_shop_orders', 'edit_private_shop_orders',
		);
	}

	// Verwalter darf alles ausser Datenschutz + Einstellungen
	public static function manager_caps(): array {
		$caps = array_keys( self::all() );
		return array_values( array_diff( $caps, array( 'mc_privacy', 'mc_settings' ) ) );
	}

	public static function add_roles(): void {
		$manager = array( 'read' => true );
		foreach ( array_merge( self::manager_caps(), self::order_caps(), self::coupon_caps() ) as $cap ) {
			$manager[ $cap ] = true;
		}
		// Rolle updaten, add_role macht bei vorhandener nix
		remove_role( 'mc_manager' );
		add_role( 'mc_manager', mc_brand() . '-Verwalter', $manager );

		// Einlass-Rolle gibts nicht mehr. Scanner: Redakteur kriegt es nicht mehr von selbst, nur über Rollen & Rechte (wird unten wieder draufgesetzt)
		remove_role( 'mc_checkin' );
		$editor = get_role( 'editor' );
		if ( $editor ) {
			$editor->remove_cap( 'mc_checkin' );
		}

		// nur Rabatt-Codes (z. B. für Konten mit Befugnis)
		remove_role( 'mc_coupons' );
		$coupons = array( 'read' => true );
		foreach ( self::coupon_caps() as $cap ) {
			$coupons[ $cap ] = true;
		}
		add_role( 'mc_coupons', mc_brand() . '-Rabatt-Codes', $coupons );

		// Admins bekommen alles
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( array_keys( self::all() ) as $cap ) {
				$admin->add_cap( $cap );
			}
		}
		MC_Roles_Admin::apply(); // eigene Änderungen aus Rollen & Rechte bleiben nach Updates
	}

	// Aufräumen nur beim Deinstallieren
	public static function remove_roles(): void {
		foreach ( array( 'mc_manager', 'mc_checkin', 'mc_coupons' ) as $r ) {
			remove_role( $r );
		}
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( array_keys( self::all() ) as $cap ) {
				$admin->remove_cap( $cap );
			}
		}
		$editor = get_role( 'editor' );
		if ( $editor ) {
			$editor->remove_cap( 'mc_checkin' );
		}
	}
}
