<?php
/**
 * Self-check of the Kaggle progress and the time left. Run inside a local WordPress (e.g. Playground) with the
 * translate module on: open /wp-content/plugins/iluhin-tools/modules/translate/tests/progress-selfcheck.php.
 * Sends nothing: every request is answered here. Never deployed.
 *
 * @package   IluhinTranslate
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

define( 'WP_ADMIN', true );
require dirname( __DIR__, 6 ) . '/wp-load.php';
require_once dirname( __DIR__ ) . '/local/kaggle.php';
header( 'Content-Type: text/plain; charset=utf-8' );

$fails = 0;
$check = function ( $name, $ok ) use ( &$fails ) {
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fails += $ok ? 0 : 1;
};

$line = 'data: {"data":"iluhin-progress percent=%d posts=%d/17 eta=%d sec=%d;\n"}' . "\n\n";
$log  = sprintf( $line, 0, 0, -1, 300 ) . sprintf( $line, 42, 5, 510, 420 );
$check( 'the last line wins', array( 'percent' => 42, 'ready' => 5, 'eta' => 510, 'sec' => 420 ) === ilt_kg_progress_parse( $log ) );
$check( 'a line cut in the middle is ignored', 42 === ilt_kg_progress_parse( $log . 'data: {"data":"iluhin-progress percent=9' )['percent'] );
$check( 'no estimate yet', null === ilt_kg_progress_parse( sprintf( $line, 0, 0, -1, 300 ) )['eta'] );
$check( 'an error page is not progress', null === ilt_kg_progress_parse( '{"code":404}' ) );

$asked = 0;
add_filter(
	'pre_http_request',
	function ( $pre, $args, $url ) use ( &$asked, &$log ) {
		$asked++;
		if ( ! empty( $args['filename'] ) ) {
			file_put_contents( $args['filename'], $log );
		}
		return new WP_Error( 'http_request_failed', 'timed out' );
	},
	10,
	3
);
$key  = array( 'user' => 'u', 'token' => 't' );
$run  = array(
	'state'   => 'running',
	'version' => 4,
	'parts'   => array( array( 'state' => 'sent', 'count' => 17 ), array( 'state' => 'new', 'count' => 3 ) ),
);
$seen = ilt_kg_look( $run, $key );
$check( 'lines received before the timeout count', 42 === $seen['progress']['percent'] );
$check( 'the browser gets the time left and what is waiting', array( 'percent' => 42, 'ready' => 5, 'eta' => 510, 'later' => 3 ) === ilt_kg_ahead( $seen ) );
ilt_kg_look( $seen, $key );
$check( 'the log is read at most once a minute', 1 === $asked );

$seen['looked']         = 0;
$seen['progress']['at'] = time() - 100;
$again                  = ilt_kg_look( $seen, $key );
$check( 'an old line does not restart the countdown', abs( 410 - ilt_kg_ahead( $again )['eta'] ) <= 1 );
$again['progress']['at'] = time() - 460;
$log                    .= sprintf( $line, 80, 12, 200, 880 );
$fresh                   = ilt_kg_look( $again, $key );
$check( 'in the last minute it asks at once and corrects the time', 3 === $asked && 200 === ilt_kg_ahead( $fresh )['eta'] );
$log = '';
$check( 'no answer keeps the last known progress', 80 === ilt_kg_look( array( 'looked' => 0 ) + $fresh, $key )['progress']['percent'] );
$check( 'only a running launch has progress', null === ilt_kg_ahead( array( 'state' => 'importing' ) + $fresh ) );

echo $fails ? "\n$fails failed\n" : "\nall passed\n";
