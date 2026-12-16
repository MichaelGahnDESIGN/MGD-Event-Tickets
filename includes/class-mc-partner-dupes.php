<?php
defined( 'ABSPATH' ) || exit;

// Warnung im Backend: Gibt es Sponsoren/Aussteller doppelt? (gleicher Name oder gleiche Website)
class MC_Partner_Dupes {

	const OK = 'mc_dupes_ok'; // Gruppen (Nummern mit - verbunden), die Absicht sind

	public static function init(): void {
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'admin_post_mc_dupe_ok', array( __CLASS__, 'ok' ) );
	}

	// Name vergleichbar machen: klein, ohne Rechtsform, ohne Sonderzeichen
	private static function name_key( string $n ): string {
		$n = strtolower( remove_accents( $n ) );
		$n = preg_replace( '/\b(gmbh|mbh|ag|ug|kg|ohg|gbr|e\.?\s?k\.?|co|se|inc|ltd|llc|haftungsbeschraenkt)\b/', ' ', $n );
		return (string) preg_replace( '/[^a-z0-9]+/', '', (string) $n );
	}

	private static function host_key( string $u ): string {
		$h = strtolower( (string) wp_parse_url( $u, PHP_URL_HOST ) );
		return (string) preg_replace( '/^www\./', '', $h );
	}

	// Gruppen mit 2+ Einträgen: array( array( 'grund' => ..., 'rows' => array(...) ), ... )
	public static function groups(): array {
		global $wpdb;
		$rows = (array) $wpdb->get_results( 'SELECT id, name, kind, url, visible, company_id FROM ' . MC_DB::t( 'partners' ) . ' ORDER BY id ASC', ARRAY_A ); // phpcs:ignore WordPress.DB
		$by   = array( 'Name' => array(), 'Website' => array() );
		foreach ( $rows as $r ) {
			$nk = self::name_key( (string) $r['name'] );
			if ( strlen( $nk ) >= 3 ) {
				$by['Name'][ $r['kind'] . '|' . $nk ][] = $r; // nur gleiche Art vergleichen (Sponsor und Aussteller darf dieselbe Firma sein)
			}
			$hk = self::host_key( (string) $r['url'] );
			if ( '' !== $hk ) {
				$by['Website'][ $r['kind'] . '|' . $hk ][] = $r;
			}
		}
		$out  = array();
		$seen = array();
		foreach ( $by as $why => $groups ) {
			foreach ( $groups as $g ) {
				if ( count( $g ) < 2 ) {
					continue;
				}
				$ids = array_map( 'intval', array_column( $g, 'id' ) );
				sort( $ids );
				$k = implode( '-', $ids );
				$cids = array_unique( array_map( 'intval', array_column( $g, 'company_id' ) ) );
				if ( 1 === count( $cids ) && $cids[0] > 0 ) {
					continue; // sind als eine Firma verbunden
				}
				if ( in_array( $k, (array) get_option( self::OK, array() ), true ) ) {
					continue; // vom Team als Absicht markiert
				}
				if ( isset( $seen[ $k ] ) ) {
					continue; // gleiche Einträge schon wegen Name gemeldet
				}
				$seen[ $k ] = 1;
				$out[]      = array( 'grund' => 'Name' === $why ? 'gleicher Name' : 'gleiche Website', 'rows' => $g );
			}
		}
		return $out;
	}

	public static function notice(): void {
		$pg = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! in_array( $pg, array( 'multichannel', 'mc-partner', 'mc-profile-ex' ), true ) || ! current_user_can( 'mc_manage_partners' ) ) {
			return;
		}
		$g = self::groups();
		if ( ! $g ) {
			return;
		}
		$li = '';
		foreach ( $g as $grp ) {
			$parts = array();
			foreach ( $grp['rows'] as $r ) {
				$parts[] = '<a href="' . esc_url( admin_url( 'admin.php?page=mc-partner&edit=' . (int) $r['id'] ) ) . '">' . esc_html( (string) $r['name'] ) . ' (Nr. ' . (int) $r['id'] . ')</a>';
			}
			$key = implode( '-', array_map( 'intval', array_column( $grp['rows'], 'id' ) ) );
			$ok  = wp_nonce_url( admin_url( 'admin-post.php?action=mc_dupe_ok&g=' . $key ), 'mc_dupe_ok' );
			$li .= '<li>' . implode( ' &nbsp;·&nbsp; ', $parts ) . ' – <em>' . esc_html( $grp['grund'] ) . '</em> &nbsp;<a class="button button-small" href="' . esc_url( $ok ) . '">' . esc_html__( 'Ist Absicht', 'multichannel' ) . '</a></li>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '<div class="notice notice-warning"><p><strong>' . esc_html( sprintf( /* translators: %d: Anzahl */ _n( '%d mögliche Doppelung in „Sponsoren & Aussteller“.', '%d mögliche Doppelungen in „Sponsoren & Aussteller“.', count( $g ), 'multichannel' ), count( $g ) ) ) . '</strong> ' . esc_html__( 'Bitte kurz ansehen und den überzähligen Eintrag löschen (verglichen wird nur innerhalb derselben Art).', 'multichannel' ) . '</p><ul style="margin:0 0 8px 18px;list-style:disc">' . $li . '</ul></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	// "Ist Absicht": diese Gruppe nicht mehr melden
	public static function ok(): void {
		if ( ! current_user_can( 'mc_manage_partners' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mc_dupe_ok' );
		$g = isset( $_GET['g'] ) ? preg_replace( '/[^0-9-]/', '', (string) wp_unslash( $_GET['g'] ) ) : '';
		if ( '' !== $g ) {
			$all   = (array) get_option( self::OK, array() );
			$all[] = $g;
			update_option( self::OK, array_values( array_unique( $all ) ), false );
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=mc-partner' ) );
		exit;
	}
}
