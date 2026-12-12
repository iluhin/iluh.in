<?php
/**
 * Compact post row: thumbnail, date, title, excerpt.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;
?>
<a class="post-row" href="<?php the_permalink(); ?>">
	<span class="post-row__img">
		<?php if ( has_post_thumbnail() ) : ?>
			<?php the_post_thumbnail( 'thumbnail', array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
		<?php else : ?>
			<?php echo iluhin_icon( 'pen-nib' ); // phpcs:ignore ?>
		<?php endif; ?>
	</span>
	<span class="post-row__txt">
		<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'j F Y' ) ); ?></time>
		<b><?php the_title(); ?></b>
	</span>
	<?php echo iluhin_icon( 'arrow-right', 'post-row__go' ); // phpcs:ignore ?>
</a>
