<?php
// Settings Karte - Mail-Empfänger fürs Team, aus settings.php
defined( 'ABSPATH' ) || exit;
$on = (int) MC_DB::setting( 'mail_route_on', 0 );
?>
<section class="mc-card" id="mc-mailroute">
	<h2><?php esc_html_e( 'E-Mail-Empfänger fürs Team', 'multichannel' ); ?></h2>
	<p class="mc-muted"><?php esc_html_e( 'Alle Mails von Besuchern (Kontaktformular, Anfragen, Bestellungen, neue Konten) gehen nur an die Hauptadresse. Meldungen zu Ticketverkäufen (neue, stornierte oder fehlgeschlagene Bestellung) gehen zusätzlich an die zweite Adresse. Sonst bekommt niemand eine Mail. Kunden-Mails (Bestellbestätigung usw.) bleiben unverändert.', 'multichannel' ); ?></p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="mc_save_mailroute"><?php wp_nonce_field( 'mc_save_mailroute' ); ?>
		<p><label><?php esc_html_e( 'Hauptadresse (bekommt alles)', 'multichannel' ); ?><br><input type="email" name="mail_team" class="regular-text" value="<?php echo esc_attr( (string) MC_DB::setting( 'mail_team', '' ) ); ?>"></label></p>
		<p><label><?php esc_html_e( 'Zusätzlich bei Ticketverkäufen', 'multichannel' ); ?><br><input type="email" name="mail_tickets_extra" class="regular-text" value="<?php echo esc_attr( (string) MC_DB::setting( 'mail_tickets_extra', '' ) ); ?>"></label></p>
		<p><label><?php esc_html_e( 'Technische Mails an (optional)', 'multichannel' ); ?><br><input type="email" name="mail_tech" class="regular-text" value="<?php echo esc_attr( (string) MC_DB::setting( 'mail_tech', '' ) ); ?>"></label><br>
			<span class="mc-muted"><?php esc_html_e( 'Zum Beispiel Updates, Warnungen bei Admin-Logins und Fehlermeldungen der Website. Leer lassen = geht auch an die Hauptadresse.', 'multichannel' ); ?></span></p>
		<p><label><input type="checkbox" class="mc-switch" name="mail_route_on" value="1" <?php checked( $on, 1 ); ?>> <strong><?php esc_html_e( 'Regel einschalten', 'multichannel' ); ?></strong></label><br>
			<span class="mc-muted"><?php esc_html_e( 'Beim Testen aus lassen, sonst bekommen die echten Empfänger die Test-Mails. Zum Livegang einschalten.', 'multichannel' ); ?></span></p>
		<p><button class="button button-primary"><?php esc_html_e( 'Speichern', 'multichannel' ); ?></button></p>
	</form>
</section>
