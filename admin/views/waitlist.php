<?php
// Warteliste
defined( 'ABSPATH' ) || exit;

$post = admin_url( 'admin-post.php' );
$f    = array(
	'product' => isset( $_GET['product'] ) ? absint( $_GET['product'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification
	'status'  => isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
	'q'       => isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
);
$rows = MC_Waitlist::rows( $f );
MC_DB::audit( 'waitlist_view', 'waitlist', 0 );
$st   = array( 'pending' => __( 'wartet auf Bestätigung', 'multichannel' ), 'waiting' => __( 'wartet', 'multichannel' ), 'notified' => __( 'benachrichtigt', 'multichannel' ), 'done' => __( 'erledigt', 'multichannel' ) );
$tot  = array();
foreach ( MC_Waitlist::rows() as $r ) {
	if ( 'waiting' === $r['status'] ) {
		$tot[ (int) $r['product_id'] ] = ( $tot[ (int) $r['product_id'] ] ?? 0 ) + (int) $r['qty'];
	}
}
?>
<div class="wrap mc-wrap">
	<header class="mc-head"><h1><?php echo esc_html( $title ); ?></h1><span class="mc-pill"><?php echo esc_html( 'v' . MC_VERSION ); ?></span></header>
	<?php MC_Actions::show_flash(); ?>
	<section class="mc-card">
		<h2><?php esc_html_e( 'Wer wartet auf welches Ticket?', 'multichannel' ); ?></h2>
		<p class="mc-muted"><?php esc_html_e( 'Auf der Seite eines ausverkauften Tickets erscheint automatisch das Formular „Auf die Warteliste". Werden Tickets frei (Lager erhöht), bekommen die Wartenden der Reihe nach eine E-Mail (einstellbar). Die Tickets sind für sie nicht reserviert.', 'multichannel' ); ?></p>
		<div class="mc-cards mc-stats">
			<?php foreach ( MC_Tickets::product_ids() as $pid ) : ?>
				<?php if ( ! empty( $tot[ $pid ] ) ) : ?>
					<div class="mc-tile"><strong><?php echo esc_html( $tot[ $pid ] ); ?></strong><span><?php echo esc_html( get_the_title( $pid ) ); ?></span>
						<form method="post" action="<?php echo esc_url( $post ); ?>"><input type="hidden" name="action" value="mc_wl_notify"><input type="hidden" name="product_id" value="<?php echo esc_attr( $pid ); ?>"><?php wp_nonce_field( 'mc_wl_notify' ); ?><button class="button"><?php esc_html_e( 'Jetzt benachrichtigen', 'multichannel' ); ?></button></form></div>
				<?php endif; ?>
			<?php endforeach; ?>
			<?php if ( empty( $tot ) ) : ?><p class="mc-muted"><?php esc_html_e( 'Niemand wartet gerade.', 'multichannel' ); ?></p><?php endif; ?>
		</div>
	</section>
	<section class="mc-card">
		<div class="mc-row"><h2><?php echo esc_html( sprintf( /* translators: %d: Anzahl */ __( 'Einträge (%d)', 'multichannel' ), count( $rows ) ) ); ?></h2><a class="button" href="<?php echo esc_url( wp_nonce_url( $post . '?action=mc_wl_csv', 'mc_wl_csv' ) ); ?>"><?php esc_html_e( 'Als CSV', 'multichannel' ); ?></a></div>
		<form method="get" class="mc-filter"><input type="hidden" name="page" value="mc-warteliste">
			<input type="search" name="q" value="<?php echo esc_attr( $f['q'] ); ?>" placeholder="<?php esc_attr_e( 'Name oder E-Mail', 'multichannel' ); ?>">
			<select name="product"><option value="0"><?php esc_html_e( 'Alle Tickets', 'multichannel' ); ?></option><?php foreach ( MC_Tickets::product_ids() as $pid ) : ?><option value="<?php echo esc_attr( $pid ); ?>" <?php selected( $f['product'], $pid ); ?>><?php echo esc_html( get_the_title( $pid ) ); ?></option><?php endforeach; ?></select>
			<select name="status"><option value=""><?php esc_html_e( 'Alle Status', 'multichannel' ); ?></option><?php foreach ( $st as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $f['status'], $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
			<button class="button"><?php esc_html_e( 'Filtern', 'multichannel' ); ?></button></form>
		<?php if ( empty( $rows ) ) : ?><p class="mc-muted"><?php esc_html_e( 'Keine Einträge.', 'multichannel' ); ?></p><?php else : ?>
		<?php MC_Bulk::bar( 'wait', array( 'done' => __( 'Als erledigt markieren', 'multichannel' ), 'del' => __( 'Löschen', 'multichannel' ) ) ); ?>
		<div class="mc-table-wrap"><table class="mc-table"><thead><tr><th class="mc-cb"><?php echo MC_Bulk::all( 'wait' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></th><th><?php esc_html_e( 'Ticket', 'multichannel' ); ?></th><th><?php esc_html_e( 'Name', 'multichannel' ); ?></th><th><?php esc_html_e( 'E-Mail', 'multichannel' ); ?></th><th><?php esc_html_e( 'Anzahl', 'multichannel' ); ?></th><th><?php esc_html_e( 'Status', 'multichannel' ); ?></th><th><?php esc_html_e( 'Seit', 'multichannel' ); ?></th><th></th></tr></thead><tbody>
		<?php foreach ( $rows as $r ) : ?>
			<tr><td class="mc-cb"><?php echo MC_Bulk::cb( 'wait', (int) $r['id'], trim( $r['name'] . ' ' . $r['email'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td><td><?php echo esc_html( get_the_title( (int) $r['product_id'] ) ); ?></td><td><?php echo esc_html( $r['name'] ); ?></td><td><?php echo esc_html( $r['email'] ); ?></td><td><?php echo esc_html( (int) $r['qty'] ); ?></td>
				<td><span class="mc-tag mc-tag-<?php echo 'waiting' === $r['status'] ? 'open' : ( 'notified' === $r['status'] ? 'new' : 'paid' ); ?>"><?php echo esc_html( $st[ $r['status'] ] ?? $r['status'] ); ?></span></td><td><?php echo esc_html( substr( $r['created_at'], 0, 10 ) ); ?></td>
				<td class="mc-actions">
					<form method="post" action="<?php echo esc_url( $post ); ?>"><input type="hidden" name="action" value="mc_wl_done"><input type="hidden" name="id" value="<?php echo esc_attr( (int) $r['id'] ); ?>"><?php wp_nonce_field( 'mc_wl_done' ); ?><button class="button"><?php esc_html_e( 'Erledigt', 'multichannel' ); ?></button></form>
					<form method="post" action="<?php echo esc_url( $post ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Eintrag löschen?', 'multichannel' ) ); ?>');"><input type="hidden" name="action" value="mc_wl_delete"><input type="hidden" name="id" value="<?php echo esc_attr( (int) $r['id'] ); ?>"><?php wp_nonce_field( 'mc_wl_delete' ); ?><button class="button"><?php esc_html_e( 'Löschen', 'multichannel' ); ?></button></form></td></tr>
		<?php endforeach; ?>
		</tbody></table></div><?php endif; ?>
	</section>
	<section class="mc-card"><h2><?php esc_html_e( 'Von Hand eintragen', 'multichannel' ); ?></h2>
		<form method="post" action="<?php echo esc_url( $post ); ?>" class="mc-form"><input type="hidden" name="action" value="mc_wl_add"><?php wp_nonce_field( 'mc_wl_add' ); ?>
			<label><?php esc_html_e( 'Ticket', 'multichannel' ); ?><select name="product_id"><?php foreach ( MC_Tickets::product_ids() as $pid ) : ?><option value="<?php echo esc_attr( $pid ); ?>"><?php echo esc_html( get_the_title( $pid ) ); ?></option><?php endforeach; ?></select></label>
			<label><?php esc_html_e( 'Name', 'multichannel' ); ?><input type="text" name="name"></label>
			<label><?php esc_html_e( 'E-Mail', 'multichannel' ); ?><input type="email" name="email" required></label>
			<label><?php esc_html_e( 'Anzahl', 'multichannel' ); ?><input type="number" name="qty" min="1" max="10" value="1"></label>
			<p class="mc-wide"><button class="button"><?php esc_html_e( 'Eintragen', 'multichannel' ); ?></button> <span class="mc-muted"><?php esc_html_e( 'Nur mit Einverständnis der Person.', 'multichannel' ); ?></span></p></form>
	</section>
</div>
