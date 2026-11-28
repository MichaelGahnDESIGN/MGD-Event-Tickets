<?php
// E-Mails > Empfänger & Test (Teil von emails.php)
defined( 'ABSPATH' ) || exit;

$team = MC_Mail_Routing::team();
$on   = '' !== $team;
$u    = wp_get_current_user();
?>
<div class="mc-card" style="max-width:820px">
	<h2><?php esc_html_e( 'Wer bekommt welche Mail?', 'multichannel' ); ?></h2>
	<ul style="list-style:disc;padding-left:20px">
		<li><strong><?php esc_html_e( 'Besucher und Partner', 'multichannel' ); ?></strong>: <?php esc_html_e( 'Einladungen, Bestellbestätigungen, Rechnungen, Warteliste und Rabatt-Codes gehen an die Adresse der Person.', 'multichannel' ); ?></li>
		<li><strong><?php esc_html_e( 'Team', 'multichannel' ); ?></strong>: <?php esc_html_e( 'Kontaktformular, Ausstelleranfragen und „Profil wartet auf Freigabe“.', 'multichannel' ); ?>
			<?php if ( $on ) : ?><?php echo esc_html( sprintf( /* translators: %s: Mail */ __( 'Gehen an %s.', 'multichannel' ), $team ) ); ?><?php else : ?><strong style="color:#b45309"><?php esc_html_e( 'Die Empfänger-Regel ist AUS, deshalb gehen diese Mails gerade an die Standard-Admin-Adresse.', 'multichannel' ); ?></strong><?php endif; ?>
			<a href="#mc-mailroute"><?php esc_html_e( 'Unten einstellen', 'multichannel' ); ?></a></li>
	</ul>
	<h3><?php esc_html_e( 'Rechtliche Links im Mail-Fuß', 'multichannel' ); ?></h3>
	<p><?php esc_html_e( 'Jede Mail bekommt diese Links im Fuß. Impressum und Datenschutz sind immer dabei.', 'multichannel' ); ?></p>
	<p><?php echo wp_kses_post( MC_Mail_Legal::html( MC_Mail_Design::settings(), '#2271b1' ) ); ?></p>
	<p class="description"><?php esc_html_e( 'Ändern kannst du die Liste unter Design → Menüs → „Footer – Rechtliches“.', 'multichannel' ); ?></p>
	<h3><?php esc_html_e( 'Testmail', 'multichannel' ); ?></h3>
	<p><?php echo esc_html( sprintf( /* translators: %s: Mail */ __( 'Testmails gehen an deine Adresse (%s). Eine Testmail jeder Vorlage schickst du im Reiter „Texte“ mit „Testmail senden“.', 'multichannel' ), $u->user_email ) ); ?></p>
</div>
<?php include MC_DIR . 'admin/views/settings-mailroute.php'; ?>
<?php include MC_DIR . 'admin/views/emails-angaben.php'; ?>
