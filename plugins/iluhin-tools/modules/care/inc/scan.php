<?php
/**
 * The check of files: runs the search, remembers what the owner knows, writes letters. WordPress itself is
 * compared with the checksums of wordpress.org, PHP in other places with the list of known files (the
 * first check makes it). Only reports, never deletes.
 *
 * @package IluhinTools
 */

defined( 'ABSPATH' ) || exit;

const ICR_KNOWN = 'icr_known'; // path => md5 of every file the owner knows
const ICR_SCAN  = 'icr_scan';  // the last result
const ICR_SHOWN = 500;         // findings kept for the screen

/** Kind of a finding => is it alarming, what it is, what to do. */
function icr_kinds() {
	return array(
		'core'    => array( true, 'Файл WordPress изменён', 'Отличается от оригинала с wordpress.org. Переустановите WordPress в разделе «Обновления».' ),
		'foreign' => array( true, 'Чужой файл среди файлов WordPress', 'В этой папке лежат только файлы WordPress, а этого в комплекте нет.' ),
		'place'   => array( true, 'PHP там, где его не бывает', 'В этой папке не место программам.' ),
		'sign'    => array( true, 'Похож на веб-шелл', 'Через такие файлы управляют взломанным сайтом.' ),
		'conf'    => array( true, 'Настройки запускают PHP', 'Файл настроек меняет то, какие программы запускает сервер.' ),
		'closed'  => array( true, 'Не удалось заглянуть', 'Закрыто для чтения или ведёт в другое место. Посмотрите по FTP, что там.' ),
		'site'    => array( false, 'Ещё один WordPress', 'В этой папке появился отдельный сайт. Его файлы здесь не проверяются.' ),
		'new'     => array( false, 'Новый файл', 'Появился после прошлой проверки. Нормально, если вы что-то ставили.' ),
		'changed' => array( false, 'Файл изменился', 'Отличается от того, что вы запомнили. Нормально после обновления вручную.' ),
		'admin'   => array( false, 'Новый администратор', 'Раньше такой учётной записи с полными правами не было.' ),
	);
}

function icr_alarms( array $rows ) {
	$alarm = icr_column( icr_kinds(), 0 );
	return count( array_filter( $rows, function ( $row ) use ( $alarm ) {
		return $alarm[ $row['kind'] ];
	} ) );
}

/** A folder of the site as a path from its root; null when it lies outside. */
function icr_from_root( $dir ) {
	$root = wp_normalize_path( ABSPATH );
	$dir  = untrailingslashit( wp_normalize_path( $dir ) );
	return 0 === strpos( $dir, $root ) ? substr( $dir, strlen( $root ) ) : null;
}

/** Only for the language of this very copy: a translated WordPress differs from the English one. */
function icr_core_sums() {
	require_once ABSPATH . 'wp-admin/includes/update.php';
	require ABSPATH . WPINC . '/version.php'; // the version of the files, not of a filter
	return get_core_checksums( $wp_version, isset( $wp_local_package ) ? $wp_local_package : 'en_US' );
}

/** Everybody with full rights, as rows of the known list. Read past get_users(), where a burglar's plugin can hide one. */
function icr_admins() {
	global $wpdb;
	$like = array( '%' . $wpdb->esc_like( '"manage_options"' ) . '%' );
	foreach ( wp_roles()->roles as $role => $data ) {
		if ( ! empty( $data['capabilities']['manage_options'] ) ) {
			$like[] = '%' . $wpdb->esc_like( '"' . $role . '"' ) . '%';
		}
	}
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT u.ID, u.user_login FROM {$wpdb->users} u JOIN {$wpdb->usermeta} m ON m.user_id = u.ID WHERE m.meta_key = %s AND (" . implode( ' OR ', array_fill( 0, count( $like ), 'm.meta_value LIKE %s' ) ) . ')', array_merge( array( $wpdb->prefix . 'capabilities' ), $like ) ) ); // phpcs:ignore WordPress.DB
	$out  = array();
	foreach ( $rows as $user ) {
		$out[ 'user:' . $user->user_login ] = md5( $user->ID . '|' . $user->user_login );
	}
	return $out;
}

function icr_finding_id( $row ) {
	return md5( $row['path'] . '|' . $row['md5'] );
}

/** A file that rewrites itself every day is worth one letter, not one a day. */
function icr_mail_id( $row ) {
	return 'changed' === $row['kind'] ? md5( 'changed|' . $row['path'] ) : icr_finding_id( $row );
}

/** The whole check. Returns the stored result and "fresh": findings no letter has told about, and the ids of all. */
function icr_scan_run() {
	ignore_user_abort( true );
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 600 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- closed on some hostings
	}
	$last  = (array) get_option( ICR_SCAN, array() );
	$start = microtime( true );
	update_option( ICR_SCAN, array( 'started' => time() ) + $last, false );

	$known   = get_option( ICR_KNOWN, null );
	$known   = is_array( $known ) ? $known : null;
	$content = icr_from_root( WP_CONTENT_DIR );
	$uploads = icr_from_root( wp_get_upload_dir()['basedir'] );
	$sums    = icr_core_sums();
	// shortcut: folders moved out of the site root are not looked through, add them when such a site appears
	$result  = icr_scan_files( wp_normalize_path( ABSPATH ), null === $content ? 'wp-content' : $content, null === $uploads ? 'wp-content/uploads' : $uploads, $sums, $known );
	$found   = $result['found'];
	$list    = $result['known'];
	foreach ( icr_admins() as $path => $md5 ) {
		if ( null === $known || ( isset( $known[ $path ] ) && $known[ $path ] === $md5 ) ) {
			$list[ $path ] = $md5;
		} else {
			$found[] = array( 'kind' => 'admin', 'path' => $path, 'md5' => $md5, 'why' => '', 'time' => 0 );
		}
	}

	// What was accepted or updated while the search was running stays.
	wp_cache_delete( ICR_KNOWN, 'options' );
	$now = get_option( ICR_KNOWN, null );
	if ( is_array( $now ) ) {
		$list = array_diff_assoc( $now, (array) $known ) + $list;
	}
	update_option( ICR_KNOWN, $list, false );

	$told  = isset( $last['mailed'] ) ? $last['mailed'] : array();
	$ids   = array_map( 'icr_mail_id', $found );
	$fresh = array_values( array_filter( $found, function ( $row ) use ( $told ) {
		return ! in_array( icr_mail_id( $row ), $told, true );
	} ) );
	$alarm = icr_column( icr_kinds(), 0 );
	usort( $found, function ( $a, $b ) use ( $alarm ) {
		return array( $alarm[ $b['kind'] ], $b['time'], $a['path'] ) <=> array( $alarm[ $a['kind'] ], $a['time'], $b['path'] );
	} );
	$out = array(
		'time'   => time(),
		'took'   => round( microtime( true ) - $start, 1 ),
		'count'  => $result['count'],
		'core'   => (bool) $sums,
		'silent' => $sums ? 0 : 1 + ( isset( $last['silent'] ) ? $last['silent'] : 0 ),
		'saved'  => get_option( ICR_KNOWN ) === $list,
		'first'  => null === $known,
		'total'  => count( $found ),
		'alarm'  => icr_alarms( $found ),
		'found'  => array_slice( $found, 0, ICR_SHOWN ),
		'mailed' => array_values( array_intersect( $told, $ids ) ),
	);
	update_option( ICR_SCAN, $out, false );
	return $out + array( 'fresh' => $fresh, 'ids' => $ids );
}

/** The findings as lines of a letter: many files of one plugin or theme make one line. */
function icr_letter_lines( array $rows ) {
	$kinds = icr_kinds();
	$lines = array();
	foreach ( $rows as $row ) {
		$path  = in_array( $row['kind'], array( 'new', 'changed' ), true ) && preg_match( '~^(.*/(?:plugins|themes)/[^/]+/)~', $row['path'], $m ) ? $m[1] : $row['path'];
		$line  = $kinds[ $row['kind'] ][1] . ': ' . preg_replace( '/^user:/', '', $path );
		$lines[ $line ] = 1 + ( isset( $lines[ $line ] ) ? $lines[ $line ] : 0 );
	}
	$text = array();
	foreach ( array_slice( $lines, 0, 50 ) as $line => $count ) {
		$text[] = $line . ( $count > 1 ? " (файлов: $count)" : '' );
	}
	return implode( "\n", $text ) . ( count( $lines ) > 50 ? "\n… и ещё " . ( count( $lines ) - 50 ) : '' );
}

add_action( 'icr_daily', function () {
	if ( ! icr_on( 'scan' ) ) {
		return;
	}
	$page = icr_url( 'files' );
	$last = (array) get_option( ICR_SCAN, array() );
	if ( isset( $last['started'] ) && $last['started'] < time() - 10 * MINUTE_IN_SECONDS && empty( $last['cut'] ) ) {
		icr_mail( 'Проверка файлов не закончилась', "Прошлая проверка файлов оборвалась. Обычно это хостинг ограничивает время работы программ. Пока так, о чужих файлах писем не будет.\n\nПопробуйте запустить её вручную: $page" );
		update_option( ICR_SCAN, array( 'cut' => true ) + $last, false );
	}
	$scan = icr_scan_run();
	if ( 3 === $scan['silent'] ) {
		icr_mail( 'Файлы WordPress не проверяются', "Третью проверку подряд wordpress.org не отвечает сайту, поэтому файлы самого WordPress не сверены с оригиналом. Остальное проверено. Попросите поддержку хостинга открыть сайту доступ к api.wordpress.org.\n\n$page" );
	}
	if ( ! $scan['fresh'] ) {
		return;
	}
	$text = "Ежедневная проверка нашла новое:\n\n" . icr_letter_lines( $scan['fresh'] ) . "\n\nЕсли это ваши изменения, отметьте их как свои: $page";
	if ( icr_mail( icr_alarms( $scan['fresh'] ) ? 'Найдены подозрительные файлы' : 'Файлы сайта изменились', $text ) ) {
		update_option( ICR_SCAN, array( 'mailed' => $scan['ids'] ) + array_diff_key( $scan, array( 'fresh' => 1, 'ids' => 1 ) ), false );
	}
} );

/** The owner says these findings are theirs: remembered with the md5 the check saw, not the one of now. */
function icr_accept( array $ids ) {
	$scan  = (array) get_option( ICR_SCAN, array() ) + array( 'found' => array(), 'total' => 0, 'alarm' => 0 );
	$known = (array) get_option( ICR_KNOWN, array() );
	$mine  = array();
	$left  = array();
	foreach ( $scan['found'] as $row ) {
		if ( in_array( icr_finding_id( $row ), $ids, true ) ) {
			$known[ $row['path'] ] = $row['md5'];
			$mine[]                = $row;
		} else {
			$left[] = $row;
		}
	}
	if ( $mine ) {
		update_option( ICR_KNOWN, $known, false );
		update_option( ICR_SCAN, array(
			'found' => $left,
			'total' => $scan['total'] - count( $mine ),
			'alarm' => $scan['alarm'] - icr_alarms( $mine ),
		) + $scan, false );
	}
	return count( $mine );
}

/**
 * A plugin or theme updated through WordPress is known at once, unless it looks like a web shell. Runs after
 * the files were really replaced. A newly installed one is not: it must show up once, whoever installed it.
 */
function icr_after_update( $response, $extra, $result ) {
	$known = get_option( ICR_KNOWN, null );
	$base  = isset( $result['local_destination'] ) ? icr_from_root( $result['local_destination'] ) : null;
	$ours  = array( icr_from_root( WP_PLUGIN_DIR ), icr_from_root( get_theme_root() ) );
	if ( ! is_wp_error( $response ) && is_array( $known ) && ! empty( $result['destination_name'] ) && ( isset( $extra['plugin'] ) || isset( $extra['theme'] ) )
		&& null !== $base && in_array( $base, $ours, true ) ) {
		update_option( ICR_KNOWN, icr_learn( wp_normalize_path( ABSPATH ), $base . '/' . $result['destination_name'], $known ), false );
	}
	return $response;
}
add_filter( 'upgrader_post_install', 'icr_after_update', 99, 3 );

function icr_learn( $root, $dir, array $known ) {
	$new = array_filter( $known, function ( $path ) use ( $dir ) {
		return 0 !== strpos( $path, $dir . '/' );
	}, ARRAY_FILTER_USE_KEY );
	foreach ( icr_walk( $root, $dir ) as $path ) {
		$key = icr_key( $path );
		$md5 = icr_runs( $path ) || isset( $known[ $key ] ) ? (string) @md5_file( $root . $path ) : ''; // phpcs:ignore WordPress.PHP.NoSilencedErrors
		// A file accepted despite its look stays accepted while it is the same.
		if ( '' !== $md5 && ( ( isset( $known[ $key ] ) && $known[ $key ] === $md5 ) || ( icr_runs( $path ) && '' === icr_sign( icr_code( $root . $path ) ) ) ) ) {
			$new[ $key ] = $md5;
		}
	}
	return $new;
}
