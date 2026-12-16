<?php
// Tabs + Suche + Filter (Teil von profiles.php) - Vars $profiles $invites
defined( 'ABSPATH' ) || exit;

$cnt_p = array( 'draft' => 0, 'published' => 0, 'hidden' => 0 );
foreach ( $profiles as $pp ) {
	$k = empty( $pp['published'] ) ? 'draft' : ( ! empty( $pp['visible'] ) ? 'published' : 'hidden' );
	++$cnt_p[ $k ];
}
$wait_b  = array_map( 'intval', array_column( MC_Profile_Notify::waiting_profiles(), 'id' ) );
$cnt_ap  = 0;
$cnt_nl  = 0;
foreach ( $profiles as $pp ) {
	if ( (int) $pp['user_id'] > 0 && in_array( (int) $pp['id'], $wait_b, true ) ) {
		++$cnt_ap;
	}
	if ( 0 === (int) $pp['user_id'] ) {
		++$cnt_nl;
	}
}
$cnt_i = array( 'open' => 0, 'used' => 0, 'off' => 0 );
foreach ( $invites as $ii ) {
	++$cnt_i[ MC_Invites::status( $ii ) ];
}
?>
<section class="mc-card mc-pfb" id="mc-pfb">
	<div class="mc-pfb-tabs" role="tablist">
		<button type="button" class="mc-pfb-tab is-on" data-tab="profiles" role="tab"><?php esc_html_e( 'Profile', 'multichannel' ); ?> <span class="mc-pfb-n"><?php echo count( $profiles ); ?></span></button>
		<button type="button" class="mc-pfb-tab" data-tab="approve" role="tab"><?php esc_html_e( 'Freigabe', 'multichannel' ); ?> <span class="mc-pfb-n"><?php echo (int) $cnt_ap; ?></span></button>
		<button type="button" class="mc-pfb-tab" data-tab="nolink" role="tab"><?php esc_html_e( 'Verknüpfung fehlt', 'multichannel' ); ?> <span class="mc-pfb-n"><?php echo (int) $cnt_nl; ?></span></button>
		<button type="button" class="mc-pfb-tab" data-tab="invites" role="tab"><?php esc_html_e( 'Einladungen', 'multichannel' ); ?> <span class="mc-pfb-n"><?php echo count( $invites ); ?></span></button>
	</div>
	<div class="mc-pfb-tools">
		<label class="screen-reader-text" for="mc-pfb-q"><?php esc_html_e( 'Suchen', 'multichannel' ); ?></label>
		<input type="search" id="mc-pfb-q" placeholder="<?php esc_attr_e( 'Suchen: Name, Firma, E-Mail, Vortrag …', 'multichannel' ); ?>" autocomplete="off">
		<input type="hidden" id="mc-pfb-kind" value="">
		<button type="button" class="button" id="mc-pfb-reset"><?php esc_html_e( 'Zurücksetzen', 'multichannel' ); ?></button>
		<span class="mc-pfb-count" id="mc-pfb-count" aria-live="polite"></span>
	</div>
	<div class="mc-pfb-chips" data-for="profiles">
		<button type="button" class="mc-chip is-on" data-status=""><?php esc_html_e( 'Alle', 'multichannel' ); ?></button>
		<button type="button" class="mc-chip" data-status="draft"><?php esc_html_e( 'Entwurf', 'multichannel' ); ?> <b><?php echo (int) $cnt_p['draft']; ?></b></button>
		<button type="button" class="mc-chip" data-status="published"><?php esc_html_e( 'Veröffentlicht', 'multichannel' ); ?> <b><?php echo (int) $cnt_p['published']; ?></b></button>
		<button type="button" class="mc-chip" data-status="hidden"><?php esc_html_e( 'Ausgeblendet', 'multichannel' ); ?> <b><?php echo (int) $cnt_p['hidden']; ?></b></button>
	</div>
	<div class="mc-pfb-chips" data-for="invites" hidden>
		<button type="button" class="mc-chip is-on" data-status=""><?php esc_html_e( 'Alle', 'multichannel' ); ?></button>
		<button type="button" class="mc-chip" data-status="open"><?php esc_html_e( 'Offen', 'multichannel' ); ?> <b><?php echo (int) $cnt_i['open']; ?></b></button>
		<button type="button" class="mc-chip" data-status="used"><?php esc_html_e( 'Benutzt', 'multichannel' ); ?> <b><?php echo (int) $cnt_i['used']; ?></b></button>
		<button type="button" class="mc-chip" data-status="off"><?php esc_html_e( 'Ausgeschaltet', 'multichannel' ); ?> <b><?php echo (int) $cnt_i['off']; ?></b></button>
	</div>
</section>
