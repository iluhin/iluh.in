<?php
/**
 * Sliders: [ilu_slider] for photos and video, [ilu_text_slider] for short texts, and the icon set
 * they share with the shortcode builder. One script (assets/slider.js) drives both; it loads only
 * on pages that render a slider. Without JavaScript a slider is a strip that scrolls sideways.
 *
 * @package IluhinShortcodes
 */

defined( 'ABSPATH' ) || exit;

/** Icon set: name => inner SVG markup on a 24px grid, drawn with currentColor strokes. */
function ilus_icons() {
	return array(
		'quote'  => '<path d="M6 7h4v4c0 3-1.5 5-4 6M14 7h4v4c0 3-1.5 5-4 6"/>',
		'star'   => '<path d="M12 3l2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3l-5.6 2.9 1.1-6.2L3 9.6l6.2-.9z"/>',
		'heart'  => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>',
		'check'  => '<path d="M4 12.5l5 5L20 6.5"/>',
		'bolt'   => '<path d="M13 3L5 14h6l-1 7 8-11h-6z"/>',
		'bulb'   => '<path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2.1h5c0-.9.4-1.6 1-2.1A6 6 0 0 0 12 3z"/>',
		'chat'   => '<path d="M4 5h16v11H9l-5 4z"/>',
		'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/>',
		'rocket' => '<path d="M5 15c-1 1-1.5 3.5-1.5 5.5 2 0 4.5-.5 5.5-1.5M9 15l-3-3c1.5-4 5-8 13-8 0 8-4 11.5-8 13z"/><circle cx="15" cy="9" r="1.5"/>',
		'award'  => '<circle cx="12" cy="9" r="6"/><path d="M8.5 14L7 22l5-3 5 3-1.5-8"/>',
		'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/>',
		'phone'  => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a1 1 0 0 1-1 1A16 16 0 0 1 4 5a1 1 0 0 1 1-1z"/>',
		'mail'   => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
		'globe'  => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.5 3.8 5.5 3.8 9s-1.3 6.5-3.8 9c-2.5-2.5-3.8-5.5-3.8-9S9.5 5.5 12 3z"/>',
		'woman' => '<path d="M4 21c0-6 16-6 16 0M7 15l-3-1c2-3 0-12 8-12s6 9 8 12l-3 1M7.5 8Q11 8 12 5Q13 8 16.5 8C16.5 16 7.5 16 7.5 8Z"/>',
		'users' => '<path d="M2 21c0-7 14-7 14 0M13 8a4 4 0 1 1-8 0 4 4 0 1 1 8 0M16 4a4 4 0 0 1 0 8M17 16q5 1 5 5"/>',
		'smile' => '<path d="M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M8 14q4 5 8 0M9 9h.1M15 9h.1"/>',
		'like' => '<path d="M7 10H3v11h4ZM7 10c3-2 4-5 5-8 3 0 3 3 2 7h5q3 0 2 4l-1.5 6q-.5 2-3 2H7Z"/>',
		'home' => '<path d="M2 11l10-9 10 9M5 9v12h5v-6h4v6h5V9"/>',
		'briefcase' => '<path d="M2 7h20v13H2ZM8 7V4h8v3M2 11q10 5 20 0M12 13v2"/>',
		'calendar' => '<path d="M3 5h18v16H3ZM7 3v4M17 3v4M3 10h18"/>',
		'bookmark' => '<path d="M5 3h14v18l-7-5-7 5Z"/>',
		'flag' => '<path d="M5 22V3q4-2 8 0t8 0v11q-4 2-8 0t-8 0"/>',
		'sun' => '<path d="M16 12a4 4 0 1 1-8 0 4 4 0 1 1 8 0M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1 1M18 18l1 1M5 19l1-1M18 6l1-1"/>',
		'moon' => '<path d="M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10Z"/>',
		'camera' => '<path d="M2 7h5l2-3h6l2 3h5v13H2ZM16 13a4 4 0 1 1-8 0 4 4 0 1 1 8 0"/>',
		'gift' => '<path d="M2 8h20v4H2ZM4 12v9h16v-9M12 8v13M12 8C-1 8 8-5 12 8C25 8 16-5 12 8"/>',
		'code'   => '<path d="M8 7l-5 5 5 5M16 7l5 5-5 5M14 4l-4 16"/>',
	);
}

/** Full SVG for an icon name, or '' when there is no such icon. */
function ilus_icon( $name ) {
	$icons = ilus_icons();
	$name  = (string) $name;
	if ( ! isset( $icons[ $name ] ) ) {
		return '';
	}
	return '<svg class="ilus-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icons[ $name ] . '</svg>';
}

function ilus_slider_assets() {
	ilus_assets();
	wp_enqueue_style( 'iluhin-slider' );
	wp_enqueue_script( 'iluhin-slider' );
}

/** A note only editors see, for a slider that has nothing to show. */
function ilus_slider_error( $message ) {
	return current_user_can( 'edit_posts' ) ? '<p class="ilus-error">' . esc_html( $message ) . '</p>' : '';
}

/** Navigation shared by both sliders: arrows, dots or counter, autoplay pause button. Hidden until the script runs. */
function ilus_slider_controls( $a, $count ) {
	$arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="%s"/></svg>';
	$out   = array(
		'arrows' => '',
		'dots'   => '',
		'play'   => '',
	);
	if ( $count < 2 ) {
		return $out;
	}
	if ( ilus_yes( $a['arrows'] ) ) {
		$out['arrows'] = '<button type="button" class="ilus-slider__prev" aria-label="Предыдущий слайд" hidden>' . sprintf( $arrow, 'M15 5l-7 7 7 7' ) . '</button>'
			. '<button type="button" class="ilus-slider__next" aria-label="Следующий слайд" hidden>' . sprintf( $arrow, 'M9 5l7 7-7 7' ) . '</button>';
	}
	$dots = ilus_pick( $a['dots'], array( 'dots', 'lines', 'numbers', 'none' ), 'dots' );
	if ( 'numbers' === $dots ) {
		$out['dots'] = '<p class="ilus-slider__count" hidden><span>1</span> / ' . (int) $count . '</p>';
	} elseif ( 'none' !== $dots ) {
		$buttons = '';
		for ( $i = 1; $i <= $count; $i++ ) {
			$buttons .= sprintf( '<button type="button" class="ilus-slider__dot" aria-label="Слайд %d"%s></button>', $i, 1 === $i ? ' aria-current="true"' : '' );
		}
		$out['dots'] = '<div class="ilus-slider__dots" hidden>' . $buttons . '</div>';
	}
	if ( ilus_yes( $a['autoplay'] ) ) {
		$out['play'] = '<button type="button" class="ilus-slider__play" aria-label="Пауза" hidden><span aria-hidden="true"></span></button>';
	}
	return $out;
}

/** Opening tag of a slider root with its data attributes and colour properties. */
function ilus_slider_open( $classes, $a, $props ) {
	return sprintf(
		'<section class="%s" data-ilus-slider data-view="%s" data-autoplay="%d" data-loop="%d" aria-roledescription="карусель" aria-label="%s"%s>',
		ilus_class( $classes, $a['class'] ),
		esc_attr( $a['view'] ),
		ilus_yes( $a['autoplay'] ) ? 1000 * ilus_int( $a['interval'], 2, 30, 5 ) : 0,
		ilus_yes( $a['loop'] ) ? 1 : 0,
		esc_attr( $a['title'] ),
		ilus_style( $props )
	);
}

/** Classes and properties both sliders share: arrows, dots and their colours. */
function ilus_slider_common( $a ) {
	$dots = ilus_pick( $a['dots'], array( 'dots', 'lines', 'numbers', 'none' ), 'dots' );
	return array(
		' ilus-slider--' . ilus_pick( $a['arrow_style'], array( 'circle', 'square', 'bare' ), 'circle' ) . ( 'dots' !== $dots ? ' ilus-slider--dots-' . $dots : '' ),
		array(
			'--ilus-sl-acc'      => ilus_color( $a['accent'] ),
			'--ilus-sl-arrow-bg' => ilus_color( $a['arrow_bg'] ),
			'--ilus-sl-arrow'    => ilus_color( $a['arrow_color'] ),
			'--ilus-sl-dot'      => ilus_color( $a['dot_color'] ),
			'--ilus-sl-radius'   => '' !== $a['radius'] ? ilus_int( $a['radius'], 0, 40, 14 ) . 'px' : '',
		),
	);
}

/** Defaults both sliders share. */
function ilus_slider_shared_defaults() {
	return array(
		'arrows'      => 'yes',
		'arrow_style' => 'circle',
		'dots'        => 'dots',
		'autoplay'    => 'no',
		'interval'    => '5',
		'loop'        => 'yes',
		'accent'      => '',
		'arrow_bg'    => '',
		'arrow_color' => '',
		'dot_color'   => '',
		'radius'      => '',
		'title'       => 'Слайдер',
		'class'       => '',
	);
}

/** Library attachments as slide items; ids that are not images or videos are skipped. */
function ilus_slider_media( $ids ) {
	$items = array();
	foreach ( wp_parse_id_list( $ids ) as $id ) {
		$mime = (string) get_post_mime_type( $id );
		if ( 0 === strpos( $mime, 'image/' ) ) {
			$items[] = array(
				'type'    => 'image',
				'id'      => $id,
				'thumb'   => (string) wp_get_attachment_image_url( $id, 'thumbnail' ),
				'caption' => (string) wp_get_attachment_caption( $id ),
			);
		} elseif ( 0 === strpos( $mime, 'video/' ) ) {
			$poster  = get_post_thumbnail_id( $id );
			$items[] = array(
				'type'    => 'video',
				'src'     => (string) wp_get_attachment_url( $id ),
				'poster'  => $poster ? (string) wp_get_attachment_image_url( $poster, 'large' ) : '',
				'thumb'   => $poster ? (string) wp_get_attachment_image_url( $poster, 'thumbnail' ) : '',
				'caption' => (string) wp_get_attachment_caption( $id ),
			);
		}
	}
	return $items;
}

/** [ilu_slide]: one slide from an address (picture, video file or YouTube), collected by the enclosing slider. */
function ilus_slide( $atts, $content, $tag ) {
	$a = ilus_atts(
		array(
			'src'     => '',
			'url'     => '',
			'caption' => '',
			'alt'     => '',
			'poster'  => '',
		),
		$atts,
		$tag
	);
	if ( empty( $GLOBALS['ilus_slides'] ) ) {
		return '';
	}
	$src = trim( $a['src'] ? $a['src'] : $a['url'] );
	$yt  = ilus_youtube_id( $src );
	if ( $yt ) {
		$item = array(
			'type'   => 'youtube',
			'yt'     => $yt,
			'poster' => $a['poster'] ? $a['poster'] : 'https://i.ytimg.com/vi/' . $yt . '/hqdefault.jpg',
			'thumb'  => $a['poster'] ? $a['poster'] : 'https://i.ytimg.com/vi/' . $yt . '/mqdefault.jpg',
		);
	} elseif ( ( $src && '' !== esc_url_raw( $src, array( 'http', 'https' ) ) ) || 0 === strpos( $src, '/' ) ) {
		$video = (bool) preg_match( '#\.(mp4|webm|mov)(\?.*)?$#i', $src );
		$item  = array(
			'type'   => $video ? 'video' : 'image',
			'src'    => $src,
			'alt'    => $a['alt'],
			'poster' => $a['poster'],
			'thumb'  => $video ? $a['poster'] : $src,
		);
	} else {
		return '';
	}
	$item['caption'] = $a['caption'];
	$GLOBALS['ilus_slides'][ count( $GLOBALS['ilus_slides'] ) - 1 ][] = $item;
	return '';
}

/** Markup of one slide's media. */
function ilus_slider_item_html( $item, $index ) {
	$loading = $index ? 'lazy' : 'eager';
	switch ( $item['type'] ) {
		case 'image':
			if ( isset( $item['id'] ) ) {
				return wp_get_attachment_image(
					$item['id'],
					'large',
					false,
					array(
						'class'   => 'ilus-slider__media',
						'loading' => $loading,
					)
				);
			}
			return sprintf( '<img class="ilus-slider__media" src="%s" alt="%s" loading="%s">', esc_url( $item['src'] ), esc_attr( $item['alt'] ), $loading );
		case 'video':
			return sprintf(
				'<video class="ilus-slider__media" src="%s"%s controls playsinline preload="metadata"></video>',
				esc_url( $item['src'] ),
				$item['poster'] ? ' poster="' . esc_url( $item['poster'] ) . '"' : ''
			);
		default:
			return sprintf(
				'<button type="button" class="ilus-yt ilus-slider__media" data-ilus-yt="%s" aria-label="Смотреть видео"><img src="%s" alt="" loading="%s"><span class="ilus-yt__play" aria-hidden="true"></span></button>',
				esc_attr( $item['yt'] ),
				esc_url( $item['poster'] ),
				$loading
			);
	}
}

/**
 * Old Shortcodes Ultimate sliders: source="media: 1,2" becomes ids, a numeric autoplay
 * (milliseconds) becomes autoplay + interval. Returns the attributes and an error for other sources.
 */
function ilus_slider_su( $atts ) {
	$error = '';
	if ( isset( $atts['source'] ) ) {
		if ( preg_match( '/^\s*media\s*:\s*([\d,\s]+)$/i', $atts['source'], $m ) ) {
			$atts['ids'] = $m[1];
		} else {
			$kind  = strtok( trim( $atts['source'] ), ':' );
			$error = '[su_slider]: источник «' . $kind . '» не поддерживается';
		}
	}
	if ( isset( $atts['autoplay'] ) && is_numeric( $atts['autoplay'] ) ) {
		$ms               = (int) $atts['autoplay'];
		$atts['autoplay'] = $ms >= 1000 ? 'yes' : 'no';
		if ( $ms >= 1000 ) {
			$atts['interval'] = (string) round( $ms / 1000 );
		}
	}
	return array( $atts, $error );
}

function ilus_slider( $atts, $content, $tag ) {
	$atts  = is_array( $atts ) ? $atts : array();
	$error = '';
	if ( 0 === strpos( $tag, 'su_' ) ) {
		list( $atts, $error ) = ilus_slider_su( $atts );
	}
	$view = ilus_pick( isset( $atts['view'] ) ? $atts['view'] : '', array( 'classic', 'thumbs', 'thumbs-side', 'carousel', 'stories' ), 'classic' );
	// Stories are a portrait autoplaying view unless told otherwise.
	$a = ilus_atts(
		array(
			'ids'        => '',
			'view'       => 'classic',
			'ratio'      => 'stories' === $view ? '9:16' : '16:9',
			'fit'        => 'cover',
			'captions'   => 'yes',
			'background' => '',
			'source'     => '',
		) + ( 'stories' === $view ? array( 'autoplay' => 'yes' ) : array() ) + ilus_slider_shared_defaults(),
		$atts,
		$tag
	);
	$a['view'] = $view;

	$GLOBALS['ilus_slides'][] = array();
	do_shortcode( (string) $content );
	$items = array_merge( ilus_slider_media( $a['ids'] ), array_pop( $GLOBALS['ilus_slides'] ) );
	if ( $error || ! $items ) {
		return ilus_slider_error( $error ? $error : '[ilu_slider]: нет слайдов' );
	}
	ilus_slider_assets();

	$ratios          = array(
		'16:9' => '16 / 9',
		'4:3'  => '4 / 3',
		'3:2'  => '3 / 2',
		'1:1'  => '1 / 1',
		'4:5'  => '4 / 5',
		'9:16' => '9 / 16',
	);
	$count           = count( $items );
	$controls        = ilus_slider_controls( $a, $count );
	list( $c, $p )   = ilus_slider_common( $a );
	$p['--ilus-sl-ratio'] = $ratios[ isset( $ratios[ $a['ratio'] ] ) ? $a['ratio'] : '16:9' ];
	$p['--ilus-sl-bg']    = ilus_color( $a['background'] );
	$classes         = 'ilus-slider ilus-slider--' . $view . $c
		. ( ilus_yes( $a['captions'] ) ? '' : ' ilus-slider--nocap' )
		. ( 'contain' === $a['fit'] ? ' ilus-slider--contain' : '' );

	$slides = '';
	$thumbs = '';
	$bars   = '';
	foreach ( $items as $i => $item ) {
		$caption = ilus_yes( $a['captions'] ) && '' !== $item['caption'] ? '<p class="ilus-slider__cap">' . esc_html( $item['caption'] ) . '</p>' : '';
		$slides .= sprintf(
			'<div class="ilus-slider__slide%s" role="group" aria-roledescription="слайд" aria-label="%d из %d" data-type="%s">%s%s</div>',
			0 === $i ? ' is-active' : '',
			$i + 1,
			$count,
			esc_attr( $item['type'] ),
			ilus_slider_item_html( $item, $i ),
			$caption
		);
		$thumbs .= sprintf(
			'<button type="button" class="ilus-slider__thumb%s" aria-label="Слайд %d"%s>%s</button>',
			'image' === $item['type'] ? '' : ' ilus-slider__thumb--video',
			$i + 1,
			0 === $i ? ' aria-current="true"' : '',
			$item['thumb'] ? '<img src="' . esc_url( $item['thumb'] ) . '" alt="" loading="lazy">' : ''
		);
		$bars .= '<span class="ilus-slider__bar"><i></i></span>';
	}
	$has_thumbs = in_array( $view, array( 'thumbs', 'thumbs-side' ), true ) && $count > 1;
	return ilus_slider_open( $classes, $a, $p )
		. '<div class="ilus-slider__main"><div class="ilus-slider__frame">'
		. ( 'stories' === $view && $count > 1 ? '<div class="ilus-slider__bars" aria-hidden="true">' . $bars . '</div>' : '' )
		. '<div class="ilus-slider__track" tabindex="0">' . $slides . '</div>'
		. $controls['arrows'] . $controls['play']
		. '</div>' . ( 'stories' === $view ? '' : $controls['dots'] ) . '</div>'
		. ( $has_thumbs ? '<div class="ilus-slider__thumbs" hidden>' . $thumbs . '</div>' : '' )
		. '</section>';
}

/** [ilu_text_slide]: one text slide with an optional icon or picture, title and caption. */
function ilus_text_slide( $atts, $content, $tag ) {
	$a = ilus_atts(
		array(
			'icon'    => '',
			'image'   => '',
			'title'   => '',
			'caption' => '',
		),
		$atts,
		$tag
	);
	if ( empty( $GLOBALS['ilus_text_slides'] ) ) {
		return ilus_content( $content );
	}
	$media = '';
	if ( '' !== $a['image'] ) {
		$src   = is_numeric( $a['image'] ) ? (string) wp_get_attachment_image_url( (int) $a['image'], 'thumbnail' ) : $a['image'];
		$media = $src ? '<img src="' . esc_url( $src ) . '" alt="" loading="lazy">' : '';
	}
	if ( '' === $media ) {
		$media = ilus_icon( $a['icon'] );
	}
	$GLOBALS['ilus_text_slides'][ count( $GLOBALS['ilus_text_slides'] ) - 1 ][] =
		( $media ? '<div class="ilus-ts__media">' . $media . '</div>' : '' )
		. ( '' !== $a['title'] ? '<p class="ilus-ts__title">' . esc_html( $a['title'] ) . '</p>' : '' )
		. '<div class="ilus-ts__text">' . ilus_content( $content ) . '</div>'
		. ( '' !== $a['caption'] ? '<p class="ilus-ts__caption">' . esc_html( $a['caption'] ) . '</p>' : '' );
	return '';
}

function ilus_text_slider( $atts, $content, $tag ) {
	$a = ilus_atts(
		array(
			'view'       => 'single',
			'per_view'   => '3',
			'align'      => 'center',
			'icon_shape' => 'circle',
			'background' => '',
			'color'      => '',
			'icon_color' => '',
			'interval'   => '6',
		) + ilus_slider_shared_defaults(),
		$atts,
		$tag
	);
	$a['view'] = ilus_pick( $a['view'], array( 'single', 'cards' ), 'single' );

	$GLOBALS['ilus_text_slides'][] = array();
	do_shortcode( (string) $content );
	$slides = array_pop( $GLOBALS['ilus_text_slides'] );
	if ( ! $slides ) {
		return ilus_slider_error( '[ilu_text_slider]: нет слайдов' );
	}
	ilus_slider_assets();
	$count         = count( $slides );
	$controls      = ilus_slider_controls( $a, $count );
	list( $c, $p ) = ilus_slider_common( $a );
	$p            += array(
		'--ilus-sl-per'  => 'cards' === $a['view'] ? ilus_int( $a['per_view'], 1, 3, 3 ) : '',
		'--ilus-ts-bg'   => ilus_color( $a['background'] ),
		'--ilus-ts-color' => ilus_color( $a['color'] ),
		'--ilus-ts-icon' => ilus_color( $a['icon_color'] ),
	);
	$classes = 'ilus-slider ilus-slider--text ilus-slider--' . $a['view'] . $c
		. ( in_array( $a['align'], array( 'left', 'right' ), true ) ? ' ilus-slider--align-' . $a['align'] : '' )
		. ' ilus-slider--icon-' . ilus_pick( $a['icon_shape'], array( 'circle', 'square', 'none' ), 'circle' );
	$html = '';
	foreach ( $slides as $i => $slide ) {
		$html .= sprintf(
			'<div class="ilus-slider__slide%s" role="group" aria-roledescription="слайд" aria-label="%d из %d">%s</div>',
			0 === $i ? ' is-active' : '',
			$i + 1,
			$count,
			$slide
		);
	}
	return ilus_slider_open( $classes, $a, $p )
		. '<div class="ilus-slider__main"><div class="ilus-slider__frame"><div class="ilus-slider__track" tabindex="0">' . $html . '</div>'
		. $controls['arrows'] . $controls['play'] . '</div>' . $controls['dots'] . '</div></section>';
}
