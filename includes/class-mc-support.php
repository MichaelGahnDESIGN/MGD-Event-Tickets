<?php
defined( 'ABSPATH' ) || exit;

// Support-Leiste [mc_support] (kommt oben in den Footer) + Fenster "Problem melden", Mail an Team-Adresse
class MC_Support {

	public static function init(): void {
		add_shortcode( 'mc_support', array( __CLASS__, 'render' ) );
		add_action( 'wp_ajax_nopriv_mc_support_nonce', array( __CLASS__, 'nonce' ) );
		add_action( 'wp_ajax_mc_support_nonce', array( __CLASS__, 'nonce' ) );
		add_action( 'wp_ajax_nopriv_mc_support_send', array( __CLASS__, 'send' ) );
		add_action( 'wp_ajax_mc_support_send', array( __CLASS__, 'send' ) );
	}

	// frische Nonce beim Öffnen (Seite kann gecacht sein, dann wär die alte Nonce abgelaufen)
	public static function nonce(): void {
		nocache_headers();
		wp_send_json_success( array( 'n' => wp_create_nonce( 'mc_support' ) ) );
	}

	// Bremse: 5 Meldungen / Stunde pro Adresse
	private static function limited(): bool {
		$k = 'mc_sup_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
		$n = (int) get_transient( $k );
		if ( $n >= 5 ) {
			return true; // gesperrte Adresse zählt nicht weiter hoch
		}
		set_transient( $k, $n + 1, HOUR_IN_SECONDS );
		return (int) get_transient( self::all_key() ) >= 60;
	}

	// Gesamtlimit 60 verschickte Mails je Stunde, festes Zeitfenster
	private static function all_key(): string {
		return 'mc_sup_all_' . gmdate( 'YmdH' );
	}

	private static function sent(): void {
		set_transient( self::all_key(), 1 + (int) get_transient( self::all_key() ), HOUR_IN_SECONDS );
	}

	public static function render(): string {
		wp_enqueue_style( 'mc-support', MC_URL . 'assets/support.css', array(), (string) filemtime( MC_DIR . 'assets/support.css' ) );
		wp_enqueue_script( 'mc-support', MC_URL . 'assets/support.js', array(), (string) filemtime( MC_DIR . 'assets/support.js' ), true );
		wp_localize_script( 'mc-support', 'MC_SUP', array( 'ajax' => admin_url( 'admin-ajax.php' ) ) );
		ob_start();
		?>
<div class="mc-sup-bar">
	<p class="mc-sup-txt"><strong><?php esc_html_e( 'Wir haben technisch einiges erneuert!', 'multichannel' ); ?></strong> <?php esc_html_e( 'Sollte dir etwas auffallen, gib uns gerne kurz Bescheid.', 'multichannel' ); ?></p>
	<button type="button" class="mc-sup-btn" id="mc-sup-open" aria-haspopup="dialog"><?php esc_html_e( 'Support', 'multichannel' ); ?></button>
</div>
<div class="mc-sup-modal" id="mc-sup-modal" role="dialog" aria-modal="true" aria-labelledby="mc-sup-t" hidden>
	<div class="mc-sup-card">
		<button type="button" class="mc-sup-x" id="mc-sup-close" aria-label="<?php esc_attr_e( 'Schließen', 'multichannel' ); ?>">×</button>
		<h2 id="mc-sup-t"><?php esc_html_e( 'Problem melden', 'multichannel' ); ?></h2>
		<form id="mc-sup-form" novalidate>
			<p class="mc-sup-hp" aria-hidden="true"><label>Website <input type="text" name="website2" tabindex="-1" autocomplete="off"></label></p>
			<input type="hidden" name="seite" value="">
			<label><?php esc_html_e( 'Dein Name', 'multichannel' ); ?>
				<input type="text" name="name" required maxlength="120" autocomplete="name"></label>
			<label><?php esc_html_e( 'E-Mail (für die Antwort)', 'multichannel' ); ?>
				<input type="email" name="email" required autocomplete="email"></label>
			<label><?php esc_html_e( 'Was ist passiert?', 'multichannel' ); ?>
				<textarea name="text" rows="5" required maxlength="3000" placeholder="<?php esc_attr_e( 'Zum Beispiel: Auf der Seite … ging der Knopf … nicht.', 'multichannel' ); ?>"></textarea></label>
			<label class="mc-sup-check"><input type="checkbox" name="consent" value="1" required>
				<span><?php esc_html_e( 'Ich bin einverstanden, dass meine Angaben und die Adresse der aktuellen Seite zur Bearbeitung gespeichert und verarbeitet werden.', 'multichannel' ); ?>
					<a href="<?php echo esc_url( home_url( '/datenschutz/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Datenschutz', 'multichannel' ); ?></a></span></label>
			<p class="mc-sup-msg" id="mc-sup-msg" role="status" hidden></p>
			<p class="mc-sup-actions"><button type="submit" class="mc-sup-send"><?php esc_html_e( 'Absenden', 'multichannel' ); ?></button></p>
		</form>
	</div>
</div>
		<?php
		return (string) ob_get_clean();
	}

	public static function send(): void {
		nocache_headers();
		$nonce = isset( $_POST['n'] ) ? sanitize_text_field( wp_unslash( $_POST['n'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'mc_support' ) ) {
			wp_send_json_error( array( 'm' => __( 'Das Fenster war zu lange offen. Bitte noch mal auf „Support“ klicken.', 'multichannel' ) ) );
		}
		if ( ! empty( $_POST['website2'] ) ) { // Honeypot: Bot, still "ok"
			wp_send_json_success( array( 'm' => __( 'Danke! Wir kümmern uns darum.', 'multichannel' ) ) );
		}
		$name  = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
		$mail  = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		$text  = sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) );
		$seite = esc_url_raw( wp_unslash( $_POST['seite'] ?? '' ) );
		if ( 0 !== strpos( $seite, trailingslashit( home_url() ) ) ) { // nur eigene Seiten
			$seite = '';
		}
		if ( '' === $name || '' === $text || ! is_email( $mail ) || empty( $_POST['consent'] ) ) {
			wp_send_json_error( array( 'm' => __( 'Bitte alle Felder ausfüllen und eine gültige E-Mail-Adresse eintragen.', 'multichannel' ) ) );
		}
		// Bremse erst nach gültiger Eingabe (Tippfehler zählen nicht)
		if ( self::limited() ) {
			wp_send_json_error( array( 'm' => __( 'Das waren gerade zu viele Meldungen. Bitte versuche es später noch einmal.', 'multichannel' ) ) );
		}
		$to = MC_Mail_Routing::team();
		if ( '' === $to ) {
			$to = (string) get_option( 'admin_email' );
		}
		$t    = MC_Mail_Templates::render( 'support_team', array( 'name' => $name, 'email' => $mail, 'seite' => '' !== $seite ? $seite : '-', 'text' => $text ) );
		$sent = wp_mail( $to, $t['subject'], $t['body'], array( 'Reply-To: ' . str_replace( array( ',', ';', '<', '>', '"' ), ' ', $name ) . ' <' . $mail . '>' ) );
		if ( $sent ) {
			self::sent();
		}
		if ( ! $sent ) {
			wp_send_json_error( array( 'm' => __( 'Die Meldung konnte nicht gesendet werden. Bitte versuche es später noch einmal.', 'multichannel' ) ) );
		}
		wp_send_json_success( array( 'm' => __( 'Danke! Deine Meldung ist angekommen. Wir melden uns so schnell wie möglich.', 'multichannel' ) ) );
	}
}
