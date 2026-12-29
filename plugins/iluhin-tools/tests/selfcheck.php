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

update_option( ILUHIN_TOOLS_OPTION, array( 'shortcodes', 'works', 'leads' ) );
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
$check( 'sanitize keeps every module that exists', array( 'works', 'seo', 'translate' ) === iluhin_tools_sanitize( array( 'translate', 'seo', 'works', 'nope' ) ) );

// Every module has a switch; the Iluhin theme only marks the ones it needs.
$theme = array( 'works', 'posts', 'leads', 'mail', 'seo' );
update_option( ILUHIN_TOOLS_OPTION, array( 'shortcodes' ) );
$check( 'a theme module can be switched off', ! iluhin_tools_is_on( 'works' ) );
$check( 'the Iluhin theme needs works, not translation', iluhin_tools_needed( 'works' ) && ! iluhin_tools_needed( 'translate' ) );
ob_start();
iluhin_tools_page();
$page = ob_get_clean();
$check( 'a needed module has a switch and says so', false !== strpos( $page, 'value="works"' ) && false !== strpos( $page, 'Нужен теме Iluhin' ) );
$check( 'no module is locked on', false === strpos( $page, 'Всегда включён' ) );

// Migration: an existing install keeps its five modules, a new one on another theme does not get them.
$other = function () {
	return 'twentytwentyfive';
};
delete_option( 'iluhin_tools_switches_migrated' );
iluhin_tools_migrate();
$check( 'upgrade keeps the former required modules on', array() === array_diff( $theme, get_option( ILUHIN_TOOLS_OPTION ) ) );
add_filter( 'template', $other );
$check( 'another theme needs nothing', ! iluhin_tools_needed( 'works' ) );
delete_option( 'iluhin_tools_switches_migrated' );
delete_option( 'iluhin_tools_shortcodes_migrated' );
update_option( ILUHIN_TOOLS_OPTION, array( 'seo' ) );
iluhin_tools_migrate();
$check( 'fresh install on another theme: no theme modules', array( 'seo', 'shortcodes' ) === get_option( ILUHIN_TOOLS_OPTION ) );
remove_filter( 'template', $other );
delete_option( 'iluhin_tools_switches_migrated' );
delete_option( 'iluhin_tools_shortcodes_migrated' );
update_option( ILUHIN_TOOLS_OPTION, array() );
iluhin_tools_migrate();
$check( 'fresh install on Iluhin: modules wait for the button', array( 'shortcodes' ) === get_option( ILUHIN_TOOLS_OPTION ) );
$check( 'the theme modules are reported missing', array() === array_diff( $theme, iluhin_tools_missing() ) );
iluhin_tools_add_modules( iluhin_tools_missing() );
$check( 'nothing is missing once added', array() === iluhin_tools_missing() );
update_option( ILUHIN_TOOLS_OPTION, $was );

// Download and delete. Destructive: it removes a module folder and puts it back from its own archive,
// so it runs only on a disposable copy: add ?destructive=1 there.
require_once dirname( __DIR__ ) . '/update.php';
$check( 'a module is installed when its main file is there', iluhin_tools_is_installed( 'mail' ) );
$zip = iluhin_tools_module_zip( 'mail' );
$check( 'the archive is made', ! is_wp_error( $zip ) && is_file( $zip ) );
require_once ABSPATH . 'wp-admin/includes/class-pclzip.php';
$names = is_wp_error( $zip ) ? array() : wp_list_pluck( (array) ( new PclZip( $zip ) )->listContent(), 'filename' );
$check( 'archive: one folder named like the module', in_array( 'mail/mail.php', $names, true ) && ! preg_grep( '#^(?!mail/)#', $names ) );
$check( 'archive: no tests inside', ! preg_grep( '#/tests/#', $names ) );
update_option( ILUHIN_TOOLS_OPTION, array( 'mail' ) );
$check( 'a module that is on is not deleted', is_wp_error( iluhin_tools_delete_module( 'mail' ) ) && iluhin_tools_is_installed( 'mail' ) );
$check( 'an unknown key is not deleted', is_wp_error( iluhin_tools_delete_module( '..' ) ) );
if ( ! empty( $_GET['destructive'] ) && ! is_wp_error( $zip ) ) { // phpcs:ignore WordPress.Security
	update_option( ILUHIN_TOOLS_OPTION, array() );
	$check( 'a switched off module is deleted', ! is_wp_error( iluhin_tools_delete_module( 'mail' ) ) && ! iluhin_tools_is_installed( 'mail' ) );
	update_option( ILUHIN_TOOLS_OPTION, array( 'mail' ) );
	$check( 'a deleted module is never on', ! iluhin_tools_is_on( 'mail' ) );
	$check( 'and is not asked for by the theme notice', ! in_array( 'mail', iluhin_tools_missing(), true ) );
	ob_start();
	iluhin_tools_page();
	$page = ob_get_clean();
	$check( 'its card has no switch', false === strpos( $page, 'name="iluhin_tools_modules[]" value="mail"' ) && false !== strpos( $page, 'Удалён' ) );
	$check( 'its archive puts it back', ! is_wp_error( iluhin_tools_install_module( $zip ) ) && iluhin_tools_is_installed( 'mail' ) );

	update_option( ILUHIN_TOOLS_OPTION, array( 'posts' ) );
	$check( 'works is kept while post fields are on', is_wp_error( iluhin_tools_delete_module( 'works' ) ) );
	update_option( ILUHIN_TOOLS_OPTION, array() );
	$works = iluhin_tools_module_zip( 'works' );
	iluhin_tools_delete_module( 'works' );
	update_option( ILUHIN_TOOLS_OPTION, array( 'posts' ) );
	$check( 'post fields stay off without works', ! iluhin_tools_is_on( 'posts' ) );
	iluhin_tools_install_module( $works );
}
if ( ! is_wp_error( $zip ) ) {
	wp_delete_file( $zip );
}
update_option( ILUHIN_TOOLS_OPTION, $was );

ob_start();
iluhin_tools_shell_open( 'overview', 'Обзор', 'lead', iluhin_tools_seg( array( 'a' => array( 'A', '#a' ) ), 'a', 'x' ) );
iluhin_tools_shell_close();
$html = ob_get_clean();
$check( 'shell marks the current section', false !== strpos( $html, 'aria-current="page"><span class="dashicons dashicons-dashboard"' ) );
$check( 'shell has the notices anchor', false !== strpos( $html, 'wp-header-end' ) );
$check( 'shell tags are balanced', substr_count( $html, '<div' ) === substr_count( $html, '</div>' ) );

echo $fails ? "\n$fails failed\n" : "\nall passed\n";
