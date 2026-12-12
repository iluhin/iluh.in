<?php
/**
 * Plugin Name:       Iluhin Translate
 * Plugin URI:        https://iluh.in
 * Description:       AI translation of the site: pages, posts, works and every text of the theme, with addresses like /en/.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Илья Анисимов
 * Author URI:        https://iluh.in
 * License:           Proprietary. All rights reserved.
 * Text Domain:       iluhin-translate
 *
 * @package   IluhinTranslate
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

define( 'ILT_VERSION', '1.0.0' );
define( 'ILT_DIR', __DIR__ );
define( 'ILT_URI', plugins_url( '', __FILE__ ) );

require ILT_DIR . '/inc/settings.php';
require ILT_DIR . '/inc/langs.php';

// Decide the language of this request before WordPress parses the address and before the filters below.
ilt_route();

require ILT_DIR . '/inc/store.php';
require ILT_DIR . '/inc/html.php';
require ILT_DIR . '/inc/ai.php';
require ILT_DIR . '/inc/jobs.php';
require ILT_DIR . '/inc/flags.php';
require ILT_DIR . '/inc/front.php';
require ILT_DIR . '/inc/sitemap.php';

if ( is_admin() ) {
	require ILT_DIR . '/inc/admin.php';
	require ILT_DIR . '/inc/metabox.php';
}
