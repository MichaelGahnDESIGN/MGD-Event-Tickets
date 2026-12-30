<?php
// Einrichtungs-Assistent (Schritt $step)
defined( 'ABSPATH' ) || exit;

$v = static function ( string $k, string $d = '' ) {
	return esc_attr( (string) MC_DB::setting( $k, $d ) );
};
?>
<div class="wrap mc-wrap">
	<header class="mc-head"><h1><?php echo esc_html( $title ); ?></h1><span class="mc-pill"><?php echo esc_html( 'v' . MC_VERSION ); ?></span></header>
	<section class="mc-card">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mc-form">
			<input type="hidden" name="action" value="mc_wizard">
			<input type="hidden" name="step" value="<?php echo (int) $step; ?>">
			<?php wp_nonce_field( 'mc_wizard' ); ?>
			<?php if ( 1 === $step ) : ?>
				<p class="mc-muted mc-wide"><?php esc_html_e( 'Wie heißt die Veranstaltung und wann und wo findet sie statt? Alles kannst du später in den Einstellungen ändern.', 'multichannel' ); ?></p>
				<label><?php esc_html_e( 'Name der Veranstaltung', 'multichannel' ); ?><input type="text" name="event_name" value="<?php echo esc_attr( MC_Event::name() ); ?>"></label>
				<label><?php esc_html_e( 'Name im Backend-Menü (leer = Name der Veranstaltung)', 'multichannel' ); ?><input type="text" name="brand_name" value="<?php echo $v( 'brand_name' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>"></label>
				<label><?php esc_html_e( 'Kurzname / Hashtag', 'multichannel' ); ?><input type="text" name="event_short" value="<?php echo esc_attr( MC_Event::short() ); ?>"></label>
				<label><?php esc_html_e( 'Datum', 'multichannel' ); ?><input type="date" name="event_date" value="<?php echo esc_attr( MC_Event::date_iso() ); ?>"></label>
				<label><?php esc_html_e( 'Ort (Name)', 'multichannel' ); ?><input type="text" name="event_venue" value="<?php echo esc_attr( MC_Event::venue() ); ?>"></label>
				<label><?php esc_html_e( 'Stadt', 'multichannel' ); ?><input type="text" name="event_city" value="<?php echo esc_attr( MC_Event::city() ); ?>"></label>
				<label><?php esc_html_e( 'Straße', 'multichannel' ); ?><input type="text" name="event_street" value="<?php echo esc_attr( MC_Event::street() ); ?>"></label>
				<label><?php esc_html_e( 'PLZ', 'multichannel' ); ?><input type="text" name="event_zip" value="<?php echo esc_attr( MC_Event::zip() ); ?>"></label>
				<label><?php esc_html_e( 'Veranstalter (für das Ticket-PDF)', 'multichannel' ); ?><input type="text" name="event_organizer" value="<?php echo esc_attr( MC_Event::organizer() ); ?>"></label>
				<?php $mc_pal = MC_Colors::palette(); ?>
				<label><?php esc_html_e( 'Hauptfarbe', 'multichannel' ); ?><input type="color" name="color_primary" value="<?php echo esc_attr( $mc_pal['primary'] ?? '#2271b1' ); ?>"></label>
				<label><?php esc_html_e( 'Dunkle Farbe', 'multichannel' ); ?><input type="color" name="color_dark" value="<?php echo esc_attr( $mc_pal['dark'] ?? '#1d2327' ); ?>"></label>
				<label><?php esc_html_e( 'Slogan', 'multichannel' ); ?><input type="text" name="event_tagline" value="<?php echo esc_attr( MC_Event::tagline() ); ?>"></label>
			<?php elseif ( 2 === $step ) : ?>
				<p class="mc-muted mc-wide"><?php esc_html_e( 'Auf welchen Adressen darf das Plugin laufen, und wie sehen die Ticket-Nummern aus?', 'multichannel' ); ?></p>
				<input type="hidden" name="b2b_only" value="0"><label style="display:flex;gap:8px;align-items:center"><input type="checkbox" class="mc-switch" name="b2b_only" value="1" <?php checked( (bool) MC_DB::setting( 'b2b_only', 0 ) ); ?>> <?php esc_html_e( 'Tickets nur an Unternehmer verkaufen (B2B)', 'multichannel' ); ?></label>
				<label><?php esc_html_e( 'Erlaubte Adressen (Hosts), eine pro Zeile', 'multichannel' ); ?><textarea name="allowed_hosts" rows="4"><?php echo esc_textarea( implode( "\n", MC_Hosts::allowed() ) ); ?></textarea></label>
				<label><?php esc_html_e( 'Ticket-Nummer: Präfix (optional, z. B. KID-)', 'multichannel' ); ?><input type="text" name="ticket_prefix" maxlength="6" value="<?php echo $v( 'ticket_prefix' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>"></label>
				<label><?php esc_html_e( 'Ticket-Nummer: Stellen (3 bis 6)', 'multichannel' ); ?><input type="number" name="ticket_digits" min="3" max="6" value="<?php echo $v( 'ticket_digits', '4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>"></label>
				<p class="mc-muted mc-wide"><?php echo esc_html( 'Vorschau: ' . MC_Ticket_No::format( (string) MC_DB::setting( 'ticket_prefix', '' ), MC_Event::year(), 1, (int) MC_DB::setting( 'ticket_digits', 4 ) ) ); ?></p>
			<?php else : ?>
				<p class="mc-muted mc-wide"><?php esc_html_e( 'Zum Schluss: Team-Adresse für interne Mails. Mail-Versand an das Team bleibt aus, bis du ihn unter E-Mails einschaltest.', 'multichannel' ); ?></p>
				<label><?php esc_html_e( 'Team-Adresse (intern)', 'multichannel' ); ?><input type="email" name="mail_team" value="<?php echo $v( 'mail_team' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>"></label>
				<?php if ( mc_edition( 'token' ) ) : // Kanal gibt es nur bei Updates über GitHub ?>
				<label><?php esc_html_e( 'Update-Kanal', 'multichannel' ); ?>
					<select name="update_channel">
						<option value="stable" <?php selected( MC_Updater::channel(), 'stable' ); ?>><?php esc_html_e( 'Stabil (nur freigegebene Versionen)', 'multichannel' ); ?></option>
						<option value="vorab" <?php selected( MC_Updater::channel(), 'vorab' ); ?>><?php esc_html_e( 'Vorab (auch Testversionen, nur für Testseiten)', 'multichannel' ); ?></option>
					</select></label>
				<?php endif; ?>
			<?php endif; ?>
			<p class="mc-wide">
				<button class="button button-primary"><?php echo esc_html( $step < 3 ? __( 'Speichern und weiter', 'multichannel' ) : __( 'Speichern und fertig', 'multichannel' ) ); ?></button>
				<button class="button" name="skip" value="1"><?php esc_html_e( 'Speichern und später weitermachen', 'multichannel' ); ?></button>
			</p>
		</form>
	</section>
</div>
