<?php
defined( 'ABSPATH' ) || exit;

// Badge-Druck - HTML-Bogen in echten Millimetern (Druck im Browser)
class MC_Badge_Print {

	public static function init(): void {
		add_action( 'admin_post_mc_badge_print', array( __CLASS__, 'run' ) );
		add_action( 'admin_post_mc_badge_save', array( __CLASS__, 'save_template' ) );
		add_action( 'admin_post_mc_badge_delete', array( __CLASS__, 'delete_template' ) );
	}

	// Rechte + Nonce prüfen
	private static function guard( string $nonce ): void {
		if ( ! current_user_can( 'mc_print_badges' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $nonce );
	}

	// Vorlage speichern
	public static function save_template(): void {
		self::guard( 'mc_badge_save' );
		$id  = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$res = MC_Badge_Tpl::save( wp_unslash( $_POST ), $id ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- wird in save() bereinigt
		if ( is_wp_error( $res ) ) {
			MC_Actions::flash( 'error', $res->get_error_message() );
			wp_safe_redirect( admin_url( 'admin.php?page=mc-badges&tab=templates&edit=' . ( $id ? $id : 'new' ) ) );
			exit;
		}
		MC_Actions::flash( 'ok', __( 'Vorlage gespeichert.', 'multichannel' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=mc-badges&tab=templates' ) );
		exit;
	}

	// Vorlage löschen
	public static function delete_template(): void {
		self::guard( 'mc_badge_delete' );
		MC_Badge_Tpl::delete( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 );
		MC_Actions::flash( 'ok', __( 'Vorlage gelöscht.', 'multichannel' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=mc-badges&tab=templates' ) );
		exit;
	}

	private static function tickets( array $ids ): array {
		global $wpdb;
		if ( empty( $ids ) ) {
			return array();
		}
		$t  = MC_DB::t( 'tickets' );
		$in = implode( ',', array_map( 'absint', $ids ) );
		return (array) $wpdb->get_results( "SELECT * FROM {$t} WHERE id IN ({$in}) AND status <> 'cancelled' ORDER BY attendee_company ASC, attendee_name ASC, id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB
	}

	public static function run(): void {
		self::guard( 'mc_badge_print' );
		$tpl = MC_Badge_Tpl::get( isset( $_POST['tpl'] ) ? absint( $_POST['tpl'] ) : 0 );
		if ( ! $tpl ) {
			wp_die( esc_html__( 'Bitte eine Vorlage wählen.', 'multichannel' ) );
		}
		$test = ! empty( $_POST['test'] );
		$mark = ! empty( $_POST['mark'] ) && ! $test;
		$box  = ! empty( $_POST['box'] );
		if ( $test ) {
			$tickets = array_fill( 0, max( 1, (int) $tpl['cols'] * (int) $tpl['rows_n'] ), array(
				'id' => 0, 'code' => 'abcdef0123456789abcdef0123456789', 'attendee_name' => 'Erika Muster', 'ticket_no' => MC_Event::year() . '-0001',
				'attendee_company' => 'Muster GmbH', 'product_id' => 0, 'qr_mode' => 'url', 'qr_url' => '', 'test' => 1,
			) );
		} else {
			$ids     = ( isset( $_POST['ids'] ) && is_array( $_POST['ids'] ) ) ? array_map( 'absint', wp_unslash( $_POST['ids'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$tickets = self::tickets( $ids );
			if ( empty( $tickets ) ) {
				wp_die( esc_html__( 'Keine Tickets ausgewählt.', 'multichannel' ), '', array( 'back_link' => true ) );
			}
		}
		MC_DB::audit( $test ? 'badge_print_test' : 'badge_print', 'badge_template', (int) $tpl['id'] );
		if ( $mark ) {
			global $wpdb;
			$in = implode( ',', array_map( 'absint', wp_list_pluck( $tickets, 'id' ) ) );
			$wpdb->query( $wpdb->prepare( 'UPDATE ' . MC_DB::t( 'tickets' ) . " SET badge_printed_at = %s WHERE id IN ({$in})", MC_DB::now() ) ); // phpcs:ignore WordPress.DB
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex' );
		self::page( $tpl, self::group( $tickets, $test ), $box );
		exit;
	}

	// nach Badge-Farbe sortieren (Standard, Silber, Gold) - je Farbe ein Stapel mit eigenen Seiten
	private static function group( array $tickets, bool $test ): array {
		$out = array( 'standard' => array(), 'silver' => array(), 'gold' => array() );
		foreach ( $tickets as $t ) {
			$c            = $test ? 'standard' : MC_Tickets::badge_class( (int) $t['product_id'] );
			$out[ $c ][]  = $t;
		}
		return array_filter( $out );
	}

	private static function badge( array $tpl, array $t, float $x, float $y ): string {
		$event = (string) MC_DB::setting( 'event_name', '' );
		$title = $t['product_id'] ? get_the_title( (int) $t['product_id'] ) : 'Ticketart';
		$code  = (string) $t['code'];
		$h     = '<div class="b" style="left:' . $x . 'mm;top:' . $y . 'mm;width:' . (float) $tpl['width_mm'] . 'mm;height:' . (float) $tpl['height_mm'] . 'mm">';
		foreach ( $tpl['els'] as $e ) {
			$pos = 'left:' . (float) $e['x'] . 'mm;top:' . (float) $e['y'] . 'mm;width:' . (float) $e['w'] . 'mm;height:' . (float) $e['h'] . 'mm;';
			if ( 'linkqr' === $e['type'] ) {
				$target = '';
				if ( 'vcard' === ( $t['qr_mode'] ?? '' ) && '' !== (string) $t['attendee_name'] && '' !== (string) ( $t['vcard_code'] ?? '' ) ) {
					$target = MC_VCard::url( (string) ( $t['vcard_code'] ?? '' ) );
				} elseif ( 'url' === ( $t['qr_mode'] ?? '' ) ) {
					$target = (string) $t['qr_url'];
				}
				if ( ! empty( $t['test'] ) ) {
					$target = 'https://beispiel.de/kontakt';
				}
				if ( '' !== $target && strlen( $target ) <= 106 ) {
					$h .= '<div class="e q" style="' . $pos . '">' . MC_QR::svg( $target, 4, 2 ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- eigenes SVG
				}
				continue;
			}
			if ( 'qr' === $e['type'] ) {
				$h .= '<div class="e q" style="' . $pos . '">' . MC_QR::svg( $code, 4 ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- eigenes SVG
				continue;
			}
			// ohne Firma Name groß, kleiner Namensplatz bleibt leer
			$no_co = ( '' === trim( (string) $t['attendee_company'] ) );
			$val   = array(
				'name'    => $no_co ? '' : (string) $t['attendee_name'],
				'company' => $no_co ? (string) $t['attendee_name'] : (string) $t['attendee_company'],
				'product' => $title,
				'event'   => $event,
				'code'    => implode( '-', str_split( substr( $code, 0, 12 ), 4 ) ),
				'nr'      => (string) ( $t['ticket_no'] ?? '' ),
				'text'    => (string) $e['text'],
			)[ $e['type'] ] ?? '';
			if ( ! empty( $e['upper'] ) ) {
				$val = mb_strtoupper( $val );
			}
			$css  = $pos . 'font-size:' . (float) $e['size'] . 'pt;text-align:' . ( in_array( $e['align'], array( 'left', 'center', 'right' ), true ) ? $e['align'] : 'left' ) . ';color:' . ( sanitize_hex_color( (string) $e['color'] ) ?: '#000000' ) . ';font-weight:' . ( $e['bold'] ? '700' : '400' ) . ';';
			$h   .= '<div class="e t' . ( ! empty( $e['wrap'] ) ? ' w' : '' ) . '" style="' . $css . '"><span>' . esc_html( $val ) . '</span></div>';
		}
		return $h . '</div>';
	}

	private static function page( array $tpl, array $groups, bool $box ): void {
		list( $pw, $ph ) = MC_Badge_Tpl::page_size( $tpl );
		$m     = $tpl['m'];
		$cols  = (int) $tpl['cols'];
		$rows  = (int) $tpl['rows_n'];
		$per   = $cols * $rows;
		$count = 0;
		$info  = array();
		foreach ( $groups as $k => $list ) {
			$count += count( $list );
			$info[] = MC_Tickets::badge_classes()[ $k ] . ': ' . count( $list );
		}
		$pages = (int) array_sum( array_map( static function ( $l ) use ( $per ) {
			return (int) ceil( count( $l ) / $per );
		}, $groups ) );
		?>
<!doctype html>
<html lang="de"><head><meta charset="utf-8"><meta name="robots" content="noindex">
<title><?php echo esc_html( 'Badges – ' . $tpl['name'] ); ?></title>
<style>
@page{size:<?php echo (float) $pw; ?>mm <?php echo (float) $ph; ?>mm;margin:0}
*{box-sizing:border-box}
html,body{margin:0;padding:0;background:#eee;font-family:Arial,Helvetica,sans-serif}
.bar{position:sticky;top:0;z-index:9;background:var(--mc-dark,#12111D);color:#fff;padding:12px 18px;display:flex;gap:16px;align-items:center;flex-wrap:wrap}
.bar button{background:var(--mc-primary,#D9076D);color:#fff;border:0;border-radius:100px;padding:10px 24px;font-size:16px;font-weight:700;cursor:pointer}
.bar span{font-size:14px;opacity:.9}
.grp{max-width:640px;margin:18px auto 0;padding:8px 16px;background:var(--mc-dark,#12111D);color:#fff;border-radius:10px;font-weight:700;text-align:center}
.pg{position:relative;width:<?php echo (float) $pw; ?>mm;height:<?php echo (float) $ph; ?>mm;background:#fff;margin:12px auto;overflow:hidden;page-break-after:always;break-after:page}
.pg:last-child{page-break-after:auto;break-after:auto}
.b{position:absolute;overflow:hidden<?php echo $box ? ';outline:0.2mm dashed #999;outline-offset:-0.2mm' : ''; ?>}
.e{position:absolute;overflow:hidden}
.e.t{display:flex;align-items:center;line-height:1.05;white-space:nowrap}
.e.t span{display:block;width:100%}
.e.t.w{white-space:normal}
.e.t.w span{word-break:break-word}
.e.q svg{width:100%;height:100%;display:block}
@media print{html,body{background:#fff}.bar,.grp{display:none}.pg{margin:0;box-shadow:none}}
</style><?php echo MC_Colors::style_tag(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
</head><body>
<div class="bar"><button onclick="window.print()"><?php esc_html_e( 'Drucken', 'multichannel' ); ?></button>
<span><?php echo esc_html( sprintf( /* translators: 1: Anzahl, 2: Seiten */ __( '%1$d Schilder auf %2$d Seite(n). Im Druckdialog: Skalierung 100 %% (nicht „an Seite anpassen"), Ränder „keine", Kopf- und Fußzeilen aus.', 'multichannel' ), $count, $pages ) ); ?></span>
<span><strong><?php echo esc_html( implode( ' · ', $info ) ); ?></strong></span></div>
		<?php foreach ( $groups as $gk => $list ) : ?>
<div class="grp"><?php echo esc_html( sprintf( /* translators: %s: Farbe */ __( 'Stapel: %s', 'multichannel' ), MC_Tickets::badge_classes()[ $gk ] ) ); ?> (<?php echo count( $list ); ?>)</div>
		<?php foreach ( array_chunk( $list, $per ) as $sheet ) : ?>
<div class="pg">
			<?php
			foreach ( $sheet as $i => $t ) {
				$c = $i % $cols;
				$r = intdiv( $i, $cols );
				$x = (float) $m['left'] + $c * ( (float) $tpl['width_mm'] + (float) $m['gap_x'] );
				$y = (float) $m['top'] + $r * ( (float) $tpl['height_mm'] + (float) $m['gap_y'] );
				echo self::badge( $tpl, $t, $x, $y ); // phpcs:ignore WordPress.Security.EscapeOutput -- Teile sind einzeln escaped
			}
			?>
</div>
		<?php endforeach; ?>
		<?php endforeach; ?>
<script>
/* zu lange Texte automatisch verkleinern */
document.querySelectorAll('.e.t').forEach(function(box){var s=box.firstChild,f=parseFloat(getComputedStyle(box).fontSize);while((s.scrollWidth>box.clientWidth+1||s.offsetHeight>box.clientHeight+1)&&f>6){f-=0.5;box.style.fontSize=f+'px';}});
</script>
</body></html>
		<?php
	}
}
