<?php
/**
 * Inline and text shortcodes: button, heading, divider, spacer, highlight, label,
 * quote, dropcap, list, tooltip.
 *
 * @package IluhinShortcodes
 */

defined( 'ABSPATH' ) || exit;

/** Shortcodes Ultimate button styles mapped onto the three looks of the site. */
function ilus_button_look( $style ) {
	$map = array(
		'glass'   => 'glass',
		'soft'    => 'glass',
		'bubbles' => 'glass',
		'noise'   => 'glass',
		'ghost'   => 'ghost',
		'stroked' => 'ghost',
		'outline' => 'ghost',
	);
	$style = strtolower( (string) $style );
	return isset( $map[ $style ] ) ? $map[ $style ] : 'accent';
}

/** Size 1-20 of Shortcodes Ultimate, or s / m / l. */
function ilus_button_size( $size ) {
	if ( in_array( $size, array( 's', 'm', 'l' ), true ) ) {
		return $size;
	}
	$n = ilus_int( $size, 1, 20, 3 );
	return $n <= 2 ? 's' : ( $n <= 5 ? 'm' : 'l' );
}

function ilus_button( $atts, $content, $tag ) {
	$a = ilus_atts(
		array(
			'url'        => '',
			'target'     => 'self',
			'style'      => 'accent',
			'background' => '',
			'color'      => '',
			'size'       => 'm',
			'wide'       => 'no',
			'center'     => 'no',
			'desc'       => '',
			'download'   => '',
			'rel'        => '',
			'title'      => '',
			'class'      => '',
		),
		$atts,
		$tag
	);
	ilus_assets();
	$blank = 'blank' === ltrim( $a['target'], '_' );
	$rel   = trim( $a['rel'] . ( $blank ? ' noopener' : '' ) );
	$class = ilus_class( 'ilus-btn ilus-btn--' . ilus_button_look( $a['style'] ) . ' ilus-btn--' . ilus_button_size( $a['size'] ) . ( ilus_yes( $a['wide'] ) ? ' ilus-btn--wide' : '' ), $a['class'] );
	$html  = sprintf(
		'<a class="%s" href="%s"%s%s%s%s%s><span>%s</span>%s</a>',
		$class,
		esc_url( $a['url'] ? $a['url'] : home_url( '/' ) ),
		$blank ? ' target="_blank"' : '',
		$rel ? ' rel="' . esc_attr( $rel ) . '"' : '',
		$a['title'] ? ' title="' . esc_attr( $a['title'] ) . '"' : '',
		'' !== $a['download'] ? ' download="' . esc_attr( $a['download'] ) . '"' : '',
		ilus_style(
			array(
				'background'   => ilus_color( $a['background'] ),
				'border-color' => ilus_color( $a['background'] ),
				'color'        => ilus_color( $a['color'] ),
			)
		),
		ilus_content( $content ),
		$a['desc'] ? '<small>' . esc_html( $a['desc'] ) . '</small>' : ''
	);
	return ilus_yes( $a['center'] ) ? '<div class="ilus-center">' . $html . '</div>' : $html;
}

/**
 * A button that opens the theme's "discuss" popup form, with the topic filled in:
 * [ilu_discuss topic="Сайт для кафе"]Обсудить[/ilu_discuss]. Without the Iluhin theme it is a #discuss link.
 */
function ilus_discuss( $atts, $content, $tag ) {
	$a    = ilus_atts(
		array(
			'topic'  => '',
			'style'  => 'accent',
			'size'   => 'm',
			'center' => 'no',
			'class'  => '',
		),
		$atts,
		$tag
	);
	$text = '' !== trim( (string) $content ) ? $content : 'Обсудить проект';
	$html = ilus_button(
		array(
			'url'    => '#discuss',
			'style'  => $a['style'],
			'size'   => $a['size'],
			'center' => $a['center'],
			'class'  => $a['class'],
		),
		$text,
		$tag
	);
	return preg_replace( '/<a /', '<a data-discuss="' . esc_attr( wp_strip_all_tags( $a['topic'] ) ) . '" ', $html, 1 );
}

function ilus_heading( $atts, $content, $tag ) {
	$a = ilus_atts(
		array(
			'level'  => '3',
			'size'   => '',
			'align'  => 'left',
			'margin' => '',
			'style'  => '',
			'class'  => '',
		),
		$atts,
		$tag
	);
	ilus_assets();
	$level = ilus_int( $a['level'], 2, 6, 3 );
	$align = in_array( $a['align'], array( 'left', 'center', 'right' ), true ) ? $a['align'] : 'left';
	return sprintf(
		'<h%1$d class="%2$s"%3$s>%4$s</h%1$d>',
		$level,
		ilus_class( 'ilus-heading ilus-heading--' . $align, $a['class'] ),
		ilus_style(
			array(
				'font-size'     => '' !== $a['size'] ? ilus_int( $a['size'], 7, 96, 24 ) . 'px' : '',
				'margin-bottom' => '' !== $a['margin'] ? ilus_int( $a['margin'], 0, 200, 20 ) . 'px' : '',
			)
		),
		ilus_content( $content )
	);
}

function ilus_divider( $atts, $content, $tag ) {
	$a = ilus_atts(
		array(
			'top'           => 'no',
			'text'          => 'Наверх',
			'anchor'        => '#',
			'style'         => 'solid',
			'divider_color' => '',
			'link_color'    => '',
			'size'          => '1',
			'margin'        => '28',
			'class'         => '',
		),
		$atts,
		$tag
	);
	ilus_assets();
	$style  = in_array( $a['style'], array( 'dotted', 'dashed', 'double' ), true ) ? $a['style'] : 'solid';
	$margin = ilus_int( $a['margin'], 0, 200, 28 ) . 'px';
	$top    = ilus_yes( $a['top'] ) ? sprintf( '<a href="%s"%s>%s</a>', esc_url( $a['anchor'] ), ilus_style( array( 'color' => ilus_color( $a['link_color'] ) ) ), esc_html( $a['text'] ) ) : '';
	return sprintf(
		'<div class="%s"%s><hr%s>%s</div>',
		ilus_class( 'ilus-divider', $a['class'] ),
		ilus_style( array( 'margin' => $margin . ' 0' ) ),
		ilus_style(
			array(
				'border-top-style' => $style,
				'border-top-width' => ilus_int( $a['size'], 1, 40, 1 ) . 'px',
				'border-color'     => ilus_color( $a['divider_color'] ),
			)
		),
		$top
	);
}

function ilus_spacer( $atts, $content, $tag ) {
	$a = ilus_atts(
		array(
			'size'  => '24',
			'class' => '',
		),
		$atts,
		$tag
	);
	return sprintf( '<div class="%s" aria-hidden="true"%s></div>', ilus_class( 'ilus-spacer', $a['class'] ), ilus_style( array( 'height' => ilus_int( $a['size'], 0, 800, 24 ) . 'px' ) ) );
}

function ilus_highlight( $atts, $content, $tag ) {
	$a = ilus_atts(
		array(
			'background' => '',
			'color'      => '',
			'class'      => '',
		),
		$atts,
		$tag
	);
	ilus_assets();
	return sprintf(
		'<mark class="%s"%s>%s</mark>',
		ilus_class( 'ilus-highlight', $a['class'] ),
		ilus_style(
			array(
				'background' => ilus_color( $a['background'] ),
				'color'      => ilus_color( $a['color'] ),
			)
		),
		ilus_content( $content )
	);
}

/** The builder and the renderer share the same allowed types and animations. */
function ilus_text_callout_types() {
	return array(
		'info'    => 'Сведения',
		'success' => 'Успех',
		'warning' => 'Внимание',
		'danger'  => 'Опасно',
	);
}

function ilus_text_callout_animations() {
	return array(
		'none'           => 'Без анимации',
		'flip'           => 'Переворот',
		'wave'           => 'Волна размера',
		'pulse'          => 'Пульсация',
		'bounce'         => 'Подскок',
		'swing'          => 'Качание',
		'glide'          => 'Скольжение',
		'fade'           => 'Мягкое появление',
		'shake'          => 'Дрожание',
		'classic_flip'   => 'Переворот (первая версия)',
		'classic_wave'   => 'Волна размера (первая версия)',
		'classic_pulse'  => 'Пульсация (первая версия)',
		'classic_bounce' => 'Подскок (первая версия)',
		'classic_swing'  => 'Качание (первая версия)',
		'classic_glide'  => 'Скольжение (первая версия)',
		'classic_fade'   => 'Мягкое появление (первая версия)',
		'classic_shake'  => 'Дрожание (первая версия)',
	);
}

function ilus_text_callout( $atts, $content, $tag ) {
	$text = wp_strip_all_tags( (string) $content, true );
	if ( '' === $text ) {
		return '';
	}

	$a = ilus_atts(
		array(
			'type'       => 'info',
			'animation'  => 'none',
			'repeat'     => '1',
			'pause'      => '1000',
			'fill'       => 'yes',
			'background' => '',
			'color'      => '',
			'radius'     => '',
		),
		$atts,
		$tag
	);
	$type      = ilus_pick( $a['type'], array_keys( ilus_text_callout_types() ), 'info' );
	$animation = ilus_pick( $a['animation'], array_keys( ilus_text_callout_animations() ), 'none' );
	$fill      = ilus_yes( $a['fill'] );
	$classes   = 'ilus-text-callout ilus-text-callout--' . $type . ( $fill ? ' ilus-text-callout--filled' : '' );
	$animated  = 'none' !== $animation;
	$motion    = '';
	if ( $animated ) {
		$repeat = is_numeric( $a['repeat'] ) ? (float) $a['repeat'] : -1;
		$motion = sprintf(
			' data-ilus-text-motion="%s" data-ilus-text-repeat="%d" data-ilus-text-pause="%d"',
			esc_attr( $animation ),
			$repeat >= 0 && floor( $repeat ) === $repeat ? (int) min( $repeat, 2147483647 ) : 1,
			ilus_int( $a['pause'], 0, 2147483647, 1000 )
		);
	}
	ilus_assets( $animated );

	return sprintf(
		'<span class="%s"%s%s>%s</span>',
		esc_attr( $classes ),
		$motion,
		ilus_style(
			array(
				'--ilus-text-bg'     => $fill ? ilus_color( $a['background'] ) : '',
				'--ilus-text-radius' => $fill && '' !== $a['radius'] ? ilus_int( $a['radius'], 0, 999, 999 ) . 'px' : '',
				'color'             => ilus_color( $a['color'] ),
			)
		),
		esc_html( $text )
	);
}

function ilus_label( $atts, $content, $tag ) {
	$a = ilus_atts(
		array(
			'type'  => 'default',
			'class' => '',
		),
		$atts,
		$tag
	);
	ilus_assets();
	$type = in_array( $a['type'], array( 'success', 'warning', 'important', 'black', 'info' ), true ) ? $a['type'] : 'default';
	return sprintf( '<span class="%s">%s</span>', ilus_class( 'ilus-label ilus-label--' . $type, $a['class'] ), ilus_content( $content ) );
}

/** Strip editor-inserted boundary tags before formatting plain shortcode text. */
function ilus_quote_content( $content ) {
	$content = preg_replace( '#^\s*(?:</p>|<br\s*/?>)\s*#i', '', (string) $content );
	$content = preg_replace( '#\s*(?:<p>|<br\s*/?>)\s*$#i', '', $content );

	// Format before expanding nested shortcodes so their HTML stays intact.
	return ilus_content( wpautop( $content ) );
}

function ilus_quote( $atts, $content, $tag ) {
	$a = ilus_atts(
		array(
			'cite'  => '',
			'url'   => '',
			'style' => '',
			'class' => '',
		),
		$atts,
		$tag
	);
	ilus_assets();
	$cite = esc_html( $a['cite'] );
	if ( $cite && $a['url'] ) {
		$cite = sprintf( '<a href="%s">%s</a>', esc_url( $a['url'] ), $cite );
	}
	return sprintf(
		'<figure class="%s"><blockquote>%s</blockquote>%s</figure>',
		ilus_class( 'ilus-quote', $a['class'] ),
		ilus_quote_content( $content ),
		$cite ? '<figcaption>' . $cite . '</figcaption>' : ''
	);
}

function ilus_dropcap( $atts, $content, $tag ) {
	$a = ilus_atts(
		array(
			'size'  => '3',
			'style' => '',
			'class' => '',
		),
		$atts,
		$tag
	);
	ilus_assets();
	$size = ilus_int( $a['size'], 1, 5, 3 );
	return sprintf( '<span class="%s"%s>%s</span>', ilus_class( 'ilus-dropcap', $a['class'] ), ilus_style( array( '--ilus-drop' => ( 1 + $size * 0.5 ) . 'em' ) ), ilus_content( $content ) );
}

/** "icon: check" (Shortcodes Ultimate syntax) or a plain marker name. */
function ilus_list_marker( $icon ) {
	$icon = strtolower( trim( preg_replace( '/^icon:\s*/i', '', (string) $icon ) ) );
	$map  = array(
		'check'        => 'check',
		'check-circle' => 'check',
		'ok'           => 'check',
		'arrow'        => 'arrow',
		'arrow-right'  => 'arrow',
		'chevron'      => 'arrow',
		'angle-right'  => 'arrow',
		'times'        => 'cross',
		'close'        => 'cross',
		'cross'        => 'cross',
		'minus'        => 'cross',
		'star'         => 'star',
		'circle'       => 'dot',
		'dot'          => 'dot',
	);
	return isset( $map[ $icon ] ) ? $map[ $icon ] : 'dot';
}

function ilus_list( $atts, $content, $tag ) {
	$a = ilus_atts(
		array(
			'icon'       => 'dot',
			'icon_color' => '',
			'indent'     => '0',
			'class'      => '',
		),
		$atts,
		$tag
	);
	ilus_assets();
	return sprintf(
		'<div class="%s"%s>%s</div>',
		ilus_class( 'ilus-list ilus-list--' . ilus_list_marker( $a['icon'] ), $a['class'] ),
		ilus_style(
			array(
				'--ilus-mark'   => ilus_color( $a['icon_color'] ),
				'margin-left'   => 0 !== ilus_int( $a['indent'], -100, 100, 0 ) ? ilus_int( $a['indent'], -100, 100, 0 ) . 'px' : '',
			)
		),
		ilus_content( $content )
	);
}

/** Hover or keyboard focus shows the hint; works without JavaScript. */
function ilus_tooltip( $atts, $content, $tag ) {
	$a = ilus_atts(
		array(
			'text'     => '',
			'title'    => '',
			'position' => 'top',
			'class'    => '',
		),
		$atts,
		$tag
	);
	ilus_assets();
	$pos  = in_array( $a['position'], array( 'top', 'bottom', 'left', 'right' ), true ) ? $a['position'] : 'top';
	$tip  = ( $a['title'] ? '<b>' . esc_html( $a['title'] ) . '</b> ' : '' ) . wp_kses_post( $a['text'] );
	$id   = wp_unique_id( 'ilus-tip-' );
	return sprintf(
		'<span class="%s" tabindex="0" aria-describedby="%s">%s<span class="ilus-tip__box" role="tooltip" id="%s">%s</span></span>',
		ilus_class( 'ilus-tip ilus-tip--' . $pos, $a['class'] ),
		esc_attr( $id ),
		ilus_content( $content ),
		esc_attr( $id ),
		$tip
	);
}
