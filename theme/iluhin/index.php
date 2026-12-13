<?php
/**
 * Blog, archives and search.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( is_search() ) {
	/* translators: %s: search query. */
	$title = sprintf( 'Поиск: %s', get_search_query() );
} elseif ( is_archive() ) {
	$title = wp_strip_all_tags( get_the_archive_title() );
} else {
	$title = 'Блог';
}
?>
<div class="ilu-page">
	<?php get_template_part( 'template-parts/page-head', null, array( 'title' => $title, 'kicker' => is_archive() || is_search() ? 'Блог' : '' ) ); ?>
	<?php get_template_part( 'template-parts/blog-bar' ); ?>
	<?php if ( is_search() && $GLOBALS['wp_query']->found_posts ) : ?>
		<p class="bfound"><?php echo esc_html( sprintf( 'Найдено записей: %d', (int) $GLOBALS['wp_query']->found_posts ) ); ?></p>
	<?php endif; ?>
	<?php iluhin_blog_open(); ?>
	<?php get_template_part( 'template-parts/post-list', null, array( 'empty' => is_search() ? 'Ничего не нашлось. Попробуйте другое слово или загляните в рубрики.' : '' ) ); ?>
	<?php iluhin_blog_close(); ?>
</div>
<?php
get_footer();
