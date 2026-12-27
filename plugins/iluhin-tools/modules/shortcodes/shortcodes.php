<?php
/**
 * ILUHIN TOOLS module "Шорткоды" (required): content shortcodes in the site's style: buttons, boxes,
 * notes, columns, tabs, spoilers, quotes, video, lightbox and more. Understands the su_ shortcodes of
 * Shortcodes Ultimate while that plugin is off. Formerly the Iluhin Shortcodes plugin.
 *
 * Version: 2.6
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

define( 'ILUS_VERSION', '1.2.4' );
define( 'ILUS_DIR', __DIR__ );
define( 'ILUS_URI', plugins_url( '', __FILE__ ) );

require ILUS_DIR . '/inc/helpers.php';
require ILUS_DIR . '/inc/text.php';
require ILUS_DIR . '/inc/blocks.php';
require ILUS_DIR . '/inc/layout.php';
require ILUS_DIR . '/inc/lightbox.php';
require ILUS_DIR . '/inc/slider.php';
require ILUS_DIR . '/inc/app.php';
require ILUS_DIR . '/inc/extras.php';
require ILUS_DIR . '/inc/code.php';

if ( is_admin() ) {
	require ILUS_DIR . '/inc/admin.php';
}
if ( is_admin() || wp_doing_ajax() ) {
	require ILUS_DIR . '/inc/schema.php';
}
// The block is registered on every request so the editor's REST calls know it.
require ILUS_DIR . '/inc/builder.php';

// Registered late so an active Shortcodes Ultimate keeps its own su_ tags.
add_action( 'init', 'ilus_register_all', 20 );
add_action( 'wp_print_footer_scripts', 'ilus_print_script_labels', 1 );
