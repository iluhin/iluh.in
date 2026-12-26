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
foreach ( $trash as $id ) {
	wp_delete_post( $id, true );
}
delete_option( 'iuf_test' );
foreach ( array( "$dir/orphan.txt", "$dir/used (1).txt", "$dir/idle.jpg.webp", 'iuf-service/data.json' ) as $path ) {
	unlink( "$up/$path" );
}
foreach ( array( 'shell/index.php', 'shell/.htaccess', 'stub/index.php' ) as $path ) {
	unlink( "$up/$dir/$path" );
}
rmdir( "$up/$dir/shell" );
rmdir( "$up/$dir/stub" );
rmdir( "$up/iuf-service" );

echo $fails ? "\n$fails failed\n" : "\nall passed\n";
