<?php
defined( 'ABSPATH' ) || exit;

/** Interne Speaker-Kontaktdaten. Separate Tabelle, damit öffentliche Profilabfragen keine Adresse enthalten. */
class MC_Speaker_Contact {

	public static function init(): void {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'eraser' ) );
	}

	private static function can_manage(): bool {
		return is_admin() && current_user_can( 'mc_manage_partners' );
	}

	public static function table_exists(): bool {
		global $wpdb;
		$table = MC_DB::t( 'speaker_contacts' );
		return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ); // phpcs:ignore WordPress.DB
	}

	// Zugriff nur aus der berechtigten Speaker-Verwaltung. Keine öffentliche Profil- oder Kontosuche.
	public static function get( int $profile_id ): string {
		if ( ! self::can_manage() || $profile_id <= 0 ) {
			return '';
		}
		global $wpdb;
		return (string) $wpdb->get_var( $wpdb->prepare( 'SELECT email FROM ' . MC_DB::t( 'speaker_contacts' ) . ' WHERE profile_id = %d', $profile_id ) ); // phpcs:ignore WordPress.DB
	}

	public static function all(): array {
		if ( ! self::can_manage() ) {
			return array();
		}
		global $wpdb;
		return array_column( (array) $wpdb->get_results( 'SELECT profile_id, email FROM ' . MC_DB::t( 'speaker_contacts' ), ARRAY_A ), 'email', 'profile_id' ); // phpcs:ignore WordPress.DB
	}

	// Ein leeres Feld löscht nur die Kontaktadresse. Es wird niemals ein Konto angelegt oder eine Mail verschickt.
	public static function save( int $profile_id, $raw ) {
		if ( ! self::can_manage() || MC_Profiles::SPEAKER !== ( MC_Profiles::get( $profile_id )['kind'] ?? '' ) ) {
			return new WP_Error( 'mc_contact_forbidden', __( 'Interne E-Mail-Adresse nicht gespeichert: fehlende Berechtigung.', 'multichannel' ) );
		}
		if ( ! is_string( $raw ) ) {
			return new WP_Error( 'mc_contact_invalid', __( 'Bitte eine gültige interne E-Mail-Adresse eingeben.', 'multichannel' ) );
		}
		$email = trim( $raw );
		if ( '' !== $email && ( strlen( $email ) > 254 || ! is_email( $email ) || sanitize_email( $email ) !== $email ) ) {
			return new WP_Error( 'mc_contact_invalid', __( 'Bitte eine gültige interne E-Mail-Adresse eingeben.', 'multichannel' ) );
		}
		global $wpdb;
		if ( '' === $email ) {
			$result = self::remove_profile( $profile_id );
		} else {
			// Das Profil muss beim Schreiben noch existieren, auch wenn zwischenzeitlich jemand gelöscht hat.
			$result = false !== $wpdb->query( $wpdb->prepare( 'INSERT INTO ' . MC_DB::t( 'speaker_contacts' ) . ' (profile_id,email) SELECT id,%s FROM ' . MC_DB::t( 'profiles' ) . ' WHERE id = %d AND kind = %s ON DUPLICATE KEY UPDATE email = VALUES(email)', $email, $profile_id, MC_Profiles::SPEAKER ) ); // phpcs:ignore WordPress.DB
			if ( ! MC_Profiles::get( $profile_id ) ) {
				self::remove_profile( $profile_id );
				$result = false;
			}
		}
		return $result ? true : new WP_Error( 'mc_contact_db', __( 'Interne E-Mail-Adresse konnte nicht gespeichert werden.', 'multichannel' ) );
	}

	// Auch bei Profil-Löschung (inkl. WordPress-Datenschutzprozess) verschwindet die zugehörige Adresse.
	public static function remove_profile( int $profile_id ): bool {
		global $wpdb;
		return false !== $wpdb->delete( MC_DB::t( 'speaker_contacts' ), array( 'profile_id' => $profile_id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	// WordPress übernimmt Bestätigung und Berechtigung der Datenschutzanfrage. Nur die angefragte Adresse wird berücksichtigt.
	public static function exporter( array $list ): array {
		$list['mc-speaker-contact'] = array(
			'exporter_friendly_name' => __( 'Interne Speaker-Kontaktdaten', 'multichannel' ),
			'callback' => static function ( $email ) {
				global $wpdb;
				$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT profile_id, email FROM ' . MC_DB::t( 'speaker_contacts' ) . ' WHERE email = %s', (string) $email ), ARRAY_A ); // phpcs:ignore WordPress.DB
				$data = array();
				foreach ( (array) $rows as $row ) {
					$data[] = array( 'group_id' => 'mc-speaker-contact', 'group_label' => __( 'Interne Speaker-Kontaktdaten', 'multichannel' ), 'item_id' => 'mc-speaker-contact-' . $row['profile_id'], 'data' => array( array( 'name' => __( 'Interne E-Mail-Adresse', 'multichannel' ), 'value' => (string) $row['email'] ) ) );
				}
				return array( 'data' => $data, 'done' => true );
			},
		);
		return $list;
	}

	public static function eraser( array $list ): array {
		$list['mc-speaker-contact'] = array(
			'eraser_friendly_name' => __( 'Interne Speaker-Kontaktdaten', 'multichannel' ),
			'callback' => static function ( $email ) {
				global $wpdb;
				$result = $wpdb->delete( MC_DB::t( 'speaker_contacts' ), array( 'email' => (string) $email ), array( '%s' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				return array( 'items_removed' => false !== $result && $result > 0, 'items_retained' => false === $result, 'messages' => false === $result ? array( __( 'Interne Speaker-E-Mail konnte nicht gelöscht werden.', 'multichannel' ) ) : array(), 'done' => true );
			},
		);
		return $list;
	}
}
