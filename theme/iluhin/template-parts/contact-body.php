<?php
/**
 * Contact ways, social buttons and the request form: the home contact panel and the Contacts page.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$s = iluhin_get( 'contact' );
// Phone and WhatsApp links are built from the digits of the typed number.
$digits = static function ( $number ) {
	return preg_replace( '/\D+/', '', (string) $number );
};
$phone  = $digits( $s['phone'] );
$wa     = $digits( $s['whatsapp'] );
$ways   = array();
if ( $s['email'] ) {
	$ways['email'] = array( 'mail', 'Скопировать почту', $s['email'], '' );
}
if ( $s['phone'] && $phone ) {
	$ways['phone'] = array( 'phone', 'Позвонить', $s['phone'], 'tel:+' . $phone );
}
if ( $s['whatsapp'] && $wa ) {
	// the same number twice reads as a typo, so the chat tile then says what it does instead
	$ways['whatsapp'] = array( 'whatsapp', 'WhatsApp', $wa === $phone ? 'Написать в чат' : $s['whatsapp'], 'https://wa.me/' . $wa );
}
if ( $s['telegram'] ) {
	$tg     = preg_match( '~t(?:elegram)?\.me/([A-Za-z0-9_]{3,})~', $s['telegram'], $m ) ? '@' . $m[1] : 'Написать';
	$ways['telegram'] = array( 'telegram', 'Telegram', $tg, $s['telegram'] );
}
if ( $s['zoom'] ) {
	$ways['zoom'] = array( 'video-camera', 'Zoom', 'Войти в комнату', $s['zoom'] );
}
if ( $s['teams'] ) {
	$ways['teams'] = array( 'teams', 'Microsoft Teams', $s['teams'], $s['teams_url'] );
}
if ( $s['github'] ) {
	$ways['github'] = array( 'github', 'GitHub', preg_match( '~github\.com/([A-Za-z0-9-]+)~i', $s['github'], $m ) ? '@' . $m[1] : 'Открыть', $s['github'] );
}
// the order set in the settings; "Ещё контакты" rows follow
$fields = iluhin_schema()['contact']['fields'];
$ways   = array_values( array_filter( array_map( fn( $k ) => isset( $ways[ $k ] ) ? $ways[ $k ] : null, iluhin_order_keys( $fields['ways_order'], $s['ways_order'] ) ) ) );
// "Ещё контакты" rows: tiles go after the built-in ones, social buttons after the networks
$more_socials = array();
foreach ( (array) $s['more'] as $row ) {
	$way = iluhin_resume_way( (array) $row );
	if ( ! $way ) {
		continue;
	}
	if ( isset( $row['place'] ) && 'social' === $row['place'] ) {
		$more_socials[] = $way;
	} else {
		$ways[] = $way;
	}
}

$networks = array(
	'vk'        => 'ВКонтакте',
	'youtube'   => 'YouTube',
	'instagram' => 'Instagram',
	'facebook'  => 'Facebook',
	'twitter'   => 'X',
	'nowapp'    => 'Now',
);
$networks = array_merge( array_flip( iluhin_order_keys( $fields['social_order'], $s['social_order'] ) ), $networks );
$networks = array_filter(
	$networks,
	function ( $key ) use ( $s ) {
		return ! empty( $s[ $key ] );
	},
	ARRAY_FILTER_USE_KEY
);
$meta     = array_intersect_key( $networks, array( 'instagram' => 1, 'facebook' => 1 ) );
?>
<div class="cwrap"><div class="cwrap__grid">
<div class="cinfo">
<?php if ( $s['lead'] ) : ?>
	<p class="lead" data-r><?php echo iluhin_kses_inline( $s['lead'], 'inline' ); ?></p>
<?php endif; ?>
<?php if ( $ways ) : ?>
	<ul class="cways" data-r>
		<?php foreach ( $ways as $way ) : ?>
			<?php if ( 'mail' === $way[0] ) : ?>
			<li>
				<button class="cway cway--mail" id="mail" type="button" data-email="<?php echo esc_attr( $s['email'] ); ?>" aria-label="Скопировать почту <?php echo esc_attr( $s['email'] ); ?>">
					<?php echo iluhin_icon( 'envelope' ); // phpcs:ignore ?>
					<span><small>Скопировать почту</small><b><?php echo esc_html( $s['email'] ); ?></b></span>
				</button>
			</li>
				<?php continue; ?>
			<?php endif; ?>
			<li>
				<?php
				// a link pasted as http:// (Teams invites, Zoom rooms) still opens: these services all serve https
				$way[3] = preg_replace( '~^http://~i', 'https://', (string) $way[3] );
				$tag    = $way[3] ? 'a' : 'div';
				?>
				<<?php echo $tag; // phpcs:ignore ?> class="cway cway--<?php echo esc_attr( $way[0] ); ?>"<?php if ( $way[3] ) : ?> href="<?php echo esc_url( $way[3], array( 'tel', 'mailto', 'https' ) ); ?>"<?php echo 0 === strpos( $way[3], 'https' ) ? ' target="_blank" rel="noopener"' : ''; ?><?php endif; ?>>
					<?php echo iluhin_icon( $way[0] ); // phpcs:ignore ?>
					<span><small><?php echo esc_html( $way[1] ); ?></small><b><?php echo esc_html( $way[2] ); ?></b></span>
				</<?php echo $tag; // phpcs:ignore ?>>
			</li>
		<?php endforeach; ?>
	</ul>
<?php endif; ?>
<?php if ( $networks || $more_socials ) : ?>
	<div class="socials" data-r>
		<?php if ( $s['social_title'] ) : ?>
			<h3 class="socials__title"><?php echo iluhin_kses_inline( $s['social_title'], 'format' ); ?></h3>
		<?php endif; ?>
		<div class="socials__list">
			<?php foreach ( $networks as $key => $label ) : ?>
				<a class="soc soc--<?php echo esc_attr( $key ); ?>" href="<?php echo esc_url( $s[ $key ] ); ?>" target="_blank" rel="noopener me" aria-label="<?php echo esc_attr( $label ); ?>" title="<?php echo esc_attr( $label ); ?>"><?php echo iluhin_icon( $key ); // phpcs:ignore ?><?php echo isset( $meta[ $key ] ) ? '<sup aria-hidden="true">*</sup>' : ''; ?></a>
			<?php endforeach; ?>
			<?php foreach ( $more_socials as $way ) : ?>
				<a class="soc soc--<?php echo esc_attr( $way[0] ); ?>" href="<?php echo esc_url( preg_replace( '~^http://~i', 'https://', $way[3] ), array( 'tel', 'mailto', 'https' ) ); ?>"<?php echo 0 === stripos( $way[3], 'http' ) ? ' target="_blank" rel="noopener me"' : ''; ?> aria-label="<?php echo esc_attr( $way[1] ); ?>" title="<?php echo esc_attr( $way[1] ); ?>"><?php echo iluhin_icon( $way[0] ); // phpcs:ignore ?></a>
			<?php endforeach; ?>
		</div>
		<?php if ( $meta ) : ?>
			<p class="socials__note">* <?php echo esc_html( implode( ' и ', $meta ) ); ?> принадлежат компании Meta, признанной экстремистской организацией и запрещённой в России.</p>
		<?php endif; ?>
	</div>
<?php endif; ?>
</div>
<?php get_template_part( 'template-parts/contact-form' ); ?>
</div></div>
