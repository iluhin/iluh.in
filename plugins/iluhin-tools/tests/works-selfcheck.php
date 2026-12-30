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
foreach ( array(
	array( 'gplay', ' com.iluhin.hexagon ', 'https://play.google.com/store/apps/details?id=com.iluhin.hexagon' ),
	array( 'gplay', 'https://play.google.com/store/apps/details?hl=ru&id=com.iluhin.hexagon&gl=RU', 'https://play.google.com/store/apps/details?id=com.iluhin.hexagon' ),
	array( 'gplay', 'https://evil.ru/?id=com.a.b', '' ),
	array( 'gplay', 'com.a.b" onclick="x', '' ),
	array( 'appstore', '535886823', 'https://apps.apple.com/app/id535886823' ),
	array( 'appstore', 'id535886823', 'https://apps.apple.com/app/id535886823' ),
	array( 'appstore', 'https://apps.apple.com/ru/app/google-chrome/id535886823?l=ru', 'https://apps.apple.com/app/id535886823' ),
	array( 'appstore', 'chrome', '' ),
	array( 'huawei', 'C100315379', 'https://appgallery.huawei.com/app/C100315379' ),
	array( 'huawei', '100315379', 'https://appgallery.huawei.com/app/C100315379' ),
	array( 'huawei', 'https://appgallery.huawei.com/#/app/C100315379', 'https://appgallery.huawei.com/app/C100315379' ),
	array( 'huawei', '', '' ),
) as list( $store, $typed, $url ) ) {
	$check( "store: $store '$typed'", $url === iluhin_work_clean( $store, $typed ) && $url === iluhin_work_clean( $store, $url ) );
}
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
$check( 'group: software and games', array( 'app', 'app', 'app' ) === array( iluhin_field_group( 'Софт', 'soft', $rules ), iluhin_field_group( 'Игры', 'x', $rules ), iluhin_field_group( 'Программы', 'x', $rules ) ) );
$check( 'group: repair', 'repair' === iluhin_field_group( 'Ремонт', 'repair', $rules ) );
$check( 'group: unknown is other', 'other' === iluhin_field_group( 'Прочее', 'other', $rules ) );
$f = iluhin_work_fields();
$check( 'field: tariff only for sites', iluhin_field_in( $f['tariff'], array( 'site' ) ) && ! iluhin_field_in( $f['tariff'], array( 'photo', 'other' ) ) );
$check( 'field: release is "Дата съёмки" for photo', 'Дата съёмки' === iluhin_field_label( $f['release'], array( 'photo' ) ) && 'Релиз' === iluhin_field_label( $f['release'], array( 'site' ) ) );
$check( 'field: two categories join their fields', isset( iluhin_field_labels( $f, array( 'photo', 'app' ) )['gear'], iluhin_field_labels( $f, array( 'photo', 'app' ) )['platforms'] ) );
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

// software: five details, three of them ticked; the retired ones are kept but not shown
$repo = 'https://github.com/a/b';
update_post_meta( $id, ILUHIN_WORK_META, array( 'release' => '12.05.2026', 'client' => 'ООО', 'soft' => 'Игра', 'topic' => 'Стратегия, Своё', 'platforms' => 'Android, веб', 'size' => '45 МБ', 'github' => $repo ) );
$info = iluhin_work_info_html( $id );
$check( 'soft: exactly the five details are rows', 5 === substr_count( $info, '<dt>' ) && str_contains( $info, 'Android, веб' ) && ! str_contains( $info, '45 МБ' ) );
$check( 'soft: a retired link is no longer shown', array() === iluhin_work_links( $id ) );
$check( 'soft: editor fields', array( 'release', 'client', 'soft', 'topic', 'platforms', 'link', 'gplay', 'appstore', 'huawei', 'gallery' ) === array_keys( iluhin_field_labels( iluhin_work_fields(), array( 'app' ) ) ) );
$check( 'checks: ticked and typed options join, each once', 'Android, Веб, Tizen, webOS' === iluhin_field_checks_join( array( 'Android', 'Веб', ' Tizen, webOS,Android ', array( 'x' ) ) ) );
$check( 'checks: nothing ticked is empty', '' === iluhin_field_checks_join( array( '' ) ) );
ob_start();
iluhin_field_checks( 'x', 'w[p]', array( 'Android', 'Веб' ), 'веб, <b>Своё' );
$html = ob_get_clean();
$check( 'checks: stored values are ticked in any case, own ones kept and escaped', 2 === substr_count( $html, "checked='checked'" ) && 3 === substr_count( $html, 'type="checkbox"' ) && ! str_contains( $html, '<b>' ) );
$_POST['iluhin_work'] = array( 'topic' => array( 'Стратегия', '' ), 'size' => '45 МБ' );
iluhin_field_save( $id, 'iluhin_work', ILUHIN_WORK_META, iluhin_work_fields() );
$check( 'checks: saved as one string, a retired value survives', array( 'Стратегия', '45 МБ' ) === array( iluhin_work_meta( $id )['topic'], iluhin_work_meta( $id )['size'] ) );
unset( $_POST['iluhin_work'] );
delete_option( 'iluhin_work_soft_v1' );
iluhin_add_soft_category();
$soft = get_term_by( 'slug', 'soft', 'portfolio_categories' );
$check( 'soft: the category is added', $soft && 'Софт' === $soft->name );
wp_delete_term( $soft->term_id, 'portfolio_categories' );
iluhin_add_soft_category();
$check( 'soft: a deleted category stays deleted', ! term_exists( 'soft', 'portfolio_categories' ) );
delete_option( 'iluhin_work_soft_v1' );

// gallery: picked ids without the cover; else uploads the text does not show
$a = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => 'a', 'post_status' => 'inherit' ), 'selfcheck-a.jpg', $id );
$b = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => 'b', 'post_status' => 'inherit' ), 'selfcheck-b.jpg', $id );
$c = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => 'c', 'post_status' => 'inherit' ), 'selfcheck-c.jpg', $id );
set_post_thumbnail( $id, $a );
wp_update_post( array( 'ID' => $id, 'post_content' => '<img class="wp-image-' . $b . '" src="x.jpg">' ) );
delete_post_meta( $id, ILUHIN_WORK_META );
$check( 'gallery: uploads minus cover and pictures in the text', array( $c ) === iluhin_work_gallery( $id ) );
$field = static function ( $value ) use ( $id ) {
	$GLOBALS['post'] = get_post( $id ); // the edit screen sets it, the field reads the work from it
	ob_start();
	iluhin_work_gallery_field( $value );
	return ob_get_clean();
};
$check( 'gallery field: nothing picked shows what the page takes', str_contains( $field( '' ), 'value="" data-auto="' . $c . '"' ) && str_contains( $field( '' ), 'id="iluhin-work-auto"' ) );
$check( 'gallery field: picked pictures have no automatic note', str_contains( $field( (string) $b ), 'value="' . $b . '" data-auto=""' ) && ! str_contains( $field( (string) $b ), 'id="iluhin-work-auto"' ) );
update_post_meta( $id, ILUHIN_WORK_META, array( 'gallery' => $b . ',' . $a ) );
$check( 'gallery: picked order, cover dropped', array( $b ) === iluhin_work_gallery( $id ) );

foreach ( array( $a, $b, $c ) as $att ) {
	wp_delete_attachment( $att, true );
}
wp_delete_post( $id, true );
wp_delete_term( (int) $term['term_id'], 'portfolio_categories' );

// theme: resume contact tiles build their own links
if ( function_exists( 'iluhin_resume_way' ) ) {
	$way = 'iluhin_resume_way';
	$check( 'way: mail link from the value', 'mailto:a@b.co' === $way( array( 'kind' => 'email', 'value' => 'a@b.co' ) )[3] );
	$check( 'way: WhatsApp from a number', 'https://wa.me/79000000000' === $way( array( 'kind' => 'whatsapp', 'value' => '+7 900 000-00-00' ) )[3] );
	$check( 'way: Telegram from @name', 'https://t.me/some_one' === $way( array( 'kind' => 'telegram', 'value' => '@some_one' ) )[3] );
	$check( 'way: bare domain gets https', 'https://example.com' === $way( array( 'kind' => 'site', 'value' => 'example.com' ) )[3] );
	$check( 'way: link only shows its host', 'github.com' === $way( array( 'kind' => 'link', 'link' => 'https://github.com/x' ) )[2] );
	$check( 'way: own label wins', 'Портфолио' === $way( array( 'kind' => 'site', 'value' => 'example.com', 'label' => 'Портфолио' ) )[1] );
	$check( 'way: unknown kind is a link', 'arrow-up-right' === $way( array( 'kind' => 'evil', 'link' => 'https://x.org' ) )[0] );
	$check( 'way: nothing to show', null === $way( array( 'kind' => 'phone', 'value' => '' ) ) );
}

// theme: page editor boxes change only the fields they show
if ( function_exists( 'iluhin_settings' ) ) {
	require_once get_template_directory() . '/inc/page-boxes.php';
	$base   = iluhin_settings();
	$posted = array(
		'services' => array( '__shown' => 1, 'card_title' => 'X', 'nav' => 'not shown here' ),
		'hero'     => array( 'first_name' => 'not in this page' ),
	);
	$merged = iluhin_page_box_merge( $base, $posted, 'services' );
	$check( 'boxes: a shown field changes', 'X' === $merged['services']['card_title'] );
	$check( 'boxes: a field the page lacks is kept', $base['services']['nav'] === $merged['services']['nav'] );
	$check( 'boxes: another section is kept', $base['hero'] === $merged['hero'] );
	$check( 'boxes: an emptied list empties', array() === $merged['services']['items'] );
	$check( 'boxes: a section not shown is skipped', $base['services'] === iluhin_page_box_merge( $base, array( 'services' => array( 'card_title' => 'X' ) ), 'services' )['services'] );
	$clean = iluhin_sanitize_settings( $merged );
	$check( 'boxes: defaults survive saving (names stay)', iluhin_get( 'hero', 'first_name' ) === $clean['hero']['first_name'] && '' !== $clean['hero']['first_name'] );
}

// theme: work dates typed any way read the same on the site
if ( function_exists( 'iluhin_work_date' ) ) {
	$check( 'date: dots', "12\u{00A0}мая\u{00A0}2026\u{00A0}г." === iluhin_work_date( '12.05.2026' ) );
	$check( 'date: slashes, short year', "9\u{00A0}янв.\u{00A0}2024\u{00A0}г." === iluhin_work_date( '09/01/24' ) );
	$check( 'date: dashes, old short year', "1\u{00A0}дек.\u{00A0}1998\u{00A0}г." === iluhin_work_date( '1-12-98' ) );
	$check( 'date: ISO', "29\u{00A0}сент.\u{00A0}2024\u{00A0}г." === iluhin_work_date( '2024-09-29' ) );
	$check( 'date: words stay', 'март 2016' === iluhin_work_date( 'март 2016' ) );
	$check( 'date: impossible date stays', '31.02.2024' === iluhin_work_date( '31.02.2024' ) );
}

// theme: the resume page's "Контакты" box and the photo box both edit the resume section
if ( function_exists( 'iluhin_resume_default_ways' ) ) {
	$base   = iluhin_settings();
	$row    = array( 'kind' => 'pinterest', 'value' => '', 'label' => '', 'link' => 'https://www.pinterest.com/iluhin/' );
	$posted = array( 'resume' => array( '__shown' => '1', 'photo' => '7', 'ways' => array( $row ) ) );
	$merged = iluhin_page_box_merge( $base, $posted, 'resume' );
	$check( 'resume boxes: photo and contacts both saved', '7' === $merged['resume']['photo'] && array( $row ) === $merged['resume']['ways'] );
	$check( 'resume boxes: emptied contacts empty', array() === iluhin_page_box_merge( $base, array( 'resume' => array( '__shown' => '1', 'photo' => '' ) ), 'resume' )['resume']['ways'] );
	$kinds = array_column( iluhin_resume_default_ways(), 'kind' );
	$check( 'resume contacts default: phone, mail, Telegram', array_slice( array( 'phone', 'email', 'telegram' ), 0, count( $kinds ) ) === $kinds );
	$way = iluhin_resume_way( $row );
	$check( 'resume contacts: Pinterest tile', 'pinterest' === $way[0] && 'www.pinterest.com' === $way[2] );
}

// theme: tariff page box
if ( function_exists( 'iluhin_tariff_relink' ) ) {
	$plans = array(
		array( 'name' => 'A', 'price' => '1', 'features' => 'x', 'featured' => true, 'page' => '/old/' ),
		array( 'name' => 'B', 'price' => '2', 'features' => 'y', 'featured' => false, 'page' => '' ),
	);
	$here  = static fn( $p ) => '/old/' === $p['page'];
	$out   = iluhin_tariff_relink( $plans, array( 'plan' => 1, 'was' => 0, 'row' => array( 'name' => 'A2', 'price' => '9', 'features' => 'z', 'featured' => '0' ) ), '/old/', $here );
	$check( 'tariff: the shown plan takes the edits', 'A2' === $out[0]['name'] && '9' === $out[0]['price'] && false === $out[0]['featured'] );
	$check( 'tariff: the chosen plan links to the page', '/old/' === $out[1]['page'] );
	$check( 'tariff: the old link lets go', '' === $out[0]['page'] );
	$check( 'tariff: "not chosen" only unlinks', '' === iluhin_tariff_relink( $plans, array( 'plan' => -1 ), '/old/', $here )[0]['page'] );
	$clean = iluhin_tariff_clean( array( 'lead' => '<b>hi</b>', 'shots' => array( array( 'image' => '7' ), array( 'image' => '0', 'title' => 'no image' ), 'junk' ) ) );
	$check( 'tariff: a screenshot without caption is kept', array( array( 'title' => '', 'image' => 7 ) ) === $clean['shots'] );
	$check( 'tariff: lead is plain text', 'hi' === $clean['lead'] );
	$check( 'tariff: junk meta is empty', array( 'lead' => '', 'look' => 'band', 'shots' => array(), 'works' => array() ) === iluhin_tariff_clean( 'x' ) );
	$check( 'tariff: a known slider look is kept', 'peek' === iluhin_tariff_clean( array( 'look' => 'peek' ) )['look'] );
	$check( 'tariff: an unknown slider look falls back', 'band' === iluhin_tariff_clean( array( 'look' => 'evil' ) )['look'] );
	$check( 'tariff: project ids are cleaned and unique', array( 'mira', 'ab12' ) === iluhin_tariff_clean( array( 'works' => array( 'mira', 'ab12', 'mira', '', array( 'x' ) ) ) )['works'] );
	$check( 'tariff: a deleted project drops out', array() === iluhin_dev_works( array( 'no-such-project' ) ) );
	$check( 'tariff: items carry a value of their plan', array( array( 'A', true, '' ), array( 'B', true, '1: 2' ), array( 'C', false, '' ), array( 'x:y', true, '' ) ) === iluhin_plan_items( array( 'features' => "A\nB: 1: 2\n-C: z\nx:y" ) ) );
	$check( 'tariff: label and value are escaped', false === strpos( iluhin_plan_label( array( '<i>', true, '<u>' ) ), '<i>' ) && false === strpos( iluhin_plan_label( array( '<i>', true, '<u>' ) ), '<u>' ) );
	$all = iluhin_tariffs_page_id();
	$check( 'tariffs: the page with all plans has its own boxes', ! $all || 'tariffs' === iluhin_page_kind( get_post( $all ) ) );
	$check( 'tariffs: without the page the link leads to the section', $all ? get_permalink( $all ) === iluhin_tariffs_url() : home_url( '/#prices' ) === iluhin_tariffs_url() );
}

// archive copy from a ZIP: only the files of a static site, never outside its folder
$check( 'zip: a page is kept', 'site/index.html' === iluhin_zip_entry_path( 'site/index.html' ) );
$check( 'zip: backslashes become slashes', 'a/b.css' === iluhin_zip_entry_path( 'a\\b.css' ) );
$check( 'zip: climbing out is dropped', '' === iluhin_zip_entry_path( '../evil.html' ) );
$check( 'zip: climbing out midway is dropped', '' === iluhin_zip_entry_path( 'a/../../evil.html' ) );
$check( 'zip: absolute path is dropped', '' === iluhin_zip_entry_path( '/etc/x.html' ) );
$check( 'zip: drive path is dropped', '' === iluhin_zip_entry_path( 'C:/x.html' ) );
$check( 'zip: php is dropped', '' === iluhin_zip_entry_path( 'send.php' ) );
$check( 'zip: php hidden as page is dropped', '' === iluhin_zip_entry_path( 'x.php.' ) );
$check( 'zip: .htaccess is dropped', '' === iluhin_zip_entry_path( 'site/.htaccess' ) );
$check( 'zip: Mac folder is dropped', '' === iluhin_zip_entry_path( '__MACOSX/site/._index.html' ) );
$check( 'zip: folder entry is dropped', '' === iluhin_zip_entry_path( 'site/' ) );
$check( 'zip: index is the shallowest', 'site/index.html' === iluhin_zip_index( array( 'site/news/index.html', 'site/index.html', 'site/a.html' ) ) );
$check( 'zip: a single page is the index', 'home.htm' === iluhin_zip_index( array( 'home.htm', 'a.css' ) ) );
$check( 'zip: no index among pages', '' === iluhin_zip_index( array( 'a.html', 'b.html' ) ) );
$check( 'zip: bridge goes after <head>', 0 === strpos( iluhin_zip_inject( '<html><head lang="ru"><title>x</title>' ), '<html><head lang="ru"><script>' ) );
$check( 'zip: bridge is added once', 1 === substr_count( iluhin_zip_inject( iluhin_zip_inject( '<head>' ) ), '/*iluhin-archive*/' ) );
$check( 'zip: page without head gets the bridge first', 0 === strpos( iluhin_zip_inject( '<p>x</p>' ), '<script>' ) );
$check( 'zip: root links point into the copy', '<img src="/up/c/1.jpg"><a href=\'/up/c/a.html\'><a href="//cdn.x/y.js">' === iluhin_zip_rebase( '<img src="/1.jpg"><a href=\'/a.html\'><a href="//cdn.x/y.js">', '/up/c/' ) );
$check( 'zip: root urls in styles point into the copy', 'a{background:url(/up/c/i.png)} b{background:url("//cdn/x.png")}' === iluhin_zip_rebase( 'a{background:url(/i.png)} b{background:url("//cdn/x.png")}', '/up/c/', true ) );
$check( 'zip: relative links stay', '<img src="img/1.jpg">' === iluhin_zip_rebase( '<img src="img/1.jpg">', '/up/c/' ) );
if ( class_exists( 'ZipArchive' ) ) {
	$tmp = get_temp_dir() . 'iluhin-zip-' . wp_generate_password( 6, false );
	wp_mkdir_p( $tmp );
	$za = new ZipArchive();
	$za->open( $tmp . '/t.zip', ZipArchive::CREATE );
	$za->addFromString( 'site/index.html', '<html><head></head><body><img src="/i.png"></body></html>' );
	$za->addFromString( 'site/i.png', 'png' );
	$za->addFromString( 'site/mail.php', '<?php echo 1;' );
	$za->addFromString( '../evil.html', 'x' );
	$za->close();
	$res = iluhin_zip_unpack( $tmp . '/t.zip', $tmp . '/out', '/arch/' );
	$check( 'zip: unpacks the site', is_array( $res ) && 'site/index.html' === $res['index'] && 2 === $res['files'] );
	$check( 'zip: php is not written', ! file_exists( $tmp . '/out/site/mail.php' ) );
	$check( 'zip: nothing lands outside', ! file_exists( $tmp . '/evil.html' ) );
	$page = (string) file_get_contents( $tmp . '/out/site/index.html' );
	$check( 'zip: page has the bridge and the root link moved', false !== strpos( $page, '/*iluhin-archive*/' ) && false !== strpos( $page, 'src="/arch/site/i.png"' ) );
	$bad = iluhin_zip_unpack( $tmp . '/t.zip.none', $tmp . '/out2', '/arch/' );
	$check( 'zip: a missing file is an error', is_wp_error( $bad ) );
	array_map( 'unlink', array_filter( array( $tmp . '/t.zip', $tmp . '/out/site/index.html', $tmp . '/out/site/i.png' ), 'file_exists' ) );
	@rmdir( $tmp . '/out/site' );
	@rmdir( $tmp . '/out' );
	@rmdir( $tmp );
} else {
	echo "skip zip unpack: no ZipArchive\n";
}

echo $fails ? "\n{$fails} failed\n" : "\nall passed\n";
