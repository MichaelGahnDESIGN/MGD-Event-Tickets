<?php
defined( 'ABSPATH' ) || exit;

// Login-Konto zu einem Profil (Speaker/Aussteller) zuweisen oder lösen (Team im Backend)
class MC_Profile_Account {

	public static function init(): void {
		add_action( 'wp_ajax_mc_acc_search', array( __CLASS__, 'ajax' ) );
	}

	// Konten, die man zuweisen darf: keine Team-Rechte, nicht schon bei einem anderen Profil. Nur per Suche (ab 3 Zeichen, max. 20)
	public static function candidates( int $pid, string $term ): array {
		$out  = array();
		$term = trim( $term );
		if ( strlen( $term ) < 3 ) {
			return $out;
		}
		$users = get_users(
			array(
				'fields'         => array( 'ID', 'user_email', 'display_name' ),
				'number'         => 60,
				'orderby'        => 'user_email',
				'search'         => '*' . $term . '*',
				'search_columns' => array( 'user_email', 'user_login', 'display_name' ),
			)
		);
		foreach ( $users as $u ) {
			if ( self::locked( (int) $u->ID ) ) {
				continue;
			}
			$pk    = (string) ( MC_Profiles::get( $pid )['kind'] ?? '' );
			$other = MC_Profiles::by_user( (int) $u->ID, $pk );
			if ( $other && (int) $other['id'] !== $pid ) {
				continue;
			}
			$out[] = array( 'mail' => (string) $u->user_email, 'name' => (string) $u->display_name );
			if ( count( $out ) >= 20 ) {
				break;
			}
		}
		return $out;
	}

	// Team-Konten darf nur die Person selbst zuweisen (das eigene)
	private static function locked( int $uid ): bool {
		return get_current_user_id() !== $uid && ( user_can( $uid, 'edit_posts' ) || user_can( $uid, 'manage_woocommerce' ) || user_can( $uid, 'manage_options' ) );
	}

	// Tipp-Suche im Backend
	public static function ajax(): void {
		check_ajax_referer( 'mc_acc_search', 'n' );
		if ( ! current_user_can( 'mc_manage_partners' ) ) {
			wp_send_json_error( null, 403 );
		}
		$q   = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		$pid = isset( $_GET['pid'] ) ? absint( $_GET['pid'] ) : 0;
		wp_send_json_success( self::candidates( $pid, $q ) );
	}

	// Konto per E-Mail zuweisen (Konto muss es schon geben), gibt Fehlertext zurück oder ''
	public static function assign( int $pid, string $kind, string $mail ): string {
		$u = get_user_by( 'email', sanitize_email( $mail ) );
		if ( ! $u ) {
			return __( 'Zu dieser E-Mail gibt es noch kein Konto. Bitte die Person einladen.', 'multichannel' );
		}
		$other = MC_Profiles::by_user( (int) $u->ID, $kind );
		if ( $other && (int) $other['id'] !== $pid ) {
			return __( 'Dieses Konto gehört schon zu einem anderen Profil.', 'multichannel' );
		}
		if ( self::locked( (int) $u->ID ) ) {
			return __( 'Dieses Konto hat Team-Rechte. Zuweisen kann es nur die Person selbst (damit angemeldet), oder du lädst sie ein.', 'multichannel' );
		}
		global $wpdb;
		$wpdb->update( MC_DB::t( 'profiles' ), array( 'user_id' => (int) $u->ID ), array( 'id' => $pid ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( ! in_array( $kind, MC_Profiles::kinds_of( $u ), true ) ) {
			$u->add_role( MC_Profiles::SPEAKER === $kind ? 'mc_speaker' : 'mc_exhibitor' );
		}
		MC_DB::audit( 'profile_account_assign', 'profile', $pid );
		return '';
	}

	// Verknüpfung lösen (Konto und Profil bleiben bestehen)
	public static function unlink( int $pid ): void {
		global $wpdb;
		$wpdb->update( MC_DB::t( 'profiles' ), array( 'user_id' => 0 ), array( 'id' => $pid ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		MC_DB::audit( 'profile_account_unlink', 'profile', $pid );
	}

	// Box im Formular (Teil der Edit-Ansichten) - $p Profil, $kind speaker|exhibitor
	public static function box( array $p, string $kind ): void {
		$u   = (int) ( $p['user_id'] ?? 0 ) ? get_userdata( (int) $p['user_id'] ) : null;
		echo '<h3>' . esc_html__( 'Login-Konto', 'multichannel' ) . '</h3>';
		echo '<p class="description">' . ( $u
			? esc_html( sprintf( /* translators: 1: E-Mail, 2: Name */ __( 'Verknüpft mit: %1$s (%2$s). Mit diesem Konto kann man sich anmelden und unter „Mein Profil“ selbst Änderungen machen.', 'multichannel' ), $u->user_email, $u->display_name ) )
			: esc_html__( 'Noch kein Konto verknüpft. Du kannst ein vorhandenes Konto zuweisen oder die Person in der Liste einladen (dann legt sie ihr Konto selbst an).', 'multichannel' ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<p><label>' . esc_html__( 'Konto zuweisen (E-Mail tippen, ab 3 Zeichen kommen Vorschläge)', 'multichannel' ) . '<br><input type="email" name="account_mail" class="regular-text" list="mc-acc-list" value="" autocomplete="off" placeholder="name@firma.de"></label>';
		echo '<datalist id="mc-acc-list"></datalist></p>';
		// Treffer erst beim Tippen holen (ab 3 Zeichen, nicht alle Kunden auf einmal)
		$cfg = array( 'url' => admin_url( 'admin-ajax.php' ), 'n' => wp_create_nonce( 'mc_acc_search' ), 'pid' => (int) ( $p['id'] ?? 0 ) );
		echo '<script>(function(){var i=document.querySelector("input[name=account_mail]"),l=document.getElementById("mc-acc-list"),c=' . wp_json_encode( $cfg ) . ',t;if(!i||!l){return;}i.addEventListener("input",function(){clearTimeout(t);var v=i.value.trim();if(v.length<3){l.innerHTML="";return;}t=setTimeout(function(){fetch(c.url+"?action=mc_acc_search&n="+encodeURIComponent(c.n)+"&pid="+c.pid+"&q="+encodeURIComponent(v),{credentials:"same-origin"}).then(function(r){return r.json();}).then(function(j){l.innerHTML="";((j&&j.data)||[]).forEach(function(x){var o=document.createElement("option");o.value=x.mail;o.textContent=x.name;l.appendChild(o);});}).catch(function(){});},250);});})();</script>'; // phpcs:ignore WordPress.Security.EscapeOutput
		if ( $u ) {
			echo '<p><label><input type="checkbox" name="account_unlink" value="1"> ' . esc_html__( 'Verknüpfung mit dem Konto lösen (Konto und Profil bleiben bestehen)', 'multichannel' ) . '</label></p>';
		}
	}
}
