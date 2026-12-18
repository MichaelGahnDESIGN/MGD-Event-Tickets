<?php
defined( 'ABSPATH' ) || exit;

// Sichtbarkeit und Bedienung des Messeplans gelten installationsweit.
// Die Einstellungen und Mediendateien bleiben erhalten, wenn der Plan ausgeblendet wird.
class MC_Messeplan_Display {

	public static function enabled(): bool {
		return (bool) MC_DB::setting( 'standplan_enabled', 1 );
	}

	public static function zoom_enabled(): bool {
		return (bool) MC_DB::setting( 'standplan_zoom', 1 );
	}

	public static function init(): void {
		add_action( 'admin_post_mc_messeplan_display', array( __CLASS__, 'save' ) );
		add_filter( 'wp_nav_menu_objects', array( __CLASS__, 'menu' ) );
		add_filter( 'wp_mail', array( __CLASS__, 'mail' ) );
	}

	public static function save(): void {
		if ( ! current_user_can( 'mc_settings' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mc_messeplan_display' );
		$settings = (array) get_option( 'mc_settings', array() );
		$settings['standplan_enabled'] = isset( $_POST['standplan_enabled'] ) && '1' === $_POST['standplan_enabled'] ? 1 : 0;
		$settings['standplan_zoom'] = isset( $_POST['standplan_zoom'] ) && '1' === $_POST['standplan_zoom'] ? 1 : 0;
		update_option( 'mc_settings', $settings, false );
		MC_DB::audit( 'messeplan_display', 'settings', 0 );
		MC_Actions::flash( 'ok', __( 'Messeplan-Einstellungen gespeichert.', 'multichannel' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=mc-messeplan' ) );
		exit;
	}

	// Auch frühere oder fest verlinkte Plan-Dateien und der Anker auf der
	// Location-Seite gehören zum zentralen Schalter. Fremde Webseiten bleiben unberührt.
	public static function is_plan_url( $url ): bool {
		if ( ! is_string( $url ) || '' === trim( $url ) ) {
			return false;
		}
		$url = html_entity_decode( trim( $url ), ENT_QUOTES, 'UTF-8' );
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) ) {
			return false;
		}
		$host = strtolower( (string) ( $parts['host'] ?? '' ) );
		$own = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$project_hosts = array( $own, 'multichannelday.de', 'www.multichannelday.de', 'ki-day.de', 'www.ki-day.de', 'ki.paymentday.de', 'dev.multichannelday.de' );
		if ( '' !== $host && ! in_array( $host, $project_hosts, true ) ) {
			return false;
		}
		$fragment = strtolower( rawurldecode( (string) ( $parts['fragment'] ?? '' ) ) );
		if ( in_array( $fragment, array( 'standplan', 'messeplan', 'stadionplan' ), true ) ) {
			return true;
		}
		$path = rawurldecode( (string) ( $parts['path'] ?? '' ) );
		if ( '' === $path ) {
			return false;
		}
		if ( preg_match( '~(?:messeplan|stadionplan|standplan)[^/]*\.(?:pdf|png|jpe?g|webp|avif)$~i', basename( $path ) ) ) {
			return true;
		}
		// Individuell benannte aktuelle und frühere Dateien werden ebenfalls erkannt.
		$known = array( MC_Standplan::pdf(), MC_Standplan::img() );
		foreach ( MC_Messeplan::history() as $old ) {
			$known[] = (string) ( $old['pdf'] ?? '' );
			$known[] = (string) ( $old['img'] ?? '' );
		}
		foreach ( $known as $file ) {
			$file_path = rawurldecode( (string) wp_parse_url( $file, PHP_URL_PATH ) );
			if ( '' !== $file_path && $path === $file_path ) {
				return true;
			}
			if ( preg_match( '~^(.+)\.(png|jpe?g|webp)$~i', $file_path, $m )
				&& preg_match( '~^' . preg_quote( $m[1], '~' ) . '(?:-\d+x\d+)?(?:\.' . $m[2] . '|-' . $m[2] . '\.(?:avif|webp))$~i', $path ) ) {
				return true;
			}
		}
		return false;
	}

	public static function menu( array $items ): array {
		if ( self::enabled() || is_admin() || is_customize_preview() ) {
			return $items;
		}
		return array_values( array_filter( $items, static function ( $item ) {
			return ! self::is_plan_url( $item->url ?? '' )
				&& ! in_array( 'mc-standplan-link', (array) ( $item->classes ?? array() ), true );
		} ) );
	}

	// Bewahrt Divi-HTML, Inhalt und Attribute außerhalb eindeutig erkannter
	// Messeplan-Elemente. Das Hidden-Attribut verhindert deren Anzeige auch ohne JS.
	public static function hide_html( string $html ): string {
		if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $html;
		}
		// In der Anreise-Karte ist die Aussteller-CTA unabhängig vom Plan.
		$html = preg_replace_callback( '~(<h[1-6]\b[^>]*>)\s*Messeplan\s*/\s*Aussteller\s*(</h[1-6]>)~i', static function ( $m ) {
			return $m[1] . esc_html__( 'Aussteller', 'multichannel' ) . $m[2];
		}, $html ) ?? $html;
		$p = new WP_HTML_Tag_Processor( $html );
		while ( $p->next_tag() ) {
			$id = strtolower( (string) $p->get_attribute( 'id' ) );
			$hide = in_array( $id, array( 'messeplan', 'standplan', 'stadionplan' ), true )
				|| $p->has_class( 'mc-standplan-link' ) || $p->has_class( 'mc-sp-hinweis' )
				|| $p->has_class( 'mc-messeplan' );
			if ( ! $hide && in_array( $p->get_tag(), array( 'A', 'IMG', 'SOURCE', 'IFRAME' ), true ) ) {
				foreach ( array( 'href', 'src', 'data-src', 'poster', 'srcset', 'data-srcset' ) as $attr ) {
					$value = $p->get_attribute( $attr );
					if ( ! is_string( $value ) ) {
						continue;
					}
					foreach ( preg_split( '/\s*,\s*/', $value ) as $candidate ) {
						$first = preg_split( '/\s+/', trim( $candidate ) )[0];
						if ( self::is_plan_url( $first ) ) {
							$hide = true;
							break 2;
						}
					}
				}
			}
			if ( $hide ) {
				$p->set_attribute( 'data-mc-plan-hidden', '1' );
				$p->set_attribute( 'hidden', true );
				$p->set_attribute( 'aria-hidden', 'true' );
			}
		}
		return $p->get_updated_html();
	}

	// Neue HTML- und Textmails enthalten bei deaktiviertem Messeplan keine
	// Plan-Links. Absätze, die ausschließlich den Plan verlinken, entfallen ganz.
	public static function mail( array $atts ): array {
		if ( self::enabled() || ! is_string( $atts['message'] ?? null ) ) {
			return $atts;
		}
		$atts['message'] = self::hide_mail( $atts['message'] );
		return $atts;
	}

	public static function hide_mail( string $message ): string {
		$anchor = '~<a\b[^>]*\bhref\s*=\s*(["\'])(.*?)\1[^>]*>.*?</a>~is';
		$message = preg_replace_callback( '~<p\b[^>]*>.*?</p>~is', static function ( $m ) use ( $anchor ) {
			preg_match_all( $anchor, $m[0], $links, PREG_SET_ORDER );
			if ( $links && preg_match( '~(?:Messeplan|Stadionplan|Standplan)~i', strip_tags( $m[0] ) ) ) {
				foreach ( $links as $link ) {
					if ( ! self::is_plan_url( $link[2] ) ) {
						return $m[0];
					}
				}
				return '';
			}
			return $m[0];
		}, $message ) ?? $message;
		$message = preg_replace_callback( $anchor, static function ( $m ) {
			return self::is_plan_url( $m[2] ) ? '' : $m[0];
		}, $message ) ?? $message;
		return preg_replace_callback( '~https?://[^\s<>"\']+~i', static function ( $m ) {
			return self::is_plan_url( $m[0] ) ? '' : $m[0];
		}, $message ) ?? $message;
	}
}
