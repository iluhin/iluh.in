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
<?php if ( $s['facts'] ) : ?>
	<dl class="facts" data-r>
		<?php foreach ( $s['facts'] as $f ) : ?>
			<?php
			if ( false !== strpos( $f['value'], '{age}' ) ) {
				$age = iluhin_age( isset( $s['birth'] ) ? $s['birth'] : '' );
				if ( '' === $age ) {
					continue;
				}
				$f['value'] = str_replace( '{age}', $age, $f['value'] );
			}
			?>
			<dt><?php echo esc_html( $f['label'] ); ?></dt>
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
		<p class="sub" data-r><?php echo esc_html( $s['lead_title'] ); ?></p>
	<?php endif; ?>
	<div class="lead" data-r><?php echo wp_kses_post( wpautop( esc_html( $s['lead'] ) ) ); ?></div>
<?php endif; ?>
<?php if ( $s['btn_label'] && $s['btn_url'] ) : ?>
	<div class="about__cta" data-r>
		<a class="btn btn--glass glass" href="<?php echo esc_url( iluhin_url( $s['btn_url'] ) ); ?>"><?php echo esc_html( $s['btn_label'] ); ?> <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a>
	</div>
<?php endif; ?>
<?php
iluhin_panel_close();
