<?php
// E-Mails > Design (mit Live-Vorschau)
defined( 'ABSPATH' ) || exit;

$s    = MC_Mail_Design::settings();
$post = admin_url( 'admin-post.php' );
$logo = $s['logo_id'] ? wp_get_attachment_image_url( (int) $s['logo_id'], 'medium' ) : '';
$bg   = $s['bg_id'] ? wp_get_attachment_image_url( (int) $s['bg_id'], 'medium' ) : '';
$cols = array(
	'header_bg' => __( 'Kopfbereich (Farbe unter dem Bild)', 'multichannel' ),
	'accent'    => __( 'Akzentfarbe (Knopf, Linie, Links)', 'multichannel' ),
	'page_bg'   => __( 'Hintergrund um die Mail', 'multichannel' ),
	'card_bg'   => __( 'Textfläche', 'multichannel' ),
	'text'      => __( 'Textfarbe', 'multichannel' ),
	'footer_bg' => __( 'Fußbereich', 'multichannel' ),
);
$help = '<p>' . esc_html__( 'Hier stellst du das Aussehen aller Mails ein, die die Website verschickt: Einladungen, Kontaktformular, Rabatt-Codes, Warteliste, WordPress-Mails und die WooCommerce-Mails (Bestellung, Rechnung). Rechts siehst du sofort, wie es aussieht. Erst nach „Speichern“ gilt es für echte Mails.', 'multichannel' ) . '</p>';
?>
<div class="wrap mc-wrap">
	<header class="mc-head"><h1><?php echo esc_html( $title ); ?></h1><span class="mc-pill"><?php echo esc_html( 'v' . MC_VERSION ); ?></span><?php MC_Help::icon( __( 'Mail-Design', 'multichannel' ), $help ); // phpcs:ignore WordPress.Security.EscapeOutput ?></header>
	<?php MC_Actions::show_flash(); ?>
	<?php
	$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'design'; // phpcs:ignore WordPress.Security.NonceVerification
	$tab  = in_array( $tab, array( 'design', 'texte', 'aktiv', 'frei', 'test' ), true ) ? $tab : 'design';
	$tabs = array( 'design' => __( 'Design', 'multichannel' ), 'texte' => __( 'Texte', 'multichannel' ), 'aktiv' => __( 'Aktiv / aus', 'multichannel' ), 'frei' => __( 'Individuelle E-Mail', 'multichannel' ), 'test' => __( 'Empfänger & Angaben', 'multichannel' ) );
	?>
	<h2 class="nav-tab-wrapper"><?php foreach ( $tabs as $tk => $tl ) : ?><a class="nav-tab <?php echo $tk === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=mc-emails&tab=' . $tk ) ); ?>"><?php echo esc_html( $tl ); ?></a><?php endforeach; ?></h2>
	<?php if ( 'texte' === $tab ) : include MC_DIR . 'admin/views/emails-texte.php'; elseif ( 'aktiv' === $tab ) : include MC_DIR . 'admin/views/emails-aktiv.php'; elseif ( 'frei' === $tab ) : include MC_DIR . 'admin/views/emails-custom.php'; elseif ( 'test' === $tab ) : include MC_DIR . 'admin/views/emails-test.php'; else : ?>

	<div class="mc-mail-grid">
		<form method="post" action="<?php echo esc_url( $post ); ?>" id="mc-mail-form" class="mc-card">
			<input type="hidden" name="action" value="mc_save_maildesign"><?php wp_nonce_field( 'mc_save_maildesign' ); ?>
			<p><label><input type="checkbox" class="mc-switch" name="enabled" value="1" <?php checked( ! empty( $s['enabled'] ) ); ?>> <strong><?php esc_html_e( 'Schönes Mail-Design verwenden', 'multichannel' ); ?></strong></label><br><span class="description"><?php esc_html_e( 'Aus = Mails kommen wieder als einfacher Text bzw. im WooCommerce-Standard.', 'multichannel' ); ?></span></p>

			<h3><?php esc_html_e( 'Bilder', 'multichannel' ); ?></h3>
			<div class="mc-mail-media">
				<div><strong><?php esc_html_e( 'Logo (PNG, auf dunklem Grund)', 'multichannel' ); ?></strong><br>
					<img src="<?php echo esc_url( (string) $logo ); ?>" alt="" id="mc-logo-prev" style="max-width:200px;background:var(--mc-dark,#12111D);padding:8px;border-radius:8px;<?php echo $logo ? '' : 'display:none'; ?>">
					<input type="hidden" name="logo_id" value="<?php echo (int) $s['logo_id']; ?>" id="mc-logo-id">
					<p><button type="button" class="button mc-pick" data-target="logo"><?php esc_html_e( 'Logo wählen', 'multichannel' ); ?></button></p></div>
				<div><strong><?php esc_html_e( 'Hintergrundbild Kopf (wie der Hero)', 'multichannel' ); ?></strong><br>
					<img src="<?php echo esc_url( (string) $bg ); ?>" alt="" id="mc-bg-prev" style="max-width:200px;border-radius:8px;<?php echo $bg ? '' : 'display:none'; ?>">
					<input type="hidden" name="bg_id" value="<?php echo (int) $s['bg_id']; ?>" id="mc-bg-id">
					<p><button type="button" class="button mc-pick" data-target="bg"><?php esc_html_e( 'Bild wählen', 'multichannel' ); ?></button> <button type="button" class="button-link mc-clear" data-target="bg"><?php esc_html_e( 'entfernen', 'multichannel' ); ?></button></p></div>
			</div>
			<p class="description"><?php esc_html_e( 'Tipp: JPG oder PNG, keine WebP/SVG – viele Mail-Programme zeigen die nicht an.', 'multichannel' ); ?></p>

			<h3><?php esc_html_e( 'Farben', 'multichannel' ); ?></h3>
			<table class="form-table mc-mail-cols"><tbody>
			<?php foreach ( $cols as $k => $l ) : ?>
				<tr><th><label for="mc-c-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $l ); ?></label></th>
				<td><input type="color" name="<?php echo esc_attr( $k ); ?>" id="mc-c-<?php echo esc_attr( $k ); ?>" value="<?php echo esc_attr( strtolower( $s[ $k ] ) ); ?>"></td></tr>
			<?php endforeach; ?>
			</tbody></table>

			<h3><?php esc_html_e( 'Texte', 'multichannel' ); ?></h3>
			<p><label><input type="checkbox" class="mc-switch" name="show_event" value="1" <?php checked( ! empty( $s['show_event'] ) ); ?>> <?php esc_html_e( 'Zeile mit Datum und Ort im Kopf zeigen', 'multichannel' ); ?></label><br>
				<input type="text" name="event_line" class="large-text" value="<?php echo esc_attr( $s['event_line'] ); ?>"></p>
			<p><label><?php esc_html_e( 'Text im Fuß', 'multichannel' ); ?><br><input type="text" name="footer_text" class="large-text" value="<?php echo esc_attr( $s['footer_text'] ); ?>"></label></p>
			<p><label><?php esc_html_e( 'Weitere Links im Fuß (eine Zeile je Link: Text|Adresse). Impressum, Datenschutz und das Menü „Footer – Rechtliches“ stehen immer drin.', 'multichannel' ); ?><br><textarea name="footer_links" rows="4" class="large-text code"><?php echo esc_textarea( $s['footer_links'] ); ?></textarea></label></p>
			<p><label><?php esc_html_e( 'Knopf-Form', 'multichannel' ); ?>
				<select name="button"><option value="pill" <?php selected( $s['button'], 'pill' ); ?>><?php esc_html_e( 'Pille (ganz rund)', 'multichannel' ); ?></option><option value="round" <?php selected( $s['button'], 'round' ); ?>><?php esc_html_e( 'Eckig mit runden Ecken', 'multichannel' ); ?></option></select></label></p>
			<p><button class="button button-primary"><?php esc_html_e( 'Speichern', 'multichannel' ); ?></button></p>
		</form>

		<div class="mc-card mc-mail-side">
			<h2><?php esc_html_e( 'Live-Vorschau', 'multichannel' ); ?></h2>
			<p><label><?php esc_html_e( 'Beispiel', 'multichannel' ); ?>
				<select id="mc-sample"><option value="invite"><?php esc_html_e( 'Einladung Speaker/Aussteller', 'multichannel' ); ?></option><option value="contact"><?php esc_html_e( 'Kontaktanfrage', 'multichannel' ); ?></option><option value="reset"><?php esc_html_e( 'Passwort zurücksetzen', 'multichannel' ); ?></option></select></label></p>
			<iframe id="mc-mail-frame" title="<?php esc_attr_e( 'Vorschau', 'multichannel' ); ?>" style="width:100%;height:760px;border:1px solid #dcdcde;border-radius:10px;background:#fff"></iframe>
			<form method="post" action="<?php echo esc_url( $post ); ?>" style="margin-top:12px">
				<input type="hidden" name="action" value="mc_mail_test"><?php wp_nonce_field( 'mc_mail_test' ); ?>
				<input type="hidden" name="to" value=""><button class="button" data-mc-test="1"><?php esc_html_e( 'Testmail senden (mit gespeichertem Design)', 'multichannel' ); ?></button>
			</form>
			<p class="description"><?php esc_html_e( 'Die WooCommerce-Mails (Bestellung, Rechnung) nutzen dieselben Farben und das Logo. Ansehen: WooCommerce → Einstellungen → E-Mails → Vorschau.', 'multichannel' ); ?></p>
		</div>
	</div>
	<?php endif; ?>
</div>
<style>.mc-mail-grid{display:grid;grid-template-columns:minmax(320px,480px) 1fr;gap:20px;align-items:start}.mc-mail-media{display:flex;gap:24px;flex-wrap:wrap}.mc-mail-cols th{width:60%;font-weight:600}.mc-mail-cols input[type=color]{width:56px;height:34px;padding:0;border:1px solid #8c8f94;border-radius:6px}@media(max-width:1100px){.mc-mail-grid{grid-template-columns:1fr}}</style>
