<?php
defined( 'ABSPATH' ) || exit;

/* Export Käufe (WC-Bestellungen) + Teilnehmer als CSV oder JSON */
class MC_Export {

	public static function init(): void {
		add_action( 'admin_post_mc_export', array( __CLASS__, 'run' ) );
	}

	// Link mit Nonce für die Knöpfe, $what: orders | attendees
	// $extra = Filter Ticket-Liste (q, product, state, named) für Teilnehmer-Export
	public static function url( string $what, string $format, array $extra = array() ): string {
		return wp_nonce_url( add_query_arg( array_filter( $extra, static function ( $v ) {
			return '' !== (string) $v;
		} ), admin_url( 'admin-post.php?action=mc_export&what=' . $what . '&format=' . $format ) ), 'mc_export' );
	}

	public static function run(): void {
		if ( ! current_user_can( 'mc_export' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mc_export' );
		$what   = ( isset( $_GET['what'] ) && 'attendees' === $_GET['what'] ) ? 'attendees' : 'orders';
		$format = ( isset( $_GET['format'] ) && 'json' === $_GET['format'] ) ? 'json' : 'csv';
		$flt    = array(
			'q'       => isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '',
			'product' => isset( $_GET['product'] ) ? absint( $_GET['product'] ) : 0,
			'state'   => isset( $_GET['state'] ) ? sanitize_key( wp_unslash( $_GET['state'] ) ) : '',
			'named'   => isset( $_GET['named'] ) && in_array( $_GET['named'], array( '0', '1' ), true ) ? sanitize_key( wp_unslash( $_GET['named'] ) ) : '',
		);
		$rows   = ( 'orders' === $what ) ? self::order_rows() : self::attendee_rows( $flt );
		MC_DB::audit( 'export_' . $what . '_' . $format, 'export', 0 );

		$file = 'multichannel-' . $what . '-' . wp_date( 'Ymd-His' ) . '.' . $format;
		nocache_headers();
		if ( 'json' === $format ) {
			header( 'Content-Type: application/json; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="' . $file . '"' );
			echo wp_json_encode( $rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput
			exit;
		}
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $file . '"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $out, "\xEF\xBB\xBF" ); // BOM für Excel // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! empty( $rows ) ) {
			fputcsv( $out, array_keys( $rows[0] ), ';', '"', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			foreach ( $rows as $r ) {
				fputcsv( $out, array_map( array( __CLASS__, 'safe' ), array_values( $r ) ), ';', '"', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			}
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	private static function eur( $v ): string {
		return number_format( (float) $v, 2, ',', '' );
	}

	// Bestellungen mit Ticket-Produkten, alle Seiten durchblättern
	private static function order_rows(): array {
		$ids  = MC_Tickets::product_ids();
		$out  = array();
		$page = 1;
		do {
			$orders = wc_get_orders(
				array(
					'limit'   => 200,
					'paged'   => $page,
					'orderby' => 'date',
					'order'   => 'ASC',
					'status'  => array_keys( wc_get_order_statuses() ),
					'return'  => 'objects',
				)
			);
			foreach ( $orders as $o ) {
				$lines = array();
				$hit   = false;
				foreach ( $o->get_items() as $item ) {
					$lines[] = $item->get_quantity() . 'x ' . $item->get_name();
					if ( in_array( (int) $item->get_product_id(), $ids, true ) ) {
						$hit = true;
					}
				}
				if ( ! $hit ) {
					continue;
				}
				$out[] = array(
					'Bestellnummer' => $o->get_order_number(),
					'Datum'         => $o->get_date_created() ? $o->get_date_created()->date( 'Y-m-d H:i' ) : '',
					'Status'        => wc_get_order_status_name( $o->get_status() ),
					'Name'          => trim( $o->get_billing_first_name() . ' ' . $o->get_billing_last_name() ),
					'E-Mail'        => $o->get_billing_email(),
					'Firma'         => $o->get_billing_company(),
					'Strasse'       => $o->get_billing_address_1(),
					'PLZ'           => $o->get_billing_postcode(),
					'Ort'           => $o->get_billing_city(),
					'Land'          => $o->get_billing_country(),
					'Netto'         => self::eur( (float) $o->get_total() - (float) $o->get_total_tax() ),
					'Rabatt'        => self::eur( $o->get_total_discount() ),
					'Steuer'        => self::eur( $o->get_total_tax() ),
					'Brutto'        => self::eur( $o->get_total() ),
					'Zahlart'       => $o->get_payment_method_title(),
					'Rabatte'       => implode( ', ', $o->get_coupon_codes() ),
					'Artikel'       => implode( ' | ', $lines ),
				);
			}
			++$page;
		} while ( count( $orders ) === 200 && $page < 100 );
		return $out;
	}

	// Teilnehmer ohne Ticket-Code
	private static function attendee_rows( array $f = array() ): array {
		// mit Filter aus Ticket-Liste (älteste zuerst), sonst alle
		list( $rows ) = MC_Tickets::search( (string) ( $f['q'] ?? '' ), 1, 100000, $f );
		$rows         = array_reverse( $rows );
		$out  = array();
		foreach ( $rows as $r ) {
			$o     = wc_get_order( (int) $r['order_id'] );
			$out[] = array(
				'Ticket-Nr'     => (int) $r['id'],
				'Bestellnummer' => $o ? $o->get_order_number() : (string) $r['order_id'],
				'Produkt'       => get_the_title( (int) $r['product_id'] ),
				'Name'          => $r['attendee_name'],
				'Firma'         => $r['attendee_company'],
				'Verpflegung'   => MC_Tickets::meal_label( (string) ( $r['meal'] ?? '' ) ),
				'E-Mail'        => ! empty( $r['info_ok'] ) ? $r['attendee_email'] : '', // nur mit Haken für Infos
				'Status'        => $r['status'],
				'Check-in'      => (string) $r['checked_in_at'],
			);
		}
		return $out;
	}

	// Excel Formel-Injection verhindern
	public static function safe( $v ): string {
		$v = (string) $v;
		return ( '' !== $v && in_array( $v[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) ? "'" . $v : $v;
	}
}
