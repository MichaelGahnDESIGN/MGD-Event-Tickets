<?php
defined( 'ABSPATH' ) || exit;

// Einladungslinks für Speaker + Aussteller (geheim). Team legt im Backend an und schickt den Link (Mail oder kopieren)
class MC_Invites {

	public static function init(): void {
		foreach ( array( 'create', 'send', 'mail', 'revoke', 'toggle', 'publish', 'delete', 'switch', 'approve', 'discard' ) as $a ) {
			add_action( 'admin_post_mc_inv_' . $a, array( __CLASS__, $a ) );
		}
	}

	// Rechte + Nonce prüfen
	private static function guard( string $nonce ): void {
		if ( ! current_user_can( 'mc_manage_partners' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $nonce );
	}

	// zurück zur Liste
	private static function back( string $args = '' ): void {
		$ex = isset( $_POST['kind'] ) && MC_Profiles::EXHIBITOR === $_POST['kind']; // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( admin_url( 'admin.php?page=' . ( $ex ? 'mc-profile-ex' : 'mc-profile' ) . $args ) );
		exit;
	}

	// ---- Daten
	public static function link( array $inv ): string {
		return add_query_arg( 'einladung', rawurlencode( (string) $inv['token'] ), home_url( '/' . MC_Profile_Roles::PAGE_NEW . '/' ) );
	}

	public static function get( int $id ): ?array {
		global $wpdb;
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . MC_DB::t( 'invites' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return $r ? $r : null;
	}

	// letzte 300
	public static function rows(): array {
		global $wpdb;
		return (array) $wpdb->get_results( 'SELECT * FROM ' . MC_DB::t( 'invites' ) . ' ORDER BY id DESC LIMIT 300', ARRAY_A ); // phpcs:ignore WordPress.DB
	}

	// Ablaufdatum, 30 Tage ab jetzt
	public static function expiry(): string {
		return gmdate( 'Y-m-d H:i:s', time() + 30 * DAY_IN_SECONDS );
	}

	// abgelaufen? (2099 = alter Link ohne Ablauf, zählt nicht)
	public static function expired( array $r ): bool {
		return ! empty( $r['expires_at'] ) && $r['expires_at'] < gmdate( 'Y-m-d H:i:s' );
	}

	// einmalig beim Update: alte Links mit Konto-Mail von Team/Admin löschen, Rest bekommt 30 Tage
	public static function cleanup_legacy(): void {
		global $wpdb;
		$t = MC_DB::t( 'invites' );
		foreach ( (array) $wpdb->get_results( "SELECT id, email FROM $t WHERE used_at IS NULL", ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
			$u = get_user_by( 'email', (string) $r['email'] );
			if ( $u && ( user_can( $u, 'manage_options' ) || user_can( $u, 'edit_others_posts' ) || array_diff( (array) $u->roles, array( 'mc_speaker', 'mc_exhibitor', 'customer', 'subscriber' ) ) ) ) {
				$wpdb->delete( $t, array( 'id' => (int) $r['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		}
		$wpdb->query( $wpdb->prepare( "UPDATE $t SET expires_at = %s WHERE used_at IS NULL AND expires_at >= '2090-01-01'", gmdate( 'Y-m-d H:i:s', time() + 14 * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB
	}

	// gültigen unbenutzten Link suchen (zeitsicherer Vergleich)
	public static function find_valid( string $token ): ?array {
		global $wpdb;
		if ( ! preg_match( '/^[a-f0-9]{40}$/', $token ) ) {
			return null;
		}
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . MC_DB::t( 'invites' ) . ' WHERE token = %s', $token ), ARRAY_A ); // phpcs:ignore WordPress.DB
		if ( ! $r || ! hash_equals( (string) $r['token'], $token ) || ! empty( $r['used_at'] ) || empty( $r['active'] ) || self::expired( $r ) ) {
			return null;
		}
		return $r;
	}

	// als benutzt markieren
	public static function mark_used( int $id, int $uid ): void {
		global $wpdb;
		$wpdb->update( MC_DB::t( 'invites' ), array( 'used_at' => MC_DB::now(), 'used_by' => $uid ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	// Status als Text
	public static function status( array $r ): string {
		if ( ! empty( $r['used_at'] ) ) {
			return 'used';
		}
		return ( empty( $r['active'] ) || self::expired( $r ) ) ? 'off' : 'open';
	}

	// Name vom verknüpften Speaker/Aussteller
	public static function target_name( array $r ): string {
		if ( (int) $r['link_id'] ) {
			if ( MC_Profiles::SPEAKER === $r['kind'] ) {
				$s = MC_Program::speaker( (int) $r['link_id'] );
				return $s ? (string) $s['name'] : '';
			}
			$p = MC_Partners::get( (int) $r['link_id'] );
			return $p ? (string) $p['name'] : '';
		}
		return (string) $r['name'];
	}

	public static function default_mail( array $r ): array {
		$name = self::target_name( $r );
		$ex   = '' !== (string) $r['email'] ? get_user_by( 'email', (string) $r['email'] ) : false;
		$hint = '';
		if ( $ex ) { // Hinweis „Konto gibt es schon“, Team muss sich vorher anmelden
			$hint = "Wichtig: Zu dieser E-Mail-Adresse gibt es auf der Website schon ein Konto. " . ( MC_Profile_Existing::is_team( $ex ) ? 'Bitte melde dich nach dem Klick zuerst damit an, dann verbindest du dein Profil.' : 'Du gibst dein bisheriges Passwort ein. Vergessen? Dann kannst du dir dort ein neues schicken lassen.' ) . "\n\n";
		}
		$t    = MC_Mail_Templates::render(
			MC_Profiles::SPEAKER === $r['kind'] ? 'invite_speaker' : 'invite_exhibitor',
			array(
				'anrede'        => 'Hallo' . ( '' !== $name ? ' ' . $name : '' ),
				'name'          => $name,
				'link'          => '{link}',
				'konto_hinweis' => $hint,
			)
		);
		return array( 'subject' => $t['subject'], 'body' => $t['body'] );
	}

	// ---- Aktionen
	public static function create(): void {
		global $wpdb;
		self::guard( 'mc_inv_create' );
		$kind = isset( $_POST['kind'] ) && MC_Profiles::SPEAKER === $_POST['kind'] ? MC_Profiles::SPEAKER : MC_Profiles::EXHIBITOR; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$link = isset( $_POST['link_id'] ) ? absint( $_POST['link_id'] ) : 0;
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$mail = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		if ( ! $link && '' === $name ) {
			MC_Actions::flash( 'error', __( 'Bitte einen vorhandenen Eintrag wählen oder einen Namen eintragen.', 'multichannel' ) );
			self::back();
		}
		$have = '' !== $mail ? get_user_by( 'email', $mail ) : false;
		if ( $have && ( user_can( $have, 'edit_posts' ) || user_can( $have, 'manage_woocommerce' ) ) && ! current_user_can( 'manage_options' ) ) {
			MC_Actions::flash( 'error', __( 'Für dieses Konto darf nur ein Admin einladen.', 'multichannel' ) );
			self::back();
		}
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			MC_DB::t( 'invites' ),
			array(
				'token'      => bin2hex( random_bytes( 20 ) ),
				'kind'       => $kind,
				'link_id'    => $link,
				'name'       => $name,
				'email'      => $mail,
				'created_at' => MC_DB::now(),
				'expires_at' => self::expiry(), // 30 Tage gültig
				'created_by' => get_current_user_id(),
			)
		);
		$id = (int) $wpdb->insert_id;
		MC_DB::audit( 'invite_create', 'invite', $id );
		MC_Actions::flash( 'ok', __( 'Link erstellt. Unten kannst du ihn kopieren oder per E-Mail senden.', 'multichannel' ) );
		self::back( '&neu=' . $id );
	}

	// Einladen per Modal: nur Art + E-Mail (+ Name), Link wird erstellt und gleich per Mail verschickt
	public static function send(): void {
		global $wpdb;
		self::guard( 'mc_inv_send' );
		$kind = isset( $_POST['kind'] ) && MC_Profiles::SPEAKER === $_POST['kind'] ? MC_Profiles::SPEAKER : MC_Profiles::EXHIBITOR; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$mail = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$link = isset( $_POST['link_id'] ) ? absint( $_POST['link_id'] ) : 0; // Sprecher aus dem Programm (Team-Profil)
		if ( ! is_email( $mail ) ) {
			MC_Actions::flash( 'error', __( 'Bitte eine gültige E-Mail-Adresse eintragen.', 'multichannel' ) );
			self::back();
		}
		if ( $link > 0 ) { // gewählter Eintrag muss es geben und frei sein
			$known = array_column( MC_Profile_Link::targets( $kind ), 'used', 'id' );
			if ( ! isset( $known[ $link ] ) ) {
				MC_Actions::flash( 'error', __( 'Diesen Eintrag gibt es nicht. Bitte noch mal wählen.', 'multichannel' ) );
				self::back();
			}
			if ( $known[ $link ] ) {
				MC_Actions::flash( 'error', __( 'Dieser Eintrag hat schon ein Konto.', 'multichannel' ) );
				self::back();
			}
		} elseif ( '' === $name ) {
			MC_Actions::flash( 'error', __( 'Bitte einen Eintrag wählen oder einen Namen für einen neuen eintragen.', 'multichannel' ) );
			self::back();
		}
		$have = get_user_by( 'email', $mail );
		if ( $have && ( user_can( $have, 'edit_posts' ) || user_can( $have, 'manage_woocommerce' ) ) && ! current_user_can( 'manage_options' ) ) {
			MC_Actions::flash( 'error', __( 'Für dieses Konto darf nur ein Admin einladen.', 'multichannel' ) );
			self::back();
		}
		if ( $have && MC_Profiles::by_user( (int) $have->ID, $kind ) ) {
			MC_Actions::flash( 'error', __( 'Diese Person hat schon ein Profil dieser Art. Sie kann sich unter „Mein Profil“ anmelden.', 'multichannel' ) );
			self::back();
		}
		if ( ! $have && username_exists( $mail ) ) {
			MC_Actions::flash( 'error', __( 'Zu dieser E-Mail gibt es schon ein Konto.', 'multichannel' ) );
			self::back();
		}
		// alte offene Links für dieselbe Adresse und Art ausschalten, nur der neueste gilt
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . MC_DB::t( 'invites' ) . ' SET active = 0 WHERE email = %s AND kind = %s AND used_at IS NULL', $mail, $kind ) ); // phpcs:ignore WordPress.DB
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			MC_DB::t( 'invites' ),
			array(
				'token'      => bin2hex( random_bytes( 20 ) ),
				'kind'       => $kind,
				'link_id'    => $link,
				'name'       => $name,
				'email'      => $mail,
				'created_at' => MC_DB::now(),
				'expires_at' => self::expiry(),
				'created_by' => get_current_user_id(),
			)
		);
		$id  = (int) $wpdb->insert_id;
		$inv = self::get( $id );
		MC_DB::audit( 'invite_create', 'invite', $id );
		$d  = self::default_mail( $inv );
		$ok = $inv && wp_mail( $mail, $d['subject'], strtr( $d['body'], array( '{link}' => self::link( $inv ) ) ) );
		MC_DB::audit( $ok ? 'invite_mail' : 'invite_mail_fail', 'invite', $id );
		/* translators: %s: E-Mail-Adresse */
		MC_Actions::flash( $ok ? 'ok' : 'error', $ok ? sprintf( __( 'Einladung an %s gesendet.', 'multichannel' ), $mail ) : __( 'Die E-Mail konnte nicht gesendet werden. Den Link findest du unten in der Liste zum Kopieren.', 'multichannel' ) );
		self::back();
	}

	public static function mail(): void {
		self::guard( 'mc_inv_mail' );
		$id  = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$inv = self::get( $id );
		$to  = isset( $_POST['to'] ) ? sanitize_email( wp_unslash( $_POST['to'] ) ) : '';
		if ( ! $inv || self::status( $inv ) !== 'open' || ! is_email( $to ) ) {
			MC_Actions::flash( 'error', __( 'E-Mail nicht gesendet: bitte eine gültige Adresse eintragen und einen offenen Link wählen.', 'multichannel' ) );
			self::back();
		}
		$subject = isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '';
		$body    = isset( $_POST['body'] ) ? sanitize_textarea_field( wp_unslash( $_POST['body'] ) ) : '';
		if ( false === strpos( $body, '{link}' ) ) {
			MC_Actions::flash( 'error', __( 'Im Text muss {link} stehen, sonst fehlt der Link.', 'multichannel' ) );
			self::back( '&neu=' . $id );
		}
		$body = strtr( $body, array( '{link}' => self::link( $inv ), '{bis}' => '' ) );
		$ok   = wp_mail( $to, $subject, $body );
		global $wpdb;
		$wpdb->update( MC_DB::t( 'invites' ), array( 'email' => $to ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		MC_DB::audit( $ok ? 'invite_mail' : 'invite_mail_fail', 'invite', $id );
		MC_Actions::flash( $ok ? 'ok' : 'error', $ok ? __( 'E-Mail mit dem Link wurde gesendet.', 'multichannel' ) : __( 'Die E-Mail konnte nicht gesendet werden.', 'multichannel' ) );
		self::back();
	}

	public static function switch(): void {
		global $wpdb;
		self::guard( 'mc_inv_switch' );
		$id  = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$inv = self::get( $id );
		if ( $inv && empty( $inv['used_at'] ) ) {
			$wpdb->update( MC_DB::t( 'invites' ), array( 'active' => empty( $inv['active'] ) ? 1 : 0 ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			MC_DB::audit( 'invite_switch', 'invite', $id );
		}
		self::back();
	}

	public static function revoke(): void {
		global $wpdb;
		self::guard( 'mc_inv_revoke' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$wpdb->delete( MC_DB::t( 'invites' ), array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		MC_DB::audit( 'invite_revoke', 'invite', $id );
		MC_Actions::flash( 'ok', __( 'Link gelöscht. Er funktioniert nicht mehr.', 'multichannel' ) );
		self::back();
	}

	public static function toggle(): void {
		self::guard( 'mc_inv_toggle' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$p  = MC_Profiles::get( $id );
		if ( $p ) {
			MC_Profiles::set_visible( $id, empty( $p['visible'] ) );
			MC_DB::audit( 'profile_toggle', 'profile', $id );
		}
		self::back();
	}

	public static function publish(): void {
		self::guard( 'mc_inv_publish' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$p  = MC_Profiles::get( $id );
		if ( $p ) {
			MC_Profiles::set_published( $id, empty( $p['published'] ) );
			MC_DB::audit( 'profile_publish', 'profile', $id );
			if ( empty( $p['published'] ) && (int) $p['user_id'] ) { // gerade online gegangen > Person bekommt Mail
				MC_Profile_Notify::mail_user( (int) $p['user_id'], 'profile_online', MC_Profiles::SPEAKER === $p['kind'] || 'profile' === $p['mode'] ? MC_Profiles::url( $p ) : home_url( '/' ) );
			}
			MC_Actions::flash( 'ok', empty( $p['published'] ) ? __( 'Profil veröffentlicht.', 'multichannel' ) : __( 'Profil zurück auf Entwurf gesetzt.', 'multichannel' ) );
		}
		self::back();
	}

	// wartende Änderung eines veröffentlichten Profils freigeben
	public static function approve(): void {
		self::guard( 'mc_inv_approve' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( MC_Profiles::approve_pending( $id ) ) {
			MC_DB::audit( 'profile_approve', 'profile', $id );
			$p = (array) MC_Profiles::get( $id );
			if ( (int) ( $p['user_id'] ?? 0 ) ) {
				MC_Profile_Notify::mail_user( (int) $p['user_id'], 'profile_online', MC_Profiles::SPEAKER === $p['kind'] || 'profile' === $p['mode'] ? MC_Profiles::url( $p ) : home_url( '/' ) );
			}
			MC_Actions::flash( 'ok', __( 'Änderung freigegeben, sie ist jetzt online.', 'multichannel' ) );
		}
		self::back();
	}

	// wartende Änderung verwerfen, die bisherige Version bleibt
	public static function discard(): void {
		self::guard( 'mc_inv_discard' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		MC_Profiles::discard_pending( $id );
		MC_DB::audit( 'profile_discard', 'profile', $id );
		MC_Actions::flash( 'ok', __( 'Änderung verworfen. Die bisherige Version bleibt online.', 'multichannel' ) );
		self::back();
	}

	public static function delete(): void {
		self::guard( 'mc_inv_delete' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		MC_Profiles::delete( $id, ! empty( $_POST['with_user'] ) );
		MC_DB::audit( 'profile_delete', 'profile', $id );
		MC_Actions::flash( 'ok', __( 'Profil gelöscht.', 'multichannel' ) );
		self::back();
	}
}
