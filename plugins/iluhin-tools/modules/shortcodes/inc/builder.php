<?php
/**
 * Shortcode builder, server side: the window's assets on post edit screens, the "Шорткод" button
 * of the classic editor, the "Шорткод ILUHIN" block and the live preview endpoint.
 *
 * @package IluhinShortcodes
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'ilus_builder_register', 21 );
add_action( 'admin_enqueue_scripts', 'ilus_builder_editor_assets' );
add_action( 'enqueue_block_editor_assets', 'ilus_builder_block_assets' );
add_action( 'media_buttons', 'ilus_builder_media_button', 20 );
add_action( 'wp_ajax_ilus_preview', 'ilus_preview_ajax' );

function ilus_builder_register() {
	wp_register_style( 'ilus-builder', ILUS_URI . '/assets/builder.css', array( 'dashicons' ), ilus_ver( 'assets/builder.css' ) );
	wp_register_script( 'ilus-markup', ILUS_URI . '/assets/markup.js', array(), ilus_ver( 'assets/markup.js' ), true );
	wp_register_script( 'ilus-builder', ILUS_URI . '/assets/builder.js', array( 'ilus-markup' ), ilus_ver( 'assets/builder.js' ), true );
	wp_register_script( 'ilus-block', ILUS_URI . '/assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'ilus-builder' ), ilus_ver( 'assets/block.js' ), true );
	register_block_type(
		'iluhin/shortcode',
		array(
			'editor_script' => 'ilus-block',
			'editor_style'  => 'ilus-builder',
		)
	);
}

/** The builder window: assets and its data. $mode is 'editor' (can insert) or 'reference' (copy only). */
function ilus_builder_enqueue( $mode ) {
	static $loaded = false;
	if ( $loaded ) {
		return;
	}
	$loaded = true;
	if ( ! function_exists( 'ilus_schema' ) ) {
		require_once ILUS_DIR . '/inc/schema.php';
	}
	wp_enqueue_media();
	wp_enqueue_style( 'ilus-builder' );
	wp_enqueue_script( 'ilus-builder' );
	$icons = array();
	foreach ( array_keys( ilus_icons() ) as $name ) {
		$icons[ $name ] = ilus_icon( $name );
	}
	wp_localize_script(
		'ilus-builder',
		'ILUS_BUILDER',
		array(
			'schema' => ilus_schema(),
			'groups' => ilus_schema_groups(),
			'icons'  => $icons,
			'ajax'   => admin_url( 'admin-ajax.php' ),
			'nonce'  => wp_create_nonce( 'ilus_preview' ),
			'mode'   => $mode,
		)
	);
}

// Block editors can also be hosted on screens outside the classic hook list.
function ilus_builder_block_assets() {
	if ( current_user_can( 'edit_posts' ) ) {
		ilus_builder_enqueue( 'editor' );
	}
}

function ilus_builder_editor_assets( $hook ) {
	if ( in_array( $hook, array( 'post.php', 'post-new.php', 'site-editor.php', 'widgets.php' ), true ) && current_user_can( 'edit_posts' ) ) {
		ilus_builder_enqueue( 'editor' );
	}
}

/** Button next to "Добавить медиафайл" in the classic editor. */
function ilus_builder_media_button() {
	if ( current_user_can( 'edit_posts' ) ) {
		echo '<button type="button" class="button ilus-builder-open" data-ilus-builder><span class="dashicons dashicons-editor-code" aria-hidden="true"></span> Шорткод</button>';
	}
}

/**
 * Runs only this module's shortcodes (ilu_ tags and the su_ aliases it owns); any other
 * shortcode stays as text, so the preview never runs other plugins' code.
 */
function ilus_render_own( $code ) {
	global $shortcode_tags;
	$all  = $shortcode_tags;
	$mine = array();
	foreach ( $all as $tag => $callback ) {
		if ( is_string( $callback ) && 0 === strpos( $callback, 'ilus_' ) && preg_match( '/^(ilu|su)_/', $tag ) ) {
			$mine[ $tag ] = $callback;
		}
	}
	$shortcode_tags = $mine; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restored below
	try {
		$html = do_shortcode( shortcode_unautop( wpautop( ilus_code_protect( (string) $code ) ) ) );
	} finally {
		$shortcode_tags = $all; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}
	return $html;
}

/** A whole page for the preview frame: the theme's styles, what the render enqueued, the render itself. */
function ilus_preview_document( $html, $scheme = 'dark' ) {
	$theme = defined( 'ILUHIN_URI' ) ? ILUHIN_URI . '/assets/css/main.css' : get_stylesheet_uri();
	$extra = function_exists( 'iluhin_accent' ) && iluhin_accent() ? ':root{--acc-custom:' . sanitize_hex_color( iluhin_accent() ) . '}' : '';
	// The frame is a page of its own: it needs every queued file, even ones this request printed already.
	wp_styles()->done  = array();
	wp_scripts()->done = array();
	ob_start();
	wp_styles()->do_items( wp_styles()->queue );
	$styles = ob_get_clean();
	ob_start();
	wp_scripts()->do_items( wp_scripts()->queue );
	$scripts = ob_get_clean();
	return '<!DOCTYPE html><html lang="ru" data-scheme="' . esc_attr( $scheme ) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
		. '<link rel="stylesheet" href="' . esc_url( $theme ) . '">' . $styles
		. '<style>' . $extra . 'html,body{min-height:0!important;height:auto!important;overflow:auto!important}html{background:var(--bg,#fff)}body{margin:0!important;padding:24px!important;background:var(--bg,#fff)}.prose{max-width:none!important;margin:0!important}</style>'
		. '</head><body class="ilus-preview"><div class="prose">' . $html . '</div>' . $scripts . '</body></html>';
}

function ilus_preview_ajax() {
	check_ajax_referer( 'ilus_preview' );
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( null, 403 );
	}
	$code = isset( $_POST['code'] ) ? wp_unslash( (string) $_POST['code'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- filtered below like post content
	if ( ! current_user_can( 'unfiltered_html' ) ) {
		$code = wp_kses_post( $code );
	}
	$scheme = isset( $_POST['scheme'] ) ? ilus_pick( sanitize_key( wp_unslash( $_POST['scheme'] ) ), array( 'light', 'grey', 'dark' ), 'dark' ) : 'dark';
	wp_send_json_success( array( 'html' => ilus_preview_document( ilus_render_own( $code ), $scheme ) ) );
}
