<?php
/**
 * Blog sidebar: the widgets from "Сайдбар блога", or, while it is empty, the theme's own boxes
 * (inc/widgets.php): search, about, categories, recent posts, tags.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;
?>
<aside class="bside" aria-label="Сайдбар блога">
	<?php
	if ( is_active_sidebar( 'blog' ) ) {
		dynamic_sidebar( 'blog' );
	} else {
		iluhin_bside_defaults();
	}
	?>
</aside>
