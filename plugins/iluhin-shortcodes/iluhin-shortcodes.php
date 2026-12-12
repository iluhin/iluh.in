<?php
/**
 * Plugin Name:       Iluhin Shortcodes
 * Plugin URI:        https://iluh.in
 * Description:       Basic content shortcodes in the site's style: buttons, boxes, notes, columns, tabs, spoilers, quotes, video, lightbox and more. Understands the su_ shortcodes of Shortcodes Ultimate while that plugin is off.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Илья Анисимов
 * Author URI:        https://iluh.in
 * License:           Proprietary. All rights reserved.
 * Text Domain:       iluhin-shortcodes
 *
 * @package   IluhinShortcodes
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

define( 'ILUS_VERSION', '1.0.0' );
define( 'ILUS_DIR', __DIR__ );
define( 'ILUS_URI', plugins_url( '', __FILE__ ) );

require ILUS_DIR . '/inc/helpers.php';
require ILUS_DIR . '/inc/text.php';
require ILUS_DIR . '/inc/blocks.php';
require ILUS_DIR . '/inc/layout.php';
require ILUS_DIR . '/inc/lightbox.php';

if ( is_admin() ) {
	require ILUS_DIR . '/inc/admin.php';
}

// Registered late so an active Shortcodes Ultimate keeps its own su_ tags.
add_action( 'init', 'ilus_register_all', 20 );
