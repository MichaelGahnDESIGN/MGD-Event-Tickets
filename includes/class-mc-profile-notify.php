<?php
defined( 'ABSPATH' ) || exit;

// Hinweis fürs Team: Profil (Entwurf) wurde ausgefüllt und wartet auf Freigabe
// Mail (max. 1x pro 12 Std je Profil) + Meldung im Backend + Zahl am Menüpunkt
class MC_Profile_Notify {

	const META = 'mc_pf_saved';

	public static function init(): void {
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'admin_menu', array( __CLASS__, 'bubble' ), 99 );
	}

	// Anzahl Entwürfe, die der Nutzer schon mal gespeichert hat
	public static function waiting(): int {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . MC_DB::t( 'profiles' ) . ' p JOIN ' . $wpdb->usermeta . " um ON um.user_id = p.user_id AND um.meta_key = '" . self::META . "' WHERE (p.published = 0 OR (p.pending IS NOT NULL AND p.pending <> ''))" ); // phpcs:ignore WordPress.DB
	}

	// die wartenden Profile selbst (Name, Art, Zeitpunkt), damit man sieht welches gemeint ist
	public static function waiting_profiles(): array {
		global $wpdb;
		$rows = (array) $wpdb->get_results( 'SELECT p.*, um.meta_value AS saved_at FROM ' . MC_DB::t( 'profiles' ) . ' p JOIN ' . $wpdb->usermeta . " um ON um.user_id = p.user_id AND um.meta_key = '" . self::META . "' WHERE (p.published = 0 OR (p.pending IS NOT NULL AND p.pending <> '')) ORDER BY um.meta_value ASC", ARRAY_A ); // phpcs:ignore WordPress.DB
		return $rows;
	}

	// beim Speichern im Frontend aufgerufen
	public static function saved( array $p, int $uid ): void {
		$live = ! empty( $p['published'] ); // veröffentlicht: Änderung wartet als "ausstehend", online erst nach Freigabe
		update_user_meta( $uid, self::META, time() );
		$last = (int) get_user_meta( $uid, 'mc_pf_mailed', true );
		if ( time() - $last < 12 * HOUR_IN_SECONDS ) {
			return;
		}
		update_user_meta( $uid, 'mc_pf_mailed', time() );
		$to = MC_Mail_Routing::team();
		if ( '' === $to ) {
			$to = (string) get_option( 'admin_email' );
		}
		$t = MC_Mail_Templates::render( $live ? 'profile_changed' : 'profile_waiting', array( 'name' => (string) $p['name'], 'art' => MC_Profiles::kind_label( (string) $p['kind'] ), 'link' => self::review_link( $p ) ) );
		wp_mail( $to, $t['subject'], $t['body'] );
		if ( ! $live ) { // Person selbst: kurze Bestätigung, muss nix tun
			self::mail_user( $uid, 'profile_saved', MC_Profiles::edit_url() );
		}
	}

	// Link direkt zum Profil in der Liste (Zeile wird markiert)
	public static function review_link( array $p ): string {
		$page = MC_Profiles::EXHIBITOR === ( $p['kind'] ?? '' ) ? 'mc-profile-ex' : 'mc-profile';
		return admin_url( 'admin.php?page=' . $page . '&pruefen=' . (int) ( $p['id'] ?? 0 ) ) . '#mc-pf-' . (int) ( $p['id'] ?? 0 );
	}

	// Mail an die Person (Konto-Adresse), Text aus E-Mails > Texte
	public static function mail_user( int $uid, string $key, string $link ): void {
		$u = $uid ? get_userdata( $uid ) : false;
		if ( ! $u || ! is_email( $u->user_email ) ) {
			return;
		}
		$p = (array) MC_Profiles::by_user( $uid );
		$n = trim( (string) ( $p['name'] ?? '' ) );
		$t = MC_Mail_Templates::render( $key, array( 'anrede' => 'Hallo' . ( '' !== $n ? ' ' . $n : '' ), 'name' => $n, 'link' => $link ) );
		wp_mail( $u->user_email, $t['subject'], $t['body'] );
	}

	// gelbe Meldung auf allen Backend-Seiten
	public static function notice(): void {
		if ( ! current_user_can( 'mc_manage_partners' ) ) {
			return;
		}
		$n = self::waiting();
		if ( $n < 1 ) {
			return;
		}
		$li = array();
		foreach ( self::waiting_profiles() as $w ) {
			$li[] = '<a href="' . esc_url( self::review_link( $w ) ) . '"><strong>' . esc_html( (string) $w['name'] ) . '</strong></a> (' . esc_html( MC_Profiles::kind_label( (string) $w['kind'] ) ) . ', ' . esc_html( wp_date( 'd.m. H:i', (int) $w['saved_at'] ) ) . ')';
		}
		echo '<div class="notice notice-warning"><p><strong>' . esc_html(
			/* translators: %d: Anzahl */
			sprintf( _n( '%d Profil wartet auf Freigabe:', '%d Profile warten auf Freigabe:', $n, 'multichannel' ), $n )
		) . '</strong> ' . implode( ', ', $li ) . ' – ' . esc_html__( 'zum Prüfen anklicken', 'multichannel' ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	// rote Zahl am Menü (Multichannel + Profile & Einladungen)
	public static function bubble(): void {
		global $menu, $submenu;
		if ( ! current_user_can( 'mc_manage_partners' ) ) {
			return;
		}
		$n = self::waiting();
		if ( $n < 1 ) {
			return;
		}
		$b = ' <span class="awaiting-mod count-' . (int) $n . '"><span class="pending-count">' . (int) $n . '</span></span>';
		foreach ( (array) $menu as $k => $m ) {
			if ( isset( $m[2] ) && 'multichannel' === $m[2] ) {
				$menu[ $k ][0] .= $b; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
		foreach ( (array) ( $submenu['multichannel'] ?? array() ) as $k => $m ) {
			if ( isset( $m[2] ) && 'mc-profile' === $m[2] ) {
				$submenu['multichannel'][ $k ][0] .= $b; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
	}
}
