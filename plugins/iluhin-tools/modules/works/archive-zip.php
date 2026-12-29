<?php
/**
 * Archive copy from a ZIP: a static site uploaded as a ZIP is unpacked into uploads/iluhin-archives/<work>-<file>/
 * and shown on the work page in a sandboxed frame. Only the files of a static site are kept; every HTML page
 * gets a tiny bridge script that tells the work page which page is open and takes back, forward and reload.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

const ILUHIN_WORK_ZIP_META = '_iluhin_work_zip';
const ILUHIN_ZIP_MAX_FILES = 5000;
const ILUHIN_ZIP_MAX_BYTES = 300 * 1024 * 1024;

/** File types a static site may hold; anything else in the ZIP is left out. */
function iluhin_zip_types() {
	return array( 'html', 'htm', 'css', 'js', 'mjs', 'json', 'xml', 'txt', 'map', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'svg', 'ico', 'bmp', 'woff', 'woff2', 'ttf', 'otf', 'eot', 'mp4', 'webm', 'ogg', 'mp3', 'wav', 'pdf', 'swf' );
}

/**
 * A ZIP entry name made into a safe relative path, or '' when the entry is skipped: folders, paths that climb
 * out (..), absolute paths, Mac and dot files, and types not in iluhin_zip_types().
 */
function iluhin_zip_entry_path( $name ) {
	$name = str_replace( '\\', '/', (string) $name );
	if ( '' === $name || '/' === substr( $name, -1 ) || '/' === $name[0] || preg_match( '~^[a-z]:~i', $name ) || false !== strpos( $name, "\0" ) ) {
		return '';
	}
	$parts = explode( '/', $name );
	foreach ( $parts as $part ) {
		if ( '' === $part || '.' === $part[0] || '__MACOSX' === $part ) {
			return ''; // covers "..", ".htaccess", ".git" and the Mac resource folder
		}
	}
	$ext = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
	return in_array( $ext, iluhin_zip_types(), true ) ? $name : '';
}

/** The start page among the kept paths: the shallowest index.html (or .htm), else the only HTML page, else ''. */
function iluhin_zip_index( $paths ) {
	$best = '';
	foreach ( $paths as $path ) {
		if ( preg_match( '~(^|/)index\.html?$~i', $path ) && ( '' === $best || substr_count( $path, '/' ) < substr_count( $best, '/' ) ) ) {
			$best = $path;
		}
	}
	if ( '' !== $best ) {
		return $best;
	}
	$pages = preg_grep( '~\.html?$~i', $paths );
	return 1 === count( $pages ) ? reset( $pages ) : '';
}

/** The bridge script: reports the open page to the work page and obeys its back, forward and reload buttons. */
function iluhin_zip_bridge() {
	return '<script>/*iluhin-archive*/(function(){try{var s=function(){parent.postMessage({iluArch:"nav",path:location.pathname+location.search+location.hash,title:document.title},"*")};addEventListener("DOMContentLoaded",s);addEventListener("load",s);addEventListener("hashchange",s);addEventListener("message",function(e){if(e.source!==parent||!e.data)return;var c=e.data.iluArch;if(c==="back")history.back();else if(c==="forward")history.forward();else if(c==="reload")location.reload()})}catch(e){}})();</script>';
}

/** An HTML page with the bridge right after <head> (or at the very start when it has none); added once. */
function iluhin_zip_inject( $html ) {
	if ( false !== strpos( $html, '/*iluhin-archive*/' ) ) {
		return $html;
	}
	$out = preg_replace( '~<head\b[^>]*>~i', '$0' . iluhin_zip_bridge(), $html, 1, $count );
	return $count ? $out : iluhin_zip_bridge() . $html;
}

/**
 * Links from the site's root ("/news/1.jpg") pointed at the old domain; in the copy they point at its own folder
 * ($root: the address path of the folder that holds index.html, with a trailing slash). "//cdn..." stays.
 */
function iluhin_zip_rebase( $text, $root, $css = false ) {
	$text = preg_replace( '~\burl\(\s*([\'"]?)/(?!/)~i', 'url($1' . $root, $text );
	return $css ? $text : preg_replace( '~\b((?:href|src|action|poster|data-src|background)\s*=\s*["\']?)/(?!/)~i', '$1' . $root, $text );
}

/** Folder and address of all the unpacked archives. */
function iluhin_zip_root() {
	$up = wp_upload_dir( null, false );
	return array( 'dir' => trailingslashit( $up['basedir'] ) . 'iluhin-archives', 'url' => trailingslashit( $up['baseurl'] ) . 'iluhin-archives' );
}

/**
 * The server rules of the archives folder: every file opened there runs sandboxed (no access to the site's
 * cookies or admin), old visitor counters cannot send anything, and search engines skip the copies.
 */
function iluhin_zip_guard( $dir ) {
	$rules = "# Written by ILUHIN TOOLS: archived sites run sandboxed and are not indexed.\n"
		. "<IfModule mod_headers.c>\n"
		. "Header set Content-Security-Policy \"sandbox allow-scripts; default-src 'self' 'unsafe-inline' 'unsafe-eval' data: blob: https://ajax.googleapis.com https://code.jquery.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net https://unpkg.com https://maxcdn.bootstrapcdn.com https://stackpath.bootstrapcdn.com https://netdna.bootstrapcdn.com https://use.fontawesome.com https://fonts.googleapis.com https://fonts.gstatic.com https://www.youtube.com https://player.vimeo.com; frame-ancestors 'self'\"\n"
		. "Header set X-Robots-Tag \"noindex, nofollow\"\n"
		. "</IfModule>\n";
	if ( ! file_exists( $dir . '/.htaccess' ) || file_get_contents( $dir . '/.htaccess' ) !== $rules ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		file_put_contents( $dir . '/.htaccess', $rules ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	if ( ! file_exists( $dir . '/index.html' ) ) {
		file_put_contents( $dir . '/index.html', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- no folder listing
	}
}

/**
 * Unpacks $zip into $dest (which must not exist yet); $base is the address path of $dest with a trailing slash. Returns array( index, files, bytes ) or a WP_Error
 * with a message for the editor; on an error nothing is left behind.
 */
function iluhin_zip_unpack( $zip, $dest, $base ) {
	if ( ! class_exists( 'ZipArchive' ) ) {
		return new WP_Error( 'zip', 'На сервере нет модуля для ZIP (ZipArchive), архив не распаковать.' );
	}
	$za = new ZipArchive();
	if ( true !== $za->open( $zip ) ) {
		return new WP_Error( 'zip', 'Файл не открывается как ZIP.' );
	}
	if ( $za->numFiles > ILUHIN_ZIP_MAX_FILES ) {
		$za->close();
		return new WP_Error( 'zip', sprintf( 'В архиве больше %d файлов.', ILUHIN_ZIP_MAX_FILES ) );
	}
	$plan  = array();
	$bytes = 0;
	for ( $i = 0; $i < $za->numFiles; $i++ ) {
		$st   = $za->statIndex( $i );
		$path = $st ? iluhin_zip_entry_path( $st['name'] ) : '';
		if ( '' === $path ) {
			continue;
		}
		$bytes += (int) $st['size'];
		$plan[ $i ] = $path;
	}
	$index = iluhin_zip_index( $plan );
	if ( '' === $index ) {
		$za->close();
		return new WP_Error( 'zip', 'В архиве нет index.html: не найдена главная страница сайта.' );
	}
	if ( $bytes > ILUHIN_ZIP_MAX_BYTES ) {
		$za->close();
		return new WP_Error( 'zip', 'Распакованный сайт больше 300 МБ.' );
	}
	$root = $base . ( false === strpos( $index, '/' ) ? '' : dirname( $index ) . '/' );
	foreach ( $plan as $i => $path ) {
		$target = $dest . '/' . $path;
		$data   = wp_mkdir_p( dirname( $target ) ) ? $za->getFromIndex( $i ) : false;
		if ( false === $data ) {
			$za->close();
			iluhin_zip_remove( $dest );
			return new WP_Error( 'zip', 'Не удалось распаковать ' . $path . '.' );
		}
		if ( preg_match( '~\.html?$~i', $path ) ) {
			$data = iluhin_zip_inject( iluhin_zip_rebase( $data, $root ) );
		} elseif ( preg_match( '~\.css$~i', $path ) ) {
			$data = iluhin_zip_rebase( $data, $root, true );
		}
		file_put_contents( $target, $data ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	$za->close();
	return array( 'index' => $index, 'files' => count( $plan ), 'bytes' => $bytes );
}

/** Removes an unpacked archive folder; only ever one inside the archives root. */
function iluhin_zip_remove( $dir ) {
	$root = realpath( iluhin_zip_root()['dir'] );
	$real = realpath( $dir );
	if ( ! $root || ! $real || 0 !== strpos( $real, $root . DIRECTORY_SEPARATOR ) ) {
		return;
	}
	$items = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $real, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
	foreach ( $items as $item ) {
		$item->isDir() ? rmdir( $item->getPathname() ) : unlink( $item->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	rmdir( $real ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}

/**
 * Brings the unpacked copy of a work in line with its chosen ZIP: unpacks a new one, removes a dropped one.
 * The result (or the error) is kept in ILUHIN_WORK_ZIP_META for the editor and the work page.
 */
function iluhin_work_zip_sync( $post_id, $att ) {
	$att  = absint( $att );
	$have = get_post_meta( $post_id, ILUHIN_WORK_ZIP_META, true );
	$have = is_array( $have ) ? $have : array();
	if ( $att && isset( $have['att'] ) && $att === (int) $have['att'] && empty( $have['error'] ) ) {
		return; // already unpacked
	}
	$root = iluhin_zip_root();
	if ( ! empty( $have['dir'] ) ) {
		iluhin_zip_remove( $root['dir'] . '/' . $have['dir'] );
	}
	if ( ! $att ) {
		delete_post_meta( $post_id, ILUHIN_WORK_ZIP_META );
		return;
	}
	$file = get_attached_file( $att );
	if ( ! $file || 'zip' !== strtolower( pathinfo( $file, PATHINFO_EXTENSION ) ) || ! is_readable( $file ) ) {
		update_post_meta( $post_id, ILUHIN_WORK_ZIP_META, array( 'att' => $att, 'error' => 'Выбран не ZIP-файл.' ) );
		return;
	}
	wp_mkdir_p( $root['dir'] );
	iluhin_zip_guard( $root['dir'] );
	$dir = $post_id . '-' . $att;
	iluhin_zip_remove( $root['dir'] . '/' . $dir );
	$res = iluhin_zip_unpack( $file, $root['dir'] . '/' . $dir, wp_parse_url( $root['url'], PHP_URL_PATH ) . '/' . $dir . '/' );
	update_post_meta(
		$post_id,
		ILUHIN_WORK_ZIP_META,
		is_wp_error( $res ) ? array( 'att' => $att, 'error' => $res->get_error_message() ) : array_merge( array( 'att' => $att, 'dir' => $dir ), $res )
	);
}

/**
 * The unpacked copy of a work for the page: array( url of the start page, base address, files, bytes ),
 * or null when it has none (or its unpacking failed).
 */
function iluhin_work_zip( $post_id ) {
	$z = get_post_meta( $post_id, ILUHIN_WORK_ZIP_META, true );
	if ( ! is_array( $z ) || empty( $z['dir'] ) || empty( $z['index'] ) ) {
		return null;
	}
	$base = iluhin_zip_root()['url'] . '/' . $z['dir'] . '/';
	return array(
		'url'   => $base . implode( '/', array_map( 'rawurlencode', explode( '/', $z['index'] ) ) ),
		'base'  => $base,
		'files' => (int) $z['files'],
		'bytes' => (int) $z['bytes'],
	);
}

add_action(
	'before_delete_post',
	function ( $post_id ) {
		if ( 'portfolio' === get_post_type( $post_id ) ) {
			iluhin_work_zip_sync( $post_id, 0 );
		}
	}
);
