<?php
// Datenschutz - Übersicht, Person, Verzeichnis, Einwilligungen, Protokoll
defined( 'ABSPATH' ) || exit;

global $wpdb;
$tabs = array(
	'overview' => __( 'Übersicht', 'multichannel' ),
	'person'   => __( 'Auskunft & Löschen', 'multichannel' ),
	'vvt'      => __( 'Verarbeitungsverzeichnis', 'multichannel' ),
	'consents' => __( 'Einwilligungen', 'multichannel' ),
	'log'      => __( 'Zugriffsprotokoll', 'multichannel' ),
);
$tab  = isset( $_GET['tab'] ) && isset( $tabs[ $_GET['tab'] ] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification
$base = admin_url( 'admin.php?page=mc-datenschutz' );
$post = admin_url( 'admin-post.php' );
?>
<div class="wrap mc-wrap">
	<header class="mc-head"><h1><?php echo esc_html( $title ); ?></h1><span class="mc-pill"><?php echo esc_html( 'v' . MC_VERSION ); ?></span></header>
	<?php MC_Actions::show_flash(); ?>
	<nav class="mc-tabs">
		<?php foreach ( $tabs as $k => $l ) : ?><a class="<?php echo $k === $tab ? 'on' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', $k, $base ) ); ?>"><?php echo esc_html( $l ); ?></a><?php endforeach; ?>
	</nav>
	<p class="mc-muted"><?php esc_html_e( 'Alle Texte hier sind Vorschläge und keine Rechtsberatung. Bitte vor dem Livegang von einem Datenschutzbeauftragten oder Anwalt prüfen lassen.', 'multichannel' ); ?></p>

<?php if ( 'person' === $tab ) : ?>
	<?php include MC_DIR . 'admin/views/privacy-person.php'; ?>
<?php elseif ( 'vvt' === $tab ) : ?>
	<?php include MC_DIR . 'admin/views/privacy-vvt.php'; ?>

<?php elseif ( 'consents' === $tab ) : ?>
	<?php $rows = (array) $wpdb->get_results( 'SELECT purpose, COUNT(*) AS n, SUM(withdrawn_at IS NULL) AS active, MAX(given_at) AS last FROM ' . MC_DB::t( 'consents' ) . ' GROUP BY purpose', ARRAY_A ); // phpcs:ignore WordPress.DB ?>
	<section class="mc-card">
		<h2><?php esc_html_e( 'Einwilligungen', 'multichannel' ); ?></h2>
		<p class="mc-muted"><?php esc_html_e( 'Gespeichert wird nur ein Hash der E-Mail (nicht lesbar), der Zweck, die Textversion und die Zeiten. Aktuell gibt es eine freiwillige Einwilligung: „vCard" (Kontaktkarte auf dem Namensschild). Zustimmung zu AGB und Datenschutz holt die WooCommerce-Kasse ein.', 'multichannel' ); ?></p>
		<?php if ( empty( $rows ) ) : ?><p class="mc-muted"><?php esc_html_e( 'Noch keine Einwilligungen gespeichert.', 'multichannel' ); ?></p><?php else : ?>
			<table class="mc-table"><thead><tr><th><?php esc_html_e( 'Zweck', 'multichannel' ); ?></th><th><?php esc_html_e( 'Insgesamt', 'multichannel' ); ?></th><th><?php esc_html_e( 'Gültig', 'multichannel' ); ?></th><th><?php esc_html_e( 'Zuletzt', 'multichannel' ); ?></th></tr></thead><tbody>
			<?php foreach ( $rows as $r ) : ?><tr><td><code><?php echo esc_html( $r['purpose'] ); ?></code></td><td><?php echo esc_html( (int) $r['n'] ); ?></td><td><?php echo esc_html( (int) $r['active'] ); ?></td><td><?php echo esc_html( $r['last'] ); ?></td></tr><?php endforeach; ?>
			</tbody></table>
		<?php endif; ?>
		<p><?php esc_html_e( 'Widerruf einer einzelnen Person: im Reiter „Auskunft & Löschen" nach der E-Mail suchen.', 'multichannel' ); ?></p>
	</section>

<?php elseif ( 'log' === $tab ) : ?>
	<?php
	$pg    = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
	$total = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . MC_DB::t( 'audit_log' ) ); // phpcs:ignore WordPress.DB
	$rows  = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT a.*, u.display_name FROM ' . MC_DB::t( 'audit_log' ) . " a LEFT JOIN {$wpdb->users} u ON u.ID = a.user_id ORDER BY a.id DESC LIMIT 50 OFFSET %d", ( $pg - 1 ) * 50 ), ARRAY_A ); // phpcs:ignore WordPress.DB
	$old   = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . MC_DB::t( 'audit_log' ) . ' WHERE created_at < %s', gmdate( 'Y-m-d H:i:s', strtotime( '-365 days' ) ) ) ); // phpcs:ignore WordPress.DB
	?>
	<section class="mc-card">
		<div class="mc-row"><h2><?php echo esc_html( sprintf( /* translators: %d: Anzahl */ __( 'Zugriffsprotokoll (%d Einträge)', 'multichannel' ), $total ) ); ?></h2>
			<div class="mc-actions mc-actions-row">
				<a class="button" href="<?php echo esc_url( wp_nonce_url( $post . '?action=mc_priv_log_csv', 'mc_priv_log_csv' ) ); ?>"><?php esc_html_e( 'Als CSV', 'multichannel' ); ?></a>
				<?php if ( $old > 0 ) : ?><form method="post" action="<?php echo esc_url( $post ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Einträge älter als 12 Monate löschen?', 'multichannel' ) ); ?>');"><input type="hidden" name="action" value="mc_priv_log_prune"><?php wp_nonce_field( 'mc_priv_log_prune' ); ?><button class="button"><?php echo esc_html( sprintf( /* translators: %d: Anzahl */ __( '%d Einträge älter als 12 Monate löschen', 'multichannel' ), $old ) ); ?></button></form><?php endif; ?>
			</div></div>
		<p class="mc-muted"><?php esc_html_e( 'Gespeichert wird nur wer, was, wann (keine Inhalte). Beispiele: Bestellung ansehen, Export, Badge-Druck, Auskunft, Anonymisierung.', 'multichannel' ); ?></p>
		<div class="mc-table-wrap"><table class="mc-table"><thead><tr><th><?php esc_html_e( 'Zeit', 'multichannel' ); ?></th><th><?php esc_html_e( 'Konto', 'multichannel' ); ?></th><th><?php esc_html_e( 'Aktion', 'multichannel' ); ?></th><th><?php esc_html_e( 'Objekt', 'multichannel' ); ?></th></tr></thead><tbody>
		<?php foreach ( $rows as $r ) : ?><tr><td><?php echo esc_html( $r['created_at'] ); ?></td><td><?php echo esc_html( (string) $r['display_name'] ); ?></td><td><code><?php echo esc_html( $r['action'] ); ?></code></td><td><?php echo esc_html( trim( $r['object_type'] . ' ' . ( $r['object_id'] ? '#' . $r['object_id'] : '' ) ) ); ?></td></tr><?php endforeach; ?>
		</tbody></table></div>
		<?php if ( $total > 50 ) : ?><p class="mc-pager"><?php echo wp_kses_post( paginate_links( array( 'base' => add_query_arg( 'paged', '%#%', add_query_arg( 'tab', 'log', $base ) ), 'format' => '', 'current' => $pg, 'total' => (int) ceil( $total / 50 ) ) ) ); ?></p><?php endif; ?>
	</section>

<?php else : ?>
	<?php
	$due   = MC_Privacy::due_tickets();
	$cut   = MC_Privacy::due_cutoff();
	$cnt   = array(
		'tickets' => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . MC_DB::t( 'tickets' ) ), // phpcs:ignore WordPress.DB
		'named'   => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . MC_DB::t( 'tickets' ) . " WHERE attendee_name <> '' OR attendee_email <> ''" ), // phpcs:ignore WordPress.DB
		'anon'    => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . MC_DB::t( 'tickets' ) . ' WHERE anonymized_at IS NOT NULL' ), // phpcs:ignore WordPress.DB
		'vcard'   => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . MC_DB::t( 'tickets' ) . " WHERE qr_mode = 'vcard'" ), // phpcs:ignore WordPress.DB
	);
	?>
	<div class="mc-cards mc-stats">
		<div class="mc-tile"><strong><?php echo esc_html( $cnt['named'] ); ?></strong><span><?php esc_html_e( 'Tickets mit Personendaten', 'multichannel' ); ?></span></div>
		<div class="mc-tile"><strong><?php echo esc_html( $cnt['anon'] ); ?></strong><span><?php esc_html_e( 'schon anonymisiert', 'multichannel' ); ?></span></div>
		<div class="mc-tile"><strong><?php echo esc_html( $cnt['vcard'] ); ?></strong><span><?php esc_html_e( 'Kontaktkarten abrufbar', 'multichannel' ); ?></span></div>
		<div class="mc-tile"><strong><?php echo esc_html( count( $due ) ); ?></strong><span><?php esc_html_e( 'zur Löschfrist fällig', 'multichannel' ); ?></span></div>
	</div>
	<section class="mc-card">
		<h2><?php esc_html_e( 'Aufbewahrung und Löschfristen', 'multichannel' ); ?></h2>
		<ul class="mc-bullets">
			<li><?php echo esc_html( sprintf( /* translators: 1: Monate, 2: Datum */ __( 'Teilnehmerdaten: %1$d Monate nach der Veranstaltung. Stichtag: %2$s. Danach werden sie auf Klick anonymisiert (Zahlen und Check-in bleiben).', 'multichannel' ), (int) MC_DB::setting( 'retention_attendees_m', 12 ), wp_date( 'd.m.Y', strtotime( $cut ) ) ) ); ?></li>
			<li><?php echo esc_html( sprintf( /* translators: %d: Jahre */ __( 'Bestell- und Rechnungsdaten: %d Jahre (steuerrechtlich). Das regelt WooCommerce; Einstellung unter WooCommerce → Einstellungen → Konten und Datenschutz.', 'multichannel' ), (int) MC_DB::setting( 'retention_orders_y', 10 ) ) ); ?></li>
			<li><?php esc_html_e( 'Zugriffsprotokoll: 12 Monate (Reiter Zugriffsprotokoll).', 'multichannel' ); ?></li>
			<li><?php esc_html_e( 'Der Plugin-Job prüft täglich und zeigt nur an. Es wird nichts von selbst gelöscht.', 'multichannel' ); ?></li>
		</ul>
		<?php $canc = MC_Privacy::cancelled_with_data(); ?>
		<?php if ( ! empty( $canc ) ) : ?>
			<p><?php echo esc_html( sprintf( /* translators: %d: Anzahl */ __( '%d stornierte Tickets tragen noch Namen oder Kontaktdaten. Der Zweck ist weggefallen, sie können anonymisiert werden.', 'multichannel' ), count( $canc ) ) ); ?></p>
			<form method="post" action="<?php echo esc_url( $post ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Stornierte Tickets jetzt anonymisieren? Das lässt sich nicht rückgängig machen.', 'multichannel' ) ); ?>');"><input type="hidden" name="action" value="mc_priv_anonymize_cancelled"><?php wp_nonce_field( 'mc_priv_anonymize_cancelled' ); ?>
				<button class="button"><?php echo esc_html( sprintf( /* translators: %d: Anzahl */ __( '%d stornierte Tickets anonymisieren', 'multichannel' ), count( $canc ) ) ); ?></button></form>
		<?php endif; ?>
		<?php if ( ! empty( $due ) ) : ?>
			<form method="post" action="<?php echo esc_url( $post ); ?>" onsubmit="return confirm('<?php echo esc_js( sprintf( /* translators: %d: Anzahl */ __( '%d Tickets jetzt anonymisieren? Das lässt sich nicht rückgängig machen.', 'multichannel' ), count( $due ) ) ); ?>');"><input type="hidden" name="action" value="mc_priv_anonymize_due"><?php wp_nonce_field( 'mc_priv_anonymize_due' ); ?>
				<button class="button button-primary"><?php echo esc_html( sprintf( /* translators: %d: Anzahl */ __( '%d fällige Tickets anonymisieren', 'multichannel' ), count( $due ) ) ); ?></button></form>
		<?php endif; ?>
	</section>
	<section class="mc-card">
		<h2><?php esc_html_e( 'Checkliste', 'multichannel' ); ?></h2>
		<ul class="mc-bullets">
			<li>☑️ <?php esc_html_e( 'Verarbeitungsverzeichnis prüfen und ergänzen (Reiter Verarbeitungsverzeichnis).', 'multichannel' ); ?></li>
			<li>☑️ <?php echo esc_html( str_replace( 'Multichannel', mc_brand(), __( 'Datenschutzerklärung: Der Leitfaden unter Werkzeuge/Einstellungen → Datenschutz → „Leitfaden zum Datenschutz" enthält jetzt einen Abschnitt „Multichannel" zum Übernehmen.', 'multichannel' ) ) ); ?></li>
			<li>☑️ <?php esc_html_e( 'Verträge zur Auftragsverarbeitung prüfen (Hoster, Zahlungsdienst Nets Easy, ggf. E-Mail-Dienst, Druckerei).', 'multichannel' ); ?></li>
			<li>☑️ <?php esc_html_e( 'Cookie-Banner (Complianz) kennt den Scanner nicht: Er speichert nur eine Einstellung („Automatisch einchecken") im Browser des Einlass-Mitarbeiters, kein Tracking.', 'multichannel' ); ?></li>
			<li>☑️ <?php esc_html_e( 'Testdaten (Bestellungen, Tickets) vor dem Livegang entfernen.', 'multichannel' ); ?></li>
		</ul>
		<p class="mc-actions mc-actions-row">
			<a class="button" href="<?php echo esc_url( admin_url( 'tools.php?page=export_personal_data' ) ); ?>"><?php esc_html_e( 'WordPress: Personenbezogene Daten exportieren', 'multichannel' ); ?></a>
			<a class="button" href="<?php echo esc_url( admin_url( 'tools.php?page=remove_personal_data' ) ); ?>"><?php esc_html_e( 'WordPress: Personenbezogene Daten löschen', 'multichannel' ); ?></a>
			<a class="button" href="<?php echo esc_url( admin_url( 'privacy-policy-guide.php' ) ); ?>"><?php esc_html_e( 'Leitfaden zur Datenschutzerklärung', 'multichannel' ); ?></a>
		</p>
		<p class="mc-muted"><?php esc_html_e( 'Diese WordPress-Werkzeuge nehmen automatisch die Daten dieses Plugins mit (Tickets, Teilnehmer, Einwilligungen).', 'multichannel' ); ?></p>
	</section>
<?php endif; ?>
</div>
