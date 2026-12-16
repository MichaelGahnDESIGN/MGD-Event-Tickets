<?php
defined( 'ABSPATH' ) || exit;

// Design-Korrekturen Frontend (Abstände, Footer, kleine Schrift)
class MC_Design {

	public static function init(): void {
		add_shortcode( 'mc_ticketkarten', array( __CLASS__, 'karten' ) );
		if ( is_admin() ) {
			return;
		}
		if ( mc_site_tweaks() ) { // Divi-Feinschliff nur mit Website-Anpassungen
			add_action( 'wp_head', array( __CLASS__, 'css' ), 99 );
		}
	}

	// Ticket-Karten Shortcode [mc_ticketkarten ids="1,2,3"]
	public static function karten( $atts ): string {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return '';
		}
		$atts = shortcode_atts( array( 'ids' => '' ), $atts );
		$out  = '';
		foreach ( array_filter( array_map( 'absint', explode( ',', $atts['ids'] ) ) ) as $id ) {
			$p = wc_get_product( $id );
			if ( ! $p || 'publish' !== $p->get_status() || ( ! current_user_can( 'manage_woocommerce' ) && ! MC_Sale_Window::open( $id ) ) ) {
				continue;
			}
			$btn = $p->is_purchasable() && $p->is_in_stock()
				? '<a class="mc-tk-btn" href="' . esc_url( $p->add_to_cart_url() ) . '" rel="nofollow">In den Warenkorb</a>'
				: '<span class="mc-tk-btn mc-tk-off">Ausverkauft</span>';
			$out .= '<li class="mc-tk-card"><h3>' . esc_html( $p->get_name() ) . '</h3>'
				. '<div class="mc-tk-desc">' . wp_kses_post( $p->get_short_description() ) . '</div>'
				. '<div class="mc-tk-price"><strong>' . wp_kses_post( wc_price( (float) $p->get_price() ) ) . '</strong><small>zzgl. 19 % MwSt.</small></div>'
				. $btn . '</li>';
		}
		return $out ? '<ul class="mc-tk-grid">' . $out . '</ul>' : '';
	}

	// CSS inline im Head
	public static function css(): void {
		echo '<style id="mc-design">'
			// Footer clear (nix daneben schweben)
			. '.et-l--footer{clear:both}'
			. '.et-l--footer:before{content:"";display:table;clear:both}'
			// Shop Hinweise nicht winzig
			. '.woocommerce .stock,.woocommerce-price-suffix{font-size:14px}'
			// Shop Meldungen im Raster
			. '.woocommerce-notices-wrapper{max-width:1024px;margin-left:auto;margin-right:auto}'
			// Handy Inhalt breiter (5 % Rand statt 10)
			. '@media(max-width:767px){.et-l--post .et_pb_row{width:90%}}'
			// AMEX Logo Footer raus (zahlung-4.svg)
			. '.et-l--footer img[src*="zahlung-4.svg"]{display:none}'
			// Header + Footer Links hover/aktiv Pink (Anker wie #aussteller zählen nicht als aktiv)
			. '.et-l--header .et_pb_menu.et_pb_menu.et_pb_menu ul li>a:hover,.et-l--header .et_pb_menu.et_pb_menu.et_pb_menu ul li.current-menu-item:not(.menu-item-type-custom)>a,.et-l--header .et_pb_menu.et_pb_menu.et_pb_menu ul li.current_page_item:not(.menu-item-type-custom)>a,.et-l--header .et_pb_menu.et_pb_menu.et_pb_menu ul li.current-menu-ancestor>a{color:var(--gcid-secondary-color,var(--mc-primary-light,#eb2a88))!important}'
			. '.et-l--header .et_pb_menu.et_pb_menu.et_pb_menu ul li.menu-item-type-custom.current-menu-item>a:not(:hover){color:#fff!important}'
			. '.et-l--footer a{transition:color .2s}.et-l--footer a:hover,.et-l--footer a.mc-current{color:var(--gcid-secondary-color,var(--mc-primary-light,#eb2a88))!important}'
			// Countdown Start klein, nur Tage/Std/Min
			. '.et_pb_countdown_timer{background:rgba(255,255,255,.05)!important;box-shadow:none!important;border:1px solid rgba(255,255,255,.16)!important;border-radius:100px!important;max-width:330px!important;width:100%!important;padding:0!important}'
			. '.et_pb_countdown_timer .et_pb_countdown_timer_container{display:flex!important;flex-wrap:nowrap!important;justify-content:space-around!important;padding:8px 10px!important}.et_pb_countdown_timer .sep,.et_pb_countdown_timer .seconds{display:none!important}.et_pb_countdown_timer .section{width:auto!important;flex:1 1 0;padding:0 4px!important}.et_pb_countdown_timer .section .value{font-size:22px!important;line-height:1.1em!important;font-weight:600!important;margin:0!important}.et_pb_countdown_timer .section .label{font-size:9px!important;letter-spacing:.05em;text-transform:uppercase;opacity:.65;margin:2px 0 0!important}'
			// Glas-Leiste unter Hero (Lageplan, Agenda), Pillen mit Hover
			. '.et_pb_row.mc-hero-pills.mc-hero-pills{background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.14);border-radius:100px;-webkit-backdrop-filter:blur(8px);backdrop-filter:blur(8px);padding:10px!important;width:max-content!important;max-width:calc(100% - 32px)!important;box-sizing:border-box;display:flex!important;flex-wrap:wrap;justify-content:center;gap:10px!important}.mc-hero-pills>.et_pb_column{flex:0 1 auto!important;width:auto!important;max-width:100%!important;margin:0!important}.mc-hero-pills .et_pb_button_module_wrapper{margin:0!important}'
			. '.mc-hero-pills .et_pb_button{background:rgba(255,255,255,.07)!important;border:1px solid rgba(255,255,255,.28)!important;color:#fff!important;font-weight:600!important;white-space:nowrap;font-size:15px!important;line-height:2.4em!important;padding:.1em 1.2em!important;transition:background .2s,border-color .2s}.mc-hero-pills .et_pb_button:hover{background:var(--gcid-primary-color,var(--mc-primary,#d9076d))!important;border-color:var(--gcid-primary-color,var(--mc-primary,#d9076d))!important}'
			. '@media(max-width:980px){.et_pb_row.mc-hero-pills.mc-hero-pills{border-radius:28px}}@media(max-width:640px){.et_pb_row.mc-hero-pills.mc-hero-pills{width:calc(100% - 32px)!important;flex-direction:column;align-items:stretch}.mc-hero-pills>.et_pb_column{width:100%!important}.mc-hero-pills .et_pb_button_module_wrapper{width:100%}.mc-hero-pills .et_pb_button{display:flex!important;box-sizing:border-box;width:100%!important;max-width:none!important}.mc-hero-pills .et_pb_button{width:100%;justify-content:center;white-space:normal;text-align:center}}'
			// 12 Gründe als Karten
			. '.mc-usp{background:linear-gradient(180deg,#faf9fd 0%,#efebf7 100%)!important}'
			. '.mc-usp h2{text-align:center;display:block;padding-bottom:22px;background:linear-gradient(var(--gcid-primary-color,var(--mc-primary,#d9076d)),var(--gcid-primary-color,var(--mc-primary,#d9076d))) no-repeat center bottom/64px 4px}'
			. '.mc-usp .et_pb_icon_list{gap:14px}'
			. '.mc-usp .et_pb_icon_list_item{background:#fff;border-radius:14px;border-left:4px solid var(--gcid-primary-color,var(--mc-primary,#d9076d));box-shadow:0 6px 18px -8px rgba(var(--mc-dark-2-rgb,42,14,70),.22);padding:16px 20px!important;align-items:center;gap:14px;transition:transform .2s,box-shadow .2s}.mc-usp .et_pb_icon_list_item:hover{transform:translateY(-2px);box-shadow:0 10px 24px -8px rgba(var(--mc-dark-2-rgb,42,14,70),.3)}'
			. '.mc-usp .et_pb_icon_list_item .et-pb-icon{display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;flex:0 0 30px;border-radius:50%;background:var(--gcid-primary-color,var(--mc-primary,#d9076d));color:#fff!important;font-size:16px!important}'
			. '.mc-usp .et_pb_icon_list_text{font-size:18px!important;font-weight:600!important;color:var(--mc-dark-2,#2a0e46)!important;line-height:1.35em}'
			// Vorteile-Kasten unter Intro (4 Punkte + Icon)
			. '.mc-vorteile-box{display:grid;grid-template-columns:1fr 1fr;gap:34px 48px;background:#0b0b10;border:1px solid rgba(255,255,255,.18);border-radius:26px;padding:40px 44px;color:#fff}'
			. '.mc-vorteil{display:flex;gap:22px;align-items:flex-start}.mc-vorteil-ico{flex:0 0 44px;color:#fff;margin-top:4px}'
			. '.mc-vorteil h3{color:#fff!important;font-size:26px;font-weight:700;margin:0 0 6px;padding:0;line-height:1.2em}.mc-vorteil p{color:rgba(255,255,255,.82)!important;font-size:18px;line-height:1.5em;margin:0;padding:0}'
			. '@media(max-width:767px){.mc-vorteile-box{grid-template-columns:1fr;padding:28px 22px;gap:26px}.mc-vorteil h3{font-size:22px}.mc-vorteil p{font-size:16px}}'
			// Video-Link über Eindrücken
			. '.mc-video-link{text-align:center}.mc-video-wrap{max-width:860px;margin:0 auto;aspect-ratio:16/9;border-radius:18px;overflow:hidden;box-shadow:0 24px 50px -22px rgba(var(--mc-dark-2-rgb,42,14,70),.5)}.mc-video-wrap iframe{width:100%;height:100%;border:0;display:block}'
			// Countdown Handy 1 Zeile
			. '@media(max-width:767px){.et_pb_countdown_timer{width:100%!important;max-width:340px}.et_pb_countdown_timer .et_pb_countdown_timer_container{width:100%;flex-wrap:nowrap;justify-content:space-around}}'
			// normale Seiten nicht am Footer kleben (Shop, Konto, Recht)
			. 'body:not(.et_pb_pagebuilder_layout) #main-content .entry-content{padding-bottom:64px}'
			// Seiten ohne Sidebar: Linie weg, Lesebreite
			. 'body:not(.et_pb_pagebuilder_layout) #sidebar{display:none}'
			. 'body:not(.et_pb_pagebuilder_layout) #main-content .container:before{display:none}'
			. 'body:not(.et_pb_pagebuilder_layout) #left-area{width:100%;padding-right:0}'
			. 'body:not(.et_pb_pagebuilder_layout):not(.woocommerce-page) #left-area{max-width:900px}'
			. 'body:not(.et_pb_pagebuilder_layout):not(.woocommerce-page) .entry-content{font-size:17px;line-height:1.7em}'
			// Ticket-Karten
			. '.mc-tk-grid{list-style:none!important;margin:0!important;padding:0!important;display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:24px}'
			. '.mc-tk-card{background:#fff;border:1px solid #e9e9e9;border-radius:16px;padding:32px;display:flex;flex-direction:column;gap:16px;list-style:none;margin:0!important}'
			. '.mc-tk-card h3{margin:0;padding:0;font-size:24px;line-height:1.2em;font-weight:700;color:var(--mc-dark-2,#2a1450)}'
			. '.mc-tk-desc{font-size:16px;line-height:1.6em;color:#333;flex:1}.mc-tk-desc p{margin:0;padding:0}'
			. '.mc-tk-price strong{display:block;font-size:34px;line-height:1.1em;color:var(--mc-primary,#d9076d)}.mc-tk-price small{font-size:14px;color:#555}'
			. '.mc-tk-btn{display:block;text-align:center;background:var(--mc-primary,#d9076d);color:#fff!important;border-radius:100px;padding:13px 24px;font-weight:600;font-size:17px;text-decoration:none!important;box-shadow:0 8px 24px rgba(0,0,0,.2)}'
			. '.mc-tk-btn:hover{background:var(--mc-primary-dark,#b8065d)}.mc-tk-off{background:#999;box-shadow:none}'
			. '@media(min-width:768px){.mgd-slider-row{margin-top:-34px!important}}.mgd-pfeile{margin-bottom:0!important}.mgd-slider-row{row-gap:8px!important}'
			. '.mgd-slider>*{border-width:2px!important;border-style:solid!important}'
			. '.mgd-slider>:nth-child(4n+1){border-color:var(--mc-primary,#d9076d)!important}.mgd-slider>:nth-child(4n+2){border-color:#6b2c91!important}'
			. '.mgd-slider>:nth-child(4n+3){border-color:#2f6fde!important}.mgd-slider>:nth-child(4n){border-color:#14a38b!important}'
			. '.et_pb_section_parallax:has(.mc-pt-single) .et_pb_column{align-items:center;text-align:center}.et_pb_section_parallax:has(.mc-pt-single) .et_pb_module{margin-left:auto;margin-right:auto;text-align:center}.et_pb_section_parallax:has(.mc-pt-single) .mc-pt-grid{margin-left:auto;margin-right:auto;justify-content:center}'
			. '.mc-acc-box{border:1px solid #e9e9e9;border-radius:16px;padding:24px;margin:0 0 20px;background:#fff}.mc-acc-box h3{margin-top:0}.mc-acc-scroll{overflow-x:auto}'
			. '.mc-acc-table{width:100%;border-collapse:collapse;font-size:15px}.mc-acc-table th,.mc-acc-table td{text-align:left;vertical-align:top;padding:10px 12px;border-bottom:1px solid #eee}'
			. '.mc-acc-actions{display:flex;flex-wrap:wrap;gap:12px;margin:12px 0}.mc-acc-form{margin:0}'
			. '.mc-acc-btn{display:inline-block;background:var(--mc-primary,#d9076d);color:#fff!important;border:2px solid var(--mc-primary,#d9076d);border-radius:100px;padding:11px 22px;font-size:16px;font-weight:600;cursor:pointer;text-decoration:none!important;line-height:1.2}'
			. '.mc-acc-btn:hover{background:var(--mc-primary-dark,#b8065d);border-color:var(--mc-primary-dark,#b8065d)}.mc-acc-ghost{background:#fff;color:var(--mc-primary,#d9076d)!important}.mc-acc-ghost:hover{background:#fdeaf3}'
			. '.mc-acc-check{display:flex;gap:12px;align-items:flex-start;line-height:1.5}.mc-acc-check input{margin-top:5px;width:20px;height:20px}.mc-acc-small{font-size:14px;color:#555}'
			// EU-Gewährleistungs-Label (Germanized): Popup mittig, BG blur, Links als Button
			. '.wc-gzd-popover:popover-open{position:fixed!important;inset:0!important;margin:auto!important;width:min(560px,92vw)!important;max-height:92vh!important;height:fit-content!important;overflow:auto;padding:0!important;border:0!important;border-radius:20px!important;background:#fff!important;box-shadow:0 24px 80px rgba(var(--mc-dark-rgb,18,17,29),.45)!important;text-align:center}'
			. '.wc-gzd-popover::backdrop{background:rgba(var(--mc-dark-rgb,18,17,29),.45);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px)}'
			. '.wc-gzd-popover-inner{padding:20px 20px 28px!important}.wc-gzd-popover-header{display:flex;justify-content:flex-end}'
			. '.wc-gzd-popover-close{display:inline-flex;width:40px;height:40px;align-items:center;justify-content:center;border-radius:50%;background:#f3f1f7}.wc-gzd-popover-close:hover{background:#e6e1f0}'
			. '.wc-gzd-popover-content{display:flex;flex-direction:column;align-items:center;gap:20px}.wc-gzd-popover-content img{display:block;margin:0 auto!important;max-width:100%!important;max-height:calc(92vh - 200px)!important;width:auto!important;height:auto!important;object-fit:contain;border-radius:10px}'
			. '.wc-gzd-popover-caption{margin:0!important}'
			. '.wc-gzd-popover-caption a,.wc-gzd-legal-guarantee-footer .wc-gzd-popover-trigger{display:inline-block;background:var(--mc-primary,#d9076d);color:#fff!important;border-radius:100px;padding:12px 26px;font-weight:600;font-size:16px;line-height:1.3;text-decoration:none!important;box-shadow:0 6px 18px rgba(var(--mc-primary-rgb,217,7,109),.3);transition:background .2s,transform .2s}'
			. '.wc-gzd-popover-caption a:hover,.wc-gzd-legal-guarantee-footer .wc-gzd-popover-trigger:hover{background:var(--mc-primary-dark,#b8065d);transform:translateY(-1px)}'
			. '.wc-gzd-legal-guarantee-footer{text-align:center;margin:0!important;padding:0 16px 28px!important;background:#000;border-top:1px solid #1c1c1c}.wc-gzd-legal-guarantee-footer .wc-gzd-popover-wrapper{margin:0}.wc-gzd-legal-guarantee-footer .wc-gzd-popover-trigger{margin-top:-1px}.wc-gzd-legal-guarantee-footer .wc-gzd-popover-trigger{padding:9px 22px;font-size:15px}'
			// Header Nav rechts, Abstand Kontakt > Warenkorb
			. '@media(min-width:981px){.et-l--header .et_pb_menu__wrap{flex:1 1 auto!important;margin-left:auto!important;justify-content:flex-end!important}.et-l--header .et_pb_menu__cart-button{margin-left:32px!important}}'
			. '</style>' . "\n";
	}
}
