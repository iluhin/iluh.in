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
<?php
// Phone and WhatsApp links are built from the digits of the typed number.
$digits = static function ( $number ) {
	return preg_replace( '/\D+/', '', (string) $number );
};
$lines  = array();
if ( $s['phone'] && $digits( $s['phone'] ) ) {
	$lines[] = array( 'Телефон', $s['phone'], 'tel:+' . $digits( $s['phone'] ) );
}
if ( $s['whatsapp'] && $digits( $s['whatsapp'] ) ) {
	$lines[] = array( 'WhatsApp', $s['whatsapp'], 'https://wa.me/' . $digits( $s['whatsapp'] ) );
}
if ( $s['teams'] ) {
	$lines[] = array( 'Microsoft Teams', $s['teams'], '' );
}
?>
<div class="cwrap"><div class="cwrap__grid">
<div class="cinfo">
<?php if ( $s['lead'] ) : ?>
	<p class="lead" data-r><?php echo esc_html( $s['lead'] ); ?></p>
<?php endif; ?>
<?php if ( $s['email'] ) : ?>
	<button class="mail" id="mail" type="button" data-r data-email="<?php echo esc_attr( $s['email'] ); ?>" aria-label="Скопировать почту <?php echo esc_attr( $s['email'] ); ?>"><?php echo esc_html( $s['email'] ); ?> <?php echo iluhin_icon( 'copy' ); // phpcs:ignore ?></button>
<?php endif; ?>
<?php if ( $lines ) : ?>
	<dl class="clist" data-r>
		<?php foreach ( $lines as $line ) : ?>
			<div>
				<dt><?php echo esc_html( $line[0] ); ?></dt>
				<dd>
					<?php if ( $line[2] ) : ?>
						<a href="<?php echo esc_url( $line[2], array( 'tel', 'https' ) ); ?>"<?php echo 0 === strpos( $line[2], 'https' ) ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $line[1] ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $line[1] ); ?>
					<?php endif; ?>
				</dd>
			</div>
		<?php endforeach; ?>
	</dl>
<?php endif; ?>
</div>
<?php get_template_part( 'template-parts/contact-form' ); ?>
</div></div>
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
