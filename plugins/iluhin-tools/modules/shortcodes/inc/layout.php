<?php
/**
 * Layout shortcodes: columns, tabs, accordion and spoilers, YouTube video.
 *
 * @package IluhinShortcodes
 */

defined( 'ABSPATH' ) || exit;

function ilus_row( $atts, $content, $tag ) {
	$a = ilus_atts( array( 'class' => '' ), $atts, $tag );
	ilus_assets();
	return sprintf( '<div class="%s">%s</div>', ilus_class( 'ilus-row', $a['class'] ), ilus_content( $content ) );
}

/** Column width in percent from "1/3"-style sizes; anything else is a half. */
function ilus_column_width( $size ) {
	if ( preg_match( '#^\s*(\d+)\s*/\s*(\d+)\s*$#', (string) $size, $m ) && (int) $m[2] > 0 && (int) $m[1] <= (int) $m[2] ) {
		return round( 100 * (int) $m[1] / (int) $m[2], 4 );
	}
	return 50;
}

function ilus_column( $atts, $content, $tag ) {
	$a = ilus_atts(
		array(
			'size'   => '1/2',
			'center' => 'no',
			'class'  => '',
		),
		$atts,
		$tag
	);
	return sprintf(
		'<div class="%s"%s>%s</div>',
		ilus_class( 'ilus-col' . ( ilus_yes( $a['center'] ) ? ' ilus-col--center' : '' ), $a['class'] ),
		ilus_style( array( '--ilus-col' => round( ilus_column_width( $a['size'] ) / 100, 4 ) ) ),
		ilus_content( $content )
	);
}

/**
 * Tabs collect their [tab] children through a stack, so tabs can nest. Without
 * JavaScript only the active panel shows; the script switches panels and supports
 * arrow keys as in the WAI-ARIA tabs pattern.
 */
function ilus_tabs( $atts, $content, $tag ) {
	$a = ilus_atts(
		array(
			'active'   => '1',
			'vertical' => 'no',
			'style'    => '',
			'class'    => '',
		),
		$atts,
		$tag
	);
	ilus_assets( true );
	$GLOBALS['ilus_tabs'][] = array();
	$panels                 = ilus_content( $content );
	$tabs                   = array_pop( $GLOBALS['ilus_tabs'] );
	if ( ! $tabs ) {
		return $panels;
	}
	$active = ilus_int( $a['active'], 1, count( $tabs ), 1 ) - 1;
	$list   = '';
	foreach ( $tabs as $i => $t ) {
		$list .= sprintf(
			'<button type="button" role="tab" id="%1$s-t" aria-controls="%1$s" aria-selected="%2$s" tabindex="%3$s">%4$s</button>',
			esc_attr( $t['id'] ),
			$i === $active ? 'true' : 'false',
			$i === $active ? '0' : '-1',
			esc_html( $t['title'] )
		);
		// Panels were rendered hidden except the first; fix the hidden flag for the chosen one.
		$panels = str_replace( 'id="' . $t['id'] . '" hidden', 'id="' . $t['id'] . '"' . ( $i === $active ? '' : ' hidden' ), $panels );
	}
	return sprintf(
		'<div class="%s" data-ilus-tabs><div class="ilus-tabs__list" role="tablist">%s</div>%s</div>',
		ilus_class( 'ilus-tabs' . ( ilus_yes( $a['vertical'] ) ? ' ilus-tabs--vertical' : '' ), $a['class'] ),
		$list,
		$panels
	);
}

function ilus_tab( $atts, $content, $tag ) {
	$a = ilus_atts(
		array(
			'title'    => 'Вкладка',
			'disabled' => 'no',
			'class'    => '',
		),
		$atts,
		$tag
	);
	if ( empty( $GLOBALS['ilus_tabs'] ) || ilus_yes( $a['disabled'] ) ) {
		return ilus_yes( $a['disabled'] ) ? '' : ilus_content( $content );
	}
	$id = wp_unique_id( 'ilus-tab-' );
	$GLOBALS['ilus_tabs'][ count( $GLOBALS['ilus_tabs'] ) - 1 ][] = array(
		'id'    => $id,
		'title' => $a['title'],
	);
	return sprintf(
		'<div class="%1$s" role="tabpanel" id="%2$s" hidden aria-labelledby="%2$s-t" tabindex="0">%3$s</div>',
		ilus_class( 'ilus-tabs__panel', $a['class'] ),
		esc_attr( $id ),
		ilus_content( $content )
	);
}

/** Look attributes shared by spoiler and accordion; empty means "not set". */
function ilus_spoiler_look_defaults() {
	return array(
		'style'       => '',
		'icon'        => '',
		'icon_pos'    => '',
		'title_color' => '',
		'title_bg'    => '',
		'body_color'  => '',
		'body_bg'     => '',
		'accent'      => '',
		'radius'      => '',
	);
}

/**
 * Spoilers inside one accordion share a name, so opening one closes the others
 * (single="no" lets several stay open). The accordion's look attributes are
 * defaults for its spoilers.
 */
function ilus_accordion( $atts, $content, $tag ) {
	$a = ilus_atts(
		array(
			'single' => 'yes',
			'gap'    => '',
			'class'  => '',
		) + ilus_spoiler_look_defaults(),
		$atts,
		$tag
	);
	ilus_assets();
	$own                         = 0 === strpos( $tag, 'ilu_' );
	$GLOBALS['ilus_accordion'][] = array(
		'name' => ! $own || ilus_yes( $a['single'] ) ? wp_unique_id( 'ilus-acc-' ) : '',
		'atts' => $own ? array_intersect_key( $a, ilus_spoiler_look_defaults() ) : array(),
	);
	$inner = ilus_content( $content );
	array_pop( $GLOBALS['ilus_accordion'] );
	return sprintf(
		'<div class="%s"%s>%s</div>',
		ilus_class( 'ilus-accordion', $a['class'] ),
		$own && '' !== $a['gap'] ? ilus_style( array( '--ilus-acc-gap' => ilus_int( $a['gap'], 0, 40, 10 ) . 'px' ) ) : '',
		$inner
	);
}

/** Classes and inline style for the look attributes of a spoiler; both empty for the default look. */
function ilus_spoiler_look( $a ) {
	$style   = ilus_pick( $a['style'], array( 'line', 'card', 'glass', 'glass-dark' ), '' );
	$icon    = ilus_pick( $a['icon'], array( 'plus', 'arrow', 'none' ), '' );
	$classes = ( $style ? ' ilus-spoiler--' . $style : '' )
		. ( $icon ? ' ilus-spoiler--' . ( 'none' === $icon ? 'noicon' : $icon ) : '' )
		. ( 'right' === ilus_pick( $a['icon_pos'], array( 'right' ), '' ) ? ' ilus-spoiler--right' : '' );
	$style   = ilus_style(
		array(
			'--ilus-sp-title'    => ilus_color( $a['title_color'] ),
			'--ilus-sp-title-bg' => ilus_color( $a['title_bg'] ),
			'--ilus-sp-body'     => ilus_color( $a['body_color'] ),
			'--ilus-sp-body-bg'  => ilus_color( $a['body_bg'] ),
			'--ilus-sp-acc'      => ilus_color( $a['accent'] ),
			'--ilus-sp-radius'   => '' !== $a['radius'] ? ilus_int( $a['radius'], 0, 40, 14 ) . 'px' : '',
		)
	);
	return array( $classes, $style );
}

function ilus_spoiler( $atts, $content, $tag ) {
	$a = ilus_atts(
		array(
			'title'  => 'Подробнее',
			'open'   => 'no',
			'anchor' => '',
			'class'  => '',
		) + ilus_spoiler_look_defaults(),
		$atts,
		$tag
	);
	ilus_assets();
	$group = empty( $GLOBALS['ilus_accordion'] ) ? array( 'name' => '', 'atts' => array() ) : end( $GLOBALS['ilus_accordion'] );
	$look  = array( '', '' );
	// Shortcodes Ultimate used the same attribute names for other looks: old su_ content keeps today's look.
	if ( 0 === strpos( $tag, 'ilu_' ) ) {
		foreach ( $group['atts'] as $key => $value ) {
			if ( '' === $a[ $key ] ) {
				$a[ $key ] = $value;
			}
		}
		$look = ilus_spoiler_look( $a );
	}
	return sprintf(
		'<details class="%s"%s%s%s%s><summary>%s</summary><div class="ilus-spoiler__body">%s</div></details>',
		ilus_class( 'ilus-spoiler' . $look[0], $a['class'] ),
		$look[1],
		ilus_yes( $a['open'] ) ? ' open' : '',
		$group['name'] ? ' name="' . esc_attr( $group['name'] ) . '"' : '',
		$a['anchor'] ? ' id="' . esc_attr( sanitize_title( $a['anchor'] ) ) . '"' : '',
		esc_html( $a['title'] ),
		ilus_content( $content )
	);
}

/** Video id from any usual YouTube address, or the id itself; '' when none. */
function ilus_youtube_id( $url ) {
	$url = trim( (string) $url );
	if ( preg_match( '/^[A-Za-z0-9_-]{11}$/', $url ) ) {
		return $url;
	}
	if ( preg_match( '#(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/))([A-Za-z0-9_-]{11})#', $url, $m ) ) {
		return $m[1];
	}
	return '';
}

/**
 * A YouTube address on its own line or in the editor's YouTube block. WordPress asks YouTube for the player code,
 * and a server that cannot reach YouTube leaves a bare link; this player needs no request.
 * False (a playlist, a channel) hands the address back to WordPress.
 */
function ilus_youtube_embed( $matches, $attr, $url ) {
	$id = ilus_youtube_id( $url );
	return '' === $id ? false : do_shortcode( '[ilu_youtube url="' . $id . '"]' );
}

function ilus_youtube( $atts, $content, $tag ) {
	$a = ilus_atts(
		array(
			'url'        => '',
			'width'      => '',
			'height'     => '',
			'responsive' => 'yes',
			'autoplay'   => 'no',
			'mute'       => 'no',
			'title'      => 'Видео YouTube',
			'class'      => '',
		),
		$atts,
		$tag
	);
	$id = ilus_youtube_id( $a['url'] );
	if ( '' === $id ) {
		return current_user_can( 'edit_posts' ) ? '<p class="ilus-error">[ilu_youtube]: не удалось распознать адрес видео.</p>' : '';
	}
	ilus_assets();
	// Browsers start a video by itself only when it is muted.
	$query = array(
		'autoplay' => ilus_yes( $a['autoplay'] ) ? 1 : 0,
		'mute'     => ilus_yes( $a['mute'] ) || ilus_yes( $a['autoplay'] ) ? 1 : 0,
		'rel'      => 0,
	);
	$fixed = ! ilus_yes( $a['responsive'] ) && $a['width'] && $a['height'];
	return sprintf(
		'<div class="%s"%s><iframe src="%s" title="%s" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div>',
		ilus_class( 'ilus-video', $a['class'] ),
		$fixed ? ilus_style(
			array(
				'max-width'    => ilus_int( $a['width'], 200, 1600, 600 ) . 'px',
				'aspect-ratio' => ilus_int( $a['width'], 200, 1600, 600 ) . ' / ' . ilus_int( $a['height'], 200, 1600, 400 ),
			)
		) : '',
		esc_url( add_query_arg( $query, 'https://www.youtube-nocookie.com/embed/' . $id ) ),
		esc_attr( $a['title'] )
	);
}
