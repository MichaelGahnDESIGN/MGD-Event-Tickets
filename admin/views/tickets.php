<?php
// Tickets + Teilnehmer
defined( 'ABSPATH' ) || exit;

$sel   = MC_Tickets::product_ids(); // alle Produkte vom Typ Ticket
$prods = function_exists( 'wc_get_products' ) ? wc_get_products( array( 'limit' => 200, 'status' => array( 'publish', 'draft' ), 'orderby' => 'title', 'order' => 'ASC' ) ) : array();
$pub   = array(); // veröffentlichte Produkte = Haken
foreach ( $prods as $pp0 ) {
	if ( 'publish' === $pp0->get_status() ) {
		$pub[] = $pp0->get_id();
	}
}
$q     = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$pg    = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
$f_pr  = isset( $_GET['product'] ) ? absint( $_GET['product'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
$f_st  = isset( $_GET['state'] ) ? sanitize_key( wp_unslash( $_GET['state'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$f_nm  = isset( $_GET['named'] ) && in_array( $_GET['named'], array( '0', '1' ), true ) ? sanitize_key( wp_unslash( $_GET['named'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
list( $rows, $total ) = MC_Tickets::search( $q, $pg, 50, array( 'product' => $f_pr, 'state' => $f_st, 'named' => $f_nm ) );
$pages = max( 1, (int) ceil( $total / 50 ) );
$cnt   = MC_Tickets::counts();
MC_DB::audit( 'tickets_view', 'ticket', 0 );
$base = admin_url( 'admin.php?page=mc-tickets' );
?>
<div class="wrap mc-wrap">
	<header class="mc-head"><h1><?php echo esc_html( $title ); ?></h1><span class="mc-pill"><?php echo esc_html( 'v' . MC_VERSION ); ?></span></header>
	<?php MC_Actions::show_flash(); ?>

	<div class="mc-cards mc-stats">
		<div class="mc-tile"><strong><?php echo esc_html( $cnt['total'] ); ?></strong><span><?php esc_html_e( 'gültige Tickets', 'multichannel' ); ?></span></div>
		<div class="mc-tile"><strong><?php echo esc_html( $cnt['named'] ); ?></strong><span><?php esc_html_e( 'mit Teilnehmername', 'multichannel' ); ?></span></div>
		<div class="mc-tile"><strong><?php echo esc_html( max( 0, $cnt['total'] - $cnt['named'] ) ); ?></strong><span><a href="<?php echo esc_url( add_query_arg( 'named', '0', $base ) ); ?>"><?php esc_html_e( 'ohne Namen (Erinnerung möglich)', 'multichannel' ); ?></a></span></div>
		<div class="mc-tile"><strong><?php echo esc_html( $cnt['checkedin'] ); ?></strong><span><?php esc_html_e( 'schon da', 'multichannel' ); ?></span></div>
	</div>

	<section class="mc-card">
		<h2><?php esc_html_e( 'Produkte im Shop', 'multichannel' ); ?></h2>
		<p class="mc-muted"><?php esc_html_e( 'Ob ein Produkt ein Ticket ist, stellst du beim Produkt unter „Produktdaten“ ein: Typ „Ticket“ (Standard). Für jedes gekaufte Stück eines Tickets entsteht ein Teilnehmer mit QR-Code. Alle anderen Typen sind normale Produkte ohne Tickets. Rechts steht die Farbe des vorgedruckten Badges (Standard = Farben der Messe, Silber, Gold); danach werden die Badges beim Drucken sortiert. Preis, Steuer, Lager pflegst du am Produkt in WooCommerce.', 'multichannel' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="mc_save_products">
			<?php wp_nonce_field( 'mc_save_products' ); ?>
			<?php
			$n_on = 0;
			foreach ( $prods as $pp ) {
				$n_on += in_array( $pp->get_id(), $pub, true ) ? 1 : 0;
			}
			?>
			<div class="mc-pfb mc-pfilter" id="mc-pfilter" role="group" aria-label="<?php esc_attr_e( 'Produkte filtern', 'multichannel' ); ?>">
				<div class="mc-pfb-chips">
					<button type="button" class="mc-chip is-on" data-f="all"><?php esc_html_e( 'Alle', 'multichannel' ); ?> <b><?php echo count( $prods ); ?></b></button>
					<button type="button" class="mc-chip" data-f="on"><?php esc_html_e( 'Im Shop (veröffentlicht)', 'multichannel' ); ?> <b><?php echo (int) $n_on; ?></b></button>
					<button type="button" class="mc-chip" data-f="off"><?php esc_html_e( 'Entwurf (nicht kaufbar)', 'multichannel' ); ?> <b><?php echo count( $prods ) - (int) $n_on; ?></b></button>
				</div>
			</div>
			<p class="mc-muted"><?php esc_html_e( 'Haken = im Shop veröffentlicht. Ohne Haken = Entwurf, nicht kaufbar. Beim Speichern wird der Status der Produkte angepasst.', 'multichannel' ); ?></p>
			<div class="mc-checklist mc-checklist-col mc-prodlist">
				<?php foreach ( $prods as $p ) : ?>
					<div class="mc-prow" data-on="<?php echo in_array( $p->get_id(), $pub, true ) ? 1 : 0; ?>">
					<label class="mc-check"><input type="checkbox" name="products[]" value="<?php echo esc_attr( $p->get_id() ); ?>" <?php checked( in_array( $p->get_id(), $pub, true ) ); ?>>
						<?php echo esc_html( $p->get_name() ); ?> <span class="mc-tag <?php echo in_array( $p->get_id(), $sel, true ) ? 'mc-tag-paid' : 'mc-tag-warn'; ?>"><?php echo in_array( $p->get_id(), $sel, true ) ? esc_html__( 'Ticket', 'multichannel' ) : esc_html__( 'kein Ticket', 'multichannel' ); ?></span><?php echo 'draft' === $p->get_status() ? ' <em class="mc-muted">(' . esc_html__( 'Entwurf', 'multichannel' ) . ')</em>' : ''; ?> <span class="mc-muted">(<?php echo wp_kses_post( wc_price( (float) $p->get_price() ) ); ?> <?php esc_html_e( 'netto', 'multichannel' ); ?>)</span></label>
					<select class="mc-bclass" name="bclass[<?php echo esc_attr( $p->get_id() ); ?>]" aria-label="<?php esc_attr_e( 'Badge-Farbe', 'multichannel' ); ?>">
						<?php foreach ( MC_Tickets::badge_classes() as $ck => $cl ) : ?><option value="<?php echo esc_attr( $ck ); ?>" <?php selected( MC_Tickets::badge_class( $p->get_id() ), $ck ); ?>><?php echo esc_html( $cl ); ?></option><?php endforeach; ?>
					</select>
					<a class="button mc-to-product" href="<?php echo esc_url( (string) get_edit_post_link( $p->get_id(), 'raw' ) ); ?>"><?php esc_html_e( 'Zum Produkt', 'multichannel' ); ?> →</a>
					</div>
				<?php endforeach; ?>
			</div>
			<p class="mc-actions mc-actions-row"><button class="button button-primary"><?php esc_html_e( 'Speichern', 'multichannel' ); ?></button> <a class="button mc-to-product" href="<?php echo esc_url( admin_url( 'edit.php?post_type=product' ) ); ?>"><?php esc_html_e( 'Zu den Tickets', 'multichannel' ); ?> →</a></p>
		</form>
		<?php if ( ! empty( $sel ) ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mc-actions-row">
				<input type="hidden" name="action" value="mc_backfill">
				<?php wp_nonce_field( 'mc_backfill' ); ?>
				<button class="button"><?php esc_html_e( 'Vorhandene Bestellungen einlesen', 'multichannel' ); ?></button>
				<span class="mc-muted"><?php esc_html_e( 'Legt Tickets für Bestellungen an, die schon vor der Auswahl da waren.', 'multichannel' ); ?></span>
			</form>
		<?php endif; ?>
	</section>

	<section class="mc-card">
		<h2><?php echo esc_html( sprintf( /* translators: %d: Anzahl */ __( 'Teilnehmer (%d Tickets)', 'multichannel' ), $total ) ); ?></h2>
		<form method="get" class="mc-filter">
			<input type="hidden" name="page" value="mc-tickets">
			<input type="search" name="q" value="<?php echo esc_attr( $q ); ?>" placeholder="<?php esc_attr_e( 'Suche: Name, Firma, E-Mail, Bestell-ID', 'multichannel' ); ?>">
			<select name="product"><option value="0"><?php esc_html_e( 'Alle Tickets', 'multichannel' ); ?></option><?php foreach ( $sel as $pid ) : ?><option value="<?php echo esc_attr( $pid ); ?>" <?php selected( $f_pr, $pid ); ?>><?php echo esc_html( get_the_title( $pid ) ); ?></option><?php endforeach; ?></select>
			<select name="state"><option value=""><?php esc_html_e( 'Alle Status', 'multichannel' ); ?></option><?php foreach ( array( 'valid' => __( 'gültig', 'multichannel' ), 'in' => __( 'ist da', 'multichannel' ), 'notin' => __( 'noch nicht da', 'multichannel' ), 'cancelled' => __( 'storniert', 'multichannel' ) ) as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $f_st, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
			<select name="named"><option value=""><?php esc_html_e( 'Mit und ohne Name', 'multichannel' ); ?></option><option value="1" <?php selected( $f_nm, '1' ); ?>><?php esc_html_e( 'Name eingetragen', 'multichannel' ); ?></option><option value="0" <?php selected( $f_nm, '0' ); ?>><?php esc_html_e( 'noch nicht zugewiesen', 'multichannel' ); ?></option></select>
			<button class="button"><?php esc_html_e( 'Filtern', 'multichannel' ); ?></button>
			<?php if ( $q || $f_pr || $f_st || '' !== $f_nm ) : ?><a href="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'zurücksetzen', 'multichannel' ); ?></a><?php endif; ?>
			<?php if ( current_user_can( 'mc_export' ) ) : ?><a class="button" href="<?php echo esc_url( MC_Export::url( 'attendees', 'csv', array( 'q' => $q, 'product' => $f_pr, 'state' => $f_st, 'named' => $f_nm ) ) ); ?>"><?php esc_html_e( 'Diese Liste als CSV', 'multichannel' ); ?></a><?php endif; ?>
			<?php
			MC_Help::icon(
				__( 'Hilfe: Teilnehmer-Liste', 'multichannel' ),
				'<p>' . esc_html__( 'Suche und Filter lassen sich kombinieren. „Diese Liste als CSV“ exportiert genau die gefilterte Liste.', 'multichannel' ) . '</p><p>' . esc_html__( 'Sammelaktionen: „ist da“ markiert Personen von Hand als eingecheckt, „Check-in zurücknehmen“ macht das rückgängig, „Badge-Druck zurücksetzen“ erlaubt erneutes Drucken. Alle Sammelaktionen sind eine Stunde lang rückgängig zu machen.', 'multichannel' ) . '</p>'
			);
			?>
		</form>
		<?php if ( empty( $rows ) ) : ?>
			<p class="mc-muted"><?php esc_html_e( 'Noch keine Tickets.', 'multichannel' ); ?></p>
		<?php else : ?>
			<?php if ( current_user_can( 'mc_manage_tickets' ) ) { MC_Bulk::bar( 'ticket', array( 'in' => __( 'Als „ist da" markieren', 'multichannel' ), 'out' => __( 'Check-in zurücknehmen', 'multichannel' ), 'unprint' => __( 'Badge-Druck zurücksetzen', 'multichannel' ), 'remind' => __( 'Erinnerung senden (Teilnehmer eintragen)', 'multichannel' ) ) ); } ?>
			<div class="mc-table-wrap"><table class="mc-table">
				<thead><tr><th class="mc-cb"><?php echo MC_Bulk::all( 'ticket' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></th><th><?php esc_html_e( 'Teilnehmer', 'multichannel' ); ?></th><th><?php esc_html_e( 'Firma', 'multichannel' ); ?></th><th><?php esc_html_e( 'Ticket', 'multichannel' ); ?></th><th><?php esc_html_e( 'Verpflegung', 'multichannel' ); ?></th><th><?php esc_html_e( 'Bestellung', 'multichannel' ); ?></th><th><?php esc_html_e( 'Status', 'multichannel' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $rows as $r ) : ?>
					<?php $o = wc_get_order( (int) $r['order_id'] ); ?>
					<?php $warn = '' === trim( (string) $r['attendee_name'] ) && 'cancelled' !== $r['status']; $seen = isset( $seen ) ? $seen : array(); ?>
					<tr<?php echo $warn ? ' class="mc-row-warn"' : ''; ?>>
						<td class="mc-cb"><?php echo MC_Bulk::cb( 'ticket', (int) $r['id'], trim( $r['attendee_name'] . ' #' . $r['id'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
						<td><?php echo '' !== $r['attendee_name'] ? esc_html( $r['attendee_name'] ) : '<span class="mc-muted">' . esc_html__( 'noch nicht zugewiesen', 'multichannel' ) . '</span>' . ( $warn ? ' ' . MC_Attendee_Todo::admin_cell( (int) $r['order_id'], empty( $seen[ $r['order_id'] ] ) ? -1 : 1, empty( $seen[ $r['order_id'] ] ) ) : '' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo MC_Ticket_Edit::form( $r ); // phpcs:ignore WordPress.Security.EscapeOutput -- eigenes HTML, escaped ?></td>
						<td><?php echo esc_html( $r['attendee_company'] ); ?></td>
						<td><?php echo esc_html( get_the_title( (int) $r['product_id'] ) ); ?><?php echo '' !== (string) ( $r['ticket_no'] ?? '' ) ? '<br><small>' . esc_html( $r['ticket_no'] ) . '</small>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
						<td><?php echo esc_html( MC_Tickets::meal_label( (string) ( $r['meal'] ?? '' ) ) ); ?></td>
						<td><?php echo $o ? '<a href="' . esc_url( $o->get_edit_order_url() ) . '">#' . esc_html( $o->get_order_number() ) . '</a>' : esc_html( '#' . $r['order_id'] ); ?></td>
						<td><span class="mc-tag mc-tag-<?php echo esc_attr( 'cancelled' === $r['status'] ? 'cancelled' : ( $r['checked_in_at'] ? 'paid' : 'new' ) ); ?>"><?php echo esc_html( $r['checked_in_at'] ? __( 'ist da', 'multichannel' ) : ( 'cancelled' === $r['status'] ? __( 'storniert', 'multichannel' ) : __( 'gültig', 'multichannel' ) ) ); ?></span></td>
					</tr>
					<?php if ( $warn ) { $seen[ $r['order_id'] ] = 1; } ?>
				<?php endforeach; ?>
				</tbody>
			</table></div>
			<?php if ( $pages > 1 ) : ?>
				<p class="mc-pager"><?php echo wp_kses_post( paginate_links( array( 'base' => add_query_arg( array( 'paged' => '%#%', 'q' => $q, 'product' => $f_pr, 'state' => $f_st, 'named' => $f_nm ), $base ), 'format' => '', 'current' => $pg, 'total' => $pages ) ) ); ?></p>
			<?php endif; ?>
		<?php endif; ?>
	</section>
</div>
<script>
(function(){
	var box=document.getElementById('mc-pfilter');if(!box){return;}
	box.addEventListener('click',function(e){
		var b=e.target.closest('.mc-chip');if(!b){return;}
		var f=b.getAttribute('data-f');
		Array.prototype.forEach.call(box.querySelectorAll('.mc-chip'),function(x){x.classList.toggle('is-on',x===b);});
		Array.prototype.forEach.call(document.querySelectorAll('.mc-prow'),function(r){var on=r.getAttribute('data-on')==='1';r.hidden=(f==='on'&&!on)||(f==='off'&&on);});
	});
})();
</script>
