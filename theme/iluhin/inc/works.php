<?php
/**
 * Works on the page: details, photos and categories for the templates. The works themselves (post type,
 * categories, the "О работе" box) come from the ILUHIN TOOLS module "Работы".
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

// Without ILUHIN TOOLS at all works show no details instead of breaking the page.
if ( ! function_exists( 'iluhin_work_meta' ) ) {
	function iluhin_work_fields() {
		return array();
	}
	function iluhin_work_meta( $post_id ) {
		return array( 'link' => '' );
	}
}

/** The filled details as a definition list (the link is a separate button), or an empty string. */
function iluhin_work_info_html( $post_id ) {
	$meta = iluhin_work_meta( $post_id );
	$rows = '';
	foreach ( iluhin_work_fields() as $key => $field ) {
		if ( 'link' !== $key && '' !== $meta[ $key ] ) {
			$rows .= '<dt>' . esc_html( $field[0] ) . '</dt><dd>' . esc_html( $meta[ $key ] ) . '</dd>';
		}
	}
	return $rows ? '<dl class="winfo">' . $rows . '</dl>' : '';
}

/**
 * Pictures of a work for the popup: the cover, then the other images attached to it (photo
 * reports keep several). Each is array( large url, thumbnail url ); at most 12.
 */
function iluhin_work_photos( $post_id ) {
	$cover = (int) get_post_thumbnail_id( $post_id );
	$ids   = array_merge( $cover ? array( $cover ) : array(), array_diff( array_keys( get_attached_media( 'image', $post_id ) ), array( $cover ) ) );
	$out   = array();
	foreach ( array_slice( $ids, 0, 12 ) as $id ) {
		$big = wp_get_attachment_image_url( $id, 'large' );
		if ( $big ) {
			$out[] = array( $big, wp_get_attachment_image_url( $id, 'thumbnail' ) );
		}
	}
	return $out;
}

/** Category names of a work, joined. */
function iluhin_work_cats( $post_id ) {
	$cats = get_the_terms( $post_id, 'portfolio_categories' );
	return $cats && ! is_wp_error( $cats ) ? implode( ', ', wp_list_pluck( $cats, 'name' ) ) : '';
}

/** Remembers that a page printed work cards, so the footer adds the popup only where it is used. */
function iluhin_work_dialog_needed( $set = false ) {
	static $needed = false;
	if ( $set ) {
		$needed = true;
	}
	return $needed;
}

