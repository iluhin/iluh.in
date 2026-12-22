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
		return array_fill_keys( array( 'kind', 'release', 'tariff', 'client', 'state', 'stack', 'link', 'link2', 'gallery', 'archive' ), '' );
	}
	function iluhin_work_groups( $post_id ) {
		return array( 'other' );
	}
	function iluhin_wayback_parse( $url ) {
		return null;
	}
}

/**
 * A work's date typed as 12.05.2026, 12/05/26, 12-5-2026 or 2026-05-12, shown as "12 мая 2026 г.";
 * anything else ("март 2016") stays as typed.
 */
function iluhin_work_date( $value ) {
	$value = trim( (string) $value );
	if ( preg_match( '~^(\d{4})-(\d{1,2})-(\d{1,2})$~', $value, $m ) ) {
		list( , $y, $mo, $d ) = $m;
	} elseif ( preg_match( '~^(\d{1,2})[./-](\d{1,2})[./-](\d{2}|\d{4})$~', $value, $m ) ) {
		list( , $d, $mo, $y ) = $m;
		if ( 2 === strlen( $y ) ) {
			$y = ( (int) $y > (int) gmdate( 'y' ) ? '19' : '20' ) . $y; // "98" is 1998, "24" is 2024
		}
	} else {
		return $value;
	}
	if ( ! checkdate( (int) $mo, (int) $d, (int) $y ) ) {
		return $value;
	}
	// the usual short month names (May, June, July stay whole); no-break spaces keep the date on one line
	$months = array( 'янв.', 'февр.', 'марта', 'апр.', 'мая', 'июня', 'июля', 'авг.', 'сент.', 'окт.', 'нояб.', 'дек.' );
	return (int) $d . "\u{00A0}" . $months[ (int) $mo - 1 ] . "\u{00A0}" . (int) $y . "\u{00A0}г.";
}

/**
 * The filled details of the work's categories as a definition list, or an empty string. Links are buttons
 * and technologies chips, so neither is a row; a value left from another category is not shown.
 */
function iluhin_work_info_html( $post_id ) {
	$meta   = iluhin_work_meta( $post_id );
	$groups = iluhin_work_groups( $post_id );
	$rows   = '';
	foreach ( iluhin_work_fields() as $key => $field ) {
		if ( 'text' === $field['type'] && 'stack' !== $key && '' !== $meta[ $key ] && iluhin_field_in( $field, $groups ) ) {
			$value = in_array( $key, array( 'release', 'updated' ), true ) ? iluhin_work_date( $meta[ $key ] ) : $meta[ $key ];
			$label = 'hash' === $key ? iluhin_work_hash_name( $value ) : iluhin_field_label( $field, $groups );
			$rows .= '<div><dt>' . esc_html( $label ) . '</dt><dd' . ( 'hash' === $key ? ' class="whash"' : '' ) . '>' . esc_html( $value ) . '</dd></div>';
		}
	}
	return $rows ? '<dl class="winfo">' . $rows . '</dl>' : '';
}

/** Row title of a file's checksum: the algorithm by its length, or a common name. */
function iluhin_work_hash_name( $hash ) {
	$by = array( 32 => 'MD5', 40 => 'SHA-1', 64 => 'SHA-256', 128 => 'SHA-512' );
	return ctype_xdigit( $hash ) && isset( $by[ strlen( $hash ) ] ) ? $by[ strlen( $hash ) ] : 'Хэш файла';
}

/**
 * Filled links of the work's categories (site, stores, album…), without the archive copy. One per site:
 * an old work may have its store page both in "Ссылка" and in the store's own field. The file to download
 * stays next to its site's page (a GitHub release and the repository). Software has no link fields in the
 * editor any more, the links saved earlier keep their buttons.
 */
function iluhin_work_links( $post_id ) {
	$meta   = iluhin_work_meta( $post_id );
	$groups = iluhin_work_groups( $post_id );
	$out    = array();
	foreach ( iluhin_work_fields() as $key => $field ) {
		$host = 'download' === $key ? $key : (string) wp_parse_url( $meta[ $key ], PHP_URL_HOST );
		if ( 'url' === $field['type'] && '' !== $meta[ $key ] && ( in_array( 'app', $groups, true ) || iluhin_field_in( $field, $groups ) ) && ! isset( $out[ $host ] ) ) {
			$out[ $host ] = $meta[ $key ];
		}
	}
	return array_values( array_unique( $out ) );
}

/** Address of a site to show: its host without www; old copies on drv.tw keep the real one in /sites/<host>. */
function iluhin_work_site_host( $url ) {
	$host = (string) wp_parse_url( $url, PHP_URL_HOST );
	if ( str_ends_with( $host, 'drv.tw' ) && preg_match( '~/sites/([^/]+\.[a-z]{2,})~i', (string) wp_parse_url( $url, PHP_URL_PATH ), $m ) ) {
		$host = $m[1];
	}
	return preg_replace( '/^www\./', '', $host );
}

/**
 * Pictures of a work for the popup: the cover, then the gallery. Each is array( large url, thumbnail url ); at most 12.
 */
function iluhin_work_photos( $post_id ) {
	$cover = (int) get_post_thumbnail_id( $post_id );
	$out   = array();
	foreach ( array_slice( array_merge( $cover ? array( $cover ) : array(), iluhin_work_gallery( $post_id ) ), 0, 12 ) as $id ) {
		$big = wp_get_attachment_image_url( $id, 'large' );
		if ( $big ) {
			$out[] = array( $big, wp_get_attachment_image_url( $id, 'thumbnail' ) );
		}
	}
	return $out;
}

/**
 * Gallery of a work without its cover: the pictures picked in "О работе", or else the images uploaded
 * to the work (photo reports of the old site keep several) that its text does not show already.
 */
function iluhin_work_gallery( $post_id ) {
	$cover  = (int) get_post_thumbnail_id( $post_id );
	$picked = array_filter( array_map( 'absint', explode( ',', (string) iluhin_work_meta( $post_id )['gallery'] ) ) );
	if ( $picked ) {
		return array_values( array_diff( $picked, array( $cover ) ) );
	}
	$text = (string) get_post_field( 'post_content', $post_id );
	$out  = array();
	foreach ( array_keys( get_attached_media( 'image', $post_id ) ) as $id ) {
		$file = pathinfo( (string) get_post_meta( $id, '_wp_attached_file', true ), PATHINFO_FILENAME );
		if ( $id !== $cover && ! str_contains( $text, 'wp-image-' . $id ) && ( '' === $file || ! str_contains( $text, $file ) ) ) {
			$out[] = $id;
		}
	}
	return $out;
}

/** Kind of a work for its page: the one picked in "О работе", or else guessed from the category. */
function iluhin_work_kind( $post_id ) {
	$kind = (string) iluhin_work_meta( $post_id )['kind'];
	if ( in_array( $kind, array( 'photo', 'site', 'app', 'other' ), true ) ) {
		return $kind;
	}
	$terms = get_the_terms( $post_id, 'portfolio_categories' );
	$words = array();
	foreach ( $terms && ! is_wp_error( $terms ) ? $terms : array() as $term ) {
		$words[] = mb_strtolower( $term->name . ' ' . urldecode( $term->slug ) );
	}
	$by = array(
		'photo' => '/photo|foto|фото/u',
		'site'  => '/web|site|sajt|сайт|лендинг/u',
		'app'   => '/app|mobile|prilozh|приложен|soft|софт|програм|program|game|игр/u',
	);
	foreach ( $by as $name => $re ) {
		if ( preg_grep( $re, $words ) ) {
			return $name;
		}
	}
	return 'other';
}

/** Button text for a work's link: a store or an archive by its address, else what the kind of work opens. */
function iluhin_work_link_label( $url, $kind ) {
	$host  = (string) wp_parse_url( $url, PHP_URL_HOST );
	$known = array(
		'apps.apple.com'  => 'App Store',
		'play.google.com' => 'Google Play',
		'rustore.ru'      => 'RuStore',
		'appgallery'      => 'AppGallery',
		'microsoft.com'   => 'Microsoft Store',
		'steampowered.com' => 'Steam',
		'itch.io'         => 'itch.io',
		'github.com'      => 'GitHub',
		'web.archive.org' => 'Архивная копия',
	);
	foreach ( $known as $part => $label ) {
		if ( str_contains( $host, $part ) ) {
			return $label;
		}
	}
	$by_kind = array(
		'site'  => 'Открыть сайт',
		'app'   => 'Открыть приложение',
		'photo' => 'Весь альбом',
	);
	return isset( $by_kind[ $kind ] ) ? $by_kind[ $kind ] : 'Открыть';
}

/**
 * Archive copy of a work: array( url, frame, host, when ) or null. A Wayback Machine copy opens without the
 * archive's toolbar, can be shown in a frame and says its month and year; any other archive opens as it is.
 */
function iluhin_work_archive( $url ) {
	$url = (string) $url;
	if ( '' === $url ) {
		return null;
	}
	$snap = iluhin_wayback_parse( $url );
	if ( ! $snap ) {
		return array( 'url' => $url, 'frame' => false, 'host' => (string) wp_parse_url( $url, PHP_URL_HOST ), 'when' => '' );
	}
	// Russian month names whatever the site language, like the rest of the page
	$months = array( 'январь', 'февраль', 'март', 'апрель', 'май', 'июнь', 'июль', 'август', 'сентябрь', 'октябрь', 'ноябрь', 'декабрь' );
	$month  = (int) substr( $snap['ts'], 4, 2 );
	return array(
		'url'   => 'https://web.archive.org/web/' . $snap['ts'] . 'if_/' . $snap['url'],
		'frame' => true,
		'host'  => preg_replace( '/^www\./', '', (string) wp_parse_url( $snap['url'], PHP_URL_HOST ) ),
		'when'  => ( $month >= 1 && $month <= 12 ? $months[ $month - 1 ] . ' ' : '' ) . substr( $snap['ts'], 0, 4 ),
	);
}

/** Colour of the state dot: live, in progress, archived; '' for anything else. */
function iluhin_work_state_tone( $state ) {
	$state = mb_strtolower( $state );
	foreach ( array( 'off' => '/архив|закрыт|не работ|не действ/u', 'wip' => '/разраб|процесс|бета/u', 'ok' => '/работа|действ|онлайн|поддерж/u' ) as $tone => $re ) {
		if ( preg_match( $re, $state ) ) {
			return $tone;
		}
	}
	return '';
}

/** Whether a picture is taller than wide (screens of phones, portrait photos). */
function iluhin_is_portrait( $att_id ) {
	$m = wp_get_attachment_metadata( $att_id );
	return ! empty( $m['width'] ) && ! empty( $m['height'] ) && $m['height'] > $m['width'];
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

