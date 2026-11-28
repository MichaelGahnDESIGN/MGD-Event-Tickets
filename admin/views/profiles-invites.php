<?php
// Tabelle Einladungen (Teil von profiles.php) - Vars $invites $kinds $post $stat
defined( 'ABSPATH' ) || exit;
?>
	<section class="mc-card mc-pf-pane" data-pane="invites" hidden>
		<?php if ( empty( $invites ) ) : ?><p class="mc-muted"><?php esc_html_e( 'Noch keine Einladungen. Oben auf „Einladen“ klicken.', 'multichannel' ); ?></p><?php else : ?>
		<table class="widefat striped mc-pf-tbl"><thead><tr>
			<th data-sort="0"><?php esc_html_e( 'Wer', 'multichannel' ); ?></th><th data-sort="1"><?php esc_html_e( 'Art', 'multichannel' ); ?></th><th data-sort="2"><?php esc_html_e( 'E-Mail', 'multichannel' ); ?></th><th data-sort="3"><?php esc_html_e( 'Erstellt', 'multichannel' ); ?></th><th data-sort="4"><?php esc_html_e( 'Link', 'multichannel' ); ?></th><th></th></tr></thead><tbody>
		<?php foreach ( $invites as $r ) : $s = MC_Invites::status( $r ); $who = '' !== MC_Invites::target_name( $r ) ? MC_Invites::target_name( $r ) : (string) $r['email']; ?>
			<tr data-kind="<?php echo esc_attr( $r['kind'] ); ?>" data-status="<?php echo esc_attr( $s ); ?>" data-q="<?php echo esc_attr( mb_strtolower( $who . ' ' . $r['email'] ) ); ?>">
				<td data-v="<?php echo esc_attr( mb_strtolower( $who ) ); ?>"><strong><?php echo esc_html( $who ); ?></strong></td>
				<td><?php echo esc_html( $kinds[ $r['kind'] ] ?? '' ); ?></td>
				<td><?php echo esc_html( (string) $r['email'] ); ?></td>
				<td data-v="<?php echo esc_attr( (string) $r['created_at'] ); ?>"><?php echo esc_html( mysql2date( 'd.m.Y', (string) $r['created_at'] ) ); ?></td>
				<td data-v="<?php echo esc_attr( $s ); ?>">
					<?php if ( 'used' === $s ) : ?><span class="mc-badge is-ok"><?php esc_html_e( 'benutzt', 'multichannel' ); ?></span>
					<?php else : ?>
						<form method="post" action="<?php echo esc_url( $post ); ?>"><input type="hidden" name="action" value="mc_inv_switch"><input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>"><?php wp_nonce_field( 'mc_inv_switch' ); ?>
							<label class="mc-sw"><input type="checkbox" <?php checked( 'open' === $s ); ?> onchange="this.form.submit()" aria-label="<?php esc_attr_e( 'Link aktiv', 'multichannel' ); ?>"><span></span><em><?php echo esc_html( $stat[ $s ] ); ?></em></label></form>
					<?php endif; ?>
				</td>
				<td style="white-space:nowrap">
					<?php if ( 'open' === $s ) : ?>
						<button type="button" class="button mc-copy" data-link="<?php echo esc_attr( MC_Invites::link( $r ) ); ?>"><?php esc_html_e( 'Link kopieren', 'multichannel' ); ?></button>
						<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=mc-profile&neu=' . (int) $r['id'] ) ); ?>"><?php esc_html_e( 'Per E-Mail senden', 'multichannel' ); ?></a>
					<?php endif; ?>
					<form method="post" action="<?php echo esc_url( $post ); ?>" style="display:inline" onsubmit="return confirm('Link wirklich löschen?')"><input type="hidden" name="action" value="mc_inv_revoke"><input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>"><?php wp_nonce_field( 'mc_inv_revoke' ); ?><button class="button-link-delete"><?php esc_html_e( 'Löschen', 'multichannel' ); ?></button></form>
				</td>
			</tr>
		<?php endforeach; ?></tbody></table>
		<p class="mc-muted mc-pf-none" hidden><?php esc_html_e( 'Keine Treffer.', 'multichannel' ); ?></p><?php endif; ?>
	</section>
