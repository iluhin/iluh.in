<?php
/**
 * Self-check of the work details and the work page helpers (the theme "Iluhin" must be active). Run inside a
 * local WordPress (e.g. Playground) as an administrator: /wp-content/plugins/iluhin-tools/tests/works-selfcheck.php.
 * Never deployed.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

require dirname( __DIR__, 4 ) . '/wp-load.php';
header( 'Content-Type: text/plain; charset=utf-8' );

$fails = 0;
$check = function ( $name, $ok ) use ( &$fails ) {
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fails += $ok ? 0 : 1;
};

// stored values are cleaned per input type
$check( 'clean: kind keeps a known kind', 'app' === iluhin_work_clean( 'kind', 'app' ) );
$check( 'clean: kind drops anything else', '' === iluhin_work_clean( 'kind', 'evil' ) );
$check( 'clean: gallery keeps unique ids', '5,7' === iluhin_work_clean( 'gallery', '5, 7,x,5,0' ) );
$check( 'clean: url drops javascript:', '' === iluhin_work_clean( 'url', 'javascript:alert(1)' ) );
$check( 'clean: text strips tags', 'hi' === iluhin_work_clean( 'text', '<b>hi</b>' ) );
// archive copies: a Wayback link keeps its date and address, opens without the toolbar
$check( 'wayback: toolbar view link is parsed', array( 'ts' => '20250426102421', 'url' => 'https://tenderway.pro/' ) === iluhin_wayback_parse( 'https://web.archive.org/web/20250426102421/https://tenderway.pro/' ) );
$check( 'wayback: if_ and bare host are parsed', array( 'ts' => '2016', 'url' => 'http://x.ru/' ) === iluhin_wayback_parse( 'https://web.archive.org/web/2016if_/x.ru/' ) );
$check( 'wayback: other address is not a snapshot', null === iluhin_wayback_parse( 'https://archive.ph/abc' ) );
$check( 'clean: archive drops the view modifier', 'https://web.archive.org/web/20160315000000/https://x.ru/' === iluhin_work_clean( 'archive', 'https://web.archive.org/web/20160315000000id_/https://x.ru/' ) );
$check( 'clean: archive keeps another archive', 'https://archive.ph/abc' === iluhin_work_clean( 'archive', 'https://archive.ph/abc' ) );
$arch = iluhin_work_archive( 'https://web.archive.org/web/20160315000000/https://www.x.ru/' );
$check( 'archive: opens without the toolbar, framable', 'https://web.archive.org/web/20160315000000if_/https://www.x.ru/' === $arch['url'] && $arch['frame'] );
$check( 'archive: host without www and the month', 'x.ru' === $arch['host'] && 'март 2016' === $arch['when'] );
$check( 'archive: another archive opens as it is', array( 'https://archive.ph/abc', false ) === array( iluhin_work_archive( 'https://archive.ph/abc' )['url'], iluhin_work_archive( 'https://archive.ph/abc' )['frame'] ) );
$check( 'archive: empty is null', null === iluhin_work_archive( '' ) );
// fields by category
$rules = iluhin_work_rules();
$check( 'group: Cyrillic category name', 'photo' === iluhin_field_group( 'Фото', 'photo', $rules ) );
$check( 'group: encoded Cyrillic slug', 'app' === iluhin_field_group( 'X', '%d0%bf%d1%80%d0%b8%d0%bb%d0%be%d0%b6%d0%b5%d0%bd%d0%b8%d0%b5', $rules ) );
$check( 'group: repair', 'repair' === iluhin_field_group( 'Ремонт', 'repair', $rules ) );
$check( 'group: unknown is other', 'other' === iluhin_field_group( 'Прочее', 'other', $rules ) );
$f = iluhin_work_fields();
$check( 'field: tariff only for sites', iluhin_field_in( $f['tariff'], array( 'site' ) ) && ! iluhin_field_in( $f['tariff'], array( 'photo', 'other' ) ) );
$check( 'field: release is "Дата съёмки" for photo', 'Дата съёмки' === iluhin_field_label( $f['release'], array( 'photo' ) ) && 'Релиз' === iluhin_field_label( $f['release'], array( 'site' ) ) );
$check( 'field: two categories join their fields', isset( iluhin_field_labels( $f, array( 'photo', 'app' ) )['gear'], iluhin_field_labels( $f, array( 'photo', 'app' ) )['gplay'] ) );
$check( 'clean: textarea keeps lines, drops tags', "a\nb" === iluhin_work_clean( 'textarea', "a\n<b>b</b>" ) );
$check( 'host: drv.tw copy shows the real site', 'vectorpk.ru' === iluhin_work_site_host( 'https://iluhin-site-archive-lnk.on.drv.tw/sites/vectorpk.ru' ) );
$check( 'host: www dropped', 'x.ru' === iluhin_work_site_host( 'https://www.x.ru/a' ) );
$pr = iluhin_post_rules();
$check( 'post group: rubrics', array( 'soft', 'tech', 'thoughts', 'other' ) === array( iluhin_field_group( 'Софт', 'software', $pr ), iluhin_field_group( 'Технологии', 'technology', $pr ), iluhin_field_group( 'Мысли', 'thoughts', $pr ), iluhin_field_group( 'Прочее', 'other', $pr ) ) );
$check( 'post fields: every key present', array_keys( iluhin_post_fields() ) === array_keys( iluhin_post_meta( 0 ) ) );
$check( 'meta: every key present', array_keys( iluhin_work_fields() ) === array_keys( iluhin_work_meta( 0 ) ) );

// button labels and state colours
$check( 'label: App Store', 'App Store' === iluhin_work_link_label( 'https://apps.apple.com/app/id1', 'app' ) );
$check( 'label: Google Play', 'Google Play' === iluhin_work_link_label( 'https://play.google.com/store/apps/details?id=a', 'app' ) );
$check( 'label: archive copy', 'Архивная копия' === iluhin_work_link_label( 'https://web.archive.org/web/2016/x.ru', 'site' ) );
$check( 'label: a site by its kind', 'Открыть сайт' === iluhin_work_link_label( 'https://x.ru/', 'site' ) );
$check( 'tone: works', 'ok' === iluhin_work_state_tone( 'Работает' ) );
$check( 'tone: in progress', 'wip' === iluhin_work_state_tone( 'В разработке' ) );
$check( 'tone: archived', 'off' === iluhin_work_state_tone( 'Архивный' ) );
$check( 'tone: not working is off, not ok', 'off' === iluhin_work_state_tone( 'Не работает' ) );
$check( 'tone: unknown', '' === iluhin_work_state_tone( 'Как-то' ) );

// kind: picked wins, else the category name or slug decides
wp_set_current_user( 1 );
$id   = wp_insert_post( array( 'post_type' => 'portfolio', 'post_status' => 'draft', 'post_title' => 'selfcheck' ) );
$term = wp_insert_term( 'Мобильные приложения ' . wp_rand(), 'portfolio_categories' );
wp_set_object_terms( $id, array( (int) $term['term_id'] ), 'portfolio_categories' );
$check( 'kind: by a Cyrillic category name', 'app' === iluhin_work_kind( $id ) );
update_post_meta( $id, ILUHIN_WORK_META, array( 'kind' => 'photo' ) );
$check( 'kind: the picked one wins', 'photo' === iluhin_work_kind( $id ) );
update_post_meta( $id, ILUHIN_WORK_META, array( 'kind' => 'evil' ) );
$check( 'kind: a stored unknown falls back', 'app' === iluhin_work_kind( $id ) );

// gallery: picked ids without the cover; else uploads the text does not show
$a = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => 'a', 'post_status' => 'inherit' ), 'selfcheck-a.jpg', $id );
$b = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => 'b', 'post_status' => 'inherit' ), 'selfcheck-b.jpg', $id );
$c = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => 'c', 'post_status' => 'inherit' ), 'selfcheck-c.jpg', $id );
set_post_thumbnail( $id, $a );
wp_update_post( array( 'ID' => $id, 'post_content' => '<img class="wp-image-' . $b . '" src="x.jpg">' ) );
delete_post_meta( $id, ILUHIN_WORK_META );
$check( 'gallery: uploads minus cover and pictures in the text', array( $c ) === iluhin_work_gallery( $id ) );
update_post_meta( $id, ILUHIN_WORK_META, array( 'gallery' => $b . ',' . $a ) );
$check( 'gallery: picked order, cover dropped', array( $b ) === iluhin_work_gallery( $id ) );

foreach ( array( $a, $b, $c ) as $att ) {
	wp_delete_attachment( $att, true );
}
wp_delete_post( $id, true );
wp_delete_term( (int) $term['term_id'], 'portfolio_categories' );

echo $fails ? "\n{$fails} failed\n" : "\nall passed\n";
