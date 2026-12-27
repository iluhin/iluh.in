<?php
/**
 * ILUHIN TOOLS module "Перевод сайта": AI translation of the site: pages, posts, works and every
 * text of the theme, with addresses like /en/. Formerly the Iluhin Translate plugin; its settings,
 * translations and option names are kept as they were.
 *
 * Version: 2.7
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

define( 'ILT_VERSION', '2.7' ); // same as in the header: browsers reload the scripts by it
define( 'ILT_DIR', __DIR__ );
define( 'ILT_URI', plugins_url( '', __FILE__ ) );

require ILT_DIR . '/inc/settings.php';
require ILT_DIR . '/inc/langs.php';

// Decide the language of this request before WordPress parses the address and before the filters below.
ilt_route();

require ILT_DIR . '/inc/store.php';
require ILT_DIR . '/inc/html.php';
// The interactive plan owns publication. Legacy cron workers bypassed review.
require ILT_DIR . '/inc/flags.php';
require ILT_DIR . '/inc/front.php';
require ILT_DIR . '/inc/sitemap.php';

if ( is_admin() ) {
	require ILT_DIR . '/inc/admin.php';
	require ILT_DIR . '/inc/studio.php';
	require ILT_DIR . '/inc/metabox.php';
}

// An active standalone Local plugin already registered its AJAX and front-end hooks.
if ( ! function_exists( 'iluq_ready' ) ) {
	require ILT_DIR . '/local/queue.php';
}
if ( is_admin() ) {
	require ILT_DIR . '/local/screen.php';
}
