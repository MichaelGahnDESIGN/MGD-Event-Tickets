<?php
defined( 'ABSPATH' ) || exit;

/* vCard (Kontaktkarte) für QR-Code auf Namensschild
   Adresse /vcard/<geheimer Code>.vcf, nur wenn Teilnehmer das beim Ticket gewählt hat */
class MC_VCard {

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'rule' ), 10 );
		add_filter( 'query_vars', array( __CLASS__, 'vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'serve' ), 1 );
	}

	public static function rule(): void {
		add_rewrite_rule( '^vcard/([0-9a-f]{32})\.vcf$', 'index.php?mc_vcard=$matches[1]', 'top' );
	}

	public static function vars( array $v ): array {
		$v[] = 'mc_vcard';
		return $v;
	}

	public static function url( string $code ): string {
		return home_url( '/vcard/' . $code . '.vcf' );
	}

	// vCard Text esacpen
	private static function esc( string $s ): string {
		return str_replace( array( '\\', ';', ',', "\r", "\n" ), array( '\\\\', '\;', '\,', '', '\n' ), $s );
	}

	public static function build( array $t ): string {
		$name  = trim( (string) $t['attendee_name'] );
		$parts = preg_split( '/\s+/', $name );
		$last  = count( $parts ) > 1 ? array_pop( $parts ) : '';
		$first = implode( ' ', $parts );
		$l     = array( 'BEGIN:VCARD', 'VERSION:3.0', 'N:' . self::esc( $last ) . ';' . self::esc( $first ) . ';;;', 'FN:' . self::esc( $name ) );
		if ( '' !== $t['attendee_company'] ) {
			$l[] = 'ORG:' . self::esc( (string) $t['attendee_company'] );
		}
		if ( '' !== $t['attendee_email'] ) {
			$l[] = 'EMAIL;TYPE=INTERNET:' . self::esc( (string) $t['attendee_email'] );
		}
		if ( '' !== $t['attendee_phone'] ) {
			$l[] = 'TEL;TYPE=WORK,VOICE:' . self::esc( (string) $t['attendee_phone'] );
		}
		if ( '' !== $t['qr_url'] ) {
			$l[] = 'URL:' . self::esc( (string) $t['qr_url'] );
		}
		$l[] = 'END:VCARD';
		return implode( "\r\n", $l ) . "\r\n";
	}

	public static function serve(): void {
		$code = (string) get_query_var( 'mc_vcard' );
		if ( '' === $code ) {
			return;
		}
		global $wpdb;
		$t = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . MC_DB::t( 'tickets' ) . " WHERE vcard_code = %s AND qr_mode = 'vcard' AND status <> 'cancelled'", $code ), ARRAY_A ); // phpcs:ignore WordPress.DB
		if ( ! $t || '' === trim( (string) $t['attendee_name'] ) ) {
			status_header( 404 );
			nocache_headers();
			wp_die( esc_html__( 'Diese Kontaktkarte gibt es nicht.', 'multichannel' ), '', array( 'response' => 404 ) );
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'Content-Type: text/vcard; charset=utf-8' );
		header( 'Content-Disposition: inline; filename="kontakt.vcf"' );
		echo self::build( $t ); // phpcs:ignore WordPress.Security.EscapeOutput -- vCard-Text, Felder maskiert
		exit;
	}
}
