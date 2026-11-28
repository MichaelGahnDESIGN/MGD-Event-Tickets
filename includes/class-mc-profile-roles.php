<?php
defined( 'ABSPATH' ) || exit;

// Rollen Speaker + Aussteller, Profil-Seiten, Schutz (kein Backend, nicht auffindbar)
class MC_Profile_Roles {

	// Slugs der Seiten
	const PAGE_EDIT = 'mein-profil';
	const PAGE_NEW  = 'profil-anlegen';
	const PAGE_VIEW = 'profil-ansicht';

	public static function init(): void {
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'no_search' ) );
		add_filter( 'wp_sitemaps_posts_query_args', array( __CLASS__, 'no_sitemap' ), 10, 2 );
		add_filter( 'wp_get_nav_menu_items', array( __CLASS__, 'no_menu' ), 10, 3 );
		add_action( 'send_headers', array( __CLASS__, 'headers' ) );
		// Backend-Redirect macht MC_Access (zum Profil), nicht WC (Mein Konto)
		add_filter( 'woocommerce_prevent_admin_access', array( __CLASS__, 'wc_allow' ) );
	}

	public static function wc_allow( $block ) {
		return MC_Profiles::role_of( wp_get_current_user() ) ? false : $block;
	}

	// Rollen anlegen, nur Lese-Recht (kein Backend, keine Medien, keine Beiträge)
	public static function add_roles(): void {
		if ( ! get_role( 'mc_speaker' ) ) {
			add_role( 'mc_speaker', __( 'Speaker', 'multichannel' ), array( 'read' => true ) );
		}
		if ( ! get_role( 'mc_exhibitor' ) ) {
			add_role( 'mc_exhibitor', __( 'Aussteller', 'multichannel' ), array( 'read' => true ) );
		}
	}

	public static function remove_roles(): void {
		remove_role( 'mc_speaker' );
		remove_role( 'mc_exhibitor' );
	}

	// Seiten anlegen falls noch nicht da
	public static function ensure_pages(): void {
		$pages = array(
			self::PAGE_EDIT => array( __( 'Mein Profil', 'multichannel' ), '[mc_profil]' ),
			self::PAGE_NEW  => array( __( 'Profil anlegen', 'multichannel' ), '[mc_profil_anlegen]' ),
			self::PAGE_VIEW => array( __( 'Profil', 'multichannel' ), '[mc_profile_view]' ),
		);
		foreach ( $pages as $slug => $p ) {
			if ( get_page_by_path( $slug ) ) {
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $p[0],
					'post_name'    => $slug,
					'post_content' => $p[1],
				)
			);
			if ( $id && ! is_wp_error( $id ) ) {
				// Rank Math: noindex, nur Profil-Ansicht bleibt indexierbar (zeigt die echten Profile)
				if ( self::PAGE_VIEW !== $slug ) {
					update_post_meta( $id, 'rank_math_robots', array( 'noindex', 'nofollow' ) );
				}
			}
		}
	}

	private static function page_ids(): array {
		$ids = array();
		foreach ( array( self::PAGE_EDIT, self::PAGE_NEW, self::PAGE_VIEW ) as $s ) {
			$p = get_page_by_path( $s );
			if ( $p ) {
				$ids[] = (int) $p->ID;
			}
		}
		return $ids;
	}

	// Seiten noindex
	public static function robots( array $r ): array {
		if ( is_page( array( self::PAGE_EDIT, self::PAGE_NEW ) ) ) {
			$r['noindex']  = true;
			$r['nofollow'] = true;
			unset( $r['index'], $r['follow'] );
		}
		return $r;
	}

	public static function headers(): void {
		if ( ! is_admin() && isset( $_SERVER['REQUEST_URI'] ) && false !== strpos( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), self::PAGE_NEW ) ) {
			header( 'X-Robots-Tag: noindex, nofollow' );
			header( 'Referrer-Policy: no-referrer' );
		}
	}

	// nicht in WP-Suche
	public static function no_search( $q ): void {
		if ( ! is_admin() && $q->is_main_query() && $q->is_search() ) {
			$q->set( 'post__not_in', array_merge( (array) $q->get( 'post__not_in' ), self::page_ids() ) );
		}
	}

	// nicht in Sitemap
	public static function no_sitemap( array $args, string $type ): array {
		if ( 'page' === $type ) {
			$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), self::page_ids() );
		}
		return $args;
	}

	// nie in einem Menü (auch wenn jemand sie dort einträgt)
	public static function no_menu( array $items, $menu, $args ): array {
		if ( is_admin() ) {
			return $items;
		}
		$ids = self::page_ids();
		return array_values(
			array_filter(
				$items,
				static function ( $i ) use ( $ids ) {
					return ! ( 'page' === $i->object && in_array( (int) $i->object_id, $ids, true ) && (int) $i->object_id === (int) ( get_page_by_path( self::PAGE_NEW )->ID ?? 0 ) );
				}
			)
		);
	}
}
