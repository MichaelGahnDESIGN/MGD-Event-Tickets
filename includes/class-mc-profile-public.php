<?php
defined( 'ABSPATH' ) || exit;

/* Profilseiten /speaker/name/ + /aussteller/name/, Liste [mc_profile_liste], Link aus Logo-Raster */
class MC_Profile_Public {

	private static $cur = null;
	private static $map = null;

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'rules' ) );
		add_filter( 'query_vars', array( __CLASS__, 'vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'route' ), 1 );
		add_shortcode( 'mc_profile_liste', array( __CLASS__, 'liste' ) );
		add_shortcode( 'mc_profile_view', array( __CLASS__, 'view' ) );
	}

	public static function rules(): void {
		add_rewrite_rule( '^(speaker|aussteller)/([^/]+)/?$', 'index.php?pagename=' . MC_Profile_Roles::PAGE_VIEW . '&mc_pk=$matches[1]&mc_prof=$matches[2]', 'top' );
	}

	public static function vars( array $v ): array {
		$v[] = 'mc_prof';
		$v[] = 'mc_pk';
		return $v;
	}

	// Logo im Raster > Profilseite, nur wenn Aussteller "Profilseite" gewählt hat
	public static function partner_url( int $partner_id ): string {
		if ( null === self::$map ) {
			self::$map = array();
			foreach ( MC_Profiles::all( MC_Profiles::EXHIBITOR, true ) as $p ) {
				if ( 'profile' === $p['mode'] && (int) $p['partner_id'] ) {
					self::$map[ (int) $p['partner_id'] ] = MC_Profiles::url( $p );
				}
			}
		}
		return self::$map[ $partner_id ] ?? '';
	}

	public static function reset(): void {
		self::$map = null;
	}

	// Seite läuft als normale Seite "profil-ansicht", damit Header/Footer/Design passen
	public static function route(): void {
		if ( ! is_page( MC_Profile_Roles::PAGE_VIEW ) ) {
			return;
		}
		$slug = (string) get_query_var( 'mc_prof' );
		$kind = 'speaker' === get_query_var( 'mc_pk' ) ? MC_Profiles::SPEAKER : MC_Profiles::EXHIBITOR;
		$p    = '' !== $slug ? MC_Profiles::by_slug( sanitize_title( $slug ), $kind ) : null;
		$draft_ok = $p && empty( $p['published'] ) && is_user_logged_in() && ( current_user_can( 'mc_manage_partners' ) || (int) get_current_user_id() === (int) $p['user_id'] );
		if ( $p && ! empty( $p['visible'] ) && empty( $p['published'] ) && ! is_user_logged_in() && '' !== (string) $p['name'] && ( MC_Profiles::SPEAKER === $kind || 'profile' === $p['mode'] ) ) { // Entwurf: erst anmelden, dann landet man im Profil
			nocache_headers();
			wp_safe_redirect( MC_Profiles::edit_url() );
			exit;
		}
		if ( ! $p || empty( $p['visible'] ) || ( empty( $p['published'] ) && ! $draft_ok ) || '' === (string) $p['name'] || ( MC_Profiles::EXHIBITOR === $kind && 'profile' !== $p['mode'] ) ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			return;
		}
		self::$cur = $p;
		if ( empty( $p['published'] ) ) {
			nocache_headers();
			add_filter( 'wp_robots', static fn( $r ) => array_merge( (array) $r, array( 'noindex' => true, 'nofollow' => true ) ) );
		}
		wp_enqueue_style( 'mc-profile', MC_URL . 'assets/profile.css', array(), MC_VERSION );
		add_filter( 'redirect_canonical', '__return_false' );
		if ( ! class_exists( 'RankMath' ) ) {
			add_filter( 'pre_get_document_title', array( __CLASS__, 'title' ), 99 ); // mit Rank Math macht MC_Seo den Titel
		}
		remove_action( 'wp_head', 'rel_canonical' );
		add_filter( 'rank_math/frontend/canonical', '__return_false' );
		add_filter( 'body_class', array( __CLASS__, 'body' ) );
		add_action( 'wp_head', array( __CLASS__, 'head' ), 1 );
	}

	// aktuelles Profil, wird von MC_Seo gebraucht
	public static function current(): ?array {
		return self::$cur;
	}

	public static function canon() {
		return self::$cur ? MC_Profiles::url( self::$cur ) : '';
	}

	public static function body( array $c ): array {
		$c[] = 'mc-pf-view';
		return $c;
	}

	// Platzhalter-Shortcode, zeigt das Profil
	public static function view(): string {
		return self::$cur ? self::page( self::$cur ) : '';
	}

	public static function title(): string {
		return self::$cur ? esc_html( self::$cur['name'] . ' – ' . get_bloginfo( 'name' ) ) : '';
	}

	public static function head(): void {
		$p = self::$cur;
		if ( ! $p ) {
			return;
		}
		$desc = wp_html_excerpt( (string) $p['text'], 160, '…' );
		echo '<link rel="canonical" href="' . esc_url( MC_Profiles::url( $p ) ) . '">' . "\n";
		if ( class_exists( 'RankMath' ) ) {
			return; // Titel/Text/Bild kommen dann über MC_Seo aus Rank Math, sonst doppelt
		}
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $p['name'] ) . '">' . "\n";
		$img = (int) $p['photo_id'] ? wp_get_attachment_image_url( (int) $p['photo_id'], 'large' ) : '';
		if ( $img ) {
			echo '<meta property="og:image" content="' . esc_url( $img ) . '">' . "\n";
		}
	}

	private static function src( int $id ): string {
		$u = $id ? (string) wp_get_attachment_image_url( $id, 'large' ) : '';
		return '' !== $u ? $u : ( $id ? (string) wp_get_attachment_url( $id ) : '' );
	}

	// Vortrag: was bestätigt im Programm steht, gilt. Ohne bestätigten Auftritt nur Titel des Speakers, nie Stage oder Zeit
	private static function talk( array $p ): array {
		$list = array();
		foreach ( MC_Profile_Session::appearances( $p ) as $se ) {
			$st  = MC_Program::stage( (int) $se['stage_id'] );
			$row = array(
				'title' => (string) $se['title'],
				'stage' => $st ? (string) $st['name'] : '',
				'time'  => MC_Program::time_text( $se ),
				'sid'   => (int) $se['id'],
				'own'   => (int) $se['profile_id'] === (int) $p['id'],
				'desc'  => (string) $se['description'],
			);
			if ( $row['own'] ) { // eigener Vortrag zuerst, Panels usw. danach
				array_unshift( $list, $row );
			} else {
				$list[] = $row;
			}
		}
		if ( ! $list ) {
			return array( 'title' => (string) $p['talk_title'], 'stage' => '', 'time' => '', 'sid' => 0, 'own' => true, 'desc' => '', 'more' => array() );
		}
		$t         = array_shift( $list );
		$t['more'] = $list;
		return $t;
	}

	// eigenes Profil? Nur dann gibt es den Bearbeiten-Knopf (nie bei fremden Profilen)
	private static function is_owner( array $p ): bool {
		if ( ! is_user_logged_in() || (int) $p['user_id'] !== get_current_user_id() ) {
			return false;
		}
		return in_array( (string) $p['kind'], MC_Profiles::kinds_of( wp_get_current_user() ), true );
	}

	// Link zum Editor, bei Konto mit zwei Rollen erst auf diese Rolle umschalten
	private static function own_edit_url( array $p ): string {
		return MC_Profiles::role_of( wp_get_current_user() ) === (string) $p['kind'] ? MC_Profiles::edit_url() : MC_Profile_Link::switch_url( (string) $p['kind'] );
	}

	private static function page( array $p ): string {
		$spk   = MC_Profiles::SPEAKER === $p['kind'];
		$photo = self::src( (int) $p['photo_id'] );
		$logo  = self::src( (int) $p['logo_id'] );
		if ( '' === $logo && ! $spk && (int) $p['partner_id'] && ( $pt = MC_Partners::get( (int) $p['partner_id'] ) ) ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition
			$logo = MC_Partners::logo_src( $pt );
		}
		$soc   = MC_Profiles::links( $p );
		$ev    = MC_Event::name();
		$talk  = $spk ? self::talk( $p ) : array( 'title' => '', 'stage' => '', 'time' => '', 'sid' => 0, 'own' => true, 'desc' => '', 'more' => array() );
		$tdesc = $talk['own'] ? (string) ( $p['talk_desc'] ?? '' ) : wpautop( esc_html( $talk['desc'] ) ); // fremd angelegter Programmpunkt bringt seinen eigenen Text mit
		$has_t = '' !== $talk['title'] || '' !== $talk['stage'] || '' !== $talk['time'] || '' !== (string) $p['talk_link'] || '' !== trim( $tdesc );
		$draft = empty( $p['published'] );
		ob_start();
		?>
		<article class="mc-pf-page">
			<?php if ( $draft ) : ?><p class="mc-pf-draft"><strong><?php esc_html_e( 'Entwurf', 'multichannel' ); ?></strong> – <?php echo esc_html( MC_Event::t( __( 'Diese Seite ist noch nicht öffentlich. Nur du und das {team} sehen sie. Das Team veröffentlicht sie nach der Prüfung.', 'multichannel' ) ) ); ?></p><?php endif; ?>
			<header class="mc-pf-hero">
				<div class="mc-pf-hero-in">
					<?php if ( $spk ) : ?>
						<span class="mc-pf-ring"><?php if ( $photo ) : ?><img class="mc-pf-photo" src="<?php echo esc_url( $photo ); ?>" alt="<?php echo esc_attr( $p['name'] ); ?>"><?php else : ?><span class="mc-pf-photo mc-pf-ini" aria-hidden="true"><?php echo esc_html( mb_substr( $p['name'], 0, 1 ) ); ?></span><?php endif; ?></span>
					<?php elseif ( $logo ) : ?>
						<span class="mc-pf-logo-box"><img src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( $p['name'] ); ?>"></span>
					<?php endif; ?>
					<div class="mc-pf-head">
						<p class="mc-pf-kicker"><?php echo esc_html( ( $spk ? __( 'Speaker', 'multichannel' ) : __( 'Aussteller', 'multichannel' ) ) . ' · ' . $ev ); ?></p>
						<h1><?php echo esc_html( $p['name'] ); ?></h1>
						<?php if ( $spk && '' !== $p['company'] ) : ?><p class="mc-pf-company"><?php echo esc_html( $p['company'] ); ?></p><?php endif; ?>
						<?php if ( $spk && ( '' !== $talk['stage'] || '' !== $talk['time'] ) ) : ?>
							<p class="mc-pf-chips"><?php if ( '' !== $talk['stage'] ) : ?><span class="mc-pf-chip"><?php echo esc_html( $talk['stage'] ); ?></span><?php endif; ?><?php if ( '' !== $talk['time'] ) : ?><span class="mc-pf-chip"><?php echo esc_html( $talk['time'] ); ?></span><?php endif; ?></p>
						<?php endif; ?>
						<?php if ( self::is_owner( $p ) ) : ?><p class="mc-pf-own"><a class="mc-pf-btn" href="<?php echo esc_url( self::own_edit_url( $p ) ); ?>"><?php esc_html_e( 'Profil bearbeiten', 'multichannel' ); ?></a></p><?php endif; ?>
					</div>
				</div>
			</header>
			<div class="mc-pf-body">
				<div class="mc-pf-main-col">
					<?php if ( $spk && $has_t ) : ?>
						<section class="mc-pf-talk-card">
							<p class="mc-pf-card-kicker"><?php esc_html_e( 'Vortrag', 'multichannel' ); ?></p>
							<?php if ( '' !== $talk['title'] ) : ?><h2><?php echo esc_html( $talk['title'] ); ?></h2><?php endif; ?>
							<?php if ( '' !== $talk['stage'] || '' !== $talk['time'] ) : ?>
								<ul class="mc-pf-facts">
									<?php if ( '' !== $talk['stage'] ) : ?><li><span><?php esc_html_e( 'Stage', 'multichannel' ); ?></span><strong><?php echo esc_html( $talk['stage'] ); ?></strong></li><?php endif; ?>
									<?php if ( '' !== $talk['time'] ) : ?><li><span><?php esc_html_e( 'Zeit', 'multichannel' ); ?></span><strong><?php echo esc_html( $talk['time'] ); ?></strong></li><?php endif; ?>
								</ul>
							<?php endif; ?>
							<?php if ( '' !== trim( $tdesc ) ) : ?><div class="mc-pf-talk-desc"><?php echo MC_Profile_Text::html( $tdesc ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div><?php endif; ?>
							<?php if ( (int) $talk['sid'] ) : // Zur Agenda hinzufügen, wie auf der Stage-Seite
								wp_enqueue_style( 'mc-program', MC_URL . 'assets/program.css', array(), MC_VERSION );
								wp_enqueue_script( 'mc-myprogram', MC_URL . 'assets/myprogram.js', array(), MC_VERSION, true );
								MC_Favs::script_config();
								$mine = (string) MC_DB::setting( 'myprog_url', '/eigene-agenda-erstellen/' ); ?>
								<p class="mc-pf-agenda"><button type="button" class="mc-star" data-id="<?php echo esc_attr( (int) $talk['sid'] ); ?>" aria-pressed="false">☆ <?php esc_html_e( 'Zur Agenda', 'multichannel' ); ?></button> <a href="<?php echo esc_url( $mine ); ?>"><?php esc_html_e( 'Meine Agenda ansehen', 'multichannel' ); ?></a></p>
							<?php endif; ?>
							<?php if ( '' !== (string) $p['talk_link'] ) : ?><a class="mc-pf-btn" href="<?php echo esc_url( $p['talk_link'] ); ?>" target="_blank" rel="noopener noreferrer nofollow"><?php echo esc_html( '' !== (string) $p['talk_link_label'] ? $p['talk_link_label'] : __( 'Downloads zum Vortrag', 'multichannel' ) ); ?></a><?php endif; ?>
						</section>
					<?php endif; ?>
					<?php foreach ( $talk['more'] as $more ) : // weitere bestätigte Auftritte (Panel, zweiter Vortrag) ?>
						<section class="mc-pf-talk-card">
							<p class="mc-pf-card-kicker"><?php esc_html_e( 'Auch im Programm', 'multichannel' ); ?></p>
							<h2><?php echo esc_html( $more['title'] ); ?></h2>
							<?php if ( '' !== $more['stage'] || '' !== $more['time'] ) : ?>
								<ul class="mc-pf-facts">
									<?php if ( '' !== $more['stage'] ) : ?><li><span><?php esc_html_e( 'Stage', 'multichannel' ); ?></span><strong><?php echo esc_html( $more['stage'] ); ?></strong></li><?php endif; ?>
									<?php if ( '' !== $more['time'] ) : ?><li><span><?php esc_html_e( 'Zeit', 'multichannel' ); ?></span><strong><?php echo esc_html( $more['time'] ); ?></strong></li><?php endif; ?>
								</ul>
							<?php endif; ?>
							<p class="mc-pf-agenda"><button type="button" class="mc-star" data-id="<?php echo esc_attr( (int) $more['sid'] ); ?>" aria-pressed="false">☆ <?php esc_html_e( 'Zur Agenda', 'multichannel' ); ?></button></p>
						</section>
					<?php endforeach; ?>
					<?php if ( '' !== trim( (string) $p['text'] ) ) : ?>
						<div class="mc-pf-text"><?php echo MC_Profile_Text::html( (string) $p['text'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
					<?php endif; ?>
				</div>
				<aside class="mc-pf-side">
					<?php if ( $spk && $logo ) : ?><span class="mc-pf-logo-box small"><img src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( $p['company'] ); ?>"></span><?php endif; ?>
					<?php if ( '' !== $p['website'] ) : ?><a class="mc-pf-btn" href="<?php echo esc_url( $p['website'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Zur Website', 'multichannel' ); ?></a><?php endif; ?>
					<?php if ( $soc ) : ?>
						<ul class="mc-pf-soc-list">
							<?php foreach ( MC_Profiles::socials() as $k => $s ) : ?>
								<?php if ( ! empty( $soc[ $k ] ) ) : ?><li><a href="<?php echo esc_url( $soc[ $k ] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $s[0] ); ?></a></li><?php endif; ?>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</aside>
			</div>
			<p class="mc-pf-back"><a href="<?php echo esc_url( home_url( $spk ? '/speaker/' : '/#aussteller' ) ); ?>">← <?php echo esc_html( $spk ? __( 'Alle Speaker', 'multichannel' ) : __( 'Alle Aussteller', 'multichannel' ) ); ?></a></p>
		</article>
		<?php
		return (string) ob_get_clean();
	}

	// Leer-Zustand als schöne Karte (Symbol, Text, Link zum Programm)
	private static function empty_box( string $kind, string $text ): string {
		wp_enqueue_style( 'mc-profile-empty', MC_URL . 'assets/profile-empty.css', array(), (string) filemtime( MC_DIR . 'assets/profile-empty.css' ) );
		$spk = MC_Profiles::SPEAKER === $kind;
		$ico = $spk
			? '<svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3M8.5 21h7"/></svg>'
			: '<svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 9l1.5-5h15L21 9M4 9v11h16V9M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0M10 20v-6h4v6"/></svg>';
		return '<div class="mc-pf-empty" role="status"><span class="mc-pf-empty-ico">' . $ico . '</span>'
			. '<p class="mc-pf-empty-eye">' . esc_html__( 'Bald hier', 'multichannel' ) . '</p>'
			. '<p class="mc-pf-empty-t">' . esc_html( $text ) . '</p>'
			. '<p class="mc-pf-empty-s">' . esc_html__( 'Schau bald wieder vorbei. Bis dahin lohnt sich ein Blick ins Programm.', 'multichannel' ) . '</p>'
			. '<a class="mc-pf-empty-btn" href="' . esc_url( home_url( '/stages/' ) ) . '">' . esc_html__( 'Zum Programm', 'multichannel' ) . '</a></div>';
	}

	// Liste [mc_profile_liste kind="speaker"]
	// Zeile unter dem Namen: Vortrag, Stage, Zeit (nur bestätigte Programmpunkte)
	private static function talk_line( array $p ): string {
		$t = self::talk( $p );
		if ( ! (int) $t['sid'] ) {
			return '';
		}
		$out = '';
		foreach ( array_merge( array( $t ), $t['more'] ) as $a ) {
			$meta = trim( $a['stage'] . ( '' !== $a['stage'] && '' !== $a['time'] ? ' · ' : '' ) . $a['time'] );
			$out .= '<span class="mc-pf-talkline"><em>' . esc_html( $a['title'] ) . '</em>' . ( '' !== $meta ? '<span>' . esc_html( $meta ) . '</span>' : '' ) . '</span>';
		}
		return $out;
	}

	public static function liste( $atts = array() ): string {
		$a    = shortcode_atts( array( 'kind' => 'speaker', 'leer' => '' ), (array) $atts, 'mc_profile_liste' );
		$kind = 'exhibitor' === $a['kind'] ? MC_Profiles::EXHIBITOR : MC_Profiles::SPEAKER;
		$rows = array_filter(
			MC_Profiles::all( $kind, true ),
			static function ( $p ) {
				return MC_Profiles::SPEAKER === $p['kind'] || 'profile' === $p['mode'];
			}
		);
		if ( ! $rows ) {
			return '' !== $a['leer'] ? self::empty_box( $kind, (string) $a['leer'] ) : ''; // Karte wenn noch keiner da
		}
		wp_enqueue_style( 'mc-profile', MC_URL . 'assets/profile.css', array(), MC_VERSION );
		$out = '<ul class="mc-pf-grid">';
		foreach ( $rows as $p ) {
			$img = self::src( (int) ( MC_Profiles::SPEAKER === $kind ? $p['photo_id'] : $p['logo_id'] ) );
			$out .= '<li><a href="' . esc_url( MC_Profiles::url( $p ) ) . '">'
				. ( $img ? '<img src="' . esc_url( $img ) . '" alt="" loading="lazy">' : '<span class="mc-pf-ini" aria-hidden="true">' . esc_html( mb_substr( $p['name'], 0, 1 ) ) . '</span>' )
				. '<strong>' . esc_html( $p['name'] ) . '</strong>'
				. ( '' !== $p['company'] && MC_Profiles::SPEAKER === $kind ? '<small>' . esc_html( $p['company'] ) . '</small>' : '' )
				. ( MC_Profiles::SPEAKER === $kind ? self::talk_line( $p ) : '' )
				. '</a></li>';
		}
		return $out . '</ul>';
	}
}
