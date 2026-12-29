<?php
/**
 * The search itself: the media library and the disk against the places from refs.php.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

const ILUHIN_UNUSED_TRASH = 'iluhin-trash'; // folder of the trash inside uploads

/** Names under the keys "file" and "original_image" at any depth: every size, format and backup of a picture. */
function iluhin_unused_names( $data ) {
	$out = array();
	foreach ( is_array( $data ) ? $data : array() as $key => $value ) {
		if ( is_array( $value ) ) {
			array_push( $out, ...iluhin_unused_names( $value ) );
		} elseif ( is_string( $value ) && in_array( $key, array( 'file', 'original_image' ), true ) ) {
			$out[] = wp_basename( $value );
		}
	}
	return $out;
}

/** Paths inside uploads of all the files of one attachment, the main one first; empty if it lives elsewhere. */
function iluhin_unused_files( $id, $basedir ) {
	$main = wp_normalize_path( (string) get_post_meta( $id, '_wp_attached_file', true ) );
	// a full path, maybe from an old hosting: WordPress reads only what follows the uploads folder
	if ( path_is_absolute( $main ) ) {
		$parts = explode( '/' . wp_basename( $basedir ) . '/', $main, 2 );
		$main  = $parts[1] ?? $main;
	}
	if ( '' === $main || path_is_absolute( $main ) || wp_is_stream( $main ) ) {
		return array();
	}
	$dir   = '.' === dirname( $main ) ? '' : dirname( $main ) . '/';
	$names = array_merge(
		iluhin_unused_names( wp_get_attachment_metadata( $id, true ) ),
		iluhin_unused_names( get_post_meta( $id, '_wp_attachment_backup_sizes', true ) )
	);
	$paths = array_map(
		function ( $name ) use ( $dir ) {
			return $dir . $name;
		},
		$names
	);
	return array_values( array_unique( array_merge( array( $main ), $paths ) ) );
}

/** True when the parent shows its attached files without naming them: [gallery] with no ids, or a work with no picked gallery. */
function iluhin_unused_shown_by_parent( $parent ) {
	if ( preg_match( '/\[(?:gallery|playlist)\b(?![^\]]*\bids\s*=\s*["\']?[\s,]*\d)/', $parent->post_content ) ) {
		return true;
	}
	return 'portfolio' === $parent->post_type && function_exists( 'iluhin_work_meta' ) && '' === trim( (string) iluhin_work_meta( $parent->ID )['gallery'] );
}

/** Place that uses the attachment, or ''. */
function iluhin_unused_place( $id, $files, $parent, $refs ) {
	list( $ids, $paths ) = $refs;
	if ( isset( $ids[ $id ] ) ) {
		return $ids[ $id ];
	}
	foreach ( $files as $file ) {
		foreach ( iluhin_unused_forms( $file ) as $form ) {
			if ( isset( $paths[ $form ] ) ) {
				return $paths[ $form ];
			}
		}
	}
	if ( $parent && isset( $paths[ 'attached-to:' . $parent->ID ] ) ) {
		return $paths[ 'attached-to:' . $parent->ID ];
	}
	return $parent && iluhin_unused_shown_by_parent( $parent ) ? 'post:' . $parent->ID : '';
}

/** An empty index file or "Silence is golden", judged by its text: a web shell may be just as small. */
function iluhin_unused_is_stub( $item ) {
	return in_array( $item->getFilename(), array( 'index.php', 'index.html' ), true ) && $item->getSize() <= 64
		&& preg_match( '~^\s*(?:<\?php\s*(?://[^\r\n?]*)?)?\s*$~', (string) file_get_contents( $item->getPathname() ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- a local file
}

/** The .htaccess the module "Защита и SEO" (care) keeps in the uploads folder, with nothing added by others. */
function iluhin_unused_is_own_rule( $path, $file ) {
	return '.htaccess' === $path && '' === trim( (string) preg_replace( '/# BEGIN ILUHIN CARE.*?# END ILUHIN CARE/s', '', (string) file_get_contents( $file ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- a local file
}

/** Files on the disk the library does not know, and the folders of other plugins left out of the search. */
function iluhin_unused_on_disk( $basedir, $known, $paths ) {
	$found   = array();
	$skipped = array();
	$folders = array();
	$images  = array(); // known pictures without the extension
	foreach ( array_keys( $known ) as $file ) {
		$folders[ strtok( (string) $file, '/' ) ] = true;
		$images[ preg_replace( '/\.(?:jpe?g|png|gif)$/i', '', (string) $file, 1, $is_image ) ] = (bool) $is_image;
	}
	$inside = new RecursiveCallbackFilterIterator(
		new RecursiveDirectoryIterator( $basedir, FilesystemIterator::SKIP_DOTS ),
		function ( $item, $key, $iterator ) use ( $basedir, $folders, &$skipped ) {
			$name = $item->getFilename();
			if ( ! $item->isDir() || wp_normalize_path( $item->getPath() ) !== $basedir || isset( $folders[ $name ] ) || preg_match( '/^\d{4}$/', $name ) ) {
				return true;
			}
			if ( ILUHIN_UNUSED_TRASH !== $name ) {
				$skipped[] = $name;
			}
			return false;
		}
	);
	foreach ( new RecursiveIteratorIterator( $inside, RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD ) as $item ) {
		if ( ! $item->isFile() ) {
			continue;
		}
		$path = substr( wp_normalize_path( $item->getPathname() ), strlen( $basedir ) + 1 );
		// a.jpg.webp or a.webp: an image optimizer keeps it next to a known a.jpg and the server gives it out by itself
		$twin = preg_replace( '/\.(?:webp|avif)$/i', '', $path );
		if ( iluhin_unused_is_stub( $item ) || iluhin_unused_is_own_rule( $path, $item->getPathname() ) || isset( $known[ $path ] ) || ( $twin !== $path && ( isset( $known[ $twin ] ) || ! empty( $images[ $twin ] ) ) ) ) {
			continue;
		}
		$found[] = array(
			'path'  => $path,
			'size'  => (int) $item->getSize(),
			'where' => '.htaccess' === $item->getFilename() ? 'server:' : iluhin_unused_named( $path, $paths ), // rules work without any link
		);
	}
	sort( $skipped );
	return array( $found, $skipped );
}

/** Runs the whole search. Returns the three lists, the biggest files first, and the smaller copies. Throws when it cannot finish. $now: for tests. */
function iluhin_unused_scan( $now = 0 ) {
	$basedir = untrailingslashit( wp_normalize_path( wp_get_upload_dir()['basedir'] ) );
	if ( ! is_dir( $basedir ) ) {
		throw new RuntimeException( 'Папка загрузок не найдена.' );
	}
	$refs   = iluhin_unused_refs( wp_basename( $basedir ) );
	$known  = array();
	$owners = array(); // file => how many records have it
	$sizes  = array();
	$lists  = array( 'unused' => array(), 'loose' => array() );
	$all    = get_posts( array( 'post_type' => 'attachment', 'post_status' => array( 'inherit', 'private', 'trash' ), 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true ) );
	foreach ( array_chunk( $all, 200 ) as $chunk ) {
		_prime_post_caches( $chunk, false, true );
		foreach ( $chunk as $id ) {
			$files  = iluhin_unused_files( $id, $basedir );
			$known += array_fill_keys( $files, true );
			foreach ( $files as $file ) {
				$owners[ $file ] = ( $owners[ $file ] ?? 0 ) + 1;
			}
			if ( get_post_meta( $id, ILUHIN_UNUSED_META, true ) ) {
				continue; // in the trash of this module
			}
			if ( $files ) {
				$sizes[ $id ] = array( $files[0], (array) ( wp_get_attachment_metadata( $id, true )['sizes'] ?? array() ) );
			}
			$parent = get_post( $id )->post_parent;
			$parent = $parent ? get_post( $parent ) : null;
			$place  = iluhin_unused_place( $id, $files, $parent, $refs );
			// attached and used; or stored elsewhere, so its address could not be searched for
			if ( ( '' !== $place && $parent ) || ( '' === $place && ! $files ) ) {
				continue;
			}
			$size = 0;
			foreach ( $files as $file ) {
				$size += is_file( "$basedir/$file" ) ? (int) filesize( "$basedir/$file" ) : 0;
			}
			$lists[ '' === $place ? 'unused' : 'loose' ][] = array(
				'id'    => $id,
				'path'  => $files[0] ?? '',
				'size'  => $size,
				'where' => '' === $place && $parent ? 'post:' . $parent->ID : $place,
			);
		}
	}
	list( $lists['orphans'], $skipped ) = iluhin_unused_on_disk( $basedir, $known, $refs[1] );
	foreach ( $lists as &$list ) {
		usort(
			$list,
			function ( $a, $b ) {
				return $b['size'] <=> $a['size'];
			}
		);
	}
	unset( $list );
	return array(
		'time'     => time(),
		'lists'    => $lists,
		'skipped'  => $skipped,
		'previews' => iluhin_unused_previews( $sizes, $owners, $lists['orphans'], $refs[1], $basedir, $now ),
	);
}
