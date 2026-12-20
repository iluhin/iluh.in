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
$name  = trim( wp_strip_all_tags( $h['first_name'] . ' ' . $h['last_name'] ) );
?>
<?php
$fx   = 'none' === $h['effect'] ? '' : $h['effect'];
$dots = 'particles' === $fx;
?>
<section class="panel hero<?php echo $h['grayscale'] ? ' hero--mono' : ''; ?><?php echo $dots ? ' hero--assemble' : ''; ?><?php echo $fx ? ' hero--fx-' . esc_attr( $fx ) : ''; ?>" id="home"<?php echo $fx ? ' data-effect="' . esc_attr( $fx ) . '"' : ''; ?> aria-label="<?php echo esc_attr( $name ); ?>">
<?php if ( 'liquid' === $fx ) : // ripples the portrait surfaces through (assets/js/hero-fx.js calms them down) ?>
	<svg class="hero__svg" width="0" height="0" aria-hidden="true" focusable="false"><filter id="heroRipple" x="-5%" y="-5%" width="110%" height="110%" color-interpolation-filters="sRGB"><feTurbulence id="heroRippleNoise" type="fractalNoise" baseFrequency="0.016 0.028" numOctaves="2" seed="7" result="n"/><feDisplacementMap id="heroRippleMap" in="SourceGraphic" in2="n" scale="70" xChannelSelector="R" yChannelSelector="G"/></filter></svg>
<?php endif; ?>
	<div class="hero__photo"><img src="<?php echo esc_url( $photo ); ?>" alt="<?php echo esc_attr( $name ); ?>" fetchpriority="high"></div>
	<div class="hero__text">
		<?php if ( $h['hi'] ) : ?>
			<p class="hero__hi up"><?php echo iluhin_kses_inline( $h['hi'], 'format' ); ?></p>
		<?php endif; ?>
		<h1 class="up" style="--d:1"><span><?php echo iluhin_kses_inline( $h['first_name'], 'format' ); ?></span><span><?php echo iluhin_kses_inline( $h['last_name'], 'format' ); ?></span></h1>
		<?php if ( $h['role'] ) : ?>
			<p class="hero__role up" style="--d:2"><?php echo iluhin_kses_inline( $h['role'], 'inline' ); ?></p>
		<?php endif; ?>
		<div class="hero__cta up" style="--d:3">
			<?php if ( iluhin_get( 'contact', 'enabled' ) && $h['cta'] ) : ?>
				<a class="btn btn--acc" href="#contact"><?php echo iluhin_kses_inline( $h['cta'], 'format' ); ?> <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a>
			<?php endif; ?>
			<?php if ( iluhin_get( 'cases', 'enabled' ) && $h['cta2'] ) : ?>
				<a class="btn btn--glass glass" href="#cases"><?php echo iluhin_kses_inline( $h['cta2'], 'format' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
	<?php if ( isset( $h['scroll_hint'] ) && 'none' !== $h['scroll_hint'] ) : // assets/js/main.js shows it after an idle pause ?>
		<div class="shint shint--<?php echo esc_attr( $h['scroll_hint'] ); ?>" aria-hidden="true"><span class="shint__ico"></span><span class="shint__t shint__t--v">Листайте вниз</span><span class="shint__t shint__t--h">Листайте вправо</span></div>
	<?php endif; ?>
</section>
