<?php
defined( 'ABSPATH' ) || exit;

/* Eigene Agenda [mc_agenda] - Vorträge antippen, Agenda als PNG, teilen, Kalender-Datei oder PDF
   Auswahl ist dieselbe wie beim Merken im Programm (Browser bzw. Benutzerkonto) */
class MC_Agenda {

	public static function init(): void {
		add_shortcode( 'mc_agenda', array( __CLASS__, 'render' ) );
	}

	// Farben pro Stage, Reihenfolge der Stages
	private static function accents(): array {
		return array( MC_Colors::hex( 'primary-light', '#e6267f' ), '#8b5cf6', '#19c3d6', '#ffb020', '#4ade80', '#fb7185' );
	}

	public static function render( $atts = array() ): string {
		unset( $atts );
		$stages = array();
		$col    = self::accents();
		foreach ( MC_Program::stages() as $i => $st ) {
			$stages[ (int) $st['id'] ] = array( 'name' => (string) $st['name'], 'color' => $col[ $i % count( $col ) ] );
		}
		$names = array();
		foreach ( $stages as $id => $s ) {
			$names[ $s['name'] ] = $s['color'];
		}
		$rows = array();
		foreach ( MC_MyProgram::all() as $r ) {
			$r['color'] = $names[ $r['stage'] ] ?? MC_Colors::hex( 'primary-light', '#e6267f' );
			$rows[]     = $r;
		}
		if ( empty( $rows ) ) {
			return '<p>' . esc_html__( 'Das Programm wird bald veröffentlicht.', 'multichannel' ) . '</p>';
		}
		wp_enqueue_style( 'mc-agenda', MC_URL . 'assets/agenda.css', array(), MC_VERSION );
		wp_enqueue_script( 'mc-agenda-img', MC_URL . 'assets/agenda-img.js', array(), MC_VERSION, true );
		wp_enqueue_script( 'mc-agenda', MC_URL . 'assets/agenda.js', array( 'mc-agenda-img' ), MC_VERSION, true );
		MC_Favs::script_config( 'mc-agenda' );
		$date = MC_Event::date_iso();
		$cfg  = array(
			'sessions' => $rows,
			'stages'   => array_values( $stages ),
			'post'     => esc_url_raw( admin_url( 'admin-post.php' ) ),
			'event'    => array(
				'name' => MC_Event::name(),
				'date' => MC_Event::date_de(),
				'loc'  => MC_Event::location(),
				'tag'  => '#' . ltrim( MC_Event::short(), '#' ),
				'year' => MC_Event::title_year(),
				'host' => MC_Event::host(),
			),
		);
		ob_start();
		?>
		<div class="mc-ag" id="mc-ag" data-cfg="<?php echo esc_attr( wp_json_encode( $cfg ) ); ?>">
			<div class="mc-ag-top">
				<ol class="mc-ag-steps">
					<li><b>1</b> <?php esc_html_e( 'Vorträge antippen', 'multichannel' ); ?></li>
					<li><b>2</b> <?php esc_html_e( 'Agenda erstellen', 'multichannel' ); ?></li>
					<li><b>3</b> <?php esc_html_e( 'Speichern & teilen', 'multichannel' ); ?></li>
				</ol>
				<div class="mc-ag-chips" id="mc-ag-chips" role="group" aria-label="<?php esc_attr_e( 'Bühne wählen', 'multichannel' ); ?>"></div>
			</div>
			<div class="mc-ag-list" id="mc-ag-list"></div>
			<div class="mc-ag-bar" id="mc-ag-bar">
				<div class="mc-ag-count"><strong id="mc-ag-n">0</strong> <span id="mc-ag-nl"><?php esc_html_e( 'Vorträge ausgewählt', 'multichannel' ); ?></span><em id="mc-ag-warn" hidden></em></div>
				<div class="mc-ag-act">
					<button type="button" class="mc-ag-ghost" id="mc-ag-clear"><?php esc_html_e( 'Leeren', 'multichannel' ); ?></button>
					<button type="button" class="mc-ag-go" id="mc-ag-make" disabled><span class="mc-ag-ico" aria-hidden="true"></span><?php esc_html_e( 'Agenda erstellen', 'multichannel' ); ?></button>
				</div>
			</div>
			<dialog class="mc-ag-dlg" id="mc-ag-dlg" aria-label="<?php esc_attr_e( 'Deine Agenda', 'multichannel' ); ?>">
				<div class="mc-ag-dlg-in">
					<button type="button" class="mc-ag-x" id="mc-ag-close" aria-label="<?php esc_attr_e( 'Schließen', 'multichannel' ); ?>">×</button>
					<h3><?php esc_html_e( 'Deine Agenda', 'multichannel' ); ?></h3>
					<label class="mc-ag-name"><?php esc_html_e( 'Dein Name (optional, kommt aufs Bild)', 'multichannel' ); ?><input type="text" id="mc-ag-name" maxlength="40" autocomplete="name"></label>
					<div class="mc-ag-prev" id="mc-ag-prev"><span><?php esc_html_e( 'Wird erstellt …', 'multichannel' ); ?></span></div>
					<div class="mc-ag-dl">
						<button type="button" class="mc-ag-go" id="mc-ag-png"><?php esc_html_e( 'Als Bild speichern (PNG)', 'multichannel' ); ?></button>
						<button type="button" class="mc-ag-ghost" id="mc-ag-share" hidden><?php esc_html_e( 'Teilen', 'multichannel' ); ?></button>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="mc_myprog_ics"><input type="hidden" name="ids" value=""><button type="submit" class="mc-ag-ghost"><?php esc_html_e( 'Kalender (.ics)', 'multichannel' ); ?></button></form>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="mc_myprog_pdf"><input type="hidden" name="ids" value=""><button type="submit" class="mc-ag-ghost">PDF</button></form>
						<button type="button" class="mc-ag-ghost" id="mc-ag-link"><?php esc_html_e( 'Agenda teilen (Link)', 'multichannel' ); ?></button>
					</div>
					<p class="mc-ag-msg" id="mc-ag-msg" role="status"></p>
				</div>
			</dialog>
			<noscript><p><?php esc_html_e( 'Für die Agenda wird JavaScript gebraucht.', 'multichannel' ); ?></p></noscript>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
