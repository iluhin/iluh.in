<?php
/**
 * Post card for blog listings.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$iluhin_tag = isset( $args['tag'] ) && 'h3' === $args['tag'] ? 'h3' : 'h2'; // h3 inside front-page sections
?>
<article <?php post_class( 'post-card' ); ?> data-r>
	<a href="<?php the_permalink(); ?>">
		<figure>
			<?php if ( has_post_thumbnail() ) : ?>
				<?php the_post_thumbnail( 'iluhin-wide', array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
			<?php else : ?>
				<span class="work__blank"><?php echo esc_html( mb_substr( get_the_title(), 0, 1 ) ); ?></span>
			<?php endif; ?>
			<?php
			$iluhin_cat = array_values( array_filter( get_the_category(), fn( $c ) => (int) get_option( 'default_category' ) !== $c->term_id ) );
			if ( $iluhin_cat ) :
				?>
				<span class="post-card__cat glass"><?php echo esc_html( $iluhin_cat[0]->name ); ?></span>
			<?php endif; ?>
		</figure>
		<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'j F Y' ) ); ?></time>
		<<?php echo $iluhin_tag; // phpcs:ignore -- fixed value ?>><?php the_title(); ?></<?php echo $iluhin_tag; // phpcs:ignore ?>>
		<p><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>
	</a>
</article>
