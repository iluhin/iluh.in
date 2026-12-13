<?php
/**
 * Iluhin theme bootstrap.
 *
 * @package   Iluhin
 * @author    Ilya Anisimov <https://iluh.in>
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

/*
 * Site version, shown next to the copyright. Bump the minor number (1.1, 1.2...) for a batch of new
 * features, the major one for a redesign; small fixes keep the number. Keep style.css "Version" in step.
 */
define( 'ILUHIN_VERSION', '1.0' );
define( 'ILUHIN_DIR', get_template_directory() );
define( 'ILUHIN_URI', get_template_directory_uri() );

/** Asset version that changes whenever the file does, so browsers never keep a stale copy. */
function iluhin_ver( $rel ) {
	$time = @filemtime( ILUHIN_DIR . $rel ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	return ILUHIN_VERSION . ( $time ? '.' . $time : '' );
}

require ILUHIN_DIR . '/inc/schema.php';
require ILUHIN_DIR . '/inc/options.php';
require ILUHIN_DIR . '/inc/setup.php';
require ILUHIN_DIR . '/inc/helpers.php';
require ILUHIN_DIR . '/inc/meta.php';
require ILUHIN_DIR . '/inc/contact.php';
require ILUHIN_DIR . '/inc/works.php';
require ILUHIN_DIR . '/inc/tariffs.php';

if ( is_admin() ) {
	require ILUHIN_DIR . '/inc/admin.php';
}
