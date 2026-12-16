<?php
// E-Mails > Texte: Vorlagen bearbeiten mit Live-Vorschau (Teil von emails.php)
defined( 'ABSPATH' ) || exit;

$tpl  = MC_Mail_Templates::all();
$key  = isset( $_GET['vorlage'] ) ? sanitize_key( wp_unslash( $_GET['vorlage'] ) ) : 'invite_speaker'; // phpcs:ignore WordPress.Security.NonceVerification
$key  = isset( $tpl[ $key ] ) ? $key : 'invite_speaker';
$cur  = MC_Mail_Templates::get( $key );
$post = admin_url( 'admin-post.php' );
$lab  = MC_Mail_Templates::labels();
$vars = array_keys( $tpl[ $key ][4] );
$grp  = array();
foreach ( $tpl as $k => $t ) {
	$grp[ $t[1] ][ $k ] = $t[0];
}
?>
<div class="mc-mail-grid mc-txt">
	<div class="mc-card">
		<p class="description"><?php esc_html_e( 'Hier änderst du die Texte der Mails. Rechts siehst du sofort, wie die Mail aussieht (mit dem Design aus dem Reiter „Design“). Du schreibst wie in einem normalen Textprogramm.', 'multichannel' ); ?></p>
		<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
			<input type="hidden" name="page" value="mc-emails"><input type="hidden" name="tab" value="texte">
			<p><label><strong><?php esc_html_e( 'Welche Mail?', 'multichannel' ); ?></strong><br>
				<select name="vorlage" onchange="this.form.submit()">
					<?php foreach ( $grp as $g => $items ) : ?><optgroup label="<?php echo esc_attr( $g ); ?>"><?php foreach ( $items as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $key, $k ); ?>><?php echo esc_html( $l . ( MC_Mail_Templates::is_custom( $k ) ? ' ✎' : '' ) . ( MC_Mail_Templates::active( $k ) ? '' : ' (aus)' ) ); ?></option><?php endforeach; ?></optgroup><?php endforeach; ?>
				</select></label> <span class="description">✎ = geändert</span></p>
		</form>
		<form method="post" action="<?php echo esc_url( $post ); ?>" id="mc-txt-form">
			<input type="hidden" name="action" value="mc_mailtext_save"><input type="hidden" name="key" value="<?php echo esc_attr( $key ); ?>"><?php wp_nonce_field( 'mc_mailtext_save' ); ?>
			<?php $teil = in_array( $key, array( MC_Mail_Woo::GZD, 'order_steps' ), true ); // Textteil der Bestellbestätigung: kein eigener Betreff ?>
			<?php if ( $teil ) : ?><input type="hidden" name="subject" id="mc-txt-subject" value="<?php echo esc_attr( $cur['subject'] ); ?>">
			<p class="description"><strong><?php esc_html_e( 'Das ist ein Textteil der Mail „Bestellbestätigung“.', 'multichannel' ); ?></strong> <?php esc_html_e( 'Er hat keinen eigenen Betreff. Der Betreff der Mail steht bei', 'multichannel' ); ?> <a href="<?php echo esc_url( admin_url( 'admin.php?page=mc-emails&tab=texte&vorlage=wc_customer_processing_order' ) ); ?>"><?php esc_html_e( '„Bestellbestätigung“', 'multichannel' ); ?></a>.</p>
			<?php else : ?>
			<p><input type="hidden" name="mail_active_field" value="1"><label class="mc-check"><input type="checkbox" class="mc-switch" name="mail_active" value="1" <?php checked( MC_Mail_Templates::active( $key ) ); ?>> <strong><?php esc_html_e( 'Aktiv', 'multichannel' ); ?></strong> <span class="description"><?php esc_html_e( '(Haken weg = diese Mail wird nicht mehr gesendet. Testmails gehen weiterhin.)', 'multichannel' ); ?></span></label></p>
			<p><label><strong><?php esc_html_e( 'Betreff', 'multichannel' ); ?></strong><br><input type="text" name="subject" id="mc-txt-subject" class="large-text" value="<?php echo esc_attr( $cur['subject'] ); ?>"></label></p>
			<?php endif; ?>
			<p><label for="mc-txt-body"><strong><?php esc_html_e( 'Text', 'multichannel' ); ?></strong></label></p>
			<?php add_filter( 'mce_external_plugins', static function ( $pl ) { $pl['mchtml'] = MC_URL . 'assets/mail-html-btn.js?ver=' . MC_VERSION; return $pl; } ); // Knopf </> ?>
			<?php wp_editor( MC_Mail_Rich::to_html( (string) $cur['body'] ), 'mc-txt-body', array( 'textarea_name' => 'body', 'textarea_rows' => 16, 'media_buttons' => false, 'quicktags' => false, 'wpautop' => false, 'tinymce' => MC_Mail_Rich::mce_colors() + array( 'toolbar1' => 'bold,italic,underline,forecolor,|,bullist,numlist,|,link,unlink,|,removeformat,undo,redo,|,mchtml', 'toolbar2' => '', 'menubar' => false, 'block_formats' => 'Absatz=p' ) ) ); ?>
			<p class="description"><?php esc_html_e( 'Neuer Absatz = Enter. Zeilenumbruch = Umschalt + Enter. Fett: Text markieren und auf F klicken. Link: Text markieren und auf das Ketten-Symbol klicken. Steht in einem Absatz nur ein Link (ohne eigenen Linktext), wird daraus ein Knopf.', 'multichannel' ); ?></p>
			<p><strong><?php esc_html_e( 'Platzhalter (anklicken = einfügen):', 'multichannel' ); ?></strong><br>
				<?php foreach ( $vars as $v ) : ?><button type="button" class="button mc-ph" data-ph="{<?php echo esc_attr( $v ); ?>}" title="<?php echo esc_attr( $lab[ $v ] ?? $v ); ?>">{<?php echo esc_html( $v ); ?>}</button> <?php endforeach; ?></p>
			<ul class="description" style="margin:6px 0 12px;padding-left:18px;list-style:disc"><?php foreach ( $vars as $v ) : ?><li><code>{<?php echo esc_html( $v ); ?>}</code> = <?php echo esc_html( $lab[ $v ] ?? $v ); ?></li><?php endforeach; ?></ul>
			<p><button class="button button-primary"><?php esc_html_e( 'Speichern', 'multichannel' ); ?></button></p>
		</form>
		<form method="post" action="<?php echo esc_url( $post ); ?>" style="display:inline">
			<input type="hidden" name="action" value="mc_mailtext_reset"><input type="hidden" name="key" value="<?php echo esc_attr( $key ); ?>"><?php wp_nonce_field( 'mc_mailtext_reset' ); ?>
			<button class="button" data-mc-title="Mail zurücksetzen?" data-mc-confirm="Die Mail wird wieder auf den Standardtext gesetzt. Deine eigenen Änderungen an dieser Mail gehen dabei verloren." data-mc-ok="Ja, zurücksetzen"><?php esc_html_e( 'Auf Standardtext zurücksetzen', 'multichannel' ); ?></button></form>
		<form method="post" action="<?php echo esc_url( $post ); ?>" style="display:inline">
			<input type="hidden" name="action" value="mc_mailtext_test"><input type="hidden" name="key" value="<?php echo esc_attr( $key ); ?>"><?php wp_nonce_field( 'mc_mailtext_test' ); ?>
			<input type="hidden" name="to" value=""><button class="button" data-mc-test="1"><?php esc_html_e( 'Testmail senden', 'multichannel' ); ?></button></form>
		<p class="description"><?php esc_html_e( 'Die Texte der Warteliste und der Standardtext der Rabatt-Codes stehen jetzt auch hier (die alten Stellen zeigen dasselbe). Die Shop-Mails (Bestellung, Rechnung, …) stehen unten in der Liste unter „Shop-Mails“: Du änderst Betreff und den Text unter der Bestellübersicht. Überschrift, Bestelltabelle und der lange Infoblock der Bestellbestätigung bleiben in WooCommerce → Einstellungen → E-Mails. Kopf und Fuß sind bei allen Mails gleich (Reiter „Design“).', 'multichannel' ); ?></p>
	</div>
	<div class="mc-card mc-mail-side">
		<h2><?php esc_html_e( 'Live-Vorschau', 'multichannel' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Mit Beispieldaten (Erika Muster). In echten Mails stehen dort die echten Angaben.', 'multichannel' ); ?></p>
		<iframe id="mc-txt-frame" title="<?php esc_attr_e( 'Vorschau', 'multichannel' ); ?>" style="width:100%;height:780px;border:1px solid #dcdcde;border-radius:10px;background:#fff"></iframe>
	</div>
</div>
