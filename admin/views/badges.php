<?php
// Badges - Drucken + Vorlagen (Var $title)
defined( 'ABSPATH' ) || exit;

global $wpdb;
$tab   = isset( $_GET['tab'] ) && in_array( $_GET['tab'], array( 'templates', 'help' ), true ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'print'; // phpcs:ignore WordPress.Security.NonceVerification
$base  = admin_url( 'admin.php?page=mc-badges' );
$tpls  = MC_Badge_Tpl::all();
?>
<div class="wrap mc-wrap">
	<header class="mc-head"><h1><?php echo esc_html( $title ); ?></h1><span class="mc-pill"><?php echo esc_html( 'v' . MC_VERSION ); ?></span></header>
	<?php MC_Actions::show_flash(); ?>
	<nav class="mc-tabs">
		<a class="<?php echo 'print' === $tab ? 'on' : ''; ?>" href="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'Drucken', 'multichannel' ); ?></a>
		<a class="<?php echo 'templates' === $tab ? 'on' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'templates', $base ) ); ?>"><?php esc_html_e( 'Vorlagen', 'multichannel' ); ?></a>
		<a class="<?php echo 'help' === $tab ? 'on' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'help', $base ) ); ?>"><?php esc_html_e( 'Empfehlung', 'multichannel' ); ?></a>
	</nav>

<?php if ( 'help' === $tab ) : ?>
	<?php include MC_DIR . 'admin/views/badges-help.php'; ?>
<?php elseif ( 'templates' === $tab ) : ?>
	<?php
	$edit = isset( $_GET['edit'] ) ? sanitize_text_field( wp_unslash( $_GET['edit'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( '' !== $edit ) {
		include MC_DIR . 'admin/views/badge-template.php';
	} else {
		?>
	<section class="mc-card">
		<div class="mc-row"><h2><?php esc_html_e( 'Vorlagen', 'multichannel' ); ?></h2>
			<a class="button button-primary" href="<?php echo esc_url( add_query_arg( array( 'tab' => 'templates', 'edit' => 'new' ), $base ) ); ?>"><?php esc_html_e( 'Neue Vorlage', 'multichannel' ); ?></a></div>
		<p class="mc-muted"><?php esc_html_e( 'Eine Vorlage legt fest: Größe des Schilds, wie viele auf einen Bogen passen und was wo steht. Die ersten zwei sind Platzhalter, bis die echten Maße da sind.', 'multichannel' ); ?></p>
		<div class="mc-table-wrap"><table class="mc-table">
			<thead><tr><th><?php esc_html_e( 'Name', 'multichannel' ); ?></th><th><?php esc_html_e( 'Schild', 'multichannel' ); ?></th><th><?php esc_html_e( 'Bogen', 'multichannel' ); ?></th><th></th></tr></thead>
			<tbody>
			<?php foreach ( $tpls as $t ) : ?>
				<tr>
					<td><strong><?php echo esc_html( $t['name'] ); ?></strong></td>
					<td><?php echo esc_html( (float) $t['width_mm'] . ' × ' . (float) $t['height_mm'] . ' mm' ); ?></td>
					<td><?php echo esc_html( MC_Badge_Tpl::pages()[ $t['m']['page'] ][0] . ', ' . (int) $t['cols'] . ' × ' . (int) $t['rows_n'] ); ?></td>
					<td class="mc-actions">
						<a class="button" href="<?php echo esc_url( add_query_arg( array( 'tab' => 'templates', 'edit' => (int) $t['id'] ), $base ) ); ?>"><?php esc_html_e( 'Bearbeiten', 'multichannel' ); ?></a>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Vorlage wirklich löschen?', 'multichannel' ) ); ?>');">
							<input type="hidden" name="action" value="mc_badge_delete"><input type="hidden" name="id" value="<?php echo esc_attr( (int) $t['id'] ); ?>">
							<?php wp_nonce_field( 'mc_badge_delete' ); ?>
							<button class="button"><?php esc_html_e( 'Löschen', 'multichannel' ); ?></button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table></div>
	</section>
		<?php
	}
	?>

<?php else : ?>
	<?php
	$ids    = MC_Tickets::product_ids();
	$f_prod = isset( $_GET['prod'] ) ? absint( $_GET['prod'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$f_new  = ! isset( $_GET['all'] ); // phpcs:ignore WordPress.Security.NonceVerification
	$f_name = ! isset( $_GET['unnamed'] ); // phpcs:ignore WordPress.Security.NonceVerification
	$f_cls  = isset( $_GET['cls'] ) ? sanitize_key( wp_unslash( $_GET['cls'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$where  = array( "status <> 'cancelled'" );
	$args   = array();
	if ( $f_prod ) {
		$where[] = 'product_id = %d';
		$args[]  = $f_prod;
	}
	if ( isset( MC_Tickets::badge_classes()[ $f_cls ] ) ) {
		$in_cls = array_filter( $ids, static function ( $pid ) use ( $f_cls ) {
			return MC_Tickets::badge_class( (int) $pid ) === $f_cls;
		} );
		$where[] = $in_cls ? 'product_id IN (' . implode( ',', array_map( 'absint', $in_cls ) ) . ')' : '1=0';
	}
	if ( $f_new ) {
		$where[] = 'badge_printed_at IS NULL';
	}
	if ( $f_name ) {
		$where[] = "attendee_name <> ''";
	}
	$sql  = 'SELECT * FROM ' . MC_DB::t( 'tickets' ) . ' WHERE ' . implode( ' AND ', $where ) . ' ORDER BY attendee_company ASC, attendee_name ASC LIMIT 300'; // phpcs:ignore WordPress.DB
	$rows = (array) ( $args ? $wpdb->get_results( $wpdb->prepare( $sql, $args ), ARRAY_A ) : $wpdb->get_results( $sql, ARRAY_A ) ); // phpcs:ignore WordPress.DB
	?>
	<section class="mc-card">
		<h2><?php esc_html_e( 'Welche Tickets?', 'multichannel' ); ?></h2>
		<form method="get" class="mc-filter">
			<input type="hidden" name="page" value="mc-badges">
			<select name="prod"><option value="0"><?php esc_html_e( 'Alle Ticketarten', 'multichannel' ); ?></option>
				<?php foreach ( $ids as $pid ) : ?><option value="<?php echo esc_attr( $pid ); ?>" <?php selected( $f_prod, $pid ); ?>><?php echo esc_html( get_the_title( $pid ) ); ?></option><?php endforeach; ?></select>
			<select name="cls"><option value=""><?php esc_html_e( 'Alle Badge-Farben', 'multichannel' ); ?></option>
				<?php foreach ( MC_Tickets::badge_classes() as $ck => $cl ) : ?><option value="<?php echo esc_attr( $ck ); ?>" <?php selected( $f_cls, $ck ); ?>><?php echo esc_html( $cl ); ?></option><?php endforeach; ?></select>
			<label class="mc-check"><input type="checkbox" name="all" value="1" <?php checked( ! $f_new ); ?>> <?php esc_html_e( 'auch schon gedruckte', 'multichannel' ); ?></label>
			<label class="mc-check"><input type="checkbox" name="unnamed" value="1" <?php checked( ! $f_name ); ?>> <?php esc_html_e( 'auch ohne Namen', 'multichannel' ); ?></label>
			<button class="button"><?php esc_html_e( 'Filtern', 'multichannel' ); ?></button>
		</form>
	</section>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" target="_blank" id="mc-print-form">
		<input type="hidden" name="action" value="mc_badge_print">
		<?php wp_nonce_field( 'mc_badge_print' ); ?>
		<section class="mc-card">
			<h2><?php esc_html_e( 'Drucken', 'multichannel' ); ?></h2>
			<div class="mc-form">
				<label><?php esc_html_e( 'Vorlage', 'multichannel' ); ?>
					<select name="tpl"><?php foreach ( $tpls as $t ) : ?><option value="<?php echo esc_attr( (int) $t['id'] ); ?>"><?php echo esc_html( $t['name'] ); ?></option><?php endforeach; ?></select></label>
				<div class="mc-checklist">
					<label class="mc-check"><input type="checkbox" name="mark" value="1" checked> <?php esc_html_e( 'danach als „gedruckt" merken', 'multichannel' ); ?></label>
					<label class="mc-check"><input type="checkbox" name="box" value="1"> <?php esc_html_e( 'Rahmen mitdrucken (zum Prüfen)', 'multichannel' ); ?></label>
				</div>
			</div>
			<p class="mc-actions mc-actions-row">
				<button class="button button-primary"><?php esc_html_e( 'Ausgewählte Schilder drucken', 'multichannel' ); ?></button>
				<button class="button" name="test" value="1" formnovalidate><?php esc_html_e( 'Testdruck mit Beispieldaten', 'multichannel' ); ?></button>
			</p>
			<p class="mc-muted"><?php esc_html_e( 'Es öffnet sich eine Druckansicht. Dort „Drucken" klicken. Im Druckdialog: Skalierung 100 %, Ränder keine. Erst mit dem Testdruck auf normales Papier prüfen, ob die Maße stimmen (Schild gegen das Licht an den Aufkleberbogen halten).', 'multichannel' ); ?></p>
		</section>

		<section class="mc-card">
			<h2><?php echo esc_html( sprintf( /* translators: %d: Anzahl */ __( 'Tickets (%d)', 'multichannel' ), count( $rows ) ) ); ?></h2>
			<?php if ( empty( $rows ) ) : ?>
				<p class="mc-muted"><?php esc_html_e( 'Keine passenden Tickets. Filter lockern oder erst Teilnehmernamen eintragen lassen.', 'multichannel' ); ?></p>
			<?php else : ?>
				<p><label class="mc-check"><input type="checkbox" id="mc-all"> <strong><?php esc_html_e( 'Alle auswählen', 'multichannel' ); ?></strong></label></p>
				<div class="mc-table-wrap"><table class="mc-table">
					<thead><tr><th></th><th><?php esc_html_e( 'Name', 'multichannel' ); ?></th><th><?php esc_html_e( 'Firma', 'multichannel' ); ?></th><th><?php esc_html_e( 'Ticketart', 'multichannel' ); ?></th><th><?php esc_html_e( 'Badge', 'multichannel' ); ?></th><th><?php esc_html_e( 'Gedruckt', 'multichannel' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $rows as $r ) : ?>
						<tr>
							<td><input type="checkbox" class="mc-pick" name="ids[]" value="<?php echo esc_attr( (int) $r['id'] ); ?>"></td>
							<td><?php echo '' !== $r['attendee_name'] ? esc_html( $r['attendee_name'] ) : '<span class="mc-muted">' . esc_html__( 'ohne Namen', 'multichannel' ) . '</span>'; ?></td>
							<td><?php echo esc_html( $r['attendee_company'] ); ?></td>
							<td><?php echo esc_html( get_the_title( (int) $r['product_id'] ) ); ?></td>
							<td><span class="mc-chip mc-chip-<?php echo esc_attr( MC_Tickets::badge_class( (int) $r['product_id'] ) ); ?>"><?php echo esc_html( MC_Tickets::badge_classes()[ MC_Tickets::badge_class( (int) $r['product_id'] ) ] ); ?></span></td>
							<td><?php echo $r['badge_printed_at'] ? esc_html( substr( $r['badge_printed_at'], 0, 16 ) ) : '–'; ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table></div>
			<?php endif; ?>
		</section>
	</form>
<?php endif; ?>
</div>
