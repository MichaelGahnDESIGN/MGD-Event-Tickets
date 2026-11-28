<?php
// Datenschutz - Auskunft + Löschen, aus privacy.php (Var $post)
defined( 'ABSPATH' ) || exit;

$email = (string) get_transient( 'mc_priv_q_' . get_current_user_id() );
$email = is_email( $email ) ? strtolower( $email ) : '';
$d     = '' !== $email ? MC_Privacy::find( $email ) : null;
if ( $d ) {
	MC_DB::audit( 'privacy_person_search', 'person', 0, MC_Privacy::hash( $email ) );
}
?>
<section class="mc-card">
	<h2><?php esc_html_e( 'Person suchen (E-Mail)', 'multichannel' ); ?></h2>
	<form method="post" action="<?php echo esc_url( $post ); ?>" class="mc-filter"><input type="hidden" name="action" value="mc_priv_search"><?php wp_nonce_field( 'mc_priv_search' ); ?>
		<input type="email" name="email" value="<?php echo esc_attr( $email ); ?>" placeholder="name@firma.de" required><button class="button button-primary"><?php esc_html_e( 'Suchen', 'multichannel' ); ?></button></form>
	<p class="mc-muted"><?php esc_html_e( 'Sucht in Teilnehmern (E-Mail des Teilnehmers) und in WooCommerce-Bestellungen (Rechnungs-E-Mail). Die Suche steht im Zugriffsprotokoll.', 'multichannel' ); ?></p>
</section>
<?php if ( $d ) : ?>
<section class="mc-card">
	<h2><?php echo esc_html( $email ); ?></h2>
	<div class="mc-cards mc-stats">
		<div class="mc-tile"><strong><?php echo esc_html( count( $d['orders'] ) ); ?></strong><span><?php esc_html_e( 'Bestellungen', 'multichannel' ); ?></span></div>
		<div class="mc-tile"><strong><?php echo esc_html( count( $d['tickets'] ) ); ?></strong><span><?php esc_html_e( 'Tickets', 'multichannel' ); ?></span></div>
		<div class="mc-tile"><strong><?php echo esc_html( count( $d['consents'] ) ); ?></strong><span><?php esc_html_e( 'Einwilligungen', 'multichannel' ); ?></span></div>
	</div>
	<h3><?php esc_html_e( 'Auskunft (Art. 15 DSGVO)', 'multichannel' ); ?></h3>
	<div class="mc-actions mc-actions-row">
		<?php foreach ( array( array( 'json', 0, 'Auskunft als JSON' ), array( 'html', 0, 'Auskunft zum Lesen/Drucken' ), array( 'json', 1, 'Behörden-Export (JSON, mit Protokoll früherer Auskünfte)' ), array( 'html', 1, 'Behörden-Export zum Lesen' ) ) as $b ) : ?>
			<form method="post" action="<?php echo esc_url( $post ); ?>" target="_blank"><input type="hidden" name="action" value="mc_priv_export"><input type="hidden" name="email" value="<?php echo esc_attr( $email ); ?>"><input type="hidden" name="format" value="<?php echo esc_attr( $b[0] ); ?>"><input type="hidden" name="authority" value="<?php echo esc_attr( $b[1] ); ?>"><?php wp_nonce_field( 'mc_priv_export' ); ?><button class="button"><?php echo esc_html( $b[2] ); ?></button></form>
		<?php endforeach; ?>
	</div>
	<p class="mc-muted"><?php esc_html_e( 'Die Auskunft enthält Bestellungen, Tickets/Teilnehmer, Check-ins und Einwilligungen. Geheime Ticket-Codes stehen nie drin.', 'multichannel' ); ?></p>

	<h3><?php esc_html_e( 'Löschen / Anonymisieren', 'multichannel' ); ?></h3>
	<form method="post" action="<?php echo esc_url( $post ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Teilnehmerdaten dieser Person wirklich anonymisieren? Das lässt sich nicht rückgängig machen.', 'multichannel' ) ); ?>');">
		<input type="hidden" name="action" value="mc_priv_anonymize"><input type="hidden" name="email" value="<?php echo esc_attr( $email ); ?>"><?php wp_nonce_field( 'mc_priv_anonymize' ); ?>
		<label class="mc-check"><input type="checkbox" name="confirm" value="1"> <?php esc_html_e( 'Ja, Teilnehmerdaten dieser Person anonymisieren (Name, Firma, E-Mail, Telefon, QR-Link). Bestellungen bleiben (Steuerrecht), sie löscht man über WooCommerce bzw. die WordPress-Werkzeuge.', 'multichannel' ); ?></label>
		<p><button class="button button-primary"><?php esc_html_e( 'Anonymisieren', 'multichannel' ); ?></button></p>
	</form>
	<form method="post" action="<?php echo esc_url( $post ); ?>">
		<input type="hidden" name="action" value="mc_priv_revoke"><input type="hidden" name="email" value="<?php echo esc_attr( $email ); ?>"><?php wp_nonce_field( 'mc_priv_revoke' ); ?>
		<button class="button"><?php esc_html_e( 'Nur QR-Wunsch/Kontaktkarte widerrufen', 'multichannel' ); ?></button>
	</form>
</section>
<?php endif; ?>
