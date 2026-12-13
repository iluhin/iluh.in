<?php
/**
 * Post cards in the layout chosen in Blog settings, with pagination. Args: query (WP_Query, optional; main query by default).
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$query = isset( $args['query'] ) ? $args['query'] : $GLOBALS['wp_query'];
$view  = iluhin_get( 'blog', 'page_view' );
$class = in_array( $view, array( 'magazine', 'mosaic', 'feed' ), true ) ? 'post-wall post-wall--' . $view : 'post-grid';
?>
<?php if ( $query->have_posts() ) : ?>
	<div class="<?php echo esc_attr( $class ); ?>">
		<?php
		while ( $query->have_posts() ) {
			$query->the_post();
			get_template_part( 'template-parts/post-card' );
		}
		?>
	</div>
	<?php iluhin_pagination( $query ); ?>
	<?php wp_reset_postdata(); ?>
<?php else : ?>
	<p class="empty">Здесь пока ничего нет.</p>
<?php endif; ?>
