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
define( 'ILUHIN_VERSION', '1.6' );
define( 'ILUHIN_DIR', get_template_directory() );
define( 'ILUHIN_URI', get_template_directory_uri() );

/** Id of the deployed build: the commit the deploy wrote to build.txt, or the theme version locally. */
function iluhin_build() {
	static $build = null;
	if ( null === $build ) {
		$file  = ILUHIN_DIR . '/build.txt';
		$build = is_readable( $file ) ? trim( (string) file_get_contents( $file ) ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
		$build = $build ? $build : ILUHIN_VERSION;
	}
	return $build;
}

/** Asset version that changes whenever the file does, so browsers never keep a stale copy. */
function iluhin_ver( $rel ) {
	$time = @filemtime( ILUHIN_DIR . $rel ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	return ILUHIN_VERSION . ( $time ? '.' . $time : '' );
}

/*
 * Works, requests and shortcodes come from the ILUHIN TOOLS plugin. While it is switched off the theme
 * loads its required modules from it itself, so the site keeps working; without the plugin at all
 * the admin shows a warning.
 */
if ( ! function_exists( 'iluhin_tools_boot' ) && is_readable( WP_PLUGIN_DIR . '/iluhin-tools/loader.php' ) ) {
	require_once WP_PLUGIN_DIR . '/iluhin-tools/loader.php';
	iluhin_tools_boot( true );
} elseif ( ! function_exists( 'iluhin_tools_boot' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p>Теме Iluhin нужен плагин ILUHIN TOOLS: без него не работают разделы «Работы», «Заявки» и шорткоды. Загрузите и включите его.</p></div>';
		}
	);
}

require ILUHIN_DIR . '/inc/schema.php';
require ILUHIN_DIR . '/inc/options.php';
require ILUHIN_DIR . '/inc/setup.php';
require ILUHIN_DIR . '/inc/helpers.php';
require ILUHIN_DIR . '/inc/meta.php';
require ILUHIN_DIR . '/inc/contact.php';
require ILUHIN_DIR . '/inc/works.php';
require ILUHIN_DIR . '/inc/post-fields.php';
require ILUHIN_DIR . '/inc/tariffs.php';
require ILUHIN_DIR . '/inc/widgets.php';
require ILUHIN_DIR . '/inc/lock.php';

if ( is_admin() ) {
	require ILUHIN_DIR . '/inc/admin.php';
	require ILUHIN_DIR . '/inc/page-boxes.php';
	require ILUHIN_DIR . '/inc/tariff-boxes.php';
}
