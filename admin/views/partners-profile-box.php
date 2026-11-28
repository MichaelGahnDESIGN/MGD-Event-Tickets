<?php
// Box "Verlinkung im Logo-Raster" beim Aussteller bearbeiten (Teil von partners.php) - Vars $id $r $post
defined( 'ABSPATH' ) || exit;

$st   = MC_Partner_Profile::state( (int) $id );
$prof = $st['profile'];
$mode = $prof && 'profile' === $prof['mode'] ? 'profile' : 'link';
$free = array();
if ( ! $prof ) {
	foreach ( MC_Profiles::all( MC_Profiles::EXHIBITOR ) as $pp ) {
		$cur = (int) $pp['partner_id'] ? MC_Partners::get( (int) $pp['partner_id'] ) : null;
		$free[] = array( 'id' => (int) $pp['id'], 'label' => $pp['name'] . ( $cur ? ' – ' . sprintf( /* translators: %s: Name */ __( 'hängt aktuell an „%s“', 'multichannel' ), $cur['name'] ) : '' ) );
	}
}
$edit = static fn( $p ) => admin_url( 'admin.php?page=mc-profile-ex&edit=' . (int) $p['id'] );
?>
<section class="mc-card mc-pp" id="mc-pp">
	<h2><?php esc_html_e( 'Verlinkung im Logo-Raster', 'multichannel' ); ?></h2>
	<p class="description"><?php esc_html_e( 'Wohin soll das Logo auf der Webseite führen?', 'multichannel' ); ?></p>
	<p><label><input type="radio" name="mc-pp-m" value="link" <?php checked( $mode, 'link' ); ?>> <strong><?php esc_html_e( 'Website-Link', 'multichannel' ); ?></strong> – <?php esc_html_e( 'das Logo führt auf den Link zur Website (Feld oben).', 'multichannel' ); ?></label><br>
		<label><input type="radio" name="mc-pp-m" value="profile" <?php checked( $mode, 'profile' ); ?>> <strong><?php esc_html_e( 'Profil', 'multichannel' ); ?></strong> – <?php esc_html_e( 'das Logo führt auf eine eigene Profilseite.', 'multichannel' ); ?></label></p>

	<div id="mc-pp-link" <?php echo 'link' === $mode ? '' : 'hidden'; ?>>
		<?php if ( $prof ) : ?>
			<form method="post" action="<?php echo esc_url( $post ); ?>"><input type="hidden" name="action" value="mc_pp_mode"><input type="hidden" name="id" value="<?php echo (int) $id; ?>"><input type="hidden" name="mode" value="link"><?php wp_nonce_field( 'mc_pp_mode' ); ?>
				<p><button class="button button-primary"><?php esc_html_e( 'Als Website-Link speichern', 'multichannel' ); ?></button> <span class="description"><?php esc_html_e( 'Das Profil bleibt erhalten, nur das Logo führt auf die Website.', 'multichannel' ); ?></span></p></form>
		<?php else : ?>
			<p class="description"><?php esc_html_e( 'Das ist der Standard. Nichts weiter zu tun, die Adresse steht oben im Feld „Link zur Website“.', 'multichannel' ); ?></p>
		<?php endif; ?>
	</div>

	<div id="mc-pp-profile" <?php echo 'profile' === $mode ? '' : 'hidden'; ?>>
		<?php if ( $prof ) : ?>
			<p><?php echo esc_html( sprintf( /* translators: 1: Name, 2: Status */ __( 'Profil: %1$s (%2$s)', 'multichannel' ), $prof['name'], empty( $prof['published'] ) ? __( 'Entwurf', 'multichannel' ) : __( 'veröffentlicht', 'multichannel' ) ) ); ?>
				<a class="button" href="<?php echo esc_url( $edit( $prof ) ); ?>"><?php esc_html_e( 'Profil bearbeiten', 'multichannel' ); ?></a>
				<a class="button" target="_blank" rel="noopener" href="<?php echo esc_url( MC_Profiles::url( $prof ) ); ?>"><?php esc_html_e( 'Vorschau', 'multichannel' ); ?></a></p>
			<?php if ( 'profile' !== $prof['mode'] ) : ?>
				<form method="post" action="<?php echo esc_url( $post ); ?>"><input type="hidden" name="action" value="mc_pp_mode"><input type="hidden" name="id" value="<?php echo (int) $id; ?>"><input type="hidden" name="mode" value="profile"><?php wp_nonce_field( 'mc_pp_mode' ); ?>
					<p><button class="button button-primary"><?php esc_html_e( 'Logo auf die Profilseite führen lassen', 'multichannel' ); ?></button></p></form>
			<?php endif; ?>
		<?php else : ?>
			<?php if ( $free ) : ?>
				<form method="post" action="<?php echo esc_url( $post ); ?>"><input type="hidden" name="action" value="mc_pp_assign"><input type="hidden" name="id" value="<?php echo (int) $id; ?>"><?php wp_nonce_field( 'mc_pp_assign' ); ?>
					<p><label><?php esc_html_e( 'Vorhandenes Profil zuweisen', 'multichannel' ); ?><br><select name="profile_id" class="regular-text" required><option value=""><?php esc_html_e( '– bitte wählen –', 'multichannel' ); ?></option>
						<?php foreach ( $free as $o ) : ?><option value="<?php echo (int) $o['id']; ?>"><?php echo esc_html( $o['label'] ); ?></option><?php endforeach; ?></select></label>
						<button class="button"><?php esc_html_e( 'Zuweisen', 'multichannel' ); ?></button><br><span class="description"><?php esc_html_e( 'Name, Logo und Website dieses Eintrags folgen danach dem Profil.', 'multichannel' ); ?></span></p></form>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( $post ); ?>"><input type="hidden" name="action" value="mc_inv_send"><input type="hidden" name="kind" value="exhibitor"><input type="hidden" name="link_id" value="<?php echo (int) $id; ?>"><input type="hidden" name="name" value="<?php echo esc_attr( $r['name'] ); ?>"><?php wp_nonce_field( 'mc_inv_send' ); ?>
				<p><label><?php esc_html_e( 'Oder Einladung zum Profil senden an', 'multichannel' ); ?><br><input type="email" name="email" class="regular-text" required placeholder="name@firma.de"></label>
					<button class="button button-primary"><?php esc_html_e( 'Einladung senden', 'multichannel' ); ?></button>
					<?php if ( 'eingeladen' === $st['st'] ) : ?><br><span class="description"><?php echo esc_html( sprintf( /* translators: %s: Datum */ __( 'Zuletzt eingeladen am %s.', 'multichannel' ), wp_date( 'd.m.Y', strtotime( $st['sent'] ) ) ) ); ?></span><?php endif; ?></p></form>
		<?php endif; ?>
	</div>
</section>
<script>
(function(){
	var l=document.getElementById('mc-pp-link'),p=document.getElementById('mc-pp-profile');
	[].forEach.call(document.querySelectorAll('input[name="mc-pp-m"]'),function(r){r.addEventListener('change',function(){l.hidden=r.value!=='link';p.hidden=r.value!=='profile';});});
})();
</script>
