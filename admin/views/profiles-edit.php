<?php
// Speaker anlegen/bearbeiten (Team) - Vars $title, $edit_id
defined( 'ABSPATH' ) || exit;

$p   = $edit_id ? MC_Profiles::get( $edit_id ) : null;
$p   = $p ? $p : array_fill_keys( array( 'name', 'company', 'text', 'website', 'talk_title', 'talk_stage', 'talk_time', 'talk_link', 'talk_link_label' ), '' ) + array( 'photo_id' => 0, 'logo_id' => 0, 'socials' => '[]', 'published' => 1, 'id' => 0 );
$soc = MC_Profiles::links( $p );
$img = static fn( $id ) => $id ? (string) wp_get_attachment_image_url( (int) $id, 'medium' ) : '';
$stg = MC_Program::stages();
wp_enqueue_media();
?>
<div class="wrap mc-wrap">
	<header class="mc-head"><h1><?php echo esc_html( $edit_id ? __( 'Speaker bearbeiten', 'multichannel' ) : __( 'Speaker anlegen', 'multichannel' ) ); ?></h1><span class="mc-pill"><?php echo esc_html( 'v' . MC_VERSION ); ?></span></header>
	<?php MC_Actions::show_flash(); ?>
	<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=mc-profile' ) ); ?>">← <?php esc_html_e( 'Zurück zur Speaker-Liste', 'multichannel' ); ?></a></p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mc-card" style="max-width:820px">
		<input type="hidden" name="action" value="mc_spk_save"><input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>"><?php wp_nonce_field( 'mc_spk_save' ); ?>
		<p><label><strong><?php esc_html_e( 'Name', 'multichannel' ); ?> *</strong><br><input type="text" name="name" class="large-text" value="<?php echo esc_attr( $p['name'] ); ?>" required maxlength="120"></label></p>
		<p><label><strong><?php esc_html_e( 'Firma', 'multichannel' ); ?></strong><br><input type="text" name="company" class="large-text" value="<?php echo esc_attr( $p['company'] ); ?>" maxlength="120"></label></p>
		<p><label><strong><?php esc_html_e( 'Kontakt-E-Mail (intern)', 'multichannel' ); ?></strong><br><input type="email" name="internal_contact_email" class="large-text" maxlength="254" autocomplete="off" value="<?php echo esc_attr( MC_Speaker_Contact::get( (int) $p['id'] ) ); ?>"></label><br><span class="description"><?php esc_html_e( 'Optional. Nur für das Veranstaltungsteam im Backend sichtbar. Beim Speichern wird weder ein Konto angelegt noch eine Einladung verschickt.', 'multichannel' ); ?></span></p>
		<div class="mc-mail-media">
			<div><strong><?php esc_html_e( 'Foto', 'multichannel' ); ?></strong><br>
				<img src="<?php echo esc_url( $img( $p['photo_id'] ) ); ?>" id="mc-ph-prev" alt="" style="width:120px;height:120px;object-fit:cover;border-radius:50%;<?php echo $p['photo_id'] ? '' : 'display:none'; ?>">
				<input type="hidden" name="photo_id" id="mc-ph-id" value="<?php echo (int) $p['photo_id']; ?>">
				<p><button type="button" class="button mc-pickimg" data-t="ph"><?php esc_html_e( 'Foto wählen', 'multichannel' ); ?></button> <button type="button" class="button-link mc-clrimg" data-t="ph"><?php esc_html_e( 'entfernen', 'multichannel' ); ?></button></p></div>
			<div><strong><?php esc_html_e( 'Firmenlogo (optional)', 'multichannel' ); ?></strong><br>
				<img src="<?php echo esc_url( $img( $p['logo_id'] ) ); ?>" id="mc-lg-prev" alt="" style="max-width:160px;<?php echo $p['logo_id'] ? '' : 'display:none'; ?>">
				<input type="hidden" name="logo_id" id="mc-lg-id" value="<?php echo (int) $p['logo_id']; ?>">
				<p><button type="button" class="button mc-pickimg" data-t="lg"><?php esc_html_e( 'Logo wählen', 'multichannel' ); ?></button> <button type="button" class="button-link mc-clrimg" data-t="lg"><?php esc_html_e( 'entfernen', 'multichannel' ); ?></button></p></div>
		</div>
		<div><strong><?php esc_html_e( 'Text über den Speaker', 'multichannel' ); ?></strong><?php MC_Profile_Text::editor( 'mc-pt-spk', (string) $p['text'], true ); ?></div>
		<p><label><strong><?php esc_html_e( 'Website', 'multichannel' ); ?></strong><br><input type="text" name="website" class="large-text" value="<?php echo esc_attr( $p['website'] ); ?>" placeholder="https://"></label></p>
		<h3><?php esc_html_e( 'Vortrag', 'multichannel' ); ?></h3>
		<p><label><?php esc_html_e( 'Thema', 'multichannel' ); ?><br><input type="text" name="talk_title" class="large-text" value="<?php echo esc_attr( $p['talk_title'] ); ?>" maxlength="180"></label></p>
		<div><strong><?php esc_html_e( 'Beschreibung des Vortrags', 'multichannel' ); ?></strong><?php MC_Profile_Text::editor( 'mc-pt-desc', (string) ( $p['talk_desc'] ?? '' ), true, 8, 'talk_desc' ); ?></div>
		<p><label><?php esc_html_e( 'Stage', 'multichannel' ); ?> <select name="talk_stage"><option value=""><?php esc_html_e( 'noch offen', 'multichannel' ); ?></option><?php foreach ( $stg as $st ) : ?><option value="<?php echo esc_attr( $st['name'] ); ?>" <?php selected( $p['talk_stage'], $st['name'] ); ?>><?php echo esc_html( $st['name'] ); ?></option><?php endforeach; ?></select></label>
			&nbsp; <label><?php esc_html_e( 'Zeit', 'multichannel' ); ?> <input type="text" name="talk_time" value="<?php echo esc_attr( $p['talk_time'] ); ?>" placeholder="11:30 – 12:00 Uhr" maxlength="100"></label></p>
		<p><label><?php esc_html_e( 'Link zu Downloads (optional)', 'multichannel' ); ?><br><input type="text" name="talk_link" class="large-text" value="<?php echo esc_attr( $p['talk_link'] ); ?>" placeholder="https://"></label></p>
		<p><label><?php esc_html_e( 'Beschriftung des Links (optional)', 'multichannel' ); ?><br><input type="text" name="talk_link_label" class="regular-text" value="<?php echo esc_attr( $p['talk_link_label'] ); ?>"></label></p>
		<h3><?php esc_html_e( 'Social Media (optional)', 'multichannel' ); ?></h3>
		<?php foreach ( MC_Profiles::socials() as $k => $s ) : ?><p><label><?php echo esc_html( $s[0] ); ?><br><input type="text" name="soc[<?php echo esc_attr( $k ); ?>]" class="large-text" value="<?php echo esc_attr( $soc[ $k ] ?? '' ); ?>" placeholder="https://<?php echo esc_attr( $s[1] ); ?>/…"></label></p><?php endforeach; ?>
		<?php MC_Profile_Account::box( $p, 'speaker' ); ?>
		<p><label><input type="checkbox" name="published" value="1" <?php checked( ! empty( $p['published'] ) ); ?>> <strong><?php esc_html_e( 'Veröffentlicht (auf Speaker-Seite und Übersicht sichtbar)', 'multichannel' ); ?></strong></label></p>
		<p><button class="button button-primary button-large"><?php esc_html_e( 'Speichern', 'multichannel' ); ?></button></p>
	</form>
</div>
<script>
(function(){
	function pick(t){var m=wp.media({title:'Bild wählen',library:{type:t==='lg'?['image/svg+xml','image/png']:'image'},multiple:false});m.on('select',function(){var a=m.state().get('selection').first().toJSON();if(t==='lg'&&['image/svg+xml','image/png'].indexOf(a.mime)<0){alert('Speaker-Logos bitte als SVG oder PNG.');return;}document.getElementById('mc-'+t+'-id').value=a.id;var i=document.getElementById('mc-'+t+'-prev');i.src=(a.sizes&&a.sizes.medium?a.sizes.medium.url:a.url);i.style.display='';});m.open();}
	document.querySelectorAll('.mc-pickimg').forEach(function(b){b.addEventListener('click',function(){pick(b.getAttribute('data-t'));});});
	document.querySelectorAll('.mc-clrimg').forEach(function(b){b.addEventListener('click',function(){var t=b.getAttribute('data-t');document.getElementById('mc-'+t+'-id').value=0;document.getElementById('mc-'+t+'-prev').style.display='none';});});
})();
</script>
