<?php
// Box "Aussteller Übersicht" (Teil von profiles.php, nur Aussteller) - Vars $partners $profiles $invites
defined( 'ABSPATH' ) || exit;

$pk_name = array();
foreach ( MC_Partners::packages() as $pk ) {
	$pk_name[ (int) $pk['id'] ] = (string) $pk['name'];
}
$has = array();
foreach ( $profiles as $pp ) {
	if ( (int) $pp['partner_id'] ) {
		$has[ (int) $pp['partner_id'] ] = true;
	}
}
$sent = array();
foreach ( $invites as $iv ) {
	if ( (int) $iv['link_id'] && empty( $sent[ (int) $iv['link_id'] ] ) ) {
		$sent[ (int) $iv['link_id'] ] = (string) $iv['created_at'];
	}
}
$rows = array_values( array_filter( $partners, static fn( $x ) => 'exhibitor' === $x['kind'] ) );
?>
<section class="mc-card" id="mc-ov">
	<h2><?php esc_html_e( 'Aussteller Übersicht', 'multichannel' ); ?></h2>
	<p class="description"><?php esc_html_e( 'Alle Aussteller aus „Sponsoren & Aussteller“. Standard: nur die, die noch keine Einladung bekommen haben. Mit „Anfrage senden“ lädst du sie zum Profil ein.', 'multichannel' ); ?></p>
	<p class="mc-ov-tools">
		<input type="search" id="mc-ov-q" placeholder="<?php esc_attr_e( 'Suchen: Name, Website …', 'multichannel' ); ?>" autocomplete="off">
		<select id="mc-ov-st">
			<option value="neu"><?php esc_html_e( 'Noch keine Einladung', 'multichannel' ); ?></option>
			<option value="eingeladen"><?php esc_html_e( 'Eingeladen, Profil fehlt noch', 'multichannel' ); ?></option>
			<option value="profil"><?php esc_html_e( 'Profil angelegt', 'multichannel' ); ?></option>
			<option value=""><?php esc_html_e( 'Alle', 'multichannel' ); ?></option>
		</select>
		<select id="mc-ov-pk"><option value=""><?php esc_html_e( 'Alle Pakete', 'multichannel' ); ?></option>
			<?php foreach ( $pk_name as $pid => $pn ) : ?><option value="<?php echo (int) $pid; ?>"><?php echo esc_html( $pn ); ?></option><?php endforeach; ?></select>
		<span class="mc-muted" id="mc-ov-n"></span>
	</p>
	<table class="widefat striped mc-ov-tbl"><thead><tr><th><?php esc_html_e( 'Aussteller', 'multichannel' ); ?></th><th><?php esc_html_e( 'Paket', 'multichannel' ); ?></th><th><?php esc_html_e( 'Status', 'multichannel' ); ?></th><th></th></tr></thead><tbody>
	<?php foreach ( $rows as $r ) :
		$id = (int) $r['id'];
		$st = ! empty( $has[ $id ] ) ? 'profil' : ( ! empty( $sent[ $id ] ) ? 'eingeladen' : 'neu' );
		$host = (string) preg_replace( '#^www\.#', '', (string) wp_parse_url( (string) $r['url'], PHP_URL_HOST ) );
		?>
		<tr data-st="<?php echo esc_attr( $st ); ?>" data-pk="<?php echo (int) $r['package_id']; ?>" data-q="<?php echo esc_attr( mb_strtolower( $r['name'] . ' ' . $host ) ); ?>">
			<td><strong><?php echo esc_html( $r['name'] ); ?></strong><?php echo '' !== $host ? '<br><small>' . esc_html( $host ) . '</small>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
			<td><?php echo esc_html( $pk_name[ (int) $r['package_id'] ] ?? '–' ); ?></td>
			<td><?php
			if ( 'profil' === $st ) {
				esc_html_e( 'Profil angelegt', 'multichannel' );
			} elseif ( 'eingeladen' === $st ) {
				echo esc_html( sprintf( /* translators: %s: Datum */ __( 'eingeladen am %s', 'multichannel' ), wp_date( 'd.m.Y', strtotime( $sent[ $id ] ) ) ) );
			} else {
				esc_html_e( 'noch keine Einladung', 'multichannel' );
			}
			?></td>
			<td><?php if ( 'profil' !== $st ) : ?><button type="button" class="button mc-ov-send" data-id="<?php echo $id; // phpcs:ignore WordPress.Security.EscapeOutput ?>"><?php echo esc_html( 'eingeladen' === $st ? __( 'Erneut senden', 'multichannel' ) : __( 'Anfrage senden', 'multichannel' ) ); ?></button><?php endif; ?></td>
		</tr>
	<?php endforeach; ?>
	</tbody></table>
	<p class="mc-muted" id="mc-ov-none" hidden><?php esc_html_e( 'Keine Aussteller in dieser Auswahl.', 'multichannel' ); ?></p>
</section>
<style>.mc-ov-tools{display:flex;flex-wrap:wrap;gap:8px;align-items:center}.mc-ov-tools input{min-width:240px}.mc-ov-tbl td{vertical-align:middle}</style>
<script>
(function(){
	var q=document.getElementById('mc-ov-q'),st=document.getElementById('mc-ov-st'),pk=document.getElementById('mc-ov-pk'),n=document.getElementById('mc-ov-n'),none=document.getElementById('mc-ov-none');
	var rows=[].slice.call(document.querySelectorAll('.mc-ov-tbl tbody tr'));
	function ap(){var t=q.value.trim().toLowerCase(),c=0;rows.forEach(function(r){var ok=(!t||r.getAttribute('data-q').indexOf(t)>-1)&&(!st.value||r.getAttribute('data-st')===st.value)&&(!pk.value||r.getAttribute('data-pk')===pk.value);r.hidden=!ok;if(ok){c++;}});n.textContent=c+' von '+rows.length;none.hidden=c>0;}
	[q,st,pk].forEach(function(e){e.addEventListener('input',ap);e.addEventListener('change',ap);});ap();
	// Aufruf aus Sponsoren & Aussteller (?einladen=ID): Fenster gleich öffnen
	var em=location.search.match(/[?&]einladen=(\d+)/);
	if(em){var s0=document.getElementById('mc-inv-link');s0.value=em[1];s0.dispatchEvent(new Event('change'));document.getElementById('mc-inv-modal').hidden=false;document.getElementById('mc-inv-mail').focus();}
	// Anfrage senden > Fenster mit vorgewähltem Aussteller
	[].forEach.call(document.querySelectorAll('.mc-ov-send'),function(b){b.addEventListener('click',function(){
		var s=document.getElementById('mc-inv-link');s.value=b.getAttribute('data-id');s.dispatchEvent(new Event('change'));
		document.getElementById('mc-inv-modal').hidden=false;document.getElementById('mc-inv-mail').focus();});});
})();
</script>
