<?php
// Programm - Stage als Tabelle bearbeiten, aus program.php (Vars $f_st $stages $base)
defined( 'ABSPATH' ) || exit;

$rows = MC_Program::sessions( $f_st );
$stg  = MC_Program::stage( $f_st );
?>
<section class="mc-card">
	<div class="mc-row"><h2><?php echo esc_html( $stg ? $stg['name'] : __( 'Stage wählen', 'multichannel' ) ); ?> – <?php esc_html_e( 'als Tabelle bearbeiten', 'multichannel' ); ?></h2>
		<div class="mc-actions mc-actions-row"><a class="button" href="<?php echo esc_url( add_query_arg( 'stage', $f_st, $base ) ); ?>"><?php esc_html_e( 'Zurück zur Liste', 'multichannel' ); ?></a>
			<a class="button" href="<?php echo esc_url( MC_Program_IO::csv_url( $f_st ) ); ?>"><?php esc_html_e( 'Diese Stage als CSV', 'multichannel' ); ?></a></div></div>
	<form method="get" class="mc-filter"><input type="hidden" name="page" value="mc-programm"><input type="hidden" name="mode" value="grid">
		<select name="stage" onchange="this.form.submit()"><option value="0"><?php esc_html_e( '– Stage wählen –', 'multichannel' ); ?></option><?php foreach ( $stages as $s ) : ?><option value="<?php echo esc_attr( (int) $s['id'] ); ?>" <?php selected( $f_st, (int) $s['id'] ); ?>><?php echo esc_html( $s['name'] ); ?></option><?php endforeach; ?></select></form>
	<?php if ( $stg ) : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="mc_prog_grid"><input type="hidden" name="stage_id" value="<?php echo esc_attr( $f_st ); ?>"><?php wp_nonce_field( 'mc_prog_grid' ); ?>
		<p class="mc-muted"><?php esc_html_e( 'Alle Zeilen auf einmal ändern, unten neue Zeilen eintragen, mit dem Häkchen „weg" löschen. Sprecher als Text: „Name – Firma & Name2 – Firma2". Stehen alle Namen so in der Speaker-Liste, werden sie automatisch verknüpft. Verknüpfte Sprecher änderst du im einzelnen Programmpunkt. Leere neue Zeilen werden ignoriert.', 'multichannel' ); ?></p>
		<div class="mc-table-wrap"><table class="mc-table mc-grid"><thead><tr><th><?php esc_html_e( 'Beginn', 'multichannel' ); ?></th><th><?php esc_html_e( 'Ende', 'multichannel' ); ?></th><th><?php esc_html_e( 'Titel', 'multichannel' ); ?></th><th><?php esc_html_e( 'Sprecher', 'multichannel' ); ?></th><th><?php esc_html_e( 'Art', 'multichannel' ); ?></th><th><?php esc_html_e( 'Status', 'multichannel' ); ?></th><th><?php esc_html_e( 'Pos.', 'multichannel' ); ?></th><th><?php esc_html_e( 'weg', 'multichannel' ); ?></th></tr></thead><tbody>
		<?php
		$all = $rows;
		for ( $k = 0; $k < 4; $k++ ) {
			$all[] = array( 'id' => 0, 'starts_at' => '', 'ends_at' => '', 'title' => '', 'kind' => 'talk', 'status' => 'live', 'sort_order' => 0, 'time_label' => '', 'speakers_text' => '', 'note' => '', 'description' => '' );
		}
		foreach ( $all as $i => $s ) :
			$lnk = $s['id'] ? MC_Program::session_speakers( (int) $s['id'] ) : array(); // verknüpft = nur anzeigen
			$who = $lnk ? MC_Program::speakers_text( $s ) : (string) $s['speakers_text'];
			$n   = 'row[' . $i . ']';
			?>
			<tr>
				<td><input type="hidden" name="<?php echo esc_attr( $n ); ?>[id]" value="<?php echo esc_attr( (int) $s['id'] ); ?>"><input type="time" name="<?php echo esc_attr( $n ); ?>[start]" value="<?php echo esc_attr( $s['starts_at'] ? substr( $s['starts_at'], 11, 5 ) : '' ); ?>"></td>
				<td><input type="time" name="<?php echo esc_attr( $n ); ?>[end]" value="<?php echo esc_attr( $s['ends_at'] ? substr( $s['ends_at'], 11, 5 ) : '' ); ?>"></td>
				<td><input type="text" class="mc-wide-in" name="<?php echo esc_attr( $n ); ?>[title]" value="<?php echo esc_attr( $s['title'] ); ?>"></td>
				<td><?php if ( $lnk ) : ?><input type="hidden" name="<?php echo esc_attr( $n ); ?>[speakers_text]" value="<?php echo esc_attr( $s['speakers_text'] ); ?>"><span title="<?php esc_attr_e( 'Aus der Speaker-Liste', 'multichannel' ); ?>"><?php echo esc_html( $who ); ?></span><?php else : ?><input type="text" class="mc-wide-in" name="<?php echo esc_attr( $n ); ?>[speakers_text]" value="<?php echo esc_attr( $who ); ?>"><?php endif; ?></td>
				<td><select name="<?php echo esc_attr( $n ); ?>[kind]"><?php foreach ( MC_Program::kinds() as $kk => $kl ) : ?><option value="<?php echo esc_attr( $kk ); ?>" <?php selected( $s['kind'], $kk ); ?>><?php echo esc_html( 'break' === $kk ? __( 'Pause', 'multichannel' ) : __( 'Vortrag', 'multichannel' ) ); ?></option><?php endforeach; ?></select></td>
				<td><select name="<?php echo esc_attr( $n ); ?>[status]"><option value="live" <?php selected( $s['status'], 'live' ); ?>><?php esc_html_e( 'sichtbar', 'multichannel' ); ?></option><option value="draft" <?php selected( $s['status'], 'draft' ); ?>><?php esc_html_e( 'Entwurf', 'multichannel' ); ?></option></select></td>
				<td><input type="number" class="mc-n" name="<?php echo esc_attr( $n ); ?>[sort_order]" value="<?php echo esc_attr( (int) $s['sort_order'] ); ?>"></td>
				<td><?php if ( $s['id'] ) : ?><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[del]" value="1"><?php endif; ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody></table></div>
		<p><button class="button button-primary"><?php esc_html_e( 'Alles speichern', 'multichannel' ); ?></button></p>
	</form>
	<?php endif; ?>
</section>
