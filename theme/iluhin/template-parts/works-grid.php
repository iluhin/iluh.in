<?php
/**
 * Works grid with pagination. Args: query (WP_Query, optional; main query by default).
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$query = isset( $args['query'] ) ? $args['query'] : $GLOBALS['wp_query'];
?>
<?php if ( $query->have_posts() ) : ?>
	<div class="works works--page">
		<?php
		while ( $query->have_posts() ) {
			$query->the_post();
			get_template_part( 'template-parts/work-card' );
		}
		?>
	</div>
	<?php iluhin_pagination( $query ); ?>
	<?php wp_reset_postdata(); ?>
<?php else : ?>
	<p class="empty">Работы скоро появятся.</p>
<?php endif; ?>
