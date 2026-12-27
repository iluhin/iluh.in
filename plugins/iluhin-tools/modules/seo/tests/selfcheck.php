<?php
/**
 * Self-check of hashtag links. Run inside a local WordPress (e.g. Playground) with the module on:
 * /wp-content/plugins/iluhin-tools/modules/seo/tests/selfcheck.php. Never deployed.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

require dirname( __DIR__, 6 ) . '/wp-load.php';
header( 'Content-Type: text/plain; charset=utf-8' );

$fails = 0;
$check = function ( $name, $ok ) use ( &$fails ) {
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fails += $ok ? 0 : 1;
};
$same  = function ( $html ) {
	return $html === iluhin_hashtags_link( $html, $html );
};
$link  = function ( $tag ) {
	return '<a class="hashtag" href="' . esc_url( home_url( '/?s=' . rawurlencode( $tag ) ) ) . '" rel="nofollow">' . $tag . '</a>';
};

$html = '<p>Тогда #НетВозможности, (#two_2) и #2026год.</p>';
$check( 'Cyrillic, Latin and digits are linked', '<p>Тогда ' . $link( '#НетВозможности' ) . ', (' . $link( '#two_2' ) . ') и ' . $link( '#2026год' ) . '.</p>' === iluhin_hashtags_link( $html, $html ) );
$check( 'numbers, entities and anchors stay', $same( 'дом #1 &#8212; &#x2014; site.ru/#about page#top ##x C#' ) );
$check( 'links, code and attributes stay', $same( '<a href="#a"><b>#тег</b></a><pre>#тег</pre><code>#тег</code><i title="#тег">x</i><!-- #тег -->' ) );
$check( 'text after a link is linked', '<a href="/">#x</a> ' . $link( '#тег' ) === iluhin_hashtags_link( '<a href="/">#x</a> #тег', '#тег' ) );
$check( 'a hashtag the post does not have stays', '#fff' === iluhin_hashtags_link( '#fff', 'text' ) );
$check( 'broken UTF-8 is returned as it is', "#тег \xff" === iluhin_hashtags_link( "#тег \xff", '#тег' ) );

$was  = get_option( ILUHIN_HASHTAGS_OPTION );
$id   = wp_insert_post( array( 'post_title' => 'Hashtag check', 'post_content' => '<p>База #ПроверкаТега тут.</p>', 'post_status' => 'publish' ) );
$GLOBALS['post'] = get_post( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- the filter reads the current post
delete_option( ILUHIN_HASHTAGS_OPTION );
$check( 'on by default', false !== strpos( apply_filters( 'the_content', get_post( $id )->post_content ), 'class="hashtag"' ) );
update_option( ILUHIN_HASHTAGS_OPTION, '0' );
$check( 'the switch turns it off', false === strpos( apply_filters( 'the_content', get_post( $id )->post_content ), 'class="hashtag"' ) );
$found = new WP_Query( array( 's' => '#ПроверкаТега', 'fields' => 'ids' ) );
$check( 'the search finds the post by the hashtag', in_array( $id, $found->posts, true ) );
wp_delete_post( $id, true );
false === $was ? delete_option( ILUHIN_HASHTAGS_OPTION ) : update_option( ILUHIN_HASHTAGS_OPTION, $was );

echo $fails ? "\n$fails failed\n" : "\nall passed\n";
