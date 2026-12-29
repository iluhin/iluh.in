<?php
/**
 * What the buttons of the screen do: search, move to the trash, restore, empty the trash.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

const ILUHIN_UNUSED_RESULT = 'iluhin_unused';

/** The last result: time, lists and skipped folders, or an error; empty when there is none. */
function iluhin_unused_result() {
	$data = unserialize( (string) base64_decode( (string) get_transient( ILUHIN_UNUSED_RESULT ) ), array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- written below
	return is_array( $data ) ? $data : array();
}

/** Encoded: the database refuses text with a file name that is not UTF-8. */
function iluhin_unused_save( $result ) {
	if ( isset( $result['previews'] ) ) {
		$result['groups'] = iluhin_unused_groups( $result['previews'] );
		unset( $result['previews'] ); // one line for each copy is too much to store
	}
	return set_transient( ILUHIN_UNUSED_RESULT, base64_encode( serialize( $result ) ), DAY_IN_SECONDS ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- see above
}

/** Name of a list row in a form. */
function iluhin_unused_key( $row ) {
	return isset( $row['id'] ) ? 'a' . $row['id'] : 'f' . md5( $row['path'] );
}

/** Came less than an hour ago: maybe an upload in progress or a picture of a post that is not saved yet. */
function iluhin_unused_is_fresh( $file, $now = 0 ) {
	// both times: FTP may keep the old date of a file that has just come
	return max( filemtime( $file ), filectime( $file ) ) >= ( $now ? $now : time() ) - HOUR_IN_SECONDS;
}

/** May "delete all" take this file: nobody uses it, it is not a server rule and not an upload in progress. */
function iluhin_unused_in_bulk( $row, $now = 0 ) {
	$file = iluhin_unused_basedir() . '/' . $row['path'];
	return '' === $row['where'] && '.htaccess' !== wp_basename( $row['path'] ) && is_file( $file ) && ! iluhin_unused_is_fresh( $file, $now );
}

/** Moves the rows of one list that $pick accepts to the trash and takes them off the list. Returns the new result and a report. */
function iluhin_unused_trash_rows( $result, $list, $pick ) {
	$moved  = 0;
	$errors = array();
	$left   = array();
	foreach ( $result['lists'][ $list ] as $row ) {
		if ( $pick( $row ) ) {
			try {
				iluhin_unused_trash( $row );
				++$moved;
				continue;
			} catch ( RuntimeException $e ) {
				$errors[] = $e->getMessage();
			}
		}
		$left[] = $row;
	}
	$result['lists'][ $list ] = $left;
	return array( $result, iluhin_unused_report( 'Перенесено в корзину', $moved, $errors ) );
}

/** Note for the screen: array( success, text ). */
function iluhin_unused_report( $what, $count, $errors ) {
	$text = $count || ! $errors ? $what . ': ' . $count . '.' : '';
	if ( $errors ) {
		$text .= ' Не получилось: ' . count( $errors ) . '. ' . $errors[0];
	}
	return array( ! $errors, trim( $text ) );
}

/** Restores the given items of the trash. */
function iluhin_unused_restore_keys( $keys ) {
	$count  = 0;
	$errors = array();
	foreach ( $keys as $key ) {
		try {
			iluhin_unused_restore( $key );
			++$count;
		} catch ( RuntimeException $e ) {
			$errors[] = $e->getMessage();
		}
	}
	return iluhin_unused_report( 'Возвращено на место', $count, $errors );
}

/** Runs one button. Returns a note for the screen, or null. $item: a row or a trash key. */
function iluhin_unused_do( $do, $item ) {
	if ( 'scan' === $do ) {
		if ( ! iluhin_unused_save( iluhin_unused_scan() ) ) {
			throw new RuntimeException( 'Результат поиска не сохранился в базе.' );
		}
		return null;
	}
	if ( 'restore' === $do || 'restore_all' === $do ) {
		return iluhin_unused_restore_keys( 'restore' === $do ? array( $item ) : iluhin_unused_trash_keys() );
	}
	if ( 'empty' === $do ) {
		$keys = iluhin_unused_trash_keys();
		array_map( 'iluhin_unused_purge', $keys );
		$left = count( iluhin_unused_trash_keys() );
		return iluhin_unused_report( 'Удалено навсегда', count( $keys ) - $left, $left ? array_fill( 0, $left, 'Проверьте права на папку корзины.' ) : array() );
	}
	$result = iluhin_unused_scan(); // fresh: a file may have come into use since the list was made
	if ( 'all' === $do ) {
		list( $result, $note ) = iluhin_unused_trash_rows(
			$result,
			'orphans',
			function ( $row ) {
				return iluhin_unused_in_bulk( $row );
			}
		);
	} elseif ( 'size' === $do || 'sizes_all' === $do ) {
		$names = array_values( array_unique( array_column( $result['previews'], 'name' ) ) );
		$names = 'size' === $do ? array_intersect( $names, array( $item ) ) : iluhin_unused_extra_sizes( $names );

		list( $result, $note ) = iluhin_unused_trash_previews( $result, $names );
	} else {
		$list   = 'a' === substr( $item, 0, 1 ) ? 'unused' : 'orphans';
		$found  = array_filter(
			$result['lists'][ $list ] ?? array(),
			function ( $row ) use ( $item, $list ) {
				return iluhin_unused_key( $row ) === $item && ( 'unused' === $list || '' === $row['where'] );
			}
		);
		if ( ! $found ) {
			iluhin_unused_save( $result );
			throw new RuntimeException( 'Файл уже используется или его нет на диске. Список обновлён.' );
		}
		list( $result, $note ) = iluhin_unused_trash_rows(
			$result,
			$list,
			function ( $row ) use ( $item ) {
				return iluhin_unused_key( $row ) === $item;
			}
		);
	}
	iluhin_unused_save( $result );
	return $note;
}

add_action(
	'admin_post_iluhin_unused',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Нет доступа.', '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'iluhin_unused' );
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 300 );
		}
		// one button carries the item (delete, restore), the others only what to do
		$item = isset( $_POST['item'] ) ? sanitize_key( $_POST['item'] ) : '';
		$do   = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : ( isset( $_POST['restore'] ) ? 'restore' : 'trash' );
		$item = 'restore' === $do ? sanitize_key( $_POST['restore'] ?? '' ) : $item;
		if ( isset( $_POST['size'] ) ) {
			$do   = 'size';
			$item = (string) wp_unslash( $_POST['size'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only compared with the names found
		}
		try {
			if ( ! iluhin_unused_lock() ) {
				throw new RuntimeException( 'Предыдущее действие ещё выполняется. Подождите минуту и обновите страницу.' );
			}
			$note = iluhin_unused_do( $do, $item );
		} catch ( Exception $e ) {
			$note = array( false, ( in_array( $do, array( 'scan', 'all', 'size', 'sizes_all' ), true ) ? 'Действие не выполнено. ' : '' ) . $e->getMessage() );
		}
		if ( $note ) {
			set_transient( 'iluhin_unused_note_' . get_current_user_id(), array( $note[0], wp_check_invalid_utf8( $note[1], true ) ), 300 );
		}
		$tab  = isset( $_POST['tab'] ) ? sanitize_key( $_POST['tab'] ) : 'unused';
		$page = max( 1, absint( $_POST['paged'] ?? 1 ) );
		wp_safe_redirect( admin_url( "admin.php?page=iuf&tab=$tab&paged=$page" ) );
		exit;
	}
);
