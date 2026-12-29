<?php
/**
 * Self-check: translating the site again with immediate publishing. Run inside a local WordPress (e.g. Playground) with
 * the translate module on: open /wp-content/plugins/iluhin-tools/modules/translate/tests/redo-selfcheck.php.
 * Creates one post and removes it. Sends nothing. Local addresses only. Never deployed.
 *
 * @package   IluhinTranslate
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

if ( ! in_array( $_SERVER['REMOTE_ADDR'] ?? '', array( '127.0.0.1', '::1' ), true ) ) {
	exit;
}
define( 'WP_ADMIN', true );
require dirname( __DIR__, 6 ) . '/wp-load.php';
require_once dirname( __DIR__ ) . '/local/queue.php';
header( 'Content-Type: text/plain; charset=utf-8' );

$fails = 0;
$check = function ( $name, $ok ) use ( &$fails ) {
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fails += $ok ? 0 : 1;
};
wp_set_current_user( get_users( array( 'role' => 'administrator', 'number' => 1 ) )[0]->ID );
$lang     = 'en';
$settings = get_option( ILT_OPTION );
$dict     = get_option( 'ilt_dict_en' );
$drafts   = get_option( 'iluq_ui_drafts_en' );
$s        = ilt_settings();
update_option( ILT_OPTION, array( 'languages' => 'en English', 'types' => array( 'post' ) ) + $s );

// Not $id: setup_postdata() changes that global.
$made = wp_insert_post( array( 'post_title' => 'Проверка', 'post_content' => '<p>Первый текст.</p>', 'post_status' => 'publish' ) );
wp_set_post_tags( $made, array( 'Осень' ) );
$old = function ( $edited = array(), $src = null ) use ( $made, $lang ) {
	delete_post_meta( $made, '_iluq_check_en' );
	$tr = array( 'title' => 'Old title', 'content' => '<p>Old text.</p>', 'edited' => $edited, 'status' => 'ok' ) + ilt_get_tr( 0, $lang );
	foreach ( ilt_source_fields( $made ) as $field => $value ) {
		$tr['src'][ $field ] = $src ? $src : md5( $value );
	}
	ilt_put_tr( $made, $lang, $tr );
};
$words = function ( $entries ) {
	$out = array();
	foreach ( $entries as $source => $entry ) {
		$out[ md5( $source ) ] = array( 's' => $source ) + $entry;
	}
	update_option( 'ilt_dict_en', $out, false );
	unset( $GLOBALS['ilt_dicts'] );
};
$words( array( 'Осень' => array( 't' => 'Old autumn', 'e' => false ), 'Меню' => array( 't' => 'Old menu', 'e' => false ), 'Моё' => array( 't' => 'My own', 'e' => true ) ) );
delete_option( 'iluq_ui_drafts_en' );

$run   = array( 'type' => 'post', 'lang' => $lang, 'fields' => array( 'title', 'content', 'tags' ), 'redo' => true, 'trust' => true, 'model' => 'Test' );
$store = function ( $run, $answer ) use ( $made ) {
	$row   = array( 'id' => $made, 'items' => array() );
	$ready = array();
	$plan  = ilt_local_plan( get_post( $made ), $run['lang'], $run['fields'], $run['redo'] );
	foreach ( $plan['strings'] as $k => $source ) {
		$row['items'][ $k ] = array( 's' => $source );
		$ready[ $k ]        = array( 't' => $answer( $source ) );
	}
	return ilt_kg_store_post( $run, $row, $ready );
};
$new = function ( $source ) {
	return 'Проверка' === $source ? 'New title' : 'New text.';
};

$check( 'scripts are loaded with the version of the module', get_file_data( dirname( __DIR__ ) . '/translate.php', array( 'Version' ) )[0] === ILT_VERSION );
$old();
$check( 'a finished translation is replaced and published at once', 'saved' === $store( $run, $new ) );
$tr = ilt_get_tr( $made, $lang );
$check( 'the page shows the new texts', 'New title' === $tr['title'] && false !== strpos( $tr['content'], 'New text.' ) );
$check( 'no draft is left', '' === get_post_meta( $made, '_iluq_check_en', true ) );

$old( array( 'title' => true ) );
$store( $run, $new );
$tr = ilt_get_tr( $made, $lang );
$check( 'a title edited by hand stays', 'Old title' === $tr['title'] && false !== strpos( $tr['content'], 'New text.' ) );

$old( array( 'title' => true ), 'outdated' );
$check( 'a hand edit of a changed source goes for review', 'review' === $store( $run, $new ) );
$check( 'and the published text stays meanwhile', 'Old title' === ilt_get_tr( $made, $lang )['title'] );

$old();
$check( 'a doubtful answer goes for review', 'review' === $store( $run, function ( $source ) { return $source; } ) );
$check( 'and the old translation stays on the site', '<p>Old text.</p>' === ilt_get_tr( $made, $lang )['content'] );
$check( 'a post waiting for review is not touched', 'skipped' === $store( $run, $new ) && 'Old title' === ilt_get_tr( $made, $lang )['title'] );

$old();
$russian = function ( $source ) {
	return 'Проверка' === $source ? 'New title' : 'New text #небо.';
};
$check( 'an answer with Russian words left goes for review', 'review' === $store( $run, $russian ) && '<p>Old text.</p>' === ilt_get_tr( $made, $lang )['content'] );
$check( 'Cyrillic is normal for a language that uses it', '' === ilt_kg_doubt( 'Осень', 'Осінь', 'uk' ) && '' !== ilt_kg_doubt( 'Осень', 'Осінь', 'pt-br' ) );

$old();
$check( 'without "again" nothing finished is touched', 'skipped' === $store( array( 'redo' => false ) + $run, $new ) );
$check( 'with review the site keeps the old text', 'review' === $store( array( 'trust' => false ) + $run, $new ) && 'Old title' === ilt_get_tr( $made, $lang )['title'] );

$scan = function ( $again ) {
	return array_column( (array) ilt_local_call( array( 'op' => 'uiScan', 'lang' => 'en', 'sharedOnly' => true, 'again' => $again ) )->data['rows'], 's' );
};
$check( 'the dictionary is offered again without hand edits', ! array_diff( array( 'Осень', 'Меню' ), $scan( true ) ) && ! in_array( 'Моё', $scan( true ), true ) );
$check( 'an ordinary scan offers only new strings', ! array_intersect( array( 'Осень', 'Меню', 'Моё' ), $scan( false ) ) );

$pairs = array( 'Осень' => 'Autumn', 'Меню' => 'Меню', 'Моё' => 'Mine' );
$check( 'an ordinary run keeps the dictionary', 3 === ilt_kg_store_strings( $lang, true, $pairs )['skipped'] );
$stats = ilt_kg_store_strings( $lang, true, $pairs, true );
$now   = get_option( 'ilt_dict_en' );
$check( 'a tag gets the new translation', 'Autumn' === $now[ md5( 'Осень' ) ]['t'] && 1 === $stats['saved'] && 1 === $stats['kept'] );
$check( 'a doubtful string keeps the old one', 'Old menu' === $now[ md5( 'Меню' ) ]['t'] && ! get_option( 'iluq_ui_drafts_en' ) );
$check( 'a string edited by hand stays', 'My own' === $now[ md5( 'Моё' ) ]['t'] );

$publish = function ( $source, $value, $again ) use ( $lang ) {
	unset( $GLOBALS['ilt_dicts'] );
	return ilt_local_call( array( 'op' => 'uiPublish', 'lang' => $lang, 'source' => $source, 'value' => $value, 'again' => $again ) )->data;
};
$check( 'local run: a finished string is replaced only on request', ! empty( $publish( 'Меню', 'Menu', false )['skip'] ) && ! empty( $publish( 'Меню', 'Menu', true )['published'] ) && 'Menu' === get_option( 'ilt_dict_en' )[ md5( 'Меню' ) ]['t'] );
$check( 'local run: a hand edit stays', ! empty( $publish( 'Моё', 'Mine', true )['skip'] ) );

// Two parts: the first is translated, the second waits for its own launch.
$kept = array( ILT_KG_RUN => get_option( ILT_KG_RUN ), ILT_KG_KEY => get_option( ILT_KG_KEY ) );
update_option( ILT_KG_KEY, array( 'user' => 'u', 'token' => 't' ), false );
$launch = array( 'state' => 'importing', 'id' => 'en-test', 'owner' => get_current_user_id(), 'langs' => array( 'en' ), 'sampling' => array(), 'posts' => 0, 'strings' => 2, 'stats' => array( 'saved' => 0 ), 'round' => 1, 'version' => 1, 'tries' => 0, 'next' => 0, 'error' => '', 'note' => '', 'started' => time(), 'parts' => array() ) + $run;
foreach ( array( 'Лето', 'Зима' ) as $n => $word ) {
	$launch['parts'][ $n ] = ilt_kg_put( $launch, $n, array( 'ui' => true, 'lang' => 'en', 'target' => 'English' ), array( array( 'id' => 1, 'items' => array( 't' => array( 's' => $word ) ) ) ) );
}
$launch['parts'][0]['state'] = 'got';
update_option( 'ilt_kg_out_0', ilt_kg_pack( array( array( 'id' => 1, 'items' => array( 't' => array( 't' => 'Summer' ) ) ) ) ), false );
$sent  = 0;
$reply = function () use ( &$sent ) {
	$sent++;
	return array( 'response' => array( 'code' => 200 ), 'body' => '{"versionNumber":7}', 'headers' => array(), 'cookies' => array() );
};
add_filter( 'pre_http_request', $reply );
// SQLite in Playground answers "1=1" to GET_LOCK.
add_filter( 'query', function ( $sql ) {
	return preg_match( '/^SELECT (GET|RELEASE)_LOCK/', $sql ) ? 'SELECT 1' : $sql;
} );
ilt_kg_save( $launch );
$check( 'the screen knows that more parts follow', true === ilt_kg_view()['run']['more'] );
ilt_kg_cron();
remove_filter( 'pre_http_request', $reply );
$view = ilt_kg_view()['run'];
$check( 'one background visit saves a part and sends the next', 'running' === $view['state'] && 7 === $view['version'] && 1 === $sent && 'Summer' === get_option( 'ilt_dict_en' )[ md5( 'Лето' ) ]['t'] );
$check( 'the screen shows the last part and what is on the site', 2 === $view['round'] && false === $view['more'] && 1 === $view['left'] );
ilt_kg_save( array( 'state' => 'stopped' ) + ilt_kg_run() );
$check( 'a stopped run makes no step', false === ilt_kg_tick() );
ilt_kg_clear( ilt_kg_run() );
wp_clear_scheduled_hook( 'ilt_kg_cron' );
foreach ( $kept as $name => $value ) {
	false === $value ? delete_option( $name ) : update_option( $name, $value, false );
}

wp_delete_post( $made, true );
foreach ( array( ILT_OPTION => $settings, 'ilt_dict_en' => $dict, 'iluq_ui_drafts_en' => $drafts ) as $name => $value ) {
	false === $value ? delete_option( $name ) : update_option( $name, $value, false );
}
echo $fails ? "\n$fails failed\n" : "\nall passed\n";
