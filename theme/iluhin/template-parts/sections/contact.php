<?php
/**
 * Contact panel with the request form.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

iluhin_panel_open( 'contact', 'panel--contact' );
?>
<?php get_template_part( 'template-parts/contact-body' ); ?>
<?php
iluhin_panel_close();
