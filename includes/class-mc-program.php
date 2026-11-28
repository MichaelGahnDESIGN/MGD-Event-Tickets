<?php
defined( 'ABSPATH' ) || exit;

// Programm: Stages, Programmpunkte (Zeitslots), Sprecher
class MC_Program {

	public static function kinds(): array {
		return array(
			'talk'  => __( 'Vortrag / Programmpunkt', 'multichannel' ),
			'break' => __( 'Pause (Lunch, Kaffee, Einlass …)', 'multichannel' ),
		);
	}

	// Stages
	public static function stages(): array {
		global $wpdb;
		return (array) $wpdb->get_results( 'SELECT * FROM ' . MC_DB::t( 'stages' ) . ' ORDER BY sort_order ASC, id ASC', ARRAY_A ); // phpcs:ignore WordPress.DB
	}

	public static function stage( int $id ): ?array {
		global $wpdb;
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . MC_DB::t( 'stages' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return $r ? $r : null;
	}

	public static function save_stage( array $in, int $id = 0 ) {
		global $wpdb;
		$name = sanitize_text_field( $in['name'] ?? '' );
		if ( '' === $name ) {
			return new WP_Error( 'mc_prog', __( 'Bitte einen Namen für die Stage eintragen.', 'multichannel' ) );
		}
		$color = sanitize_hex_color( (string) ( $in['color'] ?? '' ) );
		$data  = array(
			'name'       => $name,
			'room'       => sanitize_text_field( $in['room'] ?? '' ),
			'hours'      => sanitize_text_field( $in['hours'] ?? '' ),
			'color'      => $color ? $color : '',
			'sort_order' => (int) ( $in['sort_order'] ?? 0 ),
		);
		$tbl = MC_DB::t( 'stages' );
		if ( $id > 0 ) {
			$wpdb->update( $tbl, $data, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return $id;
		}
		$wpdb->insert( $tbl, $data ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->insert_id;
	}

	public static function delete_stage( int $id ) {
		global $wpdb;
		$n = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . MC_DB::t( 'sessions' ) . ' WHERE stage_id = %d', $id ) ); // phpcs:ignore WordPress.DB
		if ( $n > 0 ) {
			return new WP_Error( 'mc_prog', __( 'Diese Stage hat noch Programmpunkte. Bitte erst die Programmpunkte löschen oder verschieben.', 'multichannel' ) );
		}
		$wpdb->delete( MC_DB::t( 'stages' ), array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return true;
	}

	// Programmpunkte
	public static function sessions( int $stage_id = 0, string $status = '' ): array {
		global $wpdb;
		$where = array( '1=1' );
		$args  = array();
		if ( $stage_id ) {
			$where[] = 'se.stage_id = %d';
			$args[]  = $stage_id;
		}
		if ( '' !== $status ) {
			$where[] = 'se.status = %s';
			$args[]  = $status;
		}
		$sql = 'SELECT se.* FROM ' . MC_DB::t( 'sessions' ) . ' se LEFT JOIN ' . MC_DB::t( 'stages' ) . ' st ON st.id = se.stage_id WHERE ' . implode( ' AND ', $where ) . ' ORDER BY st.sort_order ASC, se.stage_id ASC, TIME(se.starts_at) ASC, se.sort_order ASC, se.id ASC'; // phpcs:ignore WordPress.DB
		return (array) ( $args ? $wpdb->get_results( $wpdb->prepare( $sql, $args ), ARRAY_A ) : $wpdb->get_results( $sql, ARRAY_A ) ); // phpcs:ignore WordPress.DB
	}

	public static function session( int $id ): ?array {
		global $wpdb;
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . MC_DB::t( 'sessions' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return $r ? $r : null;
	}

	// Sprecher eines Programmpunkts (in Reihenfolge)
	public static function session_speakers( int $session_id ): array {
		global $wpdb;
		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT sp.*, l.role FROM ' . MC_DB::t( 'session_speaker' ) . ' l JOIN ' . MC_DB::t( 'speakers' ) . ' sp ON sp.id = l.speaker_id WHERE l.session_id = %d ORDER BY l.sort_order ASC, sp.name ASC', $session_id ), ARRAY_A ); // phpcs:ignore WordPress.DB
	}

	private static function time_or_empty( $v ): string {
		return preg_match( '/^([01]?\d|2[0-3]):[0-5]\d$/', trim( (string) $v ) ) ? sprintf( '%02d:%s', (int) $v, substr( trim( (string) $v ), -2 ) ) : '';
	}

	public static function save_session( array $in, int $id = 0 ) {
		global $wpdb;
		$title = sanitize_text_field( $in['title'] ?? '' );
		$stage = (int) ( $in['stage_id'] ?? 0 );
		if ( '' === $title ) {
			return new WP_Error( 'mc_prog', __( 'Bitte einen Titel eintragen.', 'multichannel' ) );
		}
		if ( ! self::stage( $stage ) ) {
			return new WP_Error( 'mc_prog', __( 'Bitte eine Stage wählen.', 'multichannel' ) );
		}
		$day   = (string) MC_DB::setting( 'event_date', gmdate( 'Y-m-d' ) );
		$start = self::time_or_empty( $in['start'] ?? '' );
		$end   = self::time_or_empty( $in['end'] ?? '' );
		$data  = array(
			'stage_id'      => $stage,
			'starts_at'     => '' !== $start ? $day . ' ' . $start . ':00' : null,
			'ends_at'       => '' !== $end ? $day . ' ' . $end . ':00' : null,
			'title'         => $title,
			'description'   => sanitize_textarea_field( $in['description'] ?? '' ),
			'kind'          => isset( self::kinds()[ $in['kind'] ?? '' ] ) ? (string) $in['kind'] : 'talk',
			'time_label'    => sanitize_text_field( $in['time_label'] ?? '' ),
			'speakers_text' => sanitize_text_field( $in['speakers_text'] ?? '' ),
			'note'          => sanitize_text_field( $in['note'] ?? '' ),
			'sort_order'    => (int) ( $in['sort_order'] ?? 0 ),
			'status'        => ( 'draft' === ( $in['status'] ?? '' ) ) ? 'draft' : 'live',
		);
		$tbl = MC_DB::t( 'sessions' );
		if ( $id > 0 ) {
			$wpdb->update( $tbl, $data, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		} else {
			$wpdb->insert( $tbl, $data ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$id = (int) $wpdb->insert_id;
		}
		// Sprecher-Zuordnung neu schreiben
		$link = MC_DB::t( 'session_speaker' );
		$wpdb->delete( $link, array( 'session_id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$n = 0;
		foreach ( array_values( array_unique( array_map( 'absint', (array) ( $in['speaker_ids'] ?? array() ) ) ) ) as $sid ) {
			if ( $sid ) {
				$wpdb->insert( $link, array( 'session_id' => $id, 'speaker_id' => $sid, 'sort_order' => $n++ ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		}
		return $id;
	}

	public static function delete_session( int $id ): void {
		global $wpdb;
		$wpdb->delete( MC_DB::t( 'session_speaker' ), array( 'session_id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( MC_DB::t( 'sessions' ), array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	// Sprecher
	public static function speakers(): array {
		global $wpdb;
		return (array) $wpdb->get_results( 'SELECT * FROM ' . MC_DB::t( 'speakers' ) . ' ORDER BY name ASC', ARRAY_A ); // phpcs:ignore WordPress.DB
	}

	public static function speaker( int $id ): ?array {
		global $wpdb;
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . MC_DB::t( 'speakers' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return $r ? $r : null;
	}

	public static function save_speaker( array $in, int $id = 0 ) {
		global $wpdb;
		$name = sanitize_text_field( $in['name'] ?? '' );
		if ( '' === $name ) {
			return new WP_Error( 'mc_prog', __( 'Bitte einen Namen eintragen.', 'multichannel' ) );
		}
		$data = array(
			'name'     => $name,
			'company'  => sanitize_text_field( $in['company'] ?? '' ),
			'bio'      => sanitize_textarea_field( $in['bio'] ?? '' ),
			'photo_id' => absint( $in['photo_id'] ?? 0 ),
			'url'      => esc_url_raw( (string) ( $in['url'] ?? '' ), array( 'http', 'https' ) ),
		);
		$tbl = MC_DB::t( 'speakers' );
		if ( $id > 0 ) {
			$wpdb->update( $tbl, $data, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return $id;
		}
		$wpdb->insert( $tbl, $data ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->insert_id;
	}

	public static function delete_speaker( int $id ): void {
		global $wpdb;
		$wpdb->delete( MC_DB::t( 'session_speaker' ), array( 'speaker_id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( MC_DB::t( 'speakers' ), array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	// Zeit-Text: eigener Text, sonst "10:00 - 10:30 Uhr" oder "10:00 Uhr"
	public static function time_text( array $s ): string {
		if ( '' !== $s['time_label'] ) {
			return $s['time_label'];
		}
		if ( empty( $s['starts_at'] ) ) {
			return '';
		}
		$a = substr( $s['starts_at'], 11, 5 );
		$b = empty( $s['ends_at'] ) ? '' : substr( $s['ends_at'], 11, 5 );
		return $a . ( '' !== $b ? ' – ' . $b : '' ) . ' Uhr';
	}

	// Sprecher-Zeile: eigener Text, sonst aus verknüpften Sprechern
	public static function speakers_text( array $s ): string {
		if ( '' !== $s['speakers_text'] ) {
			return $s['speakers_text'];
		}
		$out = array();
		foreach ( self::session_speakers( (int) $s['id'] ) as $sp ) {
			$out[] = $sp['name'] . ( '' !== $sp['company'] ? ' – ' . $sp['company'] : '' );
		}
		return implode( ', ', $out );
	}
}
