<?php
// Tabelle Profile (Teil von profiles.php) - Vars $profiles $kinds $post, $pane (profiles|approve|nolink) $list
defined( 'ABSPATH' ) || exit;
$pane = $pane ?? 'profiles';
$list = $list ?? $profiles;
$empty_txt = array(
	'profiles' => __( 'Noch hat niemand ein Profil angelegt.', 'multichannel' ),
	'approve'  => __( 'Nichts zu prüfen. Alle gespeicherten Profile sind schon freigegeben.', 'multichannel' ),
	'nolink'   => __( 'Alle Profile sind mit einem Konto verknüpft.', 'multichannel' ),
);
?>
	<section class="mc-card mc-pf-pane" data-pane="<?php echo esc_attr( $pane ); ?>"<?php echo 'profiles' === $pane ? '' : ' hidden'; ?>>
		<?php if ( empty( $list ) ) : ?><p class="mc-muted"><?php echo esc_html( $empty_txt[ $pane ] ); ?></p><?php else : ?>
		<table class="widefat striped mc-pf-tbl"><thead><tr>
			<th data-sort="0"><?php esc_html_e( 'Name', 'multichannel' ); ?></th><th data-sort="1"><?php esc_html_e( 'Art', 'multichannel' ); ?></th><th data-sort="2"><?php echo esc_html( $is_spk ? __( 'Kontakt / Konto-E-Mail', 'multichannel' ) : __( 'Konto-E-Mail', 'multichannel' ) ); ?></th><th data-sort="3"><?php esc_html_e( 'Vortrag', 'multichannel' ); ?></th><th data-sort="4"><?php esc_html_e( 'Status', 'multichannel' ); ?></th><th></th></tr></thead><tbody>
		<?php
		$mark = isset( $_GET['pruefen'] ) ? absint( $_GET['pruefen'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$wait_ids = array_map( 'intval', array_column( MC_Profile_Notify::waiting_profiles(), 'id' ) );
		foreach ( $list as $p ) :
			$page = MC_Profiles::SPEAKER === $p['kind'] || 'profile' === $p['mode'];
			$u    = (int) $p['user_id'] ? get_userdata( (int) $p['user_id'] ) : null;
			$mail = $u ? (string) $u->user_email : '';
			$contact = MC_Profiles::SPEAKER === $p['kind'] ? (string) ( $contacts[ (int) $p['id'] ] ?? '' ) : '';
			$st   = empty( $p['published'] ) ? 'draft' : ( ! empty( $p['visible'] ) ? 'published' : 'hidden' );
			$lbl  = array( 'draft' => __( 'Entwurf', 'multichannel' ), 'published' => __( 'veröffentlicht', 'multichannel' ), 'hidden' => __( 'ausgeblendet', 'multichannel' ) );
			$talk = trim( $p['talk_title'] . ' ' . $p['talk_stage'] . ' ' . $p['talk_time'] );
			?>
			<tr <?php echo 'profiles' === $pane ? 'id="mc-pf-' . (int) $p['id'] . '"' : ''; ?> <?php echo $mark === (int) $p['id'] || in_array( (int) $p['id'], $wait_ids, true ) ? 'class="mc-pf-mark"' : ''; ?> data-kind="<?php echo esc_attr( $p['kind'] ); ?>" data-status="<?php echo esc_attr( $st ); ?>" data-q="<?php echo esc_attr( mb_strtolower( $p['name'] . ' ' . $p['company'] . ' ' . $mail . ' ' . $contact . ' ' . $talk ) ); ?>">
				<td data-v="<?php echo esc_attr( mb_strtolower( $p['name'] ) ); ?>"><strong><?php echo esc_html( $p['name'] ); ?></strong><?php echo '' !== $p['company'] && $p['company'] !== $p['name'] ? '<br><small>' . esc_html( $p['company'] ) . '</small>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<br><small><?php echo $page ? '<a href="' . esc_url( MC_Profiles::url( $p ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Profilseite ansehen', 'multichannel' ) . '</a>' : esc_html__( 'nur Link zur Website', 'multichannel' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></small></td>
				<td><?php echo esc_html( $kinds[ $p['kind'] ] ?? '' ); ?></td>
				<td data-v="<?php echo esc_attr( mb_strtolower( '' !== $contact ? $contact : $mail ) ); ?>"><?php if ( '' !== $contact ) : ?><small><?php esc_html_e( 'Kontakt (intern)', 'multichannel' ); ?></small><br><?php echo esc_html( $contact ); ?><?php if ( '' !== $mail ) : ?><br><small><?php esc_html_e( 'Konto', 'multichannel' ); ?></small><br><?php endif; ?><?php endif; ?><?php echo esc_html( $mail ); ?></td>
				<td data-v="<?php echo esc_attr( mb_strtolower( $talk ) ); ?>"><?php echo '' !== $p['talk_title'] ? '<strong>' . esc_html( $p['talk_title'] ) . '</strong><br>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?><small><?php echo esc_html( trim( $p['talk_stage'] . ( '' !== $p['talk_stage'] && '' !== $p['talk_time'] ? ' · ' : '' ) . $p['talk_time'] ) ); ?></small></td>
				<td data-v="<?php echo esc_attr( $st ); ?>"><span class="mc-badge is-<?php echo esc_attr( $st ); ?>"><?php echo esc_html( $lbl[ $st ] ); ?></span><?php echo in_array( (int) $p['id'], $wait_ids, true ) ? '<br><small><strong>' . esc_html__( 'wartet auf deine Freigabe', 'multichannel' ) . '</strong></small>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php $chg = MC_Profiles::pending_changes( $p ); if ( MC_Profiles::has_pending( $p ) ) : ?><br><small><?php echo esc_html( __( 'Geändert:', 'multichannel' ) . ' ' . ( $chg ? implode( ', ', $chg ) : __( 'Kleinigkeiten', 'multichannel' ) ) ); ?>. <?php esc_html_e( 'Online ist noch die alte Version.', 'multichannel' ); ?></small><?php endif; ?></td>
				<td style="white-space:nowrap">
					<?php if ( 'approve' === $pane ) : // Freigabe: Vorschau + Bearbeiten + Veröffentlichen ?>
					<?php if ( $page ) : // Vorschau vorm Veröffentlichen, damit Micha das Profil prüfen kann ?><a class="button" target="_blank" rel="noopener" href="<?php echo esc_url( MC_Profiles::url( $p ) ); ?>"><?php esc_html_e( 'Vorschau', 'multichannel' ); ?></a><?php endif; ?>
					<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . ( MC_Profiles::SPEAKER === $p['kind'] ? 'mc-profile' : 'mc-profile-ex' ) . '&edit=' . (int) $p['id'] ) ); ?>"><?php esc_html_e( 'Bearbeiten', 'multichannel' ); ?></a>
					<?php if ( MC_Profiles::has_pending( $p ) && ! empty( $p['published'] ) ) : ?>
					<form method="post" action="<?php echo esc_url( $post ); ?>" style="display:inline"><input type="hidden" name="action" value="mc_inv_approve"><input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>"><?php wp_nonce_field( 'mc_inv_approve' ); ?><button class="button button-primary"><?php esc_html_e( 'Veröffentlichen', 'multichannel' ); ?></button></form>
					<?php else : ?>
					<form method="post" action="<?php echo esc_url( $post ); ?>" style="display:inline"><input type="hidden" name="action" value="mc_inv_publish"><input type="hidden" name="kind" value="<?php echo esc_attr( $p['kind'] ); ?>"><input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>"><?php wp_nonce_field( 'mc_inv_publish' ); ?><button class="button button-primary"><?php esc_html_e( 'Veröffentlichen', 'multichannel' ); ?></button></form>
					<?php endif; ?>
					<?php elseif ( 'nolink' === $pane ) : // Verknüpfung fehlt: Einladen oder Verknüpfen ?>
					<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . ( MC_Profiles::SPEAKER === $p['kind'] ? 'mc-profile' : 'mc-profile-ex' ) . '&edit=' . (int) $p['id'] ) ); ?>"><?php esc_html_e( 'Bearbeiten', 'multichannel' ); ?></a>
					<?php if ( (int) $p['speaker_id'] || (int) $p['partner_id'] ) : ?><button type="button" class="button mc-inv-row" data-link="<?php echo (int) ( MC_Profiles::SPEAKER === $p['kind'] ? $p['speaker_id'] : $p['partner_id'] ); ?>" data-name="<?php echo esc_attr( $p['name'] ); ?>"><?php esc_html_e( 'Einladen', 'multichannel' ); ?></button><?php endif; ?>
					<button type="button" class="button mc-link-open" data-kind="<?php echo esc_attr( $p['kind'] ); ?>" data-pid="<?php echo (int) $p['id']; ?>" data-pname="<?php echo esc_attr( $p['name'] ); ?>" style="background:#D9076D;border-color:#D9076D;color:#fff"><?php esc_html_e( 'Verknüpfen', 'multichannel' ); ?></button>
					<?php else : ?>
					<?php if ( $page ) : // Vorschau in neuem Tab, Entwürfe sieht man als Admin ?><a class="button" target="_blank" rel="noopener" href="<?php echo esc_url( MC_Profiles::url( $p ) ); ?>"><?php esc_html_e( 'Vorschau', 'multichannel' ); ?></a><?php endif; ?>
					<?php if ( true ) : ?><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . ( MC_Profiles::SPEAKER === $p['kind'] ? 'mc-profile' : 'mc-profile-ex' ) . '&edit=' . (int) $p['id'] ) ); ?>"><?php esc_html_e( 'Bearbeiten', 'multichannel' ); ?></a><?php endif; ?>
					<?php if ( 0 === (int) $p['user_id'] && ( (int) $p['speaker_id'] || (int) $p['partner_id'] ) ) : ?><button type="button" class="button mc-inv-row" data-link="<?php echo (int) ( MC_Profiles::SPEAKER === $p['kind'] ? $p['speaker_id'] : $p['partner_id'] ); ?>" data-name="<?php echo esc_attr( $p['name'] ); ?>"><?php esc_html_e( 'Einladen', 'multichannel' ); ?></button><?php endif; ?>
					<?php if ( MC_Profiles::has_pending( $p ) && ! empty( $p['published'] ) ) : ?>
					<form method="post" action="<?php echo esc_url( $post ); ?>" style="display:inline"><input type="hidden" name="action" value="mc_inv_approve"><input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>"><?php wp_nonce_field( 'mc_inv_approve' ); ?><button class="button button-primary"><?php esc_html_e( 'Änderung freigeben', 'multichannel' ); ?></button></form>
					<form method="post" action="<?php echo esc_url( $post ); ?>" style="display:inline"><input type="hidden" name="action" value="mc_inv_discard"><input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>"><?php wp_nonce_field( 'mc_inv_discard' ); ?><button class="button"><?php esc_html_e( 'Verwerfen', 'multichannel' ); ?></button></form>
					<?php endif; ?>
					<form method="post" action="<?php echo esc_url( $post ); ?>" style="display:inline"><input type="hidden" name="action" value="mc_inv_publish"><input type="hidden" name="kind" value="<?php echo esc_attr( $p['kind'] ); ?>"><input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>"><?php wp_nonce_field( 'mc_inv_publish' ); ?><button class="button <?php echo empty( $p['published'] ) ? 'button-primary' : ''; ?>"><?php echo empty( $p['published'] ) ? esc_html__( 'Veröffentlichen', 'multichannel' ) : esc_html__( 'Zurück auf Entwurf', 'multichannel' ); ?></button></form>
					<form method="post" action="<?php echo esc_url( $post ); ?>" style="display:inline"><input type="hidden" name="action" value="mc_inv_toggle"><input type="hidden" name="kind" value="<?php echo esc_attr( $p['kind'] ); ?>"><input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>"><?php wp_nonce_field( 'mc_inv_toggle' ); ?><button class="button"><?php echo ! empty( $p['visible'] ) ? esc_html__( 'Ausblenden', 'multichannel' ) : esc_html__( 'Einblenden', 'multichannel' ); ?></button></form>
					<form method="post" action="<?php echo esc_url( $post ); ?>" style="display:inline" onsubmit="return confirm('Wirklich löschen? Das geht nicht rückgängig.')"><input type="hidden" name="action" value="mc_inv_delete"><input type="hidden" name="kind" value="<?php echo esc_attr( $p['kind'] ); ?>"><input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>"><input type="hidden" name="with_user" value="1"><?php wp_nonce_field( 'mc_inv_delete' ); ?><button class="button-link-delete"><?php esc_html_e( 'Löschen', 'multichannel' ); ?></button></form>
				</td>
					<?php endif; ?>
			</tr>
		<?php endforeach; ?></tbody></table>
		<p class="mc-muted mc-pf-none" hidden><?php esc_html_e( 'Keine Treffer.', 'multichannel' ); ?></p><?php endif; ?>
	</section>
