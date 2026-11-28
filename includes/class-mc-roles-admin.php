<?php
defined( 'ABSPATH' ) || exit;

// Rollen & Rechte im Backend (ersetzt das Plugin "Members"): welche Rolle darf was im Messe-Bereich.
// Nur Admins dürfen das ändern. Änderbar sind nur die Rechte dieses Plugins + Bestellungen/Rabatt-Codes in WooCommerce.
class MC_Roles_Admin {

	const OPT    = 'mc_role_caps';     // Änderungen je Rolle (bleiben nach Updates erhalten)
	const CUSTOM = 'mc_custom_roles';  // eigene Rollen: Name-Kürzel => Anzeigename

	public static function init(): void {
		foreach ( array( 'save', 'new', 'del', 'reset' ) as $a ) {
			add_action( 'admin_post_mc_roles_' . $a, array( __CLASS__, $a ) );
		}
	}

	// Rechte-Gruppen (Zeilen in der Tabelle): Schlüssel => array( Beschriftung, Rechte )
	public static function groups(): array {
		$g = array();
		foreach ( MC_Caps::all() as $cap => $label ) {
			$g[ $cap ] = array( $label, array( $cap ) );
		}
		$g['wc_orders']  = array( __( 'WooCommerce: Bestellungen ansehen und bearbeiten', 'multichannel' ), MC_Caps::order_caps() );
		$g['wc_coupons'] = array( __( 'WooCommerce: Rabatt-Codes anlegen und ändern', 'multichannel' ), MC_Caps::coupon_caps() );
		return $g;
	}

	// änderbare Rollen (Spalten): Kürzel => Name
	public static function roles(): array {
		$r = array(
			'editor'     => __( 'Redakteur (WordPress)', 'multichannel' ),
			'mc_manager' => mc_brand() . '-Verwalter',
			'mc_coupons' => mc_brand() . '-Rabatt-Codes',
		);
		return $r + (array) get_option( self::CUSTOM, array() );
	}

	public static function has( string $role, string $gk ): bool {
		$r = get_role( $role );
		$g = self::groups()[ $gk ] ?? null;
		if ( ! $r || ! $g ) {
			return false;
		}
		foreach ( $g[1] as $cap ) {
			if ( empty( $r->capabilities[ $cap ] ) ) {
				return false;
			}
		}
		return true;
	}

	private static function set( string $role, string $gk, bool $on ): void {
		$r = get_role( $role );
		$g = self::groups()[ $gk ] ?? null;
		if ( ! $r || ! $g ) {
			return;
		}
		foreach ( $g[1] as $cap ) {
			if ( $on ) {
				$r->add_cap( $cap );
			} else {
				$r->remove_cap( $cap );
			}
		}
	}

	// gespeicherte Änderungen nach dem Anlegen der Standard-Rollen wieder draufsetzen
	public static function apply(): void {
		foreach ( (array) get_option( self::OPT, array() ) as $role => $gs ) {
			if ( ! get_role( (string) $role ) ) {
				continue;
			}
			foreach ( (array) $gs as $gk => $on ) {
				self::set( (string) $role, (string) $gk, (bool) $on );
			}
		}
	}

	private static function guard( string $nonce ): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Rollen darf nur ein Admin ändern.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $nonce );
	}

	private static function back(): void {
		wp_safe_redirect( admin_url( 'admin.php?page=mc-rollen' ) );
		exit;
	}

	public static function save(): void {
		self::guard( 'mc_roles_save' );
		$post = isset( $_POST['c'] ) ? (array) wp_unslash( $_POST['c'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$opt  = array();
		foreach ( array_keys( self::roles() ) as $role ) {
			foreach ( array_keys( self::groups() ) as $gk ) {
				$on = ! empty( $post[ $role ][ $gk ] );
				self::set( $role, $gk, $on );
				$opt[ $role ][ $gk ] = $on ? 1 : 0;
			}
		}
		update_option( self::OPT, $opt, false );
		MC_DB::audit( 'roles_save', 'settings', 0 );
		MC_Actions::flash( 'ok', __( 'Rechte gespeichert.', 'multichannel' ) );
		self::back();
	}

	// eigene Rolle anlegen, Rechte von einer vorhandenen kopieren
	public static function new(): void {
		self::guard( 'mc_roles_new' );
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$from = isset( $_POST['from'] ) ? sanitize_key( wp_unslash( $_POST['from'] ) ) : '';
		$slug = 'mc_x_' . substr( sanitize_title( $name ), 0, 24 );
		if ( '' === $name || 'mc_x_' === $slug || get_role( $slug ) ) {
			MC_Actions::flash( 'error', __( 'Bitte einen neuen Namen eintragen (den gibt es noch nicht).', 'multichannel' ) );
			self::back();
		}
		add_role( $slug, $name, array( 'read' => true ) );
		$custom          = (array) get_option( self::CUSTOM, array() );
		$custom[ $slug ] = $name;
		update_option( self::CUSTOM, $custom, false );
		$opt = (array) get_option( self::OPT, array() );
		foreach ( array_keys( self::groups() ) as $gk ) {
			$on = isset( self::roles()[ $from ] ) && self::has( $from, $gk );
			self::set( $slug, $gk, $on );
			$opt[ $slug ][ $gk ] = $on ? 1 : 0;
		}
		update_option( self::OPT, $opt, false );
		MC_DB::audit( 'roles_new', 'settings', 0 );
		MC_Actions::flash( 'ok', sprintf( /* translators: %s: Rollenname */ __( 'Rolle „%s“ angelegt. Du kannst sie unter Benutzer einem Konto geben.', 'multichannel' ), $name ) );
		self::back();
	}

	// eigene Rolle löschen (nur wenn niemand sie hat)
	public static function del(): void {
		self::guard( 'mc_roles_del' );
		$slug   = isset( $_POST['role'] ) ? sanitize_key( wp_unslash( $_POST['role'] ) ) : '';
		$custom = (array) get_option( self::CUSTOM, array() );
		if ( ! isset( $custom[ $slug ] ) ) {
			self::back();
		}
		if ( get_users( array( 'role' => $slug, 'number' => 1, 'fields' => 'ID' ) ) ) {
			MC_Actions::flash( 'error', __( 'Diese Rolle haben noch Konten. Erst bei den Konten eine andere Rolle einstellen.', 'multichannel' ) );
			self::back();
		}
		remove_role( $slug );
		unset( $custom[ $slug ] );
		update_option( self::CUSTOM, $custom, false );
		$opt = (array) get_option( self::OPT, array() );
		unset( $opt[ $slug ] );
		update_option( self::OPT, $opt, false );
		MC_Actions::flash( 'ok', __( 'Rolle gelöscht.', 'multichannel' ) );
		self::back();
	}

	// Standard-Rollen wieder wie bei der Installation (eigene Rollen bleiben)
	public static function reset(): void {
		self::guard( 'mc_roles_reset' );
		$opt = (array) get_option( self::OPT, array() );
		foreach ( array( 'editor', 'mc_manager', 'mc_coupons' ) as $r ) {
			unset( $opt[ $r ] );
		}
		update_option( self::OPT, $opt, false );
		$editor = get_role( 'editor' );
		if ( $editor ) {
			foreach ( array_keys( self::groups() ) as $gk ) {
				self::set( 'editor', $gk, false );
			}
		}
		MC_Caps::add_roles(); // setzt Verwalter und Rabatt-Codes neu, Redakteur ohne Scanner
		MC_DB::audit( 'roles_reset', 'settings', 0 );
		MC_Actions::flash( 'ok', __( 'Standard wiederhergestellt.', 'multichannel' ) );
		self::back();
	}
}
