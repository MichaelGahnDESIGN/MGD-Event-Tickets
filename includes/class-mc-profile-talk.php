<?php
defined( 'ABSPATH' ) || exit;

// Vortrag-Felder im Speaker-Profil (Thema, Stage, Zeit, Download-Link)
class MC_Profile_Talk {

	public static function fields( array $p ): void {
		$stages = MC_Program::stages();
		?>
								<fieldset class="mc-pf-soc mc-pf-talk" id="vortrag">
					<legend><?php esc_html_e( 'Dein Vortrag', 'multichannel' ); ?></legend>
					<label class="mc-pf-wide"><?php esc_html_e( 'Thema des Vortrags', 'multichannel' ); ?>
						<input type="text" name="talk_title" value="<?php echo esc_attr( $p['talk_title'] ); ?>" maxlength="180"></label>
					<div class="mc-pf-wide"><span class="mc-pf-lab"><?php esc_html_e( 'Beschreibung des Vortrags (worum geht es, was nehmen die Gäste mit?)', 'multichannel' ); ?></span>
						<?php MC_Profile_Text::editor( 'mc-pf-desc', (string) ( $p['talk_desc'] ?? '' ), false, 8, 'talk_desc' ); ?></div>
					<label><?php esc_html_e( 'Stage', 'multichannel' ); ?>
						<select name="talk_stage"><option value=""><?php esc_html_e( 'noch offen', 'multichannel' ); ?></option>
						<?php foreach ( $stages as $st ) : ?><option value="<?php echo esc_attr( $st['name'] ); ?>" <?php selected( $p['talk_stage'], $st['name'] ); ?>><?php echo esc_html( $st['name'] ); ?></option><?php endforeach; ?></select></label>
					<label><?php esc_html_e( 'Zeit', 'multichannel' ); ?>
						<input type="text" name="talk_time" value="<?php echo esc_attr( $p['talk_time'] ); ?>" placeholder="<?php esc_attr_e( 'z. B. 11:30 – 12:00 Uhr', 'multichannel' ); ?>" maxlength="100"></label>
					<label class="mc-pf-wide"><?php esc_html_e( 'Link zu Downloads (optional, z. B. Google Drive, Dropbox oder deine Website)', 'multichannel' ); ?>
						<input type="url" name="talk_link" value="<?php echo esc_attr( $p['talk_link'] ); ?>" placeholder="https://" maxlength="250"></label>
					<label class="mc-pf-wide"><?php esc_html_e( 'Beschriftung des Links (optional)', 'multichannel' ); ?>
						<input type="text" name="talk_link_label" value="<?php echo esc_attr( $p['talk_link_label'] ); ?>" placeholder="<?php esc_attr_e( 'z. B. Präsentation herunterladen', 'multichannel' ); ?>" maxlength="100"></label>
				</fieldset>
		<?php
	}

	// einfacher Text aus POST, gekürzt
	public static function txt( string $k, int $max ): string {
		$v = isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return function_exists( 'mb_substr' ) ? mb_substr( $v, 0, $max ) : substr( $v, 0, $max );
	}

	// Textfeld mit Zeilenumbrüchen aus POST, gekürzt
	public static function area( string $k, int $max ): string {
		$v = isset( $_POST[ $k ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $k ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return function_exists( 'mb_substr' ) ? mb_substr( $v, 0, $max ) : substr( $v, 0, $max );
	}

	// Beschreibung mit Editor (fett, Listen, Links), nur erlaubte Tags
	public static function rich( string $k ): string {
		return isset( $_POST[ $k ] ) ? MC_Profile_Text::clean( wp_unslash( $_POST[ $k ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	}

	// nur Stages, die es im Programm gibt
	public static function stage_name( string $v ): string {
		foreach ( MC_Program::stages() as $st ) {
			if ( $st['name'] === $v ) {
				return $v;
			}
		}
		return '';
	}

}
