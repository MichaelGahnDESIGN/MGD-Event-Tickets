<?php
// Rollen & Rechte (nur Admins)
defined( 'ABSPATH' ) || exit;

$post   = admin_url( 'admin-post.php' );
$roles  = MC_Roles_Admin::roles();
$groups = MC_Roles_Admin::groups();
$custom = (array) get_option( MC_Roles_Admin::CUSTOM, array() );
$count  = count_users()['avail_roles'];
$help   = '<p>' . esc_html( str_replace( 'Multichannel', mc_brand(), __( 'Hier stellst du ein, was jede Rolle im Bereich „Multichannel“ darf. Haken = erlaubt. Admins dürfen immer alles. Welche Rolle ein Konto hat, stellst du unter Benutzer beim jeweiligen Konto ein.', 'multichannel' ) ) ) . '</p>';
?>
<div class="wrap mc-wrap">
	<header class="mc-head"><h1><?php echo esc_html( $title ); ?></h1><span class="mc-pill"><?php echo esc_html( 'v' . MC_VERSION ); ?></span><?php MC_Help::icon( $title, $help ); // phpcs:ignore WordPress.Security.EscapeOutput ?></header>
	<?php MC_Actions::show_flash(); ?>

	<section class="mc-card">
		<h2><?php esc_html_e( 'Wer darf was?', 'multichannel' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Haken setzen = die Rolle darf das. Admins dürfen immer alles (nicht änderbar). Neue Konten bekommen die Rolle unter Benutzer → Konto bearbeiten.', 'multichannel' ); ?></p>
		<form method="post" action="<?php echo esc_url( $post ); ?>">
			<input type="hidden" name="action" value="mc_roles_save"><?php wp_nonce_field( 'mc_roles_save' ); ?>
			<div class="mc-pc-wrap"><table class="mc-pc-tbl mc-rl-tbl"><thead><tr>
				<th><?php esc_html_e( 'Recht', 'multichannel' ); ?></th>
				<th><?php esc_html_e( 'Admin', 'multichannel' ); ?><br><small><?php echo (int) ( $count['administrator'] ?? 0 ); ?> <?php esc_html_e( 'Konten', 'multichannel' ); ?></small></th>
				<?php foreach ( $roles as $slug => $label ) : ?><th><?php echo esc_html( $label ); ?><br><small><?php echo (int) ( $count[ $slug ] ?? 0 ); ?> <?php esc_html_e( 'Konten', 'multichannel' ); ?></small></th><?php endforeach; ?>
			</tr></thead><tbody>
			<?php foreach ( $groups as $gk => $g ) : ?>
				<tr>
					<td><?php echo esc_html( $g[0] ); ?></td>
					<td><input type="checkbox" checked disabled title="<?php esc_attr_e( 'Admins dürfen immer alles', 'multichannel' ); ?>"></td>
					<?php foreach ( $roles as $slug => $label ) : ?>
						<td><input type="checkbox" name="c[<?php echo esc_attr( $slug ); ?>][<?php echo esc_attr( $gk ); ?>]" value="1" <?php checked( MC_Roles_Admin::has( $slug, $gk ) ); ?>></td>
					<?php endforeach; ?>
				</tr>
			<?php endforeach; ?>
			</tbody></table></div>
			<p><button class="button button-primary"><?php esc_html_e( 'Rechte speichern', 'multichannel' ); ?></button></p>
		</form>
		<p class="description"><?php esc_html_e( 'Der Scanner (Check-in) funktioniert für Admins, Redakteure und die Verwalter-Rolle, wenn dort „Scanner und Check-in benutzen“ angehakt ist.', 'multichannel' ); ?></p>
	</section>

	<section class="mc-card">
		<h2><?php esc_html_e( 'Neue Rolle anlegen', 'multichannel' ); ?></h2>
		<form method="post" action="<?php echo esc_url( $post ); ?>" class="mc-rl-new">
			<input type="hidden" name="action" value="mc_roles_new"><?php wp_nonce_field( 'mc_roles_new' ); ?>
			<p><label><?php esc_html_e( 'Name der Rolle', 'multichannel' ); ?> <input type="text" name="name" class="regular-text" maxlength="40" required placeholder="<?php esc_attr_e( 'z. B. Einlass-Team', 'multichannel' ); ?>"></label>
				<label><?php esc_html_e( 'Rechte kopieren von', 'multichannel' ); ?> <select name="from"><option value=""><?php esc_html_e( '– keine (leer starten) –', 'multichannel' ); ?></option>
				<?php foreach ( $roles as $slug => $label ) : ?><option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
				<button class="button"><?php esc_html_e( 'Rolle anlegen', 'multichannel' ); ?></button></p>
		</form>
		<?php if ( $custom ) : ?>
			<h3><?php esc_html_e( 'Eigene Rollen', 'multichannel' ); ?></h3>
			<ul class="mc-rl-custom">
			<?php foreach ( $custom as $slug => $label ) : ?>
				<li><?php echo esc_html( $label ); ?> <small>(<?php echo (int) ( $count[ $slug ] ?? 0 ); ?> <?php esc_html_e( 'Konten', 'multichannel' ); ?>)</small>
					<form method="post" action="<?php echo esc_url( $post ); ?>" style="display:inline" onsubmit="return confirm('<?php echo esc_js( __( 'Rolle wirklich löschen?', 'multichannel' ) ); ?>');"><input type="hidden" name="action" value="mc_roles_del"><input type="hidden" name="role" value="<?php echo esc_attr( $slug ); ?>"><?php wp_nonce_field( 'mc_roles_del' ); ?><button class="button-link-delete"><?php esc_html_e( 'Löschen', 'multichannel' ); ?></button></form></li>
			<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>

	<section class="mc-card">
		<h2><?php esc_html_e( 'Speaker und Aussteller', 'multichannel' ); ?></h2>
		<p><?php esc_html_e( 'Die Rollen „Speaker“ und „Aussteller“ sind reine Konto-Rollen. Wer sie hat, kann sich anmelden und unter „Mein Profil“ nur das eigene Profil ändern. Sie sehen im Backend nichts und bekommen hier keine Rechte. Das Zuweisen der Konten zu Profilen machst du bei Speaker bzw. Aussteller-Profile unter „Login-Konto“.', 'multichannel' ); ?></p>
		<p><?php echo esc_html( sprintf( /* translators: 1: Anzahl Speaker, 2: Anzahl Aussteller */ __( 'Aktuell: %1$d Speaker-Konten, %2$d Aussteller-Konten.', 'multichannel' ), (int) ( $count['mc_speaker'] ?? 0 ), (int) ( $count['mc_exhibitor'] ?? 0 ) ) ); ?></p>
		<form method="post" action="<?php echo esc_url( $post ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Verwalter, Rabatt-Codes und Redakteur auf Standard zurücksetzen? Eigene Rollen bleiben.', 'multichannel' ) ); ?>');"><input type="hidden" name="action" value="mc_roles_reset"><?php wp_nonce_field( 'mc_roles_reset' ); ?>
			<p><button class="button"><?php esc_html_e( 'Alle Rechte auf Standard zurücksetzen', 'multichannel' ); ?></button></p></form>
	</section>
</div>
<style>.mc-rl-tbl td,.mc-rl-tbl th{text-align:center}.mc-rl-tbl td:first-child,.mc-rl-tbl th:first-child{text-align:left;white-space:normal;min-width:240px}.mc-rl-new label{margin-right:12px}.mc-rl-custom{list-style:disc;margin-left:20px}</style>
