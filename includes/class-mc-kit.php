<?php
defined( 'ABSPATH' ) || exit;

// MGD Baukasten (Kit 1.23) > Install-Client, Update-Anzeige von theme.michael-gahn.de, Kasten "MGD Tools" unter Aktualisierungen
// einziger Weg für Updates der öffentlichen Ausgabe, class-mc-updater.php fragt GitHub nur noch mit Token
final class MC_Kit {

	public static function init(): void {
		// Autoloader für includes/Kit
		spl_autoload_register(
			static function ( string $c ): void {
				$p = 'Mgd\\EventTickets\\Kit\\';
				if ( 0 === strpos( $c, $p ) ) {
					$f = MC_DIR . 'includes/Kit/' . str_replace( '\\', '/', substr( $c, strlen( $p ) ) ) . '.php';
					if ( is_file( $f ) ) {
						require $f;
					}
				}
			}
		);
		$prod = (string) mc_edition( 'product' );
		if ( '' === $prod || ! class_exists( '\Mgd\EventTickets\Kit\Platform\WordPress\Setup' ) ) {
			return;
		}
		try {
			$setup = '\Mgd\EventTickets\Kit\Platform\WordPress\Setup';
			$upd   = $setup::updater( MC_FILE, $prod, 'woocommerce', MC_VERSION, (string) mc_edition( 'name' ) ); // Updater + Install-Client
			$setup::tools( MC_FILE, $prod, 'woocommerce', MC_VERSION, (string) mc_edition( 'name' ), $upd, array( 'slug' => $prod, 'repo' => 'MGD-Event-Tickets', 'settings' => null, 'license' => false ) ); // MGD Tools + Kasten
		} catch ( \Throwable $e ) {
			return; // Kit darf das Plugin nie stören
		}
	}
}
