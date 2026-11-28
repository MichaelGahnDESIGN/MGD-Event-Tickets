<?php
defined( 'ABSPATH' ) || exit;

// Wording: überall Rabatt statt Gutschein (WooCommerce, Germanized, Mails) - über die Übersetzungs-Filter
class MC_Wording {

	public static function init(): void {
		add_filter( 'gettext', array( __CLASS__, 'one' ), 20 );
		add_filter( 'gettext_with_context', array( __CLASS__, 'one' ), 20 );
		add_filter( 'ngettext', array( __CLASS__, 'many' ), 20, 3 );
		add_filter( 'ngettext_with_context', array( __CLASS__, 'many' ), 20, 3 );
	}

	// Reihenfolge wichtig: lange Wörter zuerst
	public static function fix( $t ) {
		if ( ! is_string( $t ) || false === stripos( $t, 'gutschein' ) ) {
			return $t;
		}
		return str_ireplace(
			array( 'einen Gutschein', 'Gutschein-Codes', 'Gutscheincodes', 'Gutschein-Code', 'Gutscheincode', 'Gutscheine', 'Gutscheins', 'Gutschein', 'gutscheine', 'gutschein' ),
			array( 'einen Rabattcode', 'Rabatt-Codes', 'Rabattcodes', 'Rabatt-Code', 'Rabattcode', 'Rabatte', 'Rabatts', 'Rabatt', 'rabatte', 'rabatt' ),
			$t
		);
	}

	public static function one( $t ) {
		return self::fix( $t );
	}

	public static function many( $t ) {
		return self::fix( $t );
	}
}
