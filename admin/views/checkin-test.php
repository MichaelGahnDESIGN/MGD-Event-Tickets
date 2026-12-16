<?php
// Check-in: Karte Test-Tickets (aus checkin.php)
defined( 'ABSPATH' ) || exit;

if ( ! current_user_can( 'mc_manage_tickets' ) ) {
	return;
}
$mc_tests = MC_Test_Ticket::all();
$mc_prods = array();
foreach ( MC_Tickets::product_ids() as $pid ) {
	$mc_prods[ $pid ] = get_the_title( $pid );
}
$mc_post = esc_url( admin_url( 'admin-post.php' ) );
?>
<section class="mc-card" id="mc-test-ticket">
	<h2><?php esc_html_e( 'Test-Ticket für den Scanner', 'multichannel' ); ?></h2>
	<p class="mc-muted"><?php esc_html_e( 'Zum Ausprobieren des Scanners: Das Test-Ticket hat keine Bestellung, keine Rechnung, verschickt keine Mail und verbraucht keine echte Ticket-Nummer (es heißt TEST-001 usw.). Nach dem Test bitte löschen.', 'multichannel' ); ?></p>
	<form method="post" action="<?php echo $mc_post; // phpcs:ignore WordPress.Security.EscapeOutput ?>" class="mc-form">
		<input type="hidden" name="action" value="mc_test_ticket_create">
		<?php wp_nonce_field( 'mc_test_ticket_create' ); ?>
		<label><?php esc_html_e( 'Name auf dem Ticket', 'multichannel' ); ?><input type="text" name="name" placeholder="<?php esc_attr_e( 'Test Scanner', 'multichannel' ); ?>"></label>
		<label><?php esc_html_e( 'Ticketart (für Anzeige und Badge-Farbe)', 'multichannel' ); ?>
			<select name="product_id">
				<option value="0"><?php esc_html_e( '– ohne –', 'multichannel' ); ?></option>
				<?php foreach ( $mc_prods as $pid => $pname ) : ?><option value="<?php echo (int) $pid; ?>"><?php echo esc_html( $pname ); ?></option><?php endforeach; ?>
			</select></label>
		<p class="mc-wide"><button class="button button-primary"><?php esc_html_e( 'Test-Ticket erzeugen', 'multichannel' ); ?></button></p>
	</form>
	<?php foreach ( $mc_tests as $t ) : ?>
		<div style="display:flex;gap:20px;align-items:center;flex-wrap:wrap;border-top:1px solid #e3e3ea;padding:14px 0">
			<div style="background:#fff;padding:6px;border:1px solid #e3e3ea;border-radius:8px;width:150px"><?php echo MC_QR::svg( (string) $t['code'], 4 ); // phpcs:ignore WordPress.Security.EscapeOutput -- eigenes SVG ?></div>
			<div style="flex:1;min-width:220px">
				<strong><?php echo esc_html( $t['ticket_no'] . ' · ' . $t['attendee_name'] ); ?></strong><br>
				<span class="mc-muted"><?php echo esc_html( ( $t['product_id'] ? get_the_title( (int) $t['product_id'] ) . ' · ' : '' ) . implode( '-', str_split( strtoupper( substr( (string) $t['code'], 0, 12 ) ), 4 ) ) ); ?></span><br>
				<?php if ( $t['checked_in_at'] ) : ?>
					<span class="mc-tag"><?php echo esc_html( sprintf( /* translators: %s: Zeit */ __( 'eingecheckt %s', 'multichannel' ), wp_date( 'd.m. H:i', strtotime( $t['checked_in_at'] ) ) ) ); ?></span>
				<?php else : ?>
					<span class="mc-tag"><?php esc_html_e( 'noch nicht gescannt', 'multichannel' ); ?></span>
				<?php endif; ?>
			</div>
			<div style="display:flex;gap:8px;flex-wrap:wrap">
				<a class="button" target="_blank" rel="noopener" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mc_test_ticket_pdf&id=' . (int) $t['id'] ), 'mc_test_ticket_pdf' ) ); ?>"><?php esc_html_e( 'PDF öffnen', 'multichannel' ); ?></a>
				<form method="post" action="<?php echo $mc_post; // phpcs:ignore WordPress.Security.EscapeOutput ?>"><input type="hidden" name="action" value="mc_test_ticket_reset"><input type="hidden" name="id" value="<?php echo (int) $t['id']; ?>"><?php wp_nonce_field( 'mc_test_ticket_reset' ); ?><button class="button"><?php esc_html_e( 'Check-in zurücksetzen', 'multichannel' ); ?></button></form>
				<form method="post" action="<?php echo $mc_post; // phpcs:ignore WordPress.Security.EscapeOutput ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Test-Ticket wirklich löschen?', 'multichannel' ) ); ?>')"><input type="hidden" name="action" value="mc_test_ticket_delete"><input type="hidden" name="id" value="<?php echo (int) $t['id']; ?>"><?php wp_nonce_field( 'mc_test_ticket_delete' ); ?><button class="button" style="color:#b00020;border-color:#b00020"><?php esc_html_e( 'Löschen', 'multichannel' ); ?></button></form>
			</div>
		</div>
	<?php endforeach; ?>
</section>
