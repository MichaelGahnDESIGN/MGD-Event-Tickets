<?php
// E-Mails > Individuelle E-Mail: eigener Text zwischen Header und Footer, Empfänger wählen (Teil von emails.php)
defined( 'ABSPATH' ) || exit;

$dr  = MC_Mail_Custom::draft();
$att = MC_Mail_Custom::attendees();
$pk  = array_map( 'absint', (array) ( $dr['pick'] ?? array() ) );
?>
<div class="mc-mail-grid mc-txt">
	<div class="mc-card">
		<p class="description"><?php esc_html_e( 'Hier schreibst du eine eigene Mail. Oben steht immer der Header (Bild, Logo), unten der Footer (Links), dazwischen dein Text. Jeder Empfänger bekommt seine eigene Mail, keiner sieht die anderen.', 'multichannel' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="mc-cm-form">
			<?php wp_nonce_field( 'mc_mailcustom' ); ?>
			<h3><?php esc_html_e( '1. Empfänger', 'multichannel' ); ?></h3>
			<p><label><input type="checkbox" name="grp_info" value="1" <?php checked( ! empty( $dr['grp_info'] ) ); ?>> <?php esc_html_e( 'Alle Teilnehmer, die „wichtige Infos“ erlaubt haben', 'multichannel' ); ?></label><br>
				<label><input type="checkbox" name="grp_buyers" value="1" <?php checked( ! empty( $dr['grp_buyers'] ) ); ?>> <?php esc_html_e( 'Alle Käufer (Rechnungs-Adresse der Bestellungen mit gültigen Tickets)', 'multichannel' ); ?></label></p>
			<p><label><?php esc_html_e( 'Einzelne Teilnehmer wählen (Strg/Cmd gedrückt halten für mehrere)', 'multichannel' ); ?><br>
				<select name="pick[]" multiple size="7" class="large-text"><?php foreach ( $att as $a ) : ?><option value="<?php echo esc_attr( (int) $a['id'] ); ?>" <?php selected( in_array( (int) $a['id'], $pk, true ) ); ?>><?php echo esc_html( trim( $a['attendee_name'] . ' ' . ( '' !== $a['attendee_company'] ? '(' . $a['attendee_company'] . ')' : '' ) ) . ' – ' . $a['attendee_email'] ); ?></option><?php endforeach; ?></select></label></p>
			<p><label><?php esc_html_e( 'Oder Adressen eintippen (mit Komma, Leerzeichen oder neuer Zeile getrennt)', 'multichannel' ); ?><br>
				<textarea name="free" rows="3" class="large-text" placeholder="name@firma.de"><?php echo esc_textarea( (string) ( $dr['free'] ?? '' ) ); ?></textarea></label></p>
			<p><strong id="mc-cm-count">0</strong> <?php esc_html_e( 'Empfänger (höchstens 200 pro Versand)', 'multichannel' ); ?></p>
			<h3><?php esc_html_e( '2. Text', 'multichannel' ); ?></h3>
			<p><label><strong><?php esc_html_e( 'Betreff', 'multichannel' ); ?></strong><br><input type="text" name="subject" class="large-text" value="<?php echo esc_attr( (string) ( $dr['subject'] ?? '' ) ); ?>"></label><br>
				<label><input type="checkbox" name="h1" value="1" <?php checked( ! isset( $dr['subject'] ) || ! empty( $dr['h1'] ) ); ?>> <?php esc_html_e( 'Betreff auch als große Überschrift in der Mail zeigen', 'multichannel' ); ?></label></p>
			<?php add_filter( 'mce_external_plugins', static function ( $pl ) { $pl['mchtml'] = MC_URL . 'assets/mail-html-btn.js?ver=' . MC_VERSION; return $pl; } ); // Knopf </> ?>
			<?php wp_editor( (string) ( $dr['body'] ?? '' ), 'mc-cm-body', array( 'textarea_name' => 'body', 'textarea_rows' => 14, 'media_buttons' => false, 'quicktags' => false, 'wpautop' => false, 'tinymce' => MC_Mail_Rich::mce_colors() + array( 'toolbar1' => 'bold,italic,underline,forecolor,|,bullist,numlist,|,link,unlink,|,removeformat,undo,redo,|,mchtml', 'toolbar2' => '', 'menubar' => false, 'block_formats' => 'Absatz=p' ) ) ); ?>
			<p class="description"><?php esc_html_e( 'Neuer Absatz = Enter. Zeilenumbruch = Umschalt + Enter. Fett: Text markieren und auf F klicken. Link: Text markieren und auf das Ketten-Symbol klicken.', 'multichannel' ); ?></p>
			<p><button type="submit" name="action" value="mc_mailcustom_send" class="button button-primary" id="mc-cm-send" data-mc-title="Jetzt senden?" data-mc-confirm="Die Mail wird an alle gewählten Empfänger verschickt." data-mc-ok="Ja, jetzt senden"><?php esc_html_e( 'Jetzt senden', 'multichannel' ); ?></button>
				<input type="hidden" name="to" value=""><button type="submit" name="action" value="mc_mailcustom_test" class="button" data-mc-test="1"><?php esc_html_e( 'Testmail senden', 'multichannel' ); ?></button></p>
		</form>
		<?php $log = MC_Mail_Custom::log(); if ( $log ) : ?>
			<h3><?php esc_html_e( 'Zuletzt gesendet', 'multichannel' ); ?></h3>
			<table class="widefat striped"><tbody><?php foreach ( $log as $l ) : ?><tr><td><?php echo esc_html( $l['time'] ); ?></td><td><?php echo esc_html( $l['subject'] ); ?></td><td><?php echo esc_html( $l['ok'] . '/' . $l['all'] ); ?></td><td><?php echo esc_html( $l['user'] ); ?></td></tr><?php endforeach; ?></tbody></table>
		<?php endif; ?>
	</div>
	<div class="mc-card mc-mail-side">
		<h2><?php esc_html_e( 'Live-Vorschau', 'multichannel' ); ?></h2>
		<iframe id="mc-cm-frame" title="<?php esc_attr_e( 'Vorschau', 'multichannel' ); ?>" style="width:100%;height:780px;border:1px solid #dcdcde;border-radius:10px;background:#fff"></iframe>
	</div>
</div>
