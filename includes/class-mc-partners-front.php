<?php
defined( 'ABSPATH' ) || exit;

// Logo-Raster im Frontend [mc_partner kind="exhibitor" columns="6" year="2027" package="Aussteller" group="1"]
class MC_Partners_Front {

	public static function init(): void {
		add_shortcode( 'mc_partner', array( __CLASS__, 'render' ) );
		add_shortcode( 'mc_partner_inline', array( __CLASS__, 'inline' ) );
	}

	// Zeile mit Logo(s) im Fließtext (Kopfbereich) [mc_partner_inline kind="powered" label="Powered by:" height="30"]
	public static function inline( $atts = array() ): string {
		$a    = shortcode_atts(
			array(
				'kind'   => 'powered',
				'label'  => '',
				'height' => 30,
			),
			(array) $atts,
			'mc_partner_inline'
		);
		$rows = MC_Partners::all( array( 'kind' => (string) $a['kind'], 'visible' => 1 ) );
		$out  = '';
		$dhl  = false;
		foreach ( $rows as $p ) {
			$src = MC_Partners::logo_src( $p );
			if ( '' === $src ) {
				continue;
			}
			$img  = '<img src="' . esc_url( $src ) . '" alt="' . esc_attr( $p['name'] ) . '" style="height:' . (int) $a['height'] . 'px;width:auto;vertical-align:middle;display:inline">';
			// DHL CI: Logo nur auf gelber Fläche, nie direkt auf dunklem Grund
			if ( false !== stripos( (string) $p['name'], 'dhl' ) ) {
				$img = '<span class="mc-pi-dhl" style="display:inline-block;background:#ffcc00;border-radius:10px;padding:8px 14px;line-height:0">' . $img . '</span>';
				$dhl = true;
			}
			$out .= ( $p['url'] ? '<a href="' . esc_url( $p['url'] ) . '" target="_blank" rel="noopener noreferrer">' . $img . '</a>' : $img ) . ' ';
		}
		if ( '' === $out ) {
			return '';
		}
		if ( $dhl && '' !== $a['label'] ) { // Text über der gelben Fläche (wie von DHL vorgegeben)
			return '<span class="mc-pi-grp" style="display:inline-flex;flex-direction:column;align-items:flex-start;gap:6px">' . esc_html( (string) $a['label'] ) . '<span>' . trim( $out ) . '</span></span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Teile sind einzeln escaped
		}
		return esc_html( (string) $a['label'] ) . ( '' !== $a['label'] ? ' ' : '' ) . trim( $out ); // phpcs:ignore WordPress.Security.EscapeOutput -- Teile sind einzeln escaped
	}

	// Shortcode Raster
	public static function render( $atts = array() ): string {
		$a = shortcode_atts(
			array(
				'kind'    => 'exhibitor',
				'columns' => 6,
				'year'    => '',
				'package' => '',
				'group'   => '',
				'filter'  => '1',
			),
			(array) $atts,
			'mc_partner'
		);
		$f = array( 'kind' => (string) $a['kind'], 'visible' => 1 );
		if ( '' !== $a['year'] ) {
			$f['year'] = (int) $a['year'];
		}
		if ( '' !== $a['package'] ) {
			foreach ( MC_Partners::packages() as $p ) {
				if ( (string) $p['id'] === (string) $a['package'] || 0 === strcasecmp( $p['name'], (string) $a['package'] ) ) {
					$f['package'] = (int) $p['id'];
				}
			}
		}
		$rows = MC_Partners::all( $f, ! empty( $a['group'] ) );
		if ( empty( $rows ) ) {
			return '';
		}
		wp_enqueue_style( 'mc-partners', MC_URL . 'assets/partners.css', array(), MC_VERSION );
		wp_enqueue_script( 'mc-partners', MC_URL . 'assets/partners.js', array(), MC_VERSION, true );
		$cols   = max( 1, min( 4, (int) $a['columns'] ) ); // höchstens 4 Logos nebeneinander (Wunsch Kunde)
		$groups = array();
		foreach ( $rows as $r ) {
			$groups[ $a['group'] ? (string) $r['package_name'] : '' ][] = $r;
		}
		ob_start();
		echo '<div class="mc-pt">';
		$tiers = array_unique( array_column( $rows, 'tier' ) );
		if ( '0' !== (string) $a['filter'] && count( $tiers ) > 1 ) { // Filter Alle / Aussteller / Rollup
			echo '<div class="mc-pt-filter" role="group" aria-label="' . esc_attr__( 'Filter', 'multichannel' ) . '"><button type="button" class="is-on" aria-pressed="true" data-f="all">' . esc_html__( 'Alle', 'multichannel' ) . '</button><button type="button" aria-pressed="false" data-f="aussteller">' . esc_html__( 'Aussteller', 'multichannel' ) . '</button><button type="button" aria-pressed="false" data-f="rollup">' . esc_html__( 'Rollup', 'multichannel' ) . '</button></div>';
		}
		foreach ( $groups as $title => $list ) {
			if ( '' !== $title ) {
				echo '<h3 class="mc-pt-title">' . esc_html( $title ) . '</h3>';
			}
			// 1 Spalte = einzelnes Logo (Powered by / After-Work), nicht Vollbreite
			echo '<ul class="mc-pt-grid' . ( 1 === $cols ? ' mc-pt-single' : '' ) . '" style="--mc-c:' . (int) $cols . '">';
			foreach ( $list as $p ) {
				$src = MC_Partners::logo_src( $p );
				if ( '' === $src ) {
					continue;
				}
				$scl  = isset( $p['logo_scale'] ) && (int) $p['logo_scale'] > 0 ? (int) $p['logo_scale'] : 100;
				$img  = '<span class="mc-pt-box" data-scale="' . $scl . '"><img src="' . esc_url( $src ) . '" alt="' . esc_attr( $p['name'] ) . '" loading="lazy"></span>'; // Größe macht partners.js (Leerraum weg, alle ähnlich groß)
				$cls  = 'mc-pt-tile mc-pt--' . sanitize_html_class( sanitize_title( $p['name'] ) ); // eigene Klasse je Partner, z. B. für Custom Code
				$prof = class_exists( 'MC_Profile_Public' ) ? MC_Profile_Public::partner_url( (int) $p['id'] ) : '';
				if ( '' !== $prof ) {
					echo '<li class="' . esc_attr( $cls ) . '" data-tier="' . esc_attr( (string) $p['tier'] ) . '"><a href="' . esc_url( $prof ) . '" aria-label="' . esc_attr( $p['name'] ) . '">' . $img . '</a></li>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Teile sind einzeln escaped
					continue;
				}
				echo '<li class="' . esc_attr( $cls ) . '" data-tier="' . esc_attr( (string) $p['tier'] ) . '">' . ( $p['url'] ? '<a href="' . esc_url( $p['url'] ) . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr( $p['name'] ) . '">' . $img . '</a>' : $img ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Teile sind einzeln escaped
			}
			echo '</ul>';
		}
		echo '</div>';
		return (string) ob_get_clean();
	}
}
