<?php
defined( 'ABSPATH' ) || exit;

// Profil im Frontend bearbeiten [mc_profil]
class MC_Profile_Edit {

	const TEXT_MAX = 6000;

	public static function init(): void {
		add_shortcode( 'mc_profil', array( __CLASS__, 'render' ) );
		add_action( 'admin_post_mc_profile_save', array( __CLASS__, 'save' ) );
		add_filter( 'body_class', array( __CLASS__, 'body_dark' ) );
	}

	// Anmelden/Registrieren/Profil bearbeiten: dunkler Seitenhintergrund wie der Hero
	public static function body_dark( array $c ): array {
		global $post;
		if ( $post instanceof WP_Post && ( has_shortcode( $post->post_content, 'mc_profil' ) || has_shortcode( $post->post_content, 'mc_profil_anlegen' ) ) ) {
			$c[] = 'mc-pf-dark';
		}
		return $c;
	}

	// CSS + JS laden
	private static function assets(): void {
		wp_enqueue_style( 'mc-profile', MC_URL . 'assets/profile.css', array(), MC_VERSION );
		wp_enqueue_script( 'mc-profile', MC_URL . 'assets/profile.js', array(), MC_VERSION, true );
	}

	private static function img( int $id, string $fallback = '' ): string {
		$u = $id ? (string) wp_get_attachment_image_url( $id, 'medium' ) : '';
		if ( '' === $u && $id ) {
			$u = (string) wp_get_attachment_url( $id );
		}
		return '' !== $u ? $u : $fallback;
	}

	public static function render(): string {
		nocache_headers();
		self::assets();
		if ( ! is_user_logged_in() ) {
			ob_start();
			?>
			<div class="mc-pf-box">
				<h2><?php esc_html_e( 'Anmelden', 'multichannel' ); ?></h2>
				<p><?php echo esc_html( MC_Event::t( __( 'Hier meldest du dich an, um dein Speaker- oder Aussteller-Profil zu bearbeiten. Den Zugang bekommst du vom {team} per E-Mail.', 'multichannel' ) ) ); ?></p>
				<?php
				wp_login_form(
					array(
						'redirect'       => MC_Profiles::edit_url(),
						'label_username' => __( 'E-Mail', 'multichannel' ),
						'label_log_in'   => __( 'Anmelden', 'multichannel' ),
						'remember'       => false,
					)
				);
				?>
				<p><a href="<?php echo esc_url( wp_lostpassword_url( MC_Profiles::edit_url() ) ); ?>"><?php esc_html_e( 'Passwort vergessen?', 'multichannel' ); ?></a></p>
			</div>
			<?php
			return (string) ob_get_clean();
		}
		$user = wp_get_current_user();
		$kind = MC_Profiles::role_of( $user );
		if ( '' === $kind ) {
			return '<div class="mc-pf-box"><p>' . esc_html__( 'Zu diesem Konto gehört kein Profil.', 'multichannel' ) . '</p></div>';
		}
		$p = MC_Profiles::by_user( $user->ID );
		if ( ! $p ) {
			$p = MC_Profiles::get( MC_Profiles::create( $user->ID, $kind, (string) $user->display_name ) );
		}
		$pend  = MC_Profiles::has_pending( $p ); // Änderung wartet auf Freigabe
		$p     = MC_Profiles::effective( $p ); // Person sieht ihre letzte Eingabe
		$exh   = MC_Profiles::EXHIBITOR === $kind;
		$soc   = MC_Profiles::links( (array) $p );
		$mode  = 'link' === $p['mode'] ? 'link' : 'profile';
		$part  = $exh && (int) $p['partner_id'] ? MC_Partners::get( (int) $p['partner_id'] ) : null;
		$logo  = self::img( (int) $p['logo_id'], $part ? MC_Partners::logo_src( $part ) : '' );
		$photo = self::img( (int) $p['photo_id'] );
		$eps   = MC_EPS::available(); // EPS nur anbieten wenn der Server es kann
		$errs  = get_transient( 'mc_pf_err_' . $user->ID );
		delete_transient( 'mc_pf_err_' . $user->ID );
		$tipp = (string) get_transient( 'mc_pf_tip_' . $user->ID );
		delete_transient( 'mc_pf_tip_' . $user->ID );
		$errs  = is_array( $errs ) ? $errs : array(); // sonst leere rosa Box
		$ok = isset( $_GET['gespeichert'] ) || isset( $_GET['willkommen'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$keep = isset( $_GET['abgelaufen'] ) || isset( $_GET['zulang'] ) ? get_transient( 'mc_pf_keep_' . $user->ID ) : false; // phpcs:ignore WordPress.Security.NonceVerification
		if ( is_array( $keep ) ) { // Eingaben von vorhin wieder einsetzen
			delete_transient( 'mc_pf_keep_' . $user->ID );
			$p['text']    = (string) $keep['text'];
			$p['website'] = (string) $keep['website'];
			foreach ( array( 'talk_title', 'talk_desc', 'talk_time', 'talk_link', 'talk_link_label' ) as $tk ) {
				if ( isset( $keep[ $tk ] ) ) {
					$p[ $tk ] = (string) $keep[ $tk ];
				}
			}
			if ( '' !== (string) $keep['company'] ) {
				$p['company'] = (string) $keep['company'];
				$p['name']    = $exh ? (string) $keep['company'] : $p['name'];
			}
		}
		ob_start();
		?>
		<div class="mc-pf-wrap">
			<?php if ( isset( $_GET['willkommen'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
				<p class="mc-pf-ok"><?php esc_html_e( 'Willkommen! Dein Konto ist angelegt. Gestalte jetzt dein Profil.', 'multichannel' ); ?></p>
			<?php elseif ( $ok ) : ?>
				<p class="mc-pf-ok"><strong><?php esc_html_e( 'Gespeichert.', 'multichannel' ); ?></strong> <?php echo esc_html( empty( $p['published'] ) ? __( 'Dein Profil ist noch ein Entwurf. Wir prüfen es und melden uns. Du kannst es jederzeit weiter ändern.', 'multichannel' ) : __( 'Deine Änderung wird vom Team geprüft. Bis dahin bleibt die bisherige Version auf der Webseite.', 'multichannel' ) ); ?></p>
			<?php elseif ( isset( $_GET['zulang'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
				<p class="mc-pf-err" role="alert"><?php echo esc_html( sprintf( /* translators: 1: Zeichen jetzt, 2: erlaubt */ __( 'Der Text ist zu lang (%1$d Zeichen, erlaubt sind %2$d). Es wurde noch nichts gespeichert. Dein Text steht unten unverändert im Feld. Bitte kürzen und nochmal speichern.', 'multichannel' ), absint( $_GET['zulang'] ), MC_Profile_Text::MAX ) ); // phpcs:ignore WordPress.Security.NonceVerification ?></p>
			<?php elseif ( isset( $_GET['abgelaufen'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
				<p class="mc-pf-err" role="alert"><?php esc_html_e( 'Das Formular war zu lange offen und wurde noch nicht gespeichert. Dein Text steht unten schon wieder im Feld. Bitte jetzt nochmal auf „Speichern“ klicken.', 'multichannel' ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== $tipp ) : ?><p class="mc-pf-ok" role="status"><?php echo esc_html( $tipp ); ?></p><?php endif; ?>
			<?php foreach ( (array) $errs as $e ) : ?><p class="mc-pf-err" role="alert"><?php echo esc_html( $e ); ?></p><?php endforeach; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="mc-pf-form mc-pf-edit" id="mc-pf-form">
				<input type="hidden" name="action" value="mc_profile_save">
				<?php wp_nonce_field( 'mc_profile_save' ); ?>
				<input type="hidden" name="pf" value="<?php echo esc_attr( $kind ); ?>">
				<h2><?php echo esc_html( $exh ? __( 'Dein Aussteller-Profil', 'multichannel' ) : __( 'Dein Speaker-Profil', 'multichannel' ) ); ?></h2>

				<?php if ( $exh ) : ?>
					<fieldset class="mc-pf-modes" id="anzeige">
						<legend><?php esc_html_e( 'Was soll im Logo-Raster passieren?', 'multichannel' ); ?></legend>
						<label class="mc-pf-radio"><input type="radio" name="mode" value="link" <?php checked( $mode, 'link' ); ?>><span><strong><?php esc_html_e( 'Nur Link zur Website', 'multichannel' ); ?></strong><br><small><?php esc_html_e( 'Das Logo führt direkt auf deine Website.', 'multichannel' ); ?></small></span></label>
						<label class="mc-pf-radio"><input type="radio" name="mode" value="profile" <?php checked( $mode, 'profile' ); ?>><span><strong><?php esc_html_e( 'Eigene Profilseite', 'multichannel' ); ?></strong><br><small><?php esc_html_e( 'Das Logo führt auf eine Seite mit Logo, Beschreibung, Website und Social Media.', 'multichannel' ); ?></small></span></label>
						<p class="mc-pf-hint"><?php esc_html_e( 'Du kannst jederzeit wechseln. Nach dem Speichern schaut das Team kurz drüber, dann ist die Änderung online. Bis dahin bleibt die bisherige Version sichtbar.', 'multichannel' ); ?></p>
					</fieldset>
					<label><?php esc_html_e( 'Firmenname', 'multichannel' ); ?> *
						<input type="text" name="company" value="<?php echo esc_attr( '' !== $p['company'] ? $p['company'] : $p['name'] ); ?>" required maxlength="120"></label>
				<?php else : ?>
					<label><?php esc_html_e( 'Dein Name', 'multichannel' ); ?> *
						<input type="text" name="name" value="<?php echo esc_attr( $p['name'] ); ?>" required maxlength="120"></label>
					<label><?php esc_html_e( 'Firmenname', 'multichannel' ); ?>
						<input type="text" name="company" value="<?php echo esc_attr( $p['company'] ); ?>" maxlength="120"></label>
					<div class="mc-pf-up">
						<span class="mc-pf-lab"><?php esc_html_e( 'Foto (optional, JPG, PNG oder WebP, bis 4 MB)', 'multichannel' ); ?></span>
						<?php if ( $photo ) : ?><img class="mc-pf-prev mc-pf-prev-photo" src="<?php echo esc_url( $photo ); ?>" alt=""><?php else : ?><img class="mc-pf-prev mc-pf-prev-photo" src="" alt="" hidden><?php endif; ?>
						<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-prev="mc-pf-prev-photo">
						<?php if ( $photo ) : ?><label class="mc-pf-check"><input type="checkbox" name="remove_photo" value="1"> <span><?php esc_html_e( 'Foto entfernen', 'multichannel' ); ?></span></label><?php endif; ?>
					</div>
				<?php endif; ?>

				<?php if ( ! $exh ) : ?><p class="mc-pf-hint"><?php esc_html_e( 'Foto und Logo sind beide freiwillig. Eins von beidem brauchen wir aber mindestens.', 'multichannel' ); ?></p><?php endif; ?>
				<div class="mc-pf-up">
					<span class="mc-pf-lab"><?php echo esc_html( $exh ? ( $eps ? __( 'Logo (SVG bis 1 MB oder EPS bis 5 MB)', 'multichannel' ) : __( 'Logo (nur SVG, bis 1 MB)', 'multichannel' ) ) : ( $eps ? __( 'Firmenlogo (optional, SVG bis 1 MB, EPS bis 5 MB oder PNG bis 4 MB)', 'multichannel' ) : __( 'Firmenlogo (optional, SVG bis 1 MB oder PNG bis 4 MB)', 'multichannel' ) ) ); ?></span>
					<?php if ( $logo ) : ?><img class="mc-pf-prev mc-pf-prev-logo" src="<?php echo esc_url( $logo ); ?>" alt=""><?php else : ?><img class="mc-pf-prev mc-pf-prev-logo" src="" alt="" hidden><?php endif; ?>
					<input type="file" name="logo" accept="<?php echo ( $exh ? '.svg,image/svg+xml' : '.svg,.png,image/svg+xml,image/png' ) . ( $eps ? ',.eps' : '' ); ?>" data-prev="mc-pf-prev-logo" data-svg="1"<?php echo ( $exh ? '' : ' data-png="1"' ) . ( $eps ? ' data-eps="1"' : '' ); ?>>
					<?php if ( (int) $p['logo_id'] ) : ?><label class="mc-pf-check"><input type="checkbox" name="remove_logo" value="1"> <span><?php esc_html_e( 'Logo entfernen', 'multichannel' ); ?></span></label><?php endif; ?>
				</div>

				<label><?php esc_html_e( 'Website', 'multichannel' ); ?><?php echo $exh ? ' *' : ''; ?>
					<input type="url" name="website" value="<?php echo esc_attr( $p['website'] ); ?>" placeholder="https://" maxlength="200" <?php echo $exh ? 'required' : ''; ?>></label>

				<?php if ( ! $exh ) { MC_Profile_Talk::fields( (array) $p ); } ?>

				<div class="mc-pf-profile-only">
					<label><?php esc_html_e( 'Text über dich bzw. dein Unternehmen', 'multichannel' ); ?>
						</label>
					<?php MC_Profile_Text::editor( 'mc-pf-text', (string) $p['text'], false, 8 ); ?>
					<fieldset class="mc-pf-soc">
						<legend><?php esc_html_e( 'Social Media (alles optional)', 'multichannel' ); ?></legend>
						<?php foreach ( MC_Profiles::socials() as $k => $s ) : ?>
							<label><?php echo esc_html( $s[0] ); ?>
								<input type="url" name="soc[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $soc[ $k ] ?? '' ); ?>" placeholder="https://<?php echo esc_attr( $s[1] ); ?>/…" maxlength="200"></label>
						<?php endforeach; ?>
					</fieldset>
				</div>

				<p class="mc-pf-actions">
					<button type="submit" class="mc-pf-btn"><?php esc_html_e( 'Speichern', 'multichannel' ); ?></button>
					<?php if ( ( ! $exh || 'profile' === $mode ) && ! empty( $p['visible'] ) ) : ?><a class="mc-pf-ghost" href="<?php echo esc_url( MC_Profiles::url( $p ) ); ?>" target="_blank" rel="noopener"><?php echo empty( $p['published'] ) ? esc_html__( 'Vorschau ansehen', 'multichannel' ) : esc_html__( 'Profil ansehen', 'multichannel' ); ?></a><?php endif; ?>
					<a class="mc-pf-ghost" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Abmelden', 'multichannel' ); ?></a>
				</p>
				<?php if ( empty( $p['published'] ) ) : ?><p class="mc-pf-note"><strong><?php esc_html_e( 'Entwurf:', 'multichannel' ); ?></strong> <?php echo esc_html( MC_Event::t( __( 'Dein Profil ist noch nicht öffentlich. Das {team} schaut es an und veröffentlicht es. Du kannst alles in Ruhe ausfüllen.', 'multichannel' ) ) ); ?></p><?php elseif ( $pend ) : ?><p class="mc-pf-note"><strong><?php esc_html_e( 'Änderung wird geprüft:', 'multichannel' ); ?></strong> <?php echo esc_html( MC_Event::t( __( 'Das {team} schaut kurz drüber. Bis dahin bleibt die bisherige Version online. Du siehst hier schon deine neuen Eingaben.', 'multichannel' ) ) ); ?></p><?php elseif ( empty( $p['visible'] ) ) : ?><p class="mc-pf-note"><?php echo esc_html( MC_Event::t( __( 'Dein Profil ist gerade ausgeblendet. Das {team} schaltet es frei.', 'multichannel' ) ) ); ?></p><?php endif; ?>
			</form>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	// URL säubern, nur http/https, bei Social muss Domain passen
	private static function url( string $v, string $domain = '' ): string {
		$v = trim( $v );
		if ( '' === $v ) {
			return '';
		}
		if ( ! preg_match( '#^https?://#i', $v ) ) {
			$v = 'https://' . $v;
		}
		$u = esc_url_raw( $v, array( 'http', 'https' ) );
		$h = (string) wp_parse_url( $u, PHP_URL_HOST );
		$h  = strtolower( $h );
		$is = static function ( string $d ) use ( $h ): bool { // Host muss die Domain selbst sein oder Subdomain davon
			return $h === $d || ( strlen( $h ) > strlen( $d ) && '.' . $d === substr( $h, -strlen( $d ) - 1 ) );
		};
		if ( '' === $h || ( '' !== $domain && ! $is( $domain ) && ! ( 'x.com' === $domain && $is( 'twitter.com' ) ) && ! ( 'youtube.com' === $domain && $is( 'youtu.be' ) ) ) ) {
			return '';
		}
		return substr( $u, 0, 200 );
	}

	// Eingaben merken, damit nichts verloren geht (zu lang / Formular abgelaufen)
	private static function keep_post( int $uid ): void {
		$f = static function ( string $k, int $max ): string {
			return isset( $_POST[ $k ] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST[ $k ] ) ), 0, $max ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		};
		set_transient(
			'mc_pf_keep_' . $uid,
			array(
				'text'            => isset( $_POST['text'] ) ? MC_Profile_Text::clean( wp_unslash( $_POST['text'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
				'website'         => $f( 'website', 200 ),
				'company'         => $f( 'company', 120 ),
				'talk_title'      => $f( 'talk_title', 180 ),
				'talk_desc'       => isset( $_POST['talk_desc'] ) ? MC_Profile_Text::clean( wp_unslash( $_POST['talk_desc'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
				'talk_time'       => $f( 'talk_time', 100 ),
				'talk_link'       => $f( 'talk_link', 250 ),
				'talk_link_label' => $f( 'talk_link_label', 100 ),
			),
			30 * MINUTE_IN_SECONDS
		);
	}

	public static function save(): void {
		$user = wp_get_current_user();
		$kind = $user && $user->exists() ? MC_Profiles::role_of( $user ) : '';
		if ( '' === $kind ) {
			wp_die( esc_html__( 'Bitte melde dich an.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		if ( ! wp_verify_nonce( isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '', 'mc_profile_save' ) ) { // Formular war zu lange offen: Text nicht verlieren
			self::keep_post( (int) $user->ID );
			wp_safe_redirect( add_query_arg( 'abgelaufen', '1', MC_Profiles::edit_url() ) );
			exit;
		}
		$pf = isset( $_POST['pf'] ) ? sanitize_key( wp_unslash( $_POST['pf'] ) ) : $kind;
		if ( $pf !== $kind ) { // in zweitem Tab auf das andere Profil gewechselt
			wp_die( esc_html__( 'Du hast zwischendurch das Profil gewechselt. Bitte die Seite neu laden und noch mal speichern.', 'multichannel' ), '', array( 'response' => 409 ) );
		}
		$p = MC_Profiles::by_user( $user->ID );
		if ( ! $p ) {
			wp_die( esc_html__( 'Profil nicht gefunden.', 'multichannel' ), '', array( 'response' => 404 ) );
		}
		$live_photo = (int) $p['photo_id']; // was gerade online ist, darf nicht gelöscht werden bevor das Team freigibt
		$live_logo  = (int) $p['logo_id'];
		$p          = MC_Profiles::effective( $p );
		$errs = array();
		$exh  = MC_Profiles::EXHIBITOR === $kind;
		$comp = isset( $_POST['company'] ) ? sanitize_text_field( wp_unslash( $_POST['company'] ) ) : '';
		$name = $exh ? $comp : ( isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '' );
		if ( '' === $name ) {
			$errs[] = __( 'Bitte einen Namen eintragen.', 'multichannel' );
			$name   = (string) $p['name'];
		}
		$text = isset( $_POST['text'] ) ? MC_Profile_Text::clean( wp_unslash( $_POST['text'] ) ) : (string) $p['text']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$desc = $exh ? '' : MC_Profile_Talk::rich( 'talk_desc' );
		if ( MC_Profile_Text::too_long( $text ) || MC_Profile_Text::too_long( $desc ) ) { // zu lang: nichts speichern, Eingaben zurück ins Formular
			self::keep_post( (int) $user->ID );
			wp_safe_redirect( add_query_arg( 'zulang', max( mb_strlen( MC_Profile_Text::plain( $text ) ), mb_strlen( MC_Profile_Text::plain( $desc ) ) ), MC_Profiles::edit_url() ) );
			exit;
		}
		$soc  = array();
		$post = isset( $_POST['soc'] ) && is_array( $_POST['soc'] ) ? wp_unslash( $_POST['soc'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		foreach ( MC_Profiles::socials() as $k => $s ) {
			$v = isset( $post[ $k ] ) ? self::url( sanitize_text_field( (string) $post[ $k ] ), $s[1] ) : '';
			if ( isset( $post[ $k ] ) && '' !== trim( (string) $post[ $k ] ) && '' === $v ) {
				/* translators: %s: Netzwerk */
				$errs[] = sprintf( __( 'Der Link zu %s passt nicht und wurde nicht gespeichert.', 'multichannel' ), $s[0] );
			}
			if ( '' !== $v ) {
				$soc[ $k ] = $v;
			}
		}
		$photo = (int) $p['photo_id'];
		$logo  = (int) $p['logo_id'];
		if ( ! empty( $_POST['remove_photo'] ) ) {
			$photo === $live_photo || MC_Profile_Upload::drop( $photo, $user->ID );
			$photo = 0;
		}
		if ( ! empty( $_POST['remove_logo'] ) ) {
			$logo === $live_logo || MC_Profile_Upload::drop( $logo, $user->ID );
			$logo = 0;
		}
		if ( ! $exh && ! empty( $_FILES['photo']['name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$r = MC_Profile_Upload::photo( $_FILES['photo'], $user->ID ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			if ( is_wp_error( $r ) ) {
				$errs[] = $r->get_error_message();
			} else {
				$photo === $live_photo || MC_Profile_Upload::drop( $photo, $user->ID );
				$photo = $r;
			}
		}
		if ( ! empty( $_FILES['logo']['name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$r = MC_Profile_Upload::logo( $_FILES['logo'], $user->ID, ! $exh ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			if ( is_wp_error( $r ) ) {
				$errs[] = $r->get_error_message();
			} else {
				$logo === $live_logo || MC_Profile_Upload::drop( $logo, $user->ID );
				$logo = $r;
			}
		}
		if ( ! $exh && ! $photo && ! $logo ) { // Speaker: Foto oder Logo, mindestens eins
			$errs[] = __( 'Bitte lade mindestens ein Foto oder ein Firmenlogo hoch. Eins von beidem reicht.', 'multichannel' );
		}
		MC_Profiles::save_user(
			(int) $p['id'],
			array(
				'name'    => $name,
				'company' => $exh ? $name : $comp,
				'text'    => $text,
				'website' => self::url( isset( $_POST['website'] ) ? sanitize_text_field( wp_unslash( $_POST['website'] ) ) : '' ),
				'mode'    => $exh && isset( $_POST['mode'] ) && 'link' === $_POST['mode'] ? 'link' : 'profile',
				'socials' => $soc,
				'photo_id' => $photo,
				'logo_id'  => $logo,
				'talk_title'      => $exh ? null : MC_Profile_Talk::txt( 'talk_title', 180 ),
				'talk_stage'      => $exh ? null : MC_Profile_Talk::stage_name( isset( $_POST['talk_stage'] ) ? sanitize_text_field( wp_unslash( $_POST['talk_stage'] ) ) : '' ),
				'talk_time'       => $exh ? null : MC_Profile_Talk::txt( 'talk_time', 100 ),
				'talk_link'       => $exh ? null : self::url( isset( $_POST['talk_link'] ) ? sanitize_text_field( wp_unslash( $_POST['talk_link'] ) ) : '' ),
				'talk_link_label' => $exh ? null : MC_Profile_Talk::txt( 'talk_link_label', 100 ),
				'talk_desc'       => $exh ? null : $desc,
			)
		);
		MC_DB::audit( 'profile_save', 'profile', (int) $p['id'] );
		MC_Profile_Notify::saved( (array) MC_Profiles::get( (int) $p['id'] ), (int) $user->ID );
		if ( $errs ) {
			set_transient( 'mc_pf_err_' . $user->ID, $errs, 5 * MINUTE_IN_SECONDS );
		}
		wp_safe_redirect( add_query_arg( 'gespeichert', '1', MC_Profiles::edit_url() ) );
		exit;
	}
}
