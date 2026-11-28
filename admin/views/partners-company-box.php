<?php
// Box "Firma & Rollen" beim Bearbeiten (Teil von partners.php) - Vars $id $r $post $pks
defined( 'ABSPATH' ) || exit;

$cur   = MC_Partners::get( (int) $id );
$group = $cur ? MC_Partner_Company::group( $cur ) : array();
$have  = array();
foreach ( $group as $g ) {
	if ( ! isset( $have[ $g['kind'] ] ) ) {
		$have[ $g['kind'] ] = $g;
	}
}
$others = array();
foreach ( MC_Partners::all( array() ) as $o ) {
	if ( (int) $o['id'] !== (int) $id && ( ! (int) $cur['company_id'] || (int) $o['company_id'] !== (int) $cur['company_id'] ) ) {
		$others[] = $o;
	}
}
?>
<section class="mc-card mc-pc" id="mc-pc">
	<h2><?php esc_html_e( 'Rollen', 'multichannel' ); ?></h2>
	<p class="description"><?php esc_html_e( 'Haken setzen = die Firma hat diese Rolle. Name, Logo und Website gelten für alle Rollen. Paket, Jahr, Position, Rollup (eigener Filter auf der Seite) und „sichtbar“ stellst du je Rolle ein.', 'multichannel' ); ?></p>
	<form method="post" action="<?php echo esc_url( $post ); ?>" id="mc-pc-form">
		<input type="hidden" name="action" value="mc_pc_roles"><input type="hidden" name="id" value="<?php echo (int) $id; ?>"><?php wp_nonce_field( 'mc_pc_roles' ); ?>
		<div class="mc-pc-wrap"><table class="mc-pc-tbl"><thead><tr><th><?php esc_html_e( 'Rolle', 'multichannel' ); ?></th><th><?php esc_html_e( 'Paket', 'multichannel' ); ?></th><th><?php esc_html_e( 'Jahr', 'multichannel' ); ?></th><th><?php esc_html_e( 'Pos.', 'multichannel' ); ?></th><th title="<?php esc_attr_e( 'eigener Filter im Frontend', 'multichannel' ); ?>"><?php esc_html_e( 'Rollup', 'multichannel' ); ?></th><th><?php esc_html_e( 'sichtbar', 'multichannel' ); ?></th><th></th></tr></thead><tbody>
		<?php foreach ( MC_Partners::kinds() as $k => $label ) :
			$g  = $have[ $k ] ?? null;
			$dv = $g ?? array( 'package_id' => 0, 'event_year' => (int) $cur['event_year'], 'sort_order' => 0, 'visible' => 1, 'tier' => 'aussteller', 'id' => 0 );
			?>
			<tr class="mc-pc-row<?php echo $g ? ' is-on' : ''; ?>" data-had="<?php echo $g ? 1 : 0; ?>">
				<td><label><input type="checkbox" name="role[<?php echo esc_attr( $k ); ?>]" value="1" class="mc-pc-on" <?php checked( (bool) $g ); ?>> <strong><?php echo esc_html( $label ); ?></strong></label></td>
				<td><select name="pk[<?php echo esc_attr( $k ); ?>]"><option value="0">–</option><?php foreach ( $pks as $p ) : ?><option value="<?php echo (int) $p['id']; ?>" <?php selected( (int) $dv['package_id'], (int) $p['id'] ); ?>><?php echo esc_html( $p['name'] ); ?></option><?php endforeach; ?></select></td>
				<td><input type="number" name="yr[<?php echo esc_attr( $k ); ?>]" value="<?php echo (int) $dv['event_year']; ?>" class="mc-pc-n"></td>
				<td><input type="number" min="0" name="so[<?php echo esc_attr( $k ); ?>]" value="<?php echo (int) $dv['sort_order']; ?>" class="mc-pc-n" title="<?php esc_attr_e( '0 = alphabetisch, Zahl = steht vorne', 'multichannel' ); ?>"></td>
				<td><input type="checkbox" name="ru[<?php echo esc_attr( $k ); ?>]" value="1" <?php checked( 'rollup' === ( $dv['tier'] ?? '' ) ); ?>></td>
				<td><input type="checkbox" name="vi[<?php echo esc_attr( $k ); ?>]" value="1" <?php checked( ! empty( $dv['visible'] ) ); ?>></td>
				<td><?php if ( $g && (int) $g['id'] !== (int) $id ) : ?><a href="<?php echo esc_url( admin_url( 'admin.php?page=mc-partner&edit=' . (int) $g['id'] ) ); ?>"><?php esc_html_e( 'öffnen', 'multichannel' ); ?></a><?php elseif ( $g ) : ?><em><?php esc_html_e( 'hier', 'multichannel' ); ?></em><?php endif; ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody></table></div>
		<p><button class="button button-primary"><?php esc_html_e( 'Rollen speichern', 'multichannel' ); ?></button> <span class="description"><?php esc_html_e( 'Haken entfernen = Rolle aus der Liste löschen (Profil bleibt).', 'multichannel' ); ?></span></p>
	</form>

	<?php if ( $others || (int) $cur['company_id'] ) : ?>
	<details class="mc-pc-more"><summary><?php esc_html_e( 'Mit anderem Eintrag verbinden', 'multichannel' ); ?></summary>
		<?php if ( $others ) : ?>
		<form method="post" action="<?php echo esc_url( $post ); ?>"><input type="hidden" name="action" value="mc_pc_link"><input type="hidden" name="id" value="<?php echo (int) $id; ?>"><?php wp_nonce_field( 'mc_pc_link' ); ?>
			<p><label><?php esc_html_e( 'Ist dieselbe Firma wie …', 'multichannel' ); ?> <select name="target" required><option value=""><?php esc_html_e( '– Eintrag wählen –', 'multichannel' ); ?></option>
				<?php foreach ( $others as $o ) : ?><option value="<?php echo (int) $o['id']; ?>"><?php echo esc_html( $o['name'] . ' – ' . ( MC_Partners::kinds()[ $o['kind'] ] ?? $o['kind'] ) ); ?></option><?php endforeach; ?></select></label>
				<button class="button" onclick="return confirm('<?php echo esc_js( __( 'Name, Logo und Website dieses Eintrags werden von dem gewählten Eintrag übernommen. Fortfahren?', 'multichannel' ) ); ?>');"><?php esc_html_e( 'Verbinden', 'multichannel' ); ?></button></p></form>
		<?php endif; ?>
		<?php if ( (int) $cur['company_id'] ) : ?>
		<form method="post" action="<?php echo esc_url( $post ); ?>"><input type="hidden" name="action" value="mc_pc_unlink"><input type="hidden" name="id" value="<?php echo (int) $id; ?>"><?php wp_nonce_field( 'mc_pc_unlink' ); ?>
			<p><button class="button-link"><?php esc_html_e( 'Diesen Eintrag wieder von der Firma lösen', 'multichannel' ); ?></button></p></form>
		<?php endif; ?>
	</details>
	<?php endif; ?>
</section>
<script>
(function(){
	var f=document.getElementById('mc-pc-form');
	[].forEach.call(f.querySelectorAll('.mc-pc-on'),function(c){c.addEventListener('change',function(){c.closest('tr').classList.toggle('is-on',c.checked);});});
	f.addEventListener('submit',function(e){
		var rm=[].filter.call(f.querySelectorAll('.mc-pc-row'),function(r){return r.getAttribute('data-had')==='1'&&!r.querySelector('.mc-pc-on').checked;});
		if(rm.length&&!confirm('Entfernte Rollen werden aus der Liste gelöscht (Profile bleiben). Fortfahren?')){e.preventDefault();}
	});
})();
</script>
