<?php
defined( 'ABSPATH' ) || exit;

// Profil-Uploads: Foto (JPG/PNG/WebP), Logo SVG (wird gesäubert), bei Speakern auch PNG
class MC_Profile_Upload {

	const MAX_PHOTO = 4194304; // 4 MB
	const MAX_SVG   = 1048576; // 1 MB

	// Foto: gibt Attachment-ID oder WP_Error
	public static function photo( array $f, int $uid, string $title = '' ) {
		if ( empty( $f['tmp_name'] ) || UPLOAD_ERR_OK !== (int) $f['error'] ) {
			return new WP_Error( 'up', __( 'Das Foto konnte nicht hochgeladen werden.', 'multichannel' ) );
		}
		if ( (int) $f['size'] > self::MAX_PHOTO ) {
			return new WP_Error( 'up', __( 'Das Foto ist größer als 4 MB.', 'multichannel' ) );
		}
		$info = @getimagesize( $f['tmp_name'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( ! $info || ! in_array( $info['mime'], array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
			return new WP_Error( 'up', __( 'Fotos bitte als JPG, PNG oder WebP hochladen.', 'multichannel' ) );
		}
		// Zufallsname, die Adresse ist so vor der Freigabe nicht erratbar
		$f['name'] = strtolower( wp_generate_password( 18, false ) ) . '.' . strtolower( pathinfo( (string) $f['name'], PATHINFO_EXTENSION ) );
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$res = wp_handle_upload(
			$f,
			array(
				'test_form' => false,
				'mimes'     => array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' ),
			)
		);
		if ( ! empty( $res['error'] ) ) {
			return new WP_Error( 'up', __( 'Das Foto konnte nicht gespeichert werden.', 'multichannel' ) );
		}
		// nicht größer als 1600 px
		$ed = wp_get_image_editor( $res['file'] );
		if ( ! is_wp_error( $ed ) ) {
			$ed->resize( 1600, 1600, false );
			$ed->save( $res['file'] );
		}
		return self::attach( $res['file'], $res['type'], $uid, '' !== $title ? $title : __( 'Profilfoto', 'multichannel' ), true );
	}

	// Logo: SVG, bei Speakern ($png) auch PNG
	public static function logo( array $f, int $uid, bool $png = false ) {
		if ( empty( $f['tmp_name'] ) || UPLOAD_ERR_OK !== (int) $f['error'] ) {
			return new WP_Error( 'up', __( 'Das Logo konnte nicht hochgeladen werden.', 'multichannel' ) );
		}
		$ext = strtolower( pathinfo( (string) $f['name'], PATHINFO_EXTENSION ) );
		if ( $png && 'png' === $ext ) { // PNG-Logo wie ein Foto behandeln
			$info = @getimagesize( $f['tmp_name'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( ! $info || 'image/png' !== $info['mime'] ) {
				return new WP_Error( 'up', __( 'Diese PNG-Datei ist nicht gültig.', 'multichannel' ) );
			}
			if ( (int) $f['size'] > self::MAX_PHOTO ) {
				return new WP_Error( 'up', __( 'Das Logo ist größer als 4 MB.', 'multichannel' ) );
			}
			return self::photo( $f, $uid, __( 'Profil-Logo', 'multichannel' ) );
		}
		$ist_eps = 'eps' === $ext && MC_EPS::available();
		if ( ! $ist_eps && (int) $f['size'] > self::MAX_SVG ) {
			return new WP_Error( 'up', __( 'Das Logo ist größer als 1 MB.', 'multichannel' ) );
		}
		if ( 'svg' !== $ext && ! $ist_eps ) {
			return new WP_Error( 'up', $png ? __( 'Logos bitte als SVG- oder PNG-Datei hochladen.', 'multichannel' ) : __( 'Logos bitte nur als SVG-Datei hochladen.', 'multichannel' ) );
		}
		if ( $ist_eps ) { // EPS erst in SVG wandeln, danach gelten dieselben Regeln
			$raw = MC_EPS::to_svg( $f['tmp_name'], $uid );
			if ( is_wp_error( $raw ) ) {
				return $raw;
			}
			$farbe = MC_EPS::hat_cmyk( (string) file_get_contents( $f['tmp_name'] ) ) ? MC_SVG_Check::farb_text() : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
		} else {
			$raw   = (string) file_get_contents( $f['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$farbe = MC_SVG_Check::farb_tipp( $raw ); // nicht sperren, nur sagen
		}
		$why = MC_SVG_Check::problem( $raw ); // Pixelbild, Schrift oder leer > Hinweis
		if ( '' !== $why ) {
			$text = MC_SVG_Check::message( $why, $png );
			return new WP_Error( 'up', $ist_eps ? str_replace( 'SVG abgelehnt', 'EPS abgelehnt', $text ) : $text );
		}
		$clean = self::clean_svg( $raw );
		if ( '' === $clean ) {
			return new WP_Error( 'up', __( 'Diese SVG-Datei ist nicht gültig oder enthält unerlaubte Teile. Bitte eine einfache Logo-SVG exportieren.', 'multichannel' ) );
		}
		if ( '' !== $farbe ) {
			set_transient( 'mc_pf_tip_' . $uid, $farbe, 5 * MINUTE_IN_SECONDS );
		}
		// Datei selbst schreiben, WP-Typprüfung lässt SVG für Nutzer ohne Rechte nicht durch
		$dir = wp_upload_dir();
		if ( ! empty( $dir['error'] ) || ! wp_mkdir_p( $dir['path'] ) ) {
			return new WP_Error( 'up', __( 'Das Logo konnte nicht gespeichert werden.', 'multichannel' ) );
		}
		$name = 'logo-' . $uid . '-' . strtolower( wp_generate_password( 8, false ) ) . '.svg';
		$path = trailingslashit( $dir['path'] ) . $name;
		if ( false === file_put_contents( $path, $clean ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
			return new WP_Error( 'up', __( 'Das Logo konnte nicht gespeichert werden.', 'multichannel' ) );
		}
		$up = array( 'file' => $path );
		return self::attach( $up['file'], 'image/svg+xml', $uid, __( 'Profil-Logo', 'multichannel' ), false );
	}

	private static function attach( string $file, string $mime, int $uid, string $title, bool $meta ): int {
		$id = wp_insert_attachment(
			array(
				'post_mime_type' => $mime,
				'post_title'     => $title,
				'post_status'    => 'inherit',
				'post_author'    => $uid,
			),
			$file
		);
		if ( $id && $meta ) {
			wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
		}
		return (int) $id;
	}

	// alte Datei löschen, nur wenn sie dem Nutzer gehört (nie fremde Bilder)
	public static function drop( int $att, int $uid ): void {
		if ( $att && (int) get_post_field( 'post_author', $att ) === $uid && ! user_can( $uid, 'edit_posts' ) ) { // Team-Bilder bleiben in der Mediathek
			wp_delete_attachment( $att, true );
		}
	}

	// SVG säubern, nur harmlose Teile bleiben. Leer = abgelehnt
	public static function clean_svg( string $svg ): string {
		$svg = preg_replace( '/^\xEF\xBB\xBF/', '', trim( $svg ) );
		$svg = preg_replace( '/<!DOCTYPE[^>\[]*(\[.*?\])?\s*>/is', '', (string) $svg );
		if ( '' === $svg || false !== stripos( $svg, '<!ENTITY' ) || false !== stripos( $svg, '<?php' ) ) {
			return '';
		}
		$prev = libxml_use_internal_errors( true );
		$dom  = new DOMDocument();
		$ok   = $dom->loadXML( $svg, LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		if ( ! $ok || ! $dom->documentElement || 'svg' !== strtolower( $dom->documentElement->localName ) ) {
			return '';
		}
		$bad = array( 'script', 'foreignobject', 'iframe', 'object', 'embed', 'audio', 'video', 'canvas', 'animate', 'animatemotion', 'animatetransform', 'set', 'handler', 'listener', 'image-not' );
		// erlaubte SVG-Tags (Rest wird entfernt)
		$ok_tags = array( 'svg', 'g', 'defs', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'text', 'tspan', 'title', 'desc', 'lineargradient', 'radialgradient', 'stop', 'clippath', 'mask', 'pattern', 'use', 'symbol', 'style', 'image', 'filter', 'fegaussianblur', 'feoffset', 'feblend', 'fecolormatrix', 'fecomposite', 'feflood', 'femerge', 'femergenode', 'metadata' );
		$all = array();
		foreach ( $dom->getElementsByTagName( '*' ) as $n ) {
			$all[] = $n;
		}
		foreach ( $all as $n ) {
			if ( ! $n->parentNode ) {
				continue;
			}
			$tag = strtolower( $n->localName );
			if ( ! in_array( $tag, $ok_tags, true ) && ! in_array( $tag, $bad, true ) ) { // Erlaubt-Liste, Unbekanntes fliegt raus
				$bad[] = $tag;
			}
			if ( in_array( $tag, $bad, true ) || ( 'style' === $tag && ! self::css_ok( $n->textContent ) ) ) {
				$n->parentNode->removeChild( $n );
				continue;
			}
			$drop = array();
			foreach ( $n->attributes as $a ) {
				$name = strtolower( $a->localName ); // Präfix egal (x:href)
				$val  = preg_replace( '/[\x00-\x20]+/', '', (string) $a->nodeValue ); // Tabs/Umbrüche raus
				if ( 0 === strpos( $name, 'on' ) ) {
					$drop[] = $a->nodeName;
				} elseif ( in_array( $name, array( 'href' ), true ) && ! preg_match( '/^(#|data:image\/(png|jpeg|gif|webp);base64,)/i', $val ) ) {
					$drop[] = $a->nodeName;
				} elseif ( 'style' === $name && ! self::css_ok( $val ) ) {
					$drop[] = $a->nodeName;
				} elseif ( preg_match( '/(javascript:|vbscript:|data:text)/i', $val ) ) {
					$drop[] = $a->nodeName;
				}
			}
			foreach ( $drop as $d ) {
				$n->removeAttribute( $d );
			}
		}
		$out = $dom->saveXML( $dom->documentElement );
		return $out ? $out : '';
	}

	// CSS im SVG: keine Imports/Scripte, Links nur auf #Ziele im Bild
	private static function css_ok( string $css ): bool {
		if ( false !== strpos( $css, '\\' ) ) {
			return false; // CSS-Escapes wie u\72l( würden die Prüfung umgehen
		}
		if ( preg_match( '/@import|expression\s*\(|javascript:|behavior\s*:|-moz-binding/i', $css ) ) {
			return false;
		}
		if ( preg_match_all( '/url\s*\(\s*[\'"]?\s*([^\'")\s]*)/i', $css, $m ) ) {
			foreach ( $m[1] as $u ) {
				if ( '#' !== substr( $u, 0, 1 ) && ! preg_match( '/^data:image\/(png|jpeg|gif|webp);base64,/i', $u ) ) {
					return false;
				}
			}
		}
		return true;
	}
}
