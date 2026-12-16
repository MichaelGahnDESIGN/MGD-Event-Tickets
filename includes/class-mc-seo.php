<?php
defined( 'ABSPATH' ) || exit;

// SEO Extras für Rank Math: Event-Schema Startseite, Profilseiten (Titel/Text/Bild/robots), Sitemap
class MC_Seo {

	public static function init(): void {
		if ( ! class_exists( 'RankMath' ) ) {
			return;
		}
		add_filter( 'rank_math/json_ld', array( __CLASS__, 'schema' ), 99 );
		add_filter( 'rank_math/frontend/title', array( __CLASS__, 'title' ) );
		add_filter( 'rank_math/frontend/description', array( __CLASS__, 'desc' ) );
		add_filter( 'rank_math/opengraph/facebook/og_title', array( __CLASS__, 'title' ) );
		add_filter( 'rank_math/opengraph/twitter/title', array( __CLASS__, 'title' ) );
		add_filter( 'rank_math/opengraph/facebook/og_description', array( __CLASS__, 'desc' ) );
		add_filter( 'rank_math/opengraph/twitter/description', array( __CLASS__, 'desc' ) );
		add_filter( 'rank_math/opengraph/facebook/image', array( __CLASS__, 'image' ) );
		add_filter( 'rank_math/opengraph/twitter/image', array( __CLASS__, 'image' ) );
		add_filter( 'rank_math/frontend/robots', array( __CLASS__, 'robots' ) );
		add_filter( 'rank_math/sitemap/entry', array( __CLASS__, 'sitemap_entry' ), 10, 3 );
		add_filter( 'rank_math/sitemap/page_content', array( __CLASS__, 'sitemap_profiles' ) );
	}

	// aktuelles Profil (nur auf /speaker/name/ + /aussteller/name/)
	private static function profile(): ?array {
		return is_page( MC_Profile_Roles::PAGE_VIEW ) ? MC_Profile_Public::current() : null;
	}

	public static function title( $t ) {
		$p = self::profile();
		if ( ! $p ) {
			return $t;
		}
		$rolle = MC_Profiles::SPEAKER === $p['kind'] ? 'Speaker' : 'Aussteller';
		return esc_html( $p['name'] . ' - ' . $rolle . ' beim ' . MC_Event::name() );
	}

	public static function desc( $d ) {
		$p = self::profile();
		if ( ! $p ) {
			return $d;
		}
		$text = wp_html_excerpt( (string) $p['text'], 155, '…' );
		return '' !== $text ? $text : $p['name'] . ' beim ' . MC_Event::name_year() . ' im ' . MC_Event::venue() . ' ' . MC_Event::city() . '.';
	}

	// Foto (Speaker) oder Logo (Aussteller) als og:image, sonst bleibt das Seitenbild
	public static function image( $img ) {
		$p = self::profile();
		if ( ! $p ) {
			return $img;
		}
		$id  = MC_Profiles::SPEAKER === $p['kind'] ? (int) $p['photo_id'] : (int) $p['logo_id'];
		$url = $id ? (string) wp_get_attachment_url( $id ) : '';
		return '' !== $url && false === stripos( $url, '.svg' ) ? $url : $img; // SVG geht bei Facebook/LinkedIn nicht
	}

	// Profile: index. Die Platzhalter-Seite ohne Profil: noindex
	public static function robots( $r ) {
		if ( is_page( MC_Profile_Roles::PAGE_VIEW ) ) {
			return self::profile() ? array( 'index' => 'index', 'follow' => 'follow' ) : array( 'noindex' => 'noindex', 'follow' => 'follow' );
		}
		return $r;
	}

	// Platzhalter-Seite profil-ansicht nicht in die Sitemap
	public static function sitemap_entry( $url, $type, $object ) {
		$host = get_page_by_path( MC_Profile_Roles::PAGE_VIEW );
		return $host && isset( $object->ID ) && (int) $object->ID === (int) $host->ID ? false : $url;
	}

	// dafür die echten Profil-Adressen rein
	public static function sitemap_profiles( $xml ) {
		$out = '';
		foreach ( array( MC_Profiles::SPEAKER, MC_Profiles::EXHIBITOR ) as $kind ) {
			foreach ( MC_Profiles::all( $kind, true ) as $p ) {
				if ( MC_Profiles::EXHIBITOR === $kind && 'profile' !== $p['mode'] ) {
					continue;
				}
				$out .= '<url><loc>' . esc_url( MC_Profiles::url( $p ) ) . '</loc></url>' . "\n";
			}
		}
		return $xml . $out;
	}

	// Event-Schema nur auf der Startseite (Datum aus Einstellungen, Uhrzeit 9-18 Uhr)
	public static function schema( $data ) {
		// normale Seiten sind keine Artikel, Rank Math packt sonst Article rein
		if ( is_page() ) {
			foreach ( $data as $k => $n ) {
				if ( is_array( $n ) && isset( $n['@type'] ) && 'Article' === $n['@type'] ) {
					unset( $data[ $k ] );
				}
			}
		}
		if ( ! is_front_page() ) {
			return $data;
		}
		$tag   = MC_Event::date_iso();
		// Zeitzone je nach Datum (Feb = +01:00, Apr = +02:00)
		$von   = ( new DateTimeImmutable( $tag . ' 09:00:00', wp_timezone() ) )->format( 'c' );
		$bis   = ( new DateTimeImmutable( $tag . ' 18:00:00', wp_timezone() ) )->format( 'c' );
		$bild  = (string) get_the_post_thumbnail_url( get_queried_object_id(), 'full' );
		$data['mcdEvent'] = array(
			'@type'               => 'Event',
			'@id'                 => home_url( '/#event' ),
			'name'                => MC_Event::name_year(),
			'description'         => MC_Event::description(),
			'startDate'           => $von,
			'endDate'             => $bis,
			'eventStatus'         => 'https://schema.org/EventScheduled',
			'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
			'url'                 => home_url( '/' ),
			'image'               => '' !== $bild ? array( $bild ) : array(),
			'location'            => array(
				'@type'   => 'Place',
				'name'    => MC_Event::venue(),
				'address' => array(
					'@type'           => 'PostalAddress',
					'streetAddress'   => MC_Event::street(),
					'postalCode'      => MC_Event::zip(),
					'addressLocality' => MC_Event::city(),
					'addressCountry'  => 'DE',
				),
			),
			'organizer'           => array(
				'@type' => 'Organization',
				'name'  => MC_Event::name(),
				'url'   => home_url( '/' ),
			),
		);
		return $data;
	}
}
