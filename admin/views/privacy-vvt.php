<?php
// Datenschutz - Verarbeitungsverzeichnis, aus privacy.php (Var $post)
defined( 'ABSPATH' ) || exit;

$rows = MC_VVT::get();
?>
<section class="mc-card">
	<div class="mc-row"><h2><?php esc_html_e( 'Verzeichnis von Verarbeitungstätigkeiten (Art. 30 DSGVO)', 'multichannel' ); ?></h2>
		<div class="mc-actions mc-actions-row">
			<a class="button" href="<?php echo esc_url( wp_nonce_url( $post . '?action=mc_priv_vvt_csv', 'mc_priv_vvt_csv' ) ); ?>"><?php esc_html_e( 'Als CSV (für Behörden)', 'multichannel' ); ?></a>
			<form method="post" action="<?php echo esc_url( $post ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Auf den Vorschlag zurücksetzen? Eigene Änderungen gehen verloren.', 'multichannel' ) ); ?>');"><input type="hidden" name="action" value="mc_priv_vvt_reset"><?php wp_nonce_field( 'mc_priv_vvt_reset' ); ?><button class="button"><?php esc_html_e( 'Auf Vorschlag zurücksetzen', 'multichannel' ); ?></button></form>
		</div></div>
	<p><strong><?php esc_html_e( 'Verantwortlicher:', 'multichannel' ); ?></strong> <?php echo esc_html( MC_VVT::controller() ); ?></p>
	<p class="mc-muted"><?php esc_html_e( 'Das ist ein Vorschlag, passend zu dem, was das Plugin tut. Bitte prüfen, ergänzen (z. B. Newsletter, Kontaktformular, andere Systeme) und bei Änderungen speichern.', 'multichannel' ); ?></p>
	<form method="post" action="<?php echo esc_url( $post ); ?>">
		<input type="hidden" name="action" value="mc_priv_vvt_save"><?php wp_nonce_field( 'mc_priv_vvt_save' ); ?>
		<?php foreach ( $rows as $i => $r ) : ?>
			<details class="mc-vvt" <?php echo 0 === $i ? 'open' : ''; ?>>
				<summary><?php echo esc_html( $r['name'] ); ?></summary>
				<div class="mc-form">
					<?php foreach ( MC_VVT::fields() as $k => $lbl ) : ?>
						<label class="<?php echo in_array( $k, array( 'name', 'data' ), true ) ? 'mc-wide' : ''; ?>"><?php echo esc_html( $lbl ); ?><textarea rows="2" name="vvt[<?php echo esc_attr( $i ); ?>][<?php echo esc_attr( $k ); ?>]"><?php echo esc_textarea( (string) ( $r[ $k ] ?? '' ) ); ?></textarea></label>
					<?php endforeach; ?>
				</div>
			</details>
		<?php endforeach; ?>
		<p><button class="button button-primary"><?php esc_html_e( 'Speichern', 'multichannel' ); ?></button></p>
	</form>
</section>
