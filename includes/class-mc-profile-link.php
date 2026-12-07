<?php
defined( 'ABSPATH' ) || exit;

// Konto mit Profil verknüpfen (Speaker / Aussteller) - Backend-Modal, Benutzerliste, Umschalter Mein Profil
class MC_Profile_Link {

	public static function init(): void {
		add_action( 'admin_post_mc_link_do', array( __CLASS__, 'do_link' ) );
		add_action( 'wp_ajax_mc_link_users', array( __CLASS__, 'ajax_users' ) );
		add_filter( 'manage_users_columns', array( __CLASS__, 'col' ) );
		add_filter( 'manage_users_custom_column', array( __CLASS__, 'col_val' ), 10, 3 );
		add_action( 'admin_footer-users.php', array( __CLASS__, 'modal' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'users_css' ) );
		add_action( 'template_redirect', array( __CLASS__, 'switch_kind' ), 1 ); // Umschalter Mein Profil
	}

	// ---- Daten für die Listen
	// Einträge die man wählen kann: id => Name, used = hat schon ein Konto
	public static function targets( string $kind ): array {
		global $wpdb;
		$out = array();
		if ( MC_Profiles::SPEAKER === $kind ) {
			foreach ( MC_Program::speakers() as $s ) {
				$out[] = array( 'id' => (int) $s['id'], 'name' => $s['name'] . ( '' !== $s['company'] ? ' – ' . $s['company'] : '' ), 'used' => self::taken( 'speaker_id', (int) $s['id'] ) );
			}
			return $out;
		}
		foreach ( MC_Partners::all( array() ) as $pt ) {
			if ( 'exhibitor' !== $pt['kind'] ) {
				continue;
			}
			$out[] = array( 'id' => (int) $pt['id'], 'name' => (string) $pt['name'], 'used' => self::taken( 'partner_id', (int) $pt['id'] ) );
		}
		return $out;
	}

	// hängt am Eintrag schon ein Konto?
	private static function taken( string $col, int $id ): bool {
		global $wpdb;
		if ( ! in_array( $col, array( 'speaker_id', 'partner_id' ), true ) ) {
			return false;
		}
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . MC_DB::t( 'profiles' ) . " WHERE $col = %d AND user_id > 0", $id ) ) > 0; // phpcs:ignore WordPress.DB
	}

	// Team-Konto darf nur ein Admin verknüpfen
	private static function team( WP_User $u ): bool {
		return user_can( $u, 'edit_posts' ) || user_can( $u, 'manage_woocommerce' ) || user_can( $u, 'manage_options' );
	}

	// ---- Verknüpfen. Gibt Fehlertext zurück oder '' (nur user_id wird gesetzt, Profildaten bleiben)
	public static function link( WP_User $u, string $kind, int $target, string $new_name ): string {
		global $wpdb;
		if ( ! in_array( $kind, array( MC_Profiles::SPEAKER, MC_Profiles::EXHIBITOR ), true ) ) {
			return __( 'Bitte Speaker oder Aussteller wählen.', 'multichannel' );
		}
		if ( self::team( $u ) && ! current_user_can( 'manage_options' ) ) {
			return __( 'Dieses Konto hat Team-Rechte. Verknüpfen darf nur ein Admin.', 'multichannel' );
		}
		if ( MC_Profiles::by_user( (int) $u->ID, $kind ) ) {
			return __( 'Dieses Konto hat schon ein Profil dieser Art. Pro Konto geht je ein Speaker- und ein Aussteller-Profil.', 'multichannel' );
		}
		$col = MC_Profiles::SPEAKER === $kind ? 'speaker_id' : 'partner_id';
		if ( $target > 0 ) {
			$ok = MC_Profiles::SPEAKER === $kind ? (bool) MC_Program::speaker( $target ) : ( ( $pt = MC_Partners::get( $target ) ) && 'exhibitor' === $pt['kind'] ); // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition
			if ( ! $ok ) {
				return __( 'Diesen Eintrag gibt es nicht mehr. Bitte Seite neu laden.', 'multichannel' );
			}
			if ( self::taken( $col, $target ) ) {
				return __( 'Dieser Eintrag gehört schon zu einem anderen Konto. Erst dort die Verknüpfung lösen.', 'multichannel' );
			}
			$row = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . MC_DB::t( 'profiles' ) . " WHERE $col = %d AND kind = %s AND user_id = 0 LIMIT 1", $target, $kind ) ); // phpcs:ignore WordPress.DB
			if ( $row ) {
				// vorhandenes Profil: nur das Konto eintragen, sonst nix anfassen
				$wpdb->update( MC_DB::t( 'profiles' ), array( 'user_id' => (int) $u->ID ), array( 'id' => $row, 'user_id' => 0 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			} else {
				$row = MC_Profiles::create( (int) $u->ID, $kind, '', MC_Profiles::EXHIBITOR === $kind ? $target : 0, MC_Profiles::SPEAKER === $kind ? $target : 0 );
				$p   = MC_Profiles::get( $row );
				if ( $p && '' === (string) $p['name'] ) {
					$nm = MC_Profiles::SPEAKER === $kind ? (string) MC_Program::speaker( $target )['name'] : (string) MC_Partners::get( $target )['name'];
					$wpdb->update( MC_DB::t( 'profiles' ), array( 'name' => $nm ), array( 'id' => $row ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				}
			}
		} else {
			if ( '' === $new_name ) {
				return __( 'Bitte einen Namen für den neuen Eintrag eintragen.', 'multichannel' );
			}
			$row = MC_Profiles::create( (int) $u->ID, $kind, $new_name );
		}
		if ( ! in_array( $kind, MC_Profiles::kinds_of( $u ), true ) ) {
			$u->add_role( MC_Profiles::SPEAKER === $kind ? 'mc_speaker' : 'mc_exhibitor' ); // zusätzliche Rolle, Admin bleibt Admin
		}
		MC_DB::audit( 'profile_link_' . $kind, 'profile', $row );
		return '';
	}

	// vorhandenes Profil (ohne Konto) mit einem Konto verbinden - nur user_id wird gesetzt
	public static function link_profile( WP_User $u, int $pid ): string {
		global $wpdb;
		$p = MC_Profiles::get( $pid );
		if ( ! $p ) {
			return __( 'Dieses Profil gibt es nicht mehr. Bitte Seite neu laden.', 'multichannel' );
		}
		if ( (int) $p['user_id'] > 0 ) {
			return __( 'Dieses Profil gehört schon zu einem Konto. Erst dort die Verknüpfung lösen.', 'multichannel' );
		}
		if ( self::team( $u ) && ! current_user_can( 'manage_options' ) ) {
			return __( 'Dieses Konto hat Team-Rechte. Verknüpfen darf nur ein Admin.', 'multichannel' );
		}
		$kind = (string) $p['kind'];
		if ( MC_Profiles::by_user( (int) $u->ID, $kind ) ) {
			return __( 'Dieses Konto hat schon ein Profil dieser Art. Pro Konto geht je ein Speaker- und ein Aussteller-Profil.', 'multichannel' );
		}
		$wpdb->update( MC_DB::t( 'profiles' ), array( 'user_id' => (int) $u->ID ), array( 'id' => $pid, 'user_id' => 0 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( ! in_array( $kind, MC_Profiles::kinds_of( $u ), true ) ) {
			$u->add_role( MC_Profiles::SPEAKER === $kind ? 'mc_speaker' : 'mc_exhibitor' );
		}
		MC_DB::audit( 'profile_link_' . $kind, 'profile', $pid );
		return '';
	}

	// ---- Formular absenden
	public static function do_link(): void {
		if ( ! current_user_can( 'mc_manage_partners' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mc_link_do' );
		$uid  = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$mail = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$kind = isset( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : '';
		$tg   = isset( $_POST['target'] ) ? absint( $_POST['target'] ) : 0;
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$pid  = isset( $_POST['pid'] ) ? absint( $_POST['pid'] ) : 0;
		if ( $pid && ( $pp = MC_Profiles::get( $pid ) ) ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition
			$kind = (string) $pp['kind']; // Art kommt vom Profil
		}
		$back = isset( $_POST['back'] ) && 'users' === $_POST['back'] ? 'users.php' : 'admin.php?page=' . ( MC_Profiles::EXHIBITOR === $kind ? 'mc-profile-ex' : 'mc-profile' );
		$u    = $uid ? get_userdata( $uid ) : ( '' !== $mail ? get_user_by( 'email', $mail ) : false );
		if ( ! $u ) {
			MC_Actions::flash( 'error', __( 'Zu dieser E-Mail gibt es kein Konto. Bitte erst einladen oder ein vorhandenes Konto wählen.', 'multichannel' ) );
		} else {
			$err = $pid ? self::link_profile( $u, $pid ) : self::link( $u, $kind, $tg, $name );
			/* translators: 1: E-Mail, 2: Art */
			MC_Actions::flash( '' === $err ? 'ok' : 'error', '' === $err ? sprintf( __( 'Konto %1$s ist jetzt mit dem %2$s-Profil verknüpft.', 'multichannel' ), $u->user_email, MC_Profiles::kind_label( $kind ) ) : $err );
		}
		wp_safe_redirect( admin_url( $back ) );
		exit;
	}

	// Konten-Suche (ab 3 Zeichen): nur die ohne Profil dieser Art
	public static function ajax_users(): void {
		check_ajax_referer( 'mc_link_users', 'n' );
		if ( ! current_user_can( 'mc_manage_partners' ) ) {
			wp_send_json_error( null, 403 );
		}
		$q    = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		$kind = isset( $_GET['kind'] ) && MC_Profiles::EXHIBITOR === $_GET['kind'] ? MC_Profiles::EXHIBITOR : MC_Profiles::SPEAKER;
		$out  = array();
		if ( strlen( $q ) >= 3 ) {
			foreach ( get_users( array( 'number' => 40, 'search' => '*' . $q . '*', 'search_columns' => array( 'user_email', 'user_login', 'display_name' ) ) ) as $u ) {
				if ( MC_Profiles::by_user( (int) $u->ID, $kind ) || ( self::team( $u ) && ! current_user_can( 'manage_options' ) ) ) {
					continue;
				}
				$out[] = array( 'mail' => (string) $u->user_email, 'name' => (string) $u->display_name );
				if ( count( $out ) >= 20 ) {
					break;
				}
			}
		}
		wp_send_json_success( $out );
	}

	// ---- Benutzerliste: Spalte Profil + pinker Button
	public static function col( array $c ): array {
		if ( current_user_can( 'mc_manage_partners' ) ) {
			$c['mc_profil'] = __( 'Profil', 'multichannel' );
		}
		return $c;
	}

	public static function col_val( $val, string $col, int $uid ) {
		if ( 'mc_profil' !== $col ) {
			return $val;
		}
		$lab = array();
		foreach ( array( MC_Profiles::SPEAKER, MC_Profiles::EXHIBITOR ) as $k ) {
			if ( MC_Profiles::by_user( $uid, $k ) ) {
				$lab[] = MC_Profiles::kind_label( $k );
			}
		}
		$u   = get_userdata( $uid );
		$out = $lab ? esc_html( implode( ' + ', $lab ) ) . '<br>' : '';
		if ( $u && count( $lab ) < 2 ) {
			$out .= '<button type="button" class="button mc-link-btn" data-uid="' . (int) $uid . '" data-name="' . esc_attr( $u->user_email ) . '" data-has="' . esc_attr( implode( ',', array_map( static fn( $l ) => MC_Profiles::kind_label( MC_Profiles::SPEAKER ) === $l ? 'speaker' : 'exhibitor', $lab ) ) ) . '">' . esc_html__( 'Verknüpfen', 'multichannel' ) . '</button>';
		}
		return $out;
	}

	public static function users_css( string $hook ): void {
		if ( 'users.php' === $hook ) {
			wp_add_inline_style( 'common', '.mc-link-btn{background:#D9076D!important;border-color:#D9076D!important;color:#fff!important}.mc-link-btn:hover{background:#b30659!important}' );
		}
	}

	// Modal auf der Benutzerliste
	public static function modal(): void {
		if ( ! current_user_can( 'mc_manage_partners' ) ) {
			return;
		}
		self::modal_html( 'users', '' );
	}

	// Fenster zum Verknüpfen. $back = users|profiles, $kind = vorgewählt (Speaker/Aussteller-Seite) oder ''
	public static function modal_html( string $back, string $kind ): void {
		$t = array( MC_Profiles::SPEAKER => self::targets( MC_Profiles::SPEAKER ), MC_Profiles::EXHIBITOR => self::targets( MC_Profiles::EXHIBITOR ) );
		$n = wp_create_nonce( 'mc_link_users' );
		include MC_DIR . 'admin/views/link-modal.php';
	}

	// ---- Mein Profil: zwischen Speaker und Aussteller umschalten (nur wenn Konto beides hat)
	public static function switch_url( string $to ): string {
		return wp_nonce_url( add_query_arg( 'mc_pf_switch', $to, MC_Profiles::edit_url() ), 'mc_pf_switch' );
	}

	public static function switch_kind(): void {
		if ( ! is_user_logged_in() || empty( $_GET['mc_pf_switch'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$to = sanitize_key( wp_unslash( $_GET['mc_pf_switch'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( wp_verify_nonce( isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '', 'mc_pf_switch' ) && in_array( $to, MC_Profiles::kinds_of( wp_get_current_user() ), true ) ) {
			update_user_meta( get_current_user_id(), 'mc_active_kind', $to );
		}
		wp_safe_redirect( MC_Profiles::edit_url() );
		exit;
	}
}
