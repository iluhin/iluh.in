<?php
/**
 * Schema.org for search engines, one JSON-LD block: whose site it is, what this page is, the way to it.
 *
 * @package IluhinTools
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_head', function () {
	if ( ! icr_seo_on( 'schema' ) || is_404() || is_search() || icr_seo_hidden() ) {
		return;
	}
	// JSON_HEX_TAG: a title with "</script>" must not end the block.
	$json = wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => icr_schema() ), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	if ( $json ) {
		echo '<script type="application/ld+json">' . $json . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- encoded above
	}
}, 5 );

function icr_schema_text( $text ) {
	return trim( html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' ) );
}

function icr_schema() {
	$home  = home_url( '/' );
	$name  = icr_schema_text( get_bloginfo( 'name' ) );
	$owner = '' !== icr_get( 'who_name' ) ? icr_get( 'who_name' ) : $name;
	$logo  = get_theme_mod( 'custom_logo' ) ? wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'full' ) : get_site_icon_url( 512 );
	$graph = array(
		array_filter( array(
			'@type'  => 'org' === icr_get( 'who' ) ? 'Organization' : 'Person',
			'@id'    => $home . '#owner',
			'name'   => $owner,
			'url'    => $home,
			'org' === icr_get( 'who' ) ? 'logo' : 'image' => $logo,
			'sameAs' => array_values( array_filter( explode( "\n", icr_get( 'who_links' ) ) ) ),
		) ),
		array(
			'@type'      => 'WebSite',
			'@id'        => $home . '#site',
			'url'        => $home,
			'name'       => $name,
			'inLanguage' => get_bloginfo( 'language' ),
			'publisher'  => array( '@id' => $home . '#owner' ),
		),
	);
	if ( is_singular() && ! is_front_page() && ! post_password_required( get_queried_object_id() ) ) {
		$graph[] = icr_schema_page( get_queried_object(), $home );
	}
	$path = icr_schema_path();
	if ( count( $path ) > 1 ) {
		$graph[] = array( '@type' => 'BreadcrumbList', 'itemListElement' => $path );
	}
	return $graph;
}

function icr_schema_page( WP_Post $post, $home ) {
	$types = array( 'post' => 'BlogPosting', 'portfolio' => 'CreativeWork' );
	$type  = isset( $types[ $post->post_type ] ) ? $types[ $post->post_type ] : 'WebPage';
	$title = icr_schema_text( get_the_title( $post ) );
	$url   = get_permalink( $post );
	$page  = array(
		'@type'         => $type,
		'@id'           => $url . '#page',
		'url'           => $url,
		'name'          => $title,
		'description'   => icr_seo_description(),
		'image'         => has_post_thumbnail( $post ) ? get_the_post_thumbnail_url( $post, 'full' ) : '',
		'datePublished' => get_post_time( DATE_W3C, false, $post ),
		'dateModified'  => get_post_modified_time( DATE_W3C, false, $post ),
		'inLanguage'    => get_bloginfo( 'language' ),
		'isPartOf'      => array( '@id' => $home . '#site' ),
	);
	if ( 'WebPage' !== $type ) {
		$page['headline']  = $title;
		$author            = get_userdata( $post->post_author );
		// A name that repeats the login says nothing to a reader and tells the login to everybody else.
		$page['author']    = $author && 0 !== strcasecmp( $author->display_name, $author->user_login ) ? array( '@type' => 'Person', 'name' => icr_schema_text( $author->display_name ) ) : array( '@id' => $home . '#owner' );
		$page['publisher'] = array( '@id' => $home . '#owner' );
	}
	return array_filter( $page );
}

/** The way from the home page to this one, as places of a breadcrumb list. */
function icr_schema_path() {
	$path = array( array( icr_t( 'Главная', 'Home' ), home_url( '/' ) ) );
	$here = get_queried_object();
	if ( is_front_page() ) {
		return array();
	}
	if ( $here instanceof WP_Post ) {
		$type = get_post_type_archive_link( $here->post_type );
		if ( 'post' === $here->post_type ) {
			$blog = (int) get_option( 'page_for_posts' );
			if ( $blog ) {
				$path[] = array( get_the_title( $blog ), get_permalink( $blog ) );
			}
			$cats = get_the_category( $here->ID );
			$path = $cats ? array_merge( $path, icr_schema_terms( $cats[0] ) ) : $path;
		} elseif ( $type ) {
			$path[] = array( get_post_type_object( $here->post_type )->labels->name, $type );
		}
		foreach ( array_reverse( get_post_ancestors( $here ) ) as $id ) {
			if ( 'publish' === get_post_status( $id ) ) { // the parent may be a draft
				$path[] = array( get_the_title( $id ), get_permalink( $id ) );
			}
		}
		$path[] = array( get_the_title( $here ), get_permalink( $here ) );
	} elseif ( $here instanceof WP_Term ) {
		$path = array_merge( $path, icr_schema_terms( $here ) );
	} elseif ( $here instanceof WP_Post_Type ) {
		$path[] = array( $here->labels->name, get_post_type_archive_link( $here->name ) );
	}
	$out = array();
	foreach ( $path as $i => $step ) {
		$out[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => icr_schema_text( $step[0] ), 'item' => $step[1] );
	}
	return $out;
}

function icr_schema_terms( WP_Term $term ) {
	$out = array();
	foreach ( array_merge( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ), array( $term->term_id ) ) as $id ) {
		$one  = get_term( $id, $term->taxonomy );
		$link = get_term_link( $one );
		if ( $one instanceof WP_Term && is_string( $link ) ) {
			$out[] = array( $one->name, $link );
		}
	}
	return $out;
}
