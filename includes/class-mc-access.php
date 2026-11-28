<?php
defined( 'ABSPATH' ) || exit;

/* Backend nur für Team + Admins, Kunden gehen immer ins Frontend (Mein Konto). Login-Seite im Seiten-Design */
class MC_Access {

	public static function init(): void {
		add_action( 'admin_init', array( __CLASS__, 'lock' ) );
		// WP sperrt Plugin-Seiten schon vor admin_init mit 403, auch da zu Mein Konto umleiten
		add_action( 'admin_page_access_denied', array( __CLASS__, 'lock' ) );
		add_filter( 'show_admin_bar', array( __CLASS__, 'bar' ) );
		add_filter( 'login_redirect', array( __CLASS__, 'after_login' ), 99, 3 );
		add_filter( 'logout_redirect', array( __CLASS__, 'after_logout' ), 99 );
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'style' ) );
		add_filter( 'login_headerurl', static function () { return home_url( '/' ); } );
		add_filter( 'login_headertext', static function () { return get_bloginfo( 'name' ); } );
		add_filter( 'login_message', array( __CLASS__, 'intro' ) );
	}

	// Backend sehen: Admins + Team mit Plugin-Rechten, Kunden + Scanner-Helfer nicht
	public static function may_backend( $user = null ): bool {
		$user = $user ? $user : wp_get_current_user();
		if ( ! $user || ! $user->exists() ) {
			return false;
		}
		if ( user_can( $user, 'manage_options' ) ) {
			return true;
		}
		foreach ( array( 'mc_view_dashboard', 'mc_manage_orders', 'mc_manage_tickets', 'mc_export', 'mc_print_badges', 'mc_manage_program', 'mc_manage_partners', 'mc_privacy', 'mc_settings' ) as $c ) {
			if ( user_can( $user, $c ) ) {
				return true;
			}
		}
		return false;
	}

	private static function konto( $user = null ): string {
		$user = $user ? $user : wp_get_current_user();
		// Speaker + Aussteller > Profil-Editor
		if ( class_exists( 'MC_Profiles' ) && MC_Profiles::role_of( $user ) ) {
			return MC_Profiles::edit_url();
		}
		return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' );
	}

	public static function lock(): void {
		global $pagenow;
		if ( wp_doing_ajax() || wp_doing_cron() || 'admin-post.php' === $pagenow || ! is_user_logged_in() || self::may_backend() ) {
			return;
		}
		wp_safe_redirect( self::konto() );
		exit;
	}

	public static function bar( $show ) {
		return self::may_backend() ? $show : false;
	}

	public static function after_login( $to, $req, $user ) {
		if ( ! ( $user instanceof WP_User ) || self::may_backend( $user ) ) {
			return $to;
		}
		if ( user_can( $user, 'mc_checkin' ) && '' === (string) $req ) {
			return home_url( '/scanner/' );
		}
		if ( '' !== (string) $req && false === strpos( (string) $req, 'wp-admin' ) ) {
			return $req;
		}
		return self::konto( $user );
	}

	public static function after_logout( $to ) {
		return home_url( '/' );
	}

	public static function intro( $msg ) {
		$t = '<p class="mc-login-intro"><strong>' . esc_html__( 'Willkommen zurück!', 'multichannel' ) . '</strong><br>' . esc_html__( 'Hier meldest du dich an, um deine Tickets, Rechnungen und dein persönliches Programm zu sehen.', 'multichannel' ) . '</p>';
		return $t . $msg;
	}

	// Seiten-Logo wenn gesetzt
	private static function logo(): string {
		$id = (int) get_theme_mod( 'custom_logo' );
		if ( $id ) {
			return (string) wp_get_attachment_image_url( $id, 'medium' );
		}
		// Divi-Logo aus Theme-Optionen
		$d = get_option( 'et_divi' );
		return is_array( $d ) && ! empty( $d['divi_logo'] ) ? (string) $d['divi_logo'] : '';
	}

	public static function style(): void {
		$logo = self::logo();
		$css  = 'body.login{background:var(--mc-dark,#12111D);background-image:radial-gradient(900px 500px at 15% 10%,rgba(var(--mc-primary-rgb,217,7,109),.45),transparent 60%),radial-gradient(800px 600px at 90% 95%,rgba(var(--mc-dark-2-rgb,107,44,145),.55),transparent 60%);background-attachment:fixed;font-family:Roboto,-apple-system,"Segoe UI",sans-serif;display:flex;align-items:center;min-height:100vh}'
			. '.login #login{width:min(440px,92vw);padding:4vh 0;margin:auto}'
			. '.login h1 a{' . ( $logo ? 'background-image:url(' . esc_url( $logo ) . ');background-size:contain;background-position:center;width:100%;height:72px;' : 'background:none;text-indent:0;width:auto;height:auto;font-size:30px;font-weight:700;color:#fff;line-height:1.2;' ) . 'display:block;margin:0 auto 22px;text-align:center}'
			. '.login form{background:rgba(255,255,255,.09);-webkit-backdrop-filter:blur(18px);backdrop-filter:blur(18px);border:1px solid rgba(255,255,255,.2);border-radius:24px;padding:30px 28px;box-shadow:0 24px 70px rgba(0,0,0,.5);margin-top:0}'
			. '.login label{color:#fff;font-size:15px}'
			. '.login form .input,.login input[type=text],.login input[type=password]{background:rgba(255,255,255,.96);border:0;border-radius:12px;padding:10px 14px;font-size:17px;color:var(--mc-dark,#12111D);box-shadow:none;min-height:48px}'
			. '.login form .input:focus{outline:3px solid var(--mc-primary,#D9076D);box-shadow:none}'
			. '.login .button-primary{background:var(--mc-primary,#D9076D)!important;border:0!important;border-radius:100px!important;padding:6px 30px!important;min-height:48px;font-size:17px;font-weight:600;text-shadow:none!important;box-shadow:0 10px 28px rgba(var(--mc-primary-rgb,217,7,109),.45)!important;transition:transform .15s,background .15s}'
			. '.login .button-primary:hover{background:var(--mc-primary-dark,#b8065d)!important;transform:translateY(-1px)}'
			. '.login #nav a,.login #backtoblog a,.login .privacy-policy-page-link a{color:#fff;opacity:.85}.login #nav a:hover,.login #backtoblog a:hover{color:#fff;opacity:1;text-decoration:underline}'
			. '.login .forgetmenot label{font-size:14px}.login input[type=checkbox]{border-radius:6px}'
			. '.login .message,.login .success,.login #login_error{background:rgba(255,255,255,.12);color:#fff;border:0;border-left:4px solid var(--mc-primary,#D9076D);border-radius:12px;box-shadow:none}.login #login_error a,.login .message a{color:#fff}'
			. '.login .mc-login-intro{color:#fff;text-align:center;font-size:16px;line-height:1.6;margin:0 0 20px}'
			. '.login .wp-pwd .button{color:var(--mc-dark,#12111D)}.login .language-switcher{display:none}';
		wp_register_style( 'mc-login', false, array(), MC_VERSION );
		wp_enqueue_style( 'mc-login' );
		wp_add_inline_style( 'mc-login', $css );
	}
}
