<?php
/**
 * The /works/ page shows the works list, like /portfolio/.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$query = new WP_Query(
	array(
		'post_type'      => 'portfolio',
		'posts_per_page' => 12,
		'paged'          => max( 1, get_query_var( 'paged' ), get_query_var( 'page' ) ),
	)
);
?>
<div class="ilu-page">
	<?php get_template_part( 'template-parts/page-head', null, array( 'title' => get_the_title( get_queried_object_id() ) ) ); ?>
	<?php get_template_part( 'template-parts/works-filter' ); ?>
	<?php get_template_part( 'template-parts/works-grid', null, array( 'query' => $query ) ); ?>
</div>
<?php
get_footer();
