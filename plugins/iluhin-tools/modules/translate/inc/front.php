<?php
/**
 * The site in another language: translated posts, the translated page, hreflang links
 * and the language switch in the theme's dock.
 *
 * @package   IluhinTranslate
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

// ---------- on every public page ----------

/** Links to the other language versions for search engines. */
function ilt_hreflang() {
	if ( ! ilt_targets() || is_404() || is_search() ) {
		return;
	}
	foreach ( ilt_languages() as $code => $name ) {
		if ( ! ilt_page_has( $code ) ) {
			continue;
		}
		printf( '<link rel="alternate" hreflang="%s" href="%s">' . "\n", esc_attr( $code ), esc_url( ilt_current_url( $code ) ) );
	}
	printf( '<link rel="alternate" hreflang="x-default" href="%s">' . "\n", esc_url( ilt_current_url( ilt_source() ) ) );
}
add_action( 'wp_head', 'ilt_hreflang', 2 );

/** False for a post that has no translation in this language yet. */
function ilt_page_has( $lang ) {
	if ( ilt_source() === $lang || ! is_singular( ilt_post_types() ) ) {
		return true;
	}
	return ilt_has_tr( get_queried_object_id(), $lang );
}

function ilt_short_code( $code ) {
	return strtoupper( substr( $code, 0, 2 ) );
}

/**
 * Language switch for the theme's dock (action iluhin_dock): a button with the current
 * language opens a list of all languages. The native popover closes on an outside click
 * and on Escape. Language names stay in their own language (ilt:skip).
 */
function ilt_dock_switcher() {
	$langs = ilt_languages();
	if ( count( $langs ) < 2 ) {
		return;
	}
	printf(
		'<span class="dock__sep" aria-hidden="true"></span><div class="dock__group dock__langs"><button type="button" class="dock__lang" popovertarget="ilt-langs" aria-label="Сменить язык" title="Сменить язык">%s<span data-ilt-keep>%s</span></button>',
		ilt_flag( ilt_lang() ), // phpcs:ignore -- fixed SVG markup
		esc_html( ilt_short_code( ilt_lang() ) )
	);
	echo '<!--ilt:skip--><div id="ilt-langs" class="dock__langlist glass" popover><ul>';
	foreach ( $langs as $code => $name ) {
		printf(
			'<li><a href="%s" hreflang="%s" lang="%s" aria-current="%s" data-ilt-keep>%s%s</a></li>',
			esc_url( ilt_current_url( $code ) ),
			esc_attr( $code ),
			esc_attr( $code ),
			ilt_lang() === $code ? 'true' : 'false',
			ilt_flag( $code ), // phpcs:ignore -- fixed SVG markup
			esc_html( $name )
		);
	}
	echo '</ul></div><!--/ilt:skip--></div>';
}
add_action( 'iluhin_dock', 'ilt_dock_switcher' );

// ---------- only when the page is in a target language ----------

if ( ilt_is_translated() ) {
	add_filter(
		'locale',
		function () {
			return ilt_locale( ilt_lang() );
		}
	);
	add_filter( 'home_url', 'ilt_home_url', 10, 2 );
	// WordPress would "correct" /en/blog/ back to /blog/.
	add_filter( 'redirect_canonical', '__return_false' );
	add_filter( 'the_title', 'ilt_filter_title', 10, 2 );
	add_filter( 'single_post_title', 'ilt_filter_single_title', 10, 2 );
	add_filter( 'the_content', 'ilt_filter_content', 1 );
	add_filter( 'the_content', 'ilt_mark_content', 999 );
	add_filter( 'do_shortcode_tag', 'ilt_translate_shortcode', 10, 2 );
	add_filter( 'ilus_content', 'ilt_keep_enclosed' );
	add_filter( 'comment_text', 'ilt_mark_content', 999 );
	add_filter( 'option_blogname', 'ilt_t' );
	add_filter( 'option_blogdescription', 'ilt_t' );
	add_filter( 'get_the_excerpt', 'ilt_filter_excerpt', 5, 2 );
	add_filter( 'wp_robots', 'ilt_robots' );
	add_filter( 'iluhin_text', 'ilt_t' );
	add_filter(
		'iluhin_script_data',
		function ( $data ) {
			if ( isset( $data['i18n'] ) ) {
				$data['i18n'] = ilt_t_deep( $data['i18n'] );
			}
			return $data;
		}
	);
	add_action(
		'template_redirect',
		function () {
			ob_start( 'ilt_translate_html' );
		},
		0
	);
}

function ilt_home_url( $url, $path ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $url;
	}
	return ilt_localize_url( $url, ilt_lang() );
}

function ilt_filter_title( $title, $id = 0 ) {
	$tr = $id ? ilt_field( $id, 'title' ) : '';
	return '' !== $tr ? $tr : $title;
}

function ilt_filter_single_title( $title, $post ) {
	$tr = $post ? ilt_field( $post->ID, 'title' ) : '';
	return '' !== $tr ? $tr : $title;
}

function ilt_filter_content( $content ) {
	// An excerpt may be built for a post other than the current one; ilt_filter_excerpt handles it.
	if ( doing_filter( 'get_the_excerpt' ) || post_password_required() || ! ilt_is_own_content( $content ) ) {
		return $content;
	}
	$tr = ilt_field( get_the_ID(), 'content' );
	return '' !== $tr ? $tr : $content;
}

/** True when the text is the current post's own (whole or its teaser), not a widget or related post. */
function ilt_is_own_content( $content ) {
	$more = '#<!--more(.*?)?-->|<!--noteaser-->|<span id="more-\d+"></span>#';
	$own  = trim( preg_replace( $more, '', (string) get_post_field( 'post_content', get_the_ID() ) ) );
	$head = substr( trim( preg_replace( $more, '', $content ) ), 0, 200 );
	return '' !== $head && 0 === strpos( $own, $head );
}

/**
 * Post text is translated whole by ilt_translate_post; the page pass must not
 * also send a not-yet-translated post to the dictionary phrase by phrase.
 */
function ilt_mark_content( $content ) {
	return doing_filter( 'get_the_excerpt' ) || is_feed() ? $content : '<!--ilt:skip-->' . $content . '<!--/ilt:skip-->';
}

/** Translated hand-written excerpt, or one cut from the translated text the way WordPress does it. */
function ilt_filter_excerpt( $excerpt, $post = null ) {
	if ( ! $post || post_password_required( $post ) ) {
		return $excerpt;
	}
	$tr = ilt_field( $post->ID, 'excerpt' );
	if ( '' !== $excerpt ) {
		return '' !== $tr ? $tr : $excerpt;
	}
	$content = ilt_field( $post->ID, 'content' );
	if ( '' === $content ) {
		return $excerpt;
	}
	$text = str_replace( ']]>', ']]&gt;', excerpt_remove_blocks( strip_shortcodes( $content ) ) );
	return wp_trim_words( $text, (int) apply_filters( 'excerpt_length', 55 ), apply_filters( 'excerpt_more', ' [&hellip;]' ) );
}

/** A post not yet translated shows in Russian: keep that copy out of search results. */
function ilt_robots( $robots ) {
	if ( ! ilt_page_has( ilt_lang() ) ) {
		$robots['noindex'] = true;
	}
	return $robots;
}
