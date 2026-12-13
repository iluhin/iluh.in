<?php
/**
 * Blog sidebar: the widgets from "Сайдбар блога", or, while it is empty, the theme's own set:
 * about the author, categories, recent posts, tags.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;
?>
<aside class="bside" aria-label="Сайдбар блога">
	<?php if ( is_active_sidebar( 'blog' ) ) : ?>
		<?php dynamic_sidebar( 'blog' ); ?>
	<?php else : ?>
		<?php
		$iluhin_photo = iluhin_field_image( 'about', 'card_image', 'medium' );
		$iluhin_about = iluhin_get( 'blog', 'sidebar_about' );
		?>
		<section class="bside__box bside__me glass">
			<?php if ( $iluhin_photo ) : ?>
				<img src="<?php echo esc_url( $iluhin_photo ); ?>" alt="" loading="lazy" width="64" height="64">
			<?php endif; ?>
			<h2 class="bside__title"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></h2>
			<?php if ( $iluhin_about ) : ?>
				<p><?php echo esc_html( $iluhin_about ); ?></p>
			<?php endif; ?>
			<a class="btn btn--acc" href="#discuss" data-discuss="Из блога">Обсудить задачу</a>
		</section>

		<?php
		$iluhin_terms = get_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => true,
				'exclude'    => array( (int) get_option( 'default_category' ) ),
			)
		);
		?>
		<?php if ( $iluhin_terms && ! is_wp_error( $iluhin_terms ) ) : ?>
			<section class="bside__box glass">
				<h2 class="bside__title">Рубрики</h2>
				<ul class="bside__cats">
					<?php foreach ( $iluhin_terms as $iluhin_t ) : ?>
						<li><a href="<?php echo esc_url( get_term_link( $iluhin_t ) ); ?>"<?php echo is_category( $iluhin_t->term_id ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $iluhin_t->name ); ?> <small><?php echo (int) $iluhin_t->count; ?></small></a></li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>

		<?php
		$iluhin_recent = get_posts(
			array(
				'numberposts'  => 4,
				'post__not_in' => is_singular( 'post' ) ? array( get_the_ID() ) : array(),
			)
		);
		?>
		<?php if ( $iluhin_recent ) : ?>
			<section class="bside__box glass">
				<h2 class="bside__title">Свежие записи</h2>
				<ul class="bside__posts">
					<?php foreach ( $iluhin_recent as $iluhin_p ) : ?>
						<li>
							<a href="<?php echo esc_url( get_permalink( $iluhin_p ) ); ?>">
								<?php echo get_the_post_thumbnail( $iluhin_p, 'thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) ); // phpcs:ignore -- core markup ?>
								<span><small><?php echo esc_html( get_the_date( 'j F Y', $iluhin_p ) ); ?></small><?php echo esc_html( get_the_title( $iluhin_p ) ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>

		<?php $iluhin_tags = get_tags( array( 'orderby' => 'count', 'order' => 'DESC', 'number' => 20 ) ); ?>
		<?php if ( $iluhin_tags && ! is_wp_error( $iluhin_tags ) ) : ?>
			<section class="bside__box glass">
				<h2 class="bside__title">Метки</h2>
				<p class="bside__tags">
					<?php foreach ( $iluhin_tags as $iluhin_t ) : ?>
						<a href="<?php echo esc_url( get_tag_link( $iluhin_t ) ); ?>">#<?php echo esc_html( $iluhin_t->name ); ?></a>
					<?php endforeach; ?>
				</p>
			</section>
		<?php endif; ?>
	<?php endif; ?>
</aside>
