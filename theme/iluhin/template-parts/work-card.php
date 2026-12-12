<?php
/**
 * One work tile, used on the front page and in the works archive.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;
?>
<a class="work" href="<?php the_permalink(); ?>" data-r>
	<figure>
		<?php if ( has_post_thumbnail() ) : ?>
			<?php the_post_thumbnail( 'iluhin-wide', array( 'loading' => 'lazy', 'alt' => get_the_title() ) ); ?>
		<?php else : ?>
			<span class="work__blank"><?php echo esc_html( mb_substr( get_the_title(), 0, 1 ) ); ?></span>
		<?php endif; ?>
		<span class="work__plus glass"><?php echo iluhin_icon( 'arrow-up-right' ); // phpcs:ignore ?></span>
	</figure>
	<?php $cats = get_the_terms( get_the_ID(), 'portfolio_categories' ); ?>
	<?php if ( $cats && ! is_wp_error( $cats ) ) : ?>
		<small class="work__cat"><?php echo esc_html( implode( ', ', wp_list_pluck( $cats, 'name' ) ) ); ?></small>
	<?php endif; ?>
	<h4><?php the_title(); ?></h4>
	<?php if ( has_excerpt() ) : ?>
		<p><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>
	<?php endif; ?>
</a>
