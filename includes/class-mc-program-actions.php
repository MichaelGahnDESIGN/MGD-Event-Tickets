<?php
defined( 'ABSPATH' ) || exit;

// Programm Admin-Aktionen + Import Vorlage (Programm 2026)
class MC_Program_Actions {

	public static function init(): void {
		foreach ( array( 'save_stage', 'delete_stage', 'save_session', 'copy_session', 'delete_session', 'confirm_session', 'save_speaker', 'delete_speaker', 'import' ) as $a ) {
			add_action( 'admin_post_mc_prog_' . $a, array( __CLASS__, $a ) );
		}
	}

	private static function guard( string $nonce ): void {
		if ( ! current_user_can( 'mc_manage_program' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $nonce );
	}

	private static function back( string $args = '' ): void {
		wp_safe_redirect( admin_url( 'admin.php?page=mc-programm' . $args ) );
		exit;
	}

	private static function done( $res, string $ok, string $fail_args ): void {
		if ( is_wp_error( $res ) ) {
			MC_Actions::flash( 'error', $res->get_error_message() );
			self::back( $fail_args );
		}
		MC_Actions::flash( 'ok', $ok );
	}

	public static function save_stage(): void {
		self::guard( 'mc_prog_save_stage' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		self::done( MC_Program::save_stage( wp_unslash( $_POST ), $id ), __( 'Stage gespeichert.', 'multichannel' ), '&tab=stages&edit=' . ( $id ? $id : 'new' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		self::back( '&tab=stages' );
	}

	public static function delete_stage(): void {
		self::guard( 'mc_prog_delete_stage' );
		self::done( MC_Program::delete_stage( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 ), __( 'Stage gelöscht.', 'multichannel' ), '&tab=stages' );
		self::back( '&tab=stages' );
	}

	public static function save_session(): void {
		self::guard( 'mc_prog_save_session' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$st = isset( $_POST['stage_id'] ) ? absint( $_POST['stage_id'] ) : 0;
		self::done( MC_Program::save_session( wp_unslash( $_POST ), $id ), __( 'Programmpunkt gespeichert.', 'multichannel' ), '&edit=' . ( $id ? $id : 'new' ) . '&stage=' . $st ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		self::back( '&stage=' . $st );
	}

	// Vorschlag eines Speakers bestätigen: Programmpunkt wird sichtbar (Stage und Zeit vorher im Bearbeiten setzen)
	public static function confirm_session(): void {
		self::guard( 'mc_prog_confirm_session' );
		global $wpdb;
		$s = MC_Program::session( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 );
		if ( ! $s ) {
			MC_Actions::flash( 'error', __( 'Programmpunkt nicht gefunden.', 'multichannel' ) );
			self::back();
		}
		if ( ! (int) $s['stage_id'] ) {
			MC_Actions::flash( 'error', __( 'Bitte zuerst eine Stage wählen (Bearbeiten).', 'multichannel' ) );
			self::back( '&edit=' . (int) $s['id'] );
		}
		$wpdb->update( MC_DB::t( 'sessions' ), array( 'status' => 'live' ), array( 'id' => (int) $s['id'] ) ); // phpcs:ignore WordPress.DB
		MC_Profile_Session::push_to_profile( (int) $s['id'] ); // Stage + Zeit ins Speaker-Profil
		MC_Actions::flash( 'ok', __( 'Vortrag bestätigt und im Programm sichtbar.', 'multichannel' ) );
		self::back( '&status=draft' );
	}

	// Programmpunkt duplizieren, Kopie kommt als Entwurf + öffnet gleich zum Bearbeiten
	public static function copy_session(): void {
		self::guard( 'mc_prog_copy_session' );
		$src = MC_Program::session( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 );
		if ( ! $src ) {
			MC_Actions::flash( 'error', __( 'Programmpunkt nicht gefunden.', 'multichannel' ) );
			self::back();
		}
		$in                = $src;
		$in['title']       = $src['title'] . ' ' . __( '(Kopie)', 'multichannel' );
		$in['start']       = $src['starts_at'] ? substr( $src['starts_at'], 11, 5 ) : '';
		$in['end']         = $src['ends_at'] ? substr( $src['ends_at'], 11, 5 ) : '';
		$in['status']      = 'draft';
		$in['speaker_ids'] = wp_list_pluck( MC_Program::session_speakers( (int) $src['id'] ), 'id' );
		$new               = MC_Program::save_session( $in );
		if ( is_wp_error( $new ) ) {
			MC_Actions::flash( 'error', $new->get_error_message() );
			self::back();
		}
		MC_DB::audit( 'program_copy_session', 'session', (int) $new );
		MC_Actions::flash( 'ok', __( 'Kopie angelegt (als Entwurf). Bitte anpassen und auf „Sichtbar“ stellen.', 'multichannel' ) );
		self::back( '&edit=' . (int) $new . '&stage=' . (int) $src['stage_id'] );
	}

	public static function delete_session(): void {
		self::guard( 'mc_prog_delete_session' );
		MC_Program::delete_session( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 );
		MC_Actions::flash( 'ok', __( 'Programmpunkt gelöscht.', 'multichannel' ) );
		self::back();
	}

	public static function save_speaker(): void {
		self::guard( 'mc_prog_save_speaker' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		self::done( MC_Program::save_speaker( wp_unslash( $_POST ), $id ), __( 'Sprecher gespeichert.', 'multichannel' ), '&tab=speakers&edit=' . ( $id ? $id : 'new' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		self::back( '&tab=speakers' );
	}

	public static function delete_speaker(): void {
		self::guard( 'mc_prog_delete_speaker' );
		MC_Program::delete_speaker( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 );
		MC_Actions::flash( 'ok', __( 'Sprecher gelöscht.', 'multichannel' ) );
		self::back( '&tab=speakers' );
	}

	// Zerlegen jetzt in MC_Program
	private static function parse_speakers( string $line ): array {
		return MC_Program::parse_speakers( $line );
	}

	// Vorlage Programm 2026 (4 Stages) importieren, gleichnamige Stages bleiben wie sie sind
	public static function import(): void {
		self::guard( 'mc_prog_import' );
		global $wpdb;
		$existing = wp_list_pluck( MC_Program::stages(), 'name' );
		$cnt      = array( 0, 0, 0 );
		for ( $n = 1; $n <= 4; $n++ ) {
			$file = MC_DIR . 'assets/seed/program-2026-stage' . $n . '.json';
			$d    = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( ! is_array( $d ) || in_array( $d['name'], $existing, true ) ) {
				continue;
			}
			$sid = MC_Program::save_stage( array( 'name' => $d['name'], 'color' => $d['color'], 'hours' => $d['hours'], 'sort_order' => $d['order'] ) );
			++$cnt[0];
			foreach ( $d['sessions'] as $i => $s ) {
				$id = MC_Program::save_session(
					array(
						'stage_id'      => $sid,
						'start'         => $s['start'],
						'end'           => $s['end'],
						'time_label'    => $s['label'],
						'title'         => $s['title'],
						'speakers_text' => $s['speakers'],
						'note'          => $s['note'],
						'kind'          => $s['kind'],
						'sort_order'    => $i,
						'status'        => 'live',
					)
				);
				if ( is_wp_error( $id ) ) {
					continue;
				}
				++$cnt[1];
				$order = 0;
				foreach ( self::parse_speakers( (string) $s['speakers'] ) as $sp ) {
					$sid2 = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . MC_DB::t( 'speakers' ) . ' WHERE name = %s', $sp[0] ) ); // phpcs:ignore WordPress.DB
					if ( ! $sid2 ) {
						$sid2 = (int) MC_Program::save_speaker( array( 'name' => $sp[0], 'company' => $sp[1] ) );
						++$cnt[2];
					}
					$wpdb->replace( MC_DB::t( 'session_speaker' ), array( 'session_id' => $id, 'speaker_id' => $sid2, 'sort_order' => $order++ ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				}
			}
		}
		MC_DB::audit( 'program_import', 'program', 0 );
		/* translators: 1: Stages, 2: Programmpunkte, 3: Sprecher */
		MC_Actions::flash( 'ok', sprintf( __( 'Übernommen: %1$d Stages, %2$d Programmpunkte, %3$d Sprecher. Alles bitte prüfen und auf %4$s anpassen.', 'multichannel' ), $cnt[0], $cnt[1], $cnt[2], MC_Event::year() ) );
		self::back();
	}
}
