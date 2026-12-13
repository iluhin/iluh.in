<?php
/**
 * Above the blog list: search (always) and the category chips (not on search results).
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="bbar">
	<?php if ( ! is_search() ) : ?>
		<?php get_template_part( 'template-parts/post-cats' ); ?>
	<?php endif; ?>
	<form class="bsearch glass" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" data-r>
		<?php echo iluhin_icon( 'magnifying-glass' ); // phpcs:ignore -- fixed markup ?>
		<input type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="Поиск по блогу" aria-label="Поиск по блогу" required>
		<input type="hidden" name="post_type" value="post">
		<button type="submit" class="bsearch__go">Найти</button>
	</form>
</div>
