<?php
// Platzhalter-Seite bis die Phase gebaut ist (Vars $title $desc $phase $tables $checks)
defined( 'ABSPATH' ) || exit;
?>
<div class="wrap mc-wrap">
	<header class="mc-head">
		<h1><?php echo esc_html( $title ); ?></h1>
		<span class="mc-pill"><?php echo esc_html( 'v' . MC_VERSION ); ?></span>
	</header>

	<section class="mc-card">
		<h2><?php esc_html_e( 'Kommt bald', 'multichannel' ); ?></h2>
		<p><?php echo esc_html( $desc ); ?></p>
		<p class="mc-muted">
			<?php
			/* translators: %d: Phasennummer */
			echo esc_html( sprintf( __( 'Wird in Phase %d gebaut.', 'multichannel' ), $phase ) );
			?>
		</p>
	</section>

	<?php if ( ! empty( $checks ) ) : ?>
		<section class="mc-card">
			<h2><?php esc_html_e( 'WooCommerce-Anbindung', 'multichannel' ); ?></h2>
			<ul class="mc-checks">
				<?php foreach ( $checks as $label => $val ) : ?>
					<li><?php echo '' !== $val ? '✅' : '🚫'; ?> <?php echo esc_html( $label ); ?> <span class="mc-muted"><?php echo esc_html( $val ); ?></span></li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

	<?php if ( ! empty( $tables ) ) : ?>
		<section class="mc-card">
			<h2><?php esc_html_e( 'Technik-Check', 'multichannel' ); ?></h2>
			<ul class="mc-checks">
				<?php foreach ( $tables as $key => $ok ) : ?>
					<li class="<?php echo $ok ? 'ok' : 'fehlt'; ?>">
						<?php echo $ok ? '✅' : '🚫'; ?>
						<code><?php echo esc_html( 'mc_' . $key ); ?></code>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>
</div>
