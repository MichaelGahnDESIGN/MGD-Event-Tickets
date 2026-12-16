<?php
// Rabatt-Codes (WC-Gutscheine) - Liste, Link, Versand
defined( 'ABSPATH' ) || exit;

$base = admin_url( 'admin.php?page=mc-rabatt' );
$post = admin_url( 'admin-post.php' );
$edit = isset( $_GET['edit'] ) ? sanitize_text_field( wp_unslash( $_GET['edit'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$send = isset( $_GET['send'] ) ? absint( $_GET['send'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
?>
<div class="wrap mc-wrap">
	<header class="mc-head"><h1><?php echo esc_html( $title ); ?></h1><span class="mc-pill"><?php echo esc_html( 'v' . MC_VERSION ); ?></span></header>
	<?php MC_Actions::show_flash(); ?>

<?php if ( $send ) : ?>
	<?php
	$c   = MC_Coupons::get( $send );
	$tpl = MC_Coupons::default_mail();
	?>
	<?php if ( $c ) : ?>
	<section class="mc-card">
		<h2><?php echo esc_html( sprintf( /* translators: %s: Code */ __( 'Code %s versenden', 'multichannel' ), $c['code'] ) ); ?></h2>
		<p><?php esc_html_e( 'Rabatt-Link:', 'multichannel' ); ?> <code><?php echo esc_html( MC_Coupons::link( $c['code'] ) ); ?></code></p>
		<form method="post" action="<?php echo esc_url( $post ); ?>" class="mc-form">
			<input type="hidden" name="action" value="mc_cp_send"><input type="hidden" name="id" value="<?php echo esc_attr( $send ); ?>"><?php wp_nonce_field( 'mc_cp_send' ); ?>
			<label class="mc-wide"><?php esc_html_e( 'Empfänger (E-Mail-Adressen, durch Zeilenumbruch oder Komma getrennt, höchstens 100)', 'multichannel' ); ?><textarea name="to" rows="4" required></textarea></label>
			<label class="mc-wide"><?php esc_html_e( 'Betreff', 'multichannel' ); ?><input type="text" name="subject" value="<?php echo esc_attr( $tpl['subject'] ); ?>"></label>
			<label class="mc-wide"><?php esc_html_e( 'Text (Platzhalter: {code} {link} {rabatt} {gueltig} {event} {absender})', 'multichannel' ); ?><textarea name="body" rows="9"><?php echo esc_textarea( $tpl['body'] ); ?></textarea></label>
			<label class="mc-check mc-wide"><input type="checkbox" name="unique" value="1"> <?php esc_html_e( 'Für jeden Empfänger einen eigenen Einmal-Code erzeugen (Code-ABC12, nur für diese E-Mail, einmal nutzbar)', 'multichannel' ); ?></label>
			<label class="mc-check mc-wide"><input type="checkbox" name="restrict" value="1"> <?php esc_html_e( 'Oder: Code nur für diese Empfänger gültig machen (ohne Einmal-Code)', 'multichannel' ); ?></label>
			<p class="mc-wide"><button class="button button-primary"><?php esc_html_e( 'Jetzt senden', 'multichannel' ); ?></button> <a class="button" href="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'Abbrechen', 'multichannel' ); ?></a></p>
		</form>
		<p class="mc-muted"><?php esc_html_e( 'Jede E-Mail geht einzeln an eine Person (niemand sieht die anderen). Im Protokoll steht nur eine gekürzte Adresse.', 'multichannel' ); ?></p>
	</section>
	<?php endif; ?>

<?php elseif ( '' !== $edit ) : ?>
	<?php
	$id  = ( 'new' === $edit ) ? 0 : absint( $edit );
	$row = $id ? MC_Coupons::get( $id ) : null;
	$r   = wp_parse_args( $row, array( 'code' => MC_Coupons::random_code(), 'kind' => 'percent', 'amount' => 10, 'expires' => '', 'expires_time' => '', 'from' => '', 'from_time' => '', 'limit' => 0, 'limit_u' => 0, 'products' => MC_Tickets::product_ids(), 'emails' => array(), 'note' => '', 'status' => 'publish' ) );
	?>
	<section class="mc-card">
		<h2><?php echo $id ? esc_html__( 'Rabatt-Code bearbeiten', 'multichannel' ) : esc_html__( 'Neuer Rabatt-Code', 'multichannel' ); ?></h2>
		<form method="post" action="<?php echo esc_url( $post ); ?>" class="mc-form">
			<input type="hidden" name="action" value="mc_cp_save"><input type="hidden" name="id" value="<?php echo esc_attr( $id ); ?>"><?php wp_nonce_field( 'mc_cp_save' ); ?>
			<label><?php esc_html_e( 'Code', 'multichannel' ); ?><input type="text" name="code" value="<?php echo esc_attr( $r['code'] ); ?>" required></label>
			<label><?php esc_html_e( 'Art', 'multichannel' ); ?><select name="kind"><?php foreach ( MC_Coupons::kinds() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $r['kind'], $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></label>
			<label><?php esc_html_e( 'Wert (Prozent 1 bis 100 oder Euro)', 'multichannel' ); ?><input type="text" name="amount" value="<?php echo esc_attr( $r['amount'] ); ?>" inputmode="decimal"></label>
			<label><?php esc_html_e( 'Gültig ab (leer = sofort)', 'multichannel' ); ?><input type="date" name="from" value="<?php echo esc_attr( $r['from'] ); ?>"></label>
			<label><?php esc_html_e( 'Uhrzeit ab (optional, leer = 00:00)', 'multichannel' ); ?><input type="time" name="from_time" value="<?php echo esc_attr( $r['from_time'] ); ?>"></label>
			<label><?php esc_html_e( 'Gültig bis (leer = unbefristet)', 'multichannel' ); ?><input type="date" name="expires" value="<?php echo esc_attr( $r['expires'] ); ?>"></label>
			<label><?php esc_html_e( 'Uhrzeit bis (optional, leer = bis Tagesende 23:59)', 'multichannel' ); ?><input type="time" name="expires_time" value="<?php echo esc_attr( $r['expires_time'] ); ?>"></label>
			<label><?php esc_html_e( 'Höchstens so oft nutzbar (0 = unbegrenzt)', 'multichannel' ); ?><input type="number" min="0" name="limit" value="<?php echo esc_attr( (int) $r['limit'] ); ?>"></label>
			<label><?php esc_html_e( 'Höchstens so oft je Person (0 = unbegrenzt)', 'multichannel' ); ?><input type="number" min="0" name="limit_u" value="<?php echo esc_attr( (int) $r['limit_u'] ); ?>"></label>
			<label class="mc-wide"><?php esc_html_e( 'Nur für diese E-Mail-Adressen (leer = für alle)', 'multichannel' ); ?><textarea name="emails" rows="2"><?php echo esc_textarea( implode( ', ', $r['emails'] ) ); ?></textarea></label>
			<label><?php esc_html_e( 'Notiz (z. B. für wen)', 'multichannel' ); ?><input type="text" name="note" value="<?php echo esc_attr( $r['note'] ); ?>"></label>
			<label><?php esc_html_e( 'Status', 'multichannel' ); ?><select name="status"><option value="publish" <?php selected( $r['status'], 'publish' ); ?>><?php esc_html_e( 'Aktiv', 'multichannel' ); ?></option><option value="draft" <?php selected( $r['status'], 'draft' ); ?>><?php esc_html_e( 'Pausiert (Entwurf)', 'multichannel' ); ?></option></select></label>
			<div class="mc-wide"><strong><?php esc_html_e( 'Gilt für diese Tickets (nichts angekreuzt = alle Produkte)', 'multichannel' ); ?></strong>
				<div class="mc-checklist mc-checklist-col">
					<?php foreach ( MC_Tickets::product_ids() as $pid ) : ?><label class="mc-check"><input type="checkbox" name="products[]" value="<?php echo esc_attr( $pid ); ?>" <?php checked( in_array( $pid, $r['products'], true ) ); ?>> <?php echo esc_html( get_the_title( $pid ) ); ?></label><?php endforeach; ?>
				</div></div>
			<p class="mc-wide"><button class="button button-primary"><?php esc_html_e( 'Speichern', 'multichannel' ); ?></button> <a class="button" href="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'Abbrechen', 'multichannel' ); ?></a></p>
		</form>
	</section>

<?php else : ?>
	<?php
	$rows = MC_Coupons::all();
	$c_q  = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$c_s  = isset( $_GET['cstatus'] ) ? sanitize_key( wp_unslash( $_GET['cstatus'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	// Sortierung: new = neueste zuerst, old = älteste, az / za nach Code (Standard: neueste zuerst)
	$sorts  = array( 'new' => __( 'Neueste zuerst', 'multichannel' ), 'old' => __( 'Älteste zuerst', 'multichannel' ), 'az' => __( 'A–Z', 'multichannel' ), 'za' => __( 'Z–A', 'multichannel' ) );
	// zuletzt gewählte Sortierung merkt sich das Backend pro Nutzer (Standard: neueste zuerst)
	$c_sort = isset( $_GET['sort'] ) ? sanitize_key( wp_unslash( $_GET['sort'] ) ) : (string) get_user_meta( get_current_user_id(), 'mc_cp_sort', true ); // phpcs:ignore WordPress.Security.NonceVerification
	$c_sort = isset( $sorts[ $c_sort ] ) ? $c_sort : 'new';
	if ( isset( $_GET['sort'] ) && get_user_meta( get_current_user_id(), 'mc_cp_sort', true ) !== $c_sort ) { // phpcs:ignore WordPress.Security.NonceVerification
		update_user_meta( get_current_user_id(), 'mc_cp_sort', $c_sort );
	}
	$rows = array_values(
		array_filter(
			$rows,
			static function ( $c ) use ( $c_q, $c_s ) {
				$expired = $c['expires_ts'] && $c['expires_ts'] < time();
				$used_up = $c['limit'] && $c['used'] >= $c['limit'];
				return ( '' === $c_q || false !== stripos( $c['code'] . ' ' . $c['note'], $c_q ) )
					&& ( '' === $c_s
						|| ( 'active' === $c_s && 'publish' === $c['status'] && ! $expired && ! $used_up )
						|| ( 'paused' === $c_s && 'publish' !== $c['status'] )
						|| ( 'expired' === $c_s && $expired )
						|| ( 'used' === $c_s && $c['used'] > 0 ) );
			}
		)
	);
	usort(
		$rows,
		static function ( $a, $b ) use ( $c_sort ) {
			switch ( $c_sort ) {
				case 'new':
					return $b['id'] <=> $a['id'];
				case 'old':
					return $a['id'] <=> $b['id'];
				case 'za':
					return strcasecmp( $b['code'], $a['code'] );
				default:
					return strcasecmp( $a['code'], $b['code'] );
			}
		}
	);
	?>
	<section class="mc-card">
		<div class="mc-row"><h2><?php echo esc_html( sprintf( /* translators: %d: Anzahl */ __( 'Rabatt-Codes (%d)', 'multichannel' ), count( $rows ) ) ); ?></h2>
			<div class="mc-actions mc-actions-row">
				<details class="mc-sort"><summary class="button" title="<?php esc_attr_e( 'Sortieren', 'multichannel' ); ?>" aria-label="<?php esc_attr_e( 'Sortieren', 'multichannel' ); ?>"><span class="dashicons dashicons-sort" aria-hidden="true"></span></summary>
					<ul><?php foreach ( $sorts as $k => $l ) : ?><li><a href="<?php echo esc_url( add_query_arg( array( 'sort' => $k, 'q' => $c_q ? $c_q : false, 'cstatus' => $c_s ? $c_s : false ), $base ) ); ?>" <?php echo $k === $c_sort ? 'class="is-on" aria-current="true"' : ''; ?>><?php echo esc_html( $l ); ?></a></li><?php endforeach; ?></ul></details>
				<a class="button button-primary" href="<?php echo esc_url( add_query_arg( 'edit', 'new', $base ) ); ?>"><?php esc_html_e( 'Neuer Code', 'multichannel' ); ?></a>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( $post . '?action=mc_cp_csv', 'mc_cp_csv' ) ); ?>"><?php esc_html_e( 'Als CSV', 'multichannel' ); ?></a></div></div>
		<form method="get" class="mc-filter"><input type="hidden" name="page" value="mc-rabatt"><input type="hidden" name="sort" value="<?php echo esc_attr( $c_sort ); ?>">
			<input type="search" name="q" value="<?php echo esc_attr( $c_q ); ?>" placeholder="<?php esc_attr_e( 'Code oder Notiz', 'multichannel' ); ?>">
			<select name="cstatus"><option value=""><?php esc_html_e( 'Alle Codes', 'multichannel' ); ?></option><?php foreach ( array( 'active' => __( 'aktiv', 'multichannel' ), 'paused' => __( 'pausiert', 'multichannel' ), 'expired' => __( 'abgelaufen', 'multichannel' ), 'used' => __( 'schon benutzt', 'multichannel' ) ) as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $c_s, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
			<button class="button"><?php esc_html_e( 'Filtern', 'multichannel' ); ?></button>
			<?php if ( $c_q || $c_s ) : ?><a href="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'zurücksetzen', 'multichannel' ); ?></a><?php endif; ?>
			<?php
			MC_Help::icon(
				__( 'Hilfe: Rabatt-Codes', 'multichannel' ),
				'<p>' . esc_html__( 'Das sind die Rabatt-Codes aus WooCommerce. Der Rabatt-Link legt den Code automatisch in den Warenkorb, sobald ein Ticket drin liegt.', 'multichannel' ) . '</p><p>' . esc_html__( 'Löschen legt den Code in den WooCommerce-Papierkorb. Sammelaktionen (pausieren, aktivieren, Papierkorb) kannst du eine Stunde lang rückgängig machen.', 'multichannel' ) . '</p>'
			);
			?>
		</form>
		<?php if ( empty( $rows ) ) : ?><p class="mc-muted"><?php esc_html_e( 'Keine Codes gefunden.', 'multichannel' ); ?></p><?php else : ?>
		<?php MC_Bulk::bar( 'coupon', array( 'pause' => __( 'Pausieren', 'multichannel' ), 'on' => __( 'Wieder aktivieren', 'multichannel' ), 'del' => __( 'In den Papierkorb legen', 'multichannel' ) ) ); ?>
		<div class="mc-table-wrap"><table class="mc-table"><thead><tr><th class="mc-cb"><?php echo MC_Bulk::all( 'coupon' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></th><th><?php esc_html_e( 'Code', 'multichannel' ); ?></th><th><?php esc_html_e( 'Rabatt', 'multichannel' ); ?></th><th><?php esc_html_e( 'Genutzt', 'multichannel' ); ?></th><th><?php esc_html_e( 'Gültig bis', 'multichannel' ); ?></th><th><?php esc_html_e( 'Versendet', 'multichannel' ); ?></th><th></th></tr></thead><tbody>
		<?php foreach ( $rows as $c ) : ?>
			<tr>
				<td class="mc-cb"><?php echo MC_Bulk::cb( 'coupon', (int) $c['id'], (string) $c['code'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
				<td><strong><code><?php echo esc_html( $c['code'] ); ?></code></strong> <?php echo 'publish' !== $c['status'] ? '<span class="mc-tag mc-tag-inactive">' . esc_html__( 'pausiert', 'multichannel' ) . '</span>' : ''; ?><br><span class="mc-muted"><?php echo esc_html( $c['note'] ); ?></span><br><small class="mc-muted"><?php echo esc_html( MC_Coupons::link( $c['code'] ) ); ?></small></td>
				<td><?php echo esc_html( MC_Coupons::describe( $c ) ); ?></td>
				<td><?php echo esc_html( $c['used'] . ( $c['limit'] ? ' / ' . $c['limit'] : '' ) ); ?></td>
				<td><?php echo esc_html( $c['expires'] ? wp_date( 'd.m.Y', strtotime( $c['expires'] ) ) . ( $c['expires_time'] ? ' ' . $c['expires_time'] : '' ) : '–' ); ?><?php echo $c['from_ts'] ? '<br><small class="mc-muted">' . esc_html( sprintf( /* translators: %s: Datum Uhrzeit */ __( 'ab %s', 'multichannel' ), wp_date( 'd.m.Y H:i', $c['from_ts'] ) ) ) . '</small>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
				<td><?php echo esc_html( count( $c['sends'] ) ? (string) array_sum( array_column( $c['sends'], 2 ) ) : '–' ); ?></td>
				<td class="mc-actions"><a class="button" href="<?php echo esc_url( add_query_arg( 'send', $c['id'], $base ) ); ?>"><?php esc_html_e( 'Versenden', 'multichannel' ); ?></a>
					<a class="button" href="<?php echo esc_url( add_query_arg( 'edit', $c['id'], $base ) ); ?>"><?php esc_html_e( 'Bearbeiten', 'multichannel' ); ?></a>
					<form method="post" action="<?php echo esc_url( $post ); ?>"><input type="hidden" name="action" value="mc_cp_duplicate"><input type="hidden" name="id" value="<?php echo esc_attr( $c['id'] ); ?>"><?php wp_nonce_field( 'mc_cp_duplicate' ); ?><button class="button"><?php esc_html_e( 'Duplizieren', 'multichannel' ); ?></button></form>
					<form method="post" action="<?php echo esc_url( $post ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Code in den Papierkorb legen?', 'multichannel' ) ); ?>');"><input type="hidden" name="action" value="mc_cp_delete"><input type="hidden" name="id" value="<?php echo esc_attr( $c['id'] ); ?>"><?php wp_nonce_field( 'mc_cp_delete' ); ?><button class="button"><?php esc_html_e( 'Löschen', 'multichannel' ); ?></button></form></td>
			</tr>
		<?php endforeach; ?>
		</tbody></table></div>
		<?php endif; ?>
	</section>
<?php endif; ?>
</div>
