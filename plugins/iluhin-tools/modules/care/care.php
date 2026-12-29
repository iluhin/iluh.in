<?php
/**
 * ILUHIN TOOLS module "Защита и SEO": limited sign-in attempts, a private sign-in address, closed
 * service entrances, a daily search for foreign files and a check that tries the site from outside; titles and descriptions for search engines,
 * Schema.org, the sitemap, redirects and a journal of missing pages.
 *
 * Version: 1.1
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

const ICR_MODULE = '1.1'; // the same as in the header

require_once __DIR__ . '/inc/options.php';
require_once __DIR__ . '/inc/journal.php';
require_once __DIR__ . '/inc/login.php';
require_once __DIR__ . '/inc/login-address.php';
require_once __DIR__ . '/inc/password.php';
require_once __DIR__ . '/inc/access.php';
require_once __DIR__ . '/inc/uploads.php';
require_once __DIR__ . '/inc/signs.php';
require_once __DIR__ . '/inc/files.php';
require_once __DIR__ . '/inc/scan.php';
require_once __DIR__ . '/inc/trace.php';
require_once __DIR__ . '/inc/check.php';
require_once __DIR__ . '/inc/seo.php';
require_once __DIR__ . '/inc/schema.php';
require_once __DIR__ . '/inc/redirects.php';
require_once __DIR__ . '/inc/lost.php';
if ( is_admin() ) {
	require_once __DIR__ . '/inc/admin.php';
	require_once __DIR__ . '/inc/screens.php';
	require_once __DIR__ . '/inc/screens-check.php';
	require_once __DIR__ . '/inc/screens-seo.php';
	require_once __DIR__ . '/inc/editor.php';
}

// The first request after the module is switched on or its files are replaced.
add_action( 'init', function () {
	if ( get_option( 'icr_version' ) !== ICR_MODULE ) {
		icr_install();
	}
	// On every request: two busy requests can overwrite each other's list of tasks, and the check would stop in silence.
	if ( ! wp_next_scheduled( 'icr_daily' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'icr_daily' );
	}
}, 0 );

function icr_install() {
	update_option( 'icr_version', ICR_MODULE ); // first: the check of the uploads folder asks this site again
	icr_journal_table();
	icr_lost_table();
	if ( false === get_option( ICR_OPTION ) ) {
		add_option( ICR_OPTION, icr_from_clearfy() );
	}
	if ( icr_on( 'uploads' ) && false === get_option( 'icr_uploads' ) ) {
		icr_uploads_apply( true );
	}
}

/** Switched off, the module leaves neither a daily task nor a rule in the uploads folder. The settings stay. */
function icr_stop() {
	wp_clear_scheduled_hook( 'icr_daily' );
	icr_uploads_apply( false );
	delete_option( 'icr_version' );
}
register_deactivation_hook( ILUHIN_TOOLS_DIR . '/iluhin-tools.php', 'icr_stop' );
add_action( 'update_option_' . ILUHIN_TOOLS_OPTION, function ( $old, $new ) {
	if ( in_array( 'care', (array) $old, true ) && ! in_array( 'care', (array) $new, true ) ) {
		icr_stop();
	}
}, 10, 2 );

