<?php
/**
 * Iluhin theme bootstrap.
 *
 * @package   Iluhin
 * @author    Ilya Anisimov <https://iluh.in>
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

define( 'ILUHIN_VERSION', '1.0.0' );
define( 'ILUHIN_DIR', get_template_directory() );
define( 'ILUHIN_URI', get_template_directory_uri() );

require ILUHIN_DIR . '/inc/schema.php';
require ILUHIN_DIR . '/inc/options.php';
require ILUHIN_DIR . '/inc/setup.php';
require ILUHIN_DIR . '/inc/helpers.php';
require ILUHIN_DIR . '/inc/contact.php';

if ( is_admin() ) {
	require ILUHIN_DIR . '/inc/admin.php';
}
