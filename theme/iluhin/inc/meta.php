<?php
/**
 * Link previews and search snippets: description, Open Graph and Twitter tags,
 * and crawler detection so bots never meet the preloader.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

/** Search engines, link-preview fetchers and page-screenshot tools. */
function iluhin_is_bot() {
	static $bot = null;
	if ( null === $bot ) {
		$ua  = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		$bot = '' === $ua || (bool) preg_match( '/bot|crawl|spider|slurp|facebookexternalhit|facebookcatalog|vkshare|whatsapp|telegram|viber|skype|discord|slack|linkedin|pinterest|embedly|yandex|google-|lighthouse|pagespeed|headless|phantomjs|puppeteer|playwright|preview|screenshot|snapshot|validator|curl|wget|python|okhttp|go-http/i', $ua );
	}
	return $bot;
}

/** Preloader style for this request: '' when it is off or the visitor is a bot. */
function iluhin_preloader() {
	$style = iluhin_get( 'look', 'preloader' );
	return 'off' === $style || iluhin_is_bot() ? '' : $style;
}

add_action(
	'wp_head',
	function () {
		$seo   = iluhin_get( 'seo' );
		$title = wp_get_document_title();
		$desc  = trim( (string) $seo['description'] );
		$image = iluhin_field_image( 'seo', 'image', 'full' );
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
		$desc = wp_html_excerpt( $desc, 200, '…' );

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
