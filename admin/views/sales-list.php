<?php
// Letzte Verkäufe (Teil von sales.php), nur wenn es welche gibt
defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'wc_get_orders' ) || ! current_user_can( 'edit_shop_orders' ) ) {
	return;
}
$tickets = MC_Tickets::product_ids();
$rows    = array();
foreach ( (array) wc_get_orders( array( 'limit' => 60, 'orderby' => 'date', 'order' => 'DESC', 'type' => 'shop_order', 'status' => array_keys( wc_get_order_statuses() ) ) ) as $o ) {
	$n = 0;
	foreach ( $o->get_items() as $it ) {
		if ( in_array( (int) $it->get_product_id(), $tickets, true ) ) {
			$n += (int) $it->get_quantity();
		}
	}
	if ( $n > 0 ) {
		$rows[] = array( $o, $n );
	}
	if ( count( $rows ) >= 15 ) {
		break;
	}
}
if ( empty( $rows ) ) {
	return;
}
?>
	<section class="mc-card">
		<h2><?php esc_html_e( 'Letzte Verkäufe', 'multichannel' ); ?></h2>
		<table class="widefat striped mc-sales">
			<thead><tr><th><?php esc_html_e( 'Bestellung', 'multichannel' ); ?></th><th><?php esc_html_e( 'Datum', 'multichannel' ); ?></th><th><?php esc_html_e( 'Käufer', 'multichannel' ); ?></th><th><?php esc_html_e( 'Tickets', 'multichannel' ); ?></th><th><?php esc_html_e( 'Summe', 'multichannel' ); ?></th><th><?php esc_html_e( 'Status', 'multichannel' ); ?></th><th></th></tr></thead>
			<tbody>
			<?php foreach ( $rows as $r ) : $o = $r[0]; ?>
				<tr>
					<td><strong>#<?php echo esc_html( $o->get_order_number() ); ?></strong></td>
					<td><?php echo esc_html( $o->get_date_created() ? wc_format_datetime( $o->get_date_created(), 'd.m.Y H:i' ) : '' ); ?></td>
					<td><?php echo esc_html( trim( $o->get_billing_first_name() . ' ' . $o->get_billing_last_name() ) ); ?><?php echo '' !== $o->get_billing_company() ? '<br><small>' . esc_html( $o->get_billing_company() ) . '</small>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
					<td><?php echo (int) $r[1]; ?><?php if ( in_array( $o->get_status(), MC_Tickets::active_statuses(), true ) ) { echo ' ' . MC_Attendee_Todo::admin_cell( $o->get_id() ); } // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
					<td><?php echo wp_kses_post( $o->get_formatted_order_total() ); ?></td>
					<td><?php echo esc_html( wc_get_order_status_name( $o->get_status() ) ); ?></td>
					<td style="text-align:right;white-space:nowrap"><a class="button mc-to-product" href="<?php echo esc_url( $o->get_edit_order_url() ); ?>"><?php esc_html_e( 'Zur Bestellung', 'multichannel' ); ?> →</a></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</section>
