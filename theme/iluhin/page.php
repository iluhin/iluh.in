<?php
/**
 * Regular page.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'ilu-page ilu-page--article' ); ?>>
		<?php get_template_part( 'template-parts/page-head', null, array( 'title' => get_the_title() ) ); ?>
		<div class="prose">
			<?php
			if ( '' === trim( get_the_content() ) && current_user_can( 'edit_post', get_the_ID() ) ) {
				printf(
					'<p class="note">Страница пустая: прошлая тема хранила её содержимое в своём конструкторе. <a href="%s">Откройте редактор</a> и добавьте текст. Это сообщение видите только вы.</p>',
					esc_url( get_edit_post_link() )
				);
			}
			the_content();
			wp_link_pages();
			?>
		</div>
	</article>
	<?php
endwhile;

get_footer();
