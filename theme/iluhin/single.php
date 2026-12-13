<?php
/**
 * Single post or work.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$is_work = 'portfolio' === get_post_type();
	?>
	<article <?php post_class( 'ilu-page ilu-page--article' . ( iluhin_blog_side() ? ' ilu-page--aside' : '' ) ); ?>>
		<?php
		get_template_part(
			'template-parts/page-head',
			null,
			array(
				'title'  => get_the_title(),
				'kicker' => $is_work ? 'Работа' : get_the_date( 'j F Y' ),
			)
		);
		?>
		<?php if ( $is_work ) : // cover on the left; category, details and actions on the right, like the old site ?>
			<?php
			$iluhin_info = iluhin_work_info_html( get_the_ID() );
			$iluhin_cats = iluhin_work_cats( get_the_ID() );
			$iluhin_link = iluhin_work_meta( get_the_ID() )['link'];
			?>
			<div class="wtop<?php echo has_post_thumbnail() ? '' : ' wtop--bare'; ?>">
				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="article__cover"><?php the_post_thumbnail( 'large', array( 'alt' => '' ) ); ?></figure>
				<?php endif; ?>
				<aside class="wsum glass" aria-label="О работе">
					<?php if ( $iluhin_cats ) : ?>
						<p class="work__cat"><?php echo esc_html( $iluhin_cats ); ?></p>
					<?php endif; ?>
					<?php echo $iluhin_info; // phpcs:ignore -- escaped inside ?>
					<div class="wsum__acts">
						<?php if ( $iluhin_link ) : ?>
							<a class="btn btn--glass glass" href="<?php echo esc_url( $iluhin_link ); ?>" target="_blank" rel="noopener">Открыть сайт <?php echo iluhin_icon( 'arrow-up-right' ); // phpcs:ignore ?></a>
						<?php endif; ?>
						<a class="btn btn--acc" href="#discuss" data-discuss="<?php echo esc_attr( 'Похожий проект: ' . wp_strip_all_tags( get_the_title() ) ); ?>">Хочу похожий</a>
					</div>
				</aside>
			</div>
		<?php else : ?>
			<?php iluhin_blog_open(); ?>
			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="article__cover"><?php the_post_thumbnail( 'large', array( 'alt' => '' ) ); ?></figure>
			<?php endif; ?>
		<?php endif; ?>
		<div class="prose">
			<?php
			the_content();
			wp_link_pages();
			?>
		</div>
		<?php if ( ! $is_work ) : ?>
			<?php the_tags( '<p class="tags"><span class="tags__label">Теги</span>', '', '</p>' ); ?>
			<nav class="post-nav" aria-label="Соседние записи">
				<?php previous_post_link( '<div class="post-nav__prev">%link</div>', '<small>Раньше</small>%title' ); ?>
				<?php next_post_link( '<div class="post-nav__next">%link</div>', '<small>Позже</small>%title' ); ?>
			</nav>
			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
			iluhin_blog_close();
			?>
		<?php endif; ?>
	</article>
	<?php
endwhile;

get_footer();
