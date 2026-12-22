<?php
defined( 'ABSPATH' ) || exit;

/* Programm im Frontend [mc_programm] (Tabs je Stage) oder [mc_programm layout="list"] (alle untereinander)
   stage="2" oder stage="Stage 2" zeigt nur eine Stage */
class MC_Program_Front {

	public static function init(): void {
		add_shortcode( 'mc_programm', array( __CLASS__, 'render' ) );
	}

	public static function render( $atts = array() ): string {
		// Überschrift Ebene: Seite Stages hat sonst nur eine H1 davor (kein Sprung H1 > H3)
		$hl     = (int) apply_filters( 'mc_prog_heading_level', is_page( 'stages' ) ? 2 : 3 );
		$a      = shortcode_atts( array( 'layout' => 'tabs', 'stage' => '', 'merken' => '1', 'mine' => '' ), (array) $atts, 'mc_programm' );
		$stages = array();
		foreach ( MC_Program::stages() as $st ) {
			if ( '' !== $a['stage'] && (string) $st['id'] !== (string) $a['stage'] && 0 !== strcasecmp( $st['name'], (string) $a['stage'] ) ) {
				continue;
			}
			$rows = MC_Program::sessions( (int) $st['id'], 'live' );
			// Eine angekündigte Bühne soll auch vor der Veröffentlichung ihrer Vorträge sichtbar sein.
			$stages[] = array( $st, $rows );
		}
		if ( empty( $stages ) ) {
			return '';
		}
		wp_enqueue_style( 'mc-program', MC_URL . 'assets/program.css', array(), MC_VERSION );
		MC_Profile_Session::enqueue_modal();
		$tabs = ( 'list' !== $a['layout'] && count( $stages ) > 1 );
		$compact = 'list' === $a['layout'];
		if ( $tabs ) {
			wp_enqueue_script( 'mc-program', MC_URL . 'assets/program.js', array(), MC_VERSION, true );
		}
		if ( $compact ) {
			wp_enqueue_script( 'mc-program-details', MC_URL . 'assets/program-details.js', array(), MC_VERSION, true );
		}
		$stars = ( '0' !== (string) $a['merken'] );
		if ( $stars ) {
			wp_enqueue_script( 'mc-myprogram', MC_URL . 'assets/myprogram.js', array(), MC_VERSION, true );
			MC_Favs::script_config();
		}
		$mine = '' !== (string) $a['mine'] ? (string) $a['mine'] : (string) MC_DB::setting( 'myprog_url', '/eigene-agenda-erstellen/' );
		static $n = 0;
		$uid      = 'mcp' . ( ++$n );
		ob_start();
		?>
		<div class="mc-prog<?php echo $tabs ? ' is-tabs' : ' is-list'; ?><?php echo $compact ? ' is-compact' : ''; ?>" id="<?php echo esc_attr( $uid ); ?>" style="--mc-stage-count:<?php echo esc_attr( min( 4, count( $stages ) ) ); ?>">
			<?php if ( $tabs ) : ?>
				<div class="mc-prog-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Stages', 'multichannel' ); ?>">
					<?php foreach ( $stages as $i => $s ) : ?>
						<button type="button" role="tab" id="<?php echo esc_attr( $uid . '-t' . $i ); ?>" aria-controls="<?php echo esc_attr( $uid . '-p' . $i ); ?>" aria-selected="<?php echo 0 === $i ? 'true' : 'false'; ?>" tabindex="<?php echo 0 === $i ? '0' : '-1'; ?>"><?php echo esc_html( $s[0]['name'] ); ?></button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php foreach ( $stages as $i => $s ) : ?>
				<section class="mc-prog-box" <?php echo $tabs ? 'role="tabpanel" id="' . esc_attr( $uid . '-p' . $i ) . '" aria-labelledby="' . esc_attr( $uid . '-t' . $i ) . '"' . ( 0 === $i ? '' : ' hidden' ) : ''; ?> <?php echo '' !== $s[0]['color'] ? 'style="--mc-stage:' . esc_attr( $s[0]['color'] ) . '"' : ''; ?>>
					<header class="mc-prog-head">
						<h<?php echo (int) $hl; ?>><?php echo esc_html( $s[0]['name'] ); ?></h<?php echo (int) $hl; ?>>
						<?php if ( ! empty( $s[1] ) && '' !== $s[0]['hours'] ) : ?><span><?php echo esc_html( $s[0]['hours'] ); ?></span><?php endif; ?>
					</header>
					<?php if ( empty( $s[1] ) ) : ?>
						<p class="mc-prog-empty"><?php esc_html_e( 'Das Programm dieser Bühne folgt.', 'multichannel' ); ?></p>
					<?php else : ?>
					<ul class="mc-prog-list">
						<?php foreach ( $s[1] as $row ) : ?>
							<?php $who = MC_Profile_Session::who_html( $row ); ?>
							<li class="mc-prog-row <?php echo esc_attr( 'break' === $row['kind'] ? 'is-break' : 'is-talk' ); ?>">
								<span class="mc-prog-time"><?php echo esc_html( MC_Program::time_text( $row ) ); ?></span>
								<div class="mc-prog-main">
									<?php if ( '' !== $who ) : ?><span class="mc-prog-who">(<?php echo $who; // phpcs:ignore WordPress.Security.EscapeOutput -- who_html escaped ?>)</span><?php endif; ?>
									<strong class="mc-prog-title"><?php echo esc_html( $row['title'] ); ?></strong>
									<?php if ( '' !== $row['note'] ) : ?><em class="mc-prog-note"><?php echo esc_html( $row['note'] ); ?></em><?php endif; ?>
									<?php if ( '' !== trim( (string) $row['description'] ) ) : ?>
										<p class="mc-prog-desc"><?php echo esc_html( $row['description'] ); ?></p>
										<?php if ( $compact ) : ?><button type="button" class="mc-prog-more" aria-haspopup="dialog" aria-controls="<?php echo esc_attr( $uid . '-details' ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s session title */ __( 'Mehr lesen: %s', 'multichannel' ), $row['title'] ) ); ?>" hidden><?php esc_html_e( 'Mehr lesen', 'multichannel' ); ?> <span aria-hidden="true">↗</span></button><?php endif; ?>
									<?php endif; ?>
									<?php $spk_links = array_values( array_filter( MC_Profile_Session::who_links( $row ), static fn( $l ) => '' !== $l[1] ) ); $star = $stars && 'break' !== $row['kind']; ?>
									<?php if ( $star || $spk_links ) : ?><div class="mc-prog-acts">
										<?php if ( $star ) : ?><button type="button" class="mc-star" data-id="<?php echo esc_attr( (int) $row['id'] ); ?>" aria-pressed="false">☆ <?php esc_html_e( 'Zur Agenda', 'multichannel' ); ?></button><?php endif; ?>
										<?php foreach ( $spk_links as $l ) : ?><a class="mc-spk-btn mc-who-link" href="<?php echo esc_url( $l[1] ); ?>"><?php echo count( $spk_links ) > 1 ? esc_html( sprintf( /* translators: %s speaker name */ __( 'Speaker: %s', 'multichannel' ), trim( explode( ' – ', $l[0] )[0] ) ) ) : esc_html__( 'Speaker', 'multichannel' ); ?></a><?php endforeach; ?>
									</div><?php endif; ?>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>
					<?php endif; ?>
				</section>
			<?php endforeach; ?>
			<?php if ( $compact ) : ?>
				<dialog class="mc-prog-details" id="<?php echo esc_attr( $uid . '-details' ); ?>" aria-labelledby="<?php echo esc_attr( $uid . '-details-title' ); ?>">
					<div class="mc-prog-details-in">
						<button type="button" class="mc-prog-details-close" aria-label="<?php esc_attr_e( 'Schließen', 'multichannel' ); ?>" autofocus>×</button>
						<p class="mc-prog-details-label"><?php esc_html_e( 'Programmpunkt', 'multichannel' ); ?></p>
						<h2 class="mc-prog-details-title" id="<?php echo esc_attr( $uid . '-details-title' ); ?>"></h2>
						<p class="mc-prog-details-meta"></p>
						<p class="mc-prog-details-speaker"></p>
						<div class="mc-prog-details-text"></div>
					</div>
				</dialog>
			<?php endif; ?>
			<?php if ( $stars ) : ?><p class="mc-prog-bar" id="mc-prog-bar" hidden><span class="mc-prog-count"></span><a class="mc-prog-btn" href="<?php echo esc_url( $mine ); ?>"><?php esc_html_e( 'Mein Programm ansehen', 'multichannel' ); ?></a></p><?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
