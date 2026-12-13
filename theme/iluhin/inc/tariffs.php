<?php
/**
 * Tariff pages: the plans of the "Тарифы" section each may have a page (page-tariff.php).
 * A page belongs to a plan by the plan's "Страница тарифа" link or, without one, by the
 * plan name in «quotes» in the page title (the old pages are named «Тариф «PRO»»).
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

/** Items of a plan: list of array( label, included ). A leading minus means "not included". */
function iluhin_plan_items( $plan ) {
	$out = array();
	foreach ( preg_split( '/\R/u', (string) $plan['features'] ) as $line ) {
		$line = trim( $line );
		$off  = '-' === substr( $line, 0, 1 );
		$line = ltrim( $line, '- ' );
		if ( '' !== $line ) {
			$out[] = array( $line, ! $off );
		}
	}
	return $out;
}

/** Page id of a plan, 0 if none. */
function iluhin_plan_page_id( $plan ) {
	if ( ! empty( $plan['page'] ) ) {
		return (int) url_to_postid( iluhin_url( $plan['page'] ) );
	}
	static $pages = null;
	if ( null === $pages ) {
		$pages = get_pages( array( 'post_status' => 'publish' ) );
	}
	$name = mb_strtolower( trim( (string) $plan['name'] ) );
	foreach ( $pages as $p ) {
		// stored titles may use straight quotes, the «» appear only on output
		if ( '' !== $name && preg_match( '/["«„“]([^"»“”]+)["»“”]/u', $p->post_title, $m ) && mb_strtolower( trim( $m[1] ) ) === $name ) {
			return (int) $p->ID;
		}
	}
	return 0;
}

/** Index of the plan shown by a page, or -1. */
function iluhin_page_plan( $page_id ) {
	foreach ( array_values( (array) iluhin_get( 'prices', 'plans' ) ) as $i => $plan ) {
		if ( (int) $page_id === iluhin_plan_page_id( $plan ) ) {
			return $i;
		}
	}
	return -1;
}

/**
 * Screenshots and text paragraphs of a page made by the old layout builder; null for normal content.
 * shortcut: reads the builder's markup with regexes, drop once the old pages are rewritten in the editor.
 */
function iluhin_tariff_legacy( $html ) {
	if ( false === strpos( $html, 'data-magnific-gallery' ) ) {
		return null;
	}
	preg_match_all( '/<a[^>]*data-magnific-gallery[^>]*href="([^"]+)"/', $html, $shots );
	$body = preg_split( '/Рекомендац/u', $html )[0]; // old reviews follow; the theme shows its own
	preg_match_all( '/<p>([^<]{60,})<\/p>/u', $body, $paras );
	return array(
		'shots' => array_values( array_unique( $shots[1] ) ),
		'text'  => array_map( 'trim', $paras[1] ),
	);
}

/** Old builder pages fall back to page.php: show the plan's page instead. */
add_filter(
	'template_include',
	static function ( $template ) {
		if ( is_page() && 'page.php' === basename( $template ) && iluhin_page_plan( get_queried_object_id() ) >= 0 ) {
			return ILUHIN_DIR . '/page-tariff.php';
		}
		return $template;
	}
);
