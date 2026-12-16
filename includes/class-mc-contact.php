<?php
defined( 'ABSPATH' ) || exit;

// Kontaktformular [mc_kontakt], Mail an Team-Adresse (MC_Mail_Routing::team())
// Regel aus = an WP-Admin-Adresse
class MC_Contact {

	public static function init(): void {
		add_shortcode( 'mc_kontakt', array( __CLASS__, 'render' ) );
		add_action( 'admin_post_nopriv_mc_contact', array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_mc_contact', array( __CLASS__, 'handle' ) );
	}

	// Themen zur Auswahl
	private static function topics(): array {
		return array(
			'allgemein' => __( 'Allgemeine Frage', 'multichannel' ),
			'aussteller' => __( 'Aussteller werden', 'multichannel' ),
			'speaker'   => __( 'Speaker / Vortrag', 'multichannel' ),
			'medien'    => __( 'Medienpartner werden', 'multichannel' ),
			'tickets'   => __( 'Tickets', 'multichannel' ),
			'presse'    => __( 'Presse', 'multichannel' ),
		);
	}

	// Bremse: 5 Nachrichten / Stunde pro Adresse
	private static function limited(): bool {
		$k = 'mc_ct_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
		$n = (int) get_transient( $k );
		if ( $n >= 5 ) {
			return true; // gesperrte Adresse zählt nicht weiter hoch
		}
		set_transient( $k, $n + 1, HOUR_IN_SECONDS );
		return (int) get_transient( self::all_key() ) >= 60;
	}

	// Gesamtlimit 60 verschickte Mails je Stunde, festes Zeitfenster
	private static function all_key(): string {
		return 'mc_ct_all_' . gmdate( 'YmdH' );
	}

	private static function sent(): void {
		set_transient( self::all_key(), 1 + (int) get_transient( self::all_key() ), HOUR_IN_SECONDS );
	}

	public static function render(): string {
		nocache_headers();
		wp_enqueue_style( 'mc-profile', MC_URL . 'assets/profile.css', array(), MC_VERSION );
		$st = isset( $_GET['kontakt'] ) ? sanitize_key( wp_unslash( $_GET['kontakt'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'ok' === $st ) {
			return '<div class="mc-pf-box"><p class="mc-pf-ok" role="status">' . esc_html__( 'Danke! Deine Nachricht ist angekommen. Wir melden uns so schnell wie möglich.', 'multichannel' ) . '</p></div>';
		}
		$msgs = array(
			'fehler' => __( 'Bitte alle Felder ausfüllen und eine gültige E-Mail-Adresse eintragen.', 'multichannel' ),
			'bremse' => __( 'Das waren gerade zu viele Nachrichten. Bitte versuche es später noch einmal.', 'multichannel' ),
			'senden' => __( 'Die Nachricht konnte nicht gesendet werden. Bitte versuche es später noch einmal.', 'multichannel' ),
		);
		ob_start();
		?>
		<div class="mc-pf-box">
			<?php if ( isset( $msgs[ $st ] ) ) : ?><p class="mc-pf-err" role="alert"><?php echo esc_html( $msgs[ $st ] ); ?></p><?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mc-pf-form">
				<input type="hidden" name="action" value="mc_contact">
				<input type="hidden" name="back" value="<?php echo esc_url( get_permalink() ); ?>">
				<?php wp_nonce_field( 'mc_contact' ); ?>
				<p class="mc-pf-hp" aria-hidden="true"><label>Website <input type="text" name="website2" tabindex="-1" autocomplete="off"></label></p>
				<label><?php esc_html_e( 'Dein Name', 'multichannel' ); ?>
					<input type="text" name="name" required maxlength="120" autocomplete="name"></label>
				<label><?php esc_html_e( 'Firma (optional)', 'multichannel' ); ?>
					<input type="text" name="firma" maxlength="120" autocomplete="organization"></label>
				<label><?php esc_html_e( 'E-Mail', 'multichannel' ); ?>
					<input type="email" name="email" required autocomplete="email"></label>
				<label><?php esc_html_e( 'Worum geht es?', 'multichannel' ); ?>
					<select name="thema">
						<?php foreach ( self::topics() as $k => $t ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $t ); ?></option>
						<?php endforeach; ?>
					</select></label>
				<label><?php esc_html_e( 'Deine Nachricht', 'multichannel' ); ?>
					<textarea name="text" rows="6" required maxlength="3000"></textarea></label>
				<label class="mc-pf-check"><input type="checkbox" name="consent" value="1" required>
					<span><?php esc_html_e( 'Ich bin einverstanden, dass meine Angaben zur Beantwortung der Anfrage gespeichert und verarbeitet werden.', 'multichannel' ); ?>
						<a href="<?php echo esc_url( home_url( '/datenschutz/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Datenschutz', 'multichannel' ); ?></a></span></label>
				<p><button type="submit" class="mc-pf-btn"><?php esc_html_e( 'Nachricht senden', 'multichannel' ); ?></button></p>
			</form>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	public static function handle(): void {
		$back = isset( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : home_url( '/kontakt/' );
		if ( 0 !== strpos( $back, trailingslashit( home_url() ) ) ) {
			$back = home_url( '/kontakt/' );
		}
		$go = static function ( string $s ) use ( $back ) {
			wp_safe_redirect( add_query_arg( 'kontakt', $s, $back ) );
			exit;
		};
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'mc_contact' ) ) {
			$go( 'fehler' );
		}
		// Honeypot: verstecktes Feld gefüllt = Bot, still "ok" sagen
		if ( ! empty( $_POST['website2'] ) ) {
			$go( 'ok' );
		}
		if ( self::limited() ) {
			$go( 'bremse' );
		}
		$name  = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
		$firma = sanitize_text_field( wp_unslash( $_POST['firma'] ?? '' ) );
		$mail  = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		$text  = sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) );
		$tk    = sanitize_key( wp_unslash( $_POST['thema'] ?? '' ) );
		$ts    = self::topics();
		$thema = $ts[ $tk ] ?? $ts['allgemein'];
		if ( '' === $name || '' === $text || ! is_email( $mail ) || empty( $_POST['consent'] ) ) {
			$go( 'fehler' );
		}
		$to = MC_Mail_Routing::team();
		if ( '' === $to ) {
			$to = (string) get_option( 'admin_email' );
		}
		$t    = MC_Mail_Templates::render( 'contact_team', array( 'name' => $name, 'firma' => $firma, 'email' => $mail, 'thema' => $thema, 'text' => $text ) );
		$sent = wp_mail( $to, $t['subject'], $t['body'], array( 'Reply-To: ' . str_replace( array( ',', ';', '<', '>', '"' ), ' ', $name ) . ' <' . $mail . '>' ) );
		if ( $sent ) {
			self::sent();
		}
		$go( $sent ? 'ok' : 'senden' );
	}
}
