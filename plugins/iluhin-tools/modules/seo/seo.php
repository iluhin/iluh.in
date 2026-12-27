<?php
/**
 * ILUHIN TOOLS module "Превью ссылок и SEO" (required): the description for search engines and the link card
 * for social networks and messengers (Open Graph, Twitter). Works with any theme; a page's own
 * excerpt and cover win over the site-wide text and picture.
 *
 * Version: 1.2
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

require __DIR__ . '/hashtags.php';

add_action(
	'wp_head',
	function () {
		$title = wp_get_document_title();
		/** Filters the site-wide description and share picture; the Iluhin theme passes its SEO settings. */
		$desc  = trim( (string) apply_filters( 'iluhin_tools_seo_description', get_bloginfo( 'description' ) ) );
		$image = (string) apply_filters( 'iluhin_tools_seo_image', get_site_icon_url( 512 ) );
		$url   = is_front_page() ? home_url( '/' ) : '';
		$type  = 'website';

		if ( is_singular() && ! is_front_page() ) {
			$url  = get_permalink();
			$type = is_singular( 'post' ) ? 'article' : 'website';
			$own  = wp_strip_all_tags( get_the_excerpt( get_queried_object_id() ) );
			$desc = $own ? $own : $desc;
			if ( has_post_thumbnail() ) {
				$image = (string) get_the_post_thumbnail_url( get_queried_object_id(), 'large' );
			}
		}
		/** Filters the description of this very page; the module "Защита и SEO" passes what the owner typed for it. */
		$desc = (string) apply_filters( 'iluhin_tools_seo_page_description', wp_html_excerpt( $desc, 200, '…' ) );

		$tags = array(
			'description'         => $desc,
			'og:type'             => $type,
			'og:site_name'        => get_bloginfo( 'name' ),
			'og:locale'           => str_replace( '-', '_', get_bloginfo( 'language' ) ),
			'og:title'            => $title,
			'og:description'      => $desc,
			'og:url'              => $url,
			'og:image'            => $image,
			'twitter:card'        => 'summary_large_image',
			'twitter:title'       => $title,
			'twitter:description' => $desc,
			'twitter:image'       => $image,
		);
		foreach ( $tags as $key => $value ) {
			if ( '' === (string) $value ) {
				continue;
			}
			$attr = 0 === strpos( $key, 'og:' ) ? 'property' : 'name';
			printf( '<meta %s="%s" content="%s">' . "\n", esc_attr( $attr ), esc_attr( $key ), 'og:url' === $key || 'og:image' === $key || 'twitter:image' === $key ? esc_url( $value ) : esc_attr( $value ) );
		}
	},
	2
);
