<?php
// Partner Pakete, kommt aus partners.php (Vars $edit $base $post $pks)
defined( 'ABSPATH' ) || exit;

if ( '' !== $edit ) :
	$id = ( 'new' === $edit ) ? 0 : absint( $edit );
	$r  = wp_parse_args( $id ? MC_Partners::package( $id ) : null, array( 'name' => '', 'sort_order' => count( $pks ) + 1, 'logo_size' => 150 ) );
	?>
	<section class="mc-card">
		<h2><?php echo $id ? esc_html__( 'Paket bearbeiten', 'multichannel' ) : esc_html__( 'Neues Paket', 'multichannel' ); ?></h2>
		<form method="post" action="<?php echo esc_url( $post ); ?>" class="mc-form">
			<input type="hidden" name="action" value="mc_pt_save_package"><input type="hidden" name="id" value="<?php echo esc_attr( $id ); ?>"><?php wp_nonce_field( 'mc_pt_save_package' ); ?>
			<label><?php esc_html_e( 'Name (z. B. Premium-Partner)', 'multichannel' ); ?><input type="text" name="name" value="<?php echo esc_attr( $r['name'] ); ?>" required></label>
			<label><?php esc_html_e( 'Reihenfolge (kleine Zahl zuerst)', 'multichannel' ); ?><input type="number" name="sort_order" value="<?php echo esc_attr( (int) $r['sort_order'] ); ?>"></label>
			<label><?php esc_html_e( 'Logo-Breite im Raster (Pixel, 60 bis 400)', 'multichannel' ); ?><input type="number" name="logo_size" min="60" max="400" value="<?php echo esc_attr( (int) $r['logo_size'] ); ?>"></label>
			<p class="mc-wide"><button class="button button-primary"><?php esc_html_e( 'Speichern', 'multichannel' ); ?></button> <a class="button" href="<?php echo esc_url( add_query_arg( 'tab', 'packages', $base ) ); ?>"><?php esc_html_e( 'Abbrechen', 'multichannel' ); ?></a></p>
		</form>
	</section>
<?php else : ?>
	<section class="mc-card">
		<div class="mc-row"><h2><?php esc_html_e( 'Pakete', 'multichannel' ); ?></h2><a class="button button-primary" href="<?php echo esc_url( add_query_arg( array( 'tab' => 'packages', 'edit' => 'new' ), $base ) ); ?>"><?php esc_html_e( 'Neues Paket', 'multichannel' ); ?></a></div>
		<p class="mc-muted"><?php esc_html_e( 'Ein Paket legt fest, in welcher Reihenfolge die Partner stehen und wie groß ihr Logo ist (z. B. Premium-Partner groß und zuerst).', 'multichannel' ); ?></p>
		<div class="mc-table-wrap"><table class="mc-table"><thead><tr><th>#</th><th><?php esc_html_e( 'Name', 'multichannel' ); ?></th><th><?php esc_html_e( 'Logo-Breite', 'multichannel' ); ?></th><th></th></tr></thead><tbody>
		<?php foreach ( $pks as $p ) : ?>
			<tr><td><?php echo esc_html( (int) $p['sort_order'] ); ?></td><td><strong><?php echo esc_html( $p['name'] ); ?></strong></td><td><?php echo esc_html( (int) $p['logo_size'] . ' px' ); ?></td>
				<td class="mc-actions"><a class="button" href="<?php echo esc_url( add_query_arg( array( 'tab' => 'packages', 'edit' => (int) $p['id'] ), $base ) ); ?>"><?php esc_html_e( 'Bearbeiten', 'multichannel' ); ?></a>
					<form method="post" action="<?php echo esc_url( $post ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Wirklich löschen?', 'multichannel' ) ); ?>');"><input type="hidden" name="action" value="mc_pt_delete_package"><input type="hidden" name="id" value="<?php echo esc_attr( (int) $p['id'] ); ?>"><?php wp_nonce_field( 'mc_pt_delete_package' ); ?><button class="button"><?php esc_html_e( 'Löschen', 'multichannel' ); ?></button></form></td></tr>
		<?php endforeach; ?>
		</tbody></table></div>
	</section>
<?php endif; ?>
