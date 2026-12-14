<?php
/**
 * ILUHIN TOOLS module "Перевод сайта ИИ": AI translation of the site: pages, posts, works and every
 * text of the theme, with addresses like /en/. Formerly the Iluhin Translate plugin; its settings,
 * translations and option names are kept as they were.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

define( 'ILT_VERSION', '1.2.0' );
define( 'ILT_DIR', __DIR__ );
define( 'ILT_URI', plugins_url( '', __FILE__ ) );

require ILT_DIR . '/inc/services.php';
require ILT_DIR . '/inc/settings.php';
require ILT_DIR . '/inc/langs.php';

// Decide the language of this request before WordPress parses the address and before the filters below.
ilt_route();

require ILT_DIR . '/inc/store.php';
require ILT_DIR . '/inc/html.php';
require ILT_DIR . '/inc/ai.php';
require ILT_DIR . '/inc/jobs.php';
require ILT_DIR . '/inc/bulk.php';
require ILT_DIR . '/inc/flags.php';
require ILT_DIR . '/inc/front.php';
require ILT_DIR . '/inc/sitemap.php';

if ( is_admin() ) {
	require ILT_DIR . '/inc/admin.php';
	require ILT_DIR . '/inc/metabox.php';
}
