<?php
/**
 * Latest posts panel.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$s     = iluhin_get( 'blog' );
$latest = new WP_Query(
	array(
		'post_type'           => 'post',
		'posts_per_page'      => (int) $s['count'],
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	)
);

iluhin_panel_open( 'blog' );
?>
<?php if ( 'list' === $s['view'] ) : ?>
	<ul class="posts posts--2">
		<?php
		while ( $latest->have_posts() ) :
			$latest->the_post();
			?>
			<li data-r><?php get_template_part( 'template-parts/post-row' ); ?></li>
			<?php
		endwhile;
		?>
	</ul>
<?php elseif ( 'featured' === $s['view'] && $latest->have_posts() ) : ?>
	<div class="post-feature">
		<?php
		$latest->the_post();
		get_template_part( 'template-parts/post-card', null, array( 'tag' => 'h3' ) );
		?>
		<ul class="posts posts--2">
			<?php
			while ( $latest->have_posts() ) :
				$latest->the_post();
				?>
				<li data-r><?php get_template_part( 'template-parts/post-row' ); ?></li>
				<?php
			endwhile;
			?>
		</ul>
	</div>
<?php else : ?>
	<div class="post-grid">
		<?php
		while ( $latest->have_posts() ) :
			$latest->the_post();
			get_template_part( 'template-parts/post-card', null, array( 'tag' => 'h3' ) );
		endwhile;
		?>
	</div>
<?php endif; ?>
<?php wp_reset_postdata(); ?>
<?php if ( $s['all_label'] && $s['all_url'] ) : ?>
	<div class="about__cta" data-r>
		<a class="btn btn--glass glass" href="<?php echo esc_url( iluhin_url( $s['all_url'] ) ); ?>"><?php echo iluhin_kses_inline( $s['all_label'], 'format' ); ?> <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a>
	</div>
<?php endif; ?>
<?php
iluhin_panel_close();
