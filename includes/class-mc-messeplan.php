<?php
defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/class-mc-messeplan-display.php';

// Messeplan: PDF hochladen, Dateiname automatisch, überall austauschen
// Dialog selbst steht in class-mc-standplan.php (Einstellungen standplan_pdf / standplan_img)
class MC_Messeplan {

	const HIST   = 'mc_messeplan_hist'; // ersetzte Pläne (alte Dateien bleiben in der Mediathek)
	const MAX_MB = 20;
	const FIXED  = 'messeplan.pdf';     // feste Adresse /messeplan.pdf > springt zur aktuellen Datei

	public static function init(): void {
		MC_Messeplan_Display::init();
		add_action( 'admin_post_mc_messeplan_upload', array( __CLASS__, 'upload' ) );
		add_action( 'init', array( __CLASS__, 'fixed_url' ), 1 );
		add_shortcode( 'mc_messeplan_pdf', array( __CLASS__, 'sc_pdf' ) );
		add_shortcode( 'mc_messeplan_bild', array( __CLASS__, 'sc_img' ) );
		add_shortcode( 'mc_messeplan_link', array( __CLASS__, 'sc_link' ) );
		if ( ! is_admin() ) {
			add_action( 'template_redirect', array( __CLASS__, 'buffer' ), 0 );
		}
	}

	// ---- Dateiname ----

	// messeplan-<veranstaltung>-<jahr>-<datum>.pdf, nur a-z 0-9 und Bindestrich
	public static function new_name( string $ext = 'pdf', string $zusatz = '' ): string {
		$ev = sanitize_title( MC_Event::name() );
		$ev = '' !== $ev ? $ev : 'messe';
		$n  = 'messeplan-' . $ev . '-' . sanitize_title( MC_Event::year() ) . '-' . wp_date( 'Ymd' );
		return $n . ( '' !== $zusatz ? '-' . $zusatz : '' ) . '.' . $ext;
	}

	// ---- Prüfung ----

	// '' = ok, sonst Fehlertext für Laien
	private static function check_pdf( $f ): string {
		if ( ! is_array( $f ) || empty( $f['name'] ) || ! isset( $f['error'] ) || UPLOAD_ERR_NO_FILE === (int) $f['error'] ) {
			return __( 'Du hast keine Datei ausgewählt.', 'multichannel' );
		}
		if ( UPLOAD_ERR_INI_SIZE === (int) $f['error'] || UPLOAD_ERR_FORM_SIZE === (int) $f['error'] ) {
			return __( 'Die Datei ist größer, als der Server erlaubt. Bitte eine kleinere PDF nehmen.', 'multichannel' );
		}
		if ( UPLOAD_ERR_OK !== (int) $f['error'] || empty( $f['tmp_name'] ) || ! is_uploaded_file( $f['tmp_name'] ) ) {
			return __( 'Der Upload hat nicht geklappt. Bitte noch einmal versuchen.', 'multichannel' );
		}
		if ( 'pdf' !== strtolower( pathinfo( (string) $f['name'], PATHINFO_EXTENSION ) ) ) {
			return __( 'Das ist keine PDF-Datei. Bitte eine Datei mit der Endung .pdf hochladen.', 'multichannel' );
		}
		if ( (int) $f['size'] > self::MAX_MB * MB_IN_BYTES ) {
			/* translators: %d = Megabyte */
			return sprintf( __( 'Die Datei ist zu groß (mehr als %d MB). Bitte die PDF verkleinern.', 'multichannel' ), self::MAX_MB );
		}
		// Inhalt prüfen, nicht nur den Namen
		$fh   = fopen( $f['tmp_name'], 'rb' );
		$head = $fh ? (string) fread( $fh, 5 ) : '';
		if ( $fh ) {
			fclose( $fh );
		}
		$mime = function_exists( 'mime_content_type' ) ? (string) mime_content_type( $f['tmp_name'] ) : 'application/pdf';
		if ( '%PDF-' !== $head || 'application/pdf' !== $mime ) {
			return __( 'Die Datei sieht nicht wie eine echte PDF aus. Bitte die PDF noch einmal aus dem Programm exportieren.', 'multichannel' );
		}
		return '';
	}

	private static function check_img( $f ): string {
		$ok = array( 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp' );
		$ex = strtolower( pathinfo( (string) $f['name'], PATHINFO_EXTENSION ) );
		if ( UPLOAD_ERR_OK !== (int) $f['error'] || ! is_uploaded_file( $f['tmp_name'] ) ) {
			return __( 'Das Vorschaubild konnte nicht hochgeladen werden.', 'multichannel' );
		}
		if ( ! isset( $ok[ $ex ] ) || (int) $f['size'] > 10 * MB_IN_BYTES ) {
			return __( 'Das Vorschaubild muss PNG, JPG oder WEBP sein und darf höchstens 10 MB groß sein.', 'multichannel' );
		}
		$info = @getimagesize( $f['tmp_name'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( ! $info || $info['mime'] !== $ok[ $ex ] ) {
			return __( 'Das Vorschaubild ist kein gültiges Bild.', 'multichannel' );
		}
		return '';
	}

	// ---- Upload ----

	public static function upload(): void {
		if ( ! current_user_can( 'mc_settings' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mc_messeplan_upload' );
		$pdf = $_FILES['messeplan'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$err = self::check_pdf( $pdf );
		$img = $_FILES['messeplan_bild'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$has_img = is_array( $img ) && ! empty( $img['name'] );
		if ( '' === $err && $has_img ) {
			$err = self::check_img( $img );
		}
		if ( '' !== $err ) {
			MC_Actions::flash( 'error', $err );
			self::back();
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$_FILES['messeplan']['name'] = self::new_name();
		$title = sprintf( 'Messeplan %1$s %2$s (Stand %3$s)', MC_Event::name(), MC_Event::year(), wp_date( 'd.m.Y' ) );
		$id = media_handle_upload( 'messeplan', 0, array( 'post_title' => $title ), array( 'test_form' => false, 'mimes' => array( 'pdf' => 'application/pdf' ) ) );
		if ( is_wp_error( $id ) ) {
			MC_Actions::flash( 'error', __( 'Die PDF konnte nicht gespeichert werden: ', 'multichannel' ) . $id->get_error_message() );
			self::back();
		}
		$new_pdf = (string) wp_get_attachment_url( $id );

		// Vorschaubild: eigenes hochgeladenes, sonst das von WordPress aus der PDF erzeugte (geht nur mit Imagick + Ghostscript)
		$new_img = '';
		if ( $has_img ) {
			$ext = strtolower( pathinfo( (string) $img['name'], PATHINFO_EXTENSION ) );
			$_FILES['messeplan_bild']['name'] = self::new_name( $ext, 'vorschau' );
			$iid = media_handle_upload( 'messeplan_bild', 0, array( 'post_title' => $title . ' Vorschau' ), array( 'test_form' => false ) );
			if ( ! is_wp_error( $iid ) ) {
				$new_img = (string) wp_get_attachment_url( $iid );
			}
		}
		if ( '' === $new_img ) {
			$meta = wp_get_attachment_metadata( $id );
			if ( ! empty( $meta['sizes']['full']['file'] ) ) {
				$new_img = trailingslashit( dirname( $new_pdf ) ) . $meta['sizes']['full']['file'];
			}
		}

		// alten Stand merken (Datei bleibt in der Mediathek) und neuen eintragen
		$old_pdf = MC_Standplan::pdf();
		$old_img = MC_Standplan::img();
		$hist    = (array) get_option( self::HIST, array() );
		if ( '' !== $old_pdf ) {
			$hist[] = array( 'pdf' => $old_pdf, 'img' => ( '' !== $new_img ? $old_img : '' ), 'zeit' => time() );
		}
		update_option( self::HIST, array_slice( $hist, -30 ), false );
		$cur                   = (array) get_option( 'mc_settings', array() );
		$cur['standplan_pdf']  = esc_url_raw( $new_pdf );
		if ( '' !== $new_img ) {
			$cur['standplan_img'] = esc_url_raw( $new_img );
		}
		update_option( 'mc_settings', $cur, false );
		MC_DB::audit( 'messeplan_upload', 'settings', (int) $id );

		$msg = __( 'Neuer Messeplan ist online. Er ist überall getauscht, wo der alte stand.', 'multichannel' );
		if ( '' === $new_img ) {
			$msg .= ' ' . __( 'Ein Vorschaubild konnte aus der PDF nicht erzeugt werden, das alte Bild bleibt stehen. Lade unten beim nächsten Mal zusätzlich ein Vorschaubild hoch.', 'multichannel' );
		}
		MC_Actions::flash( 'ok', $msg );
		self::back();
	}

	private static function back(): void {
		wp_safe_redirect( admin_url( 'admin.php?page=mc-messeplan' ) );
		exit;
	}

	// ---- überall austauschen ----

	// alte Adressen > neue Adressen
	private static function swap_map(): array {
		$new_pdf = MC_Standplan::pdf();
		$new_img = MC_Standplan::img();
		$old_pdf = array();
		$old_img = array();
		foreach ( (array) get_option( self::HIST, array() ) as $h ) {
			$old_pdf[] = (string) ( $h['pdf'] ?? '' );
			$old_img[] = (string) ( $h['img'] ?? '' );
		}
		// Dateien aus dem Plugin-Standard auch mitnehmen
		foreach ( array( 'standplan_pdf' => 'pdf', 'standplan' => 'img' ) as $k => $t ) {
			$v = (string) mc_edition( $k );
			if ( '' !== $v ) {
				${'old_' . $t}[] = content_url( $v );
			}
		}
		$map = array();
		foreach ( array_unique( array_filter( $old_pdf ) ) as $o ) {
			if ( '' !== $new_pdf && $o !== $new_pdf ) {
				$map[ $o ] = $new_pdf;
			}
		}
		foreach ( array_unique( array_filter( $old_img ) ) as $o ) {
			if ( '' !== $new_img && $o !== $new_img ) {
				$map[ $o ] = $new_img;
			}
		}
		// auch in JSON-Schreibweise (https:\/\/...)
		foreach ( $map as $o => $n ) {
			$map[ str_replace( '/', '\/', $o ) ] = str_replace( '/', '\/', $n );
		}
		uksort( $map, fn( $a, $b ) => strlen( $b ) <=> strlen( $a ) );
		return $map;
	}

	// ganze Seite beim Ausliefern durchgehen > alte Plan-Links (auch in Divi-Seiten) zeigen auf die neue Datei
	public static function buffer(): void {
		if ( wp_doing_ajax() || is_feed() || is_customize_preview() || isset( $_GET['et_fb'] ) || isset( $_GET['et_pb_preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$map = self::swap_map();
		$visible = MC_Messeplan_Display::enabled();
		if ( ! $map && $visible ) {
			return;
		}
		ob_start(
			static function ( $html ) use ( $map, $visible ) {
				if ( ! is_string( $html ) || false === strpos( $html, '<' ) ) {
					return $html;
				}
				$html = self::swap( $html, $map );
				return $visible ? $html : MC_Messeplan_Display::hide_html( $html );
			}
		);
	}

	// austauschen, bei Bildern auch die verkleinerten Kopien (srcset: name-480x339.png, -png.avif)
	public static function swap( string $html, array $map ): string {
		foreach ( $map as $old => $new ) {
			if ( ! preg_match( '~^(.+)\.(png|jpe?g|webp)$~i', (string) $old, $m ) ) {
				continue;
			}
			$re   = '~' . preg_quote( $m[1], '~' ) . '(?:-\d+x\d+)?(?:\.' . $m[2] . '|-' . $m[2] . '\.(?:avif|webp))(?![\w.-])~i';
			$done = preg_replace_callback( $re, static fn() => $new, $html );
			$html = null === $done ? $html : $done;
		}
		return str_replace( array_keys( $map ), array_values( $map ), $html );
	}

	// /messeplan.pdf > aktuelle PDF (feste Adresse für Divi-Knöpfe, Mails, Flyer)
	public static function fixed_url(): void {
		$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( '/' . self::FIXED !== substr( $path, - strlen( self::FIXED ) - 1 ) ) {
			return;
		}
		if ( ! MC_Messeplan_Display::enabled() ) {
			nocache_headers();
			wp_die( esc_html__( 'Der Messeplan ist derzeit nicht verfügbar.', 'multichannel' ), '', array( 'response' => 404 ) );
		}
		$pdf = MC_Standplan::pdf();
		if ( '' === $pdf ) {
			return;
		}
		nocache_headers();
		wp_redirect( $pdf, 302 ); // phpcs:ignore WordPress.Security.SafeRedirect -- eigene Mediathek-Adresse
		exit;
	}

	// ---- Shortcodes ----

	public static function sc_pdf(): string {
		return MC_Messeplan_Display::enabled() ? esc_url( MC_Standplan::pdf() ) : '';
	}

	public static function sc_img(): string {
		return MC_Messeplan_Display::enabled() ? esc_url( MC_Standplan::img() ) : '';
	}

	public static function sc_link( $atts ): string {
		if ( ! MC_Messeplan_Display::enabled() ) {
			return '';
		}
		$a = shortcode_atts( array( 'text' => __( 'Messeplan als PDF', 'multichannel' ) ), (array) $atts );
		return '<a href="' . esc_url( MC_Standplan::pdf() ) . '" target="_blank" rel="noopener">' . esc_html( $a['text'] ) . '</a>';
	}

	public static function history(): array {
		return array_reverse( (array) get_option( self::HIST, array() ) );
	}

	public static function fixed_address(): string {
		return home_url( '/' . self::FIXED );
	}
}
