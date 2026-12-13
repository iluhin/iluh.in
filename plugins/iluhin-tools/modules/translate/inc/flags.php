<?php
/**
 * Round flag icons for the language switch. Inline SVG, because Windows does not draw
 * emoji flags. Drawn in a 30x30 box and shown as a circle by the theme.
 *
 * @package Iluhin_Translate
 */

defined( 'ABSPATH' ) || exit;

/** Stripes of equal or weighted size: $dir is 'h' (top to bottom) or 'v' (left to right). */
function ilt_flag_stripes( $dir, $colors, $weights = null ) {
	$weights = $weights ? $weights : array_fill( 0, count( $colors ), 1 );
	$unit    = 30 / array_sum( $weights );
	$at      = 0;
	$out     = '';
	foreach ( $colors as $i => $color ) {
		$size = $weights[ $i ] * $unit;
		$out .= 'h' === $dir
			? sprintf( '<rect x="0" y="%.2f" width="30" height="%.2f" fill="%s"/>', $at, $size + 0.1, $color )
			: sprintf( '<rect x="%.2f" y="0" width="%.2f" height="30" fill="%s"/>', $at, $size + 0.1, $color );
		$at  += $size;
	}
	return $out;
}

/** SVG body of a flag for a language code, or '' when there is none. */
function ilt_flag_svg( $code ) {
	// shortcut: one country per language (en = United Kingdom, pt = Brazil, as in ilt_locale), add region subtags when a site needs en-US next to en-GB.
	$lang = strtolower( substr( $code, 0, 2 ) );
	switch ( $lang ) {
		case 'ru':
			return ilt_flag_stripes( 'h', array( '#fff', '#0039a6', '#d52b1e' ) );
		case 'de':
			return ilt_flag_stripes( 'h', array( '#000', '#dd0000', '#ffce00' ) );
		case 'uk':
			return ilt_flag_stripes( 'h', array( '#0057b7', '#ffd700' ) );
		case 'es':
			return ilt_flag_stripes( 'h', array( '#aa151b', '#f1bf00', '#aa151b' ), array( 1, 2, 1 ) );
		case 'fr':
			return ilt_flag_stripes( 'v', array( '#002395', '#fff', '#ed2939' ) );
		case 'it':
			return ilt_flag_stripes( 'v', array( '#009246', '#fff', '#ce2b37' ) );
		case 'en':
			return '<rect width="30" height="30" fill="#012169"/><path d="M0 0L30 30M30 0L0 30" stroke="#fff" stroke-width="6"/><path d="M0 0L30 30M30 0L0 30" stroke="#c8102e" stroke-width="2"/><path d="M15 0V30M0 15H30" stroke="#fff" stroke-width="10"/><path d="M15 0V30M0 15H30" stroke="#c8102e" stroke-width="6"/>';
		case 'ja':
			return '<rect width="30" height="30" fill="#fff"/><circle cx="15" cy="15" r="8" fill="#bc002d"/>';
		case 'zh':
			return '<rect width="30" height="30" fill="#de2910"/><polygon points="9,5 10.2,8.4 13.8,8.5 10.9,10.6 11.9,14 9,12 6.1,14 7.1,10.6 4.2,8.5 7.8,8.4" fill="#ffde00"/>';
		case 'ko':
			return '<rect width="30" height="30" fill="#fff"/><path d="M7 15a8 8 0 0 1 16 0z" fill="#cd2e3a"/><path d="M7 15a8 8 0 0 0 16 0z" fill="#0047a0"/>';
		case 'tr':
			return '<rect width="30" height="30" fill="#e30a17"/><circle cx="13" cy="15" r="7.5" fill="#fff"/><circle cx="15" cy="15" r="6" fill="#e30a17"/><circle cx="21.5" cy="15" r="2.2" fill="#fff"/>';
		case 'kk':
			return '<rect width="30" height="30" fill="#00afca"/><circle cx="15" cy="15" r="6" fill="#fec50c"/>';
		case 'pt':
			return '<rect width="30" height="30" fill="#009c3b"/><polygon points="3,15 15,5 27,15 15,25" fill="#ffdf00"/><circle cx="15" cy="15" r="6" fill="#002776"/>';
	}
	return '';
}

/** Round flag, or a round badge with the code when no flag is drawn for the language. */
function ilt_flag( $code ) {
	$svg = ilt_flag_svg( $code );
	if ( '' === $svg ) {
		return sprintf( '<span class="ilt-flag ilt-flag--code" aria-hidden="true" data-ilt-keep>%s</span>', esc_html( strtoupper( substr( $code, 0, 2 ) ) ) );
	}
	return '<span class="ilt-flag" aria-hidden="true"><svg viewBox="0 0 30 30" focusable="false">' . $svg . '</svg></span>';
}
