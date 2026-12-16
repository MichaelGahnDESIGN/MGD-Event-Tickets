<?php
// Custom Code: Reiter CSS, JS, Kopf, Fuß, Backend-CSS, Effekte, Revisionen, Export/Import
defined( 'ABSPATH' ) || exit;

$parts = MC_Custom_Code::parts();
$code  = MC_Custom_Code::get();
$tabs  = array_merge( array_map( fn( $p ) => $p[0], $parts ), array( 'fx' => __( 'Eingebaute Effekte', 'multichannel' ), 'rev' => __( 'Revisionen', 'multichannel' ), 'io' => __( 'Export / Import', 'multichannel' ) ) );
$tab   = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'css'; // phpcs:ignore WordPress.Security.NonceVerification
$tab   = isset( $tabs[ $tab ] ) ? $tab : 'css';
$post  = esc_url( admin_url( 'admin-post.php' ) );
$help  = '<p>' . esc_html__( 'Hier steht eigener Code dieser Website, der über Divi hinausgeht. Er bleibt bei Plugin-Updates erhalten.', 'multichannel' ) . '</p><ul>'
	. '<li>' . esc_html__( 'Nur Admins können ihn ändern, und jedes Speichern muss bestätigt werden.', 'multichannel' ) . '</li>'
	. '<li>' . esc_html__( 'Vor jeder Änderung wird der alte Stand als Revision gespeichert (die letzten 10).', 'multichannel' ) . '</li>'
	. '<li>' . esc_html__( 'Geht die Seite kaputt: Seite mit ?mc_codes=aus in der Adresse öffnen (z. B. /wp-admin/?mc_codes=aus). Dann wird für dich kein eigener Code geladen, und du kannst ihn reparieren.', 'multichannel' ) . '</li>'
	. '<li>' . esc_html__( 'PHP ist hier bewusst nicht möglich.', 'multichannel' ) . '</li></ul>';
$confirm = '<label class="mc-check" style="display:flex;gap:8px;align-items:flex-start;margin:12px 0"><input type="checkbox" name="confirm" value="1" required> <span>' . esc_html__( 'Ich weiß, was ich tue. Fehlerhafter Code kann das Aussehen oder Funktionen der Website stören.', 'multichannel' ) . '</span></label>';
?>
<div class="wrap mc-wrap">
	<header class="mc-head"><h1><?php echo esc_html( $title ); ?></h1><span class="mc-pill"><?php echo esc_html( 'v' . MC_VERSION ); ?></span><?php MC_Help::icon( __( 'Custom Code', 'multichannel' ), $help ); // phpcs:ignore WordPress.Security.EscapeOutput ?></header>
	<?php MC_Actions::show_flash(); ?>
	<h2 class="nav-tab-wrapper"><?php foreach ( $tabs as $tk => $tl ) : ?><a class="nav-tab <?php echo $tk === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=mc-code&tab=' . $tk ) ); ?>"><?php echo esc_html( $tl . ( isset( $code[ $tk ] ) && '' !== trim( $code[ $tk ] ) ? ' •' : '' ) ); ?></a><?php endforeach; ?></h2>

	<?php if ( isset( $parts[ $tab ] ) ) : ?>
		<form method="post" action="<?php echo $post; // phpcs:ignore WordPress.Security.EscapeOutput ?>" class="mc-card">
			<input type="hidden" name="action" value="mc_code_save"><input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>"><?php wp_nonce_field( 'mc_code_save' ); ?>
			<p class="description"><?php echo esc_html( $parts[ $tab ][1] ); ?></p>
			<textarea name="code" id="mc-code" rows="24" spellcheck="false" style="width:100%;font:13px/1.5 ui-monospace,Menlo,Consolas,monospace;tab-size:4;white-space:pre;background:#1d2327;color:#f0f0f1;border-radius:8px;padding:14px"><?php echo esc_textarea( $code[ $tab ] ); ?></textarea>
			<?php echo $confirm; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<p><button class="button button-primary"><?php esc_html_e( 'Speichern', 'multichannel' ); ?></button> <span class="mc-muted"><?php esc_html_e( 'Tab-Taste rückt ein. Strg/Cmd + S speichert.', 'multichannel' ); ?></span></p>
		</form>
		<script>
		// Tab einrücken, Strg+S
		(function(){var t=document.getElementById('mc-code');if(!t){return;}t.addEventListener('keydown',function(e){if(e.key==='Tab'){e.preventDefault();var s=t.selectionStart;t.setRangeText('\t',s,t.selectionEnd,'end');}if((e.metaKey||e.ctrlKey)&&e.key==='s'){e.preventDefault();t.form.requestSubmit();}});})();
		</script>
	<?php elseif ( 'fx' === $tab ) : ?>
		<form method="post" action="<?php echo $post; // phpcs:ignore WordPress.Security.EscapeOutput ?>" class="mc-card mc-form">
			<input type="hidden" name="action" value="mc_code_fx"><?php wp_nonce_field( 'mc_code_fx' ); ?>
			<p class="description mc-wide"><?php esc_html_e( 'Diese Effekte bringt das Plugin selbst mit. Hier schaltest du sie um oder ab, z. B. um im Custom Code etwas Eigenes einzusetzen.', 'multichannel' ); ?></p>
			<label><?php esc_html_e( 'Animation im Startseiten-Hero', 'multichannel' ); ?>
				<select name="hero_anim">
					<?php foreach ( MC_Motion::anims() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( MC_Motion::anim(), $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?>
				</select></label>
			<input type="hidden" name="site_tweaks" value="0"><label style="display:flex;gap:8px;align-items:center"><input type="checkbox" class="mc-switch" name="site_tweaks" value="1" <?php checked( mc_site_tweaks() ); ?>> <?php esc_html_e( 'Website-Anpassungen laden (Divi-Feinschliff, Animationen, Lasche „Ticket kaufen“, Cookie-Optik …)', 'multichannel' ); ?></label>
			<p class="mc-wide"><button class="button button-primary"><?php esc_html_e( 'Speichern', 'multichannel' ); ?></button></p>
		</form>
	<?php elseif ( 'rev' === $tab ) : ?>
		<div class="mc-card">
			<?php $revs = (array) get_option( MC_Custom_Code::REV, array() ); ?>
			<?php if ( ! $revs ) : ?><p><?php esc_html_e( 'Noch keine Revisionen. Sie entstehen beim ersten Speichern.', 'multichannel' ); ?></p><?php endif; ?>
			<?php foreach ( $revs as $i => $r ) : ?>
				<details style="border-top:1px solid #e3e3ea;padding:10px 0"><summary style="cursor:pointer"><strong><?php echo esc_html( wp_date( 'd.m.Y H:i', (int) $r['t'] ) ); ?></strong> · <?php echo esc_html( $r['u'] . ' · ' . $r['why'] ); ?> <span class="mc-muted"><?php echo esc_html( implode( ', ', array_keys( array_filter( (array) $r['c'], fn( $x ) => '' !== trim( (string) $x ) ) ) ) ); ?></span></summary>
					<?php foreach ( (array) $r['c'] as $k => $v ) : ?><?php if ( '' !== trim( (string) $v ) ) : ?><p><strong><?php echo esc_html( $parts[ $k ][0] ?? $k ); ?></strong></p><pre style="max-height:220px;overflow:auto;background:#f6f7f7;padding:10px;border-radius:6px"><?php echo esc_html( (string) $v ); ?></pre><?php endif; ?><?php endforeach; ?>
					<form method="post" action="<?php echo $post; // phpcs:ignore WordPress.Security.EscapeOutput ?>"><input type="hidden" name="action" value="mc_code_restore"><input type="hidden" name="rev" value="<?php echo (int) $i; ?>"><?php wp_nonce_field( 'mc_code_restore' ); ?><?php echo $confirm; // phpcs:ignore WordPress.Security.EscapeOutput ?><button class="button"><?php esc_html_e( 'Diesen Stand wiederherstellen', 'multichannel' ); ?></button></form>
				</details>
			<?php endforeach; ?>
		</div>
	<?php else : ?>
		<div class="mc-card">
			<h3><?php esc_html_e( 'Export', 'multichannel' ); ?></h3>
			<p><?php esc_html_e( 'Lädt den kompletten eigenen Code als Datei herunter (Sicherung oder für eine andere Website).', 'multichannel' ); ?></p>
			<p><a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mc_code_export' ), 'mc_code_export' ) ); ?>"><?php esc_html_e( 'Export herunterladen', 'multichannel' ); ?></a></p>
			<h3><?php esc_html_e( 'Import', 'multichannel' ); ?></h3>
			<form method="post" enctype="multipart/form-data" action="<?php echo $post; // phpcs:ignore WordPress.Security.EscapeOutput ?>"><input type="hidden" name="action" value="mc_code_import"><?php wp_nonce_field( 'mc_code_import' ); ?>
				<input type="file" name="file" accept=".json,application/json" required>
				<?php echo $confirm; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<button class="button"><?php esc_html_e( 'Export einspielen', 'multichannel' ); ?></button>
			</form>
		</div>
	<?php endif; ?>
</div>
