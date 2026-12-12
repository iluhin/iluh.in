<?php
/**
 * Front page: hero plus photo-card panels, vertical or horizontal.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="track" id="track">
	<?php
	get_template_part( 'template-parts/sections/hero' );
	foreach ( iluhin_panel_keys() as $key ) {
		if ( iluhin_get( $key, 'enabled' ) ) {
			get_template_part( 'template-parts/sections/' . $key );
		}
	}
	?>
</div>
<?php
get_footer();
