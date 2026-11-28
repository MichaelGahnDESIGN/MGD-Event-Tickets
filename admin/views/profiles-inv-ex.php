<?php
// Felder im Einladen-Fenster nur für Aussteller (Teil von profiles.php) - Vars $partners $profiles
defined( 'ABSPATH' ) || exit;

$has = array();
foreach ( $profiles as $pp ) {
	if ( (int) $pp['partner_id'] ) {
		$has[ (int) $pp['partner_id'] ] = true;
	}
}
?>
<p><label><?php esc_html_e( 'Aussteller', 'multichannel' ); ?><br>
	<select name="link_id" id="mc-inv-link" required class="regular-text">
		<option value=""><?php esc_html_e( '– bitte wählen –', 'multichannel' ); ?></option>
		<option value="0"><?php esc_html_e( '➕ Neuen Aussteller erstellen', 'multichannel' ); ?></option>
		<optgroup label="<?php esc_attr_e( 'Aus der Aussteller-Liste', 'multichannel' ); ?>">
		<?php foreach ( $partners as $pt ) : if ( 'exhibitor' !== $pt['kind'] ) { continue; } ?>
			<option value="<?php echo (int) $pt['id']; ?>" <?php disabled( ! empty( $has[ (int) $pt['id'] ] ) ); ?>><?php echo esc_html( $pt['name'] . ( ! empty( $has[ (int) $pt['id'] ] ) ? ' – ' . __( 'hat schon ein Profil', 'multichannel' ) : '' ) ); ?></option>
		<?php endforeach; ?>
		</optgroup>
	</select></label></p>
<p id="mc-inv-newbox" hidden><label><?php esc_html_e( 'Name des neuen Ausstellers (Firma)', 'multichannel' ); ?><br><input type="text" name="name" class="regular-text" maxlength="120" id="mc-inv-name"></label>
	<span class="description"><br><?php esc_html_e( 'Daraus wird auch der Eintrag in „Sponsoren & Aussteller“.', 'multichannel' ); ?></span></p>
<script>
(function(){
	var s=document.getElementById('mc-inv-link'),b=document.getElementById('mc-inv-newbox'),n=document.getElementById('mc-inv-name');
	function sw(){var neu=s.value==='0';b.hidden=!neu;n.required=neu;if(!neu){n.value='';}}
	s.addEventListener('change',sw);sw();
})();
</script>
