<?php
/**
 * About panel.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$s = iluhin_get( 'about' );
iluhin_panel_open( 'about' );
?>
<?php echo iluhin_freelance_badge(); // phpcs:ignore -- escaped inside ?>
<?php $facts = iluhin_about_facts(); ?>
<?php if ( $facts ) : ?>
	<dl class="facts" data-r>
		<?php foreach ( $facts as $f ) : ?>
			<dt><?php echo iluhin_kses_inline( $f['label'], 'format' ); ?></dt>
			<dd>
				<?php if ( is_email( $f['value'] ) ) : ?>
					<a href="mailto:<?php echo esc_attr( $f['value'] ); ?>"><?php echo esc_html( $f['value'] ); ?></a>
				<?php else : ?>
					<?php echo esc_html( $f['value'] ); ?>
				<?php endif; ?>
			</dd>
		<?php endforeach; ?>
	</dl>
<?php endif; ?>
<?php if ( $s['lead'] ) : ?>
	<?php if ( $s['lead_title'] ) : ?>
		<p class="sub" data-r><?php echo iluhin_kses_inline( $s['lead_title'], 'format' ); ?></p>
	<?php endif; ?>
	<div class="lead" data-r><?php echo wp_kses_post( wpautop( iluhin_kses_inline( $s['lead'], 'block' ) ) ); ?></div>
<?php endif; ?>
<?php if ( $s['btn_label'] && $s['btn_url'] ) : ?>
	<div class="about__cta" data-r>
		<a class="btn btn--glass glass" href="<?php echo esc_url( iluhin_url( $s['btn_url'] ) ); ?>"><?php echo iluhin_kses_inline( $s['btn_label'], 'format' ); ?> <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a>
	</div>
<?php endif; ?>
<?php
iluhin_panel_close();
