<?php
defined( 'ABSPATH' ) || exit;

// Messeplan Modal (intern noch standplan): Menüpunkt "Standplan" (#standplan) + Links auf den Stadionplan öffnen den Plan im Fenster
class MC_Standplan {

	public static function init(): void {
		if ( is_admin() ) {
			return;
		}
		add_action( 'wp_footer', array( __CLASS__, 'dialog' ), 20 );
	}

	// Bild + PDF aus Einstellungen (standplan_img / standplan_pdf), sonst die Dateien von 2027
	public static function img(): string {
		$v = (string) MC_DB::setting( 'standplan_img', '' );
		$std = (string) mc_edition( 'standplan' );
		return '' !== $v ? $v : ( '' !== $std ? content_url( $std ) : '' );
	}

	public static function pdf(): string {
		$v = (string) MC_DB::setting( 'standplan_pdf', '' );
		$std = (string) mc_edition( 'standplan_pdf' );
		return '' !== $v ? $v : ( '' !== $std ? content_url( $std ) : '' );
	}

	// Hinweistext unter dem PDF Knopf (Einstellung standplan_text, eine Zeile = ein Absatz)
	public static function info(): string {
		$v = trim( (string) MC_DB::setting( 'standplan_text', '' ) );
		return '' !== $v ? $v : "Lage- & Messeplan\nAktueller Planungsstand - noch ohne Ausstellerzuordnung\nIm Januar 2027 folgt die aktualisierte Version mit Ausstellern.\nÄnderungen jederzeit möglich.";
	}

	// erste Zeile fett, letzte Zeile klein, dazwischen normal
	private static function info_html(): string {
		$z = array_values( array_filter( array_map( 'trim', preg_split( '/\R/', self::info() ) ), 'strlen' ) );
		$n = count( $z );
		$o = '';
		foreach ( $z as $i => $t ) {
			$c  = 0 === $i && $n > 1 ? 'mc-sp-i1' : ( $i === $n - 1 && $n > 2 ? 'mc-sp-i3' : '' );
			$o .= '<p' . ( '' !== $c ? ' class="' . $c . '"' : '' ) . '>' . esc_html( $t ) . '</p>';
		}
		return '<div class="mc-sp-info">' . $o . '</div>';
	}

	public static function dialog(): void {
		if ( ! MC_Messeplan_Display::enabled() || isset( $_GET['et_fb'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$t = __( 'Lage- & Messeplan (vorläufig)', 'multichannel' );
		echo '<dialog class="mc-sp-dlg" id="mc-sp-dlg" aria-labelledby="mc-sp-title" data-zoom="' . ( MC_Messeplan_Display::zoom_enabled() ? '1' : '0' ) . '" data-pdf="' . esc_url( self::pdf() ) . '"><div class="mc-sp-box">';
		echo '<button type="button" class="mc-sp-x" aria-label="' . esc_attr__( 'Schließen', 'multichannel' ) . '">×</button>';
		echo '<h3 id="mc-sp-title">' . esc_html( $t ) . '</h3>';
		if ( '' !== self::img() ) {
			echo '<img src="' . esc_url( self::img() ) . '" alt="' . esc_attr( sprintf( 'Messeplan %1$s, %2$s (vorläufig)', MC_Event::name(), MC_Event::venue() ) ) . '" loading="lazy">';
			if ( MC_Messeplan_Display::zoom_enabled() ) {
				echo '<p class="mc-sp-hint">' . esc_html__( 'Tipp: Klick oder Mausrad zoomt, gedrückt halten und ziehen verschiebt den Plan.', 'multichannel' ) . '</p>';
			}
		}
		echo '<p class="mc-sp-act"><a class="mc-sp-btn" href="' . esc_url( self::pdf() ) . '" target="_blank" rel="noopener">' . esc_html__( 'Plan als PDF öffnen', 'multichannel' ) . '</a></p>';
		echo self::info_html();
		echo '</div></dialog>';
	}
}
