<?php
defined( 'ABSPATH' ) || exit;

// Selbsttest Teil 2 - Einladung, Registrierung, Profil speichern (mit SVG), Rechte. Räumt alles auf
class MC_Selftest_Profiles {

	public static function steps(): array {
		global $wpdb;
		$res   = array();
		$me    = get_current_user_id();
		$mail  = 'mc-selftest-' . strtolower( wp_generate_password( 6, false ) ) . '@example.invalid';
		$name  = 'ZZ Selbsttest Aussteller';
		$mails = array();
		$cap   = static function ( $r, $atts ) use ( &$mails ) {
			$mails[] = $atts;
			return true;
		};
		add_filter( 'pre_wp_mail', $cap, 10, 2 );
		add_filter( 'send_auth_cookies', '__return_false' ); // dein Login bleibt unberührt
		$inv = null;
		$uid = 0;
		$tmp = '';
		$old = get_option( 'mc_settings' ); // Einstellungen vorher merken, werden unten wieder gesetzt
		try {
			MC_Selftest::post( array( 'MC_Invites', 'create' ), array( 'kind' => 'exhibitor', 'name' => $name, 'email' => $mail, 'days' => 5, '_wpnonce' => wp_create_nonce( 'mc_inv_create' ) ) );
			$inv   = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . MC_DB::t( 'invites' ) . ' WHERE name = %s ORDER BY id DESC LIMIT 1', $name ), ARRAY_A ); // phpcs:ignore WordPress.DB
			$res[] = array( $inv && 40 === strlen( (string) $inv['token'] ), 'Einladungslink wird erzeugt (geheimer Code mit 40 Zeichen)' );
			if ( ! $inv ) {
				return $res;
			}
			$res[] = array( null !== MC_Invites::find_valid( (string) $inv['token'] ) && null === MC_Invites::find_valid( str_repeat( '0', 40 ) ) && null === MC_Invites::find_valid( 'abc' ), 'Nur der echte Code wird akzeptiert' );
			MC_Selftest::post( array( 'MC_Invites', 'switch' ), array( 'id' => $inv['id'], '_wpnonce' => wp_create_nonce( 'mc_inv_switch' ) ) );
			$off   = null === MC_Invites::find_valid( (string) $inv['token'] );
			MC_Selftest::post( array( 'MC_Invites', 'switch' ), array( 'id' => $inv['id'], '_wpnonce' => wp_create_nonce( 'mc_inv_switch' ) ) );
			$res[] = array( $off && null !== MC_Invites::find_valid( (string) $inv['token'] ), 'Link-Schalter: aus = Link geht nicht, an = Link geht wieder' );
			MC_Selftest::post( array( 'MC_Invites', 'mail' ), array( 'id' => $inv['id'], 'to' => $mail, 'subject' => 'Test', 'body' => 'Link: {link} bis {bis}', '_wpnonce' => wp_create_nonce( 'mc_inv_mail' ) ) );
			$res[] = array( 1 === count( $mails ) && false !== strpos( (string) $mails[0]['message'], 'einladung=' . $inv['token'] ), 'E-Mail mit dem Link wird versendet' );

			// Registrierung
			$pw = 'Selbsttest-' . wp_generate_password( 8, false );
			MC_Selftest::post( array( 'MC_Profile_Register', 'handle' ), array( 'einladung' => $inv['token'], '_wpnonce' => wp_create_nonce( 'mc_profile_register' ), 'name' => $name, 'email' => $mail, 'pw' => $pw, 'pw2' => $pw, 'consent' => '1' ) );
			$u     = get_user_by( 'email', $mail );
			$uid   = $u ? (int) $u->ID : 0;
			$res[] = array( $u && in_array( 'mc_exhibitor', (array) $u->roles, true ), 'Registrierung legt ein Konto mit der Rolle „Aussteller“ an' );
			$res[] = array( null === MC_Invites::find_valid( (string) $inv['token'] ), 'Der Link ist danach verbraucht (nur einmal nutzbar)' );
			$res[] = array( $u && ! user_can( $u, 'edit_posts' ) && ! user_can( $u, 'upload_files' ) && ! MC_Access::may_backend( $u ), 'Aussteller hat keinerlei Recht aufs Backend' );
			$pr    = $uid ? MC_Profiles::by_user( $uid ) : null;
			$res[] = array( $pr && 'exhibitor' === $pr['kind'] && (int) $pr['partner_id'] > 0, 'Profil und Eintrag im Logo-Raster wurden angelegt' );
			if ( ! $pr ) {
				return $res;
			}

			// Profil speichern mit SVG-Schadcode + falscher Social-Adresse
			wp_set_current_user( $uid );
			$tmp = (string) tempnam( sys_get_temp_dir(), 'mcsvg' );
			file_put_contents( $tmp, '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><script>alert(1)</script><rect onclick="x()" width="10" height="10" fill="#d9076d"/></svg>' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$_FILES = array( 'logo' => array( 'name' => 'logo.svg', 'type' => 'image/svg+xml', 'tmp_name' => $tmp, 'error' => 0, 'size' => filesize( $tmp ) ) );
			MC_Selftest::post(
				array( 'MC_Profile_Edit', 'save' ),
				array( '_wpnonce' => wp_create_nonce( 'mc_profile_save' ), 'company' => $name, 'mode' => 'profile', 'website' => 'example.com', 'text' => "Zeile 1\nZeile 2", 'soc' => array( 'linkedin' => 'https://www.linkedin.com/company/x', 'facebook' => 'https://boese.example/x' ) )
			);
			$_FILES = array();
			$pr     = (array) MC_Profiles::by_user( $uid );
			$soc    = MC_Profiles::links( $pr );
			$att    = (int) $pr['logo_id'];
			$file   = $att ? (string) get_attached_file( $att ) : '';
			$body   = $file && file_exists( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
			$res[]  = array( $att > 0 && 'image/svg+xml' === get_post_mime_type( $att ), 'SVG-Logo wird angenommen' . ( $att > 0 ? '' : ' – Meldung: ' . wp_json_encode( get_transient( 'mc_pf_err_' . $uid ) ) ) );
			$res[]  = array( '' !== $body && false === stripos( $body, '<script' ) && false === stripos( $body, 'onclick' ) && false !== strpos( $body, '<rect' ), 'Schadcode im SVG (script, onclick) wird entfernt, das Logo bleibt' );
			$res[]  = array( 'https://example.com' === $pr['website'] && isset( $soc['linkedin'] ) && ! isset( $soc['facebook'] ), 'Website bekommt https, falsche Social-Adresse wird verworfen' );
			$res[]  = array( 'profile' === $pr['mode'] && '' !== $pr['slug'] && 0 === strpos( MC_Profiles::url( $pr ), home_url( '/aussteller/' ) ), 'Profilseite hat eine eigene Adresse /aussteller/…' );
			// erst Entwurf > kein Link, nach Freigabe > Link zur Profilseite
			MC_Profile_Public::reset();
			$vor    = '' === MC_Profile_Public::partner_url( (int) $pr['partner_id'] );
			MC_Profiles::set_published( (int) $pr['id'], true );
			MC_Profile_Public::reset();
			$res[]  = array( $vor && '' !== MC_Profile_Public::partner_url( (int) $pr['partner_id'] ), 'Logo im Raster führt erst nach Freigabe zur Profilseite (Modus „Profilseite“)' );

			// Nicht-SVG Logo ablehnen
			$_FILES = array( 'logo' => array( 'name' => 'logo.png', 'type' => 'image/png', 'tmp_name' => $tmp, 'error' => 0, 'size' => 10 ) );
			MC_Selftest::post( array( 'MC_Profile_Edit', 'save' ), array( '_wpnonce' => wp_create_nonce( 'mc_profile_save' ), 'company' => $name, 'mode' => 'profile', 'website' => 'example.com' ) );
			$_FILES = array();
			$pr2    = (array) MC_Profiles::by_user( $uid );
			$res[]  = array( (int) $pr2['logo_id'] === $att && false !== get_transient( 'mc_pf_err_' . $uid ), 'Logo als PNG wird abgelehnt, das alte SVG bleibt' );
			// wieder Entwurf, sonst wartet die Änderung auf Freigabe
			MC_Profiles::set_published( (int) $pr['id'], false );
			// Modus "nur Link"
			MC_Selftest::post( array( 'MC_Profile_Edit', 'save' ), array( '_wpnonce' => wp_create_nonce( 'mc_profile_save' ), 'company' => $name, 'mode' => 'link', 'website' => 'example.com' ) );
			MC_Profile_Public::reset();
			$res[] = array( '' === MC_Profile_Public::partner_url( (int) $pr['partner_id'] ), 'Modus „Nur Link zur Website“: Logo führt wieder direkt zur Website' );
			// Mail-Regel fürs Team
			$base  = is_array( $old ) ? $old : array();
			update_option( 'mc_settings', array_merge( $base, array( 'mail_route_on' => 1, 'mail_team' => 'team@example.invalid', 'mail_tickets_extra' => 'extra@example.invalid' ) ) );
			$res[] = array( 'team@example.invalid, extra@example.invalid' === apply_filters( 'woocommerce_email_recipient_new_order', 'x@y.invalid' ) && 'team@example.invalid' === get_option( 'admin_email' ), 'E-Mail-Regel an: Ticket-Mails an beide Adressen, sonstige Team-Mails nur an die Hauptadresse' );
			update_option( 'mc_settings', array_merge( $base, array( 'mail_route_on' => 0 ) ) );
			$res[] = array( 'x@y.invalid' === apply_filters( 'woocommerce_email_recipient_new_order', 'x@y.invalid' ) && 'team@example.invalid' !== get_option( 'admin_email' ), 'E-Mail-Regel aus: nichts wird umgeleitet' );
		} catch ( Throwable $e ) {
			$res[] = array( false, 'Abbruch: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ')' );
		}
		// aufräumen
		update_option( 'mc_settings', $old );
		wp_set_current_user( $me );
		$_FILES = array();
		if ( $tmp && file_exists( $tmp ) ) {
			unlink( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		if ( $uid ) {
			delete_transient( 'mc_pf_err_' . $uid );
			$p = MC_Profiles::by_user( $uid );
			if ( $p ) {
				if ( (int) $p['partner_id'] ) {
					MC_Partners::delete( (int) $p['partner_id'] );
				}
				MC_Profiles::delete( (int) $p['id'], true );
			}
		}
		if ( $inv ) {
			$wpdb->delete( MC_DB::t( 'invites' ), array( 'id' => (int) $inv['id'] ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		remove_filter( 'pre_wp_mail', $cap, 10 );
		remove_filter( 'send_auth_cookies', '__return_false' );
		$res[] = array( ! $uid || ! get_userdata( $uid ), 'Testkonto, Profil, Logo-Eintrag und Einladung wieder gelöscht' );
		return array_merge( $res, MC_Sharepic::selftest() ); // SharePic-Prüfungen hängen hier dran
	}
}
