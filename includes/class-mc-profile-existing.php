<?php
defined( 'ABSPATH' ) || exit;

// Einladung an eine E-Mail, zu der es schon ein WordPress-Konto gibt (z. B. Admin)
// Person gibt das bisherige Passwort ein (oder holt sich per Passwort vergessen ein neues)
// Team-Konten (Admin/Redakteur): erst normal anmelden, dann Link öffnen
class MC_Profile_Existing {

	// vorhandenes Konto zur Einladungs-E-Mail (nur wenn die Einladung eine E-Mail hat)
	public static function user( array $inv ): ?WP_User {
		$m = sanitize_email( (string) $inv['email'] );
		$u = '' !== $m ? get_user_by( 'email', $m ) : false;
		return $u instanceof WP_User ? $u : null;
	}

	// Admins/Redakteure nie nur über Link + Passwortfeld rein
	public static function is_team( WP_User $u ): bool {
		return user_can( $u, 'manage_options' ) || user_can( $u, 'edit_others_posts' ) || user_can( $u, 'mc_manage_tickets' ) || user_can( $u, 'edit_shop_orders' ) || user_can( $u, 'mc_export' );
	}

	// schon mit genau dem Konto angemeldet?
	public static function own( WP_User $u ): bool {
		return is_user_logged_in() && get_current_user_id() === (int) $u->ID;
	}

	// Team-Konto und noch nicht angemeldet > Kasten mit Anmelde-Knopf
	public static function login_box( array $inv ): string {
		$mail = (string) $inv['email'];
		$out  = '<div class="mc-pf-box"><h2>' . esc_html__( 'Bitte zuerst anmelden', 'multichannel' ) . '</h2>';
		/* translators: %s: E-Mail */
		$out .= '<p>' . esc_html( sprintf( __( '%s ist ein Team-Konto. Aus Sicherheitsgründen meldest du dich zuerst damit an. Danach kommst du wieder hierher und verbindest dein Profil.', 'multichannel' ), $mail ) ) . '</p>';
		if ( is_user_logged_in() ) {
			/* translators: %s: E-Mail */
			$out .= '<p>' . esc_html( sprintf( __( 'Gerade bist du als %s angemeldet.', 'multichannel' ), wp_get_current_user()->user_email ) ) . '</p>';
		}
		$out .= '<p><a class="mc-pf-btn" href="' . esc_url( wp_login_url( MC_Invites::link( $inv ), true ) ) . '">' . esc_html__( 'Jetzt anmelden', 'multichannel' ) . '</a></p>';
		return $out . '</div>';
	}

	// Passwort-Felder + Fenster (für das Anmeldeformular)
	public static function fields( bool $existing ): void {
		if ( ! $existing ) {
			?>
				<label><?php esc_html_e( 'Passwort (mindestens 10 Zeichen)', 'multichannel' ); ?>
					<input type="password" name="pw" required minlength="10" autocomplete="new-password"></label>
				<label><?php esc_html_e( 'Passwort wiederholen', 'multichannel' ); ?>
					<input type="password" name="pw2" required minlength="10" autocomplete="new-password"></label>
			<?php
			return;
		}
		?>
				<input type="hidden" name="pw_mode" id="mc-pw-mode" value="keep">
				<div id="mc-pw-keep">
					<label><?php esc_html_e( 'Dein bisheriges Passwort', 'multichannel' ); ?>
						<input type="password" name="pw_old" autocomplete="current-password"></label>
				</div>
				<div id="mc-pw-new" hidden>
					<label><?php esc_html_e( 'Neues Passwort (mindestens 10 Zeichen)', 'multichannel' ); ?>
						<input type="password" name="pw" minlength="10" autocomplete="new-password" disabled></label>
					<label><?php esc_html_e( 'Neues Passwort wiederholen', 'multichannel' ); ?>
						<input type="password" name="pw2" minlength="10" autocomplete="new-password" disabled></label>
				</div>
				<p class="mc-pf-note"><a href="#" id="mc-pw-again"><?php esc_html_e( 'Passwort-Auswahl noch mal ändern', 'multichannel' ); ?></a></p>
		<?php
	}

	public static function modal( string $mail ): void {
		?>
<div class="mc-modal" id="mc-pw-modal" role="dialog" aria-modal="true" aria-labelledby="mc-pw-t" style="position:fixed;inset:0;z-index:100000;background:rgba(var(--mc-dark-rgb,18,17,29),.8);display:flex;align-items:center;justify-content:center;padding:16px">
	<div style="background:#fff;border-radius:18px;max-width:520px;width:100%;padding:28px 26px;box-shadow:0 30px 80px rgba(0,0,0,.5);color:var(--mc-dark,#12111d)">
		<h2 id="mc-pw-t" style="margin:0 0 10px;font-size:26px"><?php esc_html_e( 'Du hast schon ein Konto', 'multichannel' ); ?></h2>
		<p style="margin:0 0 16px"><?php
			/* translators: %s: E-Mail */
			echo esc_html( sprintf( __( 'Zu %s gibt es auf dieser Website schon ein Konto. Was möchtest du tun?', 'multichannel' ), $mail ) );
		?></p>
		<label style="display:flex;gap:12px;align-items:flex-start;padding:12px 14px;border:2px solid #e3e3ea;border-radius:12px;cursor:pointer;margin-top:10px;font-weight:400"><input type="radio" name="mc_pwc" value="keep" checked style="margin-top:5px"><span style="display:block"><strong><?php esc_html_e( 'Mein bisheriges Passwort behalten', 'multichannel' ); ?></strong><br><small><?php esc_html_e( 'Du gibst gleich dein altes Passwort ein. Alles andere bleibt, wie es ist.', 'multichannel' ); ?></small></span></label>
		<p style="margin:12px 0 0"><small><?php esc_html_e( 'Passwort vergessen?', 'multichannel' ); ?> <a href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Hier ein neues per E-Mail anfordern.', 'multichannel' ); ?></a></small></p>
		<p style="margin:18px 0 0"><button type="button" class="mc-pf-btn" id="mc-pw-go"><?php esc_html_e( 'Weiter', 'multichannel' ); ?></button></p>
	</div>
</div>
<script>
(function(){
	var m=document.getElementById('mc-pw-modal'),mode=document.getElementById('mc-pw-mode'),k=document.getElementById('mc-pw-keep'),n=document.getElementById('mc-pw-new');
	function set(v){
		mode.value=(v==='new'?'overwrite':'keep');
		k.hidden=(v==='new');n.hidden=(v!=='new');
		k.querySelectorAll('input').forEach(function(i){i.disabled=(v==='new');i.required=(v!=='new');});
		n.querySelectorAll('input').forEach(function(i){i.disabled=(v!=='new');i.required=(v==='new');});
		m.hidden=true;m.style.display='none';document.documentElement.style.overflow=''; // display:flex vom Modal schlägt hidden, darum auch display
	}
	document.documentElement.style.overflow='hidden';
	document.getElementById('mc-pw-go').addEventListener('click',function(){set(document.querySelector('input[name=mc_pwc]:checked').value);});
	document.getElementById('mc-pw-again').addEventListener('click',function(e){e.preventDefault();m.hidden=false;m.style.display='flex';document.documentElement.style.overflow='hidden';});
	k.querySelectorAll('input').forEach(function(i){i.required=true;});
})();
</script>
		<?php
	}

	// Anmeldung bei vorhandenem Konto. Gibt Profil-ID zurück oder bricht mit Fehlercode ab (Redirect über $fail)
	public static function register( array $inv, WP_User $u, string $name, callable $fail ): int {
		$kind = (string) $inv['kind'];
		if ( MC_Profiles::by_user( $u->ID, $kind ) ) {
			$fail( 'dup' );
		}
		$mode = isset( $_POST['pw_mode'] ) && 'overwrite' === $_POST['pw_mode'] ? 'overwrite' : 'keep'; // phpcs:ignore WordPress.Security.NonceVerification
		$own  = self::own( $u ); // schon angemeldet, kein Passwort nötig
		$old  = isset( $_POST['pw_old'] ) ? (string) wp_unslash( $_POST['pw_old'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		if ( ! $own ) {
			// Passwort überschreiben gibt es nicht mehr (Team sieht den Link), nur altes Passwort oder Passwort vergessen
			if ( 'keep' !== $mode || '' === $old ) {
				$fail( 'oldpw' );
			}
			if ( self::is_team( $u ) ) { // Admins/Redakteure nie über den Einladungsweg anmelden
				$fail( 'login' );
			}
			$chk = wp_authenticate( $u->user_login, $old ); // normaler Login, damit Bremsen/2FA greifen
			if ( is_wp_error( $chk ) || (int) $chk->ID !== (int) $u->ID ) {
				$fail( 'oldpw' );
			}
		}
		global $wpdb;
		$link = (int) $inv['link_id'];
		$col  = MC_Profiles::SPEAKER === $kind ? 'speaker_id' : 'partner_id';
		if ( $link && (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . MC_DB::t( 'profiles' ) . " WHERE $col = %d AND user_id > 0", $link ) ) > 0 ) { // phpcs:ignore WordPress.DB
			$fail( 'dup' ); // Eintrag hat schon ein anderes Konto
		}
		// Link atomar belegen (kein Doppelnutzen bei gleichzeitigen Anfragen)
		if ( 1 !== (int) $wpdb->query( $wpdb->prepare( 'UPDATE ' . MC_DB::t( 'invites' ) . ' SET used_at = %s WHERE id = %d AND used_at IS NULL', MC_DB::now(), (int) $inv['id'] ) ) ) { // phpcs:ignore WordPress.DB
			$fail( 'dup' );
		}
		$u->add_role( MC_Profiles::SPEAKER === $kind ? 'mc_speaker' : 'mc_exhibitor' ); // zusätzliche Rolle, Admin bleibt Admin
		update_user_meta( $u->ID, 'mc_active_kind', $kind ); // neues Profil gleich zeigen
		update_user_meta( $u->ID, 'mc_profile_consent', MC_DB::now() );
		MC_DB::audit( 'profile_register_existing_' . ( $own ? 'session' : $mode ), 'user', (int) $u->ID );
		$cl   = $link ? (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . MC_DB::t( 'profiles' ) . " WHERE $col = %d AND user_id = 0", $link ) ) : 0; // phpcs:ignore WordPress.DB
		if ( $cl ) {
			$wpdb->update( MC_DB::t( 'profiles' ), array( 'user_id' => (int) $u->ID ), array( 'id' => $cl ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return $cl;
		}
		$pid = MC_Profiles::create( (int) $u->ID, $kind, '' !== $name ? $name : (string) $u->display_name, MC_Profiles::EXHIBITOR === $kind ? $link : 0, MC_Profiles::SPEAKER === $kind ? $link : 0 );
		return $pid;
	}
}
