<?php
// Hilfebox "So gibst du Profile frei" (Teil von profiles.php)
defined( 'ABSPATH' ) || exit;

$wait = MC_Profile_Notify::waiting();
?>
<section class="mc-card mc-pf-help">
	<h2><?php esc_html_e( 'So gibst du Profile frei', 'multichannel' ); ?>
		<span class="mc-pf-wait<?php echo $wait ? ' is-open' : ''; ?>"><?php echo esc_html( sprintf( /* translators: %d: Anzahl */ _n( '%d Profil wartet auf dich', '%d Profile warten auf dich', $wait, 'multichannel' ), $wait ) ); ?></span></h2>
	<ol>
		<li><?php esc_html_e( 'In der Tabelle unten das Profil mit dem Status „Entwurf“ suchen (kommst du über den Knopf in der Mail, ist die Zeile gelb markiert).', 'multichannel' ); ?></li>
		<li><?php esc_html_e( 'Ansehen: Name, Firma, Foto, Logo und Text. Wichtig: Alles stimmt, das Foto ist scharf, keine Werbung und keine Fehler im Text.', 'multichannel' ); ?></li>
		<li><?php esc_html_e( 'Alles gut? Auf „Veröffentlichen“ klicken. Passt etwas nicht? Auf „Bearbeiten“ klicken und korrigieren, oder der Person schreiben. Das Profil bleibt dann ein Entwurf.', 'multichannel' ); ?></li>
	</ol>
	<p class="description"><?php esc_html_e( 'Nach dem Veröffentlichen erscheint das Profil auf der Webseite und die Person bekommt automatisch eine Mail.', 'multichannel' ); ?></p>
	<h3><?php esc_html_e( 'Hat jemand ein schon veröffentlichtes Profil geändert?', 'multichannel' ); ?></h3>
	<ol>
		<li><?php esc_html_e( 'Die Zeile zeigt „wartet auf deine Freigabe“ und was geändert wurde (zum Beispiel Name, Text, Website). Auf der Webseite steht bis dahin noch die alte Version.', 'multichannel' ); ?></li>
		<li><?php esc_html_e( 'Alles gut? Auf „Änderung freigeben“ klicken. Dann ist die neue Version online und die Person bekommt eine Mail.', 'multichannel' ); ?></li>
		<li><?php esc_html_e( 'Passt etwas nicht? Auf „Verwerfen“ klicken (die alte Version bleibt online) oder der Person schreiben.', 'multichannel' ); ?></li>
	</ol>
</section>
