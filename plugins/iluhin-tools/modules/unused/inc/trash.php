<?php
/**
 * The trash: uploads/iluhin-trash/<random key>/ holds the files of one deleted item as 0.bin, 1.bin and
 * entry.bin that says what they were. No file keeps its name, so a script cannot run from there.
 * A media library record gets the status "trash" and comes back with its id.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

const ILUHIN_UNUSED_DAYS = 'iluhin_unused_days';
const ILUHIN_UNUSED_CRON = 'iluhin_unused_purge';

add_action( ILUHIN_UNUSED_CRON, 'iluhin_unused_purge_old' );
add_action(
	'admin_init',
	function () {
		if ( ! wp_next_scheduled( ILUHIN_UNUSED_CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', ILUHIN_UNUSED_CRON );
		}
	}
);

function iluhin_unused_basedir() {
	return untrailingslashit( wp_normalize_path( wp_get_upload_dir()['basedir'] ) );
}

function iluhin_unused_trash_dir() {
	return iluhin_unused_basedir() . '/' . ILUHIN_UNUSED_TRASH;
}

/** Days a file stays in the trash; 0 means until the owner empties it. */
function iluhin_unused_days() {
	return absint( get_option( ILUHIN_UNUSED_DAYS, 30 ) );
}

/** Creates the trash folder closed to visitors. */
function iluhin_unused_trash_open() {
	$dir = iluhin_unused_trash_dir();
	if ( ! wp_mkdir_p( $dir ) ) {
		throw new RuntimeException( 'Не удалось создать папку корзины.' );
	}
	$deny = "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n";
	foreach ( array( '.htaccess' => $deny, 'index.html' => '' ) as $name => $text ) {
		if ( ! file_exists( "$dir/$name" ) ) {
			file_put_contents( "$dir/$name", $text ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	}
	return $dir;
}

/** Moves files one by one (from => to). If one fails, puts the moved ones back and throws. */
function iluhin_unused_move( $pairs ) {
	$done = array();
	foreach ( $pairs as $from => $to ) {
		if ( file_exists( $to ) || ! @rename( $from, $to ) ) { // phpcs:ignore -- the failure is reported below
			foreach ( $done as $old => $new ) {
				rename( $new, $old ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			}
			throw new RuntimeException( 'Не удалось перенести файл ' . wp_basename( $from ) . '. Проверьте права на папку загрузок.' );
		}
		$done[ $from ] = $to;
	}
}

/** Another media library record that has the same main file, or 0. */
function iluhin_unused_other_owner( $path, $id ) {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = '_wp_attached_file' AND meta_value = %s AND post_id <> %d LIMIT 1", $path, $id ) ); // phpcs:ignore WordPress.DB
}

/** Files of a list row that are on the disk now, with the webp and avif twins of an image optimizer. Throws if it must not be deleted. */
function iluhin_unused_row_files( $row, $basedir ) {
	$id    = $row['id'] ?? 0;
	$files = $id ? iluhin_unused_files( $id, $basedir ) : array( $row['path'] );
	if ( $id && 'attachment' !== get_post_type( $id ) ) {
		throw new RuntimeException( 'Этой записи уже нет в медиатеке.' );
	}
	$out = array();
	foreach ( $files as $file ) {
		if ( 0 !== validate_file( $file ) ) {
			throw new RuntimeException( 'Файл лежит вне папки загрузок.' );
		}
		if ( iluhin_unused_other_owner( $file, $id ) ) {
			throw new RuntimeException( 'Файл ' . $file . ' нужен другой записи медиатеки.' );
		}
		foreach ( $id ? array( $file, "$file.webp", "$file.avif" ) : array( $file ) as $path ) {
			if ( is_file( "$basedir/$path" ) ) {
				$out[ $path ] = true;
			}
		}
	}
	if ( ! $id && ! $out ) {
		throw new RuntimeException( 'Файла уже нет на диске.' );
	}
	return array_map( 'strval', array_keys( $out ) );
}

/** One run at a time: a second click would work with a search made before the first one moved the files. Freed when the request ends. */
function iluhin_unused_lock() {
	global $wpdb;
	return '0' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s,0)', substr( md5( DB_NAME . $wpdb->prefix ), 0, 20 ) . '_iuf' ) );
}

/** Creates the folder of a new trash entry and describes it there. Returns the folder and the moves to make: from => to. */
function iluhin_unused_write_entry( $entry ) {
	$basedir       = iluhin_unused_basedir();
	$dir           = iluhin_unused_trash_open() . '/' . bin2hex( random_bytes( 10 ) );
	$pairs         = array();
	$entry['time'] = time();
	$entry['size'] = 0;
	foreach ( $entry['files'] as $n => $file ) {
		$pairs[ "$basedir/$file" ] = "$dir/$n.bin";
		$entry['size']            += (int) filesize( "$basedir/$file" );
	}
	// encoded: a file name may be not UTF-8
	if ( ! wp_mkdir_p( $dir ) || false === file_put_contents( "$dir/entry.bin", base64_encode( serialize( $entry ) ) ) ) { // phpcs:ignore -- own file in uploads
		throw new RuntimeException( 'Не удалось записать в папку корзины.' );
	}
	return array( $dir, $pairs );
}

/** Moves one row of a list to the trash. Throws with a message for the owner; then nothing has changed. */
function iluhin_unused_trash( $row ) {
	$basedir = iluhin_unused_basedir();
	$id      = $row['id'] ?? 0;
	$files   = iluhin_unused_row_files( $row, $basedir );
	$entry   = array(
		'id'     => $id,
		'path'   => $row['path'],
		'title'  => $id ? get_post( $id )->post_title : '',
		'status' => $id ? get_post( $id )->post_status : '',
		'files'  => $files,
	);
	list( $dir, $pairs ) = iluhin_unused_write_entry( $entry );
	if ( $id ) {
		update_post_meta( $id, ILUHIN_UNUSED_META, wp_basename( $dir ) ); // first: an interrupted move can then be undone
	}
	try {
		iluhin_unused_move( $pairs );
		if ( $id && ! wp_update_post( array( 'ID' => $id, 'post_status' => 'trash' ) ) ) {
			iluhin_unused_move( array_flip( $pairs ) );
			throw new RuntimeException( 'Не удалось изменить запись в медиатеке.' );
		}
	} catch ( RuntimeException $e ) {
		if ( iluhin_unused_drop( $dir ) && $id ) {
			delete_post_meta( $id, ILUHIN_UNUSED_META );
		}
		throw $e;
	}
}

/** Removes the folder of an entry. A folder that still holds files after a failed move is kept, and the answer is false. */
function iluhin_unused_drop( $dir ) {
	if ( glob( "$dir/[0-9]*.bin" ) ) {
		return false;
	}
	@unlink( "$dir/entry.bin" ); // phpcs:ignore -- may be absent
	@rmdir( $dir ); // phpcs:ignore -- may be absent
	return true;
}

/** Entry by its key, or null. */
function iluhin_unused_entry( $key ) {
	$file = iluhin_unused_trash_dir() . "/$key/entry.bin";
	if ( ! preg_match( '/^[0-9a-f]{20}$/', $key ) || ! is_readable( $file ) ) {
		return null;
	}
	$entry = unserialize( (string) base64_decode( file_get_contents( $file ) ), array( 'allowed_classes' => false ) ); // phpcs:ignore -- written by iluhin_unused_trash()
	return is_array( $entry ) ? $entry : null;
}

/** Keys of everything in the trash. */
function iluhin_unused_trash_keys() {
	$found = glob( iluhin_unused_trash_dir() . '/*/entry.bin' );
	return array_map( 'wp_basename', array_map( 'dirname', $found ? $found : array() ) );
}

/** Everything in the trash, the last deleted first: key => entry. */
function iluhin_unused_trash_list() {
	$out = array();
	foreach ( iluhin_unused_trash_keys() as $key ) {
		$out[ $key ] = iluhin_unused_entry( $key );
	}
	$out = array_filter( $out );
	uasort(
		$out,
		function ( $a, $b ) {
			return $b['time'] <=> $a['time'];
		}
	);
	return $out;
}

/** Puts an item back. Never overwrites a file that has taken its place. */
function iluhin_unused_restore( $key ) {
	$entry = iluhin_unused_entry( $key );
	if ( ! $entry ) {
		throw new RuntimeException( 'Этого файла уже нет в корзине.' );
	}
	$basedir = iluhin_unused_basedir();
	$dir     = iluhin_unused_trash_dir() . '/' . $key;
	$pairs   = array();
	foreach ( $entry['files'] as $n => $file ) {
		if ( ! file_exists( "$dir/$n.bin" ) ) {
			continue; // already back: the last restore was interrupted
		}
		if ( file_exists( "$basedir/$file" ) ) {
			throw new RuntimeException( 'На месте ' . $file . ' уже лежит другой файл.' );
		}
		wp_mkdir_p( dirname( "$basedir/$file" ) );
		$pairs[ "$dir/$n.bin" ] = "$basedir/$file";
	}
	iluhin_unused_move( $pairs );
	if ( $entry['id'] && get_post_meta( $entry['id'], ILUHIN_UNUSED_META, true ) === $key ) {
		if ( ! wp_update_post( array( 'ID' => $entry['id'], 'post_status' => $entry['status'] ) ) ) {
			throw new RuntimeException( 'Файлы на месте, но запись в медиатеке не изменилась. Нажмите «Вернуть» ещё раз.' );
		}
		delete_post_meta( $entry['id'], ILUHIN_UNUSED_META );
	}
	if ( isset( $entry['sizes_of'] ) ) {
		iluhin_unused_return_sizes( $entry );
	}
	iluhin_unused_drop( $dir );
}

/** Deletes an item for good. */
function iluhin_unused_purge( $key ) {
	$entry = iluhin_unused_entry( $key );
	if ( ! $entry ) {
		return;
	}
	$dir = iluhin_unused_trash_dir() . '/' . $key;
	array_map( 'unlink', (array) glob( "$dir/[0-9]*.bin" ) );
	if ( $entry['id'] && get_post_meta( $entry['id'], ILUHIN_UNUSED_META, true ) === $key ) {
		// without the paths WordPress cannot delete a new file uploaded under the same name
		foreach ( array( '_wp_attached_file', '_wp_attachment_metadata', '_wp_attachment_backup_sizes', ILUHIN_UNUSED_META ) as $meta ) {
			delete_post_meta( $entry['id'], $meta );
		}
		wp_delete_attachment( $entry['id'], true );
	}
	iluhin_unused_drop( $dir );
}

/** Daily: deletes what has been in the trash longer than the setting allows. */
function iluhin_unused_purge_old() {
	if ( ! iluhin_unused_lock() ) {
		return; // a button is at work, tomorrow is soon enough
	}
	$days = iluhin_unused_days();
	foreach ( $days ? iluhin_unused_trash_list() : array() as $key => $entry ) {
		if ( $entry['time'] < time() - $days * DAY_IN_SECONDS ) {
			iluhin_unused_purge( $key );
		}
	}
}
