<?php
/**
 * What search engines read: title and description of a page, what stays out of the index, the sitemap.
 * WordPress already makes the sitemap and the robots tag, this file only corrects them.
 *
 * @package IluhinTools
 */

defined( 'ABSPATH' ) || exit;

const ICR_META = array( 'title' => '_icr_title', 'desc' => '_icr_desc', 'noindex' => '_icr_noindex' );

/** Another SEO plugin does the same work: two sets of tags are worse than one. */
function icr_seo_rival() {
	$known = array( 'WPSEO_VERSION' => 'Yoast SEO', 'RANK_MATH_VERSION' => 'Rank Math', 'AIOSEO_VERSION' => 'All in One SEO', 'SEOPRESS_VERSION' => 'SEOPress', 'THE_SEO_FRAMEWORK_VERSION' => 'The SEO Framework' );
	foreach ( $known as $constant => $name ) {
		if ( defined( $constant ) ) {
			return $name;
		}
	}
	return '';
}

function icr_seo_on( $key ) {
	return icr_on( $key ) && ( 'log404' === $key || '' === icr_seo_rival() ); // the journal gets in nobody's way
}

/** The page is shown in another language by ILUHIN TOOLS: texts typed for the original do not fit it. */
function icr_translated() {
	return function_exists( 'ilt_is_translated' ) && ilt_is_translated();
}

/** What the owner typed for the page being shown, or an empty string. */
function icr_seo_own( $what ) {
	if ( ! icr_seo_on( 'seo_meta' ) ) {
		return '';
	}
	$text = '';
	if ( is_singular() || ( is_home() && ! is_front_page() ) ) {
		$text = get_post_meta( get_queried_object_id(), ICR_META[ $what ], true );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$text = get_term_meta( get_queried_object_id(), ICR_META[ $what ], true );
	}
	if ( 'noindex' === $what ) {
		return is_front_page() ? '' : (string) $text;
	}
	// The second page of a list must not repeat the texts of the first.
	if ( is_paged() || icr_translated() ) {
		return '';
	}
	return (string) ( '' === (string) $text && is_front_page() ? icr_get( 'title' === $what ? 'home_title' : 'home_desc' ) : $text );
}

/** Text of a post or a term as one line for a description. */
function icr_seo_line( $html ) {
	$text = wp_strip_all_tags( preg_replace( '~<(?=/?(p|div|br|li|ul|ol|h[1-6]|t[rdh]|blockquote|figure|section)\b)~i', ' <', strip_shortcodes( excerpt_remove_blocks( (string) $html ) ) ) );
	$text = trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ) );
	return wp_html_excerpt( $text, 160, '…' );
}

/** Not the raw text: a plugin may hide a part of it from visitors. A theme's short length and "read more" do not fit here. */
function icr_seo_excerpt( WP_Post $post ) {
	$long = function () {
		return 55;
	};
	$more = function () {
		return '…';
	};
	add_filter( 'excerpt_length', $long, PHP_INT_MAX );
	add_filter( 'excerpt_more', $more, PHP_INT_MAX );
	$text = get_the_excerpt( $post );
	remove_filter( 'excerpt_length', $long, PHP_INT_MAX );
	remove_filter( 'excerpt_more', $more, PHP_INT_MAX );
	return icr_seo_line( $text );
}

/** The description of the page being shown: typed, or taken from its own text; never one text for all pages. */
function icr_seo_description() {
	$own = icr_seo_own( 'desc' );
	if ( '' !== $own || is_paged() ) {
		return $own;
	}
	if ( is_front_page() ) {
		return icr_seo_line( get_bloginfo( 'description' ) );
	}
	if ( is_singular() ) {
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post || post_password_required( $post ) ) {
			return '';
		}
		static $lines = array(); // asked for twice on a page
		return $lines[ $post->ID ] ?? ( $lines[ $post->ID ] = icr_seo_excerpt( $post ) );
	}
	if ( is_category() || is_tag() || is_tax() ) {
		return icr_seo_line( term_description() );
	}
	return is_post_type_archive() ? icr_seo_line( get_the_post_type_description() ) : '';
}

// WordPress prints this value as it is.
add_filter( 'pre_get_document_title', function ( $title ) {
	$own = icr_seo_own( 'title' );
	return '' === $own ? $title : esc_html( $own );
}, 20 );

// The tags themselves are printed by the module "Превью ссылок и SEO". An empty answer means no tag:
// better none than the text of the home page on every page.
add_filter( 'iluhin_tools_seo_page_description', function ( $text ) {
	if ( ! icr_seo_on( 'seo_meta' ) ) {
		return $text;
	}
	$own = is_front_page() ? icr_seo_own( 'desc' ) : icr_seo_description();
	return '' === $own && is_front_page() ? $text : $own;
} );

// ---------- what stays out of the search ----------

function icr_seo_hidden() {
	return '' !== icr_seo_own( 'noindex' )
		|| ( icr_seo_on( 'noindex' ) && ( is_date() || is_author() || is_attachment() ) )
		|| ( icr_seo_on( 'noindex_tags' ) && is_tag() );
}

add_filter( 'wp_robots', function ( $robots ) {
	return icr_seo_hidden() ? wp_robots_no_robots( $robots ) : $robots;
}, 20 );

// ---------- the sitemap ----------

// A theme or a plugin may have switched it off; a site closed from search engines stays without it.
add_filter( 'wp_sitemaps_enabled', function ( $on ) {
	return icr_seo_on( 'sitemap' ) ? (bool) get_option( 'blog_public' ) : $on;
}, 99 );

add_filter( 'wp_sitemaps_add_provider', function ( $provider, $name ) {
	return 'users' === $name && icr_seo_on( 'noindex' ) ? false : $provider;
}, 10, 2 );

add_filter( 'wp_sitemaps_taxonomies', function ( $taxonomies ) {
	if ( icr_seo_on( 'noindex_tags' ) ) {
		unset( $taxonomies['post_tag'] );
	}
	return $taxonomies;
} );

/** The rule "not marked as hidden" added to the conditions a query already has. */
function icr_seo_visible( $meta_query ) {
	$rule = array( 'key' => ICR_META['noindex'], 'compare' => 'NOT EXISTS' );
	return $meta_query ? array( 'relation' => 'AND', $meta_query, $rule ) : array( $rule );
}

add_filter( 'wp_sitemaps_taxonomies_query_args', function ( $args ) {
	if ( icr_seo_on( 'seo_meta' ) ) {
		$args['meta_query'] = icr_seo_visible( isset( $args['meta_query'] ) ? $args['meta_query'] : array() ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	return $args;
} );

// Before WordPress draws the sitemap (10): every query of posts in this request, the maps of translations too.
add_action( 'template_redirect', function () {
	if ( ! get_query_var( 'sitemap' ) ) {
		return;
	}
	add_action( 'pre_get_posts', 'icr_seo_sitemap_query' );
}, 9 );

function icr_seo_sitemap_query( $query ) {
	$query->set( 'has_password', false );
	if ( icr_seo_on( 'seo_meta' ) ) {
		$query->set( 'meta_query', icr_seo_visible( $query->get( 'meta_query' ) ) );
	}
}

// The front page is never hidden: a mark left from the time it was an ordinary page would keep it out of the sitemap.
add_action( 'update_option_page_on_front', function ( $old, $new ) {
	delete_post_meta( (int) $new, ICR_META['noindex'] );
}, 10, 2 );

// WordPress before 6.5 does not say when a page was changed.
add_filter( 'wp_sitemaps_posts_entry', function ( $entry, $post ) {
	return $entry + array( 'lastmod' => get_post_modified_time( DATE_W3C, true, $post ) );
}, 10, 2 );
