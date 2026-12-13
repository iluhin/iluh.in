<?php
/**
 * Translates a finished page: every piece of Russian text and the visible attributes
 * (alt, title, aria-label, placeholder, meta content) go through the dictionary, and links
 * inside the site get the language prefix. Posts arrive here already translated whole.
 *
 * @package   IluhinTranslate
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

function ilt_translate_html( $html ) {
	if ( ! ilt_is_translated() || ! is_string( $html ) || false === stripos( $html, '<html' ) ) {
		return $html;
	}
	$parts = preg_split( '#(<script\b.*?</script>|<style\b.*?</style>|<textarea\b.*?</textarea>|<!--.*?-->|<[^>]+>)#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( ! is_array( $parts ) ) {
		return $html;
	}
	$out  = array();
	$skip = 0; // depth: post text may embed other post text (reusable blocks, query loops)
	foreach ( $parts as $i => $part ) {
		if ( '<!--ilt:skip-->' === $part || '<!--/ilt:skip-->' === $part ) {
			$skip = max( 0, $skip + ( '<!--ilt:skip-->' === $part ? 1 : -1 ) );
			continue;
		}
		$out[] = $skip > 0 ? $part : ( 0 === $i % 2 ? ilt_translate_text_node( $part ) : ilt_translate_tag( $part ) );
	}
	return implode( '', $out );
}

function ilt_translate_text_node( $text ) {
	if ( ! ilt_has_source_letters( $text ) || ! preg_match( '/^(\s*)(.*?)(\s*)$/su', $text, $m ) ) {
		return $text;
	}
	// A translation must not open new tags inside the page.
	return $m[1] . str_replace( array( '<', '>' ), array( '&lt;', '&gt;' ), ilt_t( $m[2] ) ) . $m[3];
}

function ilt_translate_tag( $tag ) {
	// data-ilt-keep marks the language switch: its names and addresses stay as written.
	if ( '<' !== $tag[0] || preg_match( '#^<(script|style|textarea|!--)#i', $tag ) || false !== strpos( $tag, 'data-ilt-keep' ) ) {
		return $tag;
	}
	$tag = preg_replace_callback(
		'#(\s(?:alt|title|aria-label|placeholder|content)=)(["\'])(.*?)\2#su',
		function ( $m ) {
			$value = html_entity_decode( $m[3], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			if ( ! ilt_has_source_letters( $value ) ) {
				return $m[0];
			}
			return $m[1] . $m[2] . esc_attr( ilt_t( $value ) ) . $m[2];
		},
		$tag
	);
	if ( preg_match( '#^<a\s#i', $tag ) ) {
		$tag = preg_replace_callback(
			'#(\shref=)(["\'])(.*?)\2#s',
			function ( $m ) {
				$url = html_entity_decode( $m[3], ENT_QUOTES, 'UTF-8' );
				return $m[1] . $m[2] . esc_attr( ilt_localize_url( $url, ilt_lang() ) ) . $m[2];
			},
			$tag
		);
	}
	return $tag;
}
