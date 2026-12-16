<?php
defined( 'ABSPATH' ) || exit;

// WooCommerce / Germanized Mails bekommen denselben Kopf + Fuß wie die Plugin Mails (MC_Mail_Design::build)
class MC_Mail_Woo {

	const MARK = '@@MC_INNER@@';

	public static function init(): void {
		add_filter( 'woocommerce_locate_template', array( __CLASS__, 'locate' ), PHP_INT_MAX, 3 );
		add_action( 'woocommerce_init', array( __CLASS__, 'gates' ) );
	}

	// Shop-Mails ausschaltbar (Haken "Aktiv" im Text-Editor)
	public static function gates(): void {
		foreach ( array_keys( self::mails() ) as $k ) {
			$id = substr( $k, 3 );
			add_filter( 'woocommerce_email_enabled_' . $id, static function ( $on ) use ( $k ) {
				return $on && MC_Mail_Templates::active( $k );
			} );
		}
	}

	// nur die zwei Mail Vorlagen tauschen, und nur wenn das Mail Design an ist
	public static function locate( $template, $name, $path ) {
		$s = MC_Mail_Design::settings();
		if ( empty( $s['enabled'] ) || ! in_array( $name, array( 'emails/email-header.php', 'emails/email-footer.php' ), true ) ) {
			return $template;
		}
		return MC_DIR . 'templates/' . $name;
	}

	// Kopf (bis Überschrift) oder Fuß (ab Ende Inhalt) aus dem fertigen Mail HTML schneiden
	public static function part( string $which, string $title ): string {
		static $cache = array();
		$s    = MC_Mail_Design::settings();
		$key  = md5( $title );
		if ( ! isset( $cache[ $key ] ) ) {
			$cache[ $key ] = explode( self::MARK, MC_Mail_Design::build( $title, self::MARK, $s ), 2 );
		}
		return 'head' === $which ? $cache[ $key ][0] . '<div id="body_content_inner">' : '</div>' . $cache[ $key ][1];
	}

	// ---- Shop-Mails (WooCommerce, Germanized) im Text-Editor: Betreff + Zusatztext unter der Bestellübersicht
	private static function mails(): array {
		$o = array();
		if ( ! function_exists( 'WC' ) || ! WC()->mailer() ) {
			return $o;
		}
		foreach ( WC()->mailer()->get_emails() as $e ) {
			$o[ 'wc_' . $e->id ] = $e; // alle Shop-Mails, auch die internen ans Team (Betreff änderbar)
		}
		return $o;
	}

	// langer Infoblock der Bestellbestätigung (Germanized, HTML)
	const GZD = 'wc_gzd_confirmation';
	const OPT = 'woocommerce_gzd_email_order_confirmation_text';

	public static function entries(): array {
		$out = array( self::GZD => array( 'Bestellbestätigung: langer Infoblock (HTML)', 'Shop-Mails (Text unter der Bestellübersicht)', '(Betreff wird nicht gebraucht)', (string) get_option( self::OPT, '' ), array() ) );
		foreach ( self::mails() as $k => $e ) {
			$ph = array();
			foreach ( array_keys( (array) ( $e->placeholders ?? array() ) ) as $p ) {
				$ph[ trim( (string) $p, '{}' ) ] = 'Beispiel';
			}
			$out[ $k ] = array( $e->get_title(), 0 === strpos( $e->id, 'customer_' ) || 0 === strpos( $e->id, 'sab_' ) ? 'Shop-Mails (Text unter der Bestellübersicht)' : 'Shop-Mails intern (ans Team)', self::dflt( $e, 'subject' ), self::dflt( $e, 'additional_content' ), $ph );
		}
		return $out;
	}

	private static function dflt( $e, string $f ): string {
		$m = 'get_default_' . $f;
		return method_exists( $e, $m ) ? (string) $e->$m() : '';
	}

	public static function get( string $k ): array {
		if ( self::GZD === $k ) {
			return array( 'subject' => '(Betreff wird nicht gebraucht)', 'body' => (string) get_option( self::OPT, '' ) );
		}
		$e = self::mails()[ $k ] ?? null;
		if ( ! $e ) {
			return array( 'subject' => '', 'body' => '' );
		}
		$sj = trim( (string) $e->get_option( 'subject' ) );
		$bd = trim( (string) $e->get_option( 'additional_content' ) );
		return array( 'subject' => '' !== $sj ? $sj : self::dflt( $e, 'subject' ), 'body' => '' !== $bd ? $bd : self::dflt( $e, 'additional_content' ) );
	}

	// leer = Standard von WooCommerce
	public static function put( string $k, string $subject, string $body ): void {
		if ( self::GZD === $k ) {
			if ( '' !== trim( $body ) ) { // leer = nichts ändern (Zurücksetzen würde den Block löschen)
				update_option( self::OPT, MC_Mail_Rich::kses( $body ) );
			}
			return;
		}
		$e = self::mails()[ $k ] ?? null;
		if ( $e ) {
			$e->update_option( 'subject', $subject );
			$e->update_option( 'additional_content', $body );
		}
	}

	public static function is_custom( string $k ): bool {
		if ( self::GZD === $k ) {
			return false;
		}
		$e = self::mails()[ $k ] ?? null;
		return $e && ( '' !== trim( (string) $e->get_option( 'subject' ) ) || '' !== trim( (string) $e->get_option( 'additional_content' ) ) );
	}
}
