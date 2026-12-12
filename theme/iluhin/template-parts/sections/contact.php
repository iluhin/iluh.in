<?php
/**
 * Contact panel with the request form.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$s = iluhin_get( 'contact' );
iluhin_panel_open( 'contact', 'panel--contact' );
?>
<?php if ( $s['lead'] ) : ?>
	<p class="lead" data-r><?php echo esc_html( $s['lead'] ); ?></p>
<?php endif; ?>
<?php if ( $s['email'] ) : ?>
	<button class="mail" id="mail" type="button" data-r data-email="<?php echo esc_attr( $s['email'] ); ?>" aria-label="Скопировать почту <?php echo esc_attr( $s['email'] ); ?>"><?php echo esc_html( $s['email'] ); ?> <?php echo iluhin_icon( 'copy' ); // phpcs:ignore ?></button>
<?php endif; ?>
<?php get_template_part( 'template-parts/contact-form' ); ?>
<div class="foot">
	<span><?php echo esc_html( iluhin_copyright() ); ?></span>
	<?php if ( $s['privacy_url'] ) : ?>
		<span class="foot-dot" aria-hidden="true"></span>
		<a href="<?php echo esc_url( iluhin_url( $s['privacy_url'] ) ); ?>"><span class="foot-full">Политика конфиденциальности</span><span class="foot-short">Конфиденциальность</span></a>
	<?php endif; ?>
</div>
<?php
iluhin_panel_close();
