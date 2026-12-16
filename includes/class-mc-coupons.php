<?php
defined( 'ABSPATH' ) || exit;

// Rabatt-Codes über WC-Gutscheine - anlegen, ändern, löschen, Rabatt-Link, versenden
class MC_Coupons {

	public static function init(): void {
		add_action( 'wp_loaded', array( __CLASS__, 'catch_link' ), 20 );
		add_action( 'woocommerce_add_to_cart', array( __CLASS__, 'apply_pending' ), 20 );
		add_action( 'template_redirect', array( __CLASS__, 'apply_pending' ), 20 );
		add_filter( 'woocommerce_coupon_is_valid', array( __CLASS__, 'check_start' ), 10, 2 ); // Startzeit "Gültig ab"
	}

	// Gültig ab: vor der Startzeit lässt WooCommerce den Code nicht zu
	public static function check_start( $valid, $coupon ) {
		$from = (int) get_post_meta( $coupon->get_id(), '_mc_valid_from', true );
		if ( $from && time() < $from ) {
			/* translators: %s: Datum und Uhrzeit */
			throw new Exception( sprintf( __( 'Dieser Rabatt-Code gilt erst ab %s Uhr.', 'multichannel' ), wp_date( 'd.m.Y H:i', $from ) ), 100 ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		return $valid;
	}

	// Datum (Y-m-d) + optionale Uhrzeit (H:i) > Zeitstempel in Seitenzeit, 0 wenn kein Datum. $leer = Uhrzeit wenn keine angegeben
	public static function stamp( string $date, string $time, string $leer ): int {
		$date = trim( $date );
		$time = trim( $time );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			return 0;
		}
		$t = preg_match( '/^([01]?\d|2[0-3]):[0-5]\d$/', $time ) ? $time . ':00' : $leer;
		try {
			return (int) ( new DateTimeImmutable( $date . ' ' . $t, wp_timezone() ) )->getTimestamp();
		} catch ( Exception $e ) {
			return 0;
		}
	}

	// Rabatt-Arten
	public static function kinds(): array {
		return array(
			'percent'    => __( 'Prozent (%)', 'multichannel' ),
			'fixed_cart' => __( 'Festbetrag auf den Warenkorb (€, netto)', 'multichannel' ),
		);
	}

	public static function random_code(): string {
		return strtoupper( wp_generate_password( 8, false ) );
	}

	public static function link( string $code ): string {
		return add_query_arg( 'mc_code', rawurlencode( $code ), home_url( '/' ) );
	}

	// Liste ohne Papierkorb
	public static function all(): array {
		$ids = get_posts( array( 'post_type' => 'shop_coupon', 'post_status' => array( 'publish', 'draft', 'pending', 'private' ), 'numberposts' => 500, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids' ) );
		$out = array();
		foreach ( $ids as $id ) {
			$c = new WC_Coupon( (int) $id );
			$exp_ts  = $c->get_date_expires() ? (int) $c->get_date_expires()->getTimestamp() : 0;
			$from_ts = (int) get_post_meta( (int) $id, '_mc_valid_from', true );
			$out[] = array(
				'id'      => (int) $id,
				'code'    => $c->get_code(),
				'kind'    => $c->get_discount_type(),
				'amount'  => (float) $c->get_amount(),
				'expires' => $exp_ts ? wp_date( 'Y-m-d', $exp_ts ) : '',
				'expires_time' => ( $exp_ts && '23:59:59' !== wp_date( 'H:i:s', $exp_ts ) ) ? wp_date( 'H:i', $exp_ts ) : '',
				'expires_ts' => $exp_ts,
				'from'    => $from_ts ? wp_date( 'Y-m-d', $from_ts ) : '',
				'from_time' => ( $from_ts && '00:00:00' !== wp_date( 'H:i:s', $from_ts ) ) ? wp_date( 'H:i', $from_ts ) : '',
				'from_ts' => $from_ts,
				'used'    => (int) $c->get_usage_count(),
				'limit'   => (int) $c->get_usage_limit(),
				'limit_u' => (int) $c->get_usage_limit_per_user(),
				'products' => array_map( 'intval', $c->get_product_ids() ),
				'emails'  => (array) $c->get_email_restrictions(),
				'note'    => $c->get_description(),
				'status'  => get_post_status( (int) $id ),
				'sends'   => (array) get_post_meta( (int) $id, '_mc_sends', true ),
			);
		}
		return $out;
	}

	public static function get( int $id ): ?array {
		foreach ( self::all() as $c ) {
			if ( $c['id'] === $id ) {
				return $c;
			}
		}
		return null;
	}

	public static function describe( array $c ): string {
		return 'fixed_cart' === $c['kind'] ? number_format_i18n( $c['amount'], 2 ) . ' € netto' : rtrim( rtrim( number_format( $c['amount'], 2, ',', '' ), '0' ), ',' ) . ' %';
	}

	// Anlegen/Ändern ($in = Formular). Rückgabe ID oder WP_Error
	public static function save( array $in, int $id = 0 ) {
		$code = strtoupper( preg_replace( '/[^A-Za-z0-9_-]/', '', (string) ( $in['code'] ?? '' ) ) );
		if ( strlen( $code ) < 3 ) {
			return new WP_Error( 'mc_cp', __( 'Der Code braucht mindestens 3 Zeichen (Buchstaben, Zahlen, - und _).', 'multichannel' ) );
		}
		$dup = wc_get_coupon_id_by_code( $code, $id );
		if ( $dup ) {
			return new WP_Error( 'mc_cp', __( 'Diesen Code gibt es schon.', 'multichannel' ) );
		}
		$kind   = isset( self::kinds()[ $in['kind'] ?? '' ] ) ? (string) $in['kind'] : 'percent';
		$amount = (float) str_replace( ',', '.', (string) ( $in['amount'] ?? '0' ) );
		if ( $amount <= 0 || ( 'percent' === $kind && $amount > 100 ) ) {
			return new WP_Error( 'mc_cp', __( 'Bitte einen gültigen Rabattwert eintragen (Prozent 1 bis 100).', 'multichannel' ) );
		}
		// Ablauf: nur Datum = bis einschließlich 23:59:59, mit Uhrzeit = bis dahin. Start: nur Datum = ab 00:00
		$exp_ts  = self::stamp( (string) ( $in['expires'] ?? '' ), (string) ( $in['expires_time'] ?? '' ), '23:59:59' );
		$from_ts = self::stamp( (string) ( $in['from'] ?? '' ), (string) ( $in['from_time'] ?? '' ), '00:00:00' );
		if ( $exp_ts && $from_ts && $from_ts >= $exp_ts ) {
			return new WP_Error( 'mc_cp', __( 'Der Start muss vor dem Ablauf liegen.', 'multichannel' ) );
		}
		$c     = new WC_Coupon( $id );
		$c->set_code( $code );
		$c->set_discount_type( $kind );
		$c->set_amount( (string) $amount );
		$c->set_date_expires( $exp_ts ? $exp_ts : null );
		$c->set_usage_limit( max( 0, (int) ( $in['limit'] ?? 0 ) ) );
		$c->set_usage_limit_per_user( max( 0, (int) ( $in['limit_u'] ?? 0 ) ) );
		$c->set_product_ids( array_values( array_filter( array_map( 'absint', (array) ( $in['products'] ?? array() ) ) ) ) );
		$mails = array();
		foreach ( preg_split( '/[\s,;]+/', (string) ( $in['emails'] ?? '' ) ) as $m ) {
			$m = sanitize_email( $m );
			if ( is_email( $m ) ) {
				$mails[] = strtolower( $m );
			}
		}
		$c->set_email_restrictions( $mails );
		$c->set_description( sanitize_text_field( $in['note'] ?? '' ) );
		$c->set_status( 'draft' === ( $in['status'] ?? '' ) ? 'draft' : 'publish' );
		$new = $c->save();
		if ( $from_ts ) {
			update_post_meta( $new, '_mc_valid_from', $from_ts );
		} else {
			delete_post_meta( $new, '_mc_valid_from' );
		}
		if ( ! $id ) {
			update_post_meta( $new, '_mc_created_by', get_current_user_id() );
		}
		MC_DB::audit( $id ? 'coupon_update' : 'coupon_create', 'coupon', (int) $new );
		return (int) $new;
	}

	// Kopie als Entwurf: gleiche Einstellungen, neuer Code, Nutzung bei 0. Rückgabe neue ID oder WP_Error
	public static function duplicate( int $id ) {
		$c = self::get( $id );
		if ( ! $c ) {
			return new WP_Error( 'mc_cp', __( 'Code nicht gefunden.', 'multichannel' ) );
		}
		$code = self::random_code();
		for ( $i = 0; $i < 10 && wc_get_coupon_id_by_code( $code ); $i++ ) {
			$code = self::random_code();
		}
		$note = trim( $c['note'] . ' (Kopie von ' . $c['code'] . ')' );
		$new  = self::save( array(
			'code'    => $code,
			'kind'    => $c['kind'],
			'amount'  => (string) $c['amount'],
			'expires' => $c['expires'],
			'expires_time' => $c['expires_time'],
			'from'    => $c['from'],
			'from_time' => $c['from_time'],
			'limit'   => $c['limit'],
			'limit_u' => $c['limit_u'],
			'products' => $c['products'],
			'emails'  => implode( ',', $c['emails'] ),
			'note'    => $note,
			'status'  => 'draft',
		) );
		if ( ! is_wp_error( $new ) ) {
			MC_DB::audit( 'coupon_duplicate', 'coupon', (int) $new );
		}
		return $new;
	}

	public static function delete( int $id ): void {
		wp_trash_post( $id );
		MC_DB::audit( 'coupon_trash', 'coupon', $id );
	}

	// ---- Rabatt-Link /?mc_code=CODE
	public static function catch_link(): void {
		// phpcs:ignore WordPress.Security.NonceVerification -- öffentlicher Link, nur lesend/Warenkorb
		if ( empty( $_GET['mc_code'] ) || is_admin() || ! function_exists( 'WC' ) ) {
			return;
		}
		$code = strtoupper( preg_replace( '/[^A-Za-z0-9_-]/', '', sanitize_text_field( wp_unslash( $_GET['mc_code'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( '' !== $code && wc_get_coupon_id_by_code( $code ) ) {
			if ( null === WC()->session ) {
				WC()->initialize_session();
			}
			WC()->session->set_customer_session_cookie( true );
			WC()->session->set( 'mc_pending_code', $code );
		}
		$target = (string) MC_DB::setting( 'code_link_target', '/tickets/' );
		wp_safe_redirect( home_url( $target ) );
		exit;
	}

	// Code aus dem Link in den Warenkorb
	public static function apply_pending(): void {
		if ( ! function_exists( 'WC' ) || ! WC()->session || ! WC()->cart ) {
			return;
		}
		$code = (string) WC()->session->get( 'mc_pending_code' );
		if ( '' === $code || WC()->cart->is_empty() ) {
			return;
		}
		if ( ! WC()->cart->has_discount( $code ) ) {
			WC()->cart->apply_coupon( $code );
		}
		WC()->session->set( 'mc_pending_code', null );
	}

	// ---- Versand
	public static function render_text( string $tpl, array $c, string $sender ): string {
		return strtr(
			$tpl,
			array(
				'{code}'     => $c['code'],
				'{link}'     => self::link( $c['code'] ),
				'{rabatt}'   => self::describe( $c ),
				'{gueltig}'  => $c['expires'] ? wp_date( 'd.m.Y', strtotime( $c['expires'] ) ) . ( $c['expires_time'] ? ' ' . $c['expires_time'] . ' Uhr' : '' ) : __( 'unbefristet', 'multichannel' ),
				'{event}'    => MC_Event::name(),
				'{absender}' => $sender,
			)
		);
	}

	public static function default_mail(): array {
		$d = MC_Mail_Templates::get( 'coupon_default' ); // bearbeitbar unter E-Mails > Texte
		$d['body'] = MC_Mail_Rich::is_rich( $d['body'] ) ? MC_Mail_Rich::to_plain( $d['body'] ) : $d['body']; // Versandformular ist ein Textfeld
		return $d;
	}

	// Mail an Empfänger, $unique = pro Person eigener Einmal-Code aus der Vorlage
	public static function send( int $id, array $emails, string $subject, string $body, bool $unique, bool $restrict ): array {
		$tpl = self::get( $id );
		if ( ! $tpl ) {
			return array( 0, 0 );
		}
		// Tagesbremse pro Nutzer (500 Mails/Tag, per Filter änderbar)
		$limit  = (int) apply_filters( 'mc_coupon_mail_daily_limit', 500 );
		$key    = 'mc_cpm_' . get_current_user_id() . '_' . wp_date( 'Ymd' );
		$used   = (int) get_transient( $key );
		$room   = max( 0, $limit - $used );
		$emails = array_slice( array_values( array_unique( $emails ) ), 0, min( 100, $room ) );
		if ( empty( $emails ) ) {
			MC_DB::audit( 'coupon_send_blocked', 'coupon', $id, 'Tageslimit ' . $limit );
			return array( 0, 0 );
		}
		$sender = wp_get_current_user()->display_name;
		$from   = (string) MC_DB::setting( 'mail_from_name', '' );
		$hdr    = array( 'Content-Type: text/plain; charset=UTF-8' );
		if ( '' !== $from ) {
			$hdr[] = 'From: ' . wp_specialchars_decode( $from ) . ' <' . sanitize_email( (string) get_option( 'woocommerce_email_from_address', get_option( 'admin_email' ) ) ) . '>';
		}
		$sent = 0;
		$fail = 0;
		$log  = array();
		foreach ( $emails as $mail ) {
			$c = $tpl;
			if ( $unique ) {
				$new = self::save(
					array(
						'code' => $tpl['code'] . '-' . strtoupper( wp_generate_password( 5, false ) ), 'kind' => $tpl['kind'], 'amount' => $tpl['amount'], 'expires' => $tpl['expires'], 'expires_time' => $tpl['expires_time'], 'from' => $tpl['from'], 'from_time' => $tpl['from_time'],
						'limit' => 1, 'limit_u' => 1, 'products' => $tpl['products'], 'emails' => $mail, 'note' => 'Einzelcode aus ' . $tpl['code'], 'status' => 'publish',
					)
				);
				if ( is_wp_error( $new ) ) {
					++$fail;
					continue;
				}
				$c = self::get( (int) $new ) ?? $tpl;
			} elseif ( $restrict ) {
				$cc = new WC_Coupon( $id );
				$cc->set_email_restrictions( array_values( array_unique( array_merge( (array) $cc->get_email_restrictions(), array( $mail ) ) ) ) );
				$cc->save();
			}
			$ok = wp_mail( $mail, self::render_text( $subject, $c, $sender ), self::render_text( $body, $c, $sender ), $hdr );
			$ok ? ++$sent : ++$fail;
			if ( $ok ) {
				$log[] = substr( $mail, 0, 1 ) . '***' . substr( $mail, (int) strpos( $mail, '@' ) );
			}
		}
		$prev   = (array) get_post_meta( $id, '_mc_sends', true );
		$prev[] = array( wp_date( 'Y-m-d H:i' ), $sender, $sent, implode( ', ', array_slice( $log, 0, 5 ) ) );
		update_post_meta( $id, '_mc_sends', array_slice( $prev, -30 ) );
		set_transient( $key, $used + $sent, DAY_IN_SECONDS );
		MC_DB::audit( 'coupon_send', 'coupon', $id, $sent . ' gesendet, ' . $fail . ' fehlgeschlagen' );
		return array( $sent, $fail );
	}
}
