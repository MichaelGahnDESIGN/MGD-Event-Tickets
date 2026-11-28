<?php
defined( 'ABSPATH' ) || exit;

// SharePic-Generator [mc_sharepic]: Foto laden, Ausschnitt, Rahmen drüber, PNG
// läuft komplett im Browser (kein Upload), Rahmen/Hashtags/Text in Multichannel > Einstellungen
class MC_Sharepic {

	// Standard-Rahmen 2027 wenn in Einstellungen nix gewählt

	public static function init(): void {
		add_shortcode( 'mc_sharepic', array( __CLASS__, 'render' ) );
		add_shortcode( 'mc_sharepic_hero', array( __CLASS__, 'hero' ) );
		add_action( 'admin_post_mc_save_sharepic', array( __CLASS__, 'save' ) );
	}

	// Bild in Mediathek per Dateiname finden (0 = nicht da)
	private static function by_file( string $name, string $ext = '' ): int {
		if ( '' === $name ) {
			return 0; // öffentliche Ausgabe: kein Standard-Rahmen
		}
		global $wpdb;
		$like  = '%/' . $wpdb->esc_like( $name ) . ( '' !== $ext ? '%' . $wpdb->esc_like( '.' . $ext ) : '' ); // mit $ext: Name + irgendwas + Endung, neueste gewinnt (z.B. -cartoon.webp)
		$found = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value LIKE %s ORDER BY post_id DESC LIMIT 1", $like ) ); // phpcs:ignore WordPress.DB
		return (int) $found;
	}

	// Rahmen-Bild ID (Mediathek), 0 = keins gefunden
	public static function frame_id(): int {
		$id = (int) MC_DB::setting( 'sharepic_frame', 0 );
		return $id && wp_attachment_is_image( $id ) ? $id : self::by_file( (string) ( mc_edition( 'sharepic' )[0] ?? '' ) );
	}

	// Beispiel-SharePic Hero (webp) + Teilen (jpg, Vorschaubild FB/LinkedIn)
	public static function demo_url( string $ext = 'webp' ): string {
		$id = self::by_file( (string) ( mc_edition( 'sharepic' )[1] ?? '' ), $ext );
		return $id ? (string) wp_get_attachment_url( $id ) : '';
	}

	public static function frame_url(): string {
		$id = self::frame_id();
		return $id ? (string) wp_get_attachment_url( $id ) : '';
	}

	public static function tags(): string {
		$t = trim( (string) MC_DB::setting( 'sharepic_tags', '' ) );
		return '' !== $t ? $t : MC_Event::hashtags();
	}

	// Beitragstext, {tags} = Platzhalter
	public static function text(): string {
		$t = trim( (string) MC_DB::setting( 'sharepic_text', '' ) );
		if ( '' === $t ) {
			$t = 'Ich bin dabei! MEET ME AT ' . MC_Event::name() . ' am ' . MC_Event::date_de() . ' im ' . MC_Event::venue() . ' in ' . MC_Event::city() . '. Tickets und Infos: ' . home_url( '/' ) . ' {tags}';
		}
		return str_replace( '{tags}', self::tags(), $t );
	}

	public static function file_name(): string {
		return preg_replace( '/[^A-Za-z0-9_-]/', '', MC_Event::short() ) . '_Sharepic.png';
	}

	// CSS + JS laden
	private static function assets(): void {
		wp_enqueue_style( 'mc-sharepic', MC_URL . 'assets/sharepic.css', array(), MC_VERSION );
		wp_enqueue_script( 'mc-sharepic', MC_URL . 'assets/sharepic.js', array(), MC_VERSION, true );
	}

	// Teilen-Links nach Shariff-Prinzip: normale Links, kein Fremd-Skript, kein Tracking
	// erst beim Klick geht der Besucher zum Netzwerk, vorher fließt nix ab
	private static function share_links(): array {
		$url  = (string) get_permalink();
		$text = self::text();
		$u    = rawurlencode( $url );
		$t    = rawurlencode( $text );
		return array(
			'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . $u,
			'LinkedIn' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $u,
			'WhatsApp' => 'https://api.whatsapp.com/send?text=' . rawurlencode( $text . ' ' . $url ),
			'Threads'  => 'https://www.threads.net/intent/post?text=' . rawurlencode( $text . ' ' . $url ),
			'E-Mail'   => 'mailto:?subject=' . rawurlencode( 'Ich bin beim ' . MC_Event::name() . ' dabei' ) . '&body=' . rawurlencode( $text . "\n" . $url ),
		);
	}

	// Hero: schwebende Beispiel-Karte, Neigung (Maus/Finger), Glanz + Leuchten
	public static function hero(): string {
		self::assets();
		$img = self::demo_url( 'webp' );
		ob_start();
		?>
		<div class="mc-sph">
			<div class="mc-sph-text">
				<p class="mc-sph-kicker">MEET ME AT <span>#<?php echo esc_html( ltrim( MC_Event::short(), '#' ) ); ?></span></p>
				<h1><?php esc_html_e( 'Zeig, dass du dabei bist', 'multichannel' ); ?></h1>
				<p class="mc-sph-lead"><?php echo esc_html( sprintf( /* translators: 1 Name, 2 Datum, 3 Ort, 4 Stadt */ __( 'Erstelle in 30 Sekunden dein persönliches SharePic für den %1$s am %2$s im %3$s in %4$s und teile es mit deinem Netzwerk.', 'multichannel' ), MC_Event::name(), MC_Event::date_de(), MC_Event::venue(), MC_Event::city() ) ); ?></p>
				<p><a class="mc-sph-cta" href="#mc-sharepic"><?php esc_html_e( 'Jetzt SharePic erstellen', 'multichannel' ); ?></a></p>
				<ul class="mc-sph-chips">
					<li><?php esc_html_e( 'Kostenlos', 'multichannel' ); ?></li>
					<li><?php esc_html_e( 'Dein Foto bleibt bei dir', 'multichannel' ); ?></li>
					<li><?php esc_html_e( 'Am Handy und am Rechner', 'multichannel' ); ?></li>
				</ul>
			</div>
			<?php if ( '' !== $img ) : ?>
			<div class="mc-sph-visual" aria-hidden="false">
				<span class="mc-sph-glow" aria-hidden="true"></span>
				<span class="mc-sph-ring" aria-hidden="true"></span>
				<div class="mc-sph-tilt">
					<div class="mc-sph-float">
						<img class="mc-sph-card" src="<?php echo esc_url( $img ); ?>" width="1080" height="1350" alt="<?php echo esc_attr( sprintf( /* translators: %s Name + Jahr */ __( 'Beispiel eines SharePics zum %s', 'multichannel' ), MC_Event::name_year() ) ); ?>" fetchpriority="high">
					</div>
				</div>
				<span class="mc-sph-pill p1" aria-hidden="true">#<?php echo esc_html( ltrim( MC_Event::short(), '#' ) ); ?></span>
				<span class="mc-sph-pill p2" aria-hidden="true"><?php echo esc_html( MC_Event::date_de() ); ?></span>
				<span class="mc-sph-pill p3" aria-hidden="true"><?php echo esc_html( MC_Event::city() ); ?></span>
			</div>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	public static function render(): string {
		$frame = self::frame_url();
		if ( '' === $frame ) {
			return current_user_can( 'mc_settings' )
				? '<p class="mc-pf-note">' . esc_html( str_replace( 'Multichannel', mc_brand(), __( 'SharePic: Es ist noch kein Rahmen gewählt (Multichannel > Einstellungen > SharePic).', 'multichannel' ) ) ) . '</p>'
				: '';
		}
		self::assets();
		ob_start();
		?>
		<div class="mc-sp" id="mc-sharepic" data-frame="<?php echo esc_url( $frame ); ?>" data-file="<?php echo esc_attr( self::file_name() ); ?>" data-text="<?php echo esc_attr( self::text() ); ?>">
			<div class="mc-sp-grid">
				<div class="mc-sp-side">
					<ol class="mc-sp-steps">
						<li><?php esc_html_e( 'Foto auswählen', 'multichannel' ); ?></li>
						<li><?php esc_html_e( 'Ausschnitt anpassen', 'multichannel' ); ?></li>
						<li><?php esc_html_e( 'Herunterladen und teilen', 'multichannel' ); ?></li>
					</ol>
					<label class="mc-sp-drop">
						<input type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="mc-sp-file">
						<span class="mc-sp-drop-ico" aria-hidden="true">+</span>
						<strong><?php esc_html_e( 'Foto auswählen', 'multichannel' ); ?></strong>
						<small><?php esc_html_e( 'oder hierher ziehen. Am besten ein Porträt-Foto (JPG oder PNG).', 'multichannel' ); ?></small>
					</label>
					<div class="mc-sp-ctrl" hidden>
						<label for="mc-sp-zoom"><?php esc_html_e( 'Zoom', 'multichannel' ); ?></label>
						<input type="range" id="mc-sp-zoom" class="mc-sp-zoom" min="100" max="300" value="100" aria-label="<?php esc_attr_e( 'Zoom', 'multichannel' ); ?>">
						<p class="mc-sp-hint"><?php esc_html_e( 'Tipp: Zieh das Foto mit Finger oder Maus an die richtige Stelle. Mit zwei Fingern oder dem Regler zoomst du.', 'multichannel' ); ?></p>
						<button type="button" class="mc-sp-btn mc-sp-ghost mc-sp-again"><?php esc_html_e( 'Anderes Foto nehmen', 'multichannel' ); ?></button>
					</div>
					<p class="mc-sp-priv"><?php esc_html_e( 'Datenschutz: Dein Foto bleibt auf deinem Gerät. Es wird nirgends hochgeladen oder gespeichert.', 'multichannel' ); ?></p>
				</div>
				<div class="mc-sp-main">
					<div class="mc-sp-stage">
						<canvas class="mc-sp-canvas" width="1080" height="1350" tabindex="0" role="img" aria-label="<?php esc_attr_e( 'Vorschau deines SharePics', 'multichannel' ); ?>"></canvas>
					</div>
					<div class="mc-sp-actions">
						<button type="button" class="mc-sp-btn mc-sp-dl" disabled><?php esc_html_e( 'SharePic herunterladen', 'multichannel' ); ?></button>
						<button type="button" class="mc-sp-btn mc-sp-ghost mc-sp-share" hidden><?php esc_html_e( 'Teilen', 'multichannel' ); ?></button>
					</div>
					<p class="mc-sp-msg" role="status" aria-live="polite"></p>
					<div class="mc-sp-cap">
						<label for="mc-sp-text"><?php esc_html_e( 'Vorschlag für deinen Beitrag', 'multichannel' ); ?></label>
						<textarea id="mc-sp-text" class="mc-sp-text" rows="3" readonly><?php echo esc_textarea( self::text() ); ?></textarea>
						<button type="button" class="mc-sp-btn mc-sp-ghost mc-sp-copy"><?php esc_html_e( 'Text kopieren', 'multichannel' ); ?></button>
					</div>

					<div class="mc-sp-share-box">
						<h3><?php esc_html_e( 'Direkt teilen', 'multichannel' ); ?></h3>
						<p class="mc-sp-hint"><?php esc_html_e( 'Beim Klick wird dein fertiges SharePic in die Zwischenablage gelegt und das Netzwerk öffnet sich. Dort im Beitrag einfach einfügen (Strg+V bzw. Cmd+V). Am Handy teilst du Bild und Text direkt über „Teilen“. Vorher werden keine Daten an ein Netzwerk gesendet.', 'multichannel' ); ?></p>
						<ul class="mc-sp-links">
							<?php foreach ( self::share_links() as $name => $href ) : ?>
								<li><a href="<?php echo esc_url( $href, array( 'https', 'mailto' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $name ); ?></a></li>
							<?php endforeach; ?>
						</ul>
						<p class="mc-sp-hint"><?php esc_html_e( 'Instagram: Bild herunterladen und in der App posten (am Handy geht das auch über „Teilen“).', 'multichannel' ); ?></p>
					</div>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	// Selbsttest: Rahmen da, Seite zeigt Generator, Dateien da
	public static function selftest(): array {
		$res   = array();
		$url   = self::frame_url();
		$res[] = array( '' !== $url, 'SharePic: Rahmen-Bild ist in der Mediathek gefunden' );
		$file  = $url ? get_attached_file( self::frame_id() ) : '';
		$size  = $file && file_exists( $file ) ? getimagesize( $file ) : false;
		$res[] = array( $size && 1080 === (int) $size[0] && 1350 === (int) $size[1] && 'image/png' === $size['mime'], 'SharePic: Rahmen ist ein PNG mit 1080 × 1350 Pixeln' );
		$html  = do_shortcode( '[mc_sharepic]' );
		$res[] = array( false !== strpos( $html, 'mc-sp-canvas' ) && false !== strpos( $html, 'data-frame="' ), 'SharePic: Shortcode zeigt den Generator' );
		$res[] = array( str_ends_with( self::file_name(), '_Sharepic.png' ) && false !== strpos( self::text(), self::tags() ), 'SharePic: Dateiname und Beitragstext sind gesetzt' );
		$res[] = array( '' !== self::demo_url( 'webp' ) && '' !== self::demo_url( 'jpg' ), 'SharePic: Beispiel-Grafik fürs Hero und zum Teilen ist da' );
		$res[] = array( 5 === count( self::share_links() ) && ! preg_match( '#twitter\.com|//x\.com#', implode( ' ', self::share_links() ) ), 'SharePic: Teilen-Links vorhanden, keiner führt zu X' );
		$res[] = array( file_exists( MC_DIR . 'assets/sharepic.js' ) && file_exists( MC_DIR . 'assets/sharepic.css' ), 'SharePic: Skript und Design-Datei liegen im Plugin' );
		return $res;
	}

	// Einstellungen speichern (Karte in Multichannel > Einstellungen)
	public static function save(): void {
		if ( ! current_user_can( 'mc_settings' ) ) {
			wp_die( esc_html__( 'Dafür fehlt dir das Recht.', 'multichannel' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mc_save_sharepic' );
		$cur = (array) get_option( 'mc_settings', MC_Install::default_settings() );
		$id  = isset( $_POST['sharepic_frame'] ) ? absint( $_POST['sharepic_frame'] ) : 0;
		if ( $id && ! wp_attachment_is_image( $id ) ) {
			$id = 0;
		}
		$tags = isset( $_POST['sharepic_tags'] ) ? sanitize_text_field( wp_unslash( $_POST['sharepic_tags'] ) ) : '';
		$text = isset( $_POST['sharepic_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['sharepic_text'] ) ) : '';
		update_option( 'mc_settings', array_merge( $cur, array( 'sharepic_frame' => $id, 'sharepic_tags' => $tags, 'sharepic_text' => $text ) ) );
		MC_DB::audit( 'sharepic_save', 'settings', 0 );
		MC_Actions::flash( 'ok', __( 'SharePic-Einstellungen gespeichert.', 'multichannel' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=mc-einstellungen' ) );
		exit;
	}
}
