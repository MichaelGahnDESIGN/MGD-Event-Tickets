<?php
defined( 'ABSPATH' ) || exit;

// Profil-Icon im Header (neben Warenkorb) mit Aufklapp-Menü
class MC_Profile_Menu {

	public static function init(): void {
		if ( ! is_admin() ) {
			add_action( 'wp_footer', array( __CLASS__, 'print_menu' ), 5 );
		}
	}

	private static function konto( string $ep = '' ): string {
		$u = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' );
		return '' === $ep ? $u : trailingslashit( $u ) . $ep . '/';
	}

	// fehlende Teilnehmer des Kunden (einmal pro Seite ausrechnen)
	private static function todo(): ?array {
		static $t = false;
		if ( false === $t ) {
			$t = is_user_logged_in() ? MC_Attendee_Todo::for_user( get_current_user_id() ) : null;
		}
		return $t;
	}

	public static function items(): array {
		if ( ! is_user_logged_in() ) {
			return array( array( __( 'Anmelden', 'multichannel' ), wp_login_url( home_url( add_query_arg( array() ) ) ) ) );
		}
		$kind = MC_Profiles::role_of( wp_get_current_user() );
		$td   = self::todo();
		$top  = $td ? array( array( __( 'Teilnehmer eintragen', 'multichannel' ) . ' (' . (int) $td[0] . ')', self::konto( 'meine-tickets' ), 'mc-pf-todo' ) ) : array();
		if ( '' !== $kind ) {
			return array_merge( $top, self::items_profile( $kind ) );
		}
		return array_merge( $top, array(
			array( __( 'Meine Agenda', 'multichannel' ), home_url( '/eigene-agenda-erstellen/' ) ),
			array( __( 'Meine Tickets', 'multichannel' ), self::konto( 'meine-tickets' ) ),
			array( __( 'Mein Profil', 'multichannel' ), self::konto( 'edit-account' ) ),
			array( __( 'Meine Bestellungen', 'multichannel' ), self::konto( 'orders' ) ),
			array( __( 'Einstellungen', 'multichannel' ), self::konto( 'einstellungen' ) ),
			array( __( 'Datenschutz', 'multichannel' ), self::konto( 'meine-daten' ) ),
			array( __( 'Abmelden', 'multichannel' ), wp_logout_url( home_url( '/' ) ) ),
		) );
	}

	// Speaker / Aussteller: eigene Punkte statt Shop-Konto (Konto mit beiden Rollen: beide Profile im Menü)
	private static function items_profile( string $kind ): array {
		$user  = wp_get_current_user();
		$kinds = MC_Profiles::kinds_of( $user );
		usort( $kinds, static function ( $x, $y ) use ( $kind ) { // aktive Rolle zuerst
			return ( $y === $kind ) <=> ( $x === $kind );
		} );
		$out = array();
		foreach ( $kinds as $k ) {
			$spk  = MC_Profiles::SPEAKER === $k;
			$p    = MC_Profiles::by_user( (int) $user->ID, $k );
			$edit = $k === $kind ? MC_Profiles::edit_url() : MC_Profile_Link::switch_url( $k ); // andere Rolle: erst umschalten
			$out[] = array( $spk ? __( 'Mein Speaker-Profil', 'multichannel' ) : __( 'Mein Aussteller-Profil', 'multichannel' ), $edit );
			if ( $k === $kind ) {
				$out[] = $spk ? array( __( 'Meinen Vortrag eintragen', 'multichannel' ), $edit . '#vortrag' ) : array( __( 'Anzeige: Link oder Profilseite', 'multichannel' ), $edit . '#anzeige' );
			}
			// eigene Seite ansehen (Entwurf = Vorschau), Aussteller nur mit Profilseite
			if ( $p && ! empty( $p['visible'] ) && ( $spk || 'profile' === $p['mode'] ) ) {
				if ( empty( $p['published'] ) ) {
					$lbl = $spk ? __( 'Vorschau meiner Speaker-Seite', 'multichannel' ) : __( 'Vorschau meiner Aussteller-Seite', 'multichannel' );
				} else {
					$lbl = $spk ? __( 'Meine Speaker-Seite ansehen', 'multichannel' ) : __( 'Meine Aussteller-Seite ansehen', 'multichannel' );
				}
				$out[] = array( $lbl, MC_Profiles::url( $p ) );
			}
		}
		$out[] = array( __( 'Programm & Stages', 'multichannel' ), home_url( '/stages/' ) );
		$out[] = in_array( MC_Profiles::SPEAKER, $kinds, true ) ? array( __( 'Alle Speaker', 'multichannel' ), home_url( '/speaker/' ) ) : array( __( 'Infos für Aussteller', 'multichannel' ), home_url( '/infos/' ) );
		$out[] = array( __( 'Kontakt zum Team', 'multichannel' ), home_url( '/kontakt/' ) );
		$out[] = array( __( 'Abmelden', 'multichannel' ), wp_logout_url( home_url( '/' ) ) );
		return $out;
	}

	// Zeile unter dem Namen: Rolle + Stand
	private static function role_line(): string {
		if ( ! is_user_logged_in() ) {
			return '';
		}
		$kind = MC_Profiles::role_of( wp_get_current_user() );
		if ( '' === $kind ) {
			return '';
		}
		$p  = MC_Profiles::by_user( get_current_user_id() );
		$st = $p && empty( $p['published'] ) ? __( 'Entwurf – noch nicht öffentlich', 'multichannel' ) : __( 'veröffentlicht', 'multichannel' );
		return MC_Profiles::kind_label( $kind ) . ' · ' . $st;
	}

	public static function print_menu(): void {
		// im Divi Builder nix - sonst schwebt der Knopf über Speichern
		if ( isset( $_GET['et_fb'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$li = '';
		foreach ( self::items() as $i ) {
			$li .= '<li role="none"><a role="menuitem"' . ( ! empty( $i[2] ) ? ' class="' . esc_attr( $i[2] ) . '"' : '' ) . ' href="' . esc_url( $i[1] ) . '">' . esc_html( $i[0] ) . '</a></li>';
		}
		$name = is_user_logged_in() ? wp_get_current_user()->display_name : '';
		?>
<div id="mc-pf-tpl" hidden>
	<div class="mc-pf">
		<button type="button" class="mc-pf-btn" aria-haspopup="true" aria-expanded="false" aria-label="<?php echo esc_attr( is_user_logged_in() ? __( 'Profil-Menü', 'multichannel' ) : __( 'Anmelden', 'multichannel' ) ); ?><?php echo self::todo() ? esc_attr( ' – ' . __( 'Teilnehmer fehlen', 'multichannel' ) ) : ''; ?>">
			<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg>
			<?php if ( self::todo() ) : ?><span class="mc-pf-dot" aria-hidden="true">!</span><?php endif; ?>
		</button>
		<ul class="mc-pf-list" role="menu" hidden>
			<?php if ( '' !== $name ) : ?>
				<li class="mc-pf-head" role="presentation"><?php echo esc_html( $name ); ?><?php if ( '' !== self::role_line() ) : ?><small><?php echo esc_html( self::role_line() ); ?></small><?php endif; ?></li>
			<?php endif; ?>
			<?php echo $li; // phpcs:ignore WordPress.Security.EscapeOutput -- oben maskiert ?>
		</ul>
	</div>
</div>
<style id="mc-pf-css">
.mc-pf{position:relative;display:inline-flex;align-items:center;margin-left:18px}
.mc-pf-btn{background:none;border:0;padding:6px;cursor:pointer;color:#fff;line-height:0;border-radius:50%}
.mc-pf-btn:hover,.mc-pf-btn[aria-expanded=true]{color:var(--mc-primary,#D9076D)}.mc-pf-btn:focus-visible{outline:2px solid var(--mc-primary,#D9076D);outline-offset:2px}
.mc-pf-list{position:absolute;right:0;top:calc(100% + 10px);min-width:230px;margin:0;padding:8px;list-style:none;z-index:99999;background:rgba(var(--mc-dark-rgb,18,17,29),.96);-webkit-backdrop-filter:blur(14px);backdrop-filter:blur(14px);border:1px solid rgba(255,255,255,.18);border-radius:16px;box-shadow:0 18px 50px rgba(0,0,0,.45)}
.mc-pf-list[hidden]{display:none}
.mc-pf-list{padding:8px!important;margin:0!important}.mc-pf-list li{margin:0;padding:0!important;list-style:none!important}.mc-pf-list li:before{display:none!important}
.mc-pf-head{padding:8px 12px 10px;color:#fff;font-weight:700;border-bottom:1px solid rgba(255,255,255,.15);margin-bottom:4px!important;font-size:15px}
.mc-pf-head small{display:block;margin-top:3px;font-weight:600;font-size:12px;color:var(--mc-primary-light,#ff7db3);letter-spacing:.02em}
.mc-pf-list a{display:block;padding:10px 12px;color:#fff!important;text-decoration:none!important;border-radius:10px;font-size:16px}
.mc-pf-list a,.mc-pf-list a:visited,.mc-pf-list a:hover,.mc-pf-list a:focus,.mc-pf-list a:active{color:#fff!important;background:transparent}
.mc-pf-list a:focus{outline:none}
.mc-pf-list a:focus-visible{background:var(--mc-primary,#D9076D);outline:2px solid #fff;outline-offset:-2px}
@media(hover:hover){.mc-pf-list a:hover{background:var(--mc-primary,#D9076D)}}
.mc-pf-list a:active{background:var(--mc-primary,#D9076D)}
/* Divi-Menü-Regel (hover = pink, !important) überstimmen: Schrift bleibt weiß */
.et-l--header .et_pb_menu.et_pb_menu.et_pb_menu ul.mc-pf-list li>a,.et-l--header .et_pb_menu.et_pb_menu.et_pb_menu ul.mc-pf-list li>a:visited,.et-l--header .et_pb_menu.et_pb_menu.et_pb_menu ul.mc-pf-list li>a:hover,.et-l--header .et_pb_menu.et_pb_menu.et_pb_menu ul.mc-pf-list li>a:focus,.et-l--header .et_pb_menu.et_pb_menu.et_pb_menu ul.mc-pf-list li>a:active{color:#fff!important}
.mc-pf-list li:last-child a{opacity:.85}
/* Badge (!) am Profil Button + Menüpunkt Teilnehmer */
.mc-pf-dot{position:absolute;top:-3px;right:-3px;display:grid;place-items:center;width:18px;height:18px;border-radius:50%;background:var(--mc-primary,#D9076D);color:#fff;font:700 12px/1 Roboto,Arial,sans-serif;border:2px solid var(--mc-dark,#12111D);box-sizing:content-box;pointer-events:none}
.mc-pf-btn{position:relative}
.mc-pf-list a.mc-pf-todo{background:var(--mc-primary,#D9076D)!important;font-weight:700;margin-bottom:4px}
.et-l--header .et_pb_menu.et_pb_menu.et_pb_menu ul.mc-pf-list li>a.mc-pf-todo{background:var(--mc-primary,#D9076D)!important}
</style>
<script>
(function(){
	var t=document.getElementById('mc-pf-tpl');if(!t){return;}
	var node=t.firstElementChild,cart=document.querySelector('.et_pb_menu__cart-button');
	if(cart&&cart.parentNode){cart.parentNode.insertBefore(node,cart.nextSibling);}else{var w=document.querySelector('.et_pb_menu__wrap');if(w){w.appendChild(node);}else{t.hidden=false;t.style.cssText='position:fixed;top:12px;right:12px;z-index:99999';}}
	var b=node.querySelector('.mc-pf-btn'),l=node.querySelector('.mc-pf-list');
	function set(o){l.hidden=!o;b.setAttribute('aria-expanded',o?'true':'false');}
	b.addEventListener('click',function(e){e.stopPropagation();set(l.hidden);if(!l.hidden&&e.detail===0){var a=l.querySelector('a');if(a){a.focus();}}});
	document.addEventListener('click',function(e){if(!node.contains(e.target)){set(false);}});
	document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!l.hidden){set(false);b.focus();}});
})();
</script>
		<?php
	}
}
