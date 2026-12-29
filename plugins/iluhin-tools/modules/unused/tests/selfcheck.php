<?php
/**
 * Self-check of the unused files search. Run inside a local WordPress (e.g. Playground) with the module on:
 * open /wp-content/plugins/iluhin-tools/modules/unused/tests/selfcheck.php. Never deployed.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

define( 'WP_ADMIN', true );
require dirname( __DIR__, 6 ) . '/wp-load.php';
header( 'Content-Type: text/plain; charset=utf-8' );

$fails = 0;
$check = function ( $name, $ok ) use ( &$fails ) {
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fails += $ok ? 0 : 1;
};

// texts and stored values
$ids   = function ( $value ) {
	return iluhin_unused_from_value( $value, 'uploads' )[0];
};
$files = function ( $value ) {
	return iluhin_unused_from_value( $value, 'uploads' )[1];
};
$check( 'id: image class', array( 71 ) === $ids( '<img class="wp-image-71">' ) );
$check( 'id: block and gallery', array( 5, 6, 7 ) === $ids( '<!-- wp:x {"id":5,"ids":[6,7]} -->' ) );
$check( 'id: shortcodes', array( 1, 2, 3 ) === $ids( '[g ids="1, 2"] [s source="media: 3"]' ) );
$check( 'id: escaped JSON in an attribute', array( 8 ) === $ids( 'data-x="{&quot;id&quot;:8}"' ) );
$check( 'id: sizes and units are not ids', array() === $ids( '<p width="640" height="480" style="margin:12px; line-height:1.5">' ) );
$check( 'id: serialized, nested, string and number', array( 9, 10, 11 ) === $ids( serialize( array( 'a' => 9, 'b' => array( '10,11' ), 'width' => 12 ) ) ) );
$check( 'id: JSON list of strings', array( 13, 14 ) === $ids( '["13","14"]' ) );
foreach ( array( '[s ids="12 15"]', '[s ids="12,,15"]', '[s ids=" 12,15"]', '{"ids":[ 12, 15 ]', '12,15,', '12 15' ) as $list ) {
	$check( "id: loose list $list", array( 12, 15 ) === $ids( $list ) );
}
$check( 'id: encoded JSON', in_array( 71, $ids( 'values="%5B%7B%22image%22%3A%2271%22%7D%5D"' ), true ) );
$check( 'path: files on another domain', in_array( '2024/05/a.jpg', $files( 'https://cdn.x.ru/2024/05/a.jpg' ), true ) );
$check( 'path: address with a query', in_array( '2024/05/a-300x200.jpg', $files( 'url(https://x.ru/wp-content/uploads/2024/05/a-300x200.jpg?v=2)' ), true ) );
$check( 'path: escaped slashes', in_array( '2024/05/a.jpg', $files( '{"u":"https:\/\/x.ru\/wp-content\/uploads\/2024\/05\/a.jpg"}' ), true ) );
$check( 'path: encoded Cyrillic', in_array( '2024/05/кот.jpg', $files( '/wp-content/uploads/2024/05/%D0%BA%D0%BE%D1%82.jpg' ), true ) );
$check( 'path: whole address encoded', in_array( '2024/05/a.jpg', $files( '?u=https%3A%2F%2Fx.ru%2Fwp-content%2Fuploads%2F2024%2F05%2Fa.jpg' ), true ) );
$check( 'path: no uploads folder in it', in_array( '2024/05/a.jpg', $files( '2024/05/a.jpg' ), true ) );
$check( 'stem of a thumbnail', '2024/a.jpg' === iluhin_unused_stem( '2024/a-300x200.jpg' ) );

// the whole search on real records and files
$up    = wp_get_upload_dir()['basedir'];
$dir   = '2001/01';
$trash = array();
wp_mkdir_p( "$up/$dir" );
wp_mkdir_p( "$up/iuf-service" );
$put  = function ( $path ) use ( $up ) {
	file_put_contents( "$up/$path", str_repeat( 'x', 100 ) );
};
$make = function ( $content, $type = 'post' ) use ( &$trash ) {
	$trash[] = $id = wp_insert_post( array( 'post_title' => 'iuf', 'post_type' => $type, 'post_status' => 'publish', 'post_content' => $content ) );
	return $id;
};
$media = function ( $name, $parent = 0 ) use ( $put, $dir, &$trash ) {
	$put( "$dir/$name.jpg" );
	$put( "$dir/$name-150x150.jpg" );
	$trash[] = $id = wp_insert_attachment( array( 'post_title' => $name, 'post_mime_type' => 'image/jpeg' ), "$dir/$name.jpg", $parent );
	wp_update_attachment_metadata( $id, array( 'file' => "$dir/$name.jpg", 'sizes' => array( 'thumbnail' => array( 'file' => "$name-150x150.jpg" ) ) ) );
	return $id;
};

$plain   = $make( 'text' );
$gallery = $make( '[gallery columns="2"]' );
$a       = array(
	'idle'     => $media( 'idle' ),
	'attached' => $media( 'attached', $plain ),
	'gallery'  => $media( 'gallery', $gallery ),
	'linked'   => $media( 'linked' ),
	'resized'  => $media( 'resized' ),
	'cover'    => $media( 'cover' ),
	'option'   => $media( 'option' ),
	'revision' => $media( 'revision' ),
	'foreign'  => $media( 'foreign', $make( 'text' ) ),
	'moved'    => $media( 'moved' ),
	'odd'      => $media( 'odd (1)' ),
	'webp'     => $media( 'webp' ),
);
$make( "<img src=\"/wp-content/uploads/$dir/linked.jpg\"> <img src=\"/wp-content/uploads/$dir/resized-999x999.jpg\"> /wp-content/uploads/$dir/used%20(1).txt" );
$make( '[gallery id="' . get_post( $a['foreign'] )->post_parent . "\"] /uploads/$dir/moved.jpg /uploads/$dir/odd%20(1).jpg /uploads/$dir/webp.jpg.webp" );
update_post_meta( $a['moved'], '_wp_attached_file', "/home/old/wp-content/uploads/$dir/moved.jpg" );
set_post_thumbnail( $plain, $a['cover'] );
update_option( 'iuf_test', array( 'logo' => $a['option'] ), false );
$trash[] = wp_insert_post( array( 'post_title' => 'iuf', 'post_type' => 'revision', 'post_status' => 'inherit', 'post_parent' => $plain, 'post_content' => "/uploads/$dir/revision.jpg" ) );
if ( post_type_exists( 'portfolio' ) ) {
	$a['work'] = $media( 'work', $make( '', 'portfolio' ) );
}
foreach ( array( "$dir/orphan.txt", "$dir/used (1).txt", "$dir/idle.jpg.webp", 'iuf-service/data.json' ) as $path ) {
	$put( $path );
}

wp_mkdir_p( "$up/$dir/shell" );
wp_mkdir_p( "$up/$dir/stub" );
file_put_contents( "$up/$dir/shell/index.php", '<?php eval($_POST[0]);' );
file_put_contents( "$up/$dir/stub/index.php", "<?php\n// Silence is golden.\n" );
file_put_contents( "$up/$dir/shell/.htaccess", 'x' );

$throws = function ( $call ) {
	try {
		$call();
		return false;
	} catch ( RuntimeException $e ) {
		return true;
	}
};

$scan    = iluhin_unused_scan();
$unused  = array_column( $scan['lists']['unused'], null, 'id' );
$loose   = array_column( $scan['lists']['loose'], null, 'id' );
$orphans = array_column( $scan['lists']['orphans'], null, 'path' );

$check( 'unused: nobody mentions it', isset( $unused[ $a['idle'] ] ) );
$check( 'unused: size counts the thumbnail', 200 === $unused[ $a['idle'] ]['size'] );
$check( 'unused: attached but not shown, with its post', "post:$plain" === ( $unused[ $a['attached'] ]['where'] ?? '' ) );
$check( 'unused: only in a revision', isset( $unused[ $a['revision'] ] ) );
$check( 'used: [gallery] without ids', ! isset( $unused[ $a['gallery'] ] ) );
$check( 'used: work without a picked gallery', ! isset( $a['work'] ) || ! isset( $unused[ $a['work'] ] ) );
foreach ( array( 'linked', 'resized', 'cover', 'option', 'moved', 'odd', 'webp' ) as $key ) {
	$check( "loose: $key", isset( $loose[ $a[ $key ] ] ) && ! isset( $unused[ $a[ $key ] ] ) );
}
$check( 'loose: place of a setting', 'option:iuf_test' === $loose[ $a['option'] ]['where'] );
$check( 'used: [gallery id] in another post', ! isset( $unused[ $a['foreign'] ] ) );
$check( 'orphan: a small shell and .htaccess are shown, a stub is not', isset( $orphans[ "$dir/shell/index.php" ], $orphans[ "$dir/shell/.htaccess" ] ) && ! isset( $orphans[ "$dir/stub/index.php" ] ) );
$check( 'orphan: found, no place', '' === ( $orphans[ "$dir/orphan.txt" ]['where'] ?? null ) );
$check( 'orphan: odd name that a post links to has a place', '' !== ( $orphans[ "$dir/used (1).txt" ]['where'] ?? '' ) );
$check( 'orphan: library files, thumbnails and webp twins are not listed', ! isset( $orphans[ "$dir/idle.jpg" ] ) && ! isset( $orphans[ "$dir/idle-150x150.jpg" ] ) && ! isset( $orphans[ "$dir/idle.jpg.webp" ] ) );
$check( 'orphan: .htaccess cannot be deleted', 'server:' === $orphans[ "$dir/shell/.htaccess" ]['where'] && $throws( function () use ( $dir ) { iluhin_unused_do( 'trash', 'f' . md5( "$dir/shell/.htaccess" ) ); } ) && file_exists( "$up/$dir/shell/.htaccess" ) );
$rules = is_file( "$up/.htaccess" ) ? file_get_contents( "$up/.htaccess" ) : null;
$block = "\n# BEGIN ILUHIN CARE\nRequire all denied\n# END ILUHIN CARE\n";
$shown = function ( $text ) use ( $up ) {
	file_put_contents( "$up/.htaccess", $text );
	return in_array( '.htaccess', array_column( iluhin_unused_scan()['lists']['orphans'], 'path' ), true );
};
$check( 'orphan: our own .htaccess is not listed, one with foreign rules is', ! $shown( $block ) && $shown( $block . "AddType application/x-httpd-php .jpg\n" ) );
null === $rules ? unlink( "$up/.htaccess" ) : file_put_contents( "$up/.htaccess", $rules );
$check( 'service folder is skipped and named', ! isset( $orphans['iuf-service/data.json'] ) && in_array( 'iuf-service', $scan['skipped'], true ) );

// a table that cannot be read must stop the search
global $wpdb;
$comments       = $wpdb->comments;
$wpdb->comments = 'iuf_no_such_table';
$wpdb->suppress_errors( true );
try {
	iluhin_unused_scan();
	$stopped = false;
} catch ( RuntimeException $e ) {
	$stopped = true;
}
$wpdb->comments = $comments;
$wpdb->suppress_errors( false );
$check( 'a database error gives no list', $stopped );

update_post_meta( $a['moved'], '_wp_attached_file', "$dir/moved.jpg" ); // or WordPress would leave its files behind
// the trash
$key_of = function ( $path ) {
	foreach ( iluhin_unused_trash_list() as $key => $entry ) {
		if ( $entry['path'] === $path ) {
			return $key;
		}
	}
	return '';
};
$before = count( iluhin_unused_trash_keys() );
iluhin_unused_trash( $unused[ $a['idle'] ] );
$key = $key_of( "$dir/idle.jpg" );
$check( 'trash: file, thumbnail and webp twin are gone', ! file_exists( "$up/$dir/idle.jpg" ) && ! file_exists( "$up/$dir/idle-150x150.jpg" ) && ! file_exists( "$up/$dir/idle.jpg.webp" ) );
$check( 'trash: the record is hidden', 'trash' === get_post( $a['idle'] )->post_status );
$names = glob( "$up/iluhin-trash/$key/*" );
$check( 'trash: nothing keeps its name', 4 === count( $names ) && ! preg_grep( '/(?<!\.bin)$/', $names ) );
$again = iluhin_unused_scan();
$check( 'trash: not in the lists', ! in_array( $a['idle'], array_column( $again['lists']['unused'], 'id' ), true ) && ! in_array( 'iluhin-trash', $again['skipped'], true ) );
$put( "$dir/idle.jpg" );
$check( 'restore: never overwrites a new file', $throws( function () use ( $key ) { iluhin_unused_restore( $key ); } ) && 100 === filesize( "$up/$dir/idle.jpg" ) );
unlink( "$up/$dir/idle.jpg" );
iluhin_unused_restore( $key );
$check( 'restore: files and record are back', file_exists( "$up/$dir/idle.jpg" ) && file_exists( "$up/$dir/idle-150x150.jpg" ) && 'inherit' === get_post( $a['idle'] )->post_status && ! iluhin_unused_entry( $key ) );

iluhin_unused_trash( $unused[ $a['idle'] ] );
$key = $key_of( "$dir/idle.jpg" );
$put( "$dir/idle.jpg" );
iluhin_unused_purge( $key );
$check( 'purge: the record is gone, a new file of the same name stays', ! get_post( $a['idle'] ) && file_exists( "$up/$dir/idle.jpg" ) && ! is_dir( "$up/iluhin-trash/$key" ) );
unlink( "$up/$dir/idle.jpg" );

// an interrupted restore, and other code that empties the WordPress trash
$partly = $media( 'partly' );
$row    = array( 'id' => $partly, 'path' => "$dir/partly.jpg" );
iluhin_unused_trash( $row );
$key = $key_of( "$dir/partly.jpg" );
$check( 'trash: nobody else can delete the record', ! wp_delete_attachment( $partly, true ) && get_post( $partly ) );
rename( "$up/iluhin-trash/$key/0.bin", "$up/$dir/partly.jpg" );
$check( 'restore: a half restored file is not an orphan', ! in_array( "$dir/partly.jpg", array_column( iluhin_unused_scan()['lists']['orphans'], 'path' ), true ) );
iluhin_unused_restore( $key );
$check( 'restore: goes on after an interruption', file_exists( "$up/$dir/partly-150x150.jpg" ) && 'inherit' === get_post( $partly )->post_status && ! get_post_meta( $partly, ILUHIN_UNUSED_META, true ) );
$put( "$dir/partly.webp" );
$put( "$dir/lonely.webp" );
$paths = array_column( iluhin_unused_scan()['lists']['orphans'], 'path' );
$check( 'orphan: webp next to a known picture is not listed, a lonely one is', ! in_array( "$dir/partly.webp", $paths, true ) && in_array( "$dir/lonely.webp", $paths, true ) );
unlink( "$up/$dir/partly.webp" );
unlink( "$up/$dir/lonely.webp" );
$shared = wp_insert_attachment( array( 'post_title' => 'shared', 'post_mime_type' => 'image/jpeg' ), "$dir/partly-150x150.jpg" );
$check( 'trash: a copy that is the main file of another record is refused', $throws( function () use ( $row ) { iluhin_unused_trash( $row ); } ) && file_exists( "$up/$dir/partly.jpg" ) && ! get_post_meta( $partly, ILUHIN_UNUSED_META, true ) );
delete_post_meta( $shared, '_wp_attached_file' );
wp_delete_attachment( $shared, true );

$check( 'trash: a path outside uploads is refused', $throws( function () { iluhin_unused_trash( array( 'path' => '../../wp-config.php' ) ); } ) );
$check( 'trash: a library file is refused as an orphan', $throws( function () use ( $dir ) { iluhin_unused_trash( array( 'path' => "$dir/linked.jpg" ) ); } ) && file_exists( "$up/$dir/linked.jpg" ) );
$check( 'trash: keys cannot leave the folder', null === iluhin_unused_entry( '../iluhin-trash' ) );

touch( "$up/$dir/orphan.txt", time() - DAY_IN_SECONDS );
$check( 'delete all: a new file with an old date is fresh', ! iluhin_unused_in_bulk( $orphans[ "$dir/orphan.txt" ] ) );
$mine = array_filter( iluhin_unused_scan()['lists']['orphans'], function ( $row ) use ( $dir ) { return 0 === strpos( $row['path'], $dir ); } );
list( $after, $note ) = iluhin_unused_trash_rows( array( 'lists' => array( 'orphans' => $mine ) ), 'orphans', function ( $row ) { return iluhin_unused_in_bulk( $row, time() + 2 * HOUR_IN_SECONDS ); } );
$left = array_column( $after['lists']['orphans'], 'path' );
sort( $left );
$check( 'delete all: takes unused files only', $note[0] && ! file_exists( "$up/$dir/orphan.txt" ) && ! file_exists( "$up/$dir/shell/index.php" ) );
$check( 'delete all: used and .htaccess stay', array( "$dir/shell/.htaccess", "$dir/used (1).txt" ) === $left );
$back = iluhin_unused_restore_keys( array( $key_of( "$dir/orphan.txt" ) ) );
$check( 'restore: orphan is back', $back[0] && file_exists( "$up/$dir/orphan.txt" ) );

$days = get_option( ILUHIN_UNUSED_DAYS );
$key  = $key_of( "$dir/shell/index.php" );
$file = "$up/iluhin-trash/$key/entry.bin";
file_put_contents( $file, base64_encode( serialize( array_merge( iluhin_unused_entry( $key ), array( 'time' => time() - 8 * DAY_IN_SECONDS ) ) ) ) );
update_option( ILUHIN_UNUSED_DAYS, 0 );
iluhin_unused_purge_old();
$kept = file_exists( $file );
update_option( ILUHIN_UNUSED_DAYS, 7 );
iluhin_unused_purge_old();
$check( 'cleaning: "never" keeps, the term deletes', $kept && ! file_exists( $file ) );
$check( 'cleaning: is scheduled', false !== has_action( ILUHIN_UNUSED_CRON, 'iluhin_unused_purge_old' ) );
$check( 'the trash is as it was', count( iluhin_unused_trash_keys() ) === $before );
false === $days ? delete_option( ILUHIN_UNUSED_DAYS ) : update_option( ILUHIN_UNUSED_DAYS, $days );
$put( "$dir/shell/index.php" ); // for the clean-up below

// smaller copies of pictures
require_once ABSPATH . 'wp-admin/includes/image.php';
$sizes = get_option( ILUHIN_UNUSED_SIZES );
update_option( ILUHIN_UNUSED_SIZES, array( 'medium', '1536x1536' ) );
$png   = "$up/$dir/big.png";
imagepng( imagecreatetruecolor( 2000, 1000 ), $png );
$trash[] = $big = wp_insert_attachment( array( 'post_title' => 'big', 'post_mime_type' => 'image/png' ), $png );
$made    = wp_generate_attachment_metadata( $big, $png )['sizes'];
wp_update_attachment_metadata( $big, array( 'file' => "$dir/big.png", 'sizes' => $made ) );
$check( 'sizes: forbidden are not made, the rest are', ! isset( $made['medium'] ) && ! isset( $made['1536x1536'] ) && isset( $made['thumbnail'], $made['large'] ) );
$check( 'sizes: the screen lists forbidden ones too', isset( iluhin_unused_all_sizes()['medium'] ) && ! in_array( 'medium', get_intermediate_image_sizes(), true ) );

// copies that already exist: medium is forbidden above, "retro" is registered by nobody
$photo = $media( 'photo' );
$put( "$dir/photo-78x56.jpg" );
$put( "$dir/photo-78x56.jpg.webp" );
$put( "$dir/photo-600x400.jpg" );
$put( "$dir/lost-12x12.jpg" );
$full = array(
	'file'  => "$dir/photo.jpg",
	'sizes' => array(
		'thumbnail'    => array( 'file' => 'photo-150x150.jpg' ),
		'retro'        => array( 'file' => 'photo-78x56.jpg' ),
		'medium_large' => array( 'file' => 'photo-600x400.jpg' ),
		'retro-wide'   => array( 'file' => 'photo-600x400.jpg' ),
	),
);
wp_update_attachment_metadata( $photo, $full );
$named = $media( 'named' );
$put( "$dir/named-78x56.jpg" );
wp_update_attachment_metadata( $named, array( 'file' => "$dir/named.jpg", 'sizes' => array( 'retro' => array( 'file' => 'named-78x56.jpg' ) ) ) );
$make( "<img src=\"/wp-content/uploads/$dir/named-78x56.jpg\">" );
$later  = time() + 2 * HOUR_IN_SECONDS;
$fresh  = iluhin_unused_groups( iluhin_unused_scan()['previews'] );
$check( 'copies: the ones younger than an hour stay', 0 === $fresh['retro']['count'] && 3 === $fresh['retro']['used'] );
$result = iluhin_unused_scan( $later );
$groups = iluhin_unused_groups( $result['previews'] );
$check( 'copies: grouped by size, the named one stays', 2 === $groups['retro']['count'] && 1 === $groups['retro']['used'] && array( '78x56' ) === $groups['retro']['dims'] );
$extra = iluhin_unused_extra_sizes( array_keys( $groups ) );
$check( 'copies: extra are old ones, not needed or made ones', in_array( 'retro', $extra, true ) && ! in_array( 'thumbnail', $extra, true ) && ! in_array( 'medium_large', $extra, true ) );
$check( 'copies: a forbidden size the site needs is not extra', 'needed' === iluhin_unused_size_state( 'medium', iluhin_unused_needed_sizes() ) && 'off' === iluhin_unused_size_state( '1536x1536', iluhin_unused_needed_sizes() ) );
$mine = array_filter( $result['previews'], function ( $item ) use ( $photo, $named ) { return in_array( $item['id'], array( $photo, $named ), true ); } );
$had  = iluhin_unused_trash_keys();
list( $after, $note ) = iluhin_unused_trash_previews( array( 'lists' => array( 'orphans' => array() ), 'previews' => $mine ), array( 'retro', 'retro-wide' ) );
$left = wp_get_attachment_metadata( $photo, true )['sizes'];
$check( 'copies: files are in the trash, the record forgets them', $note[0] && ! file_exists( "$up/$dir/photo-78x56.jpg" ) && ! file_exists( "$up/$dir/photo-78x56.jpg.webp" ) && array( 'thumbnail', 'medium_large' ) === array_keys( $left ) );
$check( 'copies: a file shared with a kept size stays', file_exists( "$up/$dir/photo-600x400.jpg" ) );
$check( 'copies: a named copy and its record stay', file_exists( "$up/$dir/named-78x56.jpg" ) && isset( wp_get_attachment_metadata( $named, true )['sizes']['retro'] ) );
$check( 'copies: the picture itself stays in the library', 'inherit' === get_post( $photo )->post_status && file_exists( "$up/$dir/photo.jpg" ) );
$note = iluhin_unused_restore_keys( array_diff( iluhin_unused_trash_keys(), $had ) );
$back = wp_get_attachment_metadata( $photo, true )['sizes'];
$check( 'copies: restore brings files and lines back', $note[0] && file_exists( "$up/$dir/photo-78x56.jpg.webp" ) && $back == $full['sizes'] );

// old copies no record lists: a link to the original is not a link to them
foreach ( array( 'old-940x473.jpg', 'old-598x694.jpg', 'old-598x694.jpg.webp' ) as $name ) {
	$put( "$dir/$name" );
}
$make( "<img src=\"/wp-content/uploads/$dir/old.jpg\"><img src=\"/wp-content/uploads/$dir/old-598x694.jpg\">" );
$rows = array_column( iluhin_unused_scan()['lists']['orphans'], 'where', 'path' );
$check( 'orphan: a copy is free when only the original is linked', '' === ( $rows[ "$dir/old-940x473.jpg" ] ?? null ) );
$check( 'orphan: a linked copy and its webp twin have a place', ! empty( $rows[ "$dir/old-598x694.jpg" ] ) && ! empty( $rows[ "$dir/old-598x694.jpg.webp" ] ) );
array_map( 'unlink', glob( "$up/$dir/old-*" ) );

// two sizes with one file, deleted one after another and restored in the wrong order
$one = function ( $name ) use ( $photo, $later ) {
	$had  = iluhin_unused_trash_keys();
	$mine = array_filter( iluhin_unused_scan( $later )['previews'], function ( $item ) use ( $photo ) { return $item['id'] === $photo; } );
	iluhin_unused_trash_previews( array( 'lists' => array( 'orphans' => array() ), 'previews' => $mine ), array( $name ) );
	return current( array_diff( iluhin_unused_trash_keys(), $had ) );
};
$has   = function ( $name ) use ( $photo ) { return isset( wp_get_attachment_metadata( $photo, true )['sizes'][ $name ] ); };
$first = $one( 'medium_large' );
$check( 'copies: the first of two sizes leaves the shared file', $first && file_exists( "$up/$dir/photo-600x400.jpg" ) && ! $has( 'medium_large' ) );
$next = $one( 'retro-wide' );
$check( 'copies: the last one takes it', $next && ! file_exists( "$up/$dir/photo-600x400.jpg" ) );
$check( 'copies: a size without its file is not restored', $throws( function () use ( $first ) { iluhin_unused_restore( $first ); } ) && ! $has( 'medium_large' ) && iluhin_unused_entry( $first ) );
iluhin_unused_restore( $next );
iluhin_unused_restore( $first );
$check( 'copies: both come back in the right order', $has( 'medium_large' ) && $has( 'retro-wide' ) && ! iluhin_unused_entry( $first ) );

// a copy another record lists, and one WordPress keeps to restore the original
$used_of = function () use ( $photo, $later ) {
	return array_column( array_filter( iluhin_unused_scan( $later )['previews'], function ( $item ) use ( $photo ) { return $item['id'] === $photo; } ), 'used', 'name' );
};
$rival = $media( 'rival' );
wp_update_attachment_metadata( $rival, array( 'file' => "$dir/rival.jpg", 'sizes' => array( 'thumbnail' => array( 'file' => 'photo-150x150.jpg' ) ) ) );
update_post_meta( $photo, '_wp_attachment_backup_sizes', array( 'retro-orig' => array( 'file' => 'photo-78x56.jpg' ) ) );
$state = $used_of();
$check( 'copies: shared with another record or kept as a backup stay', $state['thumbnail'] && $state['retro'] && ! $state['retro-wide'] );
delete_post_meta( $photo, '_wp_attachment_backup_sizes' );
wp_update_attachment_metadata( $rival, array( 'file' => "$dir/rival.jpg" ) );
$check( 'path: address of a resizing script', in_array( '2024/05/a-300x200.jpg', $files( '/r.php?src=/uploads/2024/05/a-300x200.jpg&w=300' ), true ) );
$fresh = array( 'path' => "$dir/lost-12x12.jpg", 'size' => 1, 'where' => '' );
$check( 'copies: a file without a record is a separate group', isset( $groups[ ILUHIN_UNUSED_LOST ] ) && $fresh['path'] === current( array_filter( $result['previews'], function ( $item ) use ( $fresh ) { return in_array( $fresh['path'], $item['files'], true ); } ) )['files'][0] );
unlink( "$up/$dir/lost-12x12.jpg" );
unlink( "$up/$dir/named-150x150.jpg" ); // no record lists these two any more
unlink( "$up/$dir/rival-150x150.jpg" );
unlink( "$up/$dir/photo-78x56.jpg.webp" );
false === $sizes ? delete_option( ILUHIN_UNUSED_SIZES ) : update_option( ILUHIN_UNUSED_SIZES, $sizes );

foreach ( $trash as $id ) {
	wp_delete_post( $id, true );
}
delete_option( 'iuf_test' );
foreach ( array( "$dir/orphan.txt", "$dir/used (1).txt", 'iuf-service/data.json' ) as $path ) {
	unlink( "$up/$path" );
}
foreach ( array( 'shell/index.php', 'shell/.htaccess', 'stub/index.php' ) as $path ) {
	unlink( "$up/$dir/$path" );
}
rmdir( "$up/$dir/shell" );
rmdir( "$up/$dir/stub" );
rmdir( "$up/iuf-service" );

echo $fails ? "\n$fails failed\n" : "\nall passed\n";
