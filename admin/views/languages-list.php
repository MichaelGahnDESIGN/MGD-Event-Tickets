<?php
// Sprachen: Liste der Texte mit Suche, Filter, Seiten (aus languages.php)
defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification -- nur Filter aus der Adresse
$q    = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
$f    = isset( $_GET['f'] ) ? sanitize_key( wp_unslash( $_GET['f'] ) ) : 'all';
$area = isset( $_GET['area'] ) ? sanitize_text_field( wp_unslash( $_GET['area'] ) ) : '';
$pg   = max( 1, isset( $_GET['p'] ) ? absint( $_GET['p'] ) : 1 );
// phpcs:enable
$rows = MC_I18n::rows( $lang );
$base = MC_I18n::BASE === $lang;
$per  = 50;

// filtern
$list = array();
foreach ( $cat as $h => $e ) {
	$tr = isset( $rows[ $h ] ) ? (string) $rows[ $h ]->msgstr : '';
	if ( '' !== $area && false === strpos( $e['a'], $area ) ) {
		continue;
	}
	if ( 'done' === $f && '' === $tr ) {
		continue;
	}
	if ( 'missing' === $f && '' !== $tr ) {
		continue;
	}
	if ( '' !== $q && false === mb_stripos( $e['s'] . ' ' . $tr . ' ' . $h, $q ) ) {
		continue;
	}
	$list[ $h ] = array( $e, $tr );
}
$found = count( $list );
$pages = max( 1, (int) ceil( $found / $per ) );
$pg    = min( $pg, $pages );
$list  = array_slice( $list, ( $pg - 1 ) * $per, $per, true );
$url   = static function ( array $a ) use ( $lang, $q, $f, $area ) {
	return esc_url( add_query_arg( array_merge( array( 'page' => 'mc-sprachen', 'lang' => $lang, 'q' => $q, 'f' => $f, 'area' => $area ), $a ), admin_url( 'admin.php' ) ) );
};
$filters = $base
	? array( 'all' => __( 'Alle', 'multichannel' ), 'done' => __( 'Eigene Formulierung', 'multichannel' ), 'missing' => __( 'Original', 'multichannel' ) )
	: array( 'all' => __( 'Alle', 'multichannel' ), 'done' => __( 'Übersetzt', 'multichannel' ), 'missing' => __( 'Fehlt noch', 'multichannel' ) );
?>
<section class="mc-card">
	<h2><?php echo esc_html( sprintf( /* translators: %s: Sprache */ __( 'Texte: %s', 'multichannel' ), $langs[ $lang ]['name'] ) ); ?></h2>
	<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:0 0 14px">
		<input type="hidden" name="page" value="mc-sprachen"><input type="hidden" name="lang" value="<?php echo esc_attr( $lang ); ?>">
		<input type="search" name="q" value="<?php echo esc_attr( $q ); ?>" placeholder="<?php esc_attr_e( 'Text suchen …', 'multichannel' ); ?>" style="min-width:260px">
		<select name="f"><?php foreach ( $filters as $k => $n ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $f, $k ); ?>><?php echo esc_html( $n ); ?></option><?php endforeach; ?></select>
		<select name="area">
			<option value=""><?php esc_html_e( 'Alle Bereiche', 'multichannel' ); ?></option>
			<?php foreach ( array( 'Webseite', 'Backend', 'Mails' ) as $a ) : ?><option value="<?php echo esc_attr( $a ); ?>" <?php selected( $area, $a ); ?>><?php echo esc_html( $a ); ?></option><?php endforeach; ?>
		</select>
		<button class="button"><?php esc_html_e( 'Filtern', 'multichannel' ); ?></button>
		<?php if ( '' !== $q || 'all' !== $f || '' !== $area ) : ?><a href="<?php echo $url( array( 'q' => '', 'f' => 'all', 'area' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>"><?php esc_html_e( 'Filter zurücksetzen', 'multichannel' ); ?></a><?php endif; ?>
		<span class="mc-muted" style="margin-left:auto"><?php echo esc_html( sprintf( /* translators: 1: gefunden, 2: gesamt */ __( '%1$d von %2$d Texten', 'multichannel' ), $found, $total ) ); ?></span>
	</form>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="mc-i18n-form">
		<input type="hidden" name="action" value="mc_i18n_save"><input type="hidden" name="lang" value="<?php echo esc_attr( $lang ); ?>">
		<?php foreach ( array( 'q' => $q, 'f' => $f, 'area' => $area, 'p' => $pg ) as $k => $v ) : ?><input type="hidden" name="<?php echo esc_attr( $k ); ?>" value="<?php echo esc_attr( (string) $v ); ?>"><?php endforeach; ?>
		<?php wp_nonce_field( 'mc_i18n_save' ); ?>
		<table class="widefat striped">
			<thead><tr><th style="width:45%"><?php esc_html_e( 'Original (Deutsch)', 'multichannel' ); ?></th><th><?php echo esc_html( $base ? __( 'Eigene Formulierung (leer = Original)', 'multichannel' ) : __( 'Übersetzung (leer = Original)', 'multichannel' ) ); ?></th></tr></thead>
			<tbody>
			<?php if ( ! $list ) : ?>
				<tr><td colspan="2"><?php esc_html_e( 'Keine Texte gefunden.', 'multichannel' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $list as $h => $row ) : ?>
				<?php
				[ $e, $tr ] = $row;
				$ph         = MC_I18n::placeholders( $e['s'] );
				?>
				<tr>
					<td>
						<div style="white-space:pre-wrap"><?php echo esc_html( $e['s'] ); ?></div>
						<span class="mc-tag" style="font-size:11px"><?php echo esc_html( $e['a'] ); ?></span>
						<?php if ( $ph ) : ?><span class="mc-muted" style="font-size:11px"><?php echo esc_html( __( 'Platzhalter:', 'multichannel' ) . ' ' . implode( ' ', array_unique( $ph ) ) ); ?></span><?php endif; ?>
					</td>
					<td><textarea name="t[<?php echo esc_attr( $h ); ?>]" rows="<?php echo (int) min( 6, max( 1, ceil( mb_strlen( $e['s'] ) / 70 ) ) ); ?>" style="width:100%" placeholder="<?php echo esc_attr( $e['s'] ); ?>" data-o="<?php echo esc_attr( $tr ); ?>"><?php echo esc_textarea( $tr ); ?></textarea></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<div style="position:sticky;bottom:0;background:#fff;padding:12px 0;display:flex;gap:12px;align-items:center;flex-wrap:wrap;border-top:1px solid #e3e3ea">
			<button class="button button-primary"><?php esc_html_e( 'Änderungen speichern', 'multichannel' ); ?></button>
			<span class="mc-muted" id="mc-i18n-dirty"></span>
			<span style="margin-left:auto">
				<?php if ( $pg > 1 ) : ?><a class="button" href="<?php echo $url( array( 'p' => $pg - 1 ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>">‹</a><?php endif; ?>
				<?php echo esc_html( sprintf( /* translators: 1: Seite, 2: Seiten */ __( 'Seite %1$d von %2$d', 'multichannel' ), $pg, $pages ) ); ?>
				<?php if ( $pg < $pages ) : ?><a class="button" href="<?php echo $url( array( 'p' => $pg + 1 ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>">›</a><?php endif; ?>
			</span>
		</div>
	</form>

	<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:14px;display:flex;gap:10px;align-items:center;flex-wrap:wrap">
		<input type="hidden" name="action" value="mc_i18n_import"><input type="hidden" name="lang" value="<?php echo esc_attr( $lang ); ?>">
		<?php wp_nonce_field( 'mc_i18n_import' ); ?>
		<strong><?php esc_html_e( 'CSV hochladen:', 'multichannel' ); ?></strong>
		<input type="file" name="csv" accept=".csv,text/csv" required>
		<button class="button"><?php esc_html_e( 'Übersetzungen einspielen', 'multichannel' ); ?></button>
		<span class="mc-muted"><?php esc_html_e( 'Spalten wie beim Herunterladen: schluessel; bereich; original; uebersetzung', 'multichannel' ); ?></span>
	</form>
</section>
<script>
// Hinweis bei ungespeicherten Änderungen, beim Blättern warnen
(function () {
	var f = document.getElementById('mc-i18n-form'); if (!f) { return; }
	var d = document.getElementById('mc-i18n-dirty'), n = 0, sent = false;
	f.addEventListener('input', function (e) {
		if (!e.target.dataset) { return; }
		n = [].filter.call(f.querySelectorAll('textarea'), function (t) { return t.value.trim() !== t.dataset.o; }).length;
		d.textContent = n ? n + ' <?php echo esc_js( __( 'geändert, noch nicht gespeichert', 'multichannel' ) ); ?>' : '';
	});
	f.addEventListener('submit', function () { sent = true; });
	window.addEventListener('beforeunload', function (e) { if (n && !sent) { e.preventDefault(); e.returnValue = ''; } });
})();
</script>
