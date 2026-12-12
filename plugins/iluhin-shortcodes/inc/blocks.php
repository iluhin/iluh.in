<?php
/**
 * Block shortcodes: box with a title, coloured note.
 *
 * @package IluhinShortcodes
 */

defined( 'ABSPATH' ) || exit;

function ilus_box( $atts, $content, $tag ) {
	$a = ilus_atts(
		array(
			'title'       => '',
			'box_color'   => '',
			'title_color' => '',
			'radius'      => '',
			'style'       => '',
			'class'       => '',
		),
		$atts,
		$tag
	);
	ilus_assets();
	return sprintf(
		'<div class="%s"%s>%s<div class="ilus-box__body">%s</div></div>',
		ilus_class( 'ilus-box', $a['class'] ),
		ilus_style(
			array(
				'--ilus-box'    => ilus_color( $a['box_color'] ),
				'--ilus-box-on' => ilus_color( $a['title_color'] ),
				'border-radius' => '' !== $a['radius'] ? ilus_int( $a['radius'], 0, 40, 14 ) . 'px' : '',
			)
		),
		'' !== $a['title'] ? '<div class="ilus-box__title">' . esc_html( $a['title'] ) . '</div>' : '',
		ilus_content( $content )
	);
}

function ilus_note( $atts, $content, $tag ) {
	$a = ilus_atts(
		array(
			'type'       => 'info',
			'note_color' => '',
			'text_color' => '',
			'radius'     => '',
			'class'      => '',
		),
		$atts,
		$tag
	);
	ilus_assets();
	$type = in_array( $a['type'], array( 'success', 'warning', 'danger' ), true ) ? $a['type'] : 'info';
	return sprintf(
		'<div class="%s"%s>%s</div>',
		ilus_class( 'ilus-note ilus-note--' . $type, $a['class'] ),
		ilus_style(
			array(
				'--ilus-note'   => ilus_color( $a['note_color'] ),
				'color'         => ilus_color( $a['text_color'] ),
				'border-radius' => '' !== $a['radius'] ? ilus_int( $a['radius'], 0, 40, 12 ) . 'px' : '',
			)
		),
		ilus_content( $content )
	);
}
