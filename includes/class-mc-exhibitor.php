<?php
defined( 'ABSPATH' ) || exit;

// Aussteller-Anfrage [mc_aussteller] - Formular, Mail an Team-Adresse
// Später: Standplatz direkt buchen (Infos folgen)
class MC_Exhibitor {

	public static function init(): void {
		add_shortcode( 'mc_aussteller', array( __CLASS__, 'render' ) );
		add_action( 'admin_post_nopriv_mc_exhibitor', array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_mc_exhibitor', array( __CLASS__, 'handle' ) );
	}

	// Standgröße zur Auswahl
	private static function sizes(): array {
		return array(
			'offen'  => __( 'Weiß ich noch nicht', 'multichannel' ),
			'klein'  => __( 'Kleiner Stand', 'multichannel' ),
			'mittel' => __( 'Mittlerer Stand', 'multichannel' ),
			'gross'  => __( 'Großer Stand', 'multichannel' ),
		);
	}

	// Bremse: 5 Anfragen / Stunde pro Adresse
	private static function limited(): bool {
		$k = 'mc_ex_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
		$n = (int) get_transient( $k );
		if ( $n >= 5 ) {
			return true; // gesperrte Adresse zählt nicht weiter hoch
		}
		set_transient( $k, $n + 1, HOUR_IN_SECONDS );
		return (int) get_transient( self::all_key() ) >= 60;
	}

	// Gesamtlimit 60 verschickte Mails je Stunde, festes Zeitfenster
	private static function all_key(): string {
		return 'mc_ex_all_' . gmdate( 'YmdH' );
	}

	private static function sent(): void {
		set_transient( self::all_key(), 1 + (int) get_transient( self::all_key() ), HOUR_IN_SECONDS );
	}

	public static function render(): string {
		nocache_headers();
		wp_enqueue_style( 'mc-profile', MC_URL . 'assets/profile.css', array(), MC_VERSION );
		$st = isset( $_GET['anfrage'] ) ? sanitize_key( wp_unslash( $_GET['anfrage'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'ok' === $st ) {
			return '<div class="mc-pf-box"><p class="mc-pf-ok" role="status">' . esc_html__( 'Danke! Deine Anfrage ist angekommen. Wir melden uns bei dir mit den nächsten Schritten.', 'multichannel' ) . '</p></div>';
		}
		$msgs = array(
			'fehler' => __( 'Bitte Firma, Name, E-Mail und den Haken bei der Zustimmung ausfüllen. Die E-Mail-Adresse muss gültig sein.', 'multichannel' ),
			'bremse' => __( 'Das waren gerade zu viele Anfragen. Bitte versuche es später noch einmal.', 'multichannel' ),
			'senden' => __( 'Die Anfrage konnte nicht gesendet werden. Bitte versuche es später noch einmal.', 'multichannel' ),
		);
		ob_start();
		?>
		<div class="mc-pf-box">
			<?php if ( isset( $msgs[ $st ] ) ) : ?><p class="mc-pf-err" role="alert"><?php echo esc_html( $msgs[ $st ] ); ?></p><?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mc-pf-form">
				<input type="hidden" name="action" value="mc_exhibitor">
				<input type="hidden" name="back" value="<?php echo esc_url( get_permalink() ); ?>">
				<?php wp_nonce_field( 'mc_exhibitor' ); ?>
				<p class="mc-pf-hp" aria-hidden="true"><label>Website <input type="text" name="website2" tabindex="-1" autocomplete="off"></label></p>
				<label><?php esc_html_e( 'Firma', 'multichannel' ); ?> *
					<input type="text" name="firma" required maxlength="120" autocomplete="organization"></label>
				<label><?php esc_html_e( 'Ansprechpartner/in', 'multichannel' ); ?> *
					<input type="text" name="name" required maxlength="120" autocomplete="name"></label>
				<label><?php esc_html_e( 'E-Mail', 'multichannel' ); ?> *
					<input type="email" name="email" required autocomplete="email"></label>
				<label><?php esc_html_e( 'Telefon (optional)', 'multichannel' ); ?>
					<input type="tel" name="tel" maxlength="40" autocomplete="tel"></label>
				<label><?php esc_html_e( 'Website der Firma (optional)', 'multichannel' ); ?>
					<input type="url" name="url" maxlength="200" placeholder="https://" autocomplete="url"></label>
				<label><?php esc_html_e( 'Wie groß soll dein Stand ungefähr sein?', 'multichannel' ); ?>
					<select name="groesse">
						<?php foreach ( self::sizes() as $k => $t ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $t ); ?></option>
						<?php endforeach; ?>
					</select></label>
				<label><?php esc_html_e( 'Was möchtest du zeigen? Noch Fragen? (optional)', 'multichannel' ); ?>
					<textarea name="text" rows="5" maxlength="3000"></textarea></label>
				<label class="mc-pf-check"><input type="checkbox" name="consent" value="1" required>
					<span><?php esc_html_e( 'Ich bin einverstanden, dass meine Angaben zur Bearbeitung der Anfrage gespeichert und verarbeitet werden.', 'multichannel' ); ?>
						<a href="<?php echo esc_url( home_url( '/datenschutz/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Datenschutz', 'multichannel' ); ?></a> *</span></label>
				<p class="mc-pf-note"><?php esc_html_e( 'Nach deiner Anfrage bekommst du ein persönliches Angebot mit unseren Ausstellerbedingungen.', 'multichannel' ); ?></p>
				<p><button type="submit" class="mc-pf-btn"><?php esc_html_e( 'Anfrage senden', 'multichannel' ); ?></button></p>
			</form>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	public static function handle(): void {
		$back = isset( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : home_url( '/aussteller-werden/' );
		if ( 0 !== strpos( $back, trailingslashit( home_url() ) ) ) {
			$back = home_url( '/aussteller-werden/' );
		}
		$go = static function ( string $s ) use ( $back ) {
			wp_safe_redirect( add_query_arg( 'anfrage', $s, $back ) );
			exit;
		};
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'mc_exhibitor' ) ) {
			$go( 'fehler' );
		}
		// Honeypot: verstecktes Feld gefüllt = Bot, still "ok" sagen
		if ( ! empty( $_POST['website2'] ) ) {
			$go( 'ok' );
		}
		if ( self::limited() ) {
			$go( 'bremse' );
		}
		$firma = sanitize_text_field( wp_unslash( $_POST['firma'] ?? '' ) );
		$name  = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
		$mail  = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		$tel   = sanitize_text_field( wp_unslash( $_POST['tel'] ?? '' ) );
		$url   = esc_url_raw( wp_unslash( $_POST['url'] ?? '' ), array( 'http', 'https' ) );
		$text  = sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) );
		$gk    = sanitize_key( wp_unslash( $_POST['groesse'] ?? '' ) );
		$gs    = self::sizes();
		$gr    = $gs[ $gk ] ?? $gs['offen'];
		if ( '' === $firma || '' === $name || ! is_email( $mail ) || empty( $_POST['consent'] ) ) {
			$go( 'fehler' );
		}
		$to = MC_Mail_Routing::team();
		if ( '' === $to ) {
			$to = (string) get_option( 'admin_email' );
		}
		$t    = MC_Mail_Templates::render( 'exhibitor_team', array( 'firma' => $firma, 'name' => $name, 'email' => $mail, 'tel' => $tel, 'url' => $url, 'groesse' => $gr, 'text' => $text ) );
		$sent = wp_mail( $to, $t['subject'], $t['body'], array( 'Reply-To: ' . str_replace( array( ',', ';', '<', '>', '"' ), ' ', $name ) . ' <' . $mail . '>' ) );
		if ( $sent ) {
			self::sent();
		}
		$go( $sent ? 'ok' : 'senden' );
	}
}
