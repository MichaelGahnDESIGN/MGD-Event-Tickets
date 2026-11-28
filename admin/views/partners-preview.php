<?php
defined( 'ABSPATH' ) || exit;
// Logo Vorschau mit Größen-Regler (Kachel wie im Frontend) - kommt aus partners.php ($r, $src)
$scl = isset( $r['logo_scale'] ) && (int) $r['logo_scale'] > 0 ? (int) $r['logo_scale'] : 100;
?>
<div class="mc-pv">
	<ul class="mc-pt-grid mc-pt-single" style="--mc-c:1"><li class="mc-pt-tile"><span class="mc-pt-box" id="mc-pv-box" data-scale="<?php echo esc_attr( $scl ); ?>"><img id="mc-logo-prev" src="<?php echo esc_url( $src ); ?>" alt="" <?php echo '' === $src ? 'hidden' : ''; ?>></span></li></ul>
	<label class="mc-pv-rg"><?php esc_html_e( 'Größe in der Kachel (100 % = größte Darstellung, weniger = mehr Rand)', 'multichannel' ); ?>
		<span><input type="range" name="logo_scale" id="mc-pv-scale" min="40" max="100" step="5" value="<?php echo esc_attr( $scl ); ?>"> <strong id="mc-pv-out"><?php echo esc_html( $scl ); ?> %</strong></span>
	</label>
</div>
