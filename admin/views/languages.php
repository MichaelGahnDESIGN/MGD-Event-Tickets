<?php
// Sprachen: Übersicht + Sprache anlegen, darunter Texte (languages-list.php)
defined( 'ABSPATH' ) || exit;

$langs = MC_I18n::languages();
$lang  = isset( $_GET['lang'] ) ? sanitize_text_field( wp_unslash( $_GET['lang'] ) ) : MC_I18n::BASE; // phpcs:ignore WordPress.Security.NonceVerification
$lang  = isset( $langs[ $lang ] ) ? $lang : MC_I18n::BASE;
$cat   = MC_I18n::catalog();
$total = count( $cat );
// gängige Sprachen für die Auswahl
$known = array( 'en_US' => 'English (USA)', 'en_GB' => 'English (UK)', 'fr_FR' => 'Français', 'nl_NL' => 'Nederlands', 'it_IT' => 'Italiano', 'es_ES' => 'Español', 'pl_PL' => 'Polski', 'cs_CZ' => 'Čeština', 'da_DK' => 'Dansk', 'sv_SE' => 'Svenska', 'pt_PT' => 'Português', 'tr_TR' => 'Türkçe', 'de_AT' => 'Deutsch (Österreich)', 'de_CH' => 'Deutsch (Schweiz)', 'de_DE_formal' => 'Deutsch (Sie)' );
$help  = '<p>' . esc_html__( 'Hier änderst du alle Texte des Plugins und übersetzt sie in weitere Sprachen.', 'multichannel' ) . '</p><ol>'
	. '<li>' . esc_html__( '„Deutsch (Original)" sind die Texte, wie sie im Plugin stehen. Du kannst sie hier auch umformulieren.', 'multichannel' ) . '</li>'
	. '<li>' . esc_html__( 'Weitere Sprache: unten „Sprache hinzufügen", dann die Texte übersetzen.', 'multichannel' ) . '</li>'
	. '<li>' . esc_html__( 'Welche Sprache angezeigt wird, entscheidet WordPress (Einstellungen > Allgemein > Sprache der Website, im Backend die Sprache im eigenen Profil). Passt sie zu einer Sprache hier, kommen deren Texte.', 'multichannel' ) . '</li>'
	. '<li>' . esc_html__( 'Platzhalter wie %s, %1$s oder {event} müssen in der Übersetzung genauso vorkommen. Sonst wird die Zeile nicht gespeichert.', 'multichannel' ) . '</li>'
	. '<li>' . esc_html__( 'Leeres Feld = es gilt wieder das Original.', 'multichannel' ) . '</li></ol>'
	. '<p>' . esc_html__( 'Tipp: Mit „CSV herunterladen" bekommst du alle Texte als Tabelle, z. B. für ein Übersetzungsbüro. Danach mit „CSV hochladen" wieder einspielen.', 'multichannel' ) . '</p>'
	. '<p>' . esc_html__( 'Mail-Texte (Bestellbestätigung usw.) stellst du unter E-Mails > Texte ein.', 'multichannel' ) . '</p>';
?>
<div class="wrap mc-wrap">
	<header class="mc-head"><h1 style="display:flex;align-items:center;gap:10px"><?php echo esc_html( $title ); ?> <?php MC_Help::icon( __( 'So funktionieren die Sprachen', 'multichannel' ), $help ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h1><span class="mc-pill"><?php echo esc_html( 'v' . MC_VERSION ); ?></span></header>
	<?php MC_Actions::show_flash(); ?>
	<section class="mc-card">
		<h2><?php esc_html_e( 'Sprachen', 'multichannel' ); ?></h2>
		<table class="widefat striped mc-lang-table">
			<thead><tr><th><?php esc_html_e( 'Sprache', 'multichannel' ); ?></th><th><?php esc_html_e( 'Code', 'multichannel' ); ?></th><th><?php esc_html_e( 'Stand', 'multichannel' ); ?></th><th><?php esc_html_e( 'Aktiv', 'multichannel' ); ?></th><th></th></tr></thead>
			<tbody>
			<?php foreach ( $langs as $code => $l ) : ?>
				<?php
				$done = MC_I18n::count( $code );
				$pct  = $total ? (int) round( 100 * min( $done, $total ) / $total ) : 0;
				$base = MC_I18n::BASE === $code;
				?>
				<tr<?php echo $code === $lang ? ' style="outline:2px solid var(--mc-primary,#d9076d);outline-offset:-2px"' : ''; ?>>
					<td><strong><?php echo esc_html( $l['name'] ); ?></strong></td>
					<td><code><?php echo esc_html( $code ); ?></code></td>
					<td style="min-width:200px">
						<div style="background:#e9e9ee;border-radius:99px;height:8px;overflow:hidden"><div style="width:<?php echo (int) ( $base ? 100 : $pct ); ?>%;height:8px;background:var(--mc-primary,#d9076d)"></div></div>
						<span class="mc-muted"><?php echo esc_html( $base ? sprintf( /* translators: %d: Anzahl */ __( 'Original, %d eigene Formulierungen', 'multichannel' ), $done ) : sprintf( /* translators: 1: übersetzt, 2: gesamt, 3: Prozent */ __( '%1$d von %2$d übersetzt (%3$d %%)', 'multichannel' ), $done, $total, $pct ) ); ?></span>
					</td>
					<td><?php echo ! empty( $l['active'] ) ? '✅' : '—'; ?></td>
					<td style="white-space:nowrap">
						<a class="button<?php echo $code === $lang ? ' button-primary' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'page' => 'mc-sprachen', 'lang' => $code ), admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'Texte bearbeiten', 'multichannel' ); ?></a>
						<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mc_i18n_export&lang=' . rawurlencode( $code ) ), 'mc_i18n_export' ) ); ?>"><?php esc_html_e( 'CSV herunterladen', 'multichannel' ); ?></a>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<?php if ( MC_I18n::BASE !== $lang ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mc-form" style="margin-top:16px">
				<input type="hidden" name="action" value="mc_i18n_edit"><input type="hidden" name="lang" value="<?php echo esc_attr( $lang ); ?>">
				<?php wp_nonce_field( 'mc_i18n_edit' ); ?>
				<label><?php echo esc_html( sprintf( /* translators: %s: Code */ __( 'Name der Sprache %s', 'multichannel' ), $lang ) ); ?><input type="text" name="name" value="<?php echo esc_attr( $langs[ $lang ]['name'] ); ?>"></label>
				<label style="display:flex;gap:8px;align-items:center"><input type="checkbox" class="mc-switch" name="active" value="1" <?php checked( ! empty( $langs[ $lang ]['active'] ) ); ?>> <?php esc_html_e( 'Aktiv (Texte werden angezeigt)', 'multichannel' ); ?></label>
				<p class="mc-wide"><button class="button button-primary"><?php esc_html_e( 'Sprache speichern', 'multichannel' ); ?></button>
				<button class="button" formaction="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" name="action" value="mc_i18n_del" onclick="return confirm('<?php echo esc_js( __( 'Sprache und alle ihre Übersetzungen wirklich löschen? Das lässt sich nicht rückgängig machen.', 'multichannel' ) ); ?>')" style="color:#b00020;border-color:#b00020"><?php esc_html_e( 'Sprache löschen', 'multichannel' ); ?></button></p>
				<?php wp_nonce_field( 'mc_i18n_del', '_wpnonce_del', false ); ?>
			</form>
		<?php endif; ?>

		<details style="margin-top:16px"><summary style="cursor:pointer;font-weight:700"><?php esc_html_e( '+ Sprache hinzufügen', 'multichannel' ); ?></summary>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mc-form" style="margin-top:12px">
				<input type="hidden" name="action" value="mc_i18n_add">
				<?php wp_nonce_field( 'mc_i18n_add' ); ?>
				<label><?php esc_html_e( 'Sprache', 'multichannel' ); ?>
					<select onchange="var o=this.options[this.selectedIndex];this.form.code.value=o.value;this.form.name.value=o.value?o.text:'';">
						<option value=""><?php esc_html_e( '– auswählen oder unten eintragen –', 'multichannel' ); ?></option>
						<?php foreach ( $known as $c => $n ) : ?>
							<?php if ( ! isset( $langs[ $c ] ) ) : ?><option value="<?php echo esc_attr( $c ); ?>"><?php echo esc_html( $n ); ?></option><?php endif; ?>
						<?php endforeach; ?>
					</select></label>
				<label><?php esc_html_e( 'Code (wie in WordPress, z. B. en_US)', 'multichannel' ); ?><input type="text" name="code" required pattern="[a-z]{2,3}(_[A-Z]{2})?(_formal)?"></label>
				<label><?php esc_html_e( 'Name', 'multichannel' ); ?><input type="text" name="name"></label>
				<p class="mc-wide"><button class="button button-primary"><?php esc_html_e( 'Sprache anlegen', 'multichannel' ); ?></button></p>
			</form>
		</details>
	</section>
	<?php include MC_DIR . 'admin/views/languages-list.php'; ?>
</div>
