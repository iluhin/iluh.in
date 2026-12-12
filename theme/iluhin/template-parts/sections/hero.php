<?php
/**
 * Hero panel.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$h     = iluhin_get( 'hero' );
$photo = iluhin_field_image( 'hero', 'photo' );
$name  = trim( $h['first_name'] . ' ' . $h['last_name'] );
?>
<?php $dots = 'particles' === $h['effect']; ?>
<section class="panel hero<?php echo $h['grayscale'] ? ' hero--mono' : ''; ?><?php echo $dots ? ' hero--assemble' : ''; ?>" id="home"<?php echo $dots ? ' data-effect="particles"' : ''; ?> aria-label="<?php echo esc_attr( $name ); ?>">
	<div class="hero__photo"><img src="<?php echo esc_url( $photo ); ?>" alt="<?php echo esc_attr( $name ); ?>" fetchpriority="high"></div>
	<div class="hero__text">
		<?php if ( $h['hi'] ) : ?>
			<p class="hero__hi up"><?php echo esc_html( $h['hi'] ); ?></p>
		<?php endif; ?>
		<h1 class="up" style="--d:1"><span><?php echo esc_html( $h['first_name'] ); ?></span><span><?php echo esc_html( $h['last_name'] ); ?></span></h1>
		<?php if ( $h['role'] ) : ?>
			<p class="hero__role up" style="--d:2"><?php echo esc_html( $h['role'] ); ?></p>
		<?php endif; ?>
		<div class="hero__cta up" style="--d:3">
			<?php if ( iluhin_get( 'contact', 'enabled' ) && $h['cta'] ) : ?>
				<a class="btn btn--acc" href="#contact"><?php echo esc_html( $h['cta'] ); ?> <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a>
			<?php endif; ?>
			<?php if ( iluhin_get( 'cases', 'enabled' ) && $h['cta2'] ) : ?>
				<a class="btn btn--glass glass" href="#cases"><?php echo esc_html( $h['cta2'] ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</section>
