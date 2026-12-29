<?php
/**
 * Self-check of the shortcodes. Run inside a local WordPress (e.g. Playground):
 * open /wp-content/plugins/iluhin-tools/modules/shortcodes/tests/selfcheck.php. Never deployed.
 *
 * @package   IluhinShortcodes
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

require dirname( __DIR__, 6 ) . '/wp-load.php';
header( 'Content-Type: text/plain; charset=utf-8' );

$fails = 0;
$check = function ( $name, $ok ) use ( &$fails ) {
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fails += $ok ? 0 : 1;
};

// Helpers.
$check( 'youtube id from watch url', 'dQw4w9WgXcQ' === ilus_youtube_id( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10' ) );
$check( 'youtube id from short url', 'dQw4w9WgXcQ' === ilus_youtube_id( 'https://youtu.be/dQw4w9WgXcQ' ) );
$check( 'youtube id from shorts url', 'dQw4w9WgXcQ' === ilus_youtube_id( 'https://youtube.com/shorts/dQw4w9WgXcQ' ) );
$check( 'youtube bare id', 'dQw4w9WgXcQ' === ilus_youtube_id( 'dQw4w9WgXcQ' ) );
$check( 'not youtube gives nothing', '' === ilus_youtube_id( 'https://vimeo.com/123' ) );
$check( 'column 1/3', abs( ilus_column_width( '1/3' ) - 33.3333 ) < 0.001 );
$check( 'column bad size is half', 50 === ilus_column_width( 'wide' ) );
$check( 'colour must be hex', '' === ilus_color( 'red;background:url(x)' ) && '#ffb627' === ilus_color( '#ffb627' ) );
$check( 'list marker from su syntax', 'check' === ilus_list_marker( 'icon: check' ) );

// Rendering.
$btn = do_shortcode( '[ilu_button url="javascript:alert(1)" style="ghost" size="9"]Go[/ilu_button]' );
$check( 'button drops javascript urls', false === strpos( $btn, 'javascript' ) );
$check( 'button maps su sizes and styles', false !== strpos( $btn, 'ilus-btn--ghost' ) && false !== strpos( $btn, 'ilus-btn--l' ) );
$check( 'button text not double wrapped', false !== strpos( $btn, '<span>Go</span>' ) );

$callout = do_shortcode( '[ilu_text_callout type="success" animation="wave" background="#237742" radius="12"]Готово &amp; проверено[/ilu_text_callout]' );
$check( 'text callout renders its type, motion and custom appearance', false !== strpos( $callout, 'ilus-text-callout--success ilus-text-callout--filled' ) && false !== strpos( $callout, 'data-ilus-text-motion="wave"' ) && false !== strpos( $callout, '--ilus-text-bg:#237742;--ilus-text-radius:12px;' ) && false !== strpos( $callout, 'Готово &amp; проверено' ) );
$check( 'existing text callouts play once by default', false !== strpos( $callout, 'data-ilus-text-repeat="1" data-ilus-text-pause="1000"' ) );
$loop = do_shortcode( '[ilu_text_callout animation="pulse" repeat="0" pause="350"]Текст[/ilu_text_callout]' );
$check( 'text callout keeps an infinite repeat and custom pause', false !== strpos( $loop, 'data-ilus-text-repeat="0" data-ilus-text-pause="350"' ) );
$loop = do_shortcode( '[ilu_text_callout animation="pulse" repeat="-1" pause="-100"]Текст[/ilu_text_callout]' );
$check( 'invalid repeat does not start an infinite animation', false !== strpos( $loop, 'data-ilus-text-repeat="1" data-ilus-text-pause="0"' ) );
$original = do_shortcode( '[ilu_text_callout animation="classic_wave" repeat="2" pause="350"]Текст[/ilu_text_callout]' );
$check( 'original text motion supports repeat and pause', false !== strpos( $original, 'data-ilus-text-motion="classic_wave" data-ilus-text-repeat="2" data-ilus-text-pause="350"' ) );
$callout = do_shortcode( '[ilu_text_callout type="bad" animation="bad" fill="no" background="red" radius="30"]<b>Текст</b>[/ilu_text_callout]' );
$check( 'text callout falls back to info and works without fill or motion', '<span class="ilus-text-callout ilus-text-callout--info">Текст</span>' === $callout );
$check( 'empty text callout renders nothing', '' === do_shortcode( '[ilu_text_callout]' ) );

$tabs = do_shortcode( '[ilu_tabs active="2"][ilu_tab title="A"]one[/ilu_tab][ilu_tab title="B"]two[/ilu_tab][/ilu_tabs]' );
$check( 'tabs build two tab buttons', 2 === substr_count( $tabs, 'role="tab"' ) );
$check( 'second tab active', 1 === preg_match( '#aria-selected="true"[^>]*>B<#', $tabs ) );
$check( 'one panel hidden', 1 === substr_count( $tabs, ' hidden' ) );
$check( 'tab stack is empty after use', empty( $GLOBALS['ilus_tabs'] ) );

$acc = do_shortcode( '[ilu_accordion][ilu_spoiler title="Q1"]A1[/ilu_spoiler][ilu_spoiler title="Q2" open="yes"]A2[/ilu_spoiler][/ilu_accordion]' );
preg_match_all( '#name="([^"]+)"#', $acc, $m );
$check( 'accordion spoilers share one name', 2 === count( $m[1] ) && $m[1][0] === $m[1][1] );
$check( 'open spoiler stays open', 1 === substr_count( $acc, ' open' ) );
$check( 'lone spoiler has no group', false === strpos( do_shortcode( '[ilu_spoiler]x[/ilu_spoiler]' ), 'name=' ) );

$tip = do_shortcode( '[ilu_tooltip text="<script>x</script><b>ok</b>"]word[/ilu_tooltip]' );
$check( 'tooltip strips scripts', false === strpos( $tip, '<script' ) && false !== strpos( $tip, '<b>ok</b>' ) );

$wrapped = do_shortcode( wpautop( "[ilu_note]\nТекст\n[/ilu_note]" ) );
$check( 'note has no stray paragraph tags', false === strpos( $wrapped, '<div class="ilus-note ilus-note--info"></p>' ) );

$check( 'su_ alias works when Shortcodes Ultimate is off', shortcode_exists( 'su_button' ) );
$check( 'video uses nocookie domain', false !== strpos( do_shortcode( '[ilu_youtube url="https://youtu.be/dQw4w9WgXcQ"]' ), 'youtube-nocookie.com/embed/dQw4w9WgXcQ' ) );

$lb = do_shortcode( '[su_lightbox src="https://example.com/a.jpg" type="image" mobile="yes"]<img src="https://example.com/a.jpg">[/su_lightbox]' );
$check( 'lightbox wraps content in a link to the image', false !== strpos( $lb, 'href="https://example.com/a.jpg"' ) && false !== strpos( $lb, 'data-ilus-lightbox="image"' ) && false !== strpos( $lb, '<img' ) );
$check( 'lightbox drops javascript src', false === strpos( do_shortcode( '[ilu_lightbox src="javascript:alert(1)"]x[/ilu_lightbox]' ), 'javascript' ) );
// A YouTube address on its own line gets the player without asking YouTube, even after a failed request was stored.
$embed_id = wp_insert_post( array( 'post_title' => 'embed', 'post_status' => 'publish', 'post_content' => 'x' ) );
$embed    = function ( $url ) use ( $embed_id ) {
	$GLOBALS['post'] = get_post( $embed_id );
	update_post_meta( $embed_id, '_oembed_' . md5( $url . serialize( wp_embed_defaults( $url ) ) ), '{{unknown}}' );
	return $GLOBALS['wp_embed']->autoembed( "<div class=\"wp-block-embed__wrapper\">\n$url\n</div>" );
};
foreach ( array( 'https://youtu.be/dQw4w9WgXcQ', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10', 'https://m.youtube.com/shorts/dQw4w9WgXcQ' ) as $url ) {
	$check( 'embed: player for ' . $url, false !== strpos( $embed( $url ), 'youtube-nocookie.com/embed/dQw4w9WgXcQ' ) );
}
$check( 'embed: other sites are left to WordPress', false === strpos( $embed( 'https://vimeo.com/123' ), 'ilus-video' ) );
$check( 'embed: a playlist is left to WordPress', false === strpos( $embed( 'https://www.youtube.com/playlist?list=PL123' ), 'ilus-' ) );
wp_delete_post( $embed_id, true );
unset( $GLOBALS['post'] );

$check( 'lightbox iframe turns youtube into embed', false !== strpos( do_shortcode( '[ilu_lightbox type="iframe" src="https://youtu.be/dQw4w9WgXcQ"]v[/ilu_lightbox]' ), 'youtube-nocookie.com/embed/dQw4w9WgXcQ' ) );
$check( 'lightbox inline type shows content only', 'x' === do_shortcode( '[ilu_lightbox type="inline" src="#a"]x[/ilu_lightbox]' ) );

$ask = do_shortcode( '[ilu_discuss topic="Сайт <b>для</b> кафе"]Обсудить[/ilu_discuss]' );
$check( 'discuss opens the popup with a plain-text topic', false !== strpos( $ask, 'href="#discuss"' ) && false !== strpos( $ask, 'data-discuss="Сайт для кафе"' ) );
$check( 'discuss has a default label', false !== strpos( do_shortcode( '[ilu_discuss]' ), 'Обсудить проект' ) );

// Spoiler and accordion styles.
$plain = '<details class="ilus-spoiler"><summary>Подробнее</summary><div class="ilus-spoiler__body">x</div></details>';
$check( 'plain spoiler unchanged', $plain === do_shortcode( '[ilu_spoiler]x[/ilu_spoiler]' ) );
$check( 'su values keep the old look', $plain === do_shortcode( '[su_spoiler style="fancy" icon="plus"]x[/su_spoiler]' ) );
$check( 'su tag ignores even shared names', false === strpos( do_shortcode( '[su_spoiler icon="arrow" style="card"]x[/su_spoiler]' ), 'ilus-spoiler--' ) );
$sp = do_shortcode( '[ilu_spoiler style="glass-dark" icon="plus" icon_pos="right" title_bg="#112233" accent="red"]x[/ilu_spoiler]' );
$check( 'spoiler style, icon, side classes', false !== strpos( $sp, 'ilus-spoiler--glass-dark' ) && false !== strpos( $sp, 'ilus-spoiler--plus' ) && false !== strpos( $sp, 'ilus-spoiler--right' ) );
$check( 'spoiler colours hex only', false !== strpos( $sp, '--ilus-sp-title-bg:#112233' ) && false === strpos( $sp, 'red' ) );
$check( 'unknown style falls back', false === strpos( do_shortcode( '[ilu_spoiler style="neon"]x[/ilu_spoiler]' ), 'ilus-spoiler--' ) );
$multi = do_shortcode( '[ilu_accordion single="no"][ilu_spoiler]a[/ilu_spoiler][ilu_spoiler]b[/ilu_spoiler][/ilu_accordion]' );
$check( 'accordion single=no drops name', false === strpos( $multi, 'name=' ) );
$inh = do_shortcode( '[ilu_accordion style="card" icon="plus"][ilu_spoiler]a[/ilu_spoiler][ilu_spoiler style="line"]b[/ilu_spoiler][/ilu_accordion]' );
$check( 'accordion passes defaults, spoiler wins', 1 === substr_count( $inh, 'ilus-spoiler--card' ) && 1 === substr_count( $inh, 'ilus-spoiler--line' ) && 2 === substr_count( $inh, 'ilus-spoiler--plus' ) );
$check( 'accordion stack empty after use', empty( $GLOBALS['ilus_accordion'] ) );
$check( 'plain accordion unchanged', 0 === strpos( do_shortcode( '[ilu_accordion][ilu_spoiler]a[/ilu_spoiler][/ilu_accordion]' ), '<div class="ilus-accordion"><details class="ilus-spoiler" name="ilus-acc-' ) );

// Media slider. Two throwaway attachments: a tiny PNG and a video record.
require_once ABSPATH . 'wp-admin/includes/image.php';
$png  = wp_upload_bits( 'ilus-test.png', null, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAQAAAAECAIAAAAmkwkpAAAAEklEQVR4nGP4z8DwHw0zDAEDAKWVH+GCiWWNAAAAAElFTkSuQmCC' ) );
$img  = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => 'ilus test', 'post_excerpt' => 'Подпись', 'post_status' => 'inherit' ), $png['file'] );
wp_update_attachment_metadata( $img, wp_generate_attachment_metadata( $img, $png['file'] ) );
$vid  = wp_insert_attachment( array( 'post_mime_type' => 'video/mp4', 'post_title' => 'ilus video', 'post_status' => 'inherit', 'guid' => 'https://example.com/v.mp4' ), 'ilus-video.mp4' );
wp_set_current_user( 1 );
$s = do_shortcode( "[ilu_slider ids=\"$img,$vid,999999\"][ilu_slide src=\"https://youtu.be/dQw4w9WgXcQ\" caption=\"Ролик\"][/ilu_slider]" );
$check( 'slider has three slides, bad id skipped', 3 === substr_count( $s, 'class="ilus-slider__slide' ) );
$check( 'video attachment becomes a video tag', false !== strpos( $s, '<video' ) && false !== strpos( $s, 'playsinline' ) );
$check( 'youtube slide is a facade, no iframe', false !== strpos( $s, 'data-ilus-yt="dQw4w9WgXcQ"' ) && false === strpos( $s, '<iframe' ) );
$check( 'slides labelled N of M', false !== strpos( $s, 'aria-label="3 из 3"' ) );
$check( 'attachment caption shown', false !== strpos( $s, 'Подпись' ) );
$check( 'unknown view falls back to classic', false !== strpos( do_shortcode( "[ilu_slider ids=\"$img\" view=\"cube\"]" ), 'ilus-slider--classic' ) );
$st = do_shortcode( "[ilu_slider ids=\"$img\" view=\"stories\"]" );
$check( 'stories defaults to portrait and autoplay', 1 === preg_match( '#--ilus-sl-ratio:9 ?/ ?16#', $st ) && false !== strpos( $st, 'data-autoplay="5000"' ) );
$check( 'stories respects explicit autoplay off', false !== strpos( do_shortcode( "[ilu_slider ids=\"$img\" view=\"stories\" autoplay=\"no\"]" ), 'data-autoplay="0"' ) );
$check( 'slider colour hex only', false === strpos( do_shortcode( "[ilu_slider ids=\"$img\" accent=\"url(x)\"]" ), 'url(x)' ) );
$su = do_shortcode( "[su_slider source=\"media: $img\" autoplay=\"3000\"]" );
$check( 'su_slider media source maps to ids', 1 === substr_count( $su, 'class="ilus-slider__slide' ) && false !== strpos( $su, 'data-autoplay="3000"' ) );
$check( 'su_slider autoplay 0 is off', false !== strpos( do_shortcode( "[su_slider source=\"media: $img\" autoplay=\"0\"]" ), 'data-autoplay="0"' ) );
$check( 'unsupported su source: note for editors', false !== strpos( do_shortcode( '[su_slider source="posts: recent"]' ), 'ilus-error' ) );
wp_set_current_user( 0 );
$check( 'unsupported su source: nothing for visitors', '' === do_shortcode( '[su_slider source="posts: recent"]' ) );
$check( 'empty slider renders no section', false === strpos( do_shortcode( '[ilu_slider ids="999999"]' ), '<section' ) );
$check( 'slide stack empty after use', empty( $GLOBALS['ilus_slides'] ) );
$check( 'slider loads its own assets', wp_style_is( 'iluhin-slider', 'enqueued' ) && wp_script_is( 'iluhin-slider', 'enqueued' ) );
$check( 'icon set has 29 icons (7 x 3 grid and the more menu)', 29 === count( ilus_icons() ) && '' === ilus_icon( 'nope' ) && 0 === strpos( ilus_icon( 'star' ), '<svg class="ilus-icon"' ) );
wp_delete_attachment( $img, true );
wp_delete_attachment( $vid, true );

// Text slider.
$t = do_shortcode( '[ilu_text_slider view="cards" per_view="9" icon_color="#ff0000"][ilu_text_slide icon="star" title="Игорь" caption="Кафе"]Быстро[/ilu_text_slide][ilu_text_slide image="https://example.com/a.jpg" icon="star"]Удобно[/ilu_text_slide][/ilu_text_slider]' );
$check( 'text slider two slides', 2 === substr_count( $t, 'class="ilus-slider__slide' ) );
$check( 'text slider icon svg rendered', 1 === substr_count( $t, '<svg class="ilus-icon' ) );
$check( 'text slider image overrides icon', false !== strpos( $t, 'src="https://example.com/a.jpg"' ) );
$check( 'text slider per_view clamped to 3', false !== strpos( $t, '--ilus-sl-per:3' ) );
$check( 'text slider caption and title shown', false !== strpos( $t, 'ilus-ts__caption">Кафе' ) && false !== strpos( $t, 'ilus-ts__title">Игорь' ) );
$check( 'text slider icon colour', false !== strpos( $t, '--ilus-ts-icon:#ff0000' ) );
$check( 'text slider single view by default', false !== strpos( do_shortcode( '[ilu_text_slider][ilu_text_slide]a[/ilu_text_slide][/ilu_text_slider]' ), 'ilus-slider--single' ) );
$check( 'text slide stack empty', empty( $GLOBALS['ilus_text_slides'] ) );

// Builder schema.
if ( ! function_exists( 'ilus_schema' ) && file_exists( ILUS_DIR . '/inc/schema.php' ) ) {
	require_once ILUS_DIR . '/inc/schema.php';
}
$schema = function_exists( 'ilus_schema' ) ? ilus_schema() : array();
$check( 'schema has 32 entries', 32 === count( $schema ) );
$check( 'text callout offers four types and sixteen animations plus no motion', 4 === count( $schema['text_callout']['fields']['type']['options'] ) && 17 === count( $schema['text_callout']['fields']['animation']['options'] ) );
$check( 'app is in the actions group', isset( $schema['app'] ) && 'actions' === $schema['app']['group'] );
$bad = array();
foreach ( $schema as $tag => $e ) {
	$groups = ilus_schema_groups();
	if ( ! shortcode_exists( 'ilu_' . $tag ) || ! isset( $groups[ $e['group'] ] ) ) {
		$bad[] = $tag;
	}
	if ( isset( $e['child'] ) && ! shortcode_exists( 'ilu_' . $e['child']['tag'] ) ) {
		$bad[] = $tag . '>child';
	}
	$fields = $e['fields'] + ( isset( $e['child'] ) ? $e['child']['fields'] : array() );
	foreach ( $fields as $name => $f ) {
		if ( ! isset( $f['type'], $f['label'], $f['default'] ) || ( 'select' === $f['type'] && ! isset( $f['options'][ $f['default'] ] ) ) ) {
			$bad[] = "$tag.$name";
		}
	}
}
$check( 'schema tags registered, groups known, fields complete', array() === $bad );
if ( $bad ) {
	echo '     ' . implode( ', ', $bad ) . "\n";
}
$check( 'slider schema has media and five views', isset( $schema['slider'] ) && 'media' === $schema['slider']['fields']['ids']['type'] && 5 === count( $schema['slider']['fields']['view']['options'] ) );

// Builder server side.
if ( ! function_exists( 'ilus_render_own' ) && file_exists( ILUS_DIR . '/inc/builder.php' ) ) {
	require_once ILUS_DIR . '/inc/builder.php';
}
$own = function_exists( 'ilus_render_own' );
$check( 'preview leaves other shortcodes as text', $own && false !== strpos( ilus_render_own( '[ilu_label]x[/ilu_label] [gallery]' ), '[gallery]' ) );
$check( 'preview renders own tags', $own && false !== strpos( ilus_render_own( '[ilu_label]x[/ilu_label]' ), 'ilus-label' ) );
$check( 'shortcode tags restored after preview', shortcode_exists( 'gallery' ) );
$check( 'preview document links module css', $own && false !== strpos( ilus_preview_document( ilus_render_own( '[ilu_spoiler]x[/ilu_spoiler]' ) ), 'shortcodes.css' ) );
$check( 'preview document has the slider script when a slider renders', $own && false !== strpos( ilus_preview_document( ilus_render_own( '[ilu_text_slider][ilu_text_slide]a[/ilu_text_slide][ilu_text_slide]b[/ilu_text_slide][/ilu_text_slider]' ) ), 'slider.js' ) );
$callout_preview = $own ? ilus_preview_document( ilus_render_own( '[ilu_text_callout animation="pulse"]Привет[/ilu_text_callout]' ) ) : '';
$check( 'builder preview renders the text motion and includes the script', false !== strpos( $callout_preview, 'data-ilus-text-motion="pulse"' ) && false !== strpos( $callout_preview, 'shortcodes.js' ) );
$check( 'block registered', WP_Block_Type_Registry::get_instance()->is_registered( 'iluhin/shortcode' ) );
$check( 'preview needs a nonce', false === check_ajax_referer( 'ilus_preview', false, false ) );

// App: store buttons and file info.
$a = do_shortcode( '[ilu_app google_play="https://play.google.com/store/apps/details?id=x" chrome="https://chromewebstore.google.com/detail/x" rustore="javascript:alert(1)"]' );
$check( 'app store buttons drawn with labels', false !== strpos( $a, 'ilus-store--google_play' ) && false !== strpos( $a, 'Google Play' ) && false !== strpos( $a, 'Расширение для' ) && false !== strpos( $a, '<svg' ) );
$check( 'app skips stores with unsafe links', false === strpos( $a, 'ilus-store--rustore' ) && false === strpos( $a, 'javascript:' ) );
$check( 'app store links open in a new tab safely', false !== strpos( $a, 'rel="noopener"' ) );
$up  = wp_upload_bits( 'ilus-app.txt', null, 'hello' );
$fid = wp_insert_attachment( array( 'post_mime_type' => 'text/plain', 'post_title' => 'ilus app', 'post_status' => 'inherit' ), $up['file'] );
$f   = do_shortcode( "[ilu_app file=\"$fid\" note=\"онлайн установщик\" version=\"150.0.4078.105\" version_url=\"https://example.com/v\" bits=\"x86/x64\"]" );
$check( 'app file info: name, note, version link, bits', false !== strpos( $f, 'ilus-app.txt' ) && false !== strpos( $f, 'онлайн установщик' ) && false !== strpos( $f, 'href="https://example.com/v"' ) && false !== strpos( $f, 'x86/x64' ) );
$check( 'app file size and md5 computed from the media file', false !== strpos( $f, '5d41402abc4b2a76b9719d911017c592' ) && false !== strpos( $f, size_format( 5 ) ) );
$check( 'app md5 cached on the attachment', false !== strpos( (string) get_post_meta( $fid, '_ilus_md5', true ), '5d41402abc4b2a76b9719d911017c592' ) );
$m = do_shortcode( '[ilu_app file="https://example.com/dl/Stable.exe" filesize="1,63 МБ" md5="ABC123"]' );
$check( 'app file by url: name from url, typed size and md5', false !== strpos( $m, 'Stable.exe' ) && false !== strpos( $m, '1,63 МБ' ) && false !== strpos( $m, 'abc123' ) );
$check( 'app with nothing renders nothing for visitors', '' === trim( do_shortcode( '[ilu_app]' ) ) || false !== strpos( do_shortcode( '[ilu_app]' ), 'ilus-error' ) );
wp_delete_attachment( $fid, true );

// Final review fixes.
$check( 'slide url with a custom port is kept (no network check)', 1 === substr_count( do_shortcode( '[ilu_slider][ilu_slide src="https://cdn.example.com:8443/a.jpg"][/ilu_slider]' ), 'class="ilus-slider__slide' ) );
$check( 'store link with a custom port is kept', false !== strpos( do_shortcode( '[ilu_app chrome="https://store.example.com:8443/x"]' ), 'ilus-store--chrome' ) );
$up2  = wp_upload_bits( 'ilus-app3.txt', null, 'world' );
$fid2 = wp_insert_attachment( array( 'post_mime_type' => 'text/plain', 'post_title' => 'ilus app 3', 'post_status' => 'inherit' ), $up2['file'] );
$check( 'md5 hashed when the file is uploaded', false !== strpos( (string) get_post_meta( $fid2, '_ilus_md5', true ), md5( 'world' ) ) );
delete_post_meta( $fid2, '_ilus_md5' );
$front = do_shortcode( "[ilu_app file=\"$fid2\"]" );
$check( 'public page never hashes a file itself', false === strpos( $front, md5( 'world' ) ) && '' === get_post_meta( $fid2, '_ilus_md5', true ) );
wp_delete_attachment( $fid2, true );

// Official stores accept an app ID in place of the full link.
$ids = do_shortcode( '[ilu_app google_play="ru.iluhin.app" app_store="1234567890" appgallery="C101234567"]' );
$check( 'Google Play package name becomes a store link', false !== strpos( $ids, 'href="https://play.google.com/store/apps/details?id=ru.iluhin.app"' ) );
$check( 'App Store number becomes a store link', false !== strpos( $ids, 'href="https://apps.apple.com/app/id1234567890"' ) );
$check( 'AppGallery ID becomes a store link', false !== strpos( $ids, 'href="https://appgallery.huawei.com/app/C101234567"' ) );
$ids = do_shortcode( '[ilu_app app_store=" id1234567890 " appgallery="101234567"]' );
$check( 'App Store id prefix and AppGallery digits alone work too', false !== strpos( $ids, 'apps.apple.com/app/id1234567890"' ) && false !== strpos( $ids, 'huawei.com/app/C101234567"' ) );
$ids = do_shortcode( '[ilu_app google_play="https://play.google.com/store/apps/details?id=ru.iluhin.app&hl=ru" app_store="https://apps.apple.com/ru/app/name/id1234567890"]' );
$check( 'full store links stay as they are', false !== strpos( $ids, 'id=ru.iluhin.app&#038;hl=ru"' ) && false !== strpos( $ids, 'href="https://apps.apple.com/ru/app/name/id1234567890"' ) );
$check( 'junk in a store field gives no button', false === strpos( do_shortcode( '[ilu_app google_play="my app" app_store="abc" appgallery="x y" chrome="https://chromewebstore.google.com/detail/x"]' ), 'ilus-store--google_play' ) && false === strpos( do_shortcode( '[ilu_app app_store="abc" chrome="https://chromewebstore.google.com/detail/x"]' ), 'ilus-store--app_store' ) );

// Code block: what was typed reaches the reader character for character.
$src  = "<div class=\"a\">\n\n  Tom &amp; 'Jerry' -- 1x2 :) wordpress [b]\n</div>\n\nhttps://youtu.be/dQw4w9WgXcQ\n<script>alert(\"x\")</script>";
$page = apply_filters( 'the_content', "Before\n\n[ilu_code lang=\"html\"]\n" . $src . "\n[/ilu_code]\n\nAfter" );
$got  = preg_match( '#<pre><code>(.*?)</code></pre>#s', $page, $m ) ? html_entity_decode( $m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : '';
$check( 'code: survives the content filters unchanged', $src === $got );
$check( 'code: nothing inside becomes markup', 1 === substr_count( $page, '<pre>' ) && false === strpos( $page, '<script>alert' ) && false === strpos( $page, '<iframe' ) );
$check( 'code: text around it is still formatted', false !== strpos( $page, '<p>Before</p>' ) && false !== strpos( $page, '<p>After</p>' ) );
$check( 'code: translation leaves the code alone', false !== strpos( $page, '<!--ilt:skip--><pre>' ) );
$check( 'code: select and copy buttons', false !== strpos( $page, 'data-act="select"' ) && false !== strpos( $page, 'data-act="copy"' ) );
$check( 'code: download button named by extension', false !== strpos( $page, 'data-ext="html">html</button>' ) );
$bat = do_shortcode( '[ilu_code lang="bat" name="../my tool"]@echo off[/ilu_code]' );
$check( 'code: bat offers bat and cmd, with a safe file name', false !== strpos( $bat, 'data-ext="bat"' ) && false !== strpos( $bat, 'data-ext="cmd"' ) && false !== strpos( $bat, 'data-name="my-tool"' ) );
$check( 'code: indentation of the first line stays', false !== strpos( do_shortcode( "[ilu_code]\n\n    x = 1\n[/ilu_code]" ), '<code>    x = 1</code>' ) );
$samples = array(
	'reg'  => "Windows Registry Editor Version 5.00\n\n[HKEY_CURRENT_USER\\Software\\X]",
	'php'  => "<?php\necho 1;",
	'html' => "<!DOCTYPE html>\n<html></html>",
	'json' => '{"a": [1, 2]}',
	'bat'  => "@echo off\nset X=1",
	'vbs'  => "Dim s\nSet s = CreateObject(\"WScript.Shell\")",
	'sh'   => "#!/bin/bash\necho hi",
	'ps1'  => "Get-ChildItem | Write-Host",
	'py'   => "import os\ndef main():\n    print(os.name)",
	'sql'  => "SELECT id FROM wp_posts;",
	'css'  => ".a:hover { color: red; }",
	'ini'  => "[main]\nkey=value",
	'js'   => "const a = () => 1;",
	'txt'  => "Просто текст",
);
foreach ( $samples as $lang => $text ) {
	$check( 'code: detects ' . $lang, ilus_code_detect( $text ) === $lang );
}
$check( 'code: empty block shows nothing to visitors', false === strpos( do_shortcode( '[ilu_code][/ilu_code]' ), '<pre>' ) );
$check( 'code: preview shows it too', false !== strpos( ilus_render_own( "[ilu_code]\n<b>\n\nx\n[/ilu_code]" ), "<code>&lt;b&gt;\n\nx</code>" ) );
require_once ILUS_DIR . '/inc/schema.php';
$dashicons = (string) file_get_contents( ABSPATH . WPINC . '/css/dashicons.css' );
foreach ( ilus_schema() as $tag => $entry ) {
	$check( 'builder: the tile icon of ' . $tag . ' exists', 1 === preg_match( '/\.dashicons-' . preg_quote( $entry['icon'], '/' ) . '::?before/', $dashicons ) );
}
$check( 'code: in the builder', isset( ilus_schema()['code'] ) );

echo $fails ? "\n$fails FAILED\n" : "\nall passed\n";
