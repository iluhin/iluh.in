<?php
/**
 * Self-check. Run inside a local WordPress (e.g. Playground) with the module on: open
 * /wp-content/plugins/iluhin-tools/modules/care/tests/selfcheck.php. Left out of the ZIP, never run it on a live site.
 *
 * @package IluhinTools
 */

define( 'WP_ADMIN', true );
require dirname( __DIR__, 6 ) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/template.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
header( 'Content-Type: text/plain; charset=utf-8' );

$fails = 0;
$check = function ( $name, $ok ) use ( &$fails ) {
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fails += $ok ? 0 : 1;
};
global $wpdb;
$check( 'module: one version in the header and in the code', ICR_MODULE === iluhin_tools_module_version( dirname( __DIR__ ) . '/care.php' ) );
$wpdb->query( 'DELETE FROM ' . icr_table() . " WHERE ip LIKE '203.0.114.%'" ); // left by a run that was cut
$saved = get_option( ICR_OPTION );
$set   = function ( array $values ) {
	update_option( ICR_OPTION, $values + icr_column( icr_fields(), 'default' ) );
};

// the visitor's address
$check( 'ip: direct visitor, forged header ignored', '8.8.8.8' === icr_ip( array( 'REMOTE_ADDR' => '8.8.8.8', 'HTTP_X_FORWARDED_FOR' => '1.1.1.1' ) ) );
$check( 'ip: behind own nginx, the last public address wins', '8.8.4.4' === icr_ip( array( 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => '1.1.1.1, 8.8.4.4, 10.0.0.2' ) ) );
$check( 'ip: proxy on the server address', '8.8.4.4' === icr_ip( array( 'REMOTE_ADDR' => '9.9.9.9', 'SERVER_ADDR' => '9.9.9.9', 'HTTP_X_REAL_IP' => '8.8.4.4' ) ) );
$check( 'ip: one IPv6 network is one visitor', icr_ip( array( 'REMOTE_ADDR' => '2a00:1:2:3::1' ) ) === icr_ip( array( 'REMOTE_ADDR' => '2a00:1:2:3:ffff::9' ) ) );
$check( 'ip: two headers that disagree are not believed', '127.0.0.1' === icr_ip( array( 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => '1.1.1.1', 'HTTP_X_REAL_IP' => '8.8.4.4' ) ) );
$check( 'ip: garbage', '' === icr_ip( array( 'REMOTE_ADDR' => '<b>' ) ) );
$check( 'ip list: exact, mask, no accidental prefix', icr_ip_in( '10.1.2.3', "8.8.8.8\n10.1.*" ) && icr_ip_in( '8.8.8.8', '8.8.8.8' ) && ! icr_ip_in( '8.8.8.80', '8.8.8.8' ) );
$check( 'ip list: a bare star is refused', "1.2.3.4\n10.*" === icr_clean( array( 'type' => 'ips' ), "* 1.2.3.4, 10.*\nabc" ) );

// pauses
$check( 'pause: five in a row', 1000 + 900 === icr_pause_end( array( 1000, 990, 980, 970, 960 ), 5, 900, 1100 ) );
$check( 'pause: it ends', 0 === icr_pause_end( array( 1000, 990, 980, 970, 960 ), 5, 900, 1900 ) );
$check( 'pause: four are not enough, slow ones neither', 0 === icr_pause_end( array( 1000, 990, 980, 970 ), 5, 900, 1001 ) && 0 === icr_pause_end( array( 5000, 4000, 3000, 2000, 1000 ), 5, 900, 5001 ) );
$check( 'pause: a day for a stubborn one', 50000 + DAY_IN_SECONDS === icr_pause_end( range( 50000, 31000, -1000 ), 5, 900, 60000 ) );

// the limit through WordPress itself
$ip                     = '203.0.114.7';
$_SERVER['REMOTE_ADDR'] = $ip;
$pass                   = wp_generate_password();
$login                  = 'icr-test-' . wp_rand();
$user_id                = wp_insert_user( array( 'user_login' => $login, 'user_pass' => $pass, 'user_email' => $login . '@example.com' ) );
$set( array( 'login_limit' => true, 'login_errors' => true ) );
$a = wp_authenticate( $login, 'wrong' );
$b = wp_authenticate( 'nobody-' . wp_rand(), 'wrong' );
$check( 'sign-in: the same error for a wrong name and a wrong password', 'icr_wrong' === $a->get_error_code() && $a->get_error_message() === $b->get_error_message() );
$check( 'sign-in: the right password still works', wp_authenticate( $login, $pass ) instanceof WP_User );
wp_authenticate( str_repeat( 'я😀', 60 ) . "\xff'\"", 'wrong' );
wp_authenticate( $login, 'wrong' );
wp_authenticate( $login, 'wrong' );
$count = function () use ( $wpdb, $ip ) {
	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . icr_table() . " WHERE ip = %s AND type = 'fail'", $ip ) );
};
$check( 'sign-in: every failure is counted, an odd name too', 5 === $count() );
$c = wp_authenticate( $login, $pass );
$check( 'sign-in: the sixth try waits even with the right password', is_wp_error( $c ) && 'icr_wait' === $c->get_error_code() );
$check( 'sign-in: waiting tries are not counted', 5 === $count() );
$check( 'sign-in: the waiting list shows the address', isset( icr_paused_list()[ $ip ] ) );
$_SERVER['PHP_AUTH_USER'] = $login;
$check( 'sign-in: application passwords wait too', ! apply_filters( 'wp_is_application_passwords_available', true ) );
unset( $_SERVER['PHP_AUTH_USER'] );
$_SERVER['REMOTE_ADDR'] = '203.0.114.8';
$check( 'sign-in: another address is free', wp_authenticate( $login, $pass ) instanceof WP_User );
$_SERVER['REMOTE_ADDR'] = $ip;
$set( array( 'login_limit' => true, 'allow' => $ip ) );
$check( 'sign-in: an allowed address never waits', wp_authenticate( $login, $pass ) instanceof WP_User );
$set( array( 'login_limit' => true, 'deny' => '203.0.*' ) );
$check( 'sign-in: a closed address never enters', is_wp_error( wp_authenticate( $login, $pass ) ) );
$set( array() );
$check( 'sign-in: switched off, nobody waits', wp_authenticate( $login, $pass ) instanceof WP_User );

// new administrators
require_once ABSPATH . 'wp-admin/includes/user.php';
( new WP_User( $user_id ) )->set_role( 'administrator' );
$check( 'admin: a new administrator is in the journal', (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . icr_table() . " WHERE type = 'admin' AND user = %s", $login ) ) );
wp_delete_user( $user_id );

// settings
$set( array( 'tries' => 7, 'xmlrpc' => true, 'login_errors' => true ) );
$out = icr_sanitize( array( '_page' => 'login', 'tries' => '999', 'pause' => 'x', 'login_hide' => '1', 'login_slug' => 'wp-admin' ) );
$check( 'settings: another page keeps its values', true === $out['xmlrpc'] );
$check( 'settings: an unticked switch goes off', false === $out['login_errors'] );
$check( 'settings: numbers stay within limits', 50 === $out['tries'] && 15 === $out['pause'] );
$check( 'settings: a busy address does not hide the sign-in', false === $out['login_hide'] && '' === $out['login_slug'] );
$check( 'settings: a thrown away value is told about', icr_lost( 'ips', '1.2.3.4 10.0.0.0/8', '1.2.3.4' ) && ! icr_lost( 'ips', " 1.2.3.4,\n10.* ", "1.2.3.4\n10.*" ) && icr_lost( 'email', 'a@', '' ) && ! icr_lost( 'slug', ' ', '' ) );
$check( 'settings: saving twice changes nothing', icr_sanitize( $out ) === $out );
$check( 'settings: slugs', 'my-door-1' === icr_clean_slug( ' /My-Door-1/ ' ) && '' === icr_clean_slug( 'дверь' ) && '' === icr_clean_slug( 'abc' ) && '' === icr_clean_slug( 'a/b-c-d-e' ) );

// the private address
$check( 'door: opened by path and by query', icr_door_opened( '/my-door/', 'https://x.ru', 'my-door' ) && icr_door_opened( '/blog/my-door?x=1', 'https://x.ru/blog', 'my-door' ) && icr_door_opened( '/?my-door', 'https://x.ru', 'my-door' ) );
$check( 'door: not by anything else', ! icr_door_opened( '/my-door-2/', 'https://x.ru', 'my-door' ) && ! icr_door_opened( '/a/my-door/', 'https://x.ru', 'my-door' ) && ! icr_door_opened( '/?x=my-door', 'https://x.ru', 'my-door' ) );
$check( 'door: letters and post passwords pass, the form does not', icr_door_free( 'rp' ) && icr_door_free( 'postpass' ) && ! icr_door_free( 'login' ) && ! icr_door_free( '' ) && ! icr_door_free( 'lostpassword' ) );

// the uploads rule
$answer = function ( $code, $body ) {
	return array( 'response' => array( 'code' => $code ), 'body' => $body );
};
$check( 'uploads: verdicts', 'ok' === icr_uploads_verdict( $answer( 200, 'icr-text' ), $answer( 403, '' ) )
	&& 'open' === icr_uploads_verdict( $answer( 200, 'icr-text' ), $answer( 200, 'icr-ran' ) )
	&& 'broken' === icr_uploads_verdict( $answer( 500, '' ), $answer( 500, '' ) )
	&& 'broken' === icr_uploads_verdict( $answer( 500, '' ), new WP_Error( 'x' ) )
	&& 'unknown' === icr_uploads_verdict( new WP_Error( 'x' ), $answer( 403, '' ) ) );
$file = get_temp_dir() . 'icr-ht-' . wp_rand();
file_put_contents( $file, "Options -Indexes\n# BEGIN ILUHIN CARE\nx\n# END ILUHIN CARE\n" );
icr_uploads_erase( $file );
$check( 'uploads: other rules of the file stay', "Options -Indexes\n" === file_get_contents( $file ) );
unlink( $file );
$no_dir = function ( $dirs ) {
	return array( 'basedir' => get_temp_dir() . 'icr-new-uploads' ) + $dirs;
};
$state = get_option( 'icr_uploads' );
add_filter( 'upload_dir', $no_dir );
wp_upload_dir( null, false, true );
icr_uploads_apply( true );
$check( 'uploads: the rule is written on a site without the folder', is_file( get_temp_dir() . 'icr-new-uploads/.htaccess' ) && 'readonly' !== get_option( 'icr_uploads' ) );
icr_uploads_apply( false );
$check( 'uploads: switching off takes the rule away', ! is_file( get_temp_dir() . 'icr-new-uploads/.htaccess' ) );
rmdir( get_temp_dir() . 'icr-new-uploads' );
remove_filter( 'upload_dir', $no_dir );
wp_upload_dir( null, false, true );
if ( false !== $state ) {
	update_option( 'icr_uploads', $state, false );
}
$check( 'uploads: names', icr_runs( 'a/b.php' ) && icr_runs( 'b.PHP7' ) && icr_runs( 'b.php.jpg' ) && icr_runs( 'b.phtml' ) && ! icr_runs( 'site.pl.jpg' ) && ! icr_runs( 'php.jpg' ) );

// traits of web shells
$shell = '<?php error_reporting(0); $f=$_GET["f"]; if($_GET["a"]=="del") @unlink($f); $h=fopen($f,"wb"); fwrite($h, base64_decode($_GET["c"]));';
$check( 'signs: a tidy file manager', '' !== icr_sign( $shell ) );
$check( 'signs: commands from a request', '' !== icr_sign( '<?php @eval(stripslashes($_POST["x"]));' ) && '' !== icr_sign( '<?php system ( $_REQUEST["c"] );' ) && '' !== icr_sign( '<?php $_GET["f"]($_GET["x"]);' ) );
$check( 'signs: packed code', '' !== icr_sign( '<?php eval(gzinflate(base64_decode("x")));' ) );
$check( 'signs: ordinary plugin code', '' === icr_sign( '<?php defined("ABSPATH") || exit; $x = $_POST["a"]; file_put_contents($f, $x); unlink($f); $this->exec($_GET["a"]);' ) );

$own = '';
foreach ( array_merge( glob( dirname( __DIR__ ) . '/*.php' ), glob( dirname( __DIR__ ) . '/inc/*.php' ) ) as $path ) {
	$own .= '' === icr_sign( file_get_contents( $path ) ) ? '' : basename( $path ) . ' ';
}
$check( "signs: the plugin does not accuse itself $own", '' === $own );

// the search on a small site
$root = get_temp_dir() . 'icr-site-' . wp_rand() . '/';
$put  = function ( $path, $text ) use ( $root ) {
	wp_mkdir_p( dirname( $root . $path ) );
	file_put_contents( $root . $path, $text );
};
$put( 'index.php', '<?php // wp' );
$put( 'wp-config.php', '<?php // config' );
$put( 'wp-admin/a.php', '<?php // a' );
$put( 'wp-includes/b.php', '<?php // b' );
$put( 'wp-includes/old.js', 'old' );
$put( 'wp-content/plugins/p/p.php', '<?php // p' );
$put( 'wp-content/uploads/index.php', '<?php // Silence is golden.' );
$put( 'wp-content/uploads/ff/.htaccess', "<Files *>\n  SetHandler none\n  php_flag engine off\n</Files>" );
$put( 'wp-content/languages/ru.l10n.php', "<?php\nreturn ['a'=>1];" );
$put( 'blog/wp-load.php', '<?php // another site' );
$put( 'blog/wp-includes/version.php', '<?php // another site' );
$put( 'blog/x.php', $shell );
$put( 'wp-content/wflogs/ips.php', "<?php exit('Access denied'); __halt_compiler(); ?>\n" );
$put( 'readme.html', 'wp' );
$put( "\xCF\xF0.txt", 'an old name in cp1251' );
$sums = array();
foreach ( array( 'index.php', 'readme.html', 'wp-admin/a.php', 'wp-includes/b.php' ) as $path ) {
	$sums[ $path ] = md5_file( $root . $path );
}
$scan = function ( $known, $sums ) use ( $root ) {
	$result = icr_scan_files( $root, 'wp-content', 'wp-content/uploads', $sums, $known );
	return array( array_column( $result['found'], 'kind', 'path' ), $result['known'], $result['found'] );
};
list( $found, $known ) = $scan( null, $sums );
$check( 'scan: a clean site is silent at once and the next day', array() === $found && array() === $scan( $known, $sums )[0] );
$put( 'wp-admin/a.php', '<?php // a, changed' );
$put( 'wp-includes/confighelper.php', '<?php echo 1;' );
$put( 'wp-content/confighelper.php', '<?php echo 1;' );
$put( 'wp-content/uploads/2025/04/h.php', '<?php echo 1;' );
$put( 'wp-content/uploads/.htaccess', 'AddHandler application/x-httpd-php .jpg' );
$put( 'wp-content/plugins/p/p.php', '<?php // p2' );
$put( 'wp-content/plugins/p/new.php', '<?php // n' );
$put( 'wp-content/themes/t/s.php', $shell );
$put( 'cgi-bin/c.php', '<?php echo 1;' );
$put( 'note.txt', 'hacked' );
$listen = '<?php $a=$_POST["a"];$a($_POST["b"]);';
$put( 'wp-content/uploads/.git/x.php', '<?php echo 1;' );
$put( 'wp-content/plugins/p/node_modules/x.php', $listen );
$put( 'wp-content/plugins/p/.htaccess', 'AddType application/x-httpd-php .gif' );
$put( 'wp-content/cache/page.php', '<?php $html = 1;' );
$put( 'wp-content/cache/x.php', $listen );
$put( 'wp-content/languages/evil2.l10n.php', '<?php return [($f=$_POST["a"])($_POST["b"])];' );
$put( 'cgi-bin/wp-load.php', '<?php echo 1;' );
$put( 'shop/wp-load.php', '<?php // one more site' );
$put( 'shop/wp-includes/version.php', '<?php // one more site' );
$put( 'wp-includes/.user.ini', 'auto_prepend_file=x.jpg' );
$expect = array(
	'wp-content/uploads/.git/x.php'           => 'place',
	'wp-content/plugins/p/node_modules/x.php' => 'new',
	'wp-content/plugins/p/.htaccess'          => 'conf',
	'wp-content/cache/x.php'                  => 'place',
	'wp-content/languages/evil2.l10n.php'     => 'place',
	'cgi-bin/wp-load.php'                     => 'place',
	'shop/'                                   => 'site',
	'wp-includes/.user.ini'                   => 'foreign',
	'wp-admin/a.php'                       => 'core',
	'wp-includes/confighelper.php'         => 'foreign',
	'wp-content/confighelper.php'          => 'place',
	'wp-content/uploads/2025/04/h.php'     => 'place',
	'wp-content/uploads/.htaccess'         => 'conf',
	'wp-content/plugins/p/p.php'           => 'changed',
	'wp-content/plugins/p/new.php'         => 'new',
	'wp-content/themes/t/s.php'            => 'sign',
	'cgi-bin/c.php'                        => 'place',
	'note.txt'                             => 'new',
);
list( $found, $known2, $rows ) = $scan( $known, $sums );
ksort( $found );
ksort( $expect );
$check( 'scan: every planted file and nothing else', $expect === $found );
if ( $expect !== $found ) {
	print_r( array( 'missed or other' => array_diff_assoc( $expect, $found ), 'extra' => array_diff_assoc( $found, $expect ) ) );
}
$check( 'scan: they do not become known by themselves', count( $found ) === count( $scan( $known2, $sums )[0] ) );
$silent = $scan( $known2, false )[0];
$check( 'scan: without checksums the core is not reported as new', ! isset( $silent['index.php'] ) && ! isset( $silent['readme.html'] ) && ! isset( $silent['wp-admin/a.php'] ) );
$check( 'scan: odd bytes and emoji of a name can be stored', 'a/%FF.php' === icr_key( "a/\xFF.php" ) && '%F0%9F%98%80.php' === icr_key( '😀.php' ) && 'папка/файл 1.php' === icr_key( 'папка/файл 1.php' ) );

// the first check without wordpress.org
$put( 'foo.php', '<?php // whose is it' );
$put( 'wp-old.php', '<?php // left by an old version' );
list( $found, $known4 ) = $scan( null, false );
$check( 'scan: a foreign program in the root is seen without checksums too', 'foreign' === ( $found['foo.php'] ?? '' ) && ! isset( $known4['foo.php'] ) );
list( $found, $known4 ) = $scan( $known4, $sums );
$check( 'scan: the core is compared later, its old leftovers are remembered then', ! isset( $found['wp-includes/old.js'] ) && isset( $known4['wp-includes/old.js'] ) && 'foreign' === ( $found['wp-old.php'] ?? '' ) );
$check( 'scan: what was accepted in the root survives a day without checksums', isset( $scan( array( 'wp-old.php' => 'x' ) + $known4, false )[1]['wp-old.php'] ) );
unlink( $root . 'foo.php' );
unlink( $root . 'wp-old.php' );

// "this one is mine"
$option = array( get_option( ICR_SCAN ), get_option( ICR_KNOWN ) );
update_option( ICR_KNOWN, $known2 );
update_option( ICR_SCAN, array( 'found' => $rows, 'total' => count( $rows ), 'alarm' => 8 ) );
icr_accept( array_map( 'icr_finding_id', $rows ) );
$known3 = get_option( ICR_KNOWN );
$check( 'accept: remembered files are silent', array() === $scan( $known3, $sums )[0] );
$put( 'wp-content/themes/t/s.php', $shell . ' // more' );
$check( 'accept: a remembered file is back when it changes', array( 'wp-content/themes/t/s.php' => 'sign' ) === $scan( $known3, $sums )[0] );
$put( 'wp-content/uploads/2025/04/h.php', '<?php echo 2;' );
$check( 'accept: a file that rewrites itself becomes a plain change', 'changed' === $scan( $known3, $sums )[0]['wp-content/uploads/2025/04/h.php'] );
$check( 'accept: it is worth one letter', icr_mail_id( array( 'kind' => 'changed', 'path' => 'a', 'md5' => '1' ) ) === icr_mail_id( array( 'kind' => 'changed', 'path' => 'a', 'md5' => '2' ) ) );
$learned = icr_learn( $root, 'wp-content/themes/t', array( 'wp-content/themes/t/s.php' => md5_file( $root . 'wp-content/themes/t/s.php' ) ) );
$check( 'update: an accepted odd file stays accepted', isset( $learned['wp-content/themes/t/s.php'] ) );
$check( 'update: an odd file nobody accepted is not learned', array() === icr_learn( $root, 'wp-content/themes/t', array() ) );
$learned = icr_learn( $root, 'wp-content/plugins/p', array( 'wp-content/plugins/p/gone.php' => 'x', 'wp-content/plugins/pp/a.php' => 'y' ) );
$check( 'update: a plugin is learned anew, its neighbour stays', ! isset( $learned['wp-content/plugins/p/gone.php'] ) && isset( $learned['wp-content/plugins/pp/a.php'], $learned['wp-content/plugins/p/new.php'] ) );

$place = array( 'local_destination' => WP_PLUGIN_DIR, 'destination_name' => 'iluhin-tools' );
update_option( ICR_KNOWN, array() );
icr_after_update( true, array( 'type' => 'plugin', 'action' => 'install' ), $place );
$check( 'update: a new plugin is not trusted by itself', array() === get_option( ICR_KNOWN ) );
icr_after_update( new WP_Error( 'x' ), array( 'plugin' => 'a/a.php' ), $place );
$check( 'update: a failed one is not learned', array() === get_option( ICR_KNOWN ) );
icr_after_update( true, array( 'plugin' => 'a/a.php' ), $place );
$check( 'update: a finished one is', isset( get_option( ICR_KNOWN )[ icr_from_root( WP_PLUGIN_DIR ) . '/iluhin-tools/iluhin-tools.php' ] ) );

$many = array();
for ( $i = 0; $i < 60; $i++ ) {
	$many[] = array( 'kind' => 'new', 'path' => "wp-content/plugins/p/$i.php", 'md5' => '' );
}
$check( 'letter: one plugin is one line', 'Новый файл: wp-content/plugins/p/ (файлов: 60)' === icr_letter_lines( $many ) );
update_option( ICR_SCAN, array( 'found' => $rows, 'total' => count( $rows ) + 200, 'alarm' => 100 + icr_alarms( $rows ) ) );
icr_accept( array_map( 'icr_finding_id', $rows ) );
$check( 'accept: what did not fit the screen is not forgotten', 200 === get_option( ICR_SCAN )['total'] && 100 === get_option( ICR_SCAN )['alarm'] );
$check( 'admins: found past get_users()', isset( icr_admins()[ 'user:' . get_userdata( 1 )->user_login ] ) );

require __DIR__ . '/selfcheck-seo.php';
require __DIR__ . '/selfcheck-check.php';

// leave the site as it was
false === $option[0] ? delete_option( ICR_SCAN ) : update_option( ICR_SCAN, $option[0] );
false === $option[1] ? delete_option( ICR_KNOWN ) : update_option( ICR_KNOWN, $option[1] );
update_option( ICR_OPTION, $saved );
$wpdb->query( 'DELETE FROM ' . icr_table() . " WHERE ip LIKE '203.0.114.%'" );
require_once ABSPATH . 'wp-admin/includes/file.php';
WP_Filesystem();
$GLOBALS['wp_filesystem']->delete( $root, true );

echo $fails ? "\n$fails FAILED\n" : "\nall ok\n";
