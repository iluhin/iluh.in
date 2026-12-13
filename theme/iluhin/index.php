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
	<?php if ( ! is_search() && ( is_home() || is_category() ) ) : ?>
		<?php get_template_part( 'template-parts/post-cats' ); ?>
	<?php endif; ?>
	<?php get_template_part( 'template-parts/post-list' ); ?>
</div>
<?php
get_footer();
