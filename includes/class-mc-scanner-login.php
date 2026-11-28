<?php
defined( 'ABSPATH' ) || exit;

// Scanner: Login-Seite + Sperrseite für /scanner
class MC_Scanner_Login {

	// Login direkt unter /scanner (ohne wp-login.php)
	public static function login_page(): void {
		$error = '';
		$ip    = md5( isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '' ); // phpcs:ignore WordPress.Security
		$tkey  = 'mc_scanlogin_' . $ip;
		$fails = (int) get_transient( $tkey );
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['mc_scan_login'] ) ) {
			if ( $fails >= 5 ) {
				$error = __( 'Zu viele Versuche. Bitte in 15 Minuten noch einmal probieren.', 'multichannel' );
			} elseif ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'mc_scan_login' ) ) {
				$error = __( 'Die Seite war zu lange offen. Bitte noch einmal anmelden.', 'multichannel' );
			} else {
				$user = wp_signon(
					array(
						'user_login'    => isset( $_POST['log'] ) ? sanitize_user( wp_unslash( $_POST['log'] ) ) : '',
						'user_password' => isset( $_POST['pwd'] ) ? (string) wp_unslash( $_POST['pwd'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
						'remember'      => ! empty( $_POST['rememberme'] ),
					),
					is_ssl()
				);
				if ( ! is_wp_error( $user ) ) {
					delete_transient( $tkey );
					wp_safe_redirect( MC_Scanner::url() );
					exit;
				}
				set_transient( $tkey, $fails + 1, 15 * MINUTE_IN_SECONDS );
				$error = __( 'Benutzername oder Passwort stimmt nicht.', 'multichannel' );
			}
		}
		status_header( 200 );
		self::head( __( 'Anmelden', 'multichannel' ) );
		?>
<main class="sc-login">
	<h1><?php esc_html_e( 'Scanner Einlass', 'multichannel' ); ?></h1>
	<p><?php esc_html_e( 'Bitte mit deinem WordPress-Konto anmelden (Administrator, Redakteur oder Verwalter).', 'multichannel' ); ?></p>
	<?php if ( $error ) : ?><p class="sc-note sc-err" role="alert"><?php echo esc_html( $error ); ?></p><?php endif; ?>
	<form method="post" action="<?php echo esc_url( MC_Scanner::url() ); ?>" class="sc-loginform">
		<?php wp_nonce_field( 'mc_scan_login' ); ?>
		<input type="hidden" name="mc_scan_login" value="1">
		<label><?php esc_html_e( 'Benutzername oder E-Mail', 'multichannel' ); ?>
			<input type="text" name="log" autocomplete="username" autocapitalize="off" required></label>
		<label><?php esc_html_e( 'Passwort', 'multichannel' ); ?>
			<input type="password" name="pwd" autocomplete="current-password" required></label>
		<label class="sc-auto"><input type="checkbox" name="rememberme" value="1"> <?php esc_html_e( 'Angemeldet bleiben', 'multichannel' ); ?></label>
		<button class="sc-btn" type="submit"><?php esc_html_e( 'Anmelden', 'multichannel' ); ?></button>
	</form>
</main>
</body>
</html>
		<?php
		exit;
	}

	// angemeldet, aber falsche Rolle
	public static function denied_page(): void {
		status_header( 403 );
		self::head( __( 'Kein Zugriff', 'multichannel' ) );
		?>
<main class="sc-login">
	<h1><?php esc_html_e( 'Kein Zugriff', 'multichannel' ); ?></h1>
	<p><?php esc_html_e( 'Der Scanner ist nur für Administratoren, Redakteure und Verwalter. Bitte mit einem anderen Konto anmelden.', 'multichannel' ); ?></p>
	<p><a class="sc-btn" href="<?php echo esc_url( wp_logout_url( MC_Scanner::url() ) ); ?>"><?php esc_html_e( 'Abmelden', 'multichannel' ); ?></a></p>
</main>
</body>
</html>
		<?php
		exit;
	}

	private static function head( string $title ): void {
		?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex,nofollow">
<meta name="theme-color" content="<?php echo esc_attr( MC_Colors::hex( 'dark', '#12111D' ) ); ?>">
<title><?php echo esc_html( $title ); ?> – <?php echo esc_html( get_bloginfo( 'name' ) ); ?></title>
<link rel="stylesheet" href="<?php echo esc_url( MC_URL . 'assets/scanner.css?v=' . MC_VERSION ); ?>">
<?php echo MC_Colors::style_tag(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
</head>
<body>
		<?php
	}
}
