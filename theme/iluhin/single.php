<?php
/**
 * Single post (works have single-portfolio.php).
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'ilu-page ilu-page--article' . ( iluhin_blog_side() ? ' ilu-page--aside' : '' ) ); ?>>
		<?php
		get_template_part(
			'template-parts/page-head',
			null,
			array(
				'title'  => get_the_title(),
				'kicker' => get_the_date( 'j F Y' ),
			)
		);
		?>
		<?php iluhin_blog_open(); ?>
		<?php if ( has_post_thumbnail() ) : ?>
			<figure class="article__cover"><?php the_post_thumbnail( 'large', array( 'alt' => '' ) ); ?></figure>
		<?php endif; ?>
		<?php echo iluhin_post_top_html( get_the_ID() ); // phpcs:ignore -- escaped inside ?>
		<div class="prose">
			<?php
			the_content();
			wp_link_pages();
			?>
		</div>
		<?php echo iluhin_post_bottom_html( get_the_ID() ); // phpcs:ignore -- escaped inside ?>
		<?php the_tags( '<p class="tags"><span class="tags__label">Теги</span>', '', '</p>' ); ?>
		<nav class="post-nav" data-end aria-label="Соседние записи">
			<?php previous_post_link( '<div class="post-nav__prev">%link</div>', '<small>Раньше</small>%title' ); ?>
			<?php next_post_link( '<div class="post-nav__next">%link</div>', '<small>Позже</small>%title' ); ?>
		</nav>
		<?php
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
		iluhin_blog_close();
		?>
	</article>
	<?php
endwhile;

get_footer();
