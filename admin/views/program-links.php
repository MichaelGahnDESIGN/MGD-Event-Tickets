<?php
// Programm - Reiter Verknüpfungen, aus program.php (Vars $base)
defined( 'ABSPATH' ) || exit;

$items = MC_Link_Check::open_items();
$post  = admin_url( 'admin-post.php' );
$sug   = count( array_filter( wp_list_pluck( $items, 'profile' ) ) );
$dups  = MC_Link_Check::duplicates();
?>
<?php if ( $dups ) : ?>
<section class="mc-card">
	<h2><?php esc_html_e( 'Vermutlich doppelt', 'multichannel' ); ?></h2>
	<p><?php esc_html_e( 'Links steht dein Programmpunkt, rechts der Vortrag, den der Speaker selbst eingetragen hat. Ist es derselbe, klick auf „Zusammenführen“: Titel, Stage und Zeit aus deinem Programm bleiben (fehlt dort der Text, kommt der vom Speaker), der Vorschlag verschwindet. Sind es zwei verschiedene Vorträge, mach nichts.', 'multichannel' ); ?></p>
	<div class="mc-table-wrap"><table class="mc-table"><thead><tr>
		<th><?php esc_html_e( 'In deinem Programm', 'multichannel' ); ?></th><th><?php esc_html_e( 'Vorschlag vom Speaker', 'multichannel' ); ?></th><th></th>
	</tr></thead><tbody>
	<?php foreach ( $dups as $d ) : $ds = $d['session']; ?>
		<tr>
			<td><a href="<?php echo esc_url( add_query_arg( 'edit', (int) $ds['id'], $base ) ); ?>"><strong><?php echo esc_html( $ds['title'] ); ?></strong></a><br><small><?php echo esc_html( trim( MC_Program::time_text( $ds ) . ' · ' . ( 'live' === $ds['status'] ? __( 'sichtbar', 'multichannel' ) : __( 'Entwurf', 'multichannel' ) ), ' ·' ) ); ?></small></td>
			<td><a href="<?php echo esc_url( add_query_arg( 'edit', (int) $d['draft']['id'], $base ) ); ?>"><strong><?php echo esc_html( $d['draft']['title'] ); ?></strong></a><br><small><?php echo esc_html( $d['profile']['name'] ); ?></small></td>
			<td>
				<form method="post" action="<?php echo esc_url( $post ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Ist das wirklich derselbe Vortrag? Der Vorschlag vom Speaker wird entfernt und das Profil zeigt ab jetzt deinen Programmpunkt.', 'multichannel' ) ); ?>')">
					<input type="hidden" name="action" value="mc_link_merge"><input type="hidden" name="session_id" value="<?php echo esc_attr( (int) $ds['id'] ); ?>"><input type="hidden" name="profile_id" value="<?php echo esc_attr( (int) $d['profile']['id'] ); ?>"><?php wp_nonce_field( 'mc_link_merge' ); ?>
					<button class="button button-primary"><?php esc_html_e( 'Zusammenführen', 'multichannel' ); ?></button>
				</form>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody></table></div>
</section>
<?php endif; ?>
<section class="mc-card">
	<h2><?php esc_html_e( 'Fehlende Verknüpfungen Programm und Speaker', 'multichannel' ); ?></h2>
	<p><?php esc_html_e( 'Hier stehen Sprecher aus dem Programm, die noch nicht mit einem Speaker-Profil verknüpft sind. Erst mit Verknüpfung gibt es im Programm den Speaker-Button und das Profil-Fenster. Nach dem Klick auf „Verknüpfen“ zeigt das Profil diesen Programmpunkt mit Stage und Zeit, sobald er sichtbar ist. An deinem Programm ändert sich nichts.', 'multichannel' ); ?></p>
<?php if ( ! $items ) : ?>
	<p class="mc-flash mc-flash-ok"><?php esc_html_e( 'Alles verknüpft. Nichts zu tun.', 'multichannel' ); ?></p>
<?php else : ?>
	<?php if ( $sug ) : ?>
	<form method="post" action="<?php echo esc_url( $post ); ?>" onsubmit="return confirm('<?php echo esc_js( sprintf( /* translators: %d: Anzahl */ __( 'Alle %d passenden Vorschläge verknüpfen?', 'multichannel' ), $sug ) ); ?>')">
		<input type="hidden" name="action" value="mc_link_apply"><input type="hidden" name="all" value="1"><?php wp_nonce_field( 'mc_link_apply' ); ?>
		<p><button class="button button-primary"><?php echo esc_html( sprintf( /* translators: %d: Anzahl */ __( 'Alle %d Vorschläge verknüpfen', 'multichannel' ), $sug ) ); ?></button></p>
	</form>
	<?php endif; ?>
	<div class="mc-table-wrap"><table class="mc-table"><thead><tr>
		<th><?php esc_html_e( 'Programmpunkt', 'multichannel' ); ?></th><th><?php esc_html_e( 'Sprecher im Programm', 'multichannel' ); ?></th><th><?php esc_html_e( 'Passendes Profil', 'multichannel' ); ?></th><th></th>
	</tr></thead><tbody>
	<?php foreach ( $items as $it ) : $s = $it['session']; $p = $it['profile']; $o = $it['other']; ?>
		<tr>
			<td>
				<a href="<?php echo esc_url( add_query_arg( 'edit', (int) $s['id'], $base ) ); ?>"><strong><?php echo esc_html( $s['title'] ); ?></strong></a><br>
				<small><?php echo esc_html( trim( ( $s['stage_name'] ?? '' ) . ' ' . ( '' !== (string) $s['starts_at'] ? wp_date( 'H:i', strtotime( (string) $s['starts_at'] ) ) : '' ) ) ); ?> · <?php echo esc_html( 'live' === $s['status'] ? __( 'sichtbar', 'multichannel' ) : __( 'Entwurf', 'multichannel' ) ); ?></small>
			</td>
			<td><?php echo esc_html( $it['name'] ); ?></td>
			<td>
			<?php if ( $p ) : ?>
				<strong><?php echo esc_html( $p['name'] ); ?></strong> <small>(<?php echo esc_html( $p['published'] ? __( 'veröffentlicht', 'multichannel' ) : __( 'noch nicht veröffentlicht', 'multichannel' ) ); ?>)</small>
				<?php if ( $o ) : ?><br><small>⚠ <?php echo esc_html( sprintf( /* translators: %s: Titel */ __( 'Das Profil hat auch einen eigenen Vorschlag: „%s“. Vermutlich doppelt, bitte dort bestätigen oder löschen.', 'multichannel' ), $o['title'] ) ); ?> <a href="<?php echo esc_url( add_query_arg( 'edit', (int) $o['id'], $base ) ); ?>"><?php esc_html_e( 'öffnen', 'multichannel' ); ?></a></small><?php endif; ?>
			<?php else : ?>
				<em><?php esc_html_e( 'Kein Profil gefunden. Der Speaker muss ein Profil anlegen (Einladung unter Speaker) oder der Name stimmt nicht ganz überein.', 'multichannel' ); ?></em>
			<?php endif; ?>
			</td>
			<td>
			<?php if ( $p ) : ?>
				<form method="post" action="<?php echo esc_url( $post ); ?>">
					<input type="hidden" name="action" value="mc_link_apply"><input type="hidden" name="session_id" value="<?php echo esc_attr( (int) $s['id'] ); ?>"><input type="hidden" name="profile_id" value="<?php echo esc_attr( (int) $p['id'] ); ?>"><?php wp_nonce_field( 'mc_link_apply' ); ?>
					<button class="button"><?php esc_html_e( 'Verknüpfen', 'multichannel' ); ?></button>
				</form>
			<?php else : ?>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=mc-profile' ) ); ?>"><?php esc_html_e( 'Zu Speaker', 'multichannel' ); ?></a>
			<?php endif; ?>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody></table></div>
<?php endif; ?>
</section>
