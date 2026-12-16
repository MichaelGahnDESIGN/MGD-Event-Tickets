<?php
// Programm - Reiter Verknüpfungen, aus program.php (Vars $base)
// 3 Schritte in einfacher Sprache: doppelt > verbinden > kein Profil. Keine Fachwörter, ein Knopf pro Zeile
defined( 'ABSPATH' ) || exit;

$items   = MC_Link_Check::open_items();
$post    = admin_url( 'admin-post.php' );
$dups    = MC_Link_Check::duplicates();
$ready   = MC_Link_Check::ready( $items, $dups );
$without = array();
foreach ( $items as $it ) {
	if ( ! $it['profile'] ) {
		$without[ $it['name'] ][] = $it['session']['title'];
	}
}
$when = static function ( array $s ): string {
	$t = MC_Program::time_text( $s );
	return '„' . $s['title'] . '“' . ( '' !== $t ? ', ' . $t : '' );
};
?>
<section class="mc-card">
	<h2><?php esc_html_e( 'Schritt 1: Doppelte Vorträge', 'multichannel' ); ?></h2>
<?php if ( ! $dups ) : ?>
	<p class="mc-flash mc-flash-ok"><?php esc_html_e( '✅ Nichts doppelt. Weiter mit Schritt 2.', 'multichannel' ); ?></p>
<?php else : ?>
	<p><?php esc_html_e( 'Du hast den Vortrag eingetragen und der Speaker auch. Ist es derselbe? Dann klick auf den blauen Knopf. Dein Titel und deine Uhrzeit bleiben.', 'multichannel' ); ?></p>
	<p><?php esc_html_e( 'Sind es zwei verschiedene Vorträge? Dann klick nichts.', 'multichannel' ); ?></p>
	<?php foreach ( $dups as $d ) : $ds = $d['session']; // Karte statt Tabelle, sonst rutscht der Knopf rechts aus dem Bild ?>
	<div style="border:1px solid #e3e3e8;border-radius:12px;padding:14px 16px;margin-top:12px">
		<p style="margin:0 0 6px"><strong><?php echo esc_html( $d['profile']['name'] ); ?></strong></p>
		<p style="margin:0 0 4px"><?php esc_html_e( 'Von dir:', 'multichannel' ); ?> <a href="<?php echo esc_url( add_query_arg( 'edit', (int) $ds['id'], $base ) ); ?>"><?php echo esc_html( $ds['title'] ); ?></a> <small>(<?php echo esc_html( MC_Program::time_text( $ds ) ); ?>)</small></p>
		<p style="margin:0 0 10px"><?php esc_html_e( 'Vom Speaker:', 'multichannel' ); ?> <a href="<?php echo esc_url( add_query_arg( 'edit', (int) $d['draft']['id'], $base ) ); ?>"><?php echo esc_html( $d['draft']['title'] ); ?></a></p>
		<form method="post" action="<?php echo esc_url( $post ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Danach steht der Vortrag nur noch einmal da, mit deinem Titel und deiner Uhrzeit. Weiter?', 'multichannel' ) ); ?>')">
			<input type="hidden" name="action" value="mc_link_merge"><input type="hidden" name="session_id" value="<?php echo esc_attr( (int) $ds['id'] ); ?>"><input type="hidden" name="profile_id" value="<?php echo esc_attr( (int) $d['profile']['id'] ); ?>"><?php wp_nonce_field( 'mc_link_merge' ); ?>
			<button class="button button-primary"><?php esc_html_e( 'Ja, ist derselbe', 'multichannel' ); ?></button>
		</form>
	</div>
	<?php endforeach; ?>
<?php endif; ?>
</section>

<section class="mc-card">
	<h2><?php esc_html_e( 'Schritt 2: Speaker mit dem Programm verbinden', 'multichannel' ); ?></h2>
<?php if ( ! $ready ) : ?>
	<p class="mc-flash mc-flash-ok"><?php echo esc_html( $dups ? __( 'Hier gibt es gerade nichts. Mach zuerst Schritt 1.', 'multichannel' ) : __( '✅ Alle verbunden. Du musst nichts tun.', 'multichannel' ) ); ?></p>
<?php else : ?>
	<p><?php esc_html_e( 'Diese Speaker haben schon ein Profil. Nach dem Verbinden sehen Besucher im Programm ihr Foto und können ihr Profil öffnen.', 'multichannel' ); ?></p>
	<form method="post" action="<?php echo esc_url( $post ); ?>">
		<input type="hidden" name="action" value="mc_link_apply"><input type="hidden" name="all" value="1"><?php wp_nonce_field( 'mc_link_apply' ); ?>
		<p><button class="button button-primary"><?php echo esc_html( count( $ready ) > 1 ? sprintf( /* translators: %d: Anzahl */ __( 'Alle %d verbinden', 'multichannel' ), count( $ready ) ) : __( 'Jetzt verbinden', 'multichannel' ) ); ?></button></p>
	</form>
	<div class="mc-table-wrap"><table class="mc-table"><thead><tr>
		<th><?php esc_html_e( 'Speaker', 'multichannel' ); ?></th><th><?php esc_html_e( 'Im Programm bei', 'multichannel' ); ?></th>
	</tr></thead><tbody>
	<?php foreach ( $ready as $it ) : ?>
		<tr>
			<td><strong><?php echo esc_html( $it['profile']['name'] ); ?></strong></td>
			<td><?php echo esc_html( $when( $it['session'] ) ); ?></td>
		</tr>
	<?php endforeach; ?>
	</tbody></table></div>
<?php endif; ?>
</section>

<section class="mc-card">
	<h2><?php esc_html_e( 'Schritt 3: Wer hat noch kein Profil?', 'multichannel' ); ?></h2>
<?php if ( ! $without ) : ?>
	<p class="mc-flash mc-flash-ok"><?php esc_html_e( '✅ Alle haben ein Profil.', 'multichannel' ); ?></p>
<?php else : ?>
	<p><?php esc_html_e( 'Nichts ist kaputt. Diese Leute stehen ganz normal im Programm, nur ohne Profil. Wenn sie eins bekommen sollen, schick ihnen eine Einladung.', 'multichannel' ); ?></p>
	<div class="mc-table-wrap"><table class="mc-table"><thead><tr>
		<th><?php esc_html_e( 'Name', 'multichannel' ); ?></th><th><?php esc_html_e( 'Im Programm bei', 'multichannel' ); ?></th>
	</tr></thead><tbody>
	<?php foreach ( $without as $name => $titles ) : ?>
		<tr><td><strong><?php echo esc_html( $name ); ?></strong></td><td><?php echo esc_html( implode( ', ', array_unique( $titles ) ) ); ?></td></tr>
	<?php endforeach; ?>
	</tbody></table></div>
	<p><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=mc-profile' ) ); ?>"><?php esc_html_e( 'Einladung schicken', 'multichannel' ); ?></a></p>
	<p><small><?php esc_html_e( 'Die Person hat doch schon ein Profil? Dann ist der Name im Programm anders geschrieben als im Profil.', 'multichannel' ); ?></small></p>
<?php endif; ?>
</section>
