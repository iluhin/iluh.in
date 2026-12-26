<?php
/**
 * Smaller copies of pictures that already exist (photo-300x200.jpg): what sizes there are, which of them
 * the site needs, and moving a whole size to the trash together with its lines in the media records.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

const ILUHIN_UNUSED_COPY = '/-(\d+x\d+)\.\w+(?:\.(?:webp|avif))?$/'; // name of a smaller copy
const ILUHIN_UNUSED_LOST = '-'; // group of the copies no media record knows

/** Does the text of the site name this very file. Unlike iluhin_unused_forms(), the original does not count. */
function iluhin_unused_named( $file, $paths ) {
	foreach ( array( $file, "$file.webp", "$file.avif" ) as $name ) {
		if ( isset( $paths[ $name ] ) || isset( $paths[ iluhin_unused_cut( $name ) ] ) || isset( $paths[ rawurldecode( iluhin_unused_cut( str_replace( ' ', '%20', $name ) ) ) ] ) ) {
			return true;
		}
	}
	return false;
}

/**
 * One item for each size of each picture: id, size name, files, their weight, dimensions, and whether it must stay.
 * $records: id => array( main file, sizes ); $owners: file => number of records; $orphans: rows of that list.
 */
function iluhin_unused_previews( $records, $owners, $orphans, $paths, $basedir, $now = 0 ) {
	$out  = array();
	$icon = (int) get_option( 'site_icon' ); // the browser asks for its sizes by itself
	foreach ( $records as $id => $record ) {
		list( $main, $sizes ) = $record;
		if ( $id === $icon || $owners[ $main ] > 1 ) {
			continue;
		}
		$dir = '.' === dirname( $main ) ? '' : dirname( $main ) . '/';
		$kept = iluhin_unused_names( get_post_meta( $id, '_wp_attachment_backup_sizes', true ) ); // "restore original" needs them
		foreach ( $sizes as $name => $info ) {
			$item = array( 'id' => $id, 'name' => (string) $name, 'files' => array(), 'size' => 0, 'dims' => '', 'used' => false );
			foreach ( array_unique( iluhin_unused_names( $info ) ) as $file ) {
				if ( ! preg_match( ILUHIN_UNUSED_COPY, $file, $m ) || 0 !== validate_file( $dir . $file ) ) {
					continue; // for example the picture of a PDF page in full size
				}
				$item['dims'] = $item['dims'] ? $item['dims'] : $m[1];
				$item['used'] = $item['used'] || ( $owners[ $dir . $file ] ?? 0 ) > 1 || in_array( $file, $kept, true ) || iluhin_unused_named( $dir . $file, $paths );
				foreach ( array( $file, "$file.webp", "$file.avif" ) as $twin ) {
					if ( is_file( "$basedir/$dir$twin" ) ) {
						$item['files'][] = $dir . $twin;
						$item['size']   += (int) filesize( "$basedir/$dir$twin" );
						$item['used']    = $item['used'] || iluhin_unused_is_fresh( "$basedir/$dir$twin", $now );
					}
				}
			}
			if ( $item['files'] ) {
				$out[] = $item;
			}
		}
	}
	foreach ( $orphans as $row ) {
		if ( preg_match( ILUHIN_UNUSED_COPY, $row['path'], $m ) ) {
			$out[] = array( 'id' => 0, 'name' => ILUHIN_UNUSED_LOST, 'files' => array( $row['path'] ), 'size' => $row['size'], 'dims' => $m[1], 'used' => ! iluhin_unused_in_bulk( $row, $now ) );
		}
	}
	return $out;
}

/** Items added up by size: name => files that can go, their weight, files that stay, sample dimensions. */
function iluhin_unused_groups( $items ) {
	$out = array();
	foreach ( $items as $item ) {
		$group = $out[ $item['name'] ] ?? array( 'count' => 0, 'size' => 0, 'used' => 0, 'dims' => array() );
		if ( $item['used'] ) {
			$group['used'] += count( $item['files'] );
		} else {
			$group['count'] += count( $item['files'] );
			$group['size']  += $item['size'];
		}
		if ( count( $group['dims'] ) < 4 && ! in_array( $item['dims'], $group['dims'], true ) ) {
			$group['dims'][] = $item['dims'];
		}
		$out[ $item['name'] ] = $group;
	}
	return $out;
}

/** Sizes the site asks for by name: the ones WordPress itself and this plugin use, and those in the files of the theme. */
function iluhin_unused_needed_sizes() {
	$found = array( 'thumbnail', 'medium', 'large' );
	$names = array_diff( array_map( 'strval', array_keys( iluhin_unused_all_sizes() ) ), $found );
	foreach ( iluhin_unused_theme_files( '/^php$/i' ) as $file ) {
		$text = (string) file_get_contents( $file->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- a local file
		foreach ( $names as $name ) {
			if ( false !== strpos( $text, "'$name'" ) || false !== strpos( $text, "\"$name\"" ) ) {
				$found[] = $name;
			}
		}
	}
	return array_unique( $found );
}

/** State of a size: needed, made (WordPress makes it now), off (forbidden), old (nobody registers it), lost (no media record). */
function iluhin_unused_size_state( $name, $needed ) {
	if ( ILUHIN_UNUSED_LOST === $name ) {
		return 'lost';
	}
	if ( in_array( $name, $needed, true ) ) {
		return 'needed';
	}
	if ( ! isset( iluhin_unused_all_sizes()[ $name ] ) ) {
		return 'old';
	}
	return in_array( $name, (array) get_option( ILUHIN_UNUSED_SIZES, array() ), true ) ? 'off' : 'made';
}

/** Names of the sizes "delete extra copies" takes. */
function iluhin_unused_extra_sizes( $names ) {
	$needed = iluhin_unused_needed_sizes();
	return array_values(
		array_filter(
			array_map( 'strval', $names ),
			function ( $name ) use ( $needed ) {
				return in_array( iluhin_unused_size_state( $name, $needed ), array( 'off', 'old', 'lost' ), true );
			}
		)
	);
}

/** Moves the given sizes of one picture to the trash and takes them off its record. Returns the number of files. */
function iluhin_unused_trash_sizes( $id, $items ) {
	wp_cache_delete( $id, 'post_meta' ); // the search has read it a while ago
	$meta = wp_get_attachment_metadata( $id, true );
	$main = iluhin_unused_files( $id, iluhin_unused_basedir() )[0] ?? '';
	$gone = array_intersect_key( $meta['sizes'] ?? array(), array_flip( array_column( $items, 'name' ) ) );
	if ( count( $gone ) !== count( $items ) || '' === $main ) {
		throw new RuntimeException( 'Запись в медиатеке изменилась. Запустите поиск заново.' );
	}
	$new  = array_merge( $meta, array( 'sizes' => array_diff_key( $meta['sizes'], $gone ) ) );
	$stay = iluhin_unused_names( $new['sizes'] ); // two sizes may share one file
	$move = array();
	foreach ( array_unique( array_merge( ...array_column( $items, 'files' ) ) ) as $file ) {
		if ( ! in_array( preg_replace( '/(\.\w+)\.(?:webp|avif)$/', '$1', wp_basename( $file ) ), $stay, true ) && ! in_array( wp_basename( $file ), $stay, true ) ) {
			$move[] = $file;
		}
	}
	$entry = array( 'id' => 0, 'path' => $main, 'title' => get_post( $id )->post_title . ' — уменьшенные копии', 'status' => '', 'files' => $move, 'sizes_of' => $id, 'sizes' => $gone );
	list( $dir, $pairs ) = iluhin_unused_write_entry( $entry );
	// the record first: if the move is interrupted, the site does not ask for files that are gone
	wp_update_attachment_metadata( $id, $new );
	try {
		if ( array_intersect_key( wp_get_attachment_metadata( $id, true )['sizes'] ?? array(), $gone ) ) {
			throw new RuntimeException( 'Не удалось изменить запись в медиатеке.' );
		}
		iluhin_unused_move( $pairs );
	} catch ( RuntimeException $e ) {
		if ( iluhin_unused_drop( $dir ) ) {
			wp_update_attachment_metadata( $id, $meta );
		}
		throw $e;
	}
	return count( $move );
}

/** Returns the sizes of a trash entry to the record of their picture, if it still exists. */
function iluhin_unused_return_sizes( $entry ) {
	$id = $entry['sizes_of'];
	wp_cache_delete( $id, 'post_meta' );
	$meta = 'attachment' === get_post_type( $id ) ? wp_get_attachment_metadata( $id, true ) : false;
	if ( ! is_array( $meta ) ) {
		return;
	}
	// two sizes may share one file, and it may lie in another entry
	$dir  = iluhin_unused_basedir() . '/' . dirname( $entry['path'] );
	$here = array_filter(
		$entry['sizes'],
		function ( $info ) use ( $dir ) {
			foreach ( iluhin_unused_names( $info ) as $name ) {
				if ( is_file( "$dir/$name" ) || is_file( "$dir/$name.webp" ) || is_file( "$dir/$name.avif" ) ) {
					return true;
				}
			}
			return false;
		}
	);
	$meta['sizes'] = ( $meta['sizes'] ?? array() ) + $here;
	wp_update_attachment_metadata( $id, $meta );
	if ( count( $here ) < count( $entry['sizes'] ) ) {
		throw new RuntimeException( 'Часть копий картинки ' . $entry['path'] . ' лежит в другой строке корзины. Сначала верните её.' );
	}
	if ( array_diff_key( $entry['sizes'], wp_get_attachment_metadata( $id, true )['sizes'] ?? array() ) ) {
		throw new RuntimeException( 'Файлы на месте, но запись в медиатеке не изменилась. Нажмите «Вернуть» ещё раз.' );
	}
}

/** Moves every copy of the given sizes that nobody names to the trash. Returns the new result and a report. */
function iluhin_unused_trash_previews( $result, $names ) {
	$count   = 0;
	$errors  = array();
	$left    = array();
	$records = array();
	foreach ( $result['previews'] as $item ) {
		if ( $item['used'] || ! in_array( $item['name'], $names, true ) ) {
			$left[] = $item;
		} else {
			$records[ $item['id'] ? $item['id'] : 'file ' . $item['files'][0] ][] = $item;
		}
	}
	foreach ( $records as $id => $items ) {
		try {
			if ( is_int( $id ) ) {
				$count += iluhin_unused_trash_sizes( $id, $items );
			} else {
				iluhin_unused_trash( array( 'path' => $items[0]['files'][0] ) );
				$result['lists']['orphans'] = array_values( array_filter( $result['lists']['orphans'], function ( $row ) use ( $items ) {
					return $row['path'] !== $items[0]['files'][0];
				} ) );
				++$count;
			}
		} catch ( RuntimeException $e ) {
			$errors[] = $e->getMessage();
			$left     = array_merge( $left, $items );
		}
	}
	$result['previews'] = $left;
	return array( $result, iluhin_unused_report( 'Перенесено в корзину файлов', $count, $errors ) );
}
