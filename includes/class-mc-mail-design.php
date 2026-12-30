<?php
defined( 'ABSPATH' ) || exit;

// Mail-Design: alle Mails der Website im gleichen Look (Logo, Hero-Hintergrund, Button, Footer)
// Einstellungen: Multichannel > E-Mails > Design (mit Live-Vorschau)
class MC_Mail_Design {

	const OPT = 'mc_mail_design';

	// Text-Mails, die schon mal beim Wrappen durch waren (AltBody für die Text-Version)
	private static string $alt = '';

	public static function init(): void {
		add_filter( 'woocommerce_gzd_email_plain_content', array( __CLASS__, 'email_legal_content' ), 99 );
		add_filter( 'wp_mail', array( __CLASS__, 'wrap' ), 20 );
		add_action( 'phpmailer_init', array( __CLASS__, 'alt_body' ) );
		add_action( 'admin_post_mc_save_maildesign', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_mc_mail_test', array( __CLASS__, 'test' ) );
		add_action( 'wp_ajax_mc_mail_preview', array( __CLASS__, 'preview' ) );
		// WooCommerce-Mails (Bestellung, Rechnung ...) bekommen die gleichen Farben + Logo
		foreach ( array( 'header_image' => 'logo', 'base_color' => 'header_bg', 'background_color' => 'page_bg', 'body_background_color' => 'card_bg', 'text_color' => 'text', 'footer_text' => 'footer_text' ) as $wc => $key ) {
			add_filter(
				'pre_option_woocommerce_email_' . $wc,
				static function ( $pre ) use ( $key ) {
					$s = self::settings();
					if ( empty( $s['enabled'] ) ) {
						return $pre;
					}
					if ( 'footer_text' === $key ) {
						return esc_html( (string) $s[ $key ] ) . '<br>' . MC_Mail_Legal::html( $s, (string) $s['text'] );
					}
					return 'logo' === $key ? self::logo_url( $s ) : (string) $s[ $key ];
				}
			);
		}
		add_filter( 'woocommerce_email_styles', array( __CLASS__, 'wc_css' ), 20 );
		// Rechnungs-/Überweisungssatz raus aus allen Woo-Mails (gibt keinen Rechnungskauf mehr)
		add_filter( 'woocommerce_mail_content', array( __CLASS__, 'strip_invoice_text' ), 99 );
	}

	// Satz "Die Rechnung erhalten Sie per E-Mail. Bitte überweisen ..." entfernen (ohne Regex, damit nix hängt)
	public static function strip_invoice_text( $html ) {
		$html = (string) $html;
		foreach ( array( 'Die Rechnung erhalten Sie', 'Sie erhalten nach der Bestellung eine Rechnung' ) as $start ) {
			$p = strpos( $html, $start );
			if ( false === $p ) {
				continue;
			}
			$end = strpos( $html, '</p>', $p );
			$lt  = strpos( $html, '<', $p );
			// Ende = nächstes Tag nach dem Satz
			$stop = false === $lt ? strlen( $html ) : $lt;
			if ( false !== $end && $end === $stop ) {
				$ps = strrpos( substr( $html, 0, $p ), '<p' );
				if ( false !== $ps && trim( strip_tags( substr( $html, $ps, $p - $ps ) ) ) === '' ) {
					$html = substr( $html, 0, $ps ) . substr( $html, $end + 4 );
					continue;
				}
			}
			$html = substr( $html, 0, $p ) . substr( $html, $stop );
		}
		return $html;
	}

	// Germanized übernimmt die komplette Impressumsseite. Nur in der Mail die
	// eigene Divi-Zeile mit beiden Spalten (Kontaktdaten und Website) auslassen.
	public static function email_legal_content( $html ) {
		if ( ! is_string( $html ) || false === stripos( $html, 'Umsetzung' ) ) {
			return $html;
		}

		// Divi verschachtelt mehrere divs. Das erste schließende Tag beendet
		// nur ein Textmodul, nicht die komplette Zeile.
		preg_match_all( '~</?div\b[^>]*>~i', $html, $tags, PREG_OFFSET_CAPTURE );
		$depth = 0;
		foreach ( $tags[0] as list( $tag, $offset ) ) {
			if ( 0 === $depth ) {
				if ( ! preg_match( '~^<div\s[^>]*\bclass=["\x27][^"\x27]*\bet_pb_row\b~i', $tag ) ) {
					continue;
				}
				$start = $offset;
			}
			$depth += '/' === $tag[1] ? -1 : 1;
			if ( 0 !== $depth ) {
				continue;
			}

			$end = $offset + strlen( $tag );
			$row = substr( $html, $start, $end - $start );
			// Bei einem weiteren Abschnitt in derselben Zeile dessen Inhalt schützen.
			if ( 1 !== preg_match_all( '~<h([1-6])\b[^>]*>(.*?)</h\1\s*>~is', $row, $headings ) ) {
				continue;
			}
			$title = html_entity_decode( strip_tags( $headings[2][0] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			if ( preg_match( '~^\s*Technische\s+Umsetzung\s*$~iu', $title ) ) {
				return substr( $html, 0, $start ) . substr( $html, $end );
			}
		}
		return $html;
	}

	// ---- Einstellungen
	public static function defaults(): array {
		return array(
			'enabled'     => 1,
			'logo_id'     => (int) mc_edition( 'mail_logo_id' ),
			'bg_id'       => (int) mc_edition( 'mail_bg_id' ),
			'header_bg'   => MC_Colors::hex( 'dark', '#12111D' ),
			'accent'      => MC_Colors::hex( 'primary', '#D9076D' ),
			'page_bg'     => '#ECECF2',
			'card_bg'     => '#FFFFFF',
			'text'        => '#2B2B38',
			'footer_bg'   => MC_Colors::hex( 'dark', '#12111D' ),
			'button'      => 'pill',
			'show_event'  => 1,
			'event_line'  => MC_Event::line(),
			'footer_text' => MC_Event::name() . ' – ' . MC_Event::tagline(),
			'footer_links' => 'Website|/',
		);
	}

	public static function settings(): array {
		return array_merge( self::defaults(), array_filter( (array) get_option( self::OPT, array() ), static fn( $v ) => null !== $v ) );
	}

	// Eingaben säubern (Formular + Vorschau)
	public static function clean( array $in ): array {
		$d   = self::defaults();
		$out = array();
		$out['enabled']    = empty( $in['enabled'] ) ? 0 : 1;
		$out['show_event'] = empty( $in['show_event'] ) ? 0 : 1;
		foreach ( array( 'logo_id', 'bg_id' ) as $k ) {
			$out[ $k ] = isset( $in[ $k ] ) ? absint( $in[ $k ] ) : 0;
		}
		foreach ( array( 'header_bg', 'accent', 'page_bg', 'card_bg', 'text', 'footer_bg' ) as $k ) {
			$c         = isset( $in[ $k ] ) ? sanitize_hex_color( wp_unslash( $in[ $k ] ) ) : '';
			$out[ $k ] = $c ? strtoupper( $c ) : $d[ $k ];
		}
		$out['button']       = isset( $in['button'] ) && 'round' === $in['button'] ? 'round' : 'pill';
		$out['event_line']   = isset( $in['event_line'] ) ? sanitize_text_field( wp_unslash( $in['event_line'] ) ) : '';
		$out['footer_text']  = isset( $in['footer_text'] ) ? sanitize_text_field( wp_unslash( $in['footer_text'] ) ) : '';
		$out['footer_links'] = isset( $in['footer_links'] ) ? sanitize_textarea_field( wp_unslash( $in['footer_links'] ) ) : '';
		return $out;
	}

	private static function img_url( int $id ): string {
		return $id ? (string) wp_get_attachment_image_url( $id, 'full' ) : '';
	}

	private static function logo_url( array $s ): string {
		return self::img_url( (int) $s['logo_id'] );
	}

	// ---- Mail umbauen
	private static function is_html( string $msg, $headers ): bool {
		$h = is_array( $headers ) ? implode( "\n", $headers ) : (string) $headers;
		if ( preg_match( '/content-type:\s*text\/html/i', $h ) ) {
			return true;
		}
		if ( 'text/html' === apply_filters( 'wp_mail_content_type', 'text/plain' ) ) {
			return true;
		}
		return (bool) preg_match( '/<(html|body|table|div|p|br)\b/i', $msg );
	}

	// wp_mail-Filter: reine Text-Mails in das Design packen
	public static function wrap( $a ) {
		$s = self::settings();
		if ( empty( $s['enabled'] ) || ! is_array( $a ) || ! isset( $a['message'] ) || apply_filters( 'mc_mail_design_skip', false, $a ) ) {
			return $a;
		}
		if ( self::is_html( (string) $a['message'], $a['headers'] ?? '' ) ) {
			return $a;
		}
		$h = $a['headers'] ?? array();
		$h = is_array( $h ) ? $h : array_filter( array_map( 'trim', explode( "\n", str_replace( "\r\n", "\n", (string) $h ) ) ) );
		$h = array_values( array_filter( $h, static fn( $l ) => ! preg_match( '/^content-type:/i', (string) $l ) ) );
		$h[] = 'Content-Type: text/html; charset=UTF-8';
		self::$alt        = wp_strip_all_tags( (string) $a['message'] );
		$a['headers']     = $h;
		$a['message']     = self::build( (string) ( $a['subject'] ?? '' ), self::text_to_html( (string) $a['message'], $s ), $s );
		return $a;
	}

	public static function alt_body( $mailer ): void {
		if ( '' !== self::$alt && is_object( $mailer ) ) {
			$mailer->AltBody = self::$alt; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
			self::$alt       = '';
		}
	}

	// eigene Domain? (www egal)
	public static function own_url( string $u ): bool {
		$host = static function ( $x ) {
			return (string) preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( $x, PHP_URL_HOST ) ) );
		};
		return '' !== $host( $u ) && ( $host( $u ) === $host( home_url() ) || $host( $u ) === $host( site_url() ) );
	}

	// Text > HTML: Absätze, Zeilenumbrüche, Links, Zeile mit nur einer URL wird Button
	public static function text_to_html( string $text, array $s ): string {
		$text  = trim( str_replace( "\r\n", "\n", $text ) );
		$text  = preg_replace( '/<(https?:\/\/[^>\s]+)>/', '$1', $text );
		$paras = preg_split( '/\n{2,}/', $text );
		$out   = '';
		$ac    = esc_attr( $s['accent'] );
		$rad   = 'pill' === $s['button'] ? '100px' : '10px';
		foreach ( (array) $paras as $p ) {
			$p = trim( (string) $p );
			if ( '' === $p ) {
				continue;
			}
			// Knopf nur für Links auf die eigene Seite, fremde bleiben normaler Link
			if ( preg_match( '/^https?:\/\/\S+$/', $p ) && self::own_url( $p ) ) {
				$label = false !== strpos( $p, 'pruefen=' ) ? __( 'Profil prüfen und freigeben', 'multichannel' ) : ( false !== strpos( $p, 'einladung=' ) ? __( 'Jetzt Profil anlegen', 'multichannel' ) : ( false !== strpos( $p, 'mein-profil' ) ? __( 'Zur Anmeldung', 'multichannel' ) : ( false !== strpos( $p, 'meine-tickets' ) || false !== strpos( $p, 'order-received' ) ? __( 'Teilnehmer eintragen', 'multichannel' ) : __( 'Link öffnen', 'multichannel' ) ) ) );
				$out  .= '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 22px"><tr><td bgcolor="' . $ac . '" style="background:' . $ac . ';border-radius:' . $rad . ';padding:15px 34px"><a href="' . esc_url( $p ) . '" style="display:inline-block;font:700 16px/1.2 Arial,Helvetica,sans-serif;color:#ffffff !important;text-decoration:none"><font color="#ffffff">' . esc_html( $label ) . '</font></a></td></tr></table>'
					. '<p style="margin:0 0 22px;font-size:12px;line-height:1.5;color:#8a8a9a;word-break:break-all">' . esc_html__( 'Geht der Knopf nicht? Diesen Link in den Browser kopieren:', 'multichannel' ) . '<br>' . esc_html( $p ) . '</p>';
				continue;
			}
			$h  = nl2br( esc_html( $p ) );
			$h  = preg_replace( '/(https?:\/\/[^\s<]+)/', '<a href="$1" style="color:' . $ac . ';font-weight:700">$1</a>', $h );
			$out .= '<p style="margin:0 0 18px">' . $h . '</p>';
		}
		return $out;
	}

	// Komplettes Mail-HTML
	public static function build( string $title, string $inner, array $s ): string {
		$hb   = esc_attr( $s['header_bg'] );
		$ac   = esc_attr( $s['accent'] );
		$bg   = self::img_url( (int) $s['bg_id'] );
		$logo = self::logo_url( $s );
		$font = 'Roboto,Arial,Helvetica,sans-serif';
		$head = '<td align="center" bgcolor="' . $hb . '" style="background:' . $hb . ( $bg ? ' url(' . esc_url( $bg ) . ') center/cover no-repeat' : '' ) . ';padding:40px 30px 34px"' . ( $bg ? ' background="' . esc_url( $bg ) . '"' : '' ) . '>';
		$head .= $logo ? '<a href="' . esc_url( home_url( '/' ) ) . '"><img src="' . esc_url( $logo ) . '" width="250" alt="' . esc_attr( MC_Event::name() ) . '" style="display:block;border:0;width:250px;max-width:100%;height:auto"></a>' : '<span style="font:700 26px ' . $font . ';color:#ffffff">' . esc_html( MC_Event::name() ) . '</span>';
		if ( ! empty( $s['show_event'] ) && '' !== $s['event_line'] ) {
			$head .= '<div style="margin-top:20px;font:700 12px/1.4 ' . $font . ';letter-spacing:2px;text-transform:uppercase;color:' . MC_Colors::hex( 'primary-light', '#ff7db3' ) . '">' . esc_html( $s['event_line'] ) . '</div>';
		}
		$head .= '</td>';
		$foot_links = MC_Mail_Legal::html( $s, '#b0b0c0' ); // Links im Fuß dezent
		$o  = '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light only"><meta name="supported-color-schemes" content="light only"><title>' . esc_html( $title ) . '</title></head>';
		$o .= '<body style="margin:0;padding:0;background:' . esc_attr( $s['page_bg'] ) . ';-webkit-text-size-adjust:100%">';
		$o .= '<div style="display:none;max-height:0;overflow:hidden;opacity:0;font-size:1px;line-height:1px;color:' . esc_attr( $s['page_bg'] ) . '">' . esc_html( $title ) . '</div>';
		$o .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="' . esc_attr( $s['page_bg'] ) . '" style="background:' . esc_attr( $s['page_bg'] ) . '"><tr><td align="center" style="padding:28px 12px">';
		$o .= '<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;border-radius:18px;overflow:hidden;font-family:' . $font . '">';
		$o .= '<tr>' . $head . '</tr>';
		$o .= '<tr><td height="5" bgcolor="' . $ac . '" style="background:' . $ac . ';font-size:0;line-height:0">&nbsp;</td></tr>';
		$o .= '<tr><td bgcolor="' . esc_attr( $s['card_bg'] ) . '" style="background:' . esc_attr( $s['card_bg'] ) . ';padding:38px 40px 26px;font:400 16px/1.65 ' . $font . ';color:' . esc_attr( $s['text'] ) . '">';
		if ( '' !== $title ) {
			$o .= '<h1 style="margin:0 0 22px;font:700 26px/1.25 ' . $font . ';color:' . $hb . '">' . esc_html( $title ) . '</h1>';
		}
		$o .= $inner . '</td></tr>';
		$o .= '<tr><td align="center" bgcolor="' . esc_attr( $s['footer_bg'] ) . '" style="background:' . esc_attr( $s['footer_bg'] ) . ';padding:20px 30px;font:400 11px/1.6 ' . $font . ';color:#9a9aab">';
		if ( '' !== $s['footer_text'] ) {
			$o .= '<div style="margin-bottom:6px">' . esc_html( $s['footer_text'] ) . '</div>';
		}
		if ( '' !== $foot_links ) {
			$o .= '<div>' . $foot_links . '</div>';
		}
		$o .= '</td></tr></table></td></tr></table></body></html>';
		return $o;
	}

	// ---- WooCommerce: Zusatz-CSS (wird von WC in die Tags eingerechnet)
	public static function wc_css( $css ) {
		$s = self::settings();
		if ( empty( $s['enabled'] ) ) {
			return $css;
		}
		$bg = self::img_url( (int) $s['bg_id'] );
		$hb = $s['header_bg'];
		$ac = $s['accent'];
		$c  = '#template_header_image{background-color:' . $hb . ( $bg ? ';background-image:url(' . esc_url( $bg ) . ');background-size:cover;background-position:center' : '' ) . ';padding:34px 0 8px !important;border-radius:0}';
		$c .= '#template_header_image img{max-width:250px !important;height:auto !important}';
		$c .= '#template_container{border-radius:0 0 16px 16px !important;border:0 !important;box-shadow:none !important}';
		$c .= '#template_header{background-color:' . $hb . ' !important;' . ( $bg ? 'background-image:url(' . esc_url( $bg ) . ') !important;background-size:cover !important;background-position:center bottom !important;' : '' ) . 'border-bottom:5px solid ' . $ac . ' !important;border-radius:0 !important}';
		$c .= '#template_header h1{font-weight:700 !important}';
		$c .= '#body_content a,#template_footer a{color:' . $ac . '}';
		$c .= '#template_footer #credit{color:#8a8a9a}';
		return (string) $css . $c;
	}

	// ---- Backend
	private static function guard( string $nonce ): void {
		if ( ! current_user_can( 'mc_settings' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $nonce );
	}

	public static function save(): void {
		self::guard( 'mc_save_maildesign' );
		update_option( self::OPT, self::clean( $_POST ), false ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		MC_DB::audit( 'maildesign_update', 'settings', 0 );
		MC_Actions::flash( 'ok', __( 'Mail-Design gespeichert.', 'multichannel' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=mc-emails' ) );
		exit;
	}

	// Beispieltexte für die Vorschau
	public static function samples(): array {
		$home = home_url( '/' );
		return array(
			'invite'  => array( 'Dein Profil auf ' . MC_Event::host() . ' (Speaker)', "Hallo Max,\n\nschön, dass du beim " . MC_Event::name() . " dabei bist!\n\nÜber diesen persönlichen Link legst du dir ein Konto an und gestaltest dein Speaker-Profil (Foto, Logo, Text, Website, Social Media):\n\n" . $home . "profil-anlegen/?einladung=abc123\n\nDer Link ist nur für dich. Bitte nicht weitergeben.\n\nBis bald in " . MC_Event::city() . "\nDas " . MC_Event::team() ),
			'contact' => array( 'Neue Anfrage über das Kontaktformular', "Name: Erika Beispiel\nE-Mail: erika@example.com\n\nNachricht:\nHallo, ich möchte gern einen Stand buchen. Bitte meldet euch bei mir.\n\nViele Grüße" ),
			'reset'   => array( 'Passwort zurücksetzen', "Jemand hat das Zurücksetzen des Passworts für dein Konto angefordert.\n\nWenn du das nicht warst, ignoriere diese Mail einfach.\n\n<" . $home . "wp-login.php?action=rp>" ),
		);
	}

	// Vorschau per Ajax mit den Werten aus dem Formular (noch ungespeichert)
	public static function preview(): void {
		check_ajax_referer( 'mc_mail_preview' );
		if ( ! current_user_can( 'mc_settings' ) ) {
			wp_die( '', '', array( 'response' => 403 ) );
		}
		$s   = array_merge( self::defaults(), self::clean( $_POST ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$all = self::samples();
		$k   = isset( $_POST['sample'] ) ? sanitize_key( wp_unslash( $_POST['sample'] ) ) : 'invite';
		$smp = $all[ $k ] ?? $all['invite'];
		header( 'Content-Type: text/html; charset=UTF-8' );
		echo self::build( $smp[0], self::text_to_html( $smp[1], $s ), $s ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	// Testmail an den eigenen Account (geht durch den normalen Versand)
	// Bremse Testmail: 30 pro Stunde und Nutzer, Eintrag im Audit-Log (genutzt von allen drei Testmail Stellen)
	public static function test_gate( string $to ): void {
		$k = 'mc_tm_' . get_current_user_id();
		$n = (int) get_transient( $k );
		if ( $n >= 30 ) {
			wp_die( esc_html__( 'Zu viele Testmails. Bitte später noch einmal.', 'multichannel' ), '', array( 'response' => 429 ) );
		}
		set_transient( $k, $n + 1, HOUR_IN_SECONDS );
		MC_DB::audit( 'mail_test', 'mail', 0, $to );
	}

	public static function test(): void {
		self::guard( 'mc_mail_test' );
		$u   = wp_get_current_user();
		$smp = self::samples()['invite'];
		// Empfänger: Feld "an", sonst eigener Account
		$to = isset( $_POST['to'] ) ? sanitize_email( wp_unslash( $_POST['to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$to = is_email( $to ) ? $to : $u->user_email;
		self::test_gate( $to );
		$ok  = wp_mail( $to, '[Test] ' . $smp[0], $smp[1] );
		MC_Actions::flash( $ok ? 'ok' : 'error', $ok ? sprintf( /* translators: %s: Mail */ __( 'Testmail an %s gesendet.', 'multichannel' ), $to ) : __( 'Testmail konnte nicht gesendet werden.', 'multichannel' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=mc-emails' ) );
		exit;
	}
}
