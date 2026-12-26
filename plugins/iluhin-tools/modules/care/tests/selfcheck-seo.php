<?php
/**
 * The search half of the self-check, run by selfcheck.php.
 *
 * @package IluhinTools
 */

defined( 'ABSPATH' ) || exit;

// ---------- addresses and redirects ----------
$h = 'https://x.ru';
$check( 'path: one form for every way to write an address', '/old' === icr_path( '/old/', $h ) && '/old' === icr_path( 'https://www.X.ru/old/#a', $h ) && '/old?a=1' === icr_path( '//x.ru/old/?a=1', $h ) && '/' === icr_path( '', $h ) );
$check( 'path: letters are readable', '/новости' === icr_path( '/%D0%BD%D0%BE%D0%B2%D0%BE%D1%81%D1%82%D0%B8/', $h ) );
$check( 'path: another site is not ours', null === icr_path( 'https://evil.ru/old', $h ) && null === icr_path( 'https://x.ru.evil.ru/old', $h ) );
$check( 'path: a site in a folder', '/a' === icr_path( '/blog/a/', 'https://x.ru/blog' ) && '/' === icr_path( '/blog', 'https://x.ru/blog' ) && '/blogger' === icr_path( '/blogger/', 'https://x.ru/blog' ) );

$add  = function ( $rules, $from, $to, $code = 301 ) use ( $h ) {
	return icr_redirect_add( $rules, $from, $to, $code, $h );
};
$goes = function ( $rules, $path ) use ( $h ) {
	$go = icr_redirect_answer( $rules, icr_path( $path, $h ), $h );
	return $go ? $go[1] . ' ' . $go[0] : '';
};
$rules = $add( array(), '/Old/', '/new/' );
$rules = $add( $rules, '/старая/', '/Новая страница/' );
$rules = $add( $rules, '/?p=5', '/five' );
$rules = $add( $rules, '/blog/*', '/news/*' );
$rules = $add( $rules, '/blog/keep/*', 'https://y.ru/k/*', 302 );
$rules = $add( $rules, '/gone', '', 410 );
$rules = $add( $rules, '/doc', '/files/a.pdf' );
$rules = $add( $rules, '/team', '/about/?x=1#team' );
$check( 'redirect: rules are taken', is_array( $rules ) && 8 === count( $rules ) );
$check( 'redirect: any case, slash or not, the query is kept', '301 https://x.ru/new/' === $goes( $rules, '/OLD' ) && '301 https://x.ru/new/?utm=1' === $goes( $rules, '/old/?utm=1' ) );
$check( 'redirect: Russian letters are encoded', '301 https://x.ru/' . rawurlencode( 'Новая страница' ) . '/' === $goes( $rules, '/' . rawurlencode( 'старая' ) . '/' ) );
$check( 'redirect: by the query, which is not carried on', '301 https://x.ru/five/' === $goes( $rules, '/?p=5' ) && '' === $goes( $rules, '/?p=6' ) );
$check( 'redirect: the star, the longest rule first', '301 https://x.ru/news/2020/a/' === $goes( $rules, '/blog/2020/a/' ) && '302 https://y.ru/k/z%20z' === $goes( $rules, '/blog/keep/z%20z' ) );
$check( 'redirect: removed page, file, anchor', '410 ' === $goes( $rules, '/gone/' ) && '301 https://x.ru/files/a.pdf' === $goes( $rules, '/doc' ) && '301 https://x.ru/about/?x=1#team' === $goes( $rules, '/team/?utm=2' ) );
$check( 'redirect: everything else is left alone', '' === $goes( $rules, '/' ) && '' === $goes( $rules, '/older' ) && '' === $goes( $rules, '/new/' ) );
$check( 'redirect: a visitor cannot choose the site', is_string( $add( array(), '/go/*', 'https://y.ru*' ) ) && 0 === strpos( substr( $goes( $add( array(), '/go*', '/*' ), '/go/evil.ru/' ), 4 ), 'https://x.ru/evil.ru' ) && 0 === strpos( substr( $goes( $add( array(), '/go*', '/*' ), '/go//evil.ru' ), 4 ), 'https://x.ru/' ) );
$check( 'redirect: no way to lock the owner out', is_string( $add( array(), '/wp-admin/', '/a' ) ) && is_string( $add( array(), '/wp*', '/a' ) ) && is_string( $add( array(), '/*', '/a' ) ) && is_string( $add( array(), '/', '/a' ) ) && '' === $goes( array( '/w*' => array( '/a', 301 ) ), '/wp-login.php' ) );
$check( 'redirect: circles are refused', is_string( $add( $rules, '/new', '/old' ) ) && is_string( $add( $rules, '/a', '/A/' ) ) && is_string( $add( $add( $rules, '/a', '/b' ), '/b', '/a' ) ) && is_string( $add( array(), '/c/*', '/c/d/*' ) ) );
$check( 'redirect: a section to its own page is not a circle', '301 https://x.ru/shop/' === $goes( $add( array(), '/shop/*', '/shop' ), '/shop/a' ) && '' === $goes( $add( array(), '/shop/*', '/shop' ), '/shop/' ) );
$two = array( '/b/c/*' => array( '/a/c/*', 301 ), '/a/*' => array( '/b/*', 301 ) );
$check( 'redirect: two crossing stars do not throw a visitor to and fro', '' === $goes( $two, '/a/c/1' ) && '' === $goes( $two, '/b/c/1' ) && '301 https://x.ru/b/z/' === $goes( $two, '/a/z' ) );
$check( 'redirect: circles through a star are refused in any order', is_string( $add( $add( array(), '/news/hello', '/blog/hello' ), '/blog/*', '/news/*' ) ) && is_string( $add( $add( array(), '/blog/*', '/news/*' ), '/news/hello', '/blog/hello' ) ) && is_string( $add( $add( array(), '/b/c/*', '/a/c/*' ), '/a/*', '/b/*' ) ) );
$check( 'redirect: WordPress in a folder of its own stays open', '' === $goes( array( '/wp/*' => array( '/', 301 ) ), '/wp/wp-login.php' ) && '' === $goes( array( '/wp/*' => array( '/', 301 ) ), '/wp/wp-admin/' ) && is_array( $add( array(), '/how-to/wp-login-tips/', '/a' ) ) );
$sub = icr_redirect_add( array(), '/blog/old', 'https://x.ru/blog/blog/new', 301, 'https://x.ru/blog' );
$check( 'redirect: a site in a folder, a page named like the folder', 'https://x.ru/blog/blog/new/' === icr_redirect_answer( $sub, '/old', 'https://x.ru/blog' )[0] );
$check( 'redirect: an anchor right after the site name', array( '/#c', 301 ) === $add( array(), '/a', 'https://x.ru#c' )['/a'] );
$check( 'redirect: bad addresses are refused', is_string( $add( array(), 'old', '/a' ) ) && is_string( $add( array(), '/a', '' ) ) && is_string( $add( array(), '/a', 'y.ru/b' ) ) && is_string( $add( array(), '/a', 'javascript:alert(1)' ) ) && is_string( $add( array(), '/a*b', '/c' ) ) && is_string( $add( array(), '/a', '/b/*' ) ) && is_string( $add( array(), 'https://y.ru/a', '/c' ) ) );

$keep = array( get_option( 'redirect_manager' ), get_option( ICR_REDIRECTS ) );
delete_option( ICR_REDIRECTS );
update_option( 'redirect_manager', array( array( 'from' => '/a/', 'to' => '/b/' ), array( 'from' => '/c', 'to' => 'https://evil.ru/' ), array( 'from' => '/d/*/e', 'to' => '/f' ), array( 'from' => '', 'to' => '' ), 'junk' ) );
$rows = icr_clearfy_rules();
$check( 'import: own, foreign and impossible rules are told apart', 3 === count( $rows ) && $rows[0]['own'] && '' === $rows[0]['wrong'] && ! $rows[1]['own'] && '' === $rows[1]['wrong'] && '' !== $rows[2]['wrong'] );
update_option( ICR_REDIRECTS, array( '/a' => array( '/b', 301 ) ) );
$check( 'import: what is here already is not offered', 2 === count( icr_clearfy_rules() ) );
foreach ( array( 'redirect_manager', ICR_REDIRECTS ) as $i => $name ) {
	false === $keep[ $i ] ? delete_option( $name ) : update_option( $name, $keep[ $i ] );
}

// ---------- missing pages ----------
$lost = function ( $uri ) use ( $h ) {
	return icr_lost_address( $uri, $h );
};
$check( '404: readers are written down', '/old-page' === $lost( '/old-page/?utm=1' ) && '/?p=77' === $lost( '/?p=77' ) && '/фото.jpg' === $lost( '/%D1%84%D0%BE%D1%82%D0%BE.jpg' ) && '/administration' === $lost( '/administration/' ) );
$check( '404: probes are not', '' === $lost( '/wp-content/plugins/x/readme.txt' ) . $lost( '/.env' ) . $lost( '/.well-known/x' ) . $lost( '/shell.php' ) . $lost( '/a/backup.zip' ) . $lost( '/favicon.ico' ) . $lost( '/admin' ) . $lost( "/a%00b" ) . $lost( '/%FF' ) . $lost( '/<script>' ) . $lost( '/blog/*' ) . $lost( '/about%3Fx' ) . $lost( '/' . str_repeat( 'a', 1100 ) ) );
$table = icr_lost_name();
$rows  = $wpdb->get_results( "SELECT * FROM $table", ARRAY_A );
$wpdb->query( "DELETE FROM $table" );
icr_lost_add( '/Привет', 'https://ya.ru/?q=1' );
icr_lost_add( '/привет', 'javascript:alert(1)' );
$row = $wpdb->get_row( "SELECT * FROM $table" );
$check( '404: one address is one row, a bad referrer is dropped', 2 === (int) $row->hits && '/Привет' === $row->url && 'https://ya.ru/?q=1' === $row->ref );
for ( $i = 0; $i < 60; $i++ ) {
	icr_lost_add( "/flood-$i", '', 40 );
}
$check( '404: a flood does not grow the table or push out what is asked for often', 40 >= (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" ) && 2 === (int) $wpdb->get_var( "SELECT hits FROM $table WHERE url = '/Привет'" ) );
$wpdb->query( "DELETE FROM $table" );
foreach ( $rows as $row ) {
	$wpdb->insert( $table, $row );
}

// ---------- settings ----------
$set( array() );
$out = icr_sanitize( array( '_page' => 'seo', 'seo_meta' => '1', 'home_title' => " A <b>b</b> \n c", 'who' => 'alien', 'who_links' => "https://vk.com/a\r\nhttps://vk.com/a ftp://x.ru javascript:alert(1)\nhttps://мой.рф/я" ) );
$check( 'settings: search fields are cleaned', true === $out['seo_meta'] && 'A b c' === $out['home_title'] && 'person' === $out['who'] && "https://vk.com/a\nhttps://мой.рф/я" === $out['who_links'] );
$check( 'settings: a second save changes nothing', icr_sanitize( $out ) === $out );
$check( 'settings: the two halves do not mix', isset( icr_switches( 'care' )['xmlrpc'], icr_switches( 'seo' )['log404'], icr_switches( 'seo' )['sitemap'] ) && ! isset( icr_switches( 'care' )['sitemap'] ) && ! isset( icr_switches( 'seo' )['scan'] ) );

// ---------- what a page prints ----------
$new  = function ( array $post, array $meta = array() ) {
	$id = wp_insert_post( $post + array( 'post_status' => 'publish', 'post_type' => 'post', 'post_author' => 1 ) );
	foreach ( $meta as $key => $value ) {
		update_post_meta( $id, ICR_META[ $key ], $value );
	}
	return $id;
};
$head = function ( $vars ) {
	global $wp_query, $wp_the_query, $post;
	$wp_query     = new WP_Query( $vars ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- plays a page
	$wp_query->is_home = $wp_query->is_home || ! array_diff_key( $vars, array( 'posts_per_page' => 1, 'paged' => 1 ) ); // WordPress has no home page in the admin
	$wp_the_query = $wp_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	$post         = $wp_query->post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	ob_start();
	do_action( 'wp_head' );
	$html = ob_get_clean();
	preg_match( '~<meta name="description" content="([^"]*)"~', $html, $desc );
	preg_match( '~<script type="application/ld\+json">(.*?)</script>~s', $html, $json );
	preg_match( "~<meta name='robots' content='([^']*)'~", $html, $robots );
	return array( 'title' => wp_get_document_title(), 'desc' => $desc ? html_entity_decode( $desc[1], ENT_QUOTES ) : null, 'json' => $json ? json_decode( $json[1], true ) : null, 'robots' => $robots ? $robots[1] : '', 'html' => $html );
};
$all   = array( 'seo_meta' => true, 'noindex' => true, 'schema' => true, 'sitemap' => true, 'home_title' => 'Дом & сад', 'home_desc' => 'Про "дом"', 'who' => 'org', 'who_name' => 'ООО Ромашка', 'who_links' => 'https://vk.com/a' );
$text  = '<!-- wp:paragraph --><p>Первый абзац.</p><p>Второй &amp; длинный. ' . str_repeat( 'слово ', 60 ) . '</p>[gallery]<!-- /wp:paragraph -->';
$plain = $new( array( 'post_title' => 'Обычная', 'post_content' => $text ) );
$own   = $new( array( 'post_title' => 'Своя </script><b>x</b>', 'post_content' => $text ), array( 'title' => 'Мой "заголовок"', 'desc' => 'Моё описание' ) );
$dark  = $new( array( 'post_title' => 'Скрытая', 'post_content' => $text ), array( 'noindex' => '1' ) );
$lock  = $new( array( 'post_title' => 'Под паролем', 'post_content' => 'Тайна', 'post_password' => 'x' ) );
$sheet = $new( array( 'post_title' => 'Страница', 'post_type' => 'page', 'post_content' => '' ) );

$set( array() );
$was = $head( array( 'p' => $own ) );
$check( 'page: switched off, nothing changes', false === strpos( $was['title'], 'Мой' ) && null === $was['json'] && 'Моё описание' !== $was['desc'] );
$set( $all );
$a = $head( array( 'p' => $plain ) );
$check( 'page: the description comes from the text', 0 === strpos( (string) $a['desc'], 'Первый абзац. Второй & длинный.' ) && mb_strlen( $a['desc'] ) <= 161 );
$graph = array_column( (array) $a['json']['@graph'], null, '@type' );
$check( 'line: links and bold text leave no spaces', 'Сайт быстрый, простой. Привет' === icr_seo_line( '<p>Сайт <a href="/">быстрый</a>, простой.</p><p><b>П</b>ривет</p>' ) );
$short = function () {
	return 2;
};
add_filter( 'excerpt_length', $short, 999 );
$check( 'line: a short excerpt of the theme does not shorten the description', 100 < mb_strlen( icr_seo_excerpt( get_post( $plain ) ) ) );
remove_filter( 'excerpt_length', $short, 999 );
$check( 'page: Schema.org names the owner, the site, the article and the way', isset( $graph['Organization'], $graph['WebSite'], $graph['BlogPosting'], $graph['BreadcrumbList'] ) && 'ООО Ромашка' === $graph['Organization']['name'] && array( 'https://vk.com/a' ) === $graph['Organization']['sameAs'] && 'Обычная' === $graph['BlogPosting']['headline'] );
$b = $head( array( 'p' => $own ) );
$check( 'page: typed title and description win', 'Мой &quot;заголовок&quot;' === $b['title'] && 'Моё описание' === $b['desc'] && 1 === substr_count( $b['html'], 'name="description"' ) );
$check( 'page: a title with a closing tag does not break the markup', 'Своя x' === array_column( (array) $b['json']['@graph'], null, '@type' )['BlogPosting']['headline'] );
$c = $head( array( 'p' => $dark ) );
$check( 'page: hidden from the search, without markup', false !== strpos( $c['robots'], 'noindex' ) && null === $c['json'] );
$check( 'page: an ordinary one is not hidden', false === strpos( $a['robots'], 'noindex' ) );
$d = $head( array( 'p' => $lock ) );
$check( 'page: the text behind a password is not told', false === strpos( $d['html'], 'Тайна' ) && null === $d['desc'] );
$e = $head( array( 'page_id' => $sheet ) );
$check( 'page: an empty page has no description, not a common one', null === $e['desc'] );
$draft = $new( array( 'post_title' => 'Черновик-родитель', 'post_type' => 'page', 'post_status' => 'draft' ) );
$child = $new( array( 'post_title' => 'Дочерняя', 'post_type' => 'page', 'post_parent' => $draft, 'post_content' => $text ) );
$check( 'page: the title of a draft parent stays secret', false === strpos( $head( array( 'page_id' => $child ) )['html'], 'Черновик' ) );
$check( 'page: an author archive is hidden', false !== strpos( $head( array( 'author' => 1 ) )['robots'], 'noindex' ) );
$f = $head( array( 'posts_per_page' => 5 ) );
$check( 'home: its own title and description', 'Дом &amp; сад' === $f['title'] && 'Про "дом"' === $f['desc'] );
$check( 'home: page two does not repeat them', 'Дом &amp; сад' !== $head( array( 'paged' => 2 ) )['title'] );
$cat = wp_insert_term( 'Рубрика ' . wp_rand(), 'category', array( 'description' => 'Про рубрику' ) )['term_id'];
$check( 'category: its description', 'Про рубрику' === $head( array( 'cat' => $cat ) )['desc'] );
update_term_meta( $cat, ICR_META['title'], 'Название рубрики' );
update_term_meta( $cat, ICR_META['noindex'], '1' );
$g = $head( array( 'cat' => $cat ) );
$check( 'category: typed title, hidden', 'Название рубрики' === $g['title'] && false !== strpos( $g['robots'], 'noindex' ) );

// ---------- the sitemap ----------
$listed = function ( $class, $kind ) {
	add_action( 'pre_get_posts', 'icr_seo_sitemap_query' );
	$list = array_column( ( new $class() )->get_url_list( 1, $kind ), 'loc' );
	remove_action( 'pre_get_posts', 'icr_seo_sitemap_query' );
	return $list;
};
wp_set_object_terms( $plain, array( $cat ), 'category' );
$urls = $listed( 'WP_Sitemaps_Posts', 'post' );
$check( 'sitemap: open posts only', in_array( get_permalink( $plain ), $urls, true ) && ! in_array( get_permalink( $dark ), $urls, true ) && ! in_array( get_permalink( $lock ), $urls, true ) );
$check( 'sitemap: a hidden category is left out', ! in_array( get_term_link( $cat ), $listed( 'WP_Sitemaps_Taxonomies', 'category' ), true ) );
delete_term_meta( $cat, ICR_META['noindex'] );
$check( 'sitemap: an open one is there', in_array( get_term_link( $cat ), $listed( 'WP_Sitemaps_Taxonomies', 'category' ), true ) );
$check( 'sitemap: no list of authors', false === apply_filters( 'wp_sitemaps_add_provider', new WP_Sitemaps_Users(), 'users' ) );
$front = get_option( 'page_on_front' );
update_post_meta( $sheet, ICR_META['noindex'], '1' );
update_option( 'page_on_front', $sheet );
$check( 'sitemap: a page made the front one is no longer hidden', ! metadata_exists( 'post', $sheet, ICR_META['noindex'] ) );
update_option( 'page_on_front', $front );

// ---------- switched off and on ----------
icr_stop();
$check( 'module: switched off, leaves no task', ! wp_next_scheduled( 'icr_daily' ) && false === get_option( 'icr_version' ) && false !== get_option( ICR_OPTION ) );
icr_install();
$check( 'module: switched on again', ICR_MODULE === get_option( 'icr_version' ) && $wpdb->get_var( "SHOW TABLES LIKE '$table'" ) === $table );
$check( 'module: deleting the old separate plugin is guarded', has_action( 'pre_uninstall_plugin' ) );

// ---------- the editor ----------
wp_set_current_user( 1 );
$post_was = $_POST;
$send     = function ( $id, array $look, $nonce = null ) {
	$_POST = wp_slash( array( 'post_ID' => $id, 'icr_look' => $look, 'icr_look_nonce' => null === $nonce ? wp_create_nonce( 'icr_look' ) : $nonce ) );
	wp_update_post( array( 'ID' => $id ) );
	return array( get_post_meta( $id, ICR_META['title'], true ), get_post_meta( $id, ICR_META['desc'], true ), get_post_meta( $id, ICR_META['noindex'], true ) );
};
$check( 'editor: fields are saved as typed', array( 'C:\\a "b"', 'две строки', '1' ) === $send( $plain, array( 'title' => 'C:\\a "b"', 'desc' => "две\nстроки", 'noindex' => '1' ) ) );
$check( 'editor: a forged form changes nothing', '' !== $send( $plain, array( 'title' => 'x' ), 'bad' )[2] );
$check( 'editor: emptied fields are deleted', array( '', '', '' ) === $send( $plain, array( 'title' => '', 'desc' => ' ' ) ) && ! metadata_exists( 'post', $plain, ICR_META['noindex'] ) );
$_POST = $post_was;
ob_start();
icr_editor_post( get_post( $own ) );
$form = ob_get_clean();
$check( 'editor: the box shows what is saved', false !== strpos( $form, 'value="Мой &quot;заголовок&quot;"' ) && false !== strpos( $form, '>Моё описание</textarea>' ) && false === strpos( $form, '</script>' ) );

// ---------- every tab draws ----------
foreach ( icr_tabs() as $tab => $item ) {
	$_GET = array( 'page' => 'icr', 'tab' => $tab );
	ob_start();
	icr_page();
	$html = ob_get_clean();
	$check( "screen: $tab", false !== strpos( $html, 'itk-main' ) && false !== strpos( $html, 'aria-current="page"' ) && false === strpos( $html, 'Warning' ) );
}

wp_delete_term( $cat, 'category' );
foreach ( array( $plain, $own, $dark, $lock, $sheet, $draft, $child ) as $id ) {
	wp_delete_post( $id, true );
}
