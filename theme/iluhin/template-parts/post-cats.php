<?php
/**
 * Blog categories as a glass bar of links: "All" plus every non-empty category except the default one.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$terms = get_terms(
	array(
		'taxonomy'   => 'category',
		'hide_empty' => true,
		'exclude'    => array( (int) get_option( 'default_category' ) ),
	)
);
if ( is_wp_error( $terms ) || ! $terms ) {
	return;
}
$blog    = get_page_by_path( 'blog' );
$posts_page = (int) get_option( 'page_for_posts' ); // not $posts: that global is the main query's list
$all     = $posts_page ? get_permalink( $posts_page ) : ( $blog ? get_permalink( $blog ) : home_url( '/' ) );
$current = is_category() ? get_queried_object_id() : 0;
?>
<nav class="chips glass lens" aria-label="Рубрики" data-r>
	<span class="chips__pill" aria-hidden="true"></span>
	<a class="chips__item" href="<?php echo esc_url( $all ); ?>"<?php echo $current ? '' : ' aria-current="page"'; ?>>Все</a>
	<?php foreach ( $terms as $t ) : ?>
		<a class="chips__item" href="<?php echo esc_url( get_term_link( $t ) ); ?>"<?php echo $current === $t->term_id ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $t->name ); ?> <small><?php echo (int) $t->count; ?></small></a>
	<?php endforeach; ?>
</nav>
