<?php
// Verkauf - Abkürzungen zu WooCommerce + Export
defined( 'ABSPATH' ) || exit;

$hpos   = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
$orders = $hpos ? admin_url( 'admin.php?page=wc-orders' ) : admin_url( 'edit.php?post_type=shop_order' );
$cards  = array(
	array( __( 'Bestellungen', 'multichannel' ), __( 'Alle Käufe, Zahlstatus, Käufer, Erstattungen.', 'multichannel' ), $orders, 'edit_shop_orders' ),
	array( __( 'Rabatt-Codes', 'multichannel' ), __( 'Codes anlegen, Laufzeit, Nutzung, nur für bestimmte Produkte.', 'multichannel' ), admin_url( 'edit.php?post_type=shop_coupon' ), 'edit_shop_coupons' ),
	array( __( 'Produkte (Ticketarten)', 'multichannel' ), __( 'Preise, Steuer, Lagerbestand = Kontingent.', 'multichannel' ), admin_url( 'edit.php?post_type=product' ), 'edit_products' ),
	array( __( 'Rechnungen und E-Rechnung', 'multichannel' ), __( 'Germanized Pro: Rechnungen, Stornierungen, ZUGFeRD/XRechnung.', 'multichannel' ), admin_url( 'admin.php?page=wc-settings&tab=germanized-storeabill' ), 'manage_woocommerce' ),
	array( __( 'Zahlungsarten', 'multichannel' ), __( 'Nets Easy, Rechnung und mehr.', 'multichannel' ), admin_url( 'admin.php?page=wc-settings&tab=checkout' ), 'manage_woocommerce' ),
);
?>
<div class="wrap mc-wrap">
	<header class="mc-head"><h1><?php echo esc_html( $title ); ?></h1><span class="mc-pill"><?php echo esc_html( 'v' . MC_VERSION ); ?></span></header>
	<?php MC_Actions::show_flash(); ?>

	<section class="mc-card">
		<h2><?php esc_html_e( 'Abkürzungen zu WooCommerce', 'multichannel' ); ?></h2>
		<div class="mc-cards">
			<?php foreach ( $cards as $c ) : ?>
				<?php if ( current_user_can( $c[3] ) ) : ?>
					<a class="mc-tile" href="<?php echo esc_url( $c[2] ); ?>"><strong><?php echo esc_html( $c[0] ); ?></strong><span><?php echo esc_html( $c[1] ); ?></span></a>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
	</section>

	<?php include MC_DIR . 'admin/views/sales-list.php'; ?>

	<?php if ( current_user_can( 'mc_export' ) ) : ?>
	<section class="mc-card">
		<h2><?php esc_html_e( 'Export', 'multichannel' ); ?></h2>
		<p class="mc-muted"><?php esc_html_e( 'Käufe = alle WooCommerce-Bestellungen mit Ticket-Produkten. Teilnehmer = alle Tickets mit Namen. Ticket-Codes stehen nie im Export.', 'multichannel' ); ?></p>
		<p class="mc-actions mc-actions-row">
			<a class="button button-primary" href="<?php echo esc_url( MC_Export::url( 'orders', 'csv' ) ); ?>"><?php esc_html_e( 'Käufe CSV', 'multichannel' ); ?></a>
			<a class="button button-primary" href="<?php echo esc_url( MC_Export::url( 'orders', 'json' ) ); ?>"><?php esc_html_e( 'Käufe JSON', 'multichannel' ); ?></a>
			<a class="button" href="<?php echo esc_url( MC_Export::url( 'attendees', 'csv' ) ); ?>"><?php esc_html_e( 'Teilnehmer CSV', 'multichannel' ); ?></a>
			<a class="button" href="<?php echo esc_url( MC_Export::url( 'attendees', 'json' ) ); ?>"><?php esc_html_e( 'Teilnehmer JSON', 'multichannel' ); ?></a>
		</p>
	</section>
	<?php endif; ?>
</div>
