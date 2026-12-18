<?php
// Messeplan: PDF hochladen, alter Plan wird überall getauscht
defined( 'ABSPATH' ) || exit;

$pdf  = MC_Standplan::pdf();
$img  = MC_Standplan::img();
$hist = MC_Messeplan::history();
$post = esc_url( admin_url( 'admin-post.php' ) );
?>
<div class="wrap mc-wrap">
	<header class="mc-head"><h1><?php echo esc_html( $title ); ?></h1><span class="mc-pill"><?php echo esc_html( 'v' . MC_VERSION ); ?></span></header>
	<?php MC_Actions::show_flash(); ?>

	<form method="post" action="<?php echo $post; // phpcs:ignore WordPress.Security.EscapeOutput ?>" class="mc-card">
		<input type="hidden" name="action" value="mc_messeplan_display"><?php wp_nonce_field( 'mc_messeplan_display' ); ?>
		<h2><?php esc_html_e( 'Anzeige und Bedienung', 'multichannel' ); ?></h2>
		<p><label><input type="checkbox" class="mc-switch" name="standplan_enabled" value="1" <?php checked( MC_Messeplan_Display::enabled() ); ?>> <strong><?php esc_html_e( 'Messeplan überall anzeigen', 'multichannel' ); ?></strong></label><br>
			<span class="description"><?php esc_html_e( 'Aus blendet den Messeplan auf der gesamten Website, im Menü, in der Kasse und in neuen E-Mails aus. Die hinterlegten Dateien bleiben erhalten.', 'multichannel' ); ?></span></p>
		<p><label><input type="checkbox" class="mc-switch" name="standplan_zoom" value="1" <?php checked( MC_Messeplan_Display::zoom_enabled() ); ?>> <strong><?php esc_html_e( 'Interaktives Scrollen und Zoomen in der Lightbox', 'multichannel' ); ?></strong></label><br>
			<span class="description"><?php esc_html_e( 'Aus zeigt ein ruhiges Vorschaubild; Mausrad und Touch bewegen den Dialog normal. Mit Ein lassen sich Plan und Ausschnitt vergrößern und verschieben.', 'multichannel' ); ?></span></p>
		<p><button class="button button-primary"><?php esc_html_e( 'Anzeige speichern', 'multichannel' ); ?></button></p>
	</form>

	<div class="mc-card">
		<h2><?php esc_html_e( 'Aktueller Messeplan', 'multichannel' ); ?></h2>
		<?php if ( '' !== $pdf ) : ?>
			<p><a href="<?php echo esc_url( $pdf ); ?>" target="_blank" rel="noopener"><strong><?php echo esc_html( rawurldecode( basename( (string) wp_parse_url( $pdf, PHP_URL_PATH ) ) ) ); ?></strong></a></p>
			<?php if ( '' !== $img ) : ?>
				<p><img src="<?php echo esc_url( $img ); ?>" alt="" style="max-width:360px;height:auto;border:1px solid #dcdcde;border-radius:8px"></p>
			<?php endif; ?>
		<?php else : ?>
			<p class="mc-muted"><?php esc_html_e( 'Es ist noch kein Messeplan hinterlegt.', 'multichannel' ); ?></p>
		<?php endif; ?>
	</div>

	<form method="post" action="<?php echo $post; // phpcs:ignore WordPress.Security.EscapeOutput ?>" enctype="multipart/form-data" class="mc-card">
		<input type="hidden" name="action" value="mc_messeplan_upload"><?php wp_nonce_field( 'mc_messeplan_upload' ); ?>
		<h2><?php esc_html_e( 'Neuen Messeplan hochladen', 'multichannel' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Du lädst nur die PDF hoch. Die Datei bekommt von selbst einen passenden Namen (messeplan, Veranstaltung, Jahr, Datum). Danach wird der alte Plan überall durch den neuen ersetzt: im Messeplan-Fenster, bei allen Links auf den alten Plan und unter der festen Adresse unten. Der alte Plan bleibt in der Mediathek erhalten.', 'multichannel' ); ?></p>
		<p><label><strong><?php esc_html_e( 'Messeplan (PDF, höchstens 20 MB)', 'multichannel' ); ?></strong><br>
			<input type="file" name="messeplan" accept="application/pdf,.pdf" required></label></p>
		<p><label><strong><?php esc_html_e( 'Vorschaubild (nur wenn nötig)', 'multichannel' ); ?></strong><br>
			<input type="file" name="messeplan_bild" accept="image/png,image/jpeg,image/webp"></label><br>
			<span class="mc-muted"><?php esc_html_e( 'Das Bild erscheint im Messeplan-Fenster. Wenn du keins hochlädst, versucht WordPress es aus der PDF zu erzeugen. Klappt das nicht, bleibt das alte Bild stehen.', 'multichannel' ); ?></span></p>
		<p><button class="button button-primary"><?php esc_html_e( 'Hochladen und überall austauschen', 'multichannel' ); ?></button></p>
	</form>

	<div class="mc-card">
		<h2><?php esc_html_e( 'Feste Adresse und Shortcodes', 'multichannel' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Für neue Knöpfe oder Links auf Seiten, in Mails oder auf Flyern: Diese Adresse zeigt immer auf den aktuellen Messeplan, auch nach einem Austausch.', 'multichannel' ); ?></p>
		<p><code><?php echo esc_html( MC_Messeplan::fixed_address() ); ?></code></p>
		<p class="description"><?php esc_html_e( 'Oder als Shortcode:', 'multichannel' ); ?></p>
		<ul style="list-style:disc;margin-left:22px">
			<li><code>[mc_messeplan_pdf]</code> – <?php esc_html_e( 'Adresse der PDF', 'multichannel' ); ?></li>
			<li><code>[mc_messeplan_bild]</code> – <?php esc_html_e( 'Adresse des Vorschaubilds', 'multichannel' ); ?></li>
			<li><code>[mc_messeplan_link text="Messeplan als PDF"]</code> – <?php esc_html_e( 'fertiger Link', 'multichannel' ); ?></li>
		</ul>
	</div>

	<?php if ( $hist ) : ?>
		<div class="mc-card">
			<h2><?php esc_html_e( 'Frühere Messepläne', 'multichannel' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Diese Dateien liegen weiter in der Mediathek. Links auf sie zeigen automatisch auf den aktuellen Plan.', 'multichannel' ); ?></p>
			<ul style="list-style:disc;margin-left:22px">
				<?php foreach ( $hist as $h ) : ?>
					<li><a href="<?php echo esc_url( (string) $h['pdf'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( rawurldecode( basename( (string) wp_parse_url( (string) $h['pdf'], PHP_URL_PATH ) ) ) ); ?></a>
						<span class="mc-muted"> – <?php echo esc_html( sprintf( /* translators: %s = Datum */ __( 'ersetzt am %s', 'multichannel' ), wp_date( 'd.m.Y H:i', (int) ( $h['zeit'] ?? 0 ) ) ) ); ?></span></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>
</div>
