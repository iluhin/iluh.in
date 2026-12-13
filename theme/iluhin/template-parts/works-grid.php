<?php
/**
 * Works grid with pagination. Args: query (WP_Query, optional; main query by default).
 * With "load on scroll" on, main.js fetches the next page and adds its cards here.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$query = isset( $args['query'] ) ? $args['query'] : $GLOBALS['wp_query'];
$view  = iluhin_get( 'cases', 'page_view' );
$view  = 'list' === $view ? 'list works--page-list' : 'page-' . $view; // the list reuses the front-page list look
?>
<?php if ( $query->have_posts() ) : ?>
	<div class="plist"<?php echo iluhin_get( 'cases', 'infinite' ) ? ' data-infinite' : ''; ?>>
		<div class="works works--page works--<?php echo esc_attr( $view ); ?>">
			<?php
			while ( $query->have_posts() ) {
				$query->the_post();
				get_template_part( 'template-parts/work-card' );
			}
			?>
		</div>
		<?php iluhin_pagination( $query ); ?>
	</div>
	<?php wp_reset_postdata(); ?>
<?php else : ?>
	<p class="empty">Работы скоро появятся.</p>
<?php endif; ?>
