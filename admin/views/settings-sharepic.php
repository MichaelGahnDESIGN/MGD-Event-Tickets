<?php
// Settings Karte - SharePic, aus settings.php
defined( 'ABSPATH' ) || exit;
$fid = MC_Sharepic::frame_id();
$url = MC_Sharepic::frame_url();
?>
<section class="mc-card" id="mc-sharepic">
	<h2><?php esc_html_e( 'SharePic', 'multichannel' ); ?></h2>
	<p class="mc-muted"><?php esc_html_e( 'Der SharePic-Generator steht auf der Seite „Mein SharePic“ (Shortcode [mc_sharepic]). Besucher laden ein Foto, der Rahmen wird darübergelegt. Das Foto bleibt im Browser, es wird nichts hochgeladen. Der runde Ausschnitt wird automatisch aus dem Rahmen gemessen, für ein neues Jahr reicht also ein neuer Rahmen (PNG mit durchsichtigem Loch, 1080 × 1350 Pixel).', 'multichannel' ); ?></p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="mc_save_sharepic"><?php wp_nonce_field( 'mc_save_sharepic' ); ?>
		<p><strong><?php esc_html_e( 'Rahmen', 'multichannel' ); ?></strong><br>
			<img id="mc-sp-prev" src="<?php echo esc_url( $url ); ?>" alt="" style="max-width:160px;height:auto;background:#ddd;border-radius:8px;display:<?php echo $url ? 'block' : 'none'; ?>;margin:6px 0">
			<input type="hidden" name="sharepic_frame" id="mc-sp-id" value="<?php echo esc_attr( (string) $fid ); ?>">
			<button type="button" class="button" id="mc-sp-pick"><?php esc_html_e( 'Rahmen aus der Mediathek wählen', 'multichannel' ); ?></button></p>
		<p><label><?php esc_html_e( 'Hashtags', 'multichannel' ); ?><br><input type="text" name="sharepic_tags" class="regular-text" value="<?php echo esc_attr( (string) MC_DB::setting( 'sharepic_tags', '' ) ); ?>" placeholder="<?php echo esc_attr( MC_Event::hashtags() ); ?>"></label></p>
		<p><label><?php esc_html_e( 'Vorschlag für den Beitrag ({tags} wird durch die Hashtags ersetzt)', 'multichannel' ); ?><br><textarea name="sharepic_text" rows="3" class="large-text" placeholder="<?php echo esc_attr( MC_Sharepic::text() ); ?>"><?php echo esc_textarea( (string) MC_DB::setting( 'sharepic_text', '' ) ); ?></textarea></label><br>
			<span class="mc-muted"><?php esc_html_e( 'Leer lassen = Standardtext.', 'multichannel' ); ?></span></p>
		<p><button class="button button-primary"><?php esc_html_e( 'Speichern', 'multichannel' ); ?></button></p>
	</form>
	<script>
	(function(){var b=document.getElementById('mc-sp-pick');if(!b||!window.wp||!wp.media){return;}var f;
	b.addEventListener('click',function(e){e.preventDefault();if(!f){f=wp.media({title:'Rahmen wählen',button:{text:'Diesen Rahmen nehmen'},library:{type:['image']},multiple:false});
	f.on('select',function(){var a=f.state().get('selection').first().toJSON();document.getElementById('mc-sp-id').value=a.id;var p=document.getElementById('mc-sp-prev');p.src=a.url;p.style.display='block';});}f.open();});})();
	</script>
</section>
