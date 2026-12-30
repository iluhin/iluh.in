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

/** Items of a plan: list of array( label, included, value ). A leading minus means "not included", "Label: value" gives the plan its own value. */
function iluhin_plan_items( $plan ) {
	$out = array();
	foreach ( preg_split( '/\R/u', (string) $plan['features'] ) as $line ) {
		$line = trim( $line );
		$off  = '-' === substr( $line, 0, 1 );
		$line = ltrim( $line, '- ' );
		if ( '' !== $line ) {
			$pair  = preg_split( '/:\s+/u', $line, 2 );
			$out[] = array( $pair[0], ! $off, ! $off && isset( $pair[1] ) ? $pair[1] : '' );
		}
	}
	return $out;
}

/** A plan item for output: its label and, if the plan has one, its value. */
function iluhin_plan_label( $it ) {
	return '<span>' . esc_html( $it[0] ) . ( '' !== $it[2] ? ' <b class="pval">' . esc_html( $it[2] ) . '</b>' : '' ) . '</span>';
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
	$plans = array_values( (array) iluhin_get( 'prices', 'plans' ) );
	// a plan linked to the page by address wins over a plan whose name only appears in the title
	foreach ( array( true, false ) as $linked ) {
		foreach ( $plans as $i => $plan ) {
			if ( $linked === ! empty( $plan['page'] ) && (int) $page_id === iluhin_plan_page_id( $plan ) ) {
				return $i;
			}
		}
	}
	return -1;
}

/** Fields a tariff page keeps for itself (post meta), edited in its box on the page. */
function iluhin_tariff_fields() {
	return array(
		'lead'  => array(
			'type'  => 'textarea',
			'label' => 'Текст под ценой',
			'help'  => 'Пара предложений о тарифе. Пусто: первый абзац текста страницы или её отрывок.',
		),
		'look'  => array(
			'type'    => 'select',
			'label'   => 'Вид слайдера «Примеры»',
			'default' => 'band',
			'pics'    => true,
			'options' => array(
				'band'   => 'Лента',
				'over'   => 'Поверх картинки',
				'thumbs' => 'С превью',
				'peek'   => 'Соседи видны',
				'window' => 'Окно браузера',
			),
			'help'    => 'Лента: подпись и стрелки под картинкой. Поверх: стрелки и подпись на самой картинке. С превью: ряд маленьких картинок снизу. Соседи видны: края соседних слайдов по бокам. Окно браузера: слайдер в рамке окна, подпись в адресной строке.',
		),
		'shots' => array(
			'type'   => 'repeater',
			'label'  => 'Скриншоты',
			'add'    => 'Добавить скриншот',
			'max'    => 12,
			'fields' => array(
				'title' => array( 'type' => 'text', 'label' => 'Подпись' ),
				'image' => array( 'type' => 'image', 'label' => 'Скриншот', 'help' => 'Горизонтальный, от 1200 px по ширине.' ),
			),
			'help'   => 'Первый стоит в шапке в рамке окна браузера, все вместе листаются в блоке «Примеры». Пусто: картинки старой страницы или её миниатюра.',
		),
	);
}

/** A tariff page's own values, cleaned: lead text, screenshot rows with an image, ids of ILUHIN DEV projects. */
function iluhin_tariff_clean( $raw ) {
	$raw   = is_array( $raw ) ? $raw : array();
	$shots = array();
	foreach ( isset( $raw['shots'] ) && is_array( $raw['shots'] ) ? $raw['shots'] : array() as $row ) {
		$img = is_array( $row ) && isset( $row['image'] ) ? absint( $row['image'] ) : 0;
		if ( $img && count( $shots ) < 12 ) { // a screenshot row needs no caption, unlike the settings lists
			$shots[] = array(
				'title' => sanitize_text_field( isset( $row['title'] ) ? (string) $row['title'] : '' ),
				'image' => $img,
			);
		}
	}
	$looks = iluhin_tariff_fields()['look']['options'];
	return array(
		'lead'  => sanitize_textarea_field( isset( $raw['lead'] ) ? (string) $raw['lead'] : '' ),
		'look'  => isset( $raw['look'] ) && isset( $looks[ $raw['look'] ] ) ? (string) $raw['look'] : 'band',
		'shots' => $shots,
		'works' => iluhin_dev_ids( isset( $raw['works'] ) ? $raw['works'] : array() ),
	);
}

/** Stored values of a tariff page. */
function iluhin_tariff_meta( $page_id ) {
	return iluhin_tariff_clean( get_post_meta( $page_id, '_iluhin_tariff', true ) );
}

/**
 * Plans after the page box was saved: the plan the page showed ($in['was']) takes the edited name,
 * price, items and highlight; the chosen plan ($in['plan']) links to the page at $url, and a plan
 * that linked to it before ($linked_here) lets go.
 *
 * @param array    $plans       Stored plans.
 * @param array    $in          Posted box: plan, was, row.
 * @param string   $url         Page address to store, site-relative.
 * @param callable $linked_here Whether a plan currently links to this page.
 */
function iluhin_tariff_relink( $plans, $in, $url, $linked_here ) {
	$plans = array_values( (array) $plans );
	$was   = isset( $in['was'] ) ? (int) $in['was'] : -1;
	if ( isset( $plans[ $was ] ) && isset( $in['row'] ) && is_array( $in['row'] ) ) {
		$row             = $in['row'];
		$plans[ $was ] = array_merge(
			$plans[ $was ],
			array(
				'name'     => isset( $row['name'] ) ? (string) $row['name'] : '',
				'price'    => isset( $row['price'] ) ? (string) $row['price'] : '',
				'features' => isset( $row['features'] ) ? (string) $row['features'] : '',
				'featured' => ! empty( $row['featured'] ),
			)
		);
	}
	$to = isset( $in['plan'] ) ? (int) $in['plan'] : -1;
	foreach ( $plans as $i => $p ) {
		if ( $i === $to ) {
			$plans[ $i ]['page'] = $url;
		} elseif ( ! empty( $p['page'] ) && $linked_here( $p ) ) {
			$plans[ $i ]['page'] = '';
		}
	}
	return $plans;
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

/** What a tariff page shows besides the plan: rendered text, screenshots, lead, old-builder paragraphs. */
function iluhin_tariff_page( $page_id ) {
	$html   = apply_filters( 'the_content', get_post_field( 'post_content', $page_id ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	$legacy = iluhin_tariff_legacy( $html );
	$meta   = iluhin_tariff_meta( $page_id );
	$own    = array();
	foreach ( $meta['shots'] as $row ) {
		$src = wp_get_attachment_image_url( $row['image'], 'large' );
		if ( $src ) {
			$own[] = array( $src, $row['title'], wp_get_attachment_image_url( $row['image'], 'full' ) );
		}
	}
	$text = $legacy ? $legacy['text'] : array();
	$lead = '' !== $meta['lead'] ? $meta['lead'] : ( $text ? array_shift( $text ) : get_the_excerpt( $page_id ) );
	return array(
		'html'   => $html,
		'legacy' => (bool) $legacy,
		'text'   => $text,
		'lead'   => $lead,
		'look'   => $meta['look'],
		'works'  => iluhin_dev_works( $meta['works'] ),
		// each shot: picture, caption, full size for the viewer
		'shots'  => $own ? $own : array_map( static fn( $src ) => array( $src, '', $src ), $legacy ? $legacy['shots'] : array() ),
	);
}

/** Id of the published page with all plans (page-tariffs.php), 0 if none. */
function iluhin_tariffs_page_id() {
	static $id = null;
	if ( null === $id ) {
		$found = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'numberposts' => 1,
				'orderby'     => 'ID',
				'order'       => 'ASC',
				'fields'      => 'ids',
				'meta_key'    => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'  => 'page-tariffs.php', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		$id = $found ? (int) $found[0] : 0;
	}
	return $id;
}

/** Address of "all plans": their page, else the section on the front page. */
function iluhin_tariffs_url() {
	$id = iluhin_tariffs_page_id();
	return $id ? get_permalink( $id ) : iluhin_url( '/#prices' );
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
