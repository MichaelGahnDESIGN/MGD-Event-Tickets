<?php
defined( 'ABSPATH' ) || exit;

// Builder-Hilfe: im Divi Visual Builder alles was per Shortcode aus dem Plugin kommt markieren
// Schraffur + roter Rahmen + Knopf "Zum Bearbeiten" > speichert Divi und springt ins Plugin-Backend
// JS/CSS > assets/builder-help.js + .css, öffentliche Seiten bleiben unberührt
class MC_Builder_Help {

	// REST-Vorschau vom Messe-Liste Modul (kein et_fb in der Adresse) schaltet das hier an
	private static bool $force = false;

	public static function init(): void {
		add_filter( 'do_shortcode_tag', array( __CLASS__, 'wrap' ), 99, 3 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 31 );
	}

	public static function force( bool $on ): void {
		self::$force = $on;
	}

	private static function on(): bool {
		if ( is_admin() && ! wp_doing_ajax() && ! self::$force ) {
			return false;
		}
		return ( self::$force || MC_Builder_Styles::in_builder() || self::vb_preview() ) && current_user_can( 'edit_posts' );
	}

	// Text-Modul mit Shortcode: Divi holt das HTML per POST an ?et_pb_preview=true (is_fb_preview) > shortcode-module.js
	private static function vb_preview(): bool {
		return isset( $_GET['et_pb_preview'] ) && ! empty( $_POST['is_fb_preview'] ); // phpcs:ignore WordPress.Security.NonceVerification -- nur Markierung, Divi prüft selbst
	}

	// Ziel je Shortcode: array( Seite, Name fürs Schild, opt. eigener Hinweis )
	private static function target( string $tag, array $a ): ?array {
		switch ( $tag ) {
			case 'mc_partner':
			case 'mc_partner_inline':
				return self::partner( $tag, $a );
			case 'mc_programm':
			case 'mc_agenda':
			case 'mc_mein_programm':
				return array( 'admin.php?page=mc-programm', __( 'Programm', 'multichannel' ) );
			case 'mc_profile_liste':
				return isset( $a['kind'] ) && 'exhibitor' === $a['kind']
					? array( 'admin.php?page=mc-profile-ex', __( 'Aussteller-Profile', 'multichannel' ) )
					: array( 'admin.php?page=mc-profile', __( 'Speaker', 'multichannel' ) );
			case 'mc_profile_view':
			case 'mc_profil':
			case 'mc_profil_anlegen':
				return array( 'admin.php?page=mc-profile', __( 'Profile', 'multichannel' ) );
			case 'mc_ticketkarten':
				return array( 'admin.php?page=mc-tickets', __( 'Tickets', 'multichannel' ) );
			case 'mc_kontakt':
			case 'mc_aussteller':
			case 'mc_support':
				return array( 'admin.php?page=mc-emails', __( 'Formular & E-Mails', 'multichannel' ) );
			case 'mc_sharepic':
			case 'mc_sharepic_hero':
				return array( 'admin.php?page=mc-einstellungen', __( 'SharePic (Einstellungen)', 'multichannel' ) );
			case 'mc_sponsor_aw':
				return array( 'admin.php?page=' . ( class_exists( 'MC_I18n' ) ? 'mc-sprachen' : 'mc-einstellungen' ), __( 'Sponsor-Banner (Texte)', 'multichannel' ) );
			case 'mc_menu':
				return array( 'nav-menus.php', __( 'Menü', 'multichannel' ), __( 'Wird in WordPress unter Design → Menüs gepflegt', 'multichannel' ) );
		}
		return null;
	}

	// nur 1 Partner dieser Art? dann gleich sein Formular öffnen
	private static function partner( string $tag, array $a ): array {
		$kind = sanitize_key( (string) ( $a['kind'] ?? ( 'mc_partner_inline' === $tag ? 'powered' : 'exhibitor' ) ) );
		$rows = class_exists( 'MC_Partners' ) ? MC_Partners::all( array( 'kind' => $kind, 'visible' => 1 ) ) : array();
		$name = __( 'Sponsoren & Aussteller', 'multichannel' );
		if ( 1 === count( $rows ) && ! empty( $rows[0]['id'] ) ) {
			return array( 'admin.php?page=mc-partner&edit=' . (int) $rows[0]['id'], $name . ': ' . (string) $rows[0]['name'] );
		}
		return array( 'admin.php?page=mc-partner' . ( '' !== $kind ? '&kind=' . $kind : '' ), $name );
	}

	// Ausgabe einpacken - span bei Inline-Logos (steht oft in einem <p>)
	public static function wrap( $out, $tag, $attr ) {
		if ( ! is_string( $out ) || 0 !== strpos( (string) $tag, 'mc_' ) || ! self::on() ) {
			return $out;
		}
		$t = self::target( (string) $tag, is_array( $attr ) ? $attr : array() );
		if ( null === $t ) {
			return $out;
		}
		$el   = 'mc_partner_inline' === $tag ? 'span' : 'div';
		$url  = admin_url( $t[0] );
		$leer = '' === trim( wp_strip_all_tags( $out, true ) ) && false === strpos( $out, '<img' );
		$bar  = '<span class="mc-vb-bar" contenteditable="false">'
			. '<span class="mc-vb-hint"><strong>' . esc_html( $t[1] ) . '</strong> ' . esc_html( $t[2] ?? __( 'Wird im Plugin-Backend gepflegt', 'multichannel' ) ) . '</span>'
			. '<button type="button" class="mc-vb-edit" data-mc-url="' . esc_url( $url ) . '">' . esc_html__( 'Zum Bearbeiten', 'multichannel' ) . ' <span aria-hidden="true">→</span></button>'
			. '</span>';
		$in   = $leer ? '<span class="mc-vb-empty">' . esc_html__( 'Zurzeit ist hier nichts zu sehen.', 'multichannel' ) . '</span>' : $out;
		return '<' . $el . ' class="mc-vb-box mc-vb-' . esc_attr( str_replace( '_', '-', (string) $tag ) ) . '">' . $bar . '<' . $el . ' class="mc-vb-in">' . $in . '</' . $el . '></' . $el . '>';
	}

	// nur im Builder-iframe laden (app_window), oben macht das JS den Ladebildschirm selbst rein
	public static function assets(): void {
		if ( ! self::on() || self::vb_preview() ) {
			return;
		}
		$v = MC_VERSION . '.' . (int) @filemtime( MC_DIR . 'assets/builder-help.js' ) . (int) @filemtime( MC_DIR . 'assets/builder-help.css' ); // Cache nach Upload weg
		wp_enqueue_style( 'mc-builder-help', MC_URL . 'assets/builder-help.css', array(), $v );
		wp_enqueue_script( 'mc-builder-help', MC_URL . 'assets/builder-help.js', array(), $v, true );
		wp_localize_script(
			'mc-builder-help',
			'mcVbHelp',
			array(
				'css' => MC_URL . 'assets/builder-help.css?ver=' . rawurlencode( $v ),
				't'   => array(
					'save'    => __( 'Seite wird gespeichert …', 'multichannel' ),
					'saved'   => __( 'Gespeichert.', 'multichannel' ),
					'nochg'   => __( 'Alles ist schon gespeichert.', 'multichannel' ),
					'go'      => __( 'Du wirst zum Plugin-Backend weitergeleitet.', 'multichannel' ),
					'err'     => __( 'Das Speichern hat nicht geklappt.', 'multichannel' ),
					'errHelp' => __( 'Bitte oben rechts auf „Speichern“ klicken und es dann noch einmal versuchen.', 'multichannel' ),
					'again'   => __( 'Nochmal versuchen', 'multichannel' ),
					'cancel'  => __( 'Abbrechen', 'multichannel' ),
					'title'   => __( 'Weiter zum Plugin-Backend', 'multichannel' ),
				),
			)
		);
	}
}
