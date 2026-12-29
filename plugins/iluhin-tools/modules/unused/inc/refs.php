<?php
/**
 * Where the site mentions its files. When in doubt a file counts as used: a wrong "used" costs
 * disk space, a wrong "unused" may cost the owner a picture.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

/** preg_match_all() that never hides a failure: a skipped text would make its files look unused. */
function iluhin_unused_match( $regex, $text ) {
	if ( false === preg_match_all( $regex, $text, $m, PREG_SET_ORDER ) ) {
		throw new RuntimeException( 'Не удалось разобрать текст: ' . preg_last_error() );
	}
	return $m;
}

/** The part of a path the search in a text can see: names put on the disk by hand may hold spaces or brackets. */
function iluhin_unused_cut( $path ) {
	return rtrim( (string) strtok( $path, " \t\r\n\"'<>()[]{}?#\\|,;" ), '.:!' );
}

/** The original's path for a thumbnail, scaled or rotated copy and its webp twin: a-300x200.jpg.webp => a.jpg. */
function iluhin_unused_stem( $path ) {
	$path = (string) preg_replace( '/(\.(?:jpe?g|png|gif))\.(?:webp|avif)$/i', '$1', $path );
	return (string) preg_replace( '/-(?:\d+x\d+|scaled|rotated)(\.\w+)$/', '$1', $path );
}

/** Every form in which a text may name this file. */
function iluhin_unused_forms( $path ) {
	return array(
		$path,
		iluhin_unused_stem( $path ),
		iluhin_unused_cut( $path ),
		rawurldecode( iluhin_unused_cut( str_replace( ' ', '%20', $path ) ) ),
	);
}

/** Place that names this very file or its webp twin, or ''. Unlike iluhin_unused_forms(), a link to the original does not count for its copy. */
function iluhin_unused_named( $file, $paths ) {
	$plain = (string) preg_replace( '/(\.(?:jpe?g|png|gif))\.(?:webp|avif)$/i', '$1', $file );
	foreach ( array( $plain, "$plain.webp", "$plain.avif" ) as $name ) {
		foreach ( array( $name, iluhin_unused_cut( $name ), rawurldecode( iluhin_unused_cut( str_replace( ' ', '%20', $name ) ) ) ) as $form ) {
			if ( isset( $paths[ $form ] ) ) {
				return $paths[ $form ];
			}
		}
	}
	return '';
}

/** Numbers that may be attachment ids and paths inside uploads in one text. $base: name of the uploads folder. */
function iluhin_unused_from_text( $text, $base ) {
	$text = str_replace( '\\/', '/', html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	if ( preg_match( '/%[0-9a-f]{2}/i', $text ) ) {
		$text .= ' ' . rawurldecode( $text );
	}
	$ids   = array();
	$files = array();
	// wp-image-5, attachment_5, id="5", "ids":[5,6], media: 5,6; not 5px or 5%
	$number = '~(?:wp-image-|wp-att-|attachment_|([\w-]+)["\'\\\\]*\s*[=:]\s*["\'\\\\\[\s,]*)(\d+(?:[\s,"\'\\\\]+\d+)*)(?![\w%]|\.\d)~';
	foreach ( iluhin_unused_match( $number, $text ) as $m ) {
		if ( ! in_array( $m[1], array( 'width', 'height' ), true ) ) {
			foreach ( iluhin_unused_match( '~\d+~', $m[2] ) as $n ) {
				$ids[] = (int) $n[0];
			}
		}
	}
	// ".../uploads/2024/05/a.jpg" and the bare "2024/05/a.jpg"
	$path = '~(?:' . preg_quote( $base, '~' ) . '/|(?<![\w.-])(?=\d{4}/\d{2}/))([^\s"\'<>()\[\]{}?#\\\\|,;]+)~';
	foreach ( iluhin_unused_match( $path, $text ) as $m ) {
		// "a.jpg&w=300" in the address of a resizing script; a name may hold "&" too
		foreach ( array_unique( array( $m[1], (string) strtok( $m[1], '&' ) ) ) as $file ) {
			$file    = rtrim( $file, '.:!' );
			$files[] = $file;
			$files[] = rawurldecode( $file );
		}
	}
	// [gallery id="12"] shows the files attached to post 12
	foreach ( iluhin_unused_match( '~\[(?:gallery|playlist)\b[^\]]*\bid\s*=\s*["\']?(\d+)~', $text ) as $m ) {
		$files[] = 'attached-to:' . $m[1];
	}
	return array( $ids, $files );
}

/** The same for any stored value: plain text, a number, a list "5,6", serialized or JSON data. */
function iluhin_unused_from_value( $value, $base, $key = '' ) {
	if ( is_string( $value ) && is_serialized( $value ) ) {
		$data = @unserialize( trim( $value ), array( 'allowed_classes' => false ) ); // phpcs:ignore -- no objects are created; broken data is read as text
		if ( false !== $data ) {
			$value = $data;
		}
	} elseif ( is_string( $value ) && '' !== $value && false !== strpos( '[{', $value[0] ) ) {
		$data = json_decode( $value, true );
		if ( is_array( $data ) ) {
			$value = $data;
		}
	}
	if ( is_array( $value ) || is_object( $value ) ) {
		$ids   = array();
		$files = array();
		foreach ( (array) $value as $k => $item ) {
			list( $i, $f ) = iluhin_unused_from_value( $item, $base, (string) $k );
			array_push( $ids, ...$i );
			array_push( $files, ...$f );
		}
		return array( $ids, $files );
	}
	if ( is_int( $value ) || ( is_string( $value ) && preg_match( '/^[\s,]*\d+(?:[\s,]+\d+)*[\s,]*$/', $value ) ) ) {
		return array( in_array( $key, array( 'width', 'height' ), true ) ? array() : wp_parse_id_list( (string) $value ), array() );
	}
	return is_string( $value ) ? iluhin_unused_from_text( $value, $base ) : array( array(), array() );
}

/**
 * Tables to read: SQL with the columns k (key to page by), src (owner), val, and the kind of the owner.
 * A file's own record is not a use of it, except the cover of a video or a sound file.
 */
function iluhin_unused_sources() {
	global $wpdb;
	return array(
		'post'    => array(
			"SELECT ID k, ID src, CONCAT_WS(' ', post_content, post_excerpt, post_content_filtered) val FROM $wpdb->posts WHERE post_type NOT IN ('attachment','revision') AND post_status <> 'auto-draft' AND ID > %d ORDER BY ID LIMIT 200",
			"SELECT m.meta_id k, m.post_id src, m.meta_value val FROM $wpdb->postmeta m JOIN $wpdb->posts p ON p.ID = m.post_id WHERE p.post_type <> 'revision' AND ( p.post_type <> 'attachment' OR m.meta_key = '_thumbnail_id' ) AND m.meta_key NOT IN ('_edit_lock','_edit_last') AND m.meta_id > %d ORDER BY m.meta_id LIMIT 200",
		),
		'option'  => array(
			"SELECT option_id k, option_name src, option_value val FROM $wpdb->options WHERE option_name NOT LIKE '\\_transient\\_%%' AND option_name NOT LIKE '\\_site\\_transient\\_%%' AND option_name NOT LIKE '%%\\_size\\__' AND option_name NOT IN ('cron','rewrite_rules','mailserver_port','posts_per_page','posts_per_rss','comments_per_page','thread_comments_depth','close_comments_days_old','db_version','initial_db_version','user_count','default_category') AND option_id > %d ORDER BY option_id LIMIT 200",
		),
		'term'    => array(
			"SELECT term_taxonomy_id k, term_id src, description val FROM $wpdb->term_taxonomy WHERE term_taxonomy_id > %d ORDER BY term_taxonomy_id LIMIT 200",
			"SELECT meta_id k, term_id src, meta_value val FROM $wpdb->termmeta WHERE meta_id > %d ORDER BY meta_id LIMIT 200",
		),
		'user'    => array(
			"SELECT umeta_id k, user_id src, meta_value val FROM $wpdb->usermeta WHERE meta_key <> 'session_tokens' AND umeta_id > %d ORDER BY umeta_id LIMIT 200",
		),
		'comment' => array(
			"SELECT comment_ID k, comment_ID src, comment_content val FROM $wpdb->comments WHERE comment_ID > %d ORDER BY comment_ID LIMIT 200",
			"SELECT meta_id k, comment_id src, meta_value val FROM $wpdb->commentmeta WHERE meta_id > %d ORDER BY meta_id LIMIT 200",
		),
	);
}

/** Files of the current theme and its parent whose extension matches. */
function iluhin_unused_theme_files( $extension ) {
	$out = array();
	foreach ( array_unique( array( get_stylesheet_directory(), get_template_directory() ) ) as $dir ) {
		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD ) as $file ) {
			if ( preg_match( $extension, $file->getExtension() ) ) {
				$out[] = $file;
			}
		}
	}
	return $out;
}

/** Paths the files of the current theme mention: path => place. */
function iluhin_unused_theme_refs( $base ) {
	$out = array();
	foreach ( iluhin_unused_theme_files( '/^(?:php|css|js|json|html)$/i' ) as $file ) {
		$text = (string) file_get_contents( $file->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- a local file
		if ( false !== strpos( $text, $base . '/' ) ) {
			$found = iluhin_unused_from_text( $text, $base )[1];
			$out  += array_fill_keys( array_merge( $found, array_map( 'iluhin_unused_stem', $found ) ), 'theme:' . $file->getFilename() );
		}
	}
	return $out;
}

/**
 * Everything the site mentions: array( id => place, path => place ), a place is "post:12" or "option:name".
 * Throws when a table cannot be read: an incomplete search must not produce a list.
 */
function iluhin_unused_refs( $base ) {
	global $wpdb;
	$ids   = array();
	$files = array();
	foreach ( iluhin_unused_sources() as $kind => $queries ) {
		foreach ( $queries as $sql ) {
			$last = 0;
			do {
				$rows = $wpdb->get_results( $wpdb->prepare( $sql, $last ) ); // phpcs:ignore WordPress.DB -- fixed queries above
				if ( $wpdb->last_error ) {
					throw new RuntimeException( 'База данных не ответила: ' . $wpdb->last_error );
				}
				foreach ( $rows as $row ) {
					list( $i, $f ) = iluhin_unused_from_value( (string) $row->val, $base );
					$place         = $kind . ':' . $row->src;
					$ids          += array_fill_keys( $i, $place );
					$files        += array_fill_keys( $f, $place ) + array_fill_keys( array_map( 'iluhin_unused_stem', $f ), $place );
					$last          = (int) $row->k;
				}
			} while ( $rows );
		}
	}
	return array( $ids, $files + iluhin_unused_theme_refs( $base ) );
}
