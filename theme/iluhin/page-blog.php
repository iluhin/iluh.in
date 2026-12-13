<?php
/**
 * The /blog/ page: lists posts even when it is not set as the posts page.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$query = new WP_Query(
	array(
		'post_type' => 'post',
		'paged'     => max( 1, get_query_var( 'paged' ), get_query_var( 'page' ) ),
	)
);
?>
<div class="ilu-page">
	<?php get_template_part( 'template-parts/page-head', null, array( 'title' => get_the_title( get_queried_object_id() ) ) ); ?>
	<?php get_template_part( 'template-parts/blog-bar' ); ?>
	<?php iluhin_blog_open(); ?>
	<?php get_template_part( 'template-parts/post-list', null, array( 'query' => $query ) ); ?>
	<?php iluhin_blog_close(); ?>
</div>
<?php
get_footer();
