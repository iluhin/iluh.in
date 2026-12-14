<?php
/**
 * Self-check of the pure logic. Run inside a local WordPress (e.g. Playground):
 * open /wp-content/plugins/iluhin-tools/modules/translate/tests/selfcheck.php. Never deployed.
 *
 * @package   IluhinTranslate
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

require dirname( __DIR__, 6 ) . '/wp-load.php';
header( 'Content-Type: text/plain; charset=utf-8' );

$fails = 0;
$check = function ( $name, $ok ) use ( &$fails ) {
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fails += $ok ? 0 : 1;
};

// Long content splits at blank lines and joins back byte for byte.
$text = '';
for ( $i = 0; $i < 300; $i++ ) {
	$text .= "<!-- wp:paragraph -->\n<p>Абзац номер $i, в нём достаточно текста.</p>\n<!-- /wp:paragraph -->" . ( 0 === $i % 7 ? "\n\n\n" : "\n\n" );
}
list( $chunks, $seps ) = ilt_split( $text, 2000 );
$check( 'split makes several parts', count( $chunks ) > 5 );
$check( 'every part fits the limit', max( array_map( 'strlen', $chunks ) ) <= 2000 );
$check( 'join restores the text exactly', ilt_join( $chunks, $seps ) === $text );
list( $one ) = ilt_split( 'короткий' );
$check( 'short text stays whole', array( 'короткий' ) === $one );

// Batches.
$batches = ilt_batches( array_fill( 0, 95, 'слово' ) );
$check( 'batches hold at most 40 items', 3 === count( $batches ) && 40 === count( $batches[0] ) );

// Background run: the queue order, the pause after errors in a row, the next day.
$mk = function ( $id, $type, $date ) {
	return (object) array( 'ID' => $id, 'post_type' => $type, 'post_date_gmt' => $date );
};
$order = ilt_bulk_sort( array( $mk( 1, 'post', '2020-01-01' ), $mk( 2, 'portfolio', '2019-01-01' ), $mk( 3, 'post', '2026-01-01' ), $mk( 4, 'page', '2015-01-01' ) ) );
$check( 'queue: pages, works, then posts from the newest', array( 4, 2, 3, 1 ) === $order );
$now = gmmktime( 21, 30, 0, 12, 14, 2026 );
$check( 'next day starts ten minutes after UTC midnight', gmmktime( 0, 10, 0, 12, 15, 2026 ) === ilt_bulk_next_day( $now ) );
$s = ilt_bulk_failed( ilt_bulk_failed( array( 'fails' => 0, 'skip' => array(), 'until' => 0, 'note' => '' ), 'x', 7 ), 'x', 8 );
$check( 'two errors skip their posts but do not pause', 0 === $s['until'] && array( 7, 8 ) === $s['skip'] );
$s = ilt_bulk_failed( $s, 'limit', 9 );
$check( 'the third error in a row pauses until the next day', $s['until'] > time() && 0 === $s['fails'] && array() === $s['skip'] && 'limit' === $s['note'] );

// Parsing the AI answer.
$check( 'parse plain json', array( 'a', 'b' ) === ilt_parse_translations( '{"translations":["a","b"]}', 2 ) );
$check( 'parse fenced json', array( 'a' ) === ilt_parse_translations( "```json\n{\"translations\":[\"a\"]}\n```", 1 ) );
$check( 'wrong count is an error', is_wp_error( ilt_parse_translations( '{"translations":["a"]}', 2 ) ) );

// Addresses.
$saved = get_option( ILT_OPTION );
update_option( ILT_OPTION, array_merge( ilt_settings(), array( 'languages' => "en English\nde Deutsch" ) ) );
$home = untrailingslashit( get_option( 'home' ) );
$check( 'adds prefix', $home . '/en/blog/' === ilt_localize_url( $home . '/blog/', 'en' ) );
$check( 'switches prefix', $home . '/de/blog/?x=1#y' === ilt_localize_url( $home . '/en/blog/?x=1#y', 'de' ) );
$check( 'removes prefix', $home . '/blog/' === ilt_localize_url( $home . '/en/blog/', 'ru' ) );
$check( 'home page', $home . '/en/' === ilt_localize_url( $home, 'en' ) );
$check( 'files stay', $home . '/wp-content/a.jpg' === ilt_localize_url( $home . '/wp-content/a.jpg', 'en' ) );
$check( 'other sites stay', 'https://example.com/x/' === ilt_localize_url( 'https://example.com/x/', 'en' ) );
$check( 'anchors stay', '#contact' === ilt_localize_url( '#contact', 'en' ) );
$check( 'real files stay', $home . '/cv.pdf' === ilt_localize_url( $home . '/cv.pdf', 'en' ) );
$check( 'words starting like a code stay', $home . '/en/english/' === ilt_localize_url( $home . '/english/', 'en' ) );
$check( 'language list ignores junk', array( 'en' => 'English' ) === ilt_clean_languages( "en English\nru Русский\nbad\nen Again" ) );

// Page translation with a known dictionary.
$GLOBALS['ilt_lang']           = 'en';
$GLOBALS['ilt_dicts']['en']    = array(
	md5( 'Привет' )        => array( 's' => 'Привет', 't' => 'Hello', 'e' => false ),
	md5( 'Фото "Ильи"' )   => array( 's' => 'Фото "Ильи"', 't' => 'Photo of "Ilya"', 'e' => false ),
);
$html = '<html><head><title>Привет</title><script>var a="Привет";</script></head><body><p> Привет </p><!--ilt:skip--><p>Текст записи</p><!--ilt:skip--><p>Вложенный</p><!--/ilt:skip--><p>Хвост записи</p><!--/ilt:skip--><img alt="Фото &quot;Ильи&quot;"><a href="' . $home . '/blog/">Новое</a><a data-ilt-keep title="Русский" href="' . $home . '/">RU</a></body></html>';
$out  = ilt_translate_html( $html );
$check( 'text node translated, spaces kept', false !== strpos( $out, '<p> Hello </p>' ) );
$check( 'title translated', false !== strpos( $out, '<title>Hello</title>' ) );
$check( 'script untouched', false !== strpos( $out, 'var a="Привет";' ) );
$check( 'attribute translated and escaped', false !== strpos( $out, 'alt="Photo of &quot;Ilya&quot;"' ) );
$check( 'site link localized', false !== strpos( $out, 'href="' . $home . '/en/blog/"' ) );
$check( 'switcher link kept', false !== strpos( $out, 'data-ilt-keep title="Русский" href="' . $home . '/"' ) );
$check( 'post text left whole', false !== strpos( $out, '<p>Текст записи</p>' ) && ! isset( $GLOBALS['ilt_new'][ md5( 'Текст записи' ) ] ) && ! isset( $GLOBALS['ilt_new'][ md5( 'Хвост записи' ) ] ) && false === strpos( $out, 'ilt:skip' ) );
$check( 'unknown text queued', isset( $GLOBALS['ilt_new'][ md5( 'Новое' ) ] ) );
$GLOBALS['ilt_new'] = array();

// Editor box: an untouched textarea comes back with CRLF and must not count as a hand edit.
require_once ILT_DIR . '/inc/metabox.php';
$shown = "<p>a</p>\n<p>b</p>";
$check( 'untouched textarea is not an edit', ! ilt_box_changed( ilt_box_value( "<p>a</p>\r\n<p>b</p>" ), md5( $shown ), $shown ) );
$check( 'real change is an edit', ilt_box_changed( ilt_box_value( '<p>c</p>' ), md5( $shown ), $shown ) );

// Services: fixed addresses, own fields per service, old flat settings moved to their service.
update_option( ILT_OPTION, array( 'provider' => 'gemini', 'services' => array() ) );
$check( 'gemini address is fixed', 'https://generativelanguage.googleapis.com/v1beta/openai' === ilt_base_url() );
update_option( ILT_OPTION, array( 'provider' => 'openai', 'services' => array( 'openai' => array( 'url' => 'https://api.deepseek.com/v1/' ) ) ) );
$check( 'custom address comes from its tab', 'https://api.deepseek.com/v1' === ilt_base_url() );
update_option( ILT_OPTION, array( 'provider' => 'openai', 'api_key' => 'k1', 'model' => '@cf/openai/gpt-oss-120b', 'base_url' => 'https://api.cloudflare.com/client/v4/accounts/abc123/ai/v1' ) );
$check( 'old cloudflare settings become the cloudflare tab', 'cloudflare' === ilt_opt( 'provider' ) && 'k1' === ilt_api_key() && 'https://api.cloudflare.com/client/v4/accounts/abc123/ai/v1' === ilt_base_url() );
$two = ilt_sanitize_settings( array( 'provider' => 'anthropic', 'services' => array( 'anthropic' => array( 'key' => 'k2', 'model' => '' ) ), 'languages' => 'en English' ) );
$check( 'other service keeps its key', 'k1' === $two['services']['cloudflare']['key'] && 'abc123' === $two['services']['cloudflare']['account'] );
$check( 'new service gets its key and starting model', 'k2' === $two['services']['anthropic']['key'] && 'claude-opus-5-5' === $two['services']['anthropic']['model'] );
$forgot = ilt_sanitize_settings( array( 'provider' => 'cloudflare', 'services' => array( 'cloudflare' => array( 'forget' => '1' ) ), 'languages' => 'en English' ) );
$check( 'forget removes only that key', '' === $forgot['services']['cloudflare']['key'] );
$check( 'chat-format services share one request', ilt_is_openai_style( 'cloudflare' ) && ilt_is_openai_style( 'gemini' ) && ! ilt_is_openai_style( 'anthropic' ) && ! ilt_is_openai_style( 'test' ) );
update_option( ILT_OPTION, array( 'provider' => 'cloudflare', 'services' => array( 'cloudflare' => array( 'key' => 'k', 'account' => 'abc' ) ) ) );
$sent = null;
add_filter( 'pre_http_request', $spy = function ( $pre, $args, $url ) use ( &$sent ) { $sent = $url; return new WP_Error( 'spy', 'stopped' ); }, 10, 3 );
ilt_ai_request( array( 'x' ), 'en' );
remove_filter( 'pre_http_request', $spy, 10 );
$check( 'cloudflare goes to its own chat address', 'https://api.cloudflare.com/client/v4/accounts/abc/ai/v1/chat/completions' === $sent );
$body = null;
add_filter( 'pre_http_request', $spy = function ( $pre, $args ) use ( &$body ) { $body = json_decode( $args['body'], true ); return new WP_Error( 'spy', 'stopped' ); }, 10, 2 );
ilt_ai_request( array( 'x' ), 'en' );
remove_filter( 'pre_http_request', $spy, 10 );
$check( 'cloudflare is asked for long answers, not its 256-token default', 8192 === $body['max_tokens'] );
$check( 'a cut answer is about the text, a refused request about the service', ! ilt_is_service_error( new WP_Error( 'ilt_long', 'x' ) ) && ilt_is_service_error( new WP_Error( 'ilt_api', 'x' ) ) );
// Plan: languages from checkboxes plus typed lines, hourly and daily limits.
$langs = ilt_picked_languages( array( 'lang_pick' => array( 'zh', 'en', 'xx' ), 'lang_extra' => "sv Svenska\nen Other" ) );
$check( 'ticked languages in catalog order, then typed ones', array( 'en' => 'English', 'zh' => '中文', 'sv' => 'Svenska' ) === $langs );
$q   = array( 'hn' => 5, 'dn' => 5 );
$now = gmmktime( 10, 20, 0, 12, 14, 2026 );
$check( 'under the limits nothing waits', 0 === ilt_quota_until( $q, 6, 10, $now ) && 0 === ilt_quota_until( $q, 0, 0, $now ) );
$check( 'hourly limit waits for the next hour', gmmktime( 11, 1, 0, 12, 14, 2026 ) === ilt_quota_until( $q, 5, 0, $now ) );
$check( 'daily limit waits for tomorrow', ilt_quota_until( $q, 0, 5, $now ) > $now + HOUR_IN_SECONDS && ilt_quota_until( $q, 0, 5, $now ) <= $now + DAY_IN_SECONDS + 60 );
$plan = ilt_sanitize_settings( array( 'types' => array( '', 'page', 'nope' ), 'since' => '1500', 'per_day' => '30', 'lang_pick' => array( 'en' ) ) );
$check( 'plan fields are cleaned', array( 'page' ) === $plan['types'] && 0 === $plan['since'] && 30 === $plan['per_day'] && 'en English' === $plan['languages'] );
$check( 'help links are escaped', '<a href="https://x.test/a" target="_blank" rel="noopener noreferrer">X &amp; Y</a> &lt;b&gt;' === ilt_rich( '[X & Y](https://x.test/a) <b>' ) );

// Test provider keeps markup.
$check( 'fake translation keeps tags', '<p>[EN] Текст</p>' === ilt_fake_translation( '<p>Текст</p>', 'en' ) );

update_option( ILT_OPTION, $saved );
echo $fails ? "\n$fails FAILED\n" : "\nall passed\n";
