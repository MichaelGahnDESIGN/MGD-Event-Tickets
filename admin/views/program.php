<?php
// Programm - Programmpunkte, Stages, Sprecher
defined( 'ABSPATH' ) || exit;

$tab    = isset( $_GET['tab'] ) && in_array( $_GET['tab'], array( 'stages', 'speakers', 'links' ), true ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'sessions'; // phpcs:ignore WordPress.Security.NonceVerification
$base   = admin_url( 'admin.php?page=mc-programm' );
$edit   = isset( $_GET['edit'] ) ? sanitize_text_field( wp_unslash( $_GET['edit'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$f_st   = isset( $_GET['stage'] ) ? absint( $_GET['stage'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
$stages = MC_Program::stages();
?>
<div class="wrap mc-wrap">
	<header class="mc-head"><h1><?php echo esc_html( $title ); ?></h1><span class="mc-pill"><?php echo esc_html( 'v' . MC_VERSION ); ?></span></header>
	<?php MC_Actions::show_flash(); ?>
	<nav class="mc-tabs">
		<a class="<?php echo 'sessions' === $tab ? 'on' : ''; ?>" href="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'Programm', 'multichannel' ); ?></a>
		<a class="<?php echo 'stages' === $tab ? 'on' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'stages', $base ) ); ?>"><?php esc_html_e( 'Stages', 'multichannel' ); ?></a>
		<a class="<?php echo 'speakers' === $tab ? 'on' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'speakers', $base ) ); ?>"><?php esc_html_e( 'Sprecher', 'multichannel' ); ?></a>
		<a class="<?php echo 'links' === $tab ? 'on' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'links', $base ) ); ?>"><?php esc_html_e( 'Verknüpfungen', 'multichannel' ); ?></a>
	</nav>

<?php if ( 'links' === $tab ) : ?>
	<?php include MC_DIR . 'admin/views/program-links.php'; ?>

<?php elseif ( 'stages' === $tab || 'speakers' === $tab ) : ?>
	<?php include MC_DIR . 'admin/views/program-more.php'; ?>

<?php elseif ( 'grid' === ( isset( $_GET['mode'] ) ? sanitize_key( wp_unslash( $_GET['mode'] ) ) : '' ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
	<?php include MC_DIR . 'admin/views/program-grid.php'; ?>

<?php elseif ( '' !== $edit ) : ?>
	<?php
	$id  = ( 'new' === $edit ) ? 0 : absint( $edit );
	$row = $id ? MC_Program::session( $id ) : null;
	$r   = wp_parse_args( $row, array( 'stage_id' => $f_st, 'starts_at' => '', 'ends_at' => '', 'title' => '', 'description' => '', 'kind' => 'talk', 'time_label' => '', 'speakers_text' => '', 'note' => '', 'sort_order' => 0, 'status' => 'live' ) );
	$sel = $id ? array_map( 'intval', wp_list_pluck( MC_Program::session_speakers( $id ), 'id' ) ) : array();
	?>
	<section class="mc-card">
		<h2><?php echo $id ? esc_html__( 'Programmpunkt bearbeiten', 'multichannel' ) : esc_html__( 'Neuer Programmpunkt', 'multichannel' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mc-form">
			<input type="hidden" name="action" value="mc_prog_save_session">
			<input type="hidden" name="id" value="<?php echo esc_attr( $id ); ?>">
			<?php wp_nonce_field( 'mc_prog_save_session' ); ?>
			<?php if ( ! empty( $row['profile_id'] ) ) : ?><p class="mc-wide notice notice-info" style="padding:8px 12px"><?php echo esc_html( 'draft' === $row['status'] ? __( 'Vorschlag vom Speaker. Stage und Uhrzeit festlegen, Status auf „Sichtbar“ stellen (oder in der Liste „Bestätigen“). Solange es ein Entwurf ist, übernimmt das Profil Änderungen des Speakers.', 'multichannel' ) : __( 'Kommt aus einem Speaker-Profil. Ab jetzt gilt das Programm: Änderungen hier erscheinen überall, Änderungen im Profil ändern diesen Punkt nicht mehr.', 'multichannel' ) ); ?></p><?php endif; ?>
			<label><?php esc_html_e( 'Stage', 'multichannel' ); ?>
				<select name="stage_id" required><?php foreach ( $stages as $s ) : ?><option value="<?php echo esc_attr( (int) $s['id'] ); ?>" <?php selected( (int) $r['stage_id'], (int) $s['id'] ); ?>><?php echo esc_html( $s['name'] ); ?></option><?php endforeach; ?></select></label>
			<label><?php esc_html_e( 'Art', 'multichannel' ); ?>
				<select name="kind"><?php foreach ( MC_Program::kinds() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $r['kind'], $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></label>
			<label><?php esc_html_e( 'Beginn (z. B. 10:15)', 'multichannel' ); ?><input type="time" name="start" value="<?php echo esc_attr( $r['starts_at'] ? substr( $r['starts_at'], 11, 5 ) : '' ); ?>"></label>
			<label><?php esc_html_e( 'Ende (leer = nur Beginn zeigen)', 'multichannel' ); ?><input type="time" name="end" value="<?php echo esc_attr( $r['ends_at'] ? substr( $r['ends_at'], 11, 5 ) : '' ); ?>"></label>
			<label class="mc-wide"><?php esc_html_e( 'Titel', 'multichannel' ); ?><input type="text" name="title" value="<?php echo esc_attr( $r['title'] ); ?>" required></label>
			<div class="mc-wide"><strong><?php esc_html_e( 'Sprecher aus der Speaker-Liste', 'multichannel' ); ?></strong>
				<p class="mc-muted" style="margin:2px 0 6px"><?php esc_html_e( 'Hier anhaken, wer spricht. Name, Firma und Profil kommen dann aus der Speaker-Liste. Fehlt jemand, zuerst im Reiter „Sprecher“ anlegen.', 'multichannel' ); ?></p>
				<div class="mc-checklist mc-checklist-col" id="mc-sp-list">
					<?php foreach ( MC_Program::speakers() as $sp ) : ?>
						<label class="mc-check"><input type="checkbox" name="speaker_ids[]" value="<?php echo esc_attr( (int) $sp['id'] ); ?>" <?php checked( in_array( (int) $sp['id'], $sel, true ) ); ?>> <?php echo esc_html( $sp['name'] . ( $sp['company'] ? ' – ' . $sp['company'] : '' ) ); ?></label>
					<?php endforeach; ?>
				</div></div>
			<label class="mc-wide" id="mc-sp-text"><?php esc_html_e( 'Freier Text, nur wenn oben niemand angehakt ist (z. B. „TBA“ oder „Wird bekannt gegeben“). Namen, die genau so in der Speaker-Liste stehen, werden beim Speichern automatisch angehakt.', 'multichannel' ); ?><input type="text" name="speakers_text" value="<?php echo esc_attr( $r['speakers_text'] ); ?>"><small class="mc-muted" hidden><?php esc_html_e( 'Wird nicht angezeigt, weil oben Sprecher angehakt sind.', 'multichannel' ); ?></small></label>
			<script>
			// Freitext ausgrauen sobald Liste angehakt
			(function(){var l=document.getElementById('mc-sp-list'),t=document.getElementById('mc-sp-text');if(!l||!t){return;}function u(){var on=!!l.querySelector('input:checked');t.style.opacity=on?'.5':'';t.querySelector('small').hidden=!on;}l.addEventListener('change',u);u();})();
			</script>
			<label class="mc-wide"><?php esc_html_e( 'Beschreibung (optional)', 'multichannel' ); ?><textarea name="description" rows="3"><?php echo esc_textarea( $r['description'] ); ?></textarea></label>
			<label><?php esc_html_e( 'Hinweis (z. B. „Vortrag auf Englisch")', 'multichannel' ); ?><input type="text" name="note" value="<?php echo esc_attr( $r['note'] ); ?>"></label>
			<label><?php esc_html_e( 'Zeit-Text selbst festlegen (z. B. „Ab 15:00 Uhr")', 'multichannel' ); ?><input type="text" name="time_label" value="<?php echo esc_attr( $r['time_label'] ); ?>"></label>
			<label><?php esc_html_e( 'Reihenfolge (bei gleicher Uhrzeit)', 'multichannel' ); ?><input type="number" name="sort_order" value="<?php echo esc_attr( (int) $r['sort_order'] ); ?>"></label>
			<label><?php esc_html_e( 'Status', 'multichannel' ); ?>
				<select name="status"><option value="live" <?php selected( $r['status'], 'live' ); ?>><?php esc_html_e( 'Sichtbar', 'multichannel' ); ?></option><option value="draft" <?php selected( $r['status'], 'draft' ); ?>><?php esc_html_e( 'Entwurf (nicht sichtbar)', 'multichannel' ); ?></option></select></label>
			<p class="mc-wide"><button class="button button-primary"><?php esc_html_e( 'Speichern', 'multichannel' ); ?></button> <a class="button" href="<?php echo esc_url( add_query_arg( 'stage', (int) $r['stage_id'], $base ) ); ?>"><?php esc_html_e( 'Abbrechen', 'multichannel' ); ?></a></p>
		</form>
	</section>

<?php else : ?>
	<?php
	$rows  = MC_Program::sessions( $f_st );
	$f_sta = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$f_kd  = isset( $_GET['kind'] ) ? sanitize_key( wp_unslash( $_GET['kind'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$f_q   = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$rows  = array_values(
		array_filter(
			$rows,
			static function ( $r ) use ( $f_sta, $f_kd, $f_q ) {
				return ( '' === $f_sta || $r['status'] === $f_sta )
					&& ( '' === $f_kd || $r['kind'] === $f_kd )
					&& ( '' === $f_q || false !== stripos( $r['title'] . ' ' . $r['speakers_text'] . ' ' . $r['note'], $f_q ) );
			}
		)
	);
	?>
	<section class="mc-card">
		<div class="mc-row"><h2><?php echo esc_html( sprintf( /* translators: %d: Anzahl */ __( 'Programmpunkte (%d)', 'multichannel' ), count( $rows ) ) ); ?></h2>
			<div class="mc-actions mc-actions-row">
				<?php if ( ! empty( $stages ) ) : ?><a class="button button-primary" href="<?php echo esc_url( add_query_arg( array( 'edit' => 'new', 'stage' => $f_st ), $base ) ); ?>"><?php esc_html_e( 'Neuer Programmpunkt', 'multichannel' ); ?></a><?php endif; ?>
				<a class="button" href="<?php echo esc_url( add_query_arg( array( 'mode' => 'grid', 'stage' => $f_st ? $f_st : ( $stages ? (int) $stages[0]['id'] : 0 ) ), $base ) ); ?>"><?php esc_html_e( 'Stage als Tabelle bearbeiten', 'multichannel' ); ?></a>
				<a class="button" href="<?php echo esc_url( MC_Program_IO::csv_url( $f_st ) ); ?>"><?php echo esc_html( $f_st ? __( 'Diese Stage als CSV', 'multichannel' ) : __( 'Alles als CSV', 'multichannel' ) ); ?></a>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Programm 2026 als Vorlage übernehmen? Vorhandene Stages gleichen Namens bleiben unberührt.', 'multichannel' ) ); ?>');">
					<input type="hidden" name="action" value="mc_prog_import"><?php wp_nonce_field( 'mc_prog_import' ); ?>
					<button class="button"><?php esc_html_e( 'Programm 2026 als Vorlage übernehmen', 'multichannel' ); ?></button>
				</form>
			</div></div>
		<form method="get" class="mc-filter">
			<input type="hidden" name="page" value="mc-programm">
			<select name="stage"><option value="0"><?php esc_html_e( 'Alle Stages', 'multichannel' ); ?></option><?php foreach ( $stages as $s ) : ?><option value="<?php echo esc_attr( (int) $s['id'] ); ?>" <?php selected( $f_st, (int) $s['id'] ); ?>><?php echo esc_html( $s['name'] ); ?></option><?php endforeach; ?></select>
			<select name="status"><option value=""><?php esc_html_e( 'Alle Status', 'multichannel' ); ?></option><option value="live" <?php selected( $f_sta, 'live' ); ?>><?php esc_html_e( 'Sichtbar', 'multichannel' ); ?></option><option value="draft" <?php selected( $f_sta, 'draft' ); ?>><?php esc_html_e( 'Entwurf', 'multichannel' ); ?></option></select>
			<select name="kind"><option value=""><?php esc_html_e( 'Alle Arten', 'multichannel' ); ?></option><?php foreach ( MC_Program::kinds() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $f_kd, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
			<input type="search" name="q" value="<?php echo esc_attr( $f_q ); ?>" placeholder="<?php esc_attr_e( 'Titel oder Sprecher', 'multichannel' ); ?>">
			<button class="button"><?php esc_html_e( 'Filtern', 'multichannel' ); ?></button>
			<?php if ( $f_st || $f_sta || $f_kd || $f_q ) : ?><a href="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'zurücksetzen', 'multichannel' ); ?></a><?php endif; ?>
			<?php
			MC_Help::icon(
				__( 'Hilfe: Programm', 'multichannel' ),
				'<p><strong>' . esc_html__( 'Auf der Seite zeigen (Shortcodes):', 'multichannel' ) . '</strong></p><ul><li><code>[mc_programm]</code> ' . esc_html__( 'Tabs je Stage', 'multichannel' ) . '</li><li><code>[mc_programm layout="list"]</code> ' . esc_html__( 'alle untereinander', 'multichannel' ) . '</li><li><code>[mc_programm stage="2"]</code> ' . esc_html__( 'nur eine Stage', 'multichannel' ) . '</li></ul><p>' . esc_html__( 'Sammelaktionen: Häkchen setzen, Aktion wählen (sichtbar, Entwurf, Stage wechseln, löschen), Anwenden. Eine Stunde lang ist „Rückgängig“ möglich.', 'multichannel' ) . '</p>'
			);
			?>
		</form>
		<details class="mc-import"><summary><?php esc_html_e( 'CSV importieren', 'multichannel' ); ?></summary>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="mc-actions-row">
				<input type="hidden" name="action" value="mc_prog_csv_import"><?php wp_nonce_field( 'mc_prog_csv_import' ); ?>
				<input type="file" name="csv" accept=".csv,text/csv" required>
				<label class="mc-check"><input type="checkbox" name="replace" value="1"> <?php esc_html_e( 'Programmpunkte der in der Datei genannten Stages vorher löschen (ersetzen)', 'multichannel' ); ?></label>
				<button class="button"><?php esc_html_e( 'Importieren', 'multichannel' ); ?></button>
			</form>
			<p class="mc-muted"><?php esc_html_e( 'Am besten erst exportieren, in Excel bearbeiten, dann wieder importieren. Spalten: Stage, Beginn, Ende, Zeit-Text, Titel, Sprecher, Hinweis, Beschreibung, Art (talk/break), Status (live/draft), Reihenfolge. Ohne Häkchen werden die Zeilen hinzugefügt.', 'multichannel' ); ?></p>
		</details>
		<?php $prop = MC_Profile_Session::proposals_count(); if ( $prop ) : $dup_n = count( MC_Link_Check::duplicates() ); // Doppelte dürfen nicht aus Versehen bestätigt werden ?>
			<p class="notice notice-warning" style="padding:10px 12px"><?php if ( $dup_n ) : ?><strong style="color:#b32d2e"><?php echo esc_html( sprintf( /* translators: %d: Anzahl */ _n( 'Achtung: %d davon hast du schon selbst eingetragen. Nicht bestätigen!', 'Achtung: %d davon hast du schon selbst eingetragen. Nicht bestätigen!', $dup_n, 'multichannel' ), $dup_n ) ); ?></strong> <a href="<?php echo esc_url( add_query_arg( 'tab', 'links', $base ) ); ?>"><?php esc_html_e( 'Erst hier die doppelten erledigen', 'multichannel' ); ?></a><br><br><?php endif; ?><strong><?php echo esc_html( sprintf( /* translators: %d: Anzahl */ _n( '%d Vortrag von einem Speaker wartet auf Bestätigung.', '%d Vorträge von Speakern warten auf Bestätigung.', $prop, 'multichannel' ), $prop ) ); ?></strong> <?php esc_html_e( 'Stage und Uhrzeit prüfen (Bearbeiten), dann „Bestätigen“. Erst danach erscheint der Vortrag auf den Stages, in der Agenda und im Profil.', 'multichannel' ); ?> <a href="<?php echo esc_url( add_query_arg( 'status', 'draft', $base ) ); ?>"><?php esc_html_e( 'Nur Entwürfe zeigen', 'multichannel' ); ?></a></p>
		<?php endif; ?>
		<?php if ( empty( $rows ) ) : ?>
			<p class="mc-muted"><?php esc_html_e( 'Noch nichts angelegt. Erst Stages anlegen, dann Programmpunkte, oder die Vorlage „Programm 2026" übernehmen.', 'multichannel' ); ?></p>
		<?php else : ?>
			<?php
			$names = wp_list_pluck( $stages, 'name', 'id' );
			$ops   = array( 'live' => __( 'Sichtbar machen', 'multichannel' ), 'draft' => __( 'Als Entwurf (verstecken)', 'multichannel' ) );
			foreach ( $stages as $sg ) {
				/* translators: %s: Stage */
				$ops[ 'stage:' . (int) $sg['id'] ] = sprintf( __( 'Verschieben nach: %s', 'multichannel' ), $sg['name'] );
			}
			$ops['del'] = __( 'Löschen', 'multichannel' );
			MC_Bulk::bar( 'session', $ops );
			?>
			<div class="mc-table-wrap"><table class="mc-table">
				<thead><tr><th class="mc-cb"><?php echo MC_Bulk::all( 'session' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></th><th><?php esc_html_e( 'Stage', 'multichannel' ); ?></th><th><?php esc_html_e( 'Zeit', 'multichannel' ); ?></th><th><?php esc_html_e( 'Titel', 'multichannel' ); ?></th><th><?php esc_html_e( 'Sprecher', 'multichannel' ); ?></th><th><?php esc_html_e( 'Status', 'multichannel' ); ?></th><th></th></tr></thead>
				<tbody>
				<?php foreach ( $rows as $s ) : ?>
					<tr>
						<td class="mc-cb"><?php echo MC_Bulk::cb( 'session', (int) $s['id'], (string) $s['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
						<td><?php echo esc_html( $names[ $s['stage_id'] ] ?? '?' ); ?></td>
						<td><?php echo esc_html( MC_Program::time_text( $s ) ); ?></td>
						<td><strong><?php echo esc_html( $s['title'] ); ?></strong><?php echo 'break' === $s['kind'] ? ' <span class="mc-muted">(' . esc_html__( 'Pause', 'multichannel' ) . ')</span>' : ''; ?><?php echo ! empty( $s['profile_id'] ) ? ' <span class="mc-tag mc-tag-' . ( 'live' === $s['status'] ? 'active' : 'inactive' ) . '">' . esc_html( 'live' === $s['status'] ? __( 'aus Speaker-Profil', 'multichannel' ) : __( 'Vorschlag vom Speaker', 'multichannel' ) ) . '</span>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
						<td><?php echo esc_html( MC_Program::speakers_text( $s ) ); ?></td>
						<td><span class="mc-tag mc-tag-<?php echo 'live' === $s['status'] ? 'active' : 'inactive'; ?>"><?php echo 'live' === $s['status'] ? esc_html__( 'sichtbar', 'multichannel' ) : esc_html__( 'Entwurf', 'multichannel' ); ?></span></td>
						<td class="mc-actions">
							<a class="button" href="<?php echo esc_url( add_query_arg( array( 'edit' => (int) $s['id'] ), $base ) ); ?>"><?php esc_html_e( 'Bearbeiten', 'multichannel' ); ?></a>
							<?php if ( ! empty( $s['profile_id'] ) && 'draft' === $s['status'] ) : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="mc_prog_confirm_session"><input type="hidden" name="id" value="<?php echo esc_attr( (int) $s['id'] ); ?>"><?php wp_nonce_field( 'mc_prog_confirm_session' ); ?>
								<button class="button button-primary"><?php esc_html_e( 'Bestätigen', 'multichannel' ); ?></button>
							</form>
							<?php endif; ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="mc_prog_copy_session"><input type="hidden" name="id" value="<?php echo esc_attr( (int) $s['id'] ); ?>"><?php wp_nonce_field( 'mc_prog_copy_session' ); ?>
								<button class="button" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: Titel */ __( 'Duplizieren: %s', 'multichannel' ), $s['title'] ) ); ?>"><?php esc_html_e( 'Duplizieren', 'multichannel' ); ?></button>
							</form>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Wirklich löschen?', 'multichannel' ) ); ?>');">
								<input type="hidden" name="action" value="mc_prog_delete_session"><input type="hidden" name="id" value="<?php echo esc_attr( (int) $s['id'] ); ?>"><?php wp_nonce_field( 'mc_prog_delete_session' ); ?>
								<button class="button"><?php esc_html_e( 'Löschen', 'multichannel' ); ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table></div>
		<?php endif; ?>
	</section>
<?php endif; ?>
</div>
