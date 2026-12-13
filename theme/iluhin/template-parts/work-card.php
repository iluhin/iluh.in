<?php
/**
 * One work tile, used on the front page and in the works archive. The cover opens a popup
 * card (assets/js/main.js, dialog in footer.php), the arrow and the title go to the work page.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

iluhin_work_dialog_needed( true );
$iluhin_title = get_the_title();
$iluhin_cats  = iluhin_work_cats( get_the_ID() );
$iluhin_link  = iluhin_work_meta( get_the_ID() )['link'];
$iluhin_pics  = iluhin_work_photos( get_the_ID() );
?>
<article class="work" data-r>
	<figure>
		<button type="button" class="work__open" aria-haspopup="dialog" aria-label="<?php echo esc_attr( 'Коротко о работе: ' . $iluhin_title ); ?>">
			<?php if ( has_post_thumbnail() ) : ?>
				<?php the_post_thumbnail( 'iluhin-wide', array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
			<?php else : ?>
				<span class="work__blank"><?php echo esc_html( mb_substr( $iluhin_title, 0, 1 ) ); ?></span>
			<?php endif; ?>
		</button>
		<a class="work__plus glass" href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr( 'Страница работы: ' . $iluhin_title ); ?>"><?php echo iluhin_icon( 'arrow-up-right' ); // phpcs:ignore ?></a>
	</figure>
	<?php if ( $iluhin_cats ) : ?>
		<small class="work__cat"><?php echo esc_html( $iluhin_cats ); ?></small>
	<?php endif; ?>
	<h4><a href="<?php the_permalink(); ?>"><?php echo esc_html( $iluhin_title ); ?></a></h4>
	<?php if ( has_excerpt() ) : ?>
		<p><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>
	<?php endif; ?>
	<template class="work__more" data-link="<?php echo esc_url( $iluhin_link ); ?>"<?php echo count( $iluhin_pics ) > 1 ? ' data-photos="' . esc_attr( wp_json_encode( $iluhin_pics ) ) . '"' : ''; ?>>
		<?php echo iluhin_work_info_html( get_the_ID() ); // phpcs:ignore -- escaped inside ?>
		<p><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>
	</template>
</article>
