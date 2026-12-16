<?php
defined( 'ABSPATH' ) || exit;

/* Hilfe-Knopf (i), öffnet Fenster mit Erklärung, hält Listen übersichtlich */
class MC_Help {

	// $html erlaubte Tags wie bei Beiträgen (p, ul, li, code, strong)
	public static function icon( string $title, string $html ): void {
		static $n = 0;
		++$n;
		$id = 'mc-help-' . $n;
		echo '<button type="button" class="mc-help-btn" data-dlg="' . esc_attr( $id ) . '" aria-label="' . esc_attr( $title ) . '">i</button>';
		echo '<dialog id="' . esc_attr( $id ) . '" class="mc-help-dlg"><div class="mc-help-in"><h2>' . esc_html( $title ) . '</h2>' . wp_kses_post( $html ) . '<p class="mc-help-x"><button type="button" class="button button-primary" data-close="1">' . esc_html__( 'Schließen', 'multichannel' ) . '</button></p></div></dialog>';
	}
}
