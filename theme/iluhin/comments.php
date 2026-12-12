<?php
/**
 * Comments.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}
?>
<section class="comments-area" id="comments">
	<?php if ( have_comments() ) : ?>
		<h2>Комментарии: <?php echo (int) get_comments_number(); ?></h2>
		<ol class="comment-list">
			<?php wp_list_comments( array( 'style' => 'ol', 'avatar_size' => 32, 'short_ping' => true ) ); ?>
		</ol>
		<?php the_comments_navigation(); ?>
	<?php endif; ?>
	<?php comment_form( array( 'title_reply' => 'Оставить комментарий', 'label_submit' => 'Отправить' ) ); ?>
</section>
