<?php
// Check-in Seite - Dashboard, Teilnehmerliste mit Suche/Filter, Protokoll
defined( 'ABSPATH' ) || exit;

global $wpdb;
$cnt  = MC_Tickets::counts();
$num  = MC_Checkin_Admin::numbers();
$f    = array(
	'q'       => isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
	'status'  => isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
	'product' => isset( $_GET['product'] ) ? absint( $_GET['product'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification
	'cls'     => isset( $_GET['cls'] ) ? sanitize_key( wp_unslash( $_GET['cls'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
);
$pg   = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
list( $rows, $total ) = MC_Checkin_Admin::list( $f, $pg );
$pct  = $cnt['total'] ? number_format_i18n( 100 * $cnt['checkedin'] / $cnt['total'], 0 ) . ' %' : '–';
$cls  = MC_Tickets::badge_classes();
$cols = array( 'standard' => MC_Colors::hex( 'primary', '#D9076D' ), 'silver' => '#9aa0a8', 'gold' => '#c99a1b' );
$hours = array();
for ( $h = 6; $h <= 20; $h++ ) {
	$hours[] = array( sprintf( '%02d', $h ), $num['hour'][ $h ] );
}
$prodbars = array();
foreach ( $num['prod'] as $pid => $v ) {
	$prodbars[] = array( get_the_title( $pid ) . ' (' . $v[1] . '/' . $v[0] . ')', $v[0] ? round( 100 * $v[1] / $v[0] ) : 0, $cols[ MC_Tickets::badge_class( $pid ) ] ?? MC_Colors::hex( 'primary', '#D9076D' ) );
}
$clsbars = array();
foreach ( $cls as $k => $lbl ) {
	if ( ! empty( $num['cls'][ $k ] ) ) {
		$clsbars[] = array( $lbl . ' (' . $num['cls'][ $k ][1] . '/' . $num['cls'][ $k ][0] . ')', $num['cls'][ $k ][0] ? round( 100 * $num['cls'][ $k ][1] / $num['cls'][ $k ][0] ) : 0, $cols[ $k ] );
	}
}
$tags = array(
	'ok'        => array( __( 'eingecheckt', 'multichannel' ), 'paid' ),
	'duplicate' => array( __( 'doppelt gescannt', 'multichannel' ), 'open' ),
	'invalid'   => array( __( 'unbekannt', 'multichannel' ), 'cancelled' ),
	'cancelled' => array( __( 'storniert', 'multichannel' ), 'cancelled' ),
	'unpaid'    => array( __( 'Zahlung offen', 'multichannel' ), 'open' ),
	'undo'      => array( __( 'zurückgenommen', 'multichannel' ), 'new' ),
);
$here = add_query_arg( array_filter( $f ), admin_url( 'admin.php?page=mc-checkin' ) );
?>
<div class="wrap mc-wrap">
	<header class="mc-head"><h1><?php echo esc_html( $title ); ?></h1><span class="mc-pill"><?php echo esc_html( 'v' . MC_VERSION ); ?></span></header>
	<?php MC_Actions::show_flash(); ?>

	<div class="mc-cards mc-stats">
		<div class="mc-tile"><strong><?php echo esc_html( $cnt['checkedin'] . ' / ' . $cnt['total'] ); ?></strong><span><?php esc_html_e( 'Tickets schon da', 'multichannel' ); ?> (<?php echo esc_html( $pct ); ?>)</span></div>
		<div class="mc-tile"><strong><?php echo esc_html( max( 0, $cnt['total'] - $cnt['checkedin'] ) ); ?></strong><span><?php esc_html_e( 'noch nicht da', 'multichannel' ); ?></span></div>
		<div class="mc-tile"><strong><?php echo esc_html( $wpdb->get_var( 'SELECT COUNT(*) FROM ' . MC_DB::t( 'checkins' ) . " WHERE result = 'duplicate'" ) ); // phpcs:ignore WordPress.DB ?></strong><span><?php esc_html_e( 'doppelte Scans', 'multichannel' ); ?></span></div>
		<div class="mc-tile"><a class="button button-primary" href="<?php echo esc_url( MC_Scanner::url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Scanner öffnen', 'multichannel' ); ?></a><span><?php echo esc_html( MC_Scanner::url() ); ?></span></div>
	</div>
	<label class="mc-check mc-refresh"><input type="checkbox" id="mc-auto-refresh"> <?php esc_html_e( 'Seite alle 30 Sekunden neu laden (Live-Ansicht)', 'multichannel' ); ?></label>

	<div class="mc-grid2">
		<section class="mc-card"><h2><?php esc_html_e( 'Eingecheckt nach Ticketart (%)', 'multichannel' ); ?></h2><?php echo MC_Charts::hbars( $prodbars, __( 'Check-in-Quote je Ticketart', 'multichannel' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></section>
		<section class="mc-card"><h2><?php esc_html_e( 'Nach Badge-Farbe (%)', 'multichannel' ); ?></h2><?php echo MC_Charts::hbars( $clsbars, __( 'Check-in-Quote je Badge-Farbe', 'multichannel' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></section>
	</div>
	<section class="mc-card"><h2><?php esc_html_e( 'Check-ins nach Uhrzeit', 'multichannel' ); ?></h2><?php echo MC_Charts::bars( $hours, __( 'Check-ins pro Stunde', 'multichannel' ), '#1f9d55' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></section>

	<section class="mc-card">
		<h2><?php echo esc_html( sprintf( /* translators: %d: Anzahl */ __( 'Teilnehmer (%d)', 'multichannel' ), $total ) ); ?></h2>
		<form method="get" class="mc-filter"><input type="hidden" name="page" value="mc-checkin">
			<input type="search" name="q" value="<?php echo esc_attr( $f['q'] ); ?>" placeholder="<?php esc_attr_e( 'Suche: Name, Firma, E-Mail, Bestell-Nr.', 'multichannel' ); ?>">
			<select name="status"><option value=""><?php esc_html_e( 'Alle', 'multichannel' ); ?></option><option value="notin" <?php selected( $f['status'], 'notin' ); ?>><?php esc_html_e( 'Noch nicht da', 'multichannel' ); ?></option><option value="in" <?php selected( $f['status'], 'in' ); ?>><?php esc_html_e( 'Schon da', 'multichannel' ); ?></option><option value="cancelled" <?php selected( $f['status'], 'cancelled' ); ?>><?php esc_html_e( 'Storniert', 'multichannel' ); ?></option></select>
			<select name="product"><option value="0"><?php esc_html_e( 'Alle Ticketarten', 'multichannel' ); ?></option><?php foreach ( MC_Tickets::product_ids() as $pid ) : ?><option value="<?php echo esc_attr( $pid ); ?>" <?php selected( $f['product'], $pid ); ?>><?php echo esc_html( get_the_title( $pid ) ); ?></option><?php endforeach; ?></select>
			<select name="cls"><option value=""><?php esc_html_e( 'Alle Farben', 'multichannel' ); ?></option><?php foreach ( $cls as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $f['cls'], $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
			<button class="button"><?php esc_html_e( 'Filtern', 'multichannel' ); ?></button>
			<?php if ( current_user_can( 'mc_export' ) ) : ?><a class="button" href="<?php echo esc_url( MC_Export::url( 'attendees', 'csv' ) ); ?>"><?php esc_html_e( 'Als CSV', 'multichannel' ); ?></a><?php endif; ?>
		</form>
		<?php if ( empty( $rows ) ) : ?><p class="mc-muted"><?php esc_html_e( 'Keine Teilnehmer gefunden.', 'multichannel' ); ?></p><?php else : ?>
		<div class="mc-table-wrap"><table class="mc-table"><thead><tr><th><?php esc_html_e( 'Teilnehmer', 'multichannel' ); ?></th><th><?php esc_html_e( 'Firma', 'multichannel' ); ?></th><th><?php esc_html_e( 'Ticket', 'multichannel' ); ?></th><th><?php esc_html_e( 'Badge', 'multichannel' ); ?></th><th><?php esc_html_e( 'Status', 'multichannel' ); ?></th><th></th></tr></thead><tbody>
		<?php foreach ( $rows as $r ) : ?>
			<?php $bc = MC_Tickets::badge_class( (int) $r['product_id'] ); ?>
			<tr>
				<td><?php echo '' !== $r['attendee_name'] ? esc_html( $r['attendee_name'] ) : '<span class="mc-muted">' . esc_html__( 'ohne Namen', 'multichannel' ) . '</span>'; ?></td>
				<td><?php echo esc_html( $r['attendee_company'] ); ?></td>
				<td><?php echo esc_html( get_the_title( (int) $r['product_id'] ) ); ?></td>
				<td><span class="mc-chip mc-chip-<?php echo esc_attr( $bc ); ?>"><?php echo esc_html( $cls[ $bc ] ?? $bc ); ?></span></td>
				<td><span class="mc-tag mc-tag-<?php echo esc_attr( 'cancelled' === $r['status'] ? 'cancelled' : ( $r['checked_in_at'] ? 'paid' : 'new' ) ); ?>"><?php echo esc_html( 'cancelled' === $r['status'] ? __( 'storniert', 'multichannel' ) : ( $r['checked_in_at'] ? __( 'da ', 'multichannel' ) . substr( $r['checked_in_at'], 11, 5 ) : __( 'noch nicht da', 'multichannel' ) ) ); ?></span></td>
				<td class="mc-actions">
					<?php if ( 'valid' === $r['status'] ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="mc_ci_set"><input type="hidden" name="id" value="<?php echo esc_attr( (int) $r['id'] ); ?>"><input type="hidden" name="to" value="<?php echo $r['checked_in_at'] ? 'out' : 'in'; ?>"><input type="hidden" name="back" value="<?php echo esc_url( $here ); ?>"><?php wp_nonce_field( 'mc_ci_set' ); ?>
							<?php if ( $r['checked_in_at'] ) : ?><?php if ( current_user_can( 'mc_manage_tickets' ) ) : ?><button class="button"><?php esc_html_e( 'Zurücknehmen', 'multichannel' ); ?></button><?php endif; ?><?php else : ?><button class="button button-primary"><?php esc_html_e( 'Ist da', 'multichannel' ); ?></button><?php endif; ?></form>
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody></table></div>
		<?php if ( $total > 50 ) : ?><p class="mc-pager"><?php echo wp_kses_post( paginate_links( array( 'base' => add_query_arg( 'paged', '%#%', add_query_arg( array_filter( $f ), admin_url( 'admin.php?page=mc-checkin' ) ) ), 'format' => '', 'current' => $pg, 'total' => (int) ceil( $total / 50 ) ) ) ); ?></p><?php endif; ?>
		<?php endif; ?>
	</section>

	<section class="mc-card">
		<h2><?php esc_html_e( 'Letzte Scans', 'multichannel' ); ?></h2>
		<?php
		$log = (array) $wpdb->get_results( 'SELECT c.*, k.attendee_name, k.attendee_company FROM ' . MC_DB::t( 'checkins' ) . ' c LEFT JOIN ' . MC_DB::t( 'tickets' ) . ' k ON k.id = c.ticket_id ORDER BY c.id DESC LIMIT 20', ARRAY_A ); // phpcs:ignore WordPress.DB
		?>
		<?php if ( empty( $log ) ) : ?><p class="mc-muted"><?php esc_html_e( 'Noch nichts gescannt.', 'multichannel' ); ?></p><?php else : ?>
		<div class="mc-table-wrap"><table class="mc-table"><thead><tr><th><?php esc_html_e( 'Zeit', 'multichannel' ); ?></th><th><?php esc_html_e( 'Teilnehmer', 'multichannel' ); ?></th><th><?php esc_html_e( 'Ergebnis', 'multichannel' ); ?></th><th><?php esc_html_e( 'Von', 'multichannel' ); ?></th></tr></thead><tbody>
		<?php foreach ( $log as $l ) : ?>
			<?php $u = get_userdata( (int) $l['scanned_by'] ); $tag = $tags[ $l['result'] ] ?? array( $l['result'], 'new' ); ?>
			<tr><td><?php echo esc_html( $l['scanned_at'] ); ?></td><td><?php echo esc_html( trim( $l['attendee_name'] . ' ' . ( $l['attendee_company'] ? '(' . $l['attendee_company'] . ')' : '' ) ) ); ?></td><td><span class="mc-tag mc-tag-<?php echo esc_attr( $tag[1] ); ?>"><?php echo esc_html( $tag[0] ); ?></span></td><td><?php echo esc_html( $u ? $u->display_name : '' ); ?></td></tr>
		<?php endforeach; ?>
		</tbody></table></div><?php endif; ?>
	</section>
	<?php include MC_DIR . 'admin/views/checkin-test.php'; // Test-Ticket ?>
</div>
<script>
(function(){var c=document.getElementById('mc-auto-refresh'),t=null;try{c.checked=localStorage.getItem('mc_ar')==='1';}catch(e){}
function go(){if(t){clearTimeout(t);t=null;}if(c.checked){t=setTimeout(function(){location.reload();},30000);}}
c.addEventListener('change',function(){try{localStorage.setItem('mc_ar',c.checked?'1':'0');}catch(e){}go();});go();})();
</script>
