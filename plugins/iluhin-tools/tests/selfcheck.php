<?php
/**
 * Self-check of the admin shell. Run inside a local WordPress (e.g. Playground) while logged in as an
 * administrator: open /wp-content/plugins/iluhin-tools/tests/selfcheck.php. Never deployed.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

define( 'WP_ADMIN', true ); // admin.php loads only in the admin
require dirname( __DIR__, 4 ) . '/wp-load.php';
header( 'Content-Type: text/plain; charset=utf-8' );

$fails = 0;
$check = function ( $name, $ok ) use ( &$fails ) {
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fails += $ok ? 0 : 1;
};

$check( 'shell is loaded', function_exists( 'iluhin_tools_nav' ) );
wp_set_current_user( 1 );
$was = get_option( ILUHIN_TOOLS_OPTION );

update_option( ILUHIN_TOOLS_OPTION, array( 'shortcodes' ) );
$nav = iluhin_tools_nav();
$check( 'nav: overview, shortcodes, works, leads', isset( $nav['overview'], $nav['shortcodes'], $nav['works'], $nav['leads'] ) );
$check( 'nav: no translate while it is off', ! isset( $nav['translate'] ) );
$check( 'nav: site sections come last with counts', 'site' === end( $nav )['group'] && is_int( end( $nav )['count'] ) );

update_option( ILUHIN_TOOLS_OPTION, array( 'shortcodes', 'translate' ) );
$check( 'nav: translate once it is on', isset( iluhin_tools_nav()['translate'] ) );

wp_set_current_user( 0 );
$check( 'nav: a visitor sees nothing', array() === iluhin_tools_nav() );

wp_set_current_user( 1 );
update_option( ILUHIN_TOOLS_OPTION, $was );
$check( 'sanitize keeps only optional modules', array( 'translate' ) === iluhin_tools_sanitize( array( 'translate', 'seo', 'works', 'nope' ) ) );

ob_start();
iluhin_tools_shell_open( 'overview', 'Обзор', 'lead', iluhin_tools_seg( array( 'a' => array( 'A', '#a' ) ), 'a', 'x' ) );
iluhin_tools_shell_close();
$html = ob_get_clean();
$check( 'shell marks the current section', false !== strpos( $html, 'aria-current="page"><span class="dashicons dashicons-dashboard"' ) );
$check( 'shell has the notices anchor', false !== strpos( $html, 'wp-header-end' ) );
$check( 'shell tags are balanced', substr_count( $html, '<div' ) === substr_count( $html, '</div>' ) );

echo $fails ? "\n$fails failed\n" : "\nall passed\n";
