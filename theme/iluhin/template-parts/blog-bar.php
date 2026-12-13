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
	<?php echo iluhin_search_form( 'glass' ); // phpcs:ignore -- escaped inside ?>
</div>
