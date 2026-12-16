<?php
// E-Mails > Empfänger & Angaben: WLAN + Social-Links für die Bestätigungs-Mail (aus Einstellungen hierher)
defined( 'ABSPATH' ) || exit;
?>
<section class="mc-card">
		<h2><?php esc_html_e( 'WLAN und Social Media Links', 'multichannel' ); ?></h2>
		<p class="mc-muted"><?php esc_html_e( 'Kommen in die Bestätigungs-Mail. Leer lassen = Mail sagt „folgt in Kürze" bzw. „rechtzeitig vor der Messe". Links nur mit https://.', 'multichannel' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mc-form">
			<input type="hidden" name="action" value="mc_save_mailtext">
			<?php wp_nonce_field( 'mc_save_mailtext' ); ?>
			<label><?php esc_html_e( 'WLAN Benutzername', 'multichannel' ); ?>
				<input type="text" name="wifi_user" value="<?php echo esc_attr( MC_DB::setting( 'wifi_user', '' ) ); ?>"></label>
			<label><?php esc_html_e( 'WLAN Passwort', 'multichannel' ); ?>
				<input type="text" name="wifi_pass" value="<?php echo esc_attr( MC_DB::setting( 'wifi_pass', '' ) ); ?>"></label>
			<label><?php esc_html_e( 'LinkedIn Event (Adresse)', 'multichannel' ); ?>
				<input type="url" name="link_linkedin" placeholder="https://" value="<?php echo esc_attr( MC_DB::setting( 'link_linkedin', '' ) ); ?>"></label>
			<label><?php esc_html_e( 'Facebook Event (Adresse)', 'multichannel' ); ?>
				<input type="url" name="link_facebook" placeholder="https://" value="<?php echo esc_attr( MC_DB::setting( 'link_facebook', '' ) ); ?>"></label>
			<p class="mc-wide"><button class="button button-primary"><?php esc_html_e( 'Speichern', 'multichannel' ); ?></button></p>
		</form>
	</section>
