<?php
defined( 'ABSPATH' ) || exit;

/* "Mein Programm" - Merken im Browser, Kalender-Datei (.ics) + PDF */
class MC_MyProgram {

	public static function init(): void {
		add_shortcode( 'mc_mein_programm', array( __CLASS__, 'render' ) );
		foreach ( array( 'ics', 'pdf' ) as $f ) {
			add_action( 'admin_post_nopriv_mc_myprog_' . $f, array( __CLASS__, $f ) );
			add_action( 'admin_post_mc_myprog_' . $f, array( __CLASS__, $f ) );
		}
	}

	// alle sichtbaren Programmpunkte (öffentliche Daten) für Anzeige + Downloads
	public static function all(): array {
		$names = wp_list_pluck( MC_Program::stages(), 'name', 'id' );
		$out   = array();
		foreach ( MC_Program::sessions( 0, 'live' ) as $s ) {
			if ( 'break' === $s['kind'] ) {
				continue;
			}
			$out[ (int) $s['id'] ] = array(
				'id'    => (int) $s['id'],
				'stage' => (string) ( $names[ $s['stage_id'] ] ?? '' ),
				'time'  => MC_Program::time_text( $s ),
				'start' => $s['starts_at'] ? substr( $s['starts_at'], 11, 5 ) : '',
				'end'   => $s['ends_at'] ? substr( $s['ends_at'], 11, 5 ) : '',
				'title' => (string) $s['title'],
				'who'   => MC_Program::speakers_text( $s ),
				'links' => MC_Profile_Session::who_links( $s ),
				'note'  => (string) $s['note'],
			);
		}
		return $out;
	}

	public static function render( $atts = array() ): string {
		wp_enqueue_style( 'mc-program', MC_URL . 'assets/program.css', array(), MC_VERSION );
		wp_enqueue_script( 'mc-myprogram', MC_URL . 'assets/myprogram.js', array(), MC_VERSION, true );
		MC_Profile_Session::enqueue_modal();
		MC_Favs::script_config();
		$cfg = array(
			'sessions' => array_values( self::all() ),
			'post'     => esc_url_raw( admin_url( 'admin-post.php' ) ),
			'i18n'     => array(
				'empty'    => __( 'Noch nichts gemerkt. Im Programm auf „Zur Agenda“ klicken.', 'multichannel' ),
				'conflict' => __( 'Überschneidet sich mit einem anderen Programmpunkt', 'multichannel' ),
				'remove'   => __( 'Entfernen', 'multichannel' ),
				'copied'   => __( 'Link kopiert', 'multichannel' ),
				'shared'   => __( 'Dieser Link enthält eine Programmauswahl.', 'multichannel' ),
				'take'     => __( 'Diese Auswahl übernehmen', 'multichannel' ),
			),
		);
		ob_start();
		?>
		<div class="mc-mine" id="mc-mine" data-cfg="<?php echo esc_attr( wp_json_encode( $cfg ) ); ?>">
			<div class="mc-mine-bar">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="mc-mine-ics"><input type="hidden" name="action" value="mc_myprog_ics"><input type="hidden" name="ids" value=""><button class="mc-btn" type="submit"><?php esc_html_e( 'Kalender-Datei (.ics)', 'multichannel' ); ?></button></form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="mc-mine-pdf"><input type="hidden" name="action" value="mc_myprog_pdf"><input type="hidden" name="ids" value=""><button class="mc-btn" type="submit"><?php esc_html_e( 'PDF', 'multichannel' ); ?></button></form>
				<button class="mc-btn mc-btn-ghost" type="button" id="mc-mine-share"><?php esc_html_e( 'Link teilen', 'multichannel' ); ?></button>
				<button class="mc-btn mc-btn-ghost" type="button" id="mc-mine-clear"><?php esc_html_e( 'Liste leeren', 'multichannel' ); ?></button>
			</div>
			<p class="mc-mine-note" id="mc-mine-note" hidden></p>
			<ol class="mc-mine-list" id="mc-mine-list"></ol>
			<noscript><p><?php esc_html_e( 'Für „Mein Programm" wird JavaScript gebraucht. Die Auswahl bleibt nur in deinem Browser gespeichert.', 'multichannel' ); ?></p></noscript>
			<?php if ( is_user_logged_in() ) : ?>
				<p class="mc-mine-hint"><?php esc_html_e( 'Deine Auswahl ist in deinem Konto gespeichert und auf allen Geräten da, auf denen du angemeldet bist.', 'multichannel' ); ?></p>
			<?php else : ?>
				<p class="mc-mine-hint"><?php esc_html_e( 'Deine Auswahl bleibt in diesem Browser.', 'multichannel' ); ?> <a href="<?php echo esc_url( wp_login_url( get_permalink() ? get_permalink() : home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Jetzt anmelden', 'multichannel' ); ?></a> <?php esc_html_e( 'und dauerhaft speichern (auch am Handy und Laptop).', 'multichannel' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	// ids aus Formular, nur Zahlen, max 200
	private static function ids(): array {
		$raw = isset( $_REQUEST['ids'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['ids'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- öffentliche, nur lesende Daten
		$ids = array_slice( array_values( array_unique( array_filter( array_map( 'absint', explode( ',', $raw ) ) ) ) ), 0, 200 );
		$all = self::all();
		$out = array();
		foreach ( $ids as $id ) {
			if ( isset( $all[ $id ] ) ) {
				$out[] = $all[ $id ];
			}
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return array( $a['start'], $a['stage'] ) <=> array( $b['start'], $b['stage'] );
			}
		);
		return $out;
	}

	// Bremse 30 Downloads/Min pro Adresse
	private static function limit(): void {
		$k = 'mc_mp_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
		$n = (int) get_transient( $k );
		if ( $n >= 30 ) {
			wp_die( esc_html__( 'Zu viele Anfragen. Bitte in einer Minute noch einmal.', 'multichannel' ), '', array( 'response' => 429 ) );
		}
		set_transient( $k, $n + 1, MINUTE_IN_SECONDS );
	}

	private static function esc( string $s ): string {
		return str_replace( array( '\\', ';', ',', "\r", "\n" ), array( '\\\\', '\;', '\,', '', '\n' ), $s );
	}

	public static function ics(): void {
		self::limit();
		$rows = self::ids();
		$day  = str_replace( '-', '', MC_Event::date_iso() );
		$loc  = (string) MC_DB::setting( 'event_location', '' );
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$l    = array(
			'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//' . MC_Event::name() . '//Mein Programm//DE', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
			'BEGIN:VTIMEZONE', 'TZID:Europe/Berlin',
			'BEGIN:DAYLIGHT', 'TZOFFSETFROM:+0100', 'TZOFFSETTO:+0200', 'TZNAME:CEST', 'DTSTART:19700329T020000', 'RRULE:FREQ=YEARLY;BYMONTH=3;BYDAY=-1SU', 'END:DAYLIGHT',
			'BEGIN:STANDARD', 'TZOFFSETFROM:+0200', 'TZOFFSETTO:+0100', 'TZNAME:CET', 'DTSTART:19701025T030000', 'RRULE:FREQ=YEARLY;BYMONTH=10;BYDAY=-1SU', 'END:STANDARD',
			'END:VTIMEZONE',
		);
		foreach ( $rows as $r ) {
			if ( '' === $r['start'] ) {
				continue;
			}
			$st  = str_replace( ':', '', $r['start'] ) . '00';
			$en  = '' !== $r['end'] ? str_replace( ':', '', $r['end'] ) . '00' : gmdate( 'His', strtotime( '2000-01-01 ' . $r['start'] . ' +30 minutes' ) );
			$l[] = 'BEGIN:VEVENT';
			$l[] = 'UID:mc-session-' . (int) $r['id'] . '@' . $host;
			$l[] = 'DTSTAMP:' . gmdate( 'Ymd\THis\Z' );
			$l[] = 'DTSTART;TZID=Europe/Berlin:' . $day . 'T' . $st;
			$l[] = 'DTEND;TZID=Europe/Berlin:' . $day . 'T' . $en;
			$l[] = 'SUMMARY:' . self::esc( $r['title'] );
			$l[] = 'LOCATION:' . self::esc( trim( $r['stage'] . ( '' !== $loc ? ', ' . $loc : '' ) ) );
			$d   = trim( ( '' !== $r['who'] ? $r['who'] . "\n" : '' ) . $r['note'] );
			if ( '' !== $d ) {
				$l[] = 'DESCRIPTION:' . self::esc( $d );
			}
			$l[] = 'END:VEVENT';
		}
		$l[] = 'END:VCALENDAR';
		nocache_headers();
		header( 'Content-Type: text/calendar; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="mein-programm.ics"' );
		echo implode( "\r\n", $l ) . "\r\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- ics-Text, Felder maskiert
		exit;
	}

	// Zeilenumbruch nach Breite in pt
	private static function wrap( MC_PDF $pdf, string $text, float $size, float $max, bool $bold = false ): array {
		$lines = array();
		$cur   = '';
		foreach ( preg_split( '/\s+/u', trim( $text ) ) as $w ) {
			$try = '' === $cur ? $w : $cur . ' ' . $w;
			if ( $pdf->width( $try, $size, $bold ) > $max && '' !== $cur ) {
				$lines[] = $cur;
				$cur     = $w;
			} else {
				$cur = $try;
			}
		}
		if ( '' !== $cur ) {
			$lines[] = $cur;
		}
		return $lines ? $lines : array( '' );
	}

	public static function pdf(): void {
		self::limit();
		$rows = self::ids();
		$pdf  = new MC_PDF();
		$pdf->add_page();
		$y = 60;
		$head = function () use ( $pdf, &$y ) {
			$pdf->text( 50, $y, MC_Event::name() . ' – Mein Programm', 18, true );
			$date = (string) MC_DB::setting( 'event_date', '' );
			$pdf->text( 50, $y + 18, ( $date ? wp_date( 'd.m.Y', strtotime( $date ) ) . ', ' : '' ) . (string) MC_DB::setting( 'event_location', '' ), 10 );
			$pdf->line( 50, $y + 26, 545, $y + 26, 1 );
			$y += 48;
		};
		$head();
		if ( empty( $rows ) ) {
			$pdf->text( 50, $y, 'Noch keine Programmpunkte gemerkt.', 11 );
		}
		foreach ( $rows as $r ) {
			$tl    = self::wrap( $pdf, $r['title'], 11, 360, true );
			$wl    = '' !== $r['who'] ? self::wrap( $pdf, '(' . $r['who'] . ')', 9, 360 ) : array();
			// Links steht die Bühne 12 Punkte unter der Uhrzeit. Rechts folgen
			// auf die letzte Titelzeile ggf. die Speaker und der Hinweis.
			$details = count( $wl ) + ( '' !== $r['note'] ? 1 : 0 );
			$last_baseline = max( 12, ( count( $tl ) - 1 ) * 14 + $details * 12 );
			$line_offset = $last_baseline + 10;
			if ( $y + $line_offset > 790 ) {
				$pdf->add_page();
				$y = 60;
				$head();
			}
			$pdf->text( 50, $y, '' !== $r['time'] ? $r['time'] : '', 10, true );
			$pdf->text( 50, $y + 12, $r['stage'], 9 );
			$ty = $y;
			foreach ( $tl as $ln ) {
				$pdf->text( 185, $ty, $ln, 11, true );
				$ty += 14;
			}
			foreach ( $wl as $ln ) {
				$pdf->text( 185, $ty - 2, $ln, 9 );
				$ty += 12;
			}
			if ( '' !== $r['note'] ) {
				$pdf->text( 185, $ty - 2, $r['note'], 9 );
			}
			// Abstand der Linie zum nächsten Titel unabhängig von der Zeilenzahl.
			$y += $line_offset;
			$pdf->line( 50, $y, 545, $y, 0.3 );
			$y += 17;
		}
		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: attachment; filename="mein-programm.pdf"' );
		echo $pdf->output(); // phpcs:ignore WordPress.Security.EscapeOutput -- PDF-Daten
		exit;
	}
}
