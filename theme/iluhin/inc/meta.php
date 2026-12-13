<?php
/**
 * Crawler detection so bots never meet the preloader, and the SEO settings for the ILUHIN TOOLS
 * module "Превью ссылок и SEO", which prints the tags.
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

add_filter(
	'iluhin_tools_seo_description',
	function ( $desc ) {
		$own = trim( (string) iluhin_get( 'seo', 'description' ) );
		return '' !== $own ? $own : $desc;
	}
);

add_filter(
	'iluhin_tools_seo_image',
	function ( $image ) {
		$own = iluhin_field_image( 'seo', 'image', 'full' );
		return $own ? $own : $image;
	}
);
