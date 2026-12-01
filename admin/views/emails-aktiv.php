<?php
// E-Mails > Aktiv: alle Mails in einer Liste, Suche + Filter, Schalter an/aus, Bearbeiten (Teil von emails.php)
defined( 'ABSPATH' ) || exit;

$mc_all  = MC_Mail_Templates::all();
$mc_skip = array( MC_Mail_Woo::GZD, 'order_steps' ); // Textteile ohne eigenen Versand
$mc_grp  = array();
foreach ( $mc_all as $k => $t ) {
	if ( ! in_array( $k, $mc_skip, true ) ) {
		$mc_grp[ $t[1] ] = true;
	}
}
$mc_on  = 0;
$mc_off = 0;
?>
<div class="mc-card">
	<p class="description"><?php esc_html_e( 'Alle Mails auf einen Blick. Schalter aus = diese Mail wird nicht mehr verschickt (Testmails gehen trotzdem). Mit „Bearbeiten“ kommst du zu Betreff und Text.', 'multichannel' ); ?></p>
	<div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:12px 0">
		<input type="search" id="mc-ma-q" placeholder="<?php esc_attr_e( 'Mail suchen …', 'multichannel' ); ?>" style="min-width:240px">
		<select id="mc-ma-g"><option value=""><?php esc_html_e( 'Alle Bereiche', 'multichannel' ); ?></option><?php foreach ( array_keys( $mc_grp ) as $g ) : ?><option><?php echo esc_html( $g ); ?></option><?php endforeach; ?></select>
		<select id="mc-ma-s"><option value=""><?php esc_html_e( 'Aktiv und aus', 'multichannel' ); ?></option><option value="1"><?php esc_html_e( 'Nur aktive', 'multichannel' ); ?></option><option value="0"><?php esc_html_e( 'Nur ausgeschaltete', 'multichannel' ); ?></option></select>
		<span class="mc-muted" id="mc-ma-n" style="margin-left:auto"></span>
	</div>
	<table class="widefat striped" id="mc-ma">
		<thead><tr><th style="width:90px"><?php esc_html_e( 'Aktiv', 'multichannel' ); ?></th><th><?php esc_html_e( 'Mail', 'multichannel' ); ?></th><th><?php esc_html_e( 'Bereich', 'multichannel' ); ?></th><th></th></tr></thead>
		<tbody>
		<?php foreach ( $mc_all as $k => $t ) : ?>
			<?php
			if ( in_array( $k, $mc_skip, true ) ) {
				continue;
			}
			$a = MC_Mail_Templates::active( $k );
			$a ? ++$mc_on : ++$mc_off;
			?>
			<tr data-g="<?php echo esc_attr( $t[1] ); ?>" data-s="<?php echo $a ? '1' : '0'; ?>" data-q="<?php echo esc_attr( strtolower( $t[0] . ' ' . $t[1] . ' ' . $k ) ); ?>">
				<td>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="mc_mail_toggle"><input type="hidden" name="key" value="<?php echo esc_attr( $k ); ?>"><input type="hidden" name="on" value="<?php echo $a ? '0' : '1'; ?>">
						<?php wp_nonce_field( 'mc_mail_toggle' ); ?>
						<button type="submit" class="mc-switch<?php echo $a ? ' is-on' : ''; ?>" role="switch" aria-checked="<?php echo $a ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( $t[0] ); ?>"><span></span></button>
					</form>
				</td>
				<td><strong><?php echo esc_html( $t[0] ); ?></strong><?php echo MC_Mail_Templates::is_custom( $k ) ? ' <span class="mc-muted">✎</span>' : ''; ?></td>
				<td><span class="mc-tag"><?php echo esc_html( $t[1] ); ?></span></td>
				<td style="text-align:right"><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=mc-emails&tab=texte&vorlage=' . rawurlencode( $k ) ) ); ?>"><?php esc_html_e( 'Bearbeiten', 'multichannel' ); ?></a></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<p class="mc-muted"><?php echo esc_html( sprintf( /* translators: 1: aktiv, 2: aus */ __( '%1$d aktiv, %2$d ausgeschaltet', 'multichannel' ), $mc_on, $mc_off ) ); ?></p>
</div>
<style>
.mc-switch{position:relative;width:46px;height:26px;border-radius:99px;border:0;background:#c3c4c7;cursor:pointer;padding:0;transition:background .2s}
.mc-switch span{position:absolute;top:3px;left:3px;width:20px;height:20px;border-radius:50%;background:#fff;transition:left .2s;box-shadow:0 1px 3px rgba(0,0,0,.3)}
.mc-switch.is-on{background:var(--mc-primary,#D9076D)}
.mc-switch.is-on span{left:23px}
.mc-switch:focus-visible{outline:2px solid var(--mc-primary,#D9076D);outline-offset:2px}
</style>
<script>
// Suche + Filter ohne Neuladen, Filter merken
(function () {
	var q = document.getElementById('mc-ma-q'), g = document.getElementById('mc-ma-g'), s = document.getElementById('mc-ma-s'), n = document.getElementById('mc-ma-n');
	var rows = [].slice.call(document.querySelectorAll('#mc-ma tbody tr'));
	try { var m = JSON.parse(sessionStorage.getItem('mc_ma') || '{}'); q.value = m.q || ''; g.value = m.g || ''; s.value = m.s || ''; } catch (e) {}
	function run() {
		var t = q.value.toLowerCase().trim(), c = 0;
		rows.forEach(function (r) {
			var ok = (!t || r.dataset.q.indexOf(t) > -1) && (!g.value || r.dataset.g === g.value) && (!s.value || r.dataset.s === s.value);
			r.style.display = ok ? '' : 'none'; if (ok) { c++; }
		});
		n.textContent = c + ' / ' + rows.length;
		try { sessionStorage.setItem('mc_ma', JSON.stringify({ q: q.value, g: g.value, s: s.value })); } catch (e) {}
	}
	[q, g, s].forEach(function (el) { el.addEventListener('input', run); el.addEventListener('change', run); });
	run();
})();
</script>
