<?php
/**
 * The second half of the self-check: the tab "Проверка", passwords and the trace of the code. Runs from selfcheck.php.
 *
 * @package IluhinTools
 */

defined( 'ABSPATH' ) || exit;

// the trace: what is dangerous
$places = function ( $code ) {
	return implode( ',', array_column( ICR_Trace::look( '<?php ' . $code ), 1 ) );
};
$bad = array(
	'sql'    => array( '$wpdb->query( "DELETE FROM a WHERE id=" . $_GET["id"] );', '$id = $_GET["id"]; $wpdb->get_var( "SELECT a FROM b WHERE id = $id" );', '$q = "SELECT 1"; $q .= " WHERE a=" . sanitize_text_field( $_POST["a"] ); $this->wpdb->get_results( $q );', '$wpdb->prepare( "SELECT %d ORDER BY {$_GET["o"]}", 1 );', 'add_action( "init", function () { global $wpdb; $wpdb->query( "x" . $_REQUEST["a"] ); } );' ),
	'run'    => array( '$c = trim( $_POST["c"] ); shell_exec( "ls " . $c );', '\system( $_COOKIE["a"] );' ),
	'file'   => array( 'include $_GET["page"] . ".php";', 'if ( $a ) { require( "x/" . $_GET["p"] ); }', '$f = $_GET["f"]; include "$dir/$f";', '$f = $_GET["f"]; readfile( "{$dir}/$f" );', '$f = isset( $_GET["f"] ) ? $_GET["f"] : "a"; readfile( DIR . sanitize_text_field( $f ) );' ),
	'fetch'  => array( 'wp_remote_get( esc_url_raw( $_GET["url"] ) );' ),
	'go'     => array( 'wp_redirect( $_GET["to"] );', 'header( "Location: " . $_REQUEST["to"] );', 'header( "Location: {$_GET["to"]}" );' ),
	'object' => array( '$x = unserialize( base64_decode( $_COOKIE["x"] ) );' ),
	'echo'   => array( 'echo "<b>" . $_GET["a"];', '?><i><?= $_GET["a"] ?></i>', 'echo $_GET["a"] ?? "";', 'if ( ! current_user_can( "manage_options" ) ) { die; } echo $_GET["a"];', '$x = $_GET["a"]; echo "<$x>";', '$x = $_GET["a"]; echo "$a-$x";', '$x = $_GET["a"]; add_action( "i", function () { $x = 1; } ); echo $x;', '$x ??= $_GET["a"]; echo $x;', 'use function a\\b; $x = $_GET["a"]; interface i { function c( $x ); } echo $x;' ),
);
foreach ( $bad as $place => $codes ) {
	foreach ( $codes as $n => $code ) {
		$check( "trace: $place " . ( $n + 1 ), $place === $places( $code ) );
	}
}
$good = array(
	'$wpdb->query( $wpdb->prepare( "DELETE FROM a WHERE id=%d", $_GET["id"] ) );',
	'$id = (int) $_GET["id"]; $wpdb->query( "x $id" );',
	'$id = absint( $_GET["id"] ); $wpdb->query( "x $id" );',
	'$id = $_GET["id"]; $id = intval( $id ); $wpdb->query( "x $id" );',
	'$t = $_GET["t"]; if ( ! in_array( $t, $all, true ) ) { return; } $wpdb->query( "x $t" );',
	'if ( isset( $all[ $_GET["t"] ] ) ) { include $_GET["t"]; }',
	'echo esc_html( $_GET["a"] ), isset( $_GET["b"] ) ? "b" : "", $_GET["c"] === "x" ? " selected" : "", $list[ $_GET["d"] ];',
	'echo sanitize_text_field( $_GET["a"] );',
	'wp_safe_redirect( $_GET["to"] ); wp_remote_post( "https://x.ru", array( "body" => $_POST ) );',
	'$query->query( $_GET["a"] ); $x = $_GET["a"]; function b( $x ) { echo $x; }',
	'// echo $_GET["a"];' . "\n" . '$s = \'echo $_GET["a"]\';',
	'exit( $_GET["a"] == 1 ? "y" : "n" );',
	'if ( ! current_user_can( "manage_options" ) ) { return; } $f = function () {}; wp_remote_get( $_POST["u"] );',
	'$a = new \\Foo\\File( $_POST["p"] ); $b = new File( $_POST["p"] ); \\Foo\\file( $_POST["p"] );',
	'$url = get_permalink(); $url .= "#c-" . $_GET["c"]; wp_redirect( $url ); wp_remote_get( "https://x.ru/" . $_GET["c"] ); wp_remote_get( "https://x.ru/{$_GET["c"]}" );',
	'function a() { if ( ! current_user_can( \'manage_options\' ) ) { return; } wp_remote_get( $_POST["url"] ); }',
);
foreach ( $good as $n => $code ) {
	$check( 'trace: silent ' . ( $n + 1 ) . ( '' === $places( $code ) ? '' : ' ' . $places( $code ) ), '' === $places( $code ) );
}
$hit = ICR_Trace::look( "<?php\n\$a = \$_GET['a'];\n\n\$b = \"\$a!\";\necho \$b;" );
$check( 'trace: the line of the danger and where it came from', array( array( 5, 'echo', "\$_GET['a']" ) ) === $hit );
$check( 'trace: broken code does not stop it', array() === ICR_Trace::look( "<?php } ) ] \$_GET[ ( {" ) );

// PHP
$php = function ( $version, $secure = true ) {
	return icr_php_verdict( $version, $secure )['state'];
};
$check( 'php: the first fixed release of every branch', 'bad,ok,bad,ok,bad,ok,bad,ok' === implode( ',', array_map( $php, array( '8.2.34', '8.2.35', '8.3.9', '8.3.36', '8.4.26', '8.4.27', '8.5.8', '8.5.12' ) ) ) );
$check( 'php: a dead branch, a newer one, a tail of the hosting', 'bad' === $php( '7.4.33' ) && 'bad' === $php( '8.1.34' ) && 'ok' === $php( '8.6.1' ) && 'bad' === $php( '8.3.6-0ubuntu0.24.04.5' ) );
$check( 'php: wordpress.org says the branch is closed, or says nothing', 'warn' === $php( '8.2.40', false ) && 'ok' === $php( '8.2.40', null ) );

// forgotten files
$left = get_temp_dir() . 'icr-left-' . wp_rand() . '/';
$make = function ( $path, $text = 'secret' ) use ( $left ) {
	wp_mkdir_p( dirname( $left . $path ) );
	file_put_contents( $left . $path, $text );
};
$secret  = array( '.env', '.env.local', '.git/config', 'dump.sql', 'db.sql.gz', 'wp-config.php.bak', 'wp-config.old', 'wp-config.php~', 'index.php.save', 'wp-content/debug.log', 'wp-content/uploads/base.sql', 'backup/site.sql', 'server.key', 'db.sqlite', 'sftp-config.json', '.vscode/sftp.json' );
$archive = array( 'site.zip', 'wp-content/ai1wm-backups/a.wpress', 'site.tar.bz2', 'backup/site.zip' );
array_map( $make, array_merge( $secret, $archive, array( 'index.php', 'wp-config.php', 'wp-config-sample.php', 'readme.html', '.htaccess', '.env.example', 'sitemap.xml.gz', 'files/price.zip', 'wp-admin/a.sql', 'robots.txt', 'wp-content/uploads/price.zip', 'wp-content/plugins/p/a.sql', 'wp-content/index.php' ) ) );
$make( 'empty.sql', '' );
$got = icr_leftovers( $left, 'wp-content' );
$check( 'files: every secret and archive, nothing else', array() === array_diff( $secret, array_keys( array_filter( $got ) ) ) && array() === array_diff( $archive, array_keys( $got ) ) && count( $secret ) + count( $archive ) === count( $got ) );
if ( count( $secret ) + count( $archive ) !== count( $got ) ) {
	print_r( $got );
}
$check( 'files: secrets go first', true === reset( $got ) && false === end( $got ) );
$check( 'files: the proof is the bytes of the file', icr_served( $answer( 206, 'secret and more' ), 'secret' ) && ! icr_served( $answer( 200, '<html>not found' ), 'secret' ) && ! icr_served( $answer( 403, 'secret' ), 'secret' ) && ! icr_served( $answer( 200, 'x' ), '' ) && ! icr_served( new WP_Error( 'x' ), 'secret' ) );
WP_Filesystem();
$GLOBALS['wp_filesystem']->delete( $left, true );

// answers of the site
$with = function ( $code, array $headers, $body = '' ) {
	return array( 'response' => array( 'code' => $code ), 'headers' => $headers, 'body' => $body );
};
$check( 'https: verdicts', 'ok' === icr_https_verdict( $with( 301, array( 'location' => 'https://x.ru/' ) ) )['state'] && 'bad' === icr_https_verdict( $with( 200, array() ) )['state'] && 'skip' === icr_https_verdict( $with( 302, array( 'location' => 'http://x.ru/a' ) ) )['state'] && 'skip' === icr_https_verdict( new WP_Error( 'x' ) )['state'] );
$check( 'users: names from both places', array( 'boss', 'anna' ) === icr_names_seen( $with( 200, array(), '[{"slug":"boss"},{"slug":7}]' ), array( new WP_Error( 'x' ), $with( 301, array( 'location' => 'https://x.ru/author/anna/' ) ) ) ) );
$check( 'users: a closed site tells nothing', array() === icr_names_seen( $with( 404, array(), '{"code":"rest_no_route"}' ), array( $with( 404, array() ) ) ) && array() === icr_names_seen( new WP_Error( 'x' ), array( new WP_Error( 'x' ) ) ) );
$check( 'headers: a policy may stand for the frame header', 'ok' === icr_headers_verdict( $with( 200, array( 'x-content-type-options' => 'nosniff', 'referrer-policy' => 'origin', 'content-security-policy' => array( "default-src 'self'", "frame-ancestors 'self'" ) ) ) )['state'] && 3 === count( icr_headers_verdict( $with( 200, array() ) )['list'] ) );

$check( 'answers: a redirect or a broken server proves nothing', icr_answered( $with( 200, array() ) ) && icr_answered( $with( 403, array() ) ) && ! icr_answered( $with( 302, array() ) ) && ! icr_answered( $with( 502, array() ) ) && ! icr_answered( $with( 429, array() ) ) && ! icr_answered( $with( 401, array( 'www-authenticate' => 'Basic' ) ) ) && ! icr_answered( new WP_Error( 'x' ) ) );

$fake = array(); // what the site "answers" to itself
$play = function () use ( &$fake ) {
	return $fake;
};
add_filter( 'pre_http_request', $play );
file_put_contents( ABSPATH . 'icr-test.sql', 'CREATE TABLE a' );
$said = array();
foreach ( array( $with( 206, array(), 'CREATE TABLE a' ), $with( 503, array() ), $with( 301, array() ), $with( 200, array(), '<html>wait' ), $with( 404, array() ), $with( 403, array() ) ) as $fake ) {
	$said[] = icr_try_files()['state'];
}
unlink( ABSPATH . 'icr-test.sql' );
$check( 'files: closed only when the server really refused', 'bad,skip,skip,skip,ok,ok' === implode( ',', $said ) );
$said = array();
foreach ( array( $with( 200, array(), '[{"slug":"a' ), $with( 503, array() ), $with( 429, array() ), $with( 200, array(), '[]' ), $with( 404, array() ) ) as $fake ) {
	$said[] = icr_try_users()['state'] . icr_try_listing()['state'] . icr_try_headers()['state'];
}
$check( 'answers: users, listings and headers say "closed" only with a proof', 'skipokwarn,skipskipskip,skipskipskip,okokwarn,okokskip' === implode( ',', $said ) );
remove_filter( 'pre_http_request', $play );
$check( 'result: an odd byte in a name does not spoil the whole', array( '%FF.log', 'a.sql' ) === icr_result( 'bad', 'x', array( "\xFF.log", 'a.sql' ) )['list'] );

// guests' doors
$route = function ( $method, $guard = null ) {
	return array( array( 'methods' => array( $method => true ), 'callback' => 'icr_settings' ) + ( null === $guard ? array() : array( 'permission_callback' => $guard ) ) );
};
$doors = icr_guest_doors( array( '/a' => $route( 'POST', '__return_true' ), '/b' => $route( 'DELETE' ), '/c' => $route( 'GET', '__return_true' ), '/d' => $route( 'POST', 'is_user_logged_in' ) ), array( 'wp_ajax_nopriv_a' => (object) array( 'callbacks' => array( 10 => array( array( 'function' => 'icr_settings' ), array( 'function' => array( 'Nobody', 'x' ) ) ) ) ), 'wp_ajax_b' => (object) array( 'callbacks' => array( 10 => array( array( 'function' => 'icr_settings' ) ) ) ) ) );
$check( 'doors: counted by plugin, a handler that is gone does not stop it', array( 'plugins/iluhin-tools' => 3, 'неизвестно чей' => 1 ) === $doors );

// passwords
$check( 'password: short, repeated, built on the login', '' !== icr_pass_fault( 'Ab1!Ab2?', array() ) && '' !== icr_pass_fault( 'aaaabbbbaaaabbbb', array() ) && '' !== icr_pass_fault( 'Boss-2026-boss', array( 'boss' ) ) && '' !== icr_pass_fault( 'iluh.in12345', array( 'iluh.in' ) ) );
$check( 'password: long ones pass, Russian too', '' === icr_pass_fault( 'correct horse battery', array( 'boss' ) ) && '' === icr_pass_fault( 'мой кот ест рыбу', array( 'boss' ) ) && '' === icr_pass_fault( 'boss of the green hill', array( 'boss' ) ) );
$weak_login = 'icr-weak-' . wp_rand();
$weak_id    = wp_insert_user( array( 'user_login' => $weak_login, 'user_pass' => $weak_login . '123', 'user_email' => $weak_login . '@example.com', 'role' => 'administrator' ) );
$try        = icr_try_pass();
$check( 'password: a guessed administrator is named, the password is not', 'bad' === $try['state'] && in_array( $weak_login, $try['list'], true ) && false === strpos( wp_json_encode( $try ), $weak_login . '123' ) );
$refused = function ( $on, $role, $pass ) use ( $set, $weak_login ) {
	$set( array( 'strong_pass' => $on ) );
	$errors = new WP_Error();
	$user   = (object) array( 'user_login' => $weak_login, 'user_email' => '', 'user_pass' => $pass, 'role' => $role );
	do_action_ref_array( 'user_profile_update_errors', array( &$errors, false, &$user ) );
	return in_array( 'icr_pass', $errors->get_error_codes(), true );
};
$check( 'password: refused for an editor, not for a subscriber, not when switched off', $refused( true, 'editor', 'short' ) && ! $refused( true, 'subscriber', 'short' ) && ! $refused( false, 'editor', 'short' ) && ! $refused( true, 'editor', 'correct horse battery' ) );
wp_delete_user( $weak_id );

// letters with a new password
wp_set_current_user( 0 );
$_SERVER['REMOTE_ADDR'] = '203.0.114.21';
$ask                    = function () {
	$errors = new WP_Error();
	do_action( 'lostpassword_post', $errors, false );
	return $errors->has_errors();
};
$set( array( 'login_limit' => true, 'tries' => 3 ) );
$check( 'reset: three letters an hour, the fourth waits', array( false, false, false, true ) === array( $ask(), $ask(), $ask(), $ask() ) );
$set( array( 'login_limit' => true, 'tries' => 3, 'allow' => '203.0.114.21' ) );
$check( 'reset: an allowed address never waits', ! $ask() );
$set( array() );
$check( 'reset: switched off, nobody waits', ! $ask() );
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$pagenow_was = $GLOBALS['pagenow'];
$GLOBALS['pagenow'] = 'wp-login.php';
$set( array( 'login_errors' => true ) );
$both = new WP_Error( 'invalid_email', 'x' );
$both->add( 'icr_wait', 'y' );
$check( 'reset: with another error on the page the unknown name is not told either', array( 'icr_wait' ) === apply_filters( 'lostpassword_errors', $both, false )->get_error_codes() );
$GLOBALS['pagenow'] = $pagenow_was;
$check( 'reset: only "no such person" is hidden', icr_reset_tells( new WP_Error(), false ) && icr_reset_tells( new WP_Error( 'invalid_email', 'x' ), false ) && ! icr_reset_tells( new WP_Error( 'empty_username', 'x' ), false ) && ! icr_reset_tells( new WP_Error( 'icr_wait', 'x' ), false ) && ! icr_reset_tells( new WP_Error(), get_userdata( 1 ) ) );

// the letter
$marks = icr_check_marks( array( 'php' => icr_result( 'bad', 'x' ), 'users' => icr_result( 'warn', 'x' ), 'files' => icr_result( 'bad', 'x', array( 'a.sql' ) ) ) );
$check( 'check: only dangerous rows are worth a letter, a new file makes a new one', 2 === count( $marks ) && 1 === count( array_diff( icr_check_marks( array( 'files' => icr_result( 'bad', 'x', array( 'a.sql', 'b.sql' ) ) ) ), $marks ) ) );
$check_was = get_option( ICR_CHECK );
$letters   = 0;
$count_it  = function () use ( &$letters ) {
	++$letters;
	return true;
};
add_filter( 'pre_wp_mail', $count_it );
$tries = icr_checks();
$set( array( 'check' => true ) );
delete_option( ICR_CHECK );
$run = icr_check_run( true );
$check( 'check: the daily one leaves the reading of code to the button', ! isset( $run['rows']['code'], $run['rows']['doors'] ) && count( $tries ) - 2 === count( $run['rows'] ) );
foreach ( $run['rows'] as $id => $row ) {
	echo "     $id: {$row['state']}. {$row['text']}\n";
}
$told = array( 'time' => 1, 'rows' => array( 'php' => icr_result( 'bad', 'x' ), 'users' => icr_result( 'warn', 'x' ) ), 'mailed' => array() );
icr_check_letter( $told );
icr_check_letter( get_option( ICR_CHECK ) );
$check( 'check: the same danger makes one letter', 1 === $letters );
$day = function ( array $rows ) {
	icr_check_letter( array( 'rows' => $rows ) + get_option( ICR_CHECK ) );
};
$day( array( 'files' => icr_result( 'bad', 'x', array( 'a.sql', 'b.sql' ) ) ) );
$check( 'check: a new danger makes another', 2 === $letters );
$day( array( 'files' => icr_result( 'skip', 'x' ) ) );
$day( array( 'files' => icr_result( 'bad', 'x', array( 'a.sql' ) ) ) );
$check( 'check: a day without an answer and one file less are no news', 2 === $letters );
$day( array( 'files' => icr_result( 'ok', 'x' ) ) );
$day( array( 'files' => icr_result( 'bad', 'x', array( 'a.sql' ) ) ) );
$check( 'check: a danger that came back is news', 3 === $letters );
remove_filter( 'pre_wp_mail', $count_it );
false === $check_was ? delete_option( ICR_CHECK ) : update_option( ICR_CHECK, $check_was, false );
