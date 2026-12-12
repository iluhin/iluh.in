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
<?php
$networks = array(
	'telegram'  => 'Telegram',
	'vk'        => 'ВКонтакте',
	'youtube'   => 'YouTube',
	'instagram' => 'Instagram',
	'facebook'  => 'Facebook',
);
$networks = array_filter(
	$networks,
	function ( $key ) use ( $s ) {
		return ! empty( $s[ $key ] );
	},
	ARRAY_FILTER_USE_KEY
);
$meta     = array_intersect_key( $networks, array( 'instagram' => 1, 'facebook' => 1 ) );
?>
<?php if ( $networks ) : ?>
	<div class="socials" data-r>
		<?php if ( $s['social_title'] ) : ?>
			<h3 class="socials__title"><?php echo esc_html( $s['social_title'] ); ?></h3>
		<?php endif; ?>
		<div class="socials__list">
			<?php foreach ( $networks as $key => $label ) : ?>
				<a class="soc soc--<?php echo esc_attr( $key ); ?>" href="<?php echo esc_url( $s[ $key ] ); ?>" target="_blank" rel="noopener me">
					<?php echo iluhin_icon( $key ); // phpcs:ignore ?>
					<span><b><?php echo esc_html( $label ); ?><?php echo isset( $meta[ $key ] ) ? '*' : ''; ?></b><small><?php echo 'youtube' === $key ? 'Смотреть' : 'Подписаться'; ?></small></span>
				</a>
			<?php endforeach; ?>
		</div>
		<?php if ( $meta ) : ?>
			<p class="socials__note">* <?php echo esc_html( implode( ' и ', $meta ) ); ?> принадлежат компании Meta, признанной экстремистской организацией и запрещённой в России.</p>
		<?php endif; ?>
	</div>
<?php endif; ?>
<?php
iluhin_panel_close();
