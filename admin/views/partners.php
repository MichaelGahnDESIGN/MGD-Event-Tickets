<?php
// Sponsoren + Aussteller
defined( 'ABSPATH' ) || exit;

$tab  = ( isset( $_GET['tab'] ) && 'packages' === $_GET['tab'] ) ? 'packages' : 'partners'; // phpcs:ignore WordPress.Security.NonceVerification
$base = admin_url( 'admin.php?page=mc-partner' );
$edit = isset( $_GET['edit'] ) ? sanitize_text_field( wp_unslash( $_GET['edit'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$post = admin_url( 'admin-post.php' );
$pks  = MC_Partners::packages();
?>
<div class="wrap mc-wrap">
	<header class="mc-head"><h1><?php echo esc_html( $title ); ?></h1><span class="mc-pill"><?php echo esc_html( 'v' . MC_VERSION ); ?></span></header>
	<?php MC_Actions::show_flash(); ?>
	<nav class="mc-tabs">
		<a class="<?php echo 'partners' === $tab ? 'on' : ''; ?>" href="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'Partner', 'multichannel' ); ?></a>
		<a class="<?php echo 'packages' === $tab ? 'on' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'packages', $base ) ); ?>"><?php esc_html_e( 'Pakete', 'multichannel' ); ?></a>
	</nav>

<?php if ( 'packages' === $tab ) : ?>
	<?php include MC_DIR . 'admin/views/partners-packages.php'; ?>

<?php elseif ( '' !== $edit ) : ?>
	<?php
	$id = ( 'new' === $edit ) ? 0 : absint( $edit );
	$r  = wp_parse_args(
		$id ? MC_Partners::get( $id ) : null,
		array( 'name' => '', 'kind' => 'exhibitor', 'tier' => 'aussteller', 'package_id' => 0, 'logo_id' => 0, 'logo_url' => '', 'url' => '', 'event_year' => (int) substr( (string) MC_DB::setting( 'event_date', gmdate( 'Y-m-d' ) ), 0, 4 ), 'sort_order' => 0, 'visible' => 1 )
	);
	$src = MC_Partners::logo_src( $r );
	?>
	<section class="mc-card">
		<h2><?php echo $id ? esc_html__( 'Partner bearbeiten', 'multichannel' ) : esc_html__( 'Neuer Partner', 'multichannel' ); ?></h2>
		<?php if ( ! $id ) : ?><p class="description"><?php esc_html_e( 'Rolle (Aussteller, Sponsor …) und Paket stellst du nach dem Speichern unter „Firma & Rollen“ ein.', 'multichannel' ); ?></p><?php endif; ?>
		<form method="post" action="<?php echo esc_url( $post ); ?>" class="mc-form">
			<input type="hidden" name="action" value="mc_pt_save"><input type="hidden" name="id" value="<?php echo esc_attr( $id ); ?>"><?php wp_nonce_field( 'mc_pt_save' ); ?>
			<label><?php esc_html_e( 'Name', 'multichannel' ); ?><input type="text" name="name" value="<?php echo esc_attr( $r['name'] ); ?>" required></label>
			<label><?php esc_html_e( 'Link zur Website', 'multichannel' ); ?><input type="text" name="url" value="<?php echo esc_attr( $r['url'] ); ?>" placeholder="https://"></label>
			<div class="mc-wide">
				<strong><?php esc_html_e( 'Logo', 'multichannel' ); ?></strong>
				<?php include MC_DIR . 'admin/views/partners-preview.php'; ?>
				<input type="hidden" name="logo_id" id="mc-logo-id" value="<?php echo esc_attr( (int) $r['logo_id'] ); ?>">
				<p class="mc-actions mc-actions-row"><?php $has_logo = (int) $r['logo_id'] || '' !== trim( (string) $r['logo_url'] ); ?><button class="button" id="mc-pick-logo" data-new="<?php esc_attr_e( 'Logo aus der Mediathek wählen', 'multichannel' ); ?>" data-replace="<?php esc_attr_e( 'Logo ersetzen', 'multichannel' ); ?>"><?php echo $has_logo ? esc_html__( 'Logo ersetzen', 'multichannel' ) : esc_html__( 'Logo aus der Mediathek wählen', 'multichannel' ); ?></button> <button class="button" id="mc-clear-logo"<?php echo $has_logo ? '' : ' hidden'; ?>><?php esc_html_e( 'Logo entfernen', 'multichannel' ); ?></button></p>
				<label><?php esc_html_e( 'oder Logo-Adresse (nur wenn kein Mediathek-Bild)', 'multichannel' ); ?><input type="text" name="logo_url" id="mc-logo-url" value="<?php echo esc_attr( $r['logo_url'] ); ?>"></label>
			</div>
			<p class="mc-wide"><button type="submit" class="button button-primary"><?php esc_html_e( 'Speichern', 'multichannel' ); ?></button> <a class="button" href="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'Abbrechen', 'multichannel' ); ?></a></p>
		</form>
	</section>
	<?php if ( $id ) { include MC_DIR . 'admin/views/partners-company-box.php'; } ?>
	<?php if ( $id && 'exhibitor' === $r['kind'] ) { include MC_DIR . 'admin/views/partners-profile-box.php'; } ?>

<?php else : ?>
	<?php
	$f = array(
		'kind'    => isset( $_GET['kind'] ) ? sanitize_key( wp_unslash( $_GET['kind'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
		'package' => isset( $_GET['package'] ) ? absint( $_GET['package'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification
		'tier'    => isset( $_GET['tier'] ) ? sanitize_key( wp_unslash( $_GET['tier'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
		'q'       => isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
	);
	$f['year'] = isset( $_GET['year'] ) ? absint( $_GET['year'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$f_vis     = isset( $_GET['vis'] ) && in_array( $_GET['vis'], array( '0', '1' ), true ) ? sanitize_key( wp_unslash( $_GET['vis'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$rows      = MC_Partners::all( $f );
	$f_svg     = isset( $_GET['svg'] ) && '0' === $_GET['svg'] ? '0' : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( '0' === $f_svg ) {
		// nur Logos ohne SVG
		$rows = array_values( array_filter( $rows, static function ( $r ) {
			return ! preg_match( '/\.svg(\?|$)/i', MC_Partners::logo_src( $r ) );
		} ) );
	}
	if ( '' !== $f_vis ) {
		$rows = array_values( array_filter( $rows, static function ( $r ) use ( $f_vis ) {
			return (string) (int) $r['visible'] === $f_vis;
		} ) );
	}
	$years = array_unique( array_filter( array_map( 'intval', wp_list_pluck( MC_Partners::all(), 'event_year' ) ) ) );
	rsort( $years );
	?>
	<section class="mc-card">
		<div class="mc-row"><h2><?php echo esc_html( sprintf( /* translators: %d: Anzahl */ __( 'Partner (%d)', 'multichannel' ), count( $rows ) ) ); ?></h2>
			<div class="mc-actions mc-actions-row">
				<a class="button button-primary" href="<?php echo esc_url( add_query_arg( 'edit', 'new', $base ) ); ?>"><?php esc_html_e( 'Neuer Partner', 'multichannel' ); ?></a>
				<a class="button" href="<?php echo esc_url( MC_Partners_Export::url( 'csv', $f['kind'] ) ); ?>"><?php esc_html_e( 'Liste als CSV', 'multichannel' ); ?></a>
				<a class="button" href="<?php echo esc_url( MC_Partners_Export::url( 'zip', $f['kind'] ) ); ?>"><?php esc_html_e( 'Logos als ZIP', 'multichannel' ); ?></a>
				<form method="post" action="<?php echo esc_url( $post ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Logos der Startseite übernehmen? Doppelte werden übersprungen.', 'multichannel' ) ); ?>');"><input type="hidden" name="action" value="mc_pt_import"><?php wp_nonce_field( 'mc_pt_import' ); ?><button class="button"><?php esc_html_e( 'Logos der Startseite übernehmen', 'multichannel' ); ?></button></form>
			</div></div>
		<form method="get" class="mc-filter">
			<input type="hidden" name="page" value="mc-partner">
			<input type="search" name="q" value="<?php echo esc_attr( $f['q'] ); ?>" placeholder="<?php esc_attr_e( 'Name suchen', 'multichannel' ); ?>">
			<select name="kind"><option value=""><?php esc_html_e( 'Alle Arten', 'multichannel' ); ?></option><?php foreach ( MC_Partners::kinds() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $f['kind'], $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
			<select name="tier"><option value=""><?php esc_html_e( 'Aussteller und Rollup', 'multichannel' ); ?></option><?php foreach ( MC_Partners::tiers() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $f['tier'], $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
			<select name="package"><option value="0"><?php esc_html_e( 'Alle Pakete', 'multichannel' ); ?></option><?php foreach ( $pks as $p ) : ?><option value="<?php echo esc_attr( (int) $p['id'] ); ?>" <?php selected( $f['package'], (int) $p['id'] ); ?>><?php echo esc_html( $p['name'] ); ?></option><?php endforeach; ?></select>
			<select name="year"><option value="0"><?php esc_html_e( 'Alle Jahre', 'multichannel' ); ?></option><?php foreach ( $years as $y ) : ?><option value="<?php echo esc_attr( $y ); ?>" <?php selected( $f['year'], $y ); ?>><?php echo esc_html( $y ); ?></option><?php endforeach; ?></select>
			<select name="vis"><option value=""><?php esc_html_e( 'Sichtbar und versteckt', 'multichannel' ); ?></option><option value="1" <?php selected( $f_vis, '1' ); ?>><?php esc_html_e( 'nur sichtbar', 'multichannel' ); ?></option><option value="0" <?php selected( $f_vis, '0' ); ?>><?php esc_html_e( 'nur versteckt', 'multichannel' ); ?></option></select>
			<select name="svg"><option value=""><?php esc_html_e( 'Mit und ohne SVG', 'multichannel' ); ?></option><option value="0" <?php selected( $f_svg, '0' ); ?>><?php esc_html_e( 'nur ohne SVG', 'multichannel' ); ?></option></select>
			<button class="button"><?php esc_html_e( 'Filtern', 'multichannel' ); ?></button>
			<?php if ( $f['q'] || $f['kind'] || $f['tier'] || $f['package'] || $f['year'] || '' !== $f_vis || '' !== $f_svg ) : ?><a href="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'zurücksetzen', 'multichannel' ); ?></a><?php endif; ?>
			<?php
			MC_Help::icon(
				__( 'Hilfe: Partner-Liste', 'multichannel' ),
				'<p>' . esc_html__( 'Die Liste ist immer alphabetisch (außer bei fester Position). CSV und ZIP gelten für die gewählte Art (Filter), ohne Filter für alle.', 'multichannel' ) . '</p><p><strong>' . esc_html__( 'Auf der Seite zeigen (Shortcodes):', 'multichannel' ) . '</strong></p><ul><li><code>[mc_partner kind="exhibitor"]</code> ' . esc_html__( 'Aussteller', 'multichannel' ) . '</li><li><code>[mc_partner kind="powered" columns="1"]</code> Powered by</li><li><code>[mc_partner kind="afterwork"]</code> ' . esc_html__( 'After-Work-Partner', 'multichannel' ) . '</li><li><code>[mc_partner kind="sponsor" group="1" columns="4"]</code> ' . esc_html__( 'Sponsoren nach Paket gruppiert', 'multichannel' ) . '</li><li><code>[mc_partner kind="media" columns="2"]</code> ' . esc_html__( 'Medienpartner', 'multichannel' ) . '</li></ul><p>' . esc_html__( 'Weitere Optionen:', 'multichannel' ) . ' <code>year="' . MC_Event::year() . '"</code>, <code>package="Premium-Partner"</code></p><p>' . esc_html__( 'Sammelaktionen: Häkchen setzen, Aktion wählen, Anwenden. Danach eine Stunde lang „Rückgängig“ möglich.', 'multichannel' ) . '</p>'
			);
			?>
		</form>
		<?php if ( empty( $rows ) ) : ?>
			<p class="mc-muted"><?php esc_html_e( 'Noch keine Partner. Neuen Partner anlegen oder die Logos der Startseite übernehmen.', 'multichannel' ); ?></p>
		<?php else : ?>
			<?php
			$ops = array( 'show' => __( 'Sichtbar machen', 'multichannel' ), 'hide' => __( 'Verstecken', 'multichannel' ), 'pkg:0' => __( 'Paket entfernen', 'multichannel' ), 'tier:aussteller' => __( 'Markieren als Aussteller', 'multichannel' ), 'tier:rollup' => __( 'Markieren als Rollup', 'multichannel' ) );
			$y0 = (int) gmdate( 'Y' );
			for ( $y = $y0; $y <= $y0 + 2; $y++ ) {
				/* translators: %d: Jahr */
				$ops[ 'year:' . $y ] = sprintf( __( 'Jahr ändern: %d', 'multichannel' ), $y );
			}
			foreach ( $pks as $pk ) {
				/* translators: %s: Paketname */
				$ops[ 'pkg:' . (int) $pk['id'] ] = sprintf( __( 'Paket setzen: %s', 'multichannel' ), $pk['name'] );
			}
			$ops['del'] = __( 'Löschen', 'multichannel' );
			MC_Bulk::bar( 'partner', $ops );
			?>
			<?php $pfm = MC_Partner_Profile::map(); $cmp = MC_Partner_Company::counts(); ?>
			<div class="mc-table-wrap"><table class="mc-table"><thead><tr><th class="mc-cb"><?php echo MC_Bulk::all( 'partner' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></th><th><?php esc_html_e( 'Logo', 'multichannel' ); ?></th><th><?php esc_html_e( 'Name', 'multichannel' ); ?></th><th><?php esc_html_e( 'Art', 'multichannel' ); ?></th><th><?php esc_html_e( 'Aussteller / Rollup', 'multichannel' ); ?></th><th><?php esc_html_e( 'Paket', 'multichannel' ); ?></th><th><?php esc_html_e( 'Jahr', 'multichannel' ); ?></th><th><?php esc_html_e( 'Status', 'multichannel' ); ?></th><th><?php esc_html_e( 'Profil', 'multichannel' ); ?></th><th></th></tr></thead><tbody>
			<?php foreach ( $rows as $r ) : ?>
				<?php $s = MC_Partners::logo_src( $r ); ?>
				<tr<?php echo ( '' === $s || ! preg_match( '/\.svg(\?|$)/i', $s ) ) ? ' class="mc-nosvg"' : ''; ?>>
					<td class="mc-cb"><?php echo MC_Bulk::cb( 'partner', (int) $r['id'], (string) $r['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
					<td><?php echo $s ? '<img class="mc-logo-thumb" src="' . esc_url( $s ) . '" alt="" loading="lazy">' : '–'; // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
					<td><strong><?php echo esc_html( $r['name'] ); ?></strong><br><span class="mc-muted"><?php echo esc_html( $r['url'] ); ?></span><?php echo ! empty( $cmp[ (int) $r['company_id'] ] ) ? '<br><small>' . esc_html( sprintf( /* translators: %d: Anzahl */ __( 'Firma mit %d Rollen', 'multichannel' ), $cmp[ (int) $r['company_id'] ] ) ) . '</small>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
					<td><?php echo esc_html( MC_Partners::kinds()[ $r['kind'] ] ?? $r['kind'] ); ?></td>
					<td><?php echo esc_html( MC_Partners::tiers()[ $r['tier'] ] ?? $r['tier'] ); ?></td>
					<td><?php echo esc_html( (string) $r['package_name'] ); ?></td>
					<td><?php echo esc_html( (int) $r['event_year'] ); ?></td>
					<td><span class="mc-tag mc-tag-<?php echo $r['visible'] ? 'active' : 'inactive'; ?>"><?php echo $r['visible'] ? esc_html__( 'sichtbar', 'multichannel' ) : esc_html__( 'versteckt', 'multichannel' ); ?></span></td>
					<td><?php
					if ( 'exhibitor' !== $r['kind'] ) {
						echo '–';
					} else {
						$pf = $pfm[ (int) $r['id'] ] ?? array( 'st' => 'neu' );
						if ( 'profil' === $pf['st'] ) {
							echo esc_html( empty( $pf['profile']['published'] ) ? __( 'Profil als Entwurf', 'multichannel' ) : __( 'Profil online', 'multichannel' ) );
						} else {
							echo esc_html( 'eingeladen' === $pf['st'] ? sprintf( /* translators: %s: Datum */ __( 'eingeladen am %s', 'multichannel' ), wp_date( 'd.m.Y', strtotime( $pf['sent'] ) ) ) : __( 'keine Einladung', 'multichannel' ) );
							echo ' <a class="button" href="' . esc_url( admin_url( 'admin.php?page=mc-profile-ex&einladen=' . (int) $r['id'] ) ) . '">' . esc_html( 'eingeladen' === $pf['st'] ? __( 'Erneut senden', 'multichannel' ) : __( 'Anfrage senden', 'multichannel' ) ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
						}
					}
					?></td>
					<td class="mc-actions"><a class="button" href="<?php echo esc_url( add_query_arg( 'edit', (int) $r['id'], $base ) ); ?>"><?php esc_html_e( 'Bearbeiten', 'multichannel' ); ?></a>
						<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=mc-profile-ex&link=' . (int) $r['id'] ) ); ?>"><?php esc_html_e( 'Profil-Link', 'multichannel' ); ?></a>
						<form method="post" action="<?php echo esc_url( $post ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Wirklich löschen?', 'multichannel' ) ); ?>');"><input type="hidden" name="action" value="mc_pt_delete"><input type="hidden" name="id" value="<?php echo esc_attr( (int) $r['id'] ); ?>"><?php wp_nonce_field( 'mc_pt_delete' ); ?><button class="button"><?php esc_html_e( 'Löschen', 'multichannel' ); ?></button></form></td>
				</tr>
			<?php endforeach; ?>
			</tbody></table></div>
		<?php endif; ?>
	</section>
<?php endif; ?>
</div>
