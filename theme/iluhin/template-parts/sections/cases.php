<?php
/**
 * Cases panel: random works plus a tile to the full list.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$s     = iluhin_get( 'cases' );
$works = new WP_Query(
	array(
		'post_type'           => 'portfolio',
		'posts_per_page'      => (int) $s['count'],
		'orderby'             => 'rand', // a different selection on every visit
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	)
);
$total = (int) ( wp_count_posts( 'portfolio' )->publish ?? 0 );

iluhin_panel_open( 'cases', '', $works->posts );
?>
<div class="works works--<?php echo esc_attr( $s['view'] ); ?>">
	<?php
	while ( $works->have_posts() ) {
		$works->the_post();
		get_template_part( 'template-parts/work-card' );
	}
	wp_reset_postdata();
	?>
	<?php if ( $s['all_label'] && $s['all_url'] ) : ?>
		<a class="work work--all glass" href="<?php echo esc_url( iluhin_url( $s['all_url'] ) ); ?>" data-r>
			<?php if ( $total > 0 ) : ?><b><?php echo (int) $total; ?></b><?php endif; ?>
			<span><?php echo iluhin_kses_inline( $s['all_label'], 'format' ); ?> <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></span>
		</a>
	<?php endif; ?>
</div>
<?php if ( ! $works->post_count && current_user_can( 'edit_posts' ) ) : ?>
	<p class="note">Работ пока нет. Добавьте их в админке: «Работы» → «Добавить работу». Этот текст видите только вы.</p>
<?php endif; ?>
<?php
iluhin_panel_close();
