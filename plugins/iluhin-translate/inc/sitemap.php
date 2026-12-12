<?php
/**
 * Translated addresses in the WordPress sitemap: one extra sitemap per language.
 *
 * @package   IluhinTranslate
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		if ( ! function_exists( 'wp_register_sitemap_provider' ) || ! class_exists( 'WP_Sitemaps_Provider' ) ) {
			return;
		}
		require_once ILT_DIR . '/inc/class-ilt-sitemap.php';
		foreach ( array_keys( ilt_targets() ) as $lang ) {
			// Sitemap names may hold only letters.
			wp_register_sitemap_provider( 'lang' . preg_replace( '/[^a-z]/', '', $lang ), new ILT_Sitemap( $lang ) );
		}
	}
);
