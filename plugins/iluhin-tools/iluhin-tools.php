<?php
/**
 * Plugin Name:       ILUHIN TOOLS
 * Plugin URI:        https://iluh.in
 * Description:       Tools of the Iluhin site in one plugin. Modules (shortcodes, local translation, link previews, protection, works, requests, mail) are switched on in ILUHIN TOOLS; the screen marks the ones the Iluhin theme needs.
 * Version:           1.15.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Илья Анисимов
 * Author URI:        https://iluh.in
 * License:           Proprietary. All rights reserved.
 * Text Domain:       iluhin-tools
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

// once: the theme may have loaded it already while the plugin was off
require_once __DIR__ . '/loader.php';

// After every plugin is in, so a still active old Iluhin Translate or Iluhin Shortcodes is seen and skipped.
add_action( 'plugins_loaded', 'iluhin_tools_boot', 0 );
register_activation_hook( __FILE__, 'iluhin_tools_activate' );

/** First switch-on: keeps translation on if the old plugin was on, then retires the two old plugins. */
function iluhin_tools_activate() {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	$legacy = array_filter( iluhin_tools_legacy_plugins(), 'is_plugin_active' );
	// an explicit default: the registered setting would otherwise answer with its own default
	if ( null === get_option( ILUHIN_TOOLS_OPTION, null ) ) {
		add_option( ILUHIN_TOOLS_OPTION, isset( $legacy['translate'] ) ? array( 'seo', 'translate', 'shortcodes' ) : array( 'seo', 'shortcodes' ) );
	}
	deactivate_plugins( array_values( $legacy ), true );
}

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=iluhin-tools' ) ) . '">Модули</a>' );
		return $links;
	}
);

// The separate plugin ILUHIN CARE 0.1 wipes its settings when it is deleted, and now they belong to the module
// "Защита и SEO". Here and not in the module: the owner may delete the plugin before switching the module on.
add_action(
	'pre_uninstall_plugin',
	function ( $plugin ) {
		if ( 'iluhin-care/iluhin-care.php' === $plugin ) {
			wp_delete_file( WP_PLUGIN_DIR . '/iluhin-care/uninstall.php' );
		}
	}
);
