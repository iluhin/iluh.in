<?php
/**
 * Smaller copies of uploaded pictures (photo-1536x795.jpg): the owner picks the sizes WordPress must not make.
 * Loaded everywhere: the block editor uploads through the REST API, outside the admin.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

const ILUHIN_UNUSED_SIZES = 'iluhin_unused_sizes';

/** Takes the forbidden sizes off a list of size names. */
function iluhin_unused_allowed_sizes( $names ) {
	return array_values( array_diff( (array) $names, (array) get_option( ILUHIN_UNUSED_SIZES, array() ) ) );
}

// last: themes and plugins add their sizes on this filter too
add_filter( 'intermediate_image_sizes', 'iluhin_unused_allowed_sizes', PHP_INT_MAX );
add_filter( 'fallback_intermediate_image_sizes', 'iluhin_unused_allowed_sizes', PHP_INT_MAX ); // previews of PDF files

/** Every size of the site, forbidden ones included: name => array( width, height, crop ). */
function iluhin_unused_all_sizes() {
	remove_filter( 'intermediate_image_sizes', 'iluhin_unused_allowed_sizes', PHP_INT_MAX );
	$sizes = wp_get_registered_image_subsizes();
	add_filter( 'intermediate_image_sizes', 'iluhin_unused_allowed_sizes', PHP_INT_MAX );
	return $sizes;
}
