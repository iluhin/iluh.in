<?php
/**
 * Self-check: texts of ILUHIN shortcodes on translated pages. Run inside a local WordPress (e.g. Playground) with
 * the translate and shortcodes modules on, signed in as an administrator: open
 * /wp-content/plugins/iluhin-tools/modules/translate/tests/shortcodes-selfcheck.php. Never deployed.
 *
 * @package   IluhinTranslate
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

// It publishes posts for a moment: never answer anybody but this machine.
in_array( $_SERVER['REMOTE_ADDR'] ?? '', array( '127.0.0.1', '::1' ), true ) || exit;
require dirname( __DIR__, 6 ) . '/wp-load.php';
header( 'Content-Type: text/plain; charset=utf-8' );

$fails = 0;
$check = function ( $name, $ok ) use ( &$fails ) {
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fails += $ok ? 0 : 1;
};

$app    = '[ilu_app github="https://github.com/x/y" name="a.exe" file="https://x.test/a.exe" note="портативная" version="2.0.0"]';
$source = '<p>Текст записи</p>' . $app . '[ilu_box title="Состав"]Внутренний текст[/ilu_box][ilu_schedule start="2099-01-01 00:00" fallback="Скоро"][ilu_box title="Будущее"]x[/ilu_box][/ilu_schedule][ilu_spoiler title="Ролик"][ilu_youtube url="bad"][/ilu_spoiler]';
$dict   = array(
	'Открыть на'        => 'Open on',
	'Имя файла:'        => 'File name:',
	'(портативная)'     => '(portable)',
	'Последняя версия:' => 'Latest version:',
	'Состав'            => 'Contents <b>',
);
$make   = function ( $content ) {
	return wp_insert_post( array( 'post_title' => 'Проверка', 'post_content' => $content, 'post_status' => 'publish' ) );
};
$render = function ( $id ) {
	$GLOBALS['post'] = get_post( $id );
	setup_postdata( $GLOBALS['post'] );
	$html = apply_filters( 'the_content', get_the_content() );
	return ilt_translate_html( '<html><body>' . $html . '</body></html>' );
};

$done   = $make( $source );
$raw    = $make( $source );
$had    = get_option( 'ilt_dict_en', array() );
$before = $render( $done );
$check( 'the Russian page is left alone', false !== strpos( $before, 'Имя файла:' ) && false !== strpos( $before, 'портативная' ) );

$tr            = ilt_get_tr( $done, 'en' );
$tr['content'] = '<p>Post text, Привет</p>' . $app . '[ilu_box title="Состав"]Inner text <code>// Комментарий</code>[ilu_note]Київ[/ilu_note][/ilu_box]';
ilt_put_tr( $done, 'en', $tr );
foreach ( $dict as $s => $t ) {
	$entries[ md5( $s ) ] = array( 's' => $s, 't' => $t, 'e' => false );
}
ilt_dict_put( 'en', $entries );
$GLOBALS['ilt_lang'] = 'en';
// The same filters front.php adds on a translated page.
add_filter( 'the_content', 'ilt_filter_content', 1 );
add_filter( 'the_content', 'ilt_mark_content', 999 );
if ( function_exists( 'ilt_keep_enclosed' ) ) {
	add_filter( 'ilus_content', 'ilt_keep_enclosed' );
}
if ( function_exists( 'ilt_translate_shortcode' ) ) {
	add_filter( 'do_shortcode_tag', 'ilt_translate_shortcode', 10, 2 );
}

$en = $render( $done );
$check( 'labels drawn by a shortcode are translated', false !== strpos( $en, 'Open on' ) && false !== strpos( $en, 'File name:' ) && false !== strpos( $en, 'Latest version:' ) );
$check( 'texts from shortcode parameters are translated', false !== strpos( $en, '(portable)' ) );
$check( 'a translation cannot add markup', false !== strpos( $en, 'Contents &lt;b&gt;' ) );
$check( 'text around and inside shortcodes stays as translated', false !== strpos( $en, 'Post text, Привет' ) && false !== strpos( $en, 'Inner text' ) && false !== strpos( $en, 'Комментарий' ) && false === strpos( $en, 'ilt:skip' ) );
$check( 'links and code of the shortcode survive', false !== strpos( $en, 'https://github.com/x/y' ) && false !== strpos( $en, 'a.exe' ) );
$check( 'nothing is left for the dictionary', empty( $GLOBALS['ilt_new'] ) );

$ru = $render( $raw );
$check( 'a post without a translation stays whole', false !== strpos( $ru, 'Внутренний текст' ) && false !== strpos( $ru, 'Имя файла:' ) && empty( $GLOBALS['ilt_new'] ) );

$rows = array();
if ( function_exists( 'ilt_local_ui_shortcodes' ) ) {
	ilt_local_ui_shortcodes( $rows );
}
$found = wp_list_pluck( $rows, 's' );
$check( 'the translation run gets labels and parameters', ! array_diff( array_keys( $dict ), $found ) );
$check( 'both states of a scheduled block and a title around an error', ! array_diff( array( 'Скоро', 'Будущее', 'Ролик' ), $found ) && ! preg_grep( '/распознать/u', $found ) );
$check( 'and not the text of the post', ! preg_grep( '/Внутренний|Текст записи/u', $found ) );
$check( 'labels drawn by scripts are there too', in_array( 'дн.', $found, true ) && in_array( 'Закрыть', $found, true ) );

wp_delete_post( $done, true );
wp_delete_post( $raw, true );
update_option( 'ilt_dict_en', $had, false );
$GLOBALS['ilt_new'] = array();
echo $fails ? "\n$fails failed\n" : "\nall passed\n";
