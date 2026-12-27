<?php
/**
 * Registration and small helpers shared by every shortcode.
 *
 * @package IluhinShortcodes
 */

defined( 'ABSPATH' ) || exit;

/**
 * Every shortcode: name => callback. Each is registered as ilu_<name>, and as su_<name>
 * when no other plugin owns that tag, so old Shortcodes Ultimate content keeps working.
 */
function ilus_shortcodes() {
	return array(
		'button'    => 'ilus_button',
		'box'       => 'ilus_box',
		'note'      => 'ilus_note',
		'heading'   => 'ilus_heading',
		'divider'   => 'ilus_divider',
		'spacer'    => 'ilus_spacer',
		'highlight' => 'ilus_highlight',
		'text_callout' => 'ilus_text_callout',
		'label'     => 'ilus_label',
		'quote'     => 'ilus_quote',
		'dropcap'   => 'ilus_dropcap',
		'list'      => 'ilus_list',
		'tooltip'   => 'ilus_tooltip',
		'row'       => 'ilus_row',
		'column'    => 'ilus_column',
		'tabs'      => 'ilus_tabs',
		'tab'       => 'ilus_tab',
		'accordion' => 'ilus_accordion',
		'spoiler'   => 'ilus_spoiler',
		'youtube'   => 'ilus_youtube',
		'lightbox'  => 'ilus_lightbox',
		'discuss'   => 'ilus_discuss',
		'slider'    => 'ilus_slider',
		'slide'     => 'ilus_slide',
		'text_slider' => 'ilus_text_slider',
		'text_slide'  => 'ilus_text_slide',
		'app'         => 'ilus_app',
	);
}

function ilus_register_all() {
	foreach ( ilus_shortcodes() as $name => $callback ) {
		add_shortcode( 'ilu_' . $name, $callback );
		if ( ! shortcode_exists( 'su_' . $name ) ) {
			add_shortcode( 'su_' . $name, $callback );
		}
	}
	// Extra tags have their own parameters. Leave any su_* implementations untouched.
	foreach ( ilus_extra_tags() as $name ) {
		add_shortcode( 'ilu_' . $name, 'ilus_' . $name );
	}
	// Before the core handler (10), which only knows /embed/ addresses.
	wp_embed_register_handler( 'ilus_youtube', '#^https?://(?:(?:www|m|music)\.)?(?:youtu\.be|youtube(?:-nocookie)?\.com)/#i', 'ilus_youtube_embed', 5 );
	wp_register_style( 'iluhin-shortcodes', ILUS_URI . '/assets/shortcodes.css', array(), ilus_ver( 'assets/shortcodes.css' ) );
	wp_register_script( 'iluhin-shortcodes', ILUS_URI . '/assets/shortcodes.js', array(), ilus_ver( 'assets/shortcodes.js' ), true );
	wp_register_style( 'iluhin-slider', ILUS_URI . '/assets/slider.css', array( 'iluhin-shortcodes' ), ilus_ver( 'assets/slider.css' ) );
	wp_register_script( 'iluhin-slider', ILUS_URI . '/assets/slider.js', array(), ilus_ver( 'assets/slider.js' ), true );
}

/** Words the scripts put on the page: script handle => words. */
function ilus_script_labels() {
	return array(
		'ilus-clock'        => array( 'дн.', 'ч.', 'мин.', 'сек.' ),
		'ilus-code'         => array( 'Скопировано', 'Нажмите Ctrl+C' ),
		'iluhin-shortcodes' => array( 'Просмотр', 'Закрыть', 'Предыдущая', 'Следующая', 'Видео' ),
		'iluhin-slider'     => array( 'Видео YouTube', 'Запустить', 'Пауза' ),
	);
}

/** Passes translated words to the scripts of this page; iluhin_text is answered by the translate module. */
function ilus_print_script_labels() {
	foreach ( ilus_script_labels() as $handle => $labels ) {
		if ( ! wp_script_is( $handle, 'enqueued' ) ) {
			continue;
		}
		$words = array();
		foreach ( $labels as $label ) {
			$text = apply_filters( 'iluhin_text', $label );
			if ( $text !== $label ) {
				$words[ $label ] = $text;
			}
		}
		if ( $words ) {
			wp_add_inline_script( $handle, 'window.ilusText=Object.assign(window.ilusText||{},' . wp_json_encode( $words, JSON_HEX_TAG | JSON_HEX_AMP ) . ');', 'before' );
		}
	}
}

function ilus_ver( $file ) {
	$path = ILUS_DIR . '/' . $file;
	return file_exists( $path ) ? ILUS_VERSION . '-' . filemtime( $path ) : ILUS_VERSION;
}

/** Load the shared styles and, for interactive shortcodes, the shared script. */
function ilus_assets( $script = false ) {
	wp_enqueue_style( 'iluhin-shortcodes' );
	if ( $script ) {
		wp_enqueue_script( 'iluhin-shortcodes' );
	}
}

/** Defaults merged with the given attributes; names follow Shortcodes Ultimate where they overlap. */
function ilus_atts( $defaults, $atts, $tag ) {
	return shortcode_atts( $defaults, is_array( $atts ) ? $atts : array(), $tag );
}

function ilus_yes( $value ) {
	return in_array( strtolower( trim( (string) $value ) ), array( 'yes', 'true', '1', 'on', 'да' ), true );
}

/** A hex colour or '' (never raw user CSS). */
function ilus_color( $value ) {
	$c = sanitize_hex_color( trim( (string) $value ) );
	return $c ? $c : '';
}

/** The value when it is one of the allowed ones, else the default. */
function ilus_pick( $value, $allowed, $default ) {
	$value = strtolower( trim( (string) $value ) );
	return in_array( $value, $allowed, true ) ? $value : $default;
}

function ilus_int( $value, $min, $max, $default ) {
	if ( ! is_numeric( $value ) ) {
		return $default;
	}
	return max( $min, min( $max, (int) $value ) );
}

/** Inline style from property => value pairs, skipping empty values. */
function ilus_style( $props ) {
	$out = '';
	foreach ( $props as $prop => $value ) {
		if ( '' !== $value && null !== $value ) {
			$out .= $prop . ':' . $value . ';';
		}
	}
	return $out ? ' style="' . esc_attr( $out ) . '"' : '';
}

/** Extra classes from the class attribute, sanitized one by one. */
function ilus_class( $base, $extra = '' ) {
	$list = array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', $base . ' ' . $extra ) ) );
	return esc_attr( implode( ' ', $list ) );
}

/**
 * Nested content: run inner shortcodes and drop the stray paragraph tags wpautop leaves
 * around them ("</p>" right after the opening tag, "<p>" right before the closing one).
 */
function ilus_content( $content ) {
	$content = do_shortcode( shortcode_unautop( trim( (string) $content ) ) );
	$content = preg_replace( '#^\s*(</p>|<br\s*/?>)\s*#i', '', $content );
	$content = preg_replace( '#\s*(<p>|<br\s*/?>)\s*$#i', '', $content );
	return apply_filters( 'ilus_content', $content );
}
