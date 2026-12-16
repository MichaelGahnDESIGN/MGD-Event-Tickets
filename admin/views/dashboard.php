<?php
// Übersicht / Statistik-Dashboard (Vars $title $tables $checks)
defined( 'ABSPATH' ) || exit;

$range = isset( $_GET['range'] ) && in_array( $_GET['range'], array( '30', '90', 'year' ), true ) ? sanitize_key( wp_unslash( $_GET['range'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification
$s     = MC_Stats::summary( $range );
$eur   = static function ( float $v ): string {
	return number_format_i18n( $v, 2 ) . ' €';
};
$cl    = MC_Tickets::badge_classes();
$cols  = array( 'standard' => MC_Colors::hex( 'primary', '#D9076D' ), 'silver' => '#9aa0a8', 'gold' => '#c99a1b' );
$tk    = $s['tickets'];
$pct   = static function ( int $a, int $b ): string {
	return $b > 0 ? number_format_i18n( 100 * $a / $b, 0 ) . ' %' : '–';
};
$days  = array();
$rev   = array();
foreach ( $s['by_day'] as $d => $v ) {
	$days[] = array( substr( $d, 8, 2 ) . '.' . substr( $d, 5, 2 ) . '.', $v[0] );
	$rev[]  = array( substr( $d, 8, 2 ) . '.' . substr( $d, 5, 2 ) . '.', round( $v[1], 2 ) );
}
$prod = array();
foreach ( $s['by_prod'] as $p ) {
	$prod[] = array( $p['name'], $p['qty'], $cols[ $p['class'] ] ?? MC_Colors::hex( 'primary', '#D9076D' ) );
}
$cls = array();
foreach ( $cl as $k => $lbl ) {
	if ( ! empty( $s['by_class'][ $k ] ) ) {
		$cls[] = array( $lbl, $s['by_class'][ $k ], $cols[ $k ] );
	}
}
$hours = array();
for ( $h = 6; $h <= 20; $h++ ) {
	$hours[] = array( sprintf( '%02d', $h ), $s['by_hour'][ $h ] );
}
$coupon_orders = 0;
$coupon_sum    = 0.0;
foreach ( $s['coupons'] as $c ) {
	$coupon_orders += $c[0];
	$coupon_sum    += $c[1];
}
?>
<div class="wrap mc-wrap">
	<header class="mc-head"><h1><?php echo esc_html( $title ); ?></h1><span class="mc-pill"><?php echo esc_html( 'v' . MC_VERSION ); ?></span></header>
	<?php MC_Settings_Search::box(); ?>
	<?php MC_Sale_Window::card(); ?>

	<?php if ( empty( MC_Tickets::product_ids() ) ) : ?>
		<section class="mc-card"><p><?php esc_html_e( 'Noch keine Ticket-Produkte gewählt. Bitte unter „Tickets & Teilnehmer" ankreuzen, welche Produkte Tickets sind.', 'multichannel' ); ?></p></section>
	<?php else : ?>
	<form method="get" class="mc-filter">
		<input type="hidden" name="page" value="multichannel">
		<select name="range" onchange="this.form.submit()" aria-label="<?php esc_attr_e( 'Zeitraum', 'multichannel' ); ?>">
			<option value="all" <?php selected( $range, 'all' ); ?>><?php esc_html_e( 'Alle Zeit', 'multichannel' ); ?></option>
			<option value="30" <?php selected( $range, '30' ); ?>><?php esc_html_e( 'Letzte 30 Tage', 'multichannel' ); ?></option>
			<option value="90" <?php selected( $range, '90' ); ?>><?php esc_html_e( 'Letzte 90 Tage', 'multichannel' ); ?></option>
			<option value="year" <?php selected( $range, 'year' ); ?>><?php esc_html_e( 'Dieses Jahr', 'multichannel' ); ?></option>
		</select>
		<noscript><button class="button"><?php esc_html_e( 'Zeigen', 'multichannel' ); ?></button></noscript>
		<span class="mc-muted"><?php esc_html_e( 'Zahlen werden 5 Minuten zwischengespeichert. Nur Bestellungen mit Ticket-Produkten.', 'multichannel' ); ?></span>
	</form>

	<div class="mc-cards mc-stats">
		<div class="mc-tile"><strong><?php echo esc_html( $s['paid']['tickets'] ); ?></strong><span><?php esc_html_e( 'Tickets bezahlt', 'multichannel' ); ?> (<?php echo esc_html( $s['paid']['orders'] ); ?> <?php esc_html_e( 'Bestellungen', 'multichannel' ); ?>)</span></div>
		<div class="mc-tile"><strong><?php echo esc_html( $eur( $s['paid']['net'] ) ); ?></strong><span><?php esc_html_e( 'Umsatz netto (bezahlt)', 'multichannel' ); ?></span></div>
		<div class="mc-tile"><strong><?php echo esc_html( $eur( $s['paid']['gross'] ) ); ?></strong><span><?php esc_html_e( 'Umsatz brutto (bezahlt)', 'multichannel' ); ?></span></div>
		<div class="mc-tile"><strong><?php echo esc_html( $eur( $s['open']['gross'] ) ); ?></strong><span><?php echo esc_html( sprintf( /* translators: 1: Tickets, 2: Bestellungen */ __( 'noch offen: %1$d Tickets in %2$d Bestellungen', 'multichannel' ), $s['open']['tickets'], $s['open']['orders'] ) ); ?></span></div>
		<div class="mc-tile"><strong><?php echo esc_html( $tk['checkedin'] . ' / ' . $tk['total'] ); ?></strong><span><?php echo esc_html( sprintf( /* translators: %s: Prozent */ __( 'Check-in (%s schon da)', 'multichannel' ), $pct( $tk['checkedin'], $tk['total'] ) ) ); ?></span></div>
		<div class="mc-tile"><strong><?php echo esc_html( $pct( $tk['named'], $tk['total'] ) ); ?></strong><span><?php esc_html_e( 'Tickets mit Teilnehmername', 'multichannel' ); ?></span></div>
		<div class="mc-tile"><strong><?php echo esc_html( $coupon_orders ); ?></strong><span><?php echo esc_html( sprintf( /* translators: %s: Betrag */ __( 'Bestellungen mit Rabatt-Code (%s Rabatt)', 'multichannel' ), $eur( $coupon_sum ) ) ); ?></span></div>
		<div class="mc-tile"><strong><?php echo esc_html( $s['lost']['tickets'] ); ?></strong><span><?php esc_html_e( 'Tickets storniert/erstattet', 'multichannel' ); ?></span></div>
	</div>

	<div class="mc-grid2">
		<section class="mc-card"><h2><?php esc_html_e( 'Tickets pro Tag (bezahlt)', 'multichannel' ); ?></h2><?php echo MC_Charts::bars( $days, __( 'Verkaufte Tickets pro Tag', 'multichannel' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></section>
		<section class="mc-card"><h2><?php esc_html_e( 'Umsatz pro Tag, netto in €', 'multichannel' ); ?></h2><?php echo MC_Charts::bars( $rev, __( 'Umsatz netto pro Tag', 'multichannel' ), MC_Colors::hex( 'dark', '#12111D' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></section>
	</div>

	<div class="mc-grid2">
		<section class="mc-card"><h2><?php esc_html_e( 'Ticketarten (Anzahl)', 'multichannel' ); ?></h2><?php echo MC_Charts::hbars( $prod, __( 'Tickets je Ticketart', 'multichannel' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<details><summary><?php esc_html_e( 'Zahlen ansehen', 'multichannel' ); ?></summary>
				<table class="mc-table"><thead><tr><th><?php esc_html_e( 'Ticketart', 'multichannel' ); ?></th><th><?php esc_html_e( 'Anzahl', 'multichannel' ); ?></th><th><?php esc_html_e( 'Netto', 'multichannel' ); ?></th></tr></thead><tbody>
				<?php foreach ( $s['by_prod'] as $p ) : ?><tr><td><?php echo esc_html( $p['name'] ); ?></td><td><?php echo esc_html( $p['qty'] ); ?></td><td><?php echo esc_html( $eur( $p['net'] ) ); ?></td></tr><?php endforeach; ?>
				</tbody></table></details></section>
		<section class="mc-card"><h2><?php esc_html_e( 'Badge-Farben (Anzahl)', 'multichannel' ); ?></h2><?php echo MC_Charts::hbars( $cls, __( 'Tickets je Badge-Farbe', 'multichannel' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<p class="mc-muted"><?php esc_html_e( 'So viele vorgedruckte Badges je Farbe werden gebraucht (ohne stornierte).', 'multichannel' ); ?></p></section>
	</div>

	<div class="mc-grid2">
		<section class="mc-card"><h2><?php esc_html_e( 'Rabatt-Codes', 'multichannel' ); ?></h2>
			<?php if ( empty( $s['coupons'] ) ) : ?><p class="mc-muted"><?php esc_html_e( 'Noch keine Rabatt-Codes benutzt.', 'multichannel' ); ?></p><?php else : ?>
				<table class="mc-table"><thead><tr><th><?php esc_html_e( 'Code', 'multichannel' ); ?></th><th><?php esc_html_e( 'Genutzt', 'multichannel' ); ?></th><th><?php esc_html_e( 'Rabatt', 'multichannel' ); ?></th></tr></thead><tbody>
				<?php foreach ( array_slice( $s['coupons'], 0, 15, true ) as $code => $c ) : ?><tr><td><code><?php echo esc_html( $code ); ?></code></td><td><?php echo esc_html( $c[0] ); ?></td><td><?php echo esc_html( $eur( $c[1] ) ); ?></td></tr><?php endforeach; ?>
				</tbody></table>
			<?php endif; ?></section>
		<section class="mc-card"><h2><?php esc_html_e( 'Check-ins nach Uhrzeit', 'multichannel' ); ?></h2><?php echo MC_Charts::bars( $hours, __( 'Check-ins pro Stunde', 'multichannel' ), '#1f9d55' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<p class="mc-muted"><?php echo esc_html( sprintf( /* translators: 1: ok, 2: doppelt, 3: unbekannt */ __( 'Scans insgesamt: %1$d eingecheckt, %2$d doppelt, %3$d unbekannt.', 'multichannel' ), $s['scans']['ok'] ?? 0, $s['scans']['duplicate'] ?? 0, $s['scans']['invalid'] ?? 0 ) ); ?></p></section>
	</div>
	<?php endif; ?>

	<details class="mc-card mc-tech">
		<summary><strong><?php esc_html_e( 'Technik-Check', 'multichannel' ); ?></strong></summary>
		<ul class="mc-checks">
			<?php foreach ( $checks as $label => $val ) : ?><li><?php echo '' !== $val ? '✅' : '🚫'; ?> <?php echo esc_html( $label ); ?> <span class="mc-muted"><?php echo esc_html( $val ); ?></span></li><?php endforeach; ?>
			<?php foreach ( $tables as $key => $ok ) : ?><li><?php echo $ok ? '✅' : '🚫'; ?> <code><?php echo esc_html( 'mc_' . $key ); ?></code></li><?php endforeach; ?>
		</ul>
	</details>
</div>
