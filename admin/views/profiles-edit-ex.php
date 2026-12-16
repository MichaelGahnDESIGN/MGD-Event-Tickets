<?php
// Aussteller anlegen/bearbeiten (Team) - Var $edit_id
defined( 'ABSPATH' ) || exit;

$p   = $edit_id ? MC_Profiles::get( $edit_id ) : null;
$p   = $p ? $p : array_fill_keys( array( 'company', 'text', 'website' ), '' ) + array( 'logo_id' => 0, 'socials' => '[]', 'published' => 1, 'id' => 0, 'mode' => 'link', 'user_id' => 0, 'partner_id' => 0 );
$soc = MC_Profiles::links( $p );
$u   = (int) $p['user_id'] ? get_userdata( (int) $p['user_id'] ) : null;
$pt  = (int) $p['partner_id'] ? MC_Partners::get( (int) $p['partner_id'] ) : null;
$tier = $pt ? (string) $pt['tier'] : 'aussteller';
$logo = (int) $p['logo_id'] ? (string) wp_get_attachment_image_url( (int) $p['logo_id'], 'medium' ) : '';
wp_enqueue_media();
?>
<div class="wrap mc-wrap">
	<header class="mc-head"><h1><?php echo esc_html( $edit_id ? __( 'Aussteller bearbeiten', 'multichannel' ) : __( 'Aussteller hinzufügen', 'multichannel' ) ); ?></h1><span class="mc-pill"><?php echo esc_html( 'v' . MC_VERSION ); ?></span></header>
	<?php MC_Actions::show_flash(); ?>
	<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=mc-profile-ex' ) ); ?>">← <?php esc_html_e( 'Zurück zur Aussteller-Liste', 'multichannel' ); ?></a></p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mc-card" style="max-width:820px">
		<input type="hidden" name="action" value="mc_ex_save"><input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>"><?php wp_nonce_field( 'mc_ex_save' ); ?>
		<p><label><strong><?php esc_html_e( 'Firmenname', 'multichannel' ); ?> *</strong><br><input type="text" name="company" class="large-text" value="<?php echo esc_attr( $p['company'] ); ?>" required maxlength="120"></label></p>
		<p><label><strong><?php esc_html_e( 'Website', 'multichannel' ); ?></strong><br><input type="text" name="website" class="large-text" value="<?php echo esc_attr( $p['website'] ); ?>" placeholder="https://"></label></p>
		<div><strong><?php esc_html_e( 'Logo', 'multichannel' ); ?></strong><br>
			<div id="mc-lg-box" style="display:inline-block;padding:18px;border:1px solid #e5e7eb;border-radius:8px;background:#fff"><img src="<?php echo esc_url( $logo ); ?>" id="mc-lg-prev" alt="" style="max-width:200px;max-height:90px;<?php echo $logo ? '' : 'display:none'; ?>"></div>
			<input type="hidden" name="logo_id" id="mc-lg-id" value="<?php echo (int) $p['logo_id']; ?>">
			<p><button type="button" class="button mc-pickimg" data-t="lg"><?php esc_html_e( 'Logo wählen', 'multichannel' ); ?></button> <button type="button" class="button-link mc-clrimg" data-t="lg"><?php esc_html_e( 'entfernen', 'multichannel' ); ?></button></p></div>
		<p><strong><?php esc_html_e( 'Aussteller oder Rollup', 'multichannel' ); ?></strong><br>
			<label><input type="radio" name="tier" value="aussteller" <?php checked( $tier, 'aussteller' ); ?>> <?php esc_html_e( 'Aussteller (weiße Box)', 'multichannel' ); ?></label> &nbsp;
			<label><input type="radio" name="tier" value="rollup" <?php checked( $tier, 'rollup' ); ?>> <?php esc_html_e( 'Rollup (auch weiße Box, nur eigener Filter)', 'multichannel' ); ?></label></p>
		<p><strong><?php esc_html_e( 'Anzeige', 'multichannel' ); ?></strong><br>
			<label><input type="radio" name="mode" value="link" <?php checked( $p['mode'], 'link' ); ?>> <?php esc_html_e( 'Nur Link zur Website', 'multichannel' ); ?></label><br>
			<label><input type="radio" name="mode" value="profile" <?php checked( $p['mode'], 'profile' ); ?>> <?php esc_html_e( 'Eigene Profilseite (mit Text und Social Media)', 'multichannel' ); ?></label></p>
		<div><strong><?php esc_html_e( 'Text über die Firma', 'multichannel' ); ?></strong><?php MC_Profile_Text::editor( 'mc-pt-ex', (string) $p['text'], true ); ?></div>
		<h3><?php esc_html_e( 'Social Media (optional)', 'multichannel' ); ?></h3>
		<?php foreach ( MC_Profiles::socials() as $k => $s ) : ?><p><label><?php echo esc_html( $s[0] ); ?><br><input type="text" name="soc[<?php echo esc_attr( $k ); ?>]" class="large-text" value="<?php echo esc_attr( $soc[ $k ] ?? '' ); ?>" placeholder="https://<?php echo esc_attr( $s[1] ); ?>/…"></label></p><?php endforeach; ?>
		<?php MC_Profile_Account::box( $p, 'exhibitor' ); ?>
		<p><label><input type="checkbox" name="hide" value="1" <?php checked( isset( $p['visible'] ) && ! (int) $p['visible'] ); ?>> <strong><?php esc_html_e( 'Verstecken (überall ausblenden: Logo-Raster und Profilseite)', 'multichannel' ); ?></strong></label></p>
		<p><label><input type="checkbox" name="published" value="1" <?php checked( ! empty( $p['published'] ) ); ?>> <strong><?php esc_html_e( 'Veröffentlicht (im Logo-Raster sichtbar)', 'multichannel' ); ?></strong></label></p>
		<p><button class="button button-primary button-large"><?php esc_html_e( 'Speichern', 'multichannel' ); ?></button></p>
	</form>
</div>
<script>
(function(){
	function pick(t){var m=wp.media({title:'Bild wählen',library:{type:'image/svg+xml'},multiple:false});m.on('select',function(){var a=m.state().get('selection').first().toJSON();if(a.mime!=='image/svg+xml'){alert('Aussteller-Logos bitte nur als SVG.');return;}document.getElementById('mc-'+t+'-id').value=a.id;var i=document.getElementById('mc-'+t+'-prev');i.src=(a.sizes&&a.sizes.medium?a.sizes.medium.url:a.url);i.style.display='';});m.open();}
	document.querySelectorAll('.mc-pickimg').forEach(function(b){b.addEventListener('click',function(){pick(b.getAttribute('data-t'));});});
	document.querySelectorAll('.mc-clrimg').forEach(function(b){b.addEventListener('click',function(){var t=b.getAttribute('data-t');document.getElementById('mc-'+t+'-id').value=0;document.getElementById('mc-'+t+'-prev').style.display='none';});});
})();
</script>
