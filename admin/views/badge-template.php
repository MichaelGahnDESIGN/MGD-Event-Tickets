<?php
// Badge Vorlagen-Editor, kommt aus badges.php (Var $edit)
defined( 'ABSPATH' ) || exit;

$id  = ( 'new' === $edit ) ? 0 : absint( $edit );
$row = $id ? MC_Badge_Tpl::get( $id ) : null;
$r   = $row ? $row : array( 'name' => '', 'width_mm' => 90, 'height_mm' => 55, 'cols' => 2, 'rows_n' => 5, 'm' => array( 'page' => 'a4', 'top' => 11, 'left' => 15, 'gap_x' => 0, 'gap_y' => 0 ), 'els' => array() );
$m   = $r['m'];
$types = MC_Badge_Tpl::types();
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="mc-tpl-form">
	<input type="hidden" name="action" value="mc_badge_save">
	<input type="hidden" name="id" value="<?php echo esc_attr( $id ); ?>">
	<?php wp_nonce_field( 'mc_badge_save' ); ?>
	<section class="mc-card">
		<h2><?php echo $id ? esc_html__( 'Vorlage bearbeiten', 'multichannel' ) : esc_html__( 'Neue Vorlage', 'multichannel' ); ?></h2>
		<div class="mc-form">
			<label class="mc-wide"><?php esc_html_e( 'Name', 'multichannel' ); ?><input type="text" name="name" value="<?php echo esc_attr( $r['name'] ); ?>" required></label>
			<label><?php esc_html_e( 'Schild: Breite (mm)', 'multichannel' ); ?><input type="text" name="width_mm" value="<?php echo esc_attr( (float) $r['width_mm'] ); ?>" data-live></label>
			<label><?php esc_html_e( 'Schild: Höhe (mm)', 'multichannel' ); ?><input type="text" name="height_mm" value="<?php echo esc_attr( (float) $r['height_mm'] ); ?>" data-live></label>
			<label><?php esc_html_e( 'Papier', 'multichannel' ); ?>
				<select name="page"><?php foreach ( MC_Badge_Tpl::pages() as $k => $p ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $m['page'], $k ); ?>><?php echo esc_html( $p[0] ); ?></option><?php endforeach; ?></select></label>
			<label><?php esc_html_e( 'Schilder nebeneinander', 'multichannel' ); ?><input type="number" min="1" max="12" name="cols" value="<?php echo esc_attr( (int) $r['cols'] ); ?>"></label>
			<label><?php esc_html_e( 'Schilder untereinander', 'multichannel' ); ?><input type="number" min="1" max="30" name="rows_n" value="<?php echo esc_attr( (int) $r['rows_n'] ); ?>"></label>
			<label><?php esc_html_e( 'Rand oben (mm)', 'multichannel' ); ?><input type="text" name="top" value="<?php echo esc_attr( (float) $m['top'] ); ?>"></label>
			<label><?php esc_html_e( 'Rand links (mm)', 'multichannel' ); ?><input type="text" name="left" value="<?php echo esc_attr( (float) $m['left'] ); ?>"></label>
			<label><?php esc_html_e( 'Abstand waagerecht (mm)', 'multichannel' ); ?><input type="text" name="gap_x" value="<?php echo esc_attr( (float) $m['gap_x'] ); ?>"></label>
			<label><?php esc_html_e( 'Abstand senkrecht (mm)', 'multichannel' ); ?><input type="text" name="gap_y" value="<?php echo esc_attr( (float) $m['gap_y'] ); ?>"></label>
		</div>
	</section>

	<section class="mc-card">
		<h2><?php esc_html_e( 'Was steht auf dem Schild?', 'multichannel' ); ?></h2>
		<p class="mc-muted"><?php esc_html_e( 'Jede Zeile ist ein Feld. Ort und Größe in Millimetern von der linken oberen Ecke des Schilds. Die Vorschau zeigt es sofort.', 'multichannel' ); ?></p>
		<div class="mc-tpl-split">
			<div class="mc-table-wrap"><table class="mc-table mc-els" id="mc-els">
				<thead><tr><th><?php esc_html_e( 'Feld', 'multichannel' ); ?></th><th>x</th><th>y</th><th><?php esc_html_e( 'Breite', 'multichannel' ); ?></th><th><?php esc_html_e( 'Höhe', 'multichannel' ); ?></th><th><?php esc_html_e( 'pt', 'multichannel' ); ?></th><th>B</th><th>AA</th><th><?php esc_html_e( 'Umbr.', 'multichannel' ); ?></th><th><?php esc_html_e( 'Ausr.', 'multichannel' ); ?></th><th><?php esc_html_e( 'Farbe', 'multichannel' ); ?></th><th><?php esc_html_e( 'Text', 'multichannel' ); ?></th><th></th></tr></thead>
				<tbody id="mc-els-body">
				<?php foreach ( $r['els'] as $i => $e ) : ?>
					<?php include MC_DIR . 'admin/views/badge-row.php'; ?>
				<?php endforeach; ?>
				</tbody>
			</table></div>
			<div class="mc-preview-wrap"><div id="mc-preview" class="mc-preview" aria-label="<?php esc_attr_e( 'Vorschau', 'multichannel' ); ?>"></div></div>
		</div>
		<p><button type="button" class="button" id="mc-add-el"><?php esc_html_e( '+ Feld hinzufügen', 'multichannel' ); ?></button></p>
		<template id="mc-row-tpl"><?php $i = '__I__'; $e = array( 'type' => 'text', 'x' => 5, 'y' => 5, 'w' => 40, 'h' => 8, 'size' => 12, 'bold' => 0, 'upper' => 0, 'wrap' => 0, 'align' => 'left', 'color' => '#000000', 'text' => '' ); include MC_DIR . 'admin/views/badge-row.php'; ?></template>
		<p class="mc-actions mc-actions-row">
			<button class="button button-primary"><?php esc_html_e( 'Speichern', 'multichannel' ); ?></button>
			<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=mc-badges&tab=templates' ) ); ?>"><?php esc_html_e( 'Abbrechen', 'multichannel' ); ?></a>
		</p>
	</section>
</form>
<script>window.MC_BADGE = <?php echo wp_json_encode( array( 'qr' => MC_QR::svg( 'https://www.beispiel-firma.de/kontakt/max-beispiel', 4, 2 ), 'sample' => array( 'name' => 'Erika Muster', 'company' => 'Muster GmbH', 'product' => 'Händler-Ticket', 'event' => (string) MC_DB::setting( 'event_name', '' ), 'code' => 'abcd-ef01-2345' ) ) ); ?>;</script>
