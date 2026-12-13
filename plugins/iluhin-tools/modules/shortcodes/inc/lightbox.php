<?php
/**
 * Lightbox: the wrapped content opens a picture, a video or a page in a full-screen
 * viewer. Markup is a plain link, so without JavaScript it simply opens the file.
 *
 * @package IluhinShortcodes
 */

defined( 'ABSPATH' ) || exit;

/** Embeddable address for the iframe viewer: YouTube links become nocookie embeds. */
function ilus_lightbox_frame( $src ) {
	$id = ilus_youtube_id( $src );
	return $id ? 'https://www.youtube-nocookie.com/embed/' . $id . '?autoplay=1&rel=0' : $src;
}

function ilus_lightbox( $atts, $content, $tag ) {
	$a = ilus_atts(
		array(
			'src'    => '',
			'type'   => 'image',
			'title'  => '',
			'mobile' => '',
			'class'  => '',
		),
		$atts,
		$tag
	);
	$inner = ilus_content( $content );
	// shortcut: type="inline" of Shortcodes Ultimate is not supported (no site content uses it); it renders the content only.
	$type = in_array( $a['type'], array( 'image', 'iframe' ), true ) ? $a['type'] : '';
	$src  = 'iframe' === $type ? ilus_lightbox_frame( $a['src'] ) : $a['src'];
	if ( '' === $type || '' === trim( (string) $src ) ) {
		return $inner;
	}
	ilus_assets( true );
	return sprintf(
		'<a class="%s" href="%s" data-ilus-lightbox="%s"%s>%s</a>',
		ilus_class( 'ilus-lightbox', $a['class'] ),
		esc_url( $src ),
		esc_attr( $type ),
		$a['title'] ? ' data-title="' . esc_attr( $a['title'] ) . '"' : '',
		'' !== $inner ? $inner : esc_html( $a['title'] ? $a['title'] : 'Открыть' )
	);
}
