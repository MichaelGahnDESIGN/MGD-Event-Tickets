<?php
defined( 'ABSPATH' ) || exit;

// Scanner-Seite /scanner - eigene schlanke Handy-Seite, nur mit Login + Recht mc_checkin
class MC_Scanner {

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'rule' ), 10 );
		add_filter( 'query_vars', array( __CLASS__, 'vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'render' ), 1 );
	}

	// Rewrite-Regel /scanner
	public static function rule(): void {
		add_rewrite_rule( '^scanner/?$', 'index.php?mc_scanner=1', 'top' );
		add_rewrite_rule( '^scanner/sw\.js$', 'index.php?mc_scanner_sw=1', 'top' );
	}

	public static function vars( array $v ): array {
		$v[] = 'mc_scanner';
		$v[] = 'mc_scanner_sw';
		return $v;
	}

	public static function url(): string {
		return home_url( '/scanner/' );
	}

	// Service Worker, Scanner offline nutzbar
	private static function service_worker(): void {
		$assets = array( MC_URL . 'assets/scanner.css?v=' . MC_VERSION, MC_URL . 'assets/scanner-offline.js?v=' . MC_VERSION, MC_URL . 'assets/scanner.js?v=' . MC_VERSION, MC_URL . 'assets/scanner-ui.js?v=' . MC_VERSION );
		$assets = array_merge( $assets, self::jsqr_parts() );
		$path   = (string) wp_parse_url( home_url( '/scanner/' ), PHP_URL_PATH );
		header( 'Content-Type: application/javascript; charset=utf-8' );
		header( 'Service-Worker-Allowed: ' . $path );
		header( 'Cache-Control: no-cache' );
		echo "var V='mc-scan-" . esc_js( MC_VERSION ) . "',A=" . wp_json_encode( $assets ) . ",P=" . wp_json_encode( $path ) . ";\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		echo <<<'JS'
self.addEventListener('install',function(e){e.waitUntil(caches.open(V).then(function(c){return Promise.all(A.map(function(u){return c.add(u).catch(function(){});}));}).then(function(){return self.skipWaiting();}));});
self.addEventListener('activate',function(e){e.waitUntil(caches.keys().then(function(k){return Promise.all(k.filter(function(n){return n.indexOf('mc-scan-')===0&&n!==V;}).map(function(n){return caches.delete(n);}));}).then(function(){return self.clients.claim();}));});
self.addEventListener('fetch',function(e){var r=e.request;if(r.method!=='GET'){return;}var u=new URL(r.url);if(u.origin!==location.origin){return;}
if(r.mode==='navigate'&&u.pathname===P){e.respondWith(fetch(r).then(function(x){var c=x.clone();if(x.ok){caches.open(V).then(function(h){h.put(P,c);});}return x;}).catch(function(){return caches.match(P);}));return;}
if(A.indexOf(u.href)>-1){e.respondWith(caches.match(r).then(function(h){return h||fetch(r);}));}});
JS;
		exit;
	}

	public static function render(): void {
		if ( get_query_var( 'mc_scanner_sw' ) ) {
			self::service_worker();
		}
		if ( ! get_query_var( 'mc_scanner' ) ) {
			return;
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'X-Frame-Options: DENY' );
		header( 'Referrer-Policy: no-referrer' );
		header( 'Permissions-Policy: camera=(self)' );
		if ( ! is_user_logged_in() ) {
			MC_Scanner_Login::login_page();
		}
		if ( ! MC_Caps::can_scan() ) {
			MC_Scanner_Login::denied_page();
		}
		$cfg = array(
			'rest'  => esc_url_raw( rest_url( 'multichannel/v1/' ) ),
			'nonce' => wp_create_nonce( 'wp_rest' ),
			'jsqr'  => self::jsqr_parts(),
			'undo'  => current_user_can( 'mc_manage_tickets' ),
			'uid'   => get_current_user_id(),
			'logout' => esc_url_raw( wp_logout_url( home_url( '/scanner/' ) ) ), // Abmelden löscht die Gerätedaten
			'sw'    => esc_url_raw( home_url( '/scanner/sw.js' ) ),
			'swScope' => (string) wp_parse_url( home_url( '/scanner/' ), PHP_URL_PATH ),
			'nonceUrl' => esc_url_raw( admin_url( 'admin-ajax.php?action=rest-nonce' ) ),
			'i18n'  => array(
				'start'    => __( 'Kamera starten', 'multichannel' ),
				'stop'     => __( 'Kamera aus', 'multichannel' ),
				'nocam'    => __( 'Kamera-Scan geht hier nicht. Bitte Code eintippen oder ein Scanner-Gerät benutzen.', 'multichannel' ),
				'camdenied' => __( 'Kamera-Zugriff wurde abgelehnt. Bitte in den Browser-Einstellungen für diese Seite die Kamera erlauben und die Seite neu laden.', 'multichannel' ),
				'camerr'   => __( 'Kamera nicht erreichbar. Bitte Zugriff erlauben.', 'multichannel' ),
				'checkin'  => __( 'Ist da', 'multichannel' ),
				'force'    => __( 'Trotzdem einchecken (Verwalter)', 'multichannel' ),
				'nolist'   => __( 'Keine Teilnehmerliste auf dem Gerät. Bitte einmal online „Teilnehmerliste laden".', 'multichannel' ),
				'noshort'  => __( 'Offline geht nur der ganze QR-Code (Kamera oder Scanner-Gerät). Zum Suchen bitte die Liste benutzen.', 'multichannel' ),
				'noundo'   => __( 'Zurücknehmen geht nur online.', 'multichannel' ),
				'm_ok'     => __( 'Eingecheckt (offline gespeichert). Viel Spaß!', 'multichannel' ),
				'm_ready'  => __( 'Ticket gültig.', 'multichannel' ),
				'm_duplicate' => __( 'Achtung: Dieses Ticket wurde schon eingecheckt!', 'multichannel' ),
				'm_cancelled' => __( 'Ticket ist storniert.', 'multichannel' ),
				'm_unpaid' => __( 'Zahlung noch offen! Bitte klären.', 'multichannel' ),
				'm_unknown' => __( 'Ticket nicht gefunden.', 'multichannel' ),
				'again'    => __( 'Nächstes Ticket', 'multichannel' ),
				'undo'     => __( 'Zurücknehmen', 'multichannel' ),
				'unpaid'   => __( 'Zahlung noch offen!', 'multichannel' ),
				'noname'   => __( 'Kein Name eingetragen', 'multichannel' ),
				'slow'     => __( 'Bitte etwas langsamer scannen, sonst wird das Gerät kurz gesperrt.', 'multichannel' ),
				'slow429'  => __( 'Zu viele Scans in kurzer Zeit. Bitte eine Minute warten.', 'multichannel' ),
				'neterr'   => __( 'Keine Verbindung. Bitte noch einmal.', 'multichannel' ),
				'by'       => __( 'von', 'multichannel' ),
				'at'       => __( 'um', 'multichannel' ),
			),
		);
		?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex,nofollow">
<meta name="theme-color" content="<?php echo esc_attr( MC_Colors::hex( 'dark', '#12111D' ) ); ?>">
<title><?php esc_html_e( 'Scanner', 'multichannel' ); ?> – <?php echo esc_html( get_bloginfo( 'name' ) ); ?></title>
<link rel="stylesheet" href="<?php echo esc_url( MC_URL . 'assets/scanner.css?v=' . MC_VERSION ); ?>">
<?php echo MC_Colors::style_tag(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
</head>
<body>
<header class="sc-head"><strong><?php esc_html_e( 'Einlass', 'multichannel' ); ?></strong><span id="sc-net" class="sc-chip">Online</span><span id="sc-stats" class="sc-pill">–</span></header>
<nav class="sc-tabs"><button type="button" data-pane="scan" class="on"><?php esc_html_e( 'Scannen', 'multichannel' ); ?></button><button type="button" data-pane="list"><?php esc_html_e( 'Liste', 'multichannel' ); ?></button><button type="button" data-pane="off"><?php esc_html_e( 'Offline', 'multichannel' ); ?></button></nav>
<main>
<div id="pane-scan">
	<section class="sc-cam" id="sc-camwrap" hidden><video id="sc-video" playsinline muted></video><div class="sc-frame"></div></section>
	<div class="sc-bar">
		<button type="button" id="sc-camtoggle" class="sc-btn"></button>
		<label class="sc-auto"><input type="checkbox" id="sc-auto"> <?php esc_html_e( 'Automatisch einchecken', 'multichannel' ); ?></label>
	</div>
	<form id="sc-form" class="sc-manual" autocomplete="off">
		<input type="text" id="sc-input" inputmode="text" autocapitalize="off" autocorrect="off" spellcheck="false" placeholder="<?php esc_attr_e( 'Code eintippen oder Scanner-Gerät', 'multichannel' ); ?>" aria-label="<?php esc_attr_e( 'Ticket-Code', 'multichannel' ); ?>">
		<button class="sc-btn" type="submit"><?php esc_html_e( 'Suchen', 'multichannel' ); ?></button>
	</form>
	<p id="sc-note" class="sc-note" hidden></p>
	<section id="sc-result" class="sc-result" hidden aria-live="polite"></section>
</div>
<div id="pane-list" hidden>
	<div class="sc-filters">
		<input type="search" id="f-q" placeholder="<?php esc_attr_e( 'Suchen: Firma, Name, Bestellnr.', 'multichannel' ); ?>" aria-label="<?php esc_attr_e( 'Suchen', 'multichannel' ); ?>">
		<select id="f-status" aria-label="Status"><option value="">Alle</option><option value="notin">Noch nicht da</option><option value="in">Schon da</option><option value="unpaid">Zahlung offen</option><option value="cancelled">Storniert</option></select>
		<select id="f-prod" aria-label="Ticketart"><option value="">Alle Ticketarten</option></select>
		<select id="f-cls" aria-label="Badge-Farbe"><option value="">Alle Farben</option><option value="standard">Standard</option><option value="silver">Silber</option><option value="gold">Gold</option></select>
	</div>
	<p id="sc-count" class="sc-note"></p>
	<ul id="sc-rows" class="sc-rows"></ul>
	<p><button type="button" id="sc-more" class="sc-btn sc-ghost" hidden><?php esc_html_e( 'Mehr anzeigen', 'multichannel' ); ?></button></p>
</div>
<div id="pane-off" hidden>
	<section class="sc-card2">
		<h2><?php esc_html_e( 'Offline arbeiten', 'multichannel' ); ?></h2>
		<p><?php esc_html_e( 'Einmal mit Netz die Teilnehmerliste laden. Danach geht Scannen, Suchen und Einchecken auch ohne Netz. Die Check-ins werden gemerkt und automatisch abgeglichen, sobald wieder Netz da ist.', 'multichannel' ); ?></p>
		<dl class="sc-dl"><dt>Teilnehmer auf dem Gerät</dt><dd id="off-count">0</dd><dt>Zuletzt geladen</dt><dd id="off-sync">noch nie</dd><dt>Noch nicht abgeglichen</dt><dd id="off-queue">0</dd></dl>
		<div class="sc-actions"><button type="button" id="off-pull" class="sc-btn">Teilnehmerliste laden</button><button type="button" id="off-flush" class="sc-btn sc-ghost">Jetzt abgleichen</button></div>
		<div class="sc-actions"><button type="button" id="off-toggle" class="sc-btn sc-ghost">Offline-Modus einschalten</button><button type="button" id="off-clear" class="sc-btn sc-ghost">Daten auf diesem Gerät löschen</button></div>
		<div class="sc-actions"><button type="button" id="off-logout" class="sc-btn sc-ghost">Abmelden (löscht die Daten auf diesem Gerät)</button></div>
		<p id="off-msg" class="sc-note" hidden></p>
		<div id="off-conf-box" hidden><h3><?php esc_html_e( 'Beim Abgleich aufgefallen', 'multichannel' ); ?></h3><ul id="off-conf"></ul></div>
		<p class="sc-hint"><?php esc_html_e( 'Auf dem Gerät liegen Namen und Firmen der Teilnehmer. Ticket-Codes liegen nicht auf dem Gerät (nur Fingerabdrücke). Beim Abmelden werden sie gelöscht. Sonst löschen sie sich 7 Tage nach der Veranstaltung selbst, oder per „Daten auf diesem Gerät löschen".', 'multichannel' ); ?></p>
	</section>
</div>
</main>
<script>window.MC_SCAN = <?php echo wp_json_encode( $cfg ); ?>;</script>
<script src="<?php echo esc_url( MC_URL . 'assets/scanner-offline.js?v=' . MC_VERSION ); ?>"></script>
<script src="<?php echo esc_url( MC_URL . 'assets/scanner.js?v=' . MC_VERSION ); ?>"></script>
<script src="<?php echo esc_url( MC_URL . 'assets/scanner-ui.js?v=' . MC_VERSION ); ?>"></script>
</body>
</html>
		<?php
		exit;
	}

	// jsQR optional, in kleinen Teilen > assets/vendor/jsqr.partN.js (wegen FTP-Grenze)
	private static function jsqr_parts(): array {
		$out = array();
		for ( $i = 1; $i <= 40; $i++ ) {
			if ( file_exists( MC_DIR . 'assets/vendor/jsqr.part' . $i . '.js' ) ) {
				$out[] = MC_URL . 'assets/vendor/jsqr.part' . $i . '.js?v=' . MC_VERSION;
			}
		}
		return $out;
	}
}
