<?php
defined( 'ABSPATH' ) || exit;

// Datenschutz Admin-Aktionen (Auskunft, Anonymisieren, Verzeichnis, Protokoll)
class MC_Privacy_Actions {

	public static function init(): void {
		foreach ( array( 'search', 'export', 'anonymize', 'anonymize_due', 'anonymize_cancelled', 'revoke', 'vvt_save', 'vvt_reset', 'vvt_csv', 'log_csv', 'log_prune' ) as $a ) {
			add_action( 'admin_post_mc_priv_' . $a, array( __CLASS__, $a ) );
		}
	}

	// Recht + Nonce prüfen
	private static function guard( string $nonce ): void {
		if ( ! current_user_can( 'mc_privacy' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $nonce );
	}

	private static function back( string $tab, string $extra = '' ): void {
		wp_safe_redirect( admin_url( 'admin.php?page=mc-datenschutz&tab=' . $tab . $extra ) );
		exit;
	}

	private static function email_in(): string {
		// phpcs:ignore WordPress.Security.NonceVerification -- Nonce wird in guard() geprüft
		$e = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		return is_email( $e ) ? strtolower( $e ) : '';
	}

	// Suche: Mail nur per POST, Ergebnis über kurzen Merker (nicht in der URL)
	public static function search(): void {
		self::guard( 'mc_priv_search' );
		$email = self::email_in();
		set_transient( 'mc_priv_q_' . get_current_user_id(), $email, 10 * MINUTE_IN_SECONDS );
		self::back( 'person' );
	}

	// Auskunft Art. 15 (auch Behörden-Export), JSON oder lesbar
	public static function export(): void {
		self::guard( 'mc_priv_export' );
		$email = self::email_in();
		if ( '' === $email ) {
			wp_die( esc_html__( 'Bitte eine gültige E-Mail eintragen.', 'multichannel' ), '', array( 'back_link' => true ) );
		}
		$auth   = ! empty( $_POST['authority'] );
		$format = ( isset( $_POST['format'] ) && 'html' === $_POST['format'] ) ? 'html' : 'json';
		MC_DB::audit( ( $auth ? 'privacy_export_authority_' : 'privacy_export_' ) . $format, 'person', 0, MC_Privacy::hash( $email ) );
		$d = MC_Privacy::dossier( $email, $auth );
		nocache_headers();
		if ( 'json' === $format ) {
			header( 'Content-Type: application/json; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="auskunft-' . wp_date( 'Ymd-His' ) . '.json"' );
			echo wp_json_encode( $d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput
			exit;
		}
		header( 'Content-Type: text/html; charset=utf-8' );
		echo '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="robots" content="noindex"><title>Auskunft</title><style>body{font-family:Arial,sans-serif;max-width:860px;margin:30px auto;color:#222}h1{font-size:22px}h2{font-size:16px;margin-top:26px;border-bottom:1px solid #ccc}table{border-collapse:collapse;width:100%;font-size:13px}td,th{border:1px solid #ddd;padding:5px 8px;text-align:left;vertical-align:top}@media print{button{display:none}}</style></head><body>';
		echo '<button onclick="window.print()">Drucken</button><h1>' . esc_html( $auth ? 'Datenauskunft (Behördenexport)' : 'Datenauskunft nach Art. 15 DSGVO' ) . '</h1>';
		echo '<p>Verantwortlicher: ' . esc_html( MC_VVT::controller() ) . '<br>Person (E-Mail): ' . esc_html( $d['person_email'] ) . '<br>Erstellt: ' . esc_html( $d['erstellt'] ) . '</p>';
		foreach ( array( 'bestellungen' => 'Bestellungen', 'tickets' => 'Tickets und Teilnehmer', 'check_ins' => 'Check-ins', 'warteliste' => 'Warteliste', 'einwilligungen' => 'Einwilligungen', 'export_protokoll' => 'Protokoll früherer Auskünfte' ) as $k => $label ) {
			if ( empty( $d[ $k ] ) ) {
				continue;
			}
			echo '<h2>' . esc_html( $label ) . '</h2><table><tr>';
			foreach ( array_keys( $d[ $k ][0] ) as $h ) {
				echo '<th>' . esc_html( $h ) . '</th>';
			}
			echo '</tr>';
			foreach ( $d[ $k ] as $row ) {
				echo '<tr>';
				foreach ( $row as $v ) {
					echo '<td>' . esc_html( is_array( $v ) ? implode( '; ', $v ) : (string) $v ) . '</td>';
				}
				echo '</tr>';
			}
			echo '</table>';
		}
		echo '</body></html>';
		exit;
	}

	// alle Teilnehmerdaten dieser Person anonymisieren
	public static function anonymize(): void {
		self::guard( 'mc_priv_anonymize' );
		$email = self::email_in();
		if ( '' === $email || empty( $_POST['confirm'] ) ) {
			MC_Actions::flash( 'error', __( 'Bitte E-Mail eintragen und das Häkchen zur Bestätigung setzen.', 'multichannel' ) );
			self::back( 'person' );
		}
		$res = MC_Privacy::wp_erase( $email );
		MC_Actions::flash( 'ok', $res['items_removed'] ? __( 'Teilnehmerdaten der Person wurden anonymisiert.', 'multichannel' ) : __( 'Es gab nichts zu anonymisieren.', 'multichannel' ) );
		self::back( 'person' );
	}

	// vCard-Widerruf: Kontaktkarte nicht mehr abrufbar
	public static function revoke(): void {
		self::guard( 'mc_priv_revoke' );
		global $wpdb;
		$email = self::email_in();
		if ( '' !== $email ) {
			$wpdb->update( MC_DB::t( 'tickets' ), array( 'qr_mode' => 'none', 'qr_url' => '' ), array( 'attendee_email' => $email ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			MC_Privacy::consent( $email, 'vcard', false );
			MC_DB::audit( 'privacy_vcard_revoke', 'person', 0, MC_Privacy::hash( $email ) );
			MC_Actions::flash( 'ok', __( 'QR-Wunsch zurückgenommen, Kontaktkarte ist nicht mehr abrufbar.', 'multichannel' ) );
		}
		self::back( 'person' );
	}

	// Tickets nach Löschfrist anonymisieren (nur per Klick)
	public static function anonymize_due(): void {
		self::guard( 'mc_priv_anonymize_due' );
		$n = MC_Privacy::anonymize( MC_Privacy::due_tickets() );
		MC_Privacy::daily();
		MC_DB::audit( 'privacy_anonymize_due', 'ticket', $n );
		/* translators: %d: Anzahl */
		MC_Actions::flash( 'ok', sprintf( __( '%d Tickets anonymisiert.', 'multichannel' ), $n ) );
		self::back( 'overview' );
	}

	// stornierte Tickets anonymisieren (nur per Klick)
	public static function anonymize_cancelled(): void {
		self::guard( 'mc_priv_anonymize_cancelled' );
		$n = MC_Privacy::anonymize( MC_Privacy::cancelled_with_data() );
		MC_DB::audit( 'privacy_anonymize_cancelled', 'ticket', $n );
		/* translators: %d: Anzahl */
		MC_Actions::flash( 'ok', sprintf( __( '%d stornierte Tickets anonymisiert.', 'multichannel' ), $n ) );
		self::back( 'overview' );
	}

	public static function vvt_save(): void {
		self::guard( 'mc_priv_vvt_save' );
		MC_VVT::save( isset( $_POST['vvt'] ) && is_array( $_POST['vvt'] ) ? wp_unslash( $_POST['vvt'] ) : array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- wird in save() bereinigt
		MC_DB::audit( 'privacy_vvt_save', 'vvt', 0 );
		MC_Actions::flash( 'ok', __( 'Verzeichnis gespeichert.', 'multichannel' ) );
		self::back( 'vvt' );
	}

	public static function vvt_reset(): void {
		self::guard( 'mc_priv_vvt_reset' );
		delete_option( 'mc_vvt' );
		MC_Actions::flash( 'ok', __( 'Verzeichnis auf den Vorschlag zurückgesetzt.', 'multichannel' ) );
		self::back( 'vvt' );
	}

	public static function vvt_csv(): void {
		self::guard( 'mc_priv_vvt_csv' );
		MC_DB::audit( 'privacy_vvt_csv', 'vvt', 0 );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="verarbeitungsverzeichnis-' . wp_date( 'Ymd' ) . '.csv"' );
		$o = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $o, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fputcsv( $o, array_values( MC_VVT::fields() ), ';', '"', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		foreach ( MC_VVT::get() as $r ) {
			fputcsv( $o, array_map( array( 'MC_Export', 'safe' ), array_values( $r ) ), ';', '"', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		fclose( $o ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	public static function log_csv(): void {
		self::guard( 'mc_priv_log_csv' );
		global $wpdb;
		MC_DB::audit( 'privacy_log_csv', 'log', 0 );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="zugriffsprotokoll-' . wp_date( 'Ymd' ) . '.csv"' );
		$o = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $o, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fputcsv( $o, array( 'Zeit', 'Konto', 'Aktion', 'Objekt', 'Objekt-ID' ), ';', '"', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		foreach ( (array) $wpdb->get_results( 'SELECT a.*, u.display_name FROM ' . MC_DB::t( 'audit_log' ) . " a LEFT JOIN {$wpdb->users} u ON u.ID = a.user_id ORDER BY a.id DESC LIMIT 20000", ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
			fputcsv( $o, array_map( array( 'MC_Export', 'safe' ), array( $r['created_at'], (string) $r['display_name'], $r['action'], $r['object_type'], $r['object_id'] ) ), ';', '"', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		fclose( $o ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	// Protokoll älter als Aufbewahrung (Std 365 Tage) löschen, nur per Klick
	public static function log_prune(): void {
		self::guard( 'mc_priv_log_prune' );
		global $wpdb;
		$cut = gmdate( 'Y-m-d H:i:s', strtotime( '-365 days' ) );
		$n   = (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . MC_DB::t( 'audit_log' ) . ' WHERE created_at < %s', $cut ) ); // phpcs:ignore WordPress.DB
		MC_DB::audit( 'privacy_log_prune', 'log', $n );
		/* translators: %d: Anzahl */
		MC_Actions::flash( 'ok', sprintf( __( '%d alte Protokolleinträge gelöscht.', 'multichannel' ), $n ) );
		self::back( 'log' );
	}
}
