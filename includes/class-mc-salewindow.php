<?php
defined( 'ABSPATH' ) || exit;

// Verkaufszeit Tickets (WC-Produkte) - von/bis mit Datum + Uhrzeit. Außerhalb: Produkt weg im Shop, 404, nicht kaufbar. Ohne Zeit: immer da
class MC_Sale_Window {

	const FROM = '_mc_sale_from';
	const TO   = '_mc_sale_to';
	const FMT  = 'Y-m-d\TH:i';

	// Spalten in der Produktliste meist nervig > unter "Ansicht anpassen" wieder einschaltbar
	public static function hidden_cols( array $hidden, $screen ): array {
		if ( is_object( $screen ) && 'edit-product' === $screen->id ) {
			$hidden = array_merge( $hidden, array( 'global_unique_id', 'product_tag', 'taxonomy-product_brand', 'rank_math_title', 'rank_math_description' ) );
		}
		return $hidden;
	}

	// SEO-Spalte (Rank Math) feste Breite, sonst bricht der Text Buchstabe für Buchstabe um
	public static function list_css(): void {
		$s = get_current_screen();
		if ( ! $s || 'edit-product' !== $s->id ) {
			return;
		}
		echo '<style>.post-type-product .wp-list-table{table-layout:auto}.post-type-product .wp-list-table .column-rank_math_seo_details{width:190px;min-width:190px;word-break:normal;overflow-wrap:normal}.post-type-product .wp-list-table .column-name{min-width:200px}.post-type-product .wp-list-table .column-mc_sale{min-width:130px}</style>';
	}

	public static function init(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		// Felder im Produkt
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'fields' ) );
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save' ) );
		// Spalte in der Produktliste
		add_filter( 'manage_edit-product_columns', array( __CLASS__, 'col_head' ), 20 );
		add_action( 'manage_product_posts_custom_column', array( __CLASS__, 'col_body' ), 10, 2 );
		// Produktliste aufräumen (Spalten aus, SEO-Spalte nicht zerquetschen)
		add_filter( 'default_hidden_columns', array( __CLASS__, 'hidden_cols' ), 10, 2 );
		add_action( 'admin_head-edit.php', array( __CLASS__, 'list_css' ) );
		// Shop-Anzeige
		add_filter( 'woocommerce_product_is_visible', array( __CLASS__, 'visible' ), 20, 2 );
		add_filter( 'woocommerce_is_purchasable', array( __CLASS__, 'purchasable' ), 20, 2 );
		add_action( 'woocommerce_product_query', array( __CLASS__, 'query' ) );
		add_action( 'template_redirect', array( __CLASS__, 'single' ), 5 );
		add_action( 'woocommerce_check_cart_items', array( __CLASS__, 'cart' ), 5 );
		// stündlich Verkaufsstart erkennen + Warteliste anstoßen
		add_action( 'mc_sale_tick', array( __CLASS__, 'tick' ) );
		if ( ! wp_next_scheduled( 'mc_sale_tick' ) ) {
			wp_schedule_event( time() + 60, 'hourly', 'mc_sale_tick' );
		}
	}

	// Wechsel auf "im Verkauf": Wartende benachrichtigen (wenn Tickets frei), Eintrag im Protokoll
	public static function tick(): void {
		$old = (array) get_option( 'mc_sale_state', array() );
		$new = array();
		foreach ( MC_Tickets::product_ids() as $pid ) {
			$new[ $pid ] = self::open( (int) $pid ) ? 1 : 0;
			if ( $new[ $pid ] && isset( $old[ $pid ] ) && ! $old[ $pid ] ) {
				MC_DB::audit( 'sale_start', 'product', (int) $pid );
				if ( class_exists( 'MC_Waitlist' ) && (bool) MC_DB::setting( 'waitlist_auto', 1 ) ) {
					MC_Waitlist::process( (int) $pid, false );
				}
			}
		}
		update_option( 'mc_sale_state', $new, false );
	}

	// Übersicht Tickets mit Verkaufszeit [Name, von, bis, Stand]
	public static function rows(): array {
		$out = array();
		foreach ( MC_Tickets::product_ids() as $pid ) {
			$from = (string) get_post_meta( (int) $pid, self::FROM, true );
			$to   = (string) get_post_meta( (int) $pid, self::TO, true );
			if ( '' === $from && '' === $to ) {
				continue;
			}
			$now = self::now();
			$st  = ( '' !== $from && $now < $from ) ? 'noch nicht' : ( ( '' !== $to && $now > $to ) ? 'vorbei' : 'läuft' );
			$out[] = array( get_the_title( (int) $pid ), '' !== $from ? self::nice( $from ) : 'sofort', '' !== $to ? self::nice( $to ) : 'offen', $st, (int) $pid );
		}
		return $out;
	}

	// Karte Übersicht
	public static function card(): void {
		$rows = self::rows();
		echo '<section class="mc-card"><h2>' . esc_html__( 'Verkaufszeiten der Tickets', 'multichannel' ) . '</h2>';
		if ( ! $rows ) {
			echo '<p class="mc-muted">' . esc_html__( 'Keine Verkaufszeit eingestellt: Alle Tickets sind immer im Shop. Eine Zeit trägst du am Produkt ein (Allgemein, Verkauf von / bis).', 'multichannel' ) . '</p></section>';
			return;
		}
		echo '<div class="mc-table-wrap"><table class="mc-table"><thead><tr><th>' . esc_html__( 'Ticket', 'multichannel' ) . '</th><th>' . esc_html__( 'von', 'multichannel' ) . '</th><th>' . esc_html__( 'bis', 'multichannel' ) . '</th><th>' . esc_html__( 'Stand', 'multichannel' ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$cls = 'läuft' === $r[3] ? 'paid' : ( 'vorbei' === $r[3] ? 'cancelled' : 'new' );
			echo '<tr><td><a href="' . esc_url( get_edit_post_link( $r[4] ) ) . '">' . esc_html( $r[0] ) . '</a></td><td>' . esc_html( $r[1] ) . '</td><td>' . esc_html( $r[2] ) . '</td><td><span class="mc-tag mc-tag-' . esc_attr( $cls ) . '">' . esc_html( $r[3] ) . '</span></td></tr>';
		}
		echo '</tbody></table></div></section>';
	}

	// Team sieht + testet immer
	private static function staff(): bool {
		return current_user_can( 'manage_woocommerce' ) || current_user_can( 'edit_products' );
	}

	private static function now(): string {
		return wp_date( self::FMT );
	}

	// Produkt gerade im Verkauf? (keine Zeit = ja)
	public static function open( int $id ): bool {
		$from = (string) get_post_meta( $id, self::FROM, true );
		$to   = (string) get_post_meta( $id, self::TO, true );
		$now  = self::now();
		if ( '' !== $from && $now < $from ) {
			return false;
		}
		if ( '' !== $to && $now > $to ) {
			return false;
		}
		return true;
	}

	private static function pid( $product ): int {
		if ( ! is_object( $product ) ) {
			return (int) $product;
		}
		return (int) ( $product->get_parent_id() ?: $product->get_id() );
	}

	public static function fields(): void {
		echo '<div class="options_group">';
		echo '<p class="form-field"><strong>' . esc_html__( 'Verkaufszeit (Ticket)', 'multichannel' ) . '</strong></p>';
		woocommerce_wp_text_input(
			array(
				'id'          => self::FROM,
				'label'       => esc_html__( 'Verkauf von', 'multichannel' ),
				'type'        => 'datetime-local',
				'description' => esc_html__( 'Leer = ab sofort.', 'multichannel' ),
				'desc_tip'    => true,
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => self::TO,
				'label'       => esc_html__( 'Verkauf bis', 'multichannel' ),
				'type'        => 'datetime-local',
				'description' => esc_html__( 'Leer = ohne Ende. Beide leer = immer im Shop. Uhrzeit nach Seitenzeit (Einstellungen > Allgemein).', 'multichannel' ),
				'desc_tip'    => true,
			)
		);
		echo '</div>';
	}

	public static function save( $post_id ): void {
		$vals = array();
		foreach ( array( self::FROM, self::TO ) as $key ) {
			$v = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce prüft den Nonce
			$vals[ $key ] = preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $v ) ? $v : '';
		}
		// bis vor von = leerer Zeitraum, dann bis ignorieren
		if ( '' !== $vals[ self::FROM ] && '' !== $vals[ self::TO ] && $vals[ self::TO ] < $vals[ self::FROM ] ) {
			$vals[ self::TO ] = '';
			if ( class_exists( 'WC_Admin_Meta_Boxes' ) ) {
				WC_Admin_Meta_Boxes::add_error( esc_html__( 'Verkauf bis liegt vor Verkauf von. Das Ende wurde nicht gespeichert.', 'multichannel' ) );
			}
		}
		foreach ( $vals as $key => $v ) {
			if ( '' === $v ) {
				delete_post_meta( (int) $post_id, $key );
			} else {
				update_post_meta( (int) $post_id, $key, $v );
			}
		}
	}

	public static function col_head( $cols ) {
		$cols['mc_sale'] = esc_html__( 'Verkaufszeit', 'multichannel' );
		return $cols;
	}

	// Datum schön
	public static function nice( string $v ): string {
		$t = date_create_from_format( self::FMT, $v, wp_timezone() );
		return $t ? wp_date( 'd.m.Y H:i', $t->getTimestamp() ) : '';
	}

	public static function col_body( $col, $id ): void {
		if ( 'mc_sale' !== $col ) {
			return;
		}
		$from = (string) get_post_meta( (int) $id, self::FROM, true );
		$to   = (string) get_post_meta( (int) $id, self::TO, true );
		if ( '' === $from && '' === $to ) {
			echo '<span style="color:#777">immer</span>';
			return;
		}
		$now = self::now();
		if ( '' !== $from && $now < $from ) {
			$st = '<span style="color:#b26a00">noch nicht</span>';
		} elseif ( '' !== $to && $now > $to ) {
			$st = '<span style="color:#b32d2e">vorbei</span>';
		} else {
			$st = '<span style="color:#1a7f37">läuft</span>';
		}
		echo $st . '<br><small>' . esc_html( ( '' !== $from ? self::nice( $from ) : 'sofort' ) . ' bis ' . ( '' !== $to ? self::nice( $to ) : 'offen' ) ) . '</small>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	// Liste + Suche im Shop
	public static function visible( $visible, $id ) {
		if ( ! $visible || self::staff() ) {
			return $visible;
		}
		return self::open( (int) ( wp_get_post_parent_id( (int) $id ) ?: $id ) );
	}

	public static function purchasable( $ok, $product ) {
		if ( ! $ok || self::staff() ) {
			return $ok;
		}
		return self::open( self::pid( $product ) );
	}

	// Shop-Abfrage nur Produkte im Zeitfenster
	public static function query( $q ): void {
		if ( self::staff() ) {
			return;
		}
		$now  = self::now();
		$meta = (array) $q->get( 'meta_query' );
		$meta[] = array(
			'relation' => 'OR',
			array( 'key' => self::FROM, 'compare' => 'NOT EXISTS' ),
			array( 'key' => self::FROM, 'value' => '', 'compare' => '=' ),
			array( 'key' => self::FROM, 'value' => $now, 'compare' => '<=', 'type' => 'CHAR' ),
		);
		$meta[] = array(
			'relation' => 'OR',
			array( 'key' => self::TO, 'compare' => 'NOT EXISTS' ),
			array( 'key' => self::TO, 'value' => '', 'compare' => '=' ),
			array( 'key' => self::TO, 'value' => $now, 'compare' => '>=', 'type' => 'CHAR' ),
		);
		$q->set( 'meta_query', $meta );
	}

	// direkter Link auf geschlossenes Ticket > 404
	public static function single(): void {
		if ( ! is_singular( 'product' ) || self::staff() ) {
			return;
		}
		if ( ! self::open( (int) get_queried_object_id() ) ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	}

	// Warenkorb: abgelaufene Tickets raus + Hinweis
	public static function cart(): void {
		if ( ! WC()->cart || self::staff() ) {
			return;
		}
		foreach ( WC()->cart->get_cart() as $key => $item ) {
			$id = (int) ( $item['product_id'] ?? 0 );
			if ( $id && ! self::open( $id ) ) {
				WC()->cart->remove_cart_item( $key );
				wc_add_notice(
					sprintf(
						/* translators: %s: Produktname */
						esc_html__( '„%s“ ist aktuell nicht im Verkauf und wurde aus dem Warenkorb entfernt.', 'multichannel' ),
						get_the_title( $id )
					),
					'error'
				);
			}
		}
	}
}
