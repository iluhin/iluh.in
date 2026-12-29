<?php
/**
 * Picture of the 404 page. Args: style (maze, lens, spot, frame, note). The texts are in 404.php.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

// the address the visitor asked for, on the card in the empty frame and in the note
$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- escaped on output
$path = mb_strimwidth( wp_check_invalid_utf8( rawurldecode( $path ), true ), 0, 32, '…', 'UTF-8' );
?>
<div class="nf__art<?php echo 'frame' === $args['style'] ? '"' : '" aria-hidden="true"'; // the gallery holds real links ?>>
<?php if ( 'lens' === $args['style'] ) : ?>
	<span class="nf__num">404</span>
	<span class="nf__num nf__num--lit">404</span>
	<span class="nf__ring"></span>
<?php elseif ( 'spot' === $args['style'] ) : ?>
	<div class="nf__dark">
		<img class="<?php echo iluhin_get( 'hero', 'grayscale' ) ? 'is-mono' : ''; ?>" src="<?php echo esc_url( iluhin_field_image( 'hero', 'photo' ) ); ?>" alt="">
		<span class="nf__num">404</span>
	</div>
<?php
elseif ( 'frame' === $args['style'] ) :
	$works = get_posts(
		array(
			'post_type'      => 'portfolio',
			'posts_per_page' => 4,
			'orderby'        => 'rand', // a different hanging on every visit, as on the front page
			'has_password'   => false,
			'meta_key'       => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery -- a picture is a must here
		)
	);
	foreach ( $works as $work ) :
		?>
		<a class="nf__pic" href="<?php echo esc_url( get_permalink( $work ) ); ?>">
			<span class="nf__edge"><?php echo get_the_post_thumbnail( $work, 'medium_large', array( 'alt' => '' ) ); ?></span>
			<span class="nf__cap"><?php echo esc_html( get_the_title( $work ) ); ?></span>
		</a>
	<?php endforeach; ?>
	<div class="nf__gone" aria-hidden="true">
		<div class="nf__hang">
			<svg class="nf__cord" viewBox="0 0 200 60" preserveAspectRatio="none"><path d="M20 60 100 6l80 54" vector-effect="non-scaling-stroke"/></svg>
			<div class="nf__edge"><div class="nf__hole"><div class="nf__label"><b>Экспонат пропал</b><i><?php echo esc_html( $path ); ?></i><span>Нашедшего просим вернуть</span></div></div></div>
		</div>
		<div class="nf__fell"><span>4</span><span>0</span><span>4</span></div>
	</div>
<?php elseif ( 'note' === $args['style'] ) : ?>
	<div class="nf__sheet">
		<s><?php echo esc_html( $path ); ?></s>
		<?php foreach ( array_values( array_filter( array_map( 'trim', explode( "\n", iluhin_get( 'notfound', 'letter' ) ) ) ) ) as $i => $line ) : ?>
			<p style="--i:<?php echo (int) $i; ?>"><?php echo esc_html( $line ); ?></p>
		<?php endforeach; ?>
	</div>
<?php else : // the logo stands in for the zero; its square walks the corridor between the two brackets ?>
	<span class="nf__num">4</span>
	<svg class="nf__maze" viewBox="6 6 52 52">
		<path class="nf__trail" pathLength="100" d="M10.500 10.500 18.500 18.500V45.500H45.500V18.500H18.500L10.500 10.500"/>
		<path fill="currentColor" d="M22 6h36v52H6V22h9v27h34V15H22z"/><path fill="currentColor" d="M22 22h20v20h-8V30h-4v12h-8z"/>
		<rect class="nf__lost" x="6" y="6" width="9" height="9"/>
	</svg>
	<span class="nf__num">4</span>
<?php endif; ?>
</div>
