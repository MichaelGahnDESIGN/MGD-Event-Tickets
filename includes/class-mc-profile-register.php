<?php
defined( 'ABSPATH' ) || exit;

// Registrierung per Einladungslink [mc_profil_anlegen]
// Seite nirgends verlinkt, geht nur mit geheimem Link
class MC_Profile_Register {

	public static function init(): void {
		add_shortcode( 'mc_profil_anlegen', array( __CLASS__, 'render' ) );
		add_action( 'admin_post_nopriv_mc_profile_register', array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_mc_profile_register', array( __CLASS__, 'handle' ) );
	}

	private static function token(): string {
		$raw = isset( $_REQUEST['einladung'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['einladung'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return substr( $raw, 0, 64 );
	}

	// Bremse: max 20 Versuche / 15 Min pro Adresse
	// Bremse pro IP, gezählt wird nur beim Absenden ($count)
	private static function limited( bool $count = false ): bool {
		$k = 'mc_reg_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
		$n = (int) get_transient( $k );
		if ( $count ) {
			set_transient( $k, $n + 1, 15 * MINUTE_IN_SECONDS );
		}
		return $n >= 20;
	}

	private static function errors(): array {
		return array(
			'mail'    => __( 'Bitte eine gültige E-Mail-Adresse eintragen.', 'multichannel' ),
			'exists'  => __( 'Mit dieser E-Mail gibt es schon ein Konto. Bitte melde dich unter „Mein Profil“ an.', 'multichannel' ),
			'pw'      => __( 'Das Passwort braucht mindestens 10 Zeichen und beide Felder müssen gleich sein.', 'multichannel' ),
			'consent' => __( 'Bitte stimme der Veröffentlichung deiner Profilangaben zu.', 'multichannel' ),
			'name'    => __( 'Bitte einen Namen eintragen.', 'multichannel' ),
			'login'   => __( 'Bitte melde dich zuerst mit diesem Konto an und öffne dann den Link noch mal.', 'multichannel' ),
			'oldpw'   => __( 'Das bisherige Passwort stimmt nicht. Bitte noch mal versuchen.', 'multichannel' ),
			'dup'     => __( 'Für diesen Eintrag gibt es schon ein Profil. Bitte melde dich unter „Mein Profil“ an.', 'multichannel' ),
		);
	}

	public static function render(): string {
		nocache_headers();
		$tk0  = self::token();
		$inv0 = '' !== $tk0 ? MC_Invites::find_valid( $tk0 ) : null;
		if ( is_user_logged_in() && MC_Profiles::role_of( wp_get_current_user() ) && ( ! $inv0 || in_array( (string) $inv0['kind'], MC_Profiles::kinds_of( wp_get_current_user() ), true ) ) ) {
			return '<div class="mc-pf-box"><p>' . esc_html__( 'Du bist schon angemeldet.', 'multichannel' ) . '</p><p><a class="mc-pf-btn" href="' . esc_url( MC_Profiles::edit_url() ) . '">' . esc_html__( 'Zu meinem Profil', 'multichannel' ) . '</a></p></div>';
		}
		wp_enqueue_style( 'mc-profile', MC_URL . 'assets/profile.css', array(), MC_VERSION );
		$bad = '<div class="mc-pf-box"><p>' . esc_html( MC_Event::t( __( 'Dieser Link ist ungültig oder abgelaufen. Bitte frage beim {team} nach einem neuen Link.', 'multichannel' ) ) ) . '</p></div>';
		if ( self::limited() ) {
			return $bad;
		}
		$token = self::token();
		$inv   = MC_Invites::find_valid( $token );
		if ( ! $inv ) {
			return $bad;
		}
		$name = MC_Invites::target_name( $inv );
		$ex   = MC_Profile_Existing::user( $inv );
		$own  = $ex && MC_Profile_Existing::own( $ex );
		if ( $ex && ! $own && MC_Profile_Existing::is_team( $ex ) ) {
			return MC_Profile_Existing::login_box( $inv );
		}
		$err  = isset( $_GET['fehler'] ) ? sanitize_key( wp_unslash( $_GET['fehler'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$errs = self::errors();
		ob_start();
		?>
		<div class="mc-pf-box">
			<h2><?php echo esc_html( MC_Profiles::SPEAKER === $inv['kind'] ? __( 'Speaker-Profil anlegen', 'multichannel' ) : __( 'Aussteller-Profil anlegen', 'multichannel' ) ); ?></h2>
			<p><?php echo esc_html( $own ? __( 'Du bist schon angemeldet, ein Passwort brauchst du nicht. 1) Unten auf „Profil verbinden und weiter“ klicken. 2) Foto, Text und Thema eintragen. Deine Seite ist erst ein Entwurf, wir schalten sie nach einem kurzen Blick frei.', 'multichannel' ) : __( 'So geht es: 1) Unten ein Passwort wählen. 2) Auf „Konto anlegen und weiter“ klicken. 3) Foto, Text und Thema eintragen. Fertig! Deine Seite ist erst ein Entwurf, wir schalten sie nach einem kurzen Blick frei.', 'multichannel' ) ); ?></p>
			<?php if ( isset( $errs[ $err ] ) ) : ?><p class="mc-pf-err" role="alert"><?php echo esc_html( $errs[ $err ] ); ?></p><?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mc-pf-form">
				<input type="hidden" name="action" value="mc_profile_register">
				<input type="hidden" name="einladung" value="<?php echo esc_attr( $token ); ?>">
				<?php wp_nonce_field( 'mc_profile_register' ); ?>
				<p class="mc-pf-hp" aria-hidden="true"><label>Website <input type="text" name="website2" tabindex="-1" autocomplete="off"></label></p>
				<label><?php echo esc_html( MC_Profiles::SPEAKER === $inv['kind'] ? __( 'Dein Name', 'multichannel' ) : __( 'Firmenname', 'multichannel' ) ); ?>
					<input type="text" name="name" value="<?php echo esc_attr( $name ); ?>" required maxlength="120" autocomplete="name"></label>
				<label><?php esc_html_e( 'E-Mail (damit meldest du dich später an)', 'multichannel' ); ?>
					<input type="email" name="email" value="<?php echo esc_attr( (string) $inv['email'] ); ?>" required autocomplete="email"<?php echo '' !== (string) $inv['email'] ? ' readonly' : ''; ?>></label>
				<?php if ( ! $own ) { MC_Profile_Existing::fields( (bool) $ex ); } ?>
				<label class="mc-pf-check"><input type="checkbox" name="consent" value="1" required>
					<span><?php echo esc_html( MC_Event::t( __( 'Ich bin einverstanden, dass meine Profilangaben (Name, Firma, Foto, Logo, Text, Links) öffentlich auf {host} gezeigt werden. Ich kann das Profil jederzeit ändern oder löschen lassen.', 'multichannel' ) ) ); ?>
						<a href="<?php echo esc_url( home_url( '/datenschutz/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Datenschutz', 'multichannel' ); ?></a></span></label>
				<p><button type="submit" class="mc-pf-btn"><?php echo esc_html( $own ? __( 'Profil verbinden und weiter', 'multichannel' ) : __( 'Konto anlegen und weiter', 'multichannel' ) ); ?></button></p>
			</form>
		</div>
		<?php if ( $ex && ! $own ) { MC_Profile_Existing::modal( (string) $inv['email'] ); } ?>
		<?php
		return (string) ob_get_clean();
	}

	private static function fail( string $token, string $code ): void {
		wp_safe_redirect( add_query_arg( array( 'einladung' => $token, 'fehler' => $code ), home_url( '/' . MC_Profile_Roles::PAGE_NEW . '/' ) ) );
		exit;
	}

	public static function handle(): void {
		$token = self::token();
		if ( self::limited( true ) || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'mc_profile_register' ) || ! empty( $_POST['website2'] ) ) {
			wp_die( esc_html__( 'Anfrage abgelehnt. Bitte die Seite neu laden.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		$inv = MC_Invites::find_valid( $token );
		if ( ! $inv ) {
			wp_die( esc_html__( 'Dieser Link ist ungültig oder abgelaufen.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		$name  = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$mail  = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$pw    = isset( $_POST['pw'] ) ? (string) wp_unslash( $_POST['pw'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$pw2   = isset( $_POST['pw2'] ) ? (string) wp_unslash( $_POST['pw2'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$kind  = (string) $inv['kind'];
		$link  = (int) $inv['link_id'];
		$claim = 0;
		if ( '' === $name ) {
			self::fail( $token, 'name' );
		}
		if ( ! is_email( $mail ) ) {
			self::fail( $token, 'mail' );
		}
		// Einladung gilt nur für die eingeladene Adresse (Zuordnung über E-Mail)
		if ( '' !== (string) $inv['email'] ) {
			$mail = sanitize_email( (string) $inv['email'] );
		}
		if ( empty( $_POST['consent'] ) ) {
			self::fail( $token, 'consent' );
		}
		// Konto zur eingeladenen Adresse gibt es schon (z. B. Admin): Passwort behalten oder überschreiben
		$ex = MC_Profile_Existing::user( $inv );
		if ( $ex ) {
			$own = MC_Profile_Existing::own( $ex );
			MC_Profile_Existing::register( $inv, $ex, $name, static function ( string $c ) use ( $token ): void { self::fail( $token, $c ); } );
			MC_Invites::mark_used( (int) $inv['id'], (int) $ex->ID );
			if ( ! $own ) { // laufende Anmeldung nicht anfassen
				wp_set_current_user( $ex->ID );
				wp_set_auth_cookie( $ex->ID, false );
			}
			wp_safe_redirect( add_query_arg( 'willkommen', '1', MC_Profiles::edit_url() ) );
			exit;
		}
		if ( strlen( $pw ) < 10 || $pw !== $pw2 ) {
			self::fail( $token, 'pw' );
		}
		if ( email_exists( $mail ) || username_exists( $mail ) ) {
			self::fail( $token, 'exists' );
		}
		global $wpdb;
		// Link atomar belegen (kein Doppelnutzen bei gleichzeitigen Anfragen)
		if ( 1 !== (int) $wpdb->query( $wpdb->prepare( 'UPDATE ' . MC_DB::t( 'invites' ) . ' SET used_at = %s WHERE id = %d AND used_at IS NULL', MC_DB::now(), (int) $inv['id'] ) ) ) { // phpcs:ignore WordPress.DB
			self::fail( $token, 'dup' );
		}
		if ( $link ) {
			$col = MC_Profiles::SPEAKER === $kind ? 'speaker_id' : 'partner_id';
			if ( (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . MC_DB::t( 'profiles' ) . " WHERE $col = %d AND user_id > 0", $link ) ) > 0 ) { // phpcs:ignore WordPress.DB
				$wpdb->update( MC_DB::t( 'invites' ), array( 'used_at' => null ), array( 'id' => (int) $inv['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::fail( $token, 'dup' );
			}
			$claim = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . MC_DB::t( 'profiles' ) . " WHERE $col = %d AND user_id = 0", $link ) ); // phpcs:ignore WordPress.DB
		}
		$uid = wp_insert_user(
			array(
				'user_login'   => substr( $mail, 0, 60 ),
				'user_email'   => $mail,
				'user_pass'    => $pw,
				'display_name' => $name,
				'nickname'     => $name,
				'role'         => MC_Profiles::SPEAKER === $kind ? 'mc_speaker' : 'mc_exhibitor',
			)
		);
		if ( is_wp_error( $uid ) ) {
			$wpdb->update( MC_DB::t( 'invites' ), array( 'used_at' => null ), array( 'id' => (int) $inv['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::fail( $token, 'exists' );
		}
		update_user_meta( $uid, 'mc_profile_consent', MC_DB::now() );
		if ( $claim ) {
			// vom Team angelegtes Profil bekommt jetzt sein Konto, Inhalt bleibt
			$wpdb->update( MC_DB::t( 'profiles' ), array( 'user_id' => (int) $uid ), array( 'id' => $claim ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$pid = $claim;
		} else {
			$pid = MC_Profiles::create( (int) $uid, $kind, $name, MC_Profiles::EXHIBITOR === $kind ? $link : 0, MC_Profiles::SPEAKER === $kind ? $link : 0 );
			self::prefill( $pid, $kind, $link, $name );
		}
		MC_Invites::mark_used( (int) $inv['id'], (int) $uid );
		MC_DB::audit( 'profile_register', 'profile', $pid );
		wp_set_current_user( $uid );
		wp_set_auth_cookie( $uid, false );
		wp_safe_redirect( add_query_arg( 'willkommen', '1', MC_Profiles::edit_url() ) );
		exit;
	}

	// Daten aus Programm bzw. Partnerliste vorbelegen
	private static function prefill( int $pid, string $kind, int $link, string $name ): void {
		$d = array( 'name' => $name, 'company' => '', 'text' => '', 'website' => '', 'mode' => 'profile', 'socials' => array(), 'photo_id' => 0, 'logo_id' => 0 );
		if ( $link && MC_Profiles::SPEAKER === $kind && ( $s = MC_Program::speaker( $link ) ) ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition
			$d = array_merge( $d, array( 'company' => (string) $s['company'], 'text' => (string) $s['bio'], 'website' => (string) $s['url'], 'photo_id' => (int) $s['photo_id'] ) );
		}
		if ( $link && MC_Profiles::EXHIBITOR === $kind && ( $p = MC_Partners::get( $link ) ) ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition
			$d = array_merge( $d, array( 'company' => (string) $p['name'], 'website' => (string) $p['url'], 'logo_id' => (int) $p['logo_id'], 'mode' => 'link' ) );
		}
		MC_Profiles::save_user( $pid, $d );
	}
}
