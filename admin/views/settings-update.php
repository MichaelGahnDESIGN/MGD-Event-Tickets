<?php
// Einstellungen: Updates (GitHub-Token)
defined( 'ABSPATH' ) || exit;

// öffentliche Ausgabe: kein Token nötig, nur Status + Suchen
if ( ! mc_edition( 'token' ) ) {
	echo '<section class="mc-card" id="mc-updates"><h2>' . esc_html__( 'Updates (GitHub)', 'multichannel' ) . '</h2><p class="mc-muted">' . esc_html( MC_Updater::status_text() ) . '</p><p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mc_update_check' ), 'mc_update_check' ) ) . '">' . esc_html__( 'Nach Updates suchen', 'multichannel' ) . '</a></p></section>';
	return;
}

$src  = MC_Updater::token_source();
$help = '<p>Das Plugin holt neue Versionen aus einem <strong>privaten</strong> GitHub-Repo. Dafür braucht jede Website einmal einen Schlüssel (Token), der nur lesen darf.</p>'
	. '<ol><li>Bei GitHub anmelden und öffnen: <code>github.com/settings/personal-access-tokens/new</code></li>'
	. '<li>Name z. B. „Messe Update Dev“, Ablauf nach Wunsch (z. B. 1 Jahr).</li>'
	. '<li>Bei „Repository access“ wählen: <strong>Only select repositories</strong> und dort <code>MGD-Messe-WordPress</code>.</li>'
	. '<li>Bei „Permissions“ → „Repository permissions“ → <strong>Contents: Read-only</strong>. Sonst nichts.</li>'
	. '<li>„Generate token“ klicken, Token kopieren (beginnt mit <code>github_pat_</code>). Er wird nur einmal angezeigt.</li>'
	. '<li>Hier ins Feld einfügen und auf „Speichern und prüfen“ klicken.</li></ol>'
	. '<p><strong>Danach:</strong> unter „Plugins“ erscheint bei neuen Versionen das gewohnte „Jetzt aktualisieren“. „Nach Updates suchen“ prüft sofort.</p>'
	. '<p><strong>Gut zu wissen:</strong> Das Token wird nie angezeigt, nur die letzten 4 Zeichen, und geht nur an GitHub. Läuft es ab, einfach ein neues eintragen. Alternativ kann es in der <code>wp-config.php</code> stehen (<code>MGD_MESSE_GITHUB_TOKEN</code>), das hat dann Vorrang.</p>';
?>
<section class="mc-card" id="mc-updates">
	<h2 style="display:flex;align-items:center;gap:10px"><?php esc_html_e( 'Updates (GitHub)', 'multichannel' ); ?> <?php MC_Help::icon( __( 'Updates einrichten', 'multichannel' ), $help ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h2>
	<p class="mc-muted"><?php echo esc_html( MC_Updater::status_text() ); ?></p>
	<?php if ( 'config' === $src ) : ?>
		<p><span class="mc-tag"><?php esc_html_e( 'Token kommt aus der wp-config.php', 'multichannel' ); ?></span> <code><?php echo esc_html( MC_Updater::token_hint() ); ?></code></p>
	<?php else : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mc-form">
			<input type="hidden" name="action" value="mc_save_update_token">
			<?php wp_nonce_field( 'mc_save_update_token' ); ?>
			<label class="mc-wide"><?php esc_html_e( 'GitHub-Token (nur lesen)', 'multichannel' ); ?>
				<input type="password" name="token" autocomplete="new-password" spellcheck="false" placeholder="<?php echo esc_attr( 'backend' === $src ? 'gespeichert ' . MC_Updater::token_hint() . ' – zum Ändern neu einfügen' : 'github_pat_…' ); ?>"></label>
			<p class="mc-wide">
				<button class="button button-primary"><?php esc_html_e( 'Speichern und prüfen', 'multichannel' ); ?></button>
				<?php if ( 'backend' === $src ) : ?>
					<button class="button" name="remove" value="1"><?php esc_html_e( 'Token entfernen', 'multichannel' ); ?></button>
				<?php endif; ?>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mc_update_check' ), 'mc_update_check' ) ); ?>"><?php esc_html_e( 'Nach Updates suchen', 'multichannel' ); ?></a>
			</p>
		</form>
	<?php endif; ?>
</section>
