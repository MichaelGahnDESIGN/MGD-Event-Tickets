<?php
defined( 'ABSPATH' ) || exit;

/* Programm: Tabellen-Bearbeitung pro Stage, CSV Export + Import */
class MC_Program_IO {

	public static function init(): void {
		add_action( 'admin_post_mc_prog_csv', array( __CLASS__, 'csv' ) );
		add_action( 'admin_post_mc_prog_grid', array( __CLASS__, 'save_grid' ) );
		add_action( 'admin_post_mc_prog_csv_import', array( __CLASS__, 'csv_import' ) );
	}

	private static function guard( string $nonce ): void {
		if ( ! current_user_can( 'mc_manage_program' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $nonce );
	}

	public static function csv_url( int $stage = 0 ): string {
		return wp_nonce_url( add_query_arg( array( 'action' => 'mc_prog_csv', 'stage' => $stage ), admin_url( 'admin-post.php' ) ), 'mc_prog_csv' );
	}

	public static function columns(): array {
		return array( 'Stage', 'Beginn', 'Ende', 'Zeit-Text', 'Titel', 'Sprecher', 'Hinweis', 'Beschreibung', 'Art', 'Status', 'Reihenfolge' );
	}

	// CSV Export
	public static function csv(): void {
		self::guard( 'mc_prog_csv' );
		$stage = isset( $_GET['stage'] ) ? absint( $_GET['stage'] ) : 0;
		$names = wp_list_pluck( MC_Program::stages(), 'name', 'id' );
		MC_DB::audit( 'program_csv', 'program', $stage );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="programm-' . ( $stage && isset( $names[ $stage ] ) ? sanitize_file_name( $names[ $stage ] ) . '-' : '' ) . wp_date( 'Ymd' ) . '.csv"' );
		$o = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $o, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fputcsv( $o, self::columns(), ';', '"', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		foreach ( MC_Program::sessions( $stage ) as $s ) {
			fputcsv( // phpcs:ignore WordPress.WP.AlternativeFunctions
				$o,
				array_map(
					array( 'MC_Export', 'safe' ),
					array(
						$names[ $s['stage_id'] ] ?? '',
						$s['starts_at'] ? substr( $s['starts_at'], 11, 5 ) : '',
						$s['ends_at'] ? substr( $s['ends_at'], 11, 5 ) : '',
						$s['time_label'],
						$s['title'],
						MC_Program::speakers_text( $s ),
						$s['note'],
						$s['description'],
						$s['kind'],
						$s['status'],
						(int) $s['sort_order'],
					)
				),
				';',
				'"',
				''
			);
		}
		fclose( $o ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	// Tabellen-Bearbeitung, alle Zeilen einer Stage auf einmal
	public static function save_grid(): void {
		self::guard( 'mc_prog_grid' );
		$stage = isset( $_POST['stage_id'] ) ? absint( $_POST['stage_id'] ) : 0;
		$rows  = ( isset( $_POST['row'] ) && is_array( $_POST['row'] ) ) ? wp_unslash( $_POST['row'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- wird in save_session() bereinigt
		$saved = 0;
		$gone  = 0;
		foreach ( $rows as $r ) {
			if ( ! is_array( $r ) ) {
				continue;
			}
			$id = absint( $r['id'] ?? 0 );
			if ( ! empty( $r['del'] ) && $id ) {
				$old = MC_Program::session( $id );
				if ( $old && (int) $old['stage_id'] === $stage ) {
					MC_Program::delete_session( $id );
					++$gone;
				}
				continue;
			}
			if ( '' === trim( (string) ( $r['title'] ?? '' ) ) ) {
				continue; // neue Zeile leer, skip
			}
			$keep = $id ? MC_Program::session( $id ) : null;
			if ( $id && ( ! $keep || (int) $keep['stage_id'] !== $stage ) ) {
				continue;
			}
			$r['stage_id']   = $stage;
			$r['speaker_ids'] = $id ? wp_list_pluck( MC_Program::session_speakers( $id ), 'id' ) : array();
			foreach ( array( 'description', 'note', 'time_label' ) as $k ) {
				if ( ! isset( $r[ $k ] ) && $keep ) {
					$r[ $k ] = $keep[ $k ];
				}
			}
			$res = MC_Program::save_session( $r, $id );
			if ( ! is_wp_error( $res ) ) {
				++$saved;
			}
		}
		MC_DB::audit( 'program_grid_save', 'stage', $stage );
		/* translators: 1: gespeichert, 2: gelöscht */
		MC_Actions::flash( 'ok', sprintf( __( '%1$d Zeilen gespeichert, %2$d gelöscht.', 'multichannel' ), $saved, $gone ) );
		wp_safe_redirect( admin_url( 'admin.php?page=mc-programm&mode=grid&stage=' . $stage ) );
		exit;
	}

	// CSV-Import, Spalten wie Export, Trenner ; oder ,
	public static function csv_import(): void {
		self::guard( 'mc_prog_csv_import' );
		$back = admin_url( 'admin.php?page=mc-programm' );
		$file = $_FILES['csv'] ?? null; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		if ( ! $file || ! empty( $file['error'] ) || ! is_uploaded_file( (string) $file['tmp_name'] ) || (int) $file['size'] > 2 * MB_IN_BYTES ) {
			MC_Actions::flash( 'error', __( 'Bitte eine CSV-Datei (bis 2 MB) auswählen.', 'multichannel' ) );
			wp_safe_redirect( $back );
			exit;
		}
		$h = fopen( (string) $file['tmp_name'], 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$first = fgets( $h ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		rewind( $h );
		$sep = ( substr_count( (string) $first, ';' ) >= substr_count( (string) $first, ',' ) ) ? ';' : ',';
		$head = fgetcsv( $h, 0, $sep, '"', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( is_array( $head ) && isset( $head[0] ) ) {
			$head[0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $head[0] );
		}
		$map = array_flip( array_map( 'trim', (array) $head ) );
		if ( ! isset( $map['Stage'], $map['Titel'] ) ) {
			fclose( $h ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			MC_Actions::flash( 'error', __( 'Die Datei braucht mindestens die Spalten „Stage" und „Titel" (am besten erst exportieren und die Datei bearbeiten).', 'multichannel' ) );
			wp_safe_redirect( $back );
			exit;
		}
		$replace = ! empty( $_POST['replace'] );
		$by_name = array();
		foreach ( MC_Program::stages() as $s ) {
			$by_name[ strtolower( $s['name'] ) ] = (int) $s['id'];
		}
		$rows   = array();
		$stages = array();
		while ( ( $r = fgetcsv( $h, 0, $sep, '"', '' ) ) !== false ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
			$get = static function ( string $c ) use ( $r, $map ): string {
				return isset( $map[ $c ] ) ? trim( (string) ( $r[ $map[ $c ] ] ?? '' ) ) : '';
			};
			if ( '' === $get( 'Titel' ) || '' === $get( 'Stage' ) ) {
				continue;
			}
			$rows[]                                 = $get;
			$stages[ strtolower( $get( 'Stage' ) ) ] = $get( 'Stage' );
		}
		fclose( $h ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		// ersetzen: Programmpunkte der Stages aus der Datei vorher löschen
		$ids = array();
		foreach ( $stages as $key => $name ) {
			if ( ! isset( $by_name[ $key ] ) ) {
				$by_name[ $key ] = (int) MC_Program::save_stage( array( 'name' => $name, 'sort_order' => count( $by_name ) + 1 ) );
			} elseif ( $replace ) {
				foreach ( MC_Program::sessions( $by_name[ $key ] ) as $old ) {
					MC_Program::delete_session( (int) $old['id'] );
				}
			}
			$ids[ $key ] = $by_name[ $key ];
		}
		$n = 0;
		foreach ( $rows as $i => $get ) {
			$res = MC_Program::save_session(
				array(
					'stage_id'      => $ids[ strtolower( $get( 'Stage' ) ) ] ?? 0,
					'start'         => $get( 'Beginn' ),
					'end'           => $get( 'Ende' ),
					'time_label'    => $get( 'Zeit-Text' ),
					'title'         => $get( 'Titel' ),
					'speakers_text' => $get( 'Sprecher' ),
					'note'          => $get( 'Hinweis' ),
					'description'   => $get( 'Beschreibung' ),
					'kind'          => 'break' === $get( 'Art' ) ? 'break' : 'talk',
					'status'        => 'draft' === $get( 'Status' ) ? 'draft' : 'live',
					'sort_order'    => '' !== $get( 'Reihenfolge' ) ? (int) $get( 'Reihenfolge' ) : $i,
				)
			);
			if ( ! is_wp_error( $res ) ) {
				++$n;
			}
		}
		MC_DB::audit( $replace ? 'program_csv_import_replace' : 'program_csv_import', 'program', $n );
		/* translators: %d: Anzahl */
		MC_Actions::flash( 'ok', sprintf( __( '%d Programmpunkte aus der CSV übernommen.', 'multichannel' ), $n ) );
		wp_safe_redirect( $back );
		exit;
	}
}
