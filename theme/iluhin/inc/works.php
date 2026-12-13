<?php
/**
 * Works: details like on the old site (release, plan, client, state, link), edited in a box
 * next to the post editor and shown on the work page and in the work card popup.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

const ILUHIN_WORK_META = '_iluhin_work';

/** Detail fields: key => array( label, placeholder ). */
function iluhin_work_fields() {
	return array(
		// placeholders say "например" so an empty field is never mistaken for a filled one
		'release' => array( 'Релиз', 'например: март 2016' ),
		'tariff'  => array( 'Тариф', 'например: Базовый' ),
		'client'  => array( 'Клиент', 'например: ООО «Ромашка»' ),
		'state'   => array( 'Состояние', 'например: Работает' ),
		'link'    => array( 'Ссылка', 'https://' ),
	);
}

/** Stored details of a work, every key present. */
function iluhin_work_meta( $post_id ) {
	$raw = get_post_meta( $post_id, ILUHIN_WORK_META, true );
	$out = array();
	foreach ( array_keys( iluhin_work_fields() ) as $key ) {
		$val         = is_array( $raw ) && isset( $raw[ $key ] ) ? (string) $raw[ $key ] : '';
		// the first import took the old theme's field references ("field_605b…") for values
		$out[ $key ] = preg_match( '~^(https?://)?field_[0-9a-f]{6,}/?$~i', $val ) ? '' : $val;
	}
	return $out;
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

add_action(
	'add_meta_boxes_portfolio',
	function () {
		add_meta_box( 'iluhin-work', 'О работе', 'iluhin_work_box', 'portfolio', 'side', 'high' );
	}
);

function iluhin_work_box( $post ) {
	$meta = iluhin_work_meta( $post->ID );
	wp_nonce_field( 'iluhin_work_save', 'iluhin_work_nonce' );
	echo '<p style="margin-top:0;color:#646970">Показываются на странице работы и во всплывающей карточке. Пустые строки скрыты.</p>';
	foreach ( iluhin_work_fields() as $key => $field ) {
		printf(
			'<p><label for="iluhin-work-%1$s" style="display:block;font-weight:600;margin-bottom:4px">%2$s</label><input class="widefat" id="iluhin-work-%1$s" type="%3$s" name="iluhin_work[%1$s]" value="%4$s" placeholder="%5$s"%6$s></p>',
			esc_attr( $key ),
			esc_html( $field[0] ),
			'link' === $key ? 'url' : 'text',
			esc_attr( $meta[ $key ] ),
			esc_attr( $field[1] ),
			'state' === $key ? ' list="iluhin-work-states"' : ''
		);
	}
	echo '<datalist id="iluhin-work-states"><option value="Работает"><option value="Архивный"><option value="В разработке"><option value="На поддержке"></datalist>';
}

add_action(
	'save_post_portfolio',
	function ( $post_id ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! isset( $_POST['iluhin_work_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['iluhin_work_nonce'] ) ), 'iluhin_work_save' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in  = isset( $_POST['iluhin_work'] ) && is_array( $_POST['iluhin_work'] ) ? wp_unslash( $_POST['iluhin_work'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per key below
		$out = array();
		foreach ( array_keys( iluhin_work_fields() ) as $key ) {
			$value = isset( $in[ $key ] ) ? (string) $in[ $key ] : '';
			$out[ $key ] = 'link' === $key ? esc_url_raw( trim( $value ), array( 'http', 'https' ) ) : sanitize_text_field( $value );
		}
		if ( array_filter( $out ) ) {
			update_post_meta( $post_id, ILUHIN_WORK_META, $out );
		} else {
			delete_post_meta( $post_id, ILUHIN_WORK_META );
		}
	}
);

/**
 * Which detail an old meta key most likely holds, by its name, or ''.
 * shortcut: guesses by key names because the previous theme's keys are unknown; if it misses, the details are typed in by hand.
 */
function iluhin_work_legacy_key( $meta_key ) {
	$k = strtolower( $meta_key );
	if ( preg_match( '/^_(edit|wp|thumbnail|oembed|iluhin|encloseme|pingme)|^_?field_/', $k ) ) {
		return '';
	}
	$map = array(
		'release' => '/releas|релиз|date_?pub|launch/',
		'tariff'  => '/tarif|тариф|plan|package/',
		'client'  => '/client|customer|клиент|заказчик/',
		'state'   => '/status|state|состоян/',
		'link'    => '/(^|_)(link|url|site|website)($|_)/',
	);
	foreach ( $map as $detail => $re ) {
		if ( preg_match( $re, $k ) ) {
			return $detail;
		}
	}
	return '';
}

/** One-time import of the details the previous theme kept in post meta, for works that have none yet. */
function iluhin_upgrade_work_meta() {
	if ( get_option( 'iluhin_work_meta_v1' ) || ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	update_option( 'iluhin_work_meta_v1', 1, true );
	$ids = get_posts(
		array(
			'post_type'      => 'portfolio',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);
	foreach ( $ids as $id ) {
		if ( get_post_meta( $id, ILUHIN_WORK_META, true ) ) {
			continue;
		}
		$found = array();
		foreach ( get_post_meta( $id ) as $key => $values ) {
			$detail = iluhin_work_legacy_key( $key );
			$value  = isset( $values[0] ) ? trim( wp_strip_all_tags( (string) $values[0] ) ) : '';
			if ( ! $detail || isset( $found[ $detail ] ) || '' === $value || mb_strlen( $value ) > 200 || is_serialized( $value ) ) {
				continue;
			}
			if ( 'link' === $detail ) {
				$value = esc_url_raw( $value, array( 'http', 'https' ) );
			}
			if ( '' !== $value ) {
				$found[ $detail ] = sanitize_text_field( $value );
			}
		}
		if ( $found ) {
			update_post_meta( $id, ILUHIN_WORK_META, $found );
		}
	}
}
add_action( 'admin_init', 'iluhin_upgrade_work_meta' );

/**
 * One-time fill of empty details from the old site's work pages (inc/work-legacy.json, slug => details,
 * collected from web archive copies). Fields already filled in the editor are kept.
 * shortcut: data bundled with the theme, delete the file and this function once it has run on the live site.
 */
function iluhin_upgrade_work_archive() {
	if ( get_option( 'iluhin_work_archive_v1' ) ) {
		return;
	}
	update_option( 'iluhin_work_archive_v1', 1, true );
	$data = json_decode( (string) file_get_contents( ILUHIN_DIR . '/inc/work-legacy.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( ! is_array( $data ) ) {
		return;
	}
	foreach ( $data as $slug => $details ) {
		$post = get_page_by_path( (string) $slug, OBJECT, 'portfolio' );
		if ( ! $post || ! is_array( $details ) ) {
			continue;
		}
		$meta = iluhin_work_meta( $post->ID );
		foreach ( array_keys( iluhin_work_fields() ) as $key ) {
			if ( '' === $meta[ $key ] && ! empty( $details[ $key ] ) ) {
				$meta[ $key ] = 'link' === $key ? esc_url_raw( $details[ $key ], array( 'http', 'https' ) ) : sanitize_text_field( $details[ $key ] );
			}
		}
		update_post_meta( $post->ID, ILUHIN_WORK_META, array_filter( $meta, 'strlen' ) );
	}
}
add_action( 'init', 'iluhin_upgrade_work_archive' );
