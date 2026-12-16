<?php
// Programm - Reiter Stages + Sprecher, aus program.php (Vars $tab $edit $base)
defined( 'ABSPATH' ) || exit;

$post = admin_url( 'admin-post.php' );
if ( 'stages' === $tab ) :
	if ( '' !== $edit ) :
		$id = ( 'new' === $edit ) ? 0 : absint( $edit );
		$r  = wp_parse_args( $id ? MC_Program::stage( $id ) : null, array( 'name' => '', 'room' => '', 'hours' => '', 'color' => MC_Colors::hex( 'primary', '#D9076D' ), 'sort_order' => count( MC_Program::stages() ) + 1 ) );
		?>
	<section class="mc-card">
		<h2><?php echo $id ? esc_html__( 'Stage bearbeiten', 'multichannel' ) : esc_html__( 'Neue Stage', 'multichannel' ); ?></h2>
		<form method="post" action="<?php echo esc_url( $post ); ?>" class="mc-form">
			<input type="hidden" name="action" value="mc_prog_save_stage"><input type="hidden" name="id" value="<?php echo esc_attr( $id ); ?>"><?php wp_nonce_field( 'mc_prog_save_stage' ); ?>
			<label><?php esc_html_e( 'Name (z. B. „Stage 3 – KI")', 'multichannel' ); ?><input type="text" name="name" value="<?php echo esc_attr( $r['name'] ); ?>" required></label>
			<label><?php esc_html_e( 'Raum / Ort (optional)', 'multichannel' ); ?><input type="text" name="room" value="<?php echo esc_attr( $r['room'] ); ?>"></label>
			<label><?php esc_html_e( 'Öffnungszeit-Text (z. B. „10:30 – 17:30 Uhr")', 'multichannel' ); ?><input type="text" name="hours" value="<?php echo esc_attr( $r['hours'] ); ?>"></label>
			<label><?php esc_html_e( 'Farbe (Akzent oben an der Box)', 'multichannel' ); ?><input type="color" name="color" value="<?php echo esc_attr( $r['color'] ? $r['color'] : MC_Colors::hex( 'primary', '#D9076D' ) ); ?>"></label>
			<label><?php esc_html_e( 'Reihenfolge', 'multichannel' ); ?><input type="number" name="sort_order" value="<?php echo esc_attr( (int) $r['sort_order'] ); ?>"></label>
			<p class="mc-wide"><button class="button button-primary"><?php esc_html_e( 'Speichern', 'multichannel' ); ?></button> <a class="button" href="<?php echo esc_url( add_query_arg( 'tab', 'stages', $base ) ); ?>"><?php esc_html_e( 'Abbrechen', 'multichannel' ); ?></a></p>
		</form>
	</section>
	<?php else : ?>
	<section class="mc-card">
		<div class="mc-row"><h2><?php esc_html_e( 'Stages', 'multichannel' ); ?></h2><a class="button button-primary" href="<?php echo esc_url( add_query_arg( array( 'tab' => 'stages', 'edit' => 'new' ), $base ) ); ?>"><?php esc_html_e( 'Neue Stage', 'multichannel' ); ?></a></div>
		<div class="mc-table-wrap"><table class="mc-table"><thead><tr><th>#</th><th><?php esc_html_e( 'Name', 'multichannel' ); ?></th><th><?php esc_html_e( 'Zeiten', 'multichannel' ); ?></th><th><?php esc_html_e( 'Raum', 'multichannel' ); ?></th><th></th></tr></thead><tbody>
		<?php foreach ( MC_Program::stages() as $s ) : ?>
			<tr>
				<td><?php echo esc_html( (int) $s['sort_order'] ); ?></td>
				<td><span class="mc-dot" style="background:<?php echo esc_attr( $s['color'] ? $s['color'] : 'var(--mc-primary,#D9076D)' ); ?>"></span> <strong><?php echo esc_html( $s['name'] ); ?></strong></td>
				<td><?php echo esc_html( $s['hours'] ); ?></td><td><?php echo esc_html( $s['room'] ); ?></td>
				<td class="mc-actions"><a class="button" href="<?php echo esc_url( add_query_arg( array( 'tab' => 'stages', 'edit' => (int) $s['id'] ), $base ) ); ?>"><?php esc_html_e( 'Bearbeiten', 'multichannel' ); ?></a>
					<form method="post" action="<?php echo esc_url( $post ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Wirklich löschen?', 'multichannel' ) ); ?>');"><input type="hidden" name="action" value="mc_prog_delete_stage"><input type="hidden" name="id" value="<?php echo esc_attr( (int) $s['id'] ); ?>"><?php wp_nonce_field( 'mc_prog_delete_stage' ); ?><button class="button"><?php esc_html_e( 'Löschen', 'multichannel' ); ?></button></form></td>
			</tr>
		<?php endforeach; ?>
		</tbody></table></div>
	</section>
	<?php endif; ?>

<?php else : ?>
	<?php
	if ( '' !== $edit ) :
		$id = ( 'new' === $edit ) ? 0 : absint( $edit );
		$r  = wp_parse_args( $id ? MC_Program::speaker( $id ) : null, array( 'name' => '', 'company' => '', 'bio' => '', 'photo_id' => 0, 'url' => '' ) );
		?>
	<section class="mc-card">
		<h2><?php echo $id ? esc_html__( 'Sprecher bearbeiten', 'multichannel' ) : esc_html__( 'Neuer Sprecher', 'multichannel' ); ?></h2>
		<form method="post" action="<?php echo esc_url( $post ); ?>" class="mc-form">
			<input type="hidden" name="action" value="mc_prog_save_speaker"><input type="hidden" name="id" value="<?php echo esc_attr( $id ); ?>"><?php wp_nonce_field( 'mc_prog_save_speaker' ); ?>
			<label><?php esc_html_e( 'Name', 'multichannel' ); ?><input type="text" name="name" value="<?php echo esc_attr( $r['name'] ); ?>" required></label>
			<label><?php esc_html_e( 'Firma / Rolle', 'multichannel' ); ?><input type="text" name="company" value="<?php echo esc_attr( $r['company'] ); ?>"></label>
			<label><?php esc_html_e( 'Website (optional)', 'multichannel' ); ?><input type="text" name="url" value="<?php echo esc_attr( $r['url'] ); ?>"></label>
			<label><?php esc_html_e( 'Foto: Nummer aus der Mediathek (optional)', 'multichannel' ); ?><input type="number" name="photo_id" value="<?php echo esc_attr( (int) $r['photo_id'] ); ?>"></label>
			<label class="mc-wide"><?php esc_html_e( 'Kurzvita (optional)', 'multichannel' ); ?><textarea name="bio" rows="4"><?php echo esc_textarea( $r['bio'] ); ?></textarea></label>
			<p class="mc-wide"><button class="button button-primary"><?php esc_html_e( 'Speichern', 'multichannel' ); ?></button> <a class="button" href="<?php echo esc_url( add_query_arg( 'tab', 'speakers', $base ) ); ?>"><?php esc_html_e( 'Abbrechen', 'multichannel' ); ?></a></p>
		</form>
	</section>
	<?php else : ?>
		<?php $sp = MC_Program::speakers(); ?>
	<section class="mc-card">
		<div class="mc-row"><h2><?php echo esc_html( sprintf( /* translators: %d: Anzahl */ __( 'Sprecher (%d)', 'multichannel' ), count( $sp ) ) ); ?></h2><a class="button button-primary" href="<?php echo esc_url( add_query_arg( array( 'tab' => 'speakers', 'edit' => 'new' ), $base ) ); ?>"><?php esc_html_e( 'Neuer Sprecher', 'multichannel' ); ?></a></div>
		<div class="mc-table-wrap"><table class="mc-table"><thead><tr><th><?php esc_html_e( 'Name', 'multichannel' ); ?></th><th><?php esc_html_e( 'Firma / Rolle', 'multichannel' ); ?></th><th></th></tr></thead><tbody>
		<?php foreach ( $sp as $s ) : ?>
			<tr><td><strong><?php echo esc_html( $s['name'] ); ?></strong></td><td><?php echo esc_html( $s['company'] ); ?></td>
				<td class="mc-actions"><a class="button" href="<?php echo esc_url( add_query_arg( array( 'tab' => 'speakers', 'edit' => (int) $s['id'] ), $base ) ); ?>"><?php esc_html_e( 'Bearbeiten', 'multichannel' ); ?></a>
					<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=mc-profile&kind=speaker&link=' . (int) $s['id'] ) ); ?>"><?php esc_html_e( 'Profil-Link', 'multichannel' ); ?></a>
					<form method="post" action="<?php echo esc_url( $post ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Wirklich löschen?', 'multichannel' ) ); ?>');"><input type="hidden" name="action" value="mc_prog_delete_speaker"><input type="hidden" name="id" value="<?php echo esc_attr( (int) $s['id'] ); ?>"><?php wp_nonce_field( 'mc_prog_delete_speaker' ); ?><button class="button"><?php esc_html_e( 'Löschen', 'multichannel' ); ?></button></form></td></tr>
		<?php endforeach; ?>
		</tbody></table></div>
	</section>
	<?php endif; ?>
<?php endif; ?>
