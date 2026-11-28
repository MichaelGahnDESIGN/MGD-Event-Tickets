<?php
defined( 'ABSPATH' ) || exit;

// vCard Box (pinker Rahmen + Zustimmung) und Modal für AGB/Datenschutz - Kasse, Danke-Seite, Konto
class MC_Vcard_Box {

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
	}

	// CSS/JS nur wo gebraucht
	public static function assets(): void {
		if ( ! function_exists( 'is_checkout' ) ) {
			return;
		}
		if ( is_checkout() || is_order_received_page() || is_account_page() ) {
			wp_enqueue_style( 'mc-checkout', MC_URL . 'assets/checkout.css', array(), MC_VERSION );
			wp_enqueue_script( 'mc-checkout', MC_URL . 'assets/checkout.js', array(), MC_VERSION, true );
		}
	}

	// Regeln für QR auf dem Namensschild, gilt in Kasse + Mein Konto: leer = ok
	// Kein QR = nichts Pflicht | Link = gültige Website | Kontaktkarte = Name + E-Mail (Telefon/Website freiwillig)
	public static function qr_error( string $mode, string $url, string $name, string $email ): string {
		if ( 'none' === $mode || ! in_array( $mode, array( 'url', 'vcard' ), true ) ) {
			return '';
		}
		if ( strlen( $url ) > 100 ) {
			return 'url_lang';
		}
		if ( 'url' === $mode && ( '' === $url || ! wp_http_validate_url( $url ) ) ) {
			return 'url';
		}
		if ( 'vcard' === $mode && ( '' === trim( $name ) || ! is_email( $email ) ) ) {
			return 'vcard';
		}
		return '';
	}

	// Links Datenschutz + AGB
	private static function url( string $what ): string {
		if ( 'privacy' === $what ) {
			$u = function_exists( 'get_privacy_policy_url' ) ? get_privacy_policy_url() : '';
			return '' !== $u ? $u : home_url( '/datenschutz/' );
		}
		return home_url( '/agb/' );
	}

	// Box mit Feldern + Pflicht-Haken (erst sichtbar wenn QR = Kontaktkarte, siehe checkout.js)
	// $mode: checkout = eigene Felder mc_vc_*, ticket = Felder des Tickets werden per JS hier reingeschoben
	public static function box( string $field_name, bool $checked, string $mode = 'ticket', string $kind = 'vcard' ): string {
		$url = ( 'url' === $kind ); // url = Link zu meiner Website, sonst vCard
		$h   = '<div class="mc-vcard-box" data-kind="' . esc_attr( $kind ) . '" hidden>';
		$h  .= '<span class="mc-vcard-label">' . ( $url ? 'Link' : 'vCard' ) . '</span>';
		$h  .= '<p class="mc-vcard-intro">' . ( $url
			? esc_html__( 'Der QR-Code auf deinem Namensschild führt auf deine gewählte Website. Jeder, der den Code scannt, kann sie öffnen:', 'multichannel' )
			: esc_html__( 'Diese Daten kommen in deine Kontaktkarte. Sie sind für jeden abrufbar, der den QR-Code auf deinem Namensschild scannt. Du kannst sie hier ändern:', 'multichannel' ) ) . '</p>';
		$h  .= '<div class="mc-vcard-fields">';
		if ( 'checkout' === $mode && ! $url ) {
			// phpcs:disable WordPress.Security.NonceVerification -- nur Anzeige, WooCommerce prüft den Nonce der Kasse
			foreach ( array(
				'name'    => array( __( 'Name', 'multichannel' ), 'text' ),
				'company' => array( __( 'Firma', 'multichannel' ), 'text' ),
				'email'   => array( __( 'E-Mail', 'multichannel' ), 'email' ),
				'phone'   => array( __( 'Telefon', 'multichannel' ), 'tel' ),
				'url'     => array( __( 'Website', 'multichannel' ), 'url' ),
			) as $k => $def ) {
				$v  = isset( $_POST[ 'mc_vc_' . $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'mc_vc_' . $k ] ) ) : '';
				$h .= '<label class="mc-vc-row">' . esc_html( $def[0] ) . '<input type="' . esc_attr( $def[1] ) . '" name="mc_vc_' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '"' . ( 'url' === $k ? ' placeholder="https://"' : '' ) . ' data-dirty="' . ( '' !== $v ? '1' : '0' ) . '"></label>';
			}
			// phpcs:enable
		}
		$h .= '</div>';
		$h .= '<label class="mc-vcard-ok"><input type="checkbox" name="' . esc_attr( $field_name ) . '" value="1"' . checked( $checked, true, false ) . '> <span>';
		$h .= sprintf(
			/* translators: 1: Link Datenschutzerklärung, 2: Link AGB */
			$url
				? esc_html__( 'Ich stimme zu, dass dieser Link auf meinem Namensschild als QR-Code abrufbar gemacht wird, im Sinne der %1$s und der %2$s.', 'multichannel' )
				: esc_html__( 'Ich stimme zu, dass diese Daten als Kontaktkarte gespeichert und für Scanner des QR-Codes abrufbar gemacht werden, im Sinne der %1$s und der %2$s.', 'multichannel' ),
			'<a href="' . esc_url( self::url( 'privacy' ) ) . '">' . esc_html__( 'Datenschutzerklärung', 'multichannel' ) . '</a>',
			'<a href="' . esc_url( self::url( 'agb' ) ) . '">' . esc_html__( 'AGB', 'multichannel' ) . '</a>'
		);
		$h .= '&nbsp;<abbr class="required" title="' . esc_attr__( 'erforderlich', 'multichannel' ) . '">*</abbr></span></label>';
		$h .= '</div>';
		return $h;
	}
}
