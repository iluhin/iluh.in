<?php
/**
 * Settings storage: defaults, reading and sanitizing, all driven by iluhin_schema().
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

const ILUHIN_OPTION = 'iluhin_settings';

/**
 * 2.0 takes over the settings of the yellow test theme (iluhin_yellow_settings), which ran the site
 * while 2.0 was made. Once; the settings it replaces are kept in iluhin_settings_v1.
 */
function iluhin_upgrade_from_yellow() {
	if ( get_option( 'iluhin_v2_from_yellow' ) ) {
		return;
	}
	update_option( 'iluhin_v2_from_yellow', 1, true );
	$yellow = get_option( 'iluhin_yellow_settings' );
	if ( ! is_array( $yellow ) || ! $yellow ) {
		return;
	}
	add_option( 'iluhin_settings_v1', get_option( ILUHIN_OPTION, array() ), '', false );
	update_option( ILUHIN_OPTION, $yellow );
}
add_action( 'init', 'iluhin_upgrade_from_yellow', 1 );

function iluhin_defaults() {
	$out = array();
	foreach ( iluhin_schema() as $sec => $def ) {
		foreach ( $def['fields'] as $key => $field ) {
			$out[ $sec ][ $key ] = isset( $field['default'] ) ? $field['default'] : ( 'repeater' === $field['type'] ? array() : '' );
		}
	}
	return $out;
}

/** All settings, stored values over defaults. Cached per request. */
function iluhin_settings() {
	static $cache = null;
	if ( null === $cache ) {
		$saved = get_option( ILUHIN_OPTION, false );
        if ( ! is_array( $saved ) ) {
            $saved = array();
        }
		$defaults = iluhin_defaults();
		$cache    = array();
		foreach ( $defaults as $sec => $fields ) {
			$cache[ $sec ] = array_merge( $fields, isset( $saved[ $sec ] ) && is_array( $saved[ $sec ] ) ? $saved[ $sec ] : array() );
		}
		if ( 'liquid' === $cache['look']['bg'] ) {
			$cache['look']['bg'] = 'season'; // "Жидкая вода" was replaced by "Время года"
		}
		if ( ! iluhin_is_accent_option( $cache['look']['accent'] ) ) {
			// a colour dropped from the palette in 2.3 lives on as the custom one
			$cache['look']['accent_custom'] = $cache['look']['accent'];
			$cache['look']['accent']        = 'custom';
		}
	}
	return $cache;
}

/**
 * One-time upgrade of saved plans that still hold the old short default lists
 * ("Всё из ...") to the full lists with excluded items marked by a leading minus.
 */
function iluhin_upgrade_plans() {
	if ( get_option( 'iluhin_plans_v2' ) ) {
		return;
	}
	update_option( 'iluhin_plans_v2', 1, true );
	$saved = get_option( ILUHIN_OPTION, array() );
	if ( empty( $saved['prices']['plans'] ) || ! is_array( $saved['prices']['plans'] ) ) {
		return;
	}
	$map     = array(
		"Хостинг и домен\nSSL-сертификат\nМобильная версия" => "Хостинг и домен\nSSL-сертификат\nМобильная версия\n-Корпоративная почта\n-Панель управления\n-Год обслуживания\n-Мониторинг сайта\n-Тексты и графика\n-Базовое продвижение\n-Исходники проекта",
		"Всё из «Кода»\nКорпоративная почта\nПанель управления" => "Хостинг и домен\nSSL-сертификат\nМобильная версия\nКорпоративная почта\nПанель управления\n-Год обслуживания\n-Мониторинг сайта\n-Тексты и графика\n-Базовое продвижение\n-Исходники проекта",
		"Всё из «Лайта»\nГод обслуживания\nМониторинг сайта" => "Хостинг и домен\nSSL-сертификат\nМобильная версия\nКорпоративная почта\nПанель управления\nГод обслуживания\nМониторинг сайта\n-Тексты и графика\n-Базовое продвижение\n-Исходники проекта",
		"Всё из «Базового»\nТексты и графика\nПродвижение и исходники" => "Хостинг и домен\nSSL-сертификат\nМобильная версия\nКорпоративная почта\nПанель управления\nГод обслуживания\nМониторинг сайта\nТексты и графика\nБазовое продвижение\nИсходники проекта",
	);
	$changed = false;
	foreach ( $saved['prices']['plans'] as $i => $p ) {
		$text = isset( $p['features'] ) ? str_replace( "\r\n", "\n", trim( $p['features'] ) ) : '';
		if ( isset( $map[ $text ] ) ) {
			$saved['prices']['plans'][ $i ]['features'] = $map[ $text ];
			$changed = true;
		}
	}
	if ( $changed ) {
		update_option( ILUHIN_OPTION, $saved );
	}
}
add_action( 'init', 'iluhin_upgrade_plans' );

/**
 * One-time move from "Сайдбар и внутри записей" (a checkbox that copied the blog side) to its
 * own side for posts, so a saved site keeps showing posts as before.
 */
function iluhin_upgrade_post_sidebar() {
	$saved = get_option( ILUHIN_OPTION, array() );
	if ( empty( $saved['blog'] ) || ! is_array( $saved['blog'] ) || isset( $saved['blog']['sidebar_post'] ) ) {
		return;
	}
	$list = isset( $saved['blog']['sidebar'] ) ? $saved['blog']['sidebar'] : 'off';
	$on   = ! isset( $saved['blog']['sidebar_posts'] ) || ! empty( $saved['blog']['sidebar_posts'] ); // the old box was on by default
	$saved['blog']['sidebar_post'] = $on && in_array( $list, array( 'left', 'right' ), true ) ? $list : 'off';
	unset( $saved['blog']['sidebar_posts'] );
	update_option( ILUHIN_OPTION, $saved );
}
add_action( 'init', 'iluhin_upgrade_post_sidebar' );

/** One-time move from the old loader checkbox to the preloader style: off stays off. */
function iluhin_upgrade_preloader() {
	if ( get_option( 'iluhin_preloader_v1' ) ) {
		return;
	}
	update_option( 'iluhin_preloader_v1', 1, true );
	$saved = get_option( ILUHIN_OPTION, array() );
	if ( ! is_array( $saved ) || ! isset( $saved['look'] ) || ! array_key_exists( 'loader', $saved['look'] ) || isset( $saved['look']['preloader'] ) ) {
		return;
	}
	$saved['look']['preloader'] = $saved['look']['loader'] ? 'bars' : 'off';
	unset( $saved['look']['loader'] );
	update_option( ILUHIN_OPTION, $saved );
}
add_action( 'init', 'iluhin_upgrade_preloader' );

/**
 * One-time switch of saved reviews to the full list from the previous site, with the
 * authors' photos from the media library. Runs only while every saved review is one of
 * those authors, so a hand-made list is never replaced.
 */
function iluhin_upgrade_reviews() {
	if ( get_option( 'iluhin_reviews_v3' ) ) {
		return;
	}
	update_option( 'iluhin_reviews_v3', 1, true ); // v3: restores the list after a stale settings form saved the old three
	$photos = array(
		'Александр Кузьмин' => 'alexander_kuzmin.jpg',
		'Игорь Галашевский' => 'igor_galashevskiy.jpg',
		'Екатерина Благовещенкова' => 'ekaterina_blagoveschenkova.jpg',
		'Кристина Кондратьева' => 'kristina_kondrateva.jpg',
		'Денис Ушаков' => 'denis_ushakov.jpg',
		'Татьяна Курыпова' => 'tatyana_kurypova.jpg',
		'Олеся' => 'olesya.jpg',
	);
	$saved  = get_option( ILUHIN_OPTION, array() );
	$items  = isset( $saved['reviews']['items'] ) && is_array( $saved['reviews']['items'] ) ? $saved['reviews']['items'] : array();
	foreach ( $items as $item ) {
		if ( ! isset( $item['name'] ) || ! isset( $photos[ $item['name'] ] ) ) {
			return;
		}
	}
	$schema = iluhin_schema();
	$fresh  = $schema['reviews']['fields']['items']['default'];
	foreach ( $fresh as $i => $item ) {
		$url                 = wp_get_upload_dir()['baseurl'] . '/' . $photos[ $item['name'] ];
		$fresh[ $i ]['photo'] = (int) attachment_url_to_postid( $url );
	}
	$saved['reviews']['items'] = $fresh;
	update_option( ILUHIN_OPTION, $saved );
}
add_action( 'init', 'iluhin_upgrade_reviews' );

/** One-time fill of the new education list, with the scans already in the media library. */
function iluhin_upgrade_education() {
	if ( get_option( 'iluhin_education_v1' ) ) {
		return;
	}
	update_option( 'iluhin_education_v1', 1, true );
	$saved = get_option( ILUHIN_OPTION, array() );
	if ( ! is_array( $saved ) || isset( $saved['path']['education'] ) ) {
		return;
	}
	$files  = array( 'diplom.jpg', 'sert_pedantru.jpg', 'finotdel_gratitude.jpg', 'mts_sert.jpg', 'mts_sert_course.jpg', 'ukc_comline.jpg' );
	$schema = iluhin_schema();
	$fresh  = $schema['path']['fields']['education']['default'];
	foreach ( $fresh as $i => $row ) {
		$fresh[ $i ]['doc'] = (int) attachment_url_to_postid( wp_get_upload_dir()['baseurl'] . '/' . $files[ $i ] );
	}
	$saved['path']['education'] = $fresh;
	update_option( ILUHIN_OPTION, $saved );
}
add_action( 'init', 'iluhin_upgrade_education' );

/**
 * One-time additions for version 1.0 to lists the owner has already saved: the facts from the old
 * "About" block (age, education, family, children, freelance) and the ">" before the posts count.
 */
function iluhin_upgrade_facts() {
	if ( get_option( 'iluhin_facts_v2' ) ) {
		return;
	}
	update_option( 'iluhin_facts_v2', 1, true );
	$saved = get_option( ILUHIN_OPTION, array() );
	if ( ! is_array( $saved ) ) {
		return;
	}
	$changed = false;
	if ( ! empty( $saved['about']['facts'] ) && is_array( $saved['about']['facts'] ) ) {
		$have = wp_list_pluck( $saved['about']['facts'], 'label' );
		$add  = array();
		foreach ( array( 'Возраст' => '{age}', 'Образование' => 'Высшее', 'Семья' => 'Холост', 'Дети' => 'Нет' ) as $label => $value ) {
			if ( ! in_array( $label, $have, true ) ) {
				$add[] = array( 'label' => $label, 'value' => $value );
			}
		}
		if ( $add ) {
			// right after the name and the city, where the old site had them
			$at = 0;
			foreach ( $have as $i => $label ) {
				if ( in_array( $label, array( 'Имя', 'Город' ), true ) ) {
					$at = $i + 1;
				}
			}
			array_splice( $saved['about']['facts'], $at, 0, $add );
			$changed = true;
		}
	}
	if ( ! empty( $saved['services']['stats'] ) && is_array( $saved['services']['stats'] ) ) {
		foreach ( $saved['services']['stats'] as $i => $st ) {
			if ( isset( $st['number'] ) && 7000 === (int) $st['number'] && empty( $st['prefix'] ) ) {
				$saved['services']['stats'][ $i ]['prefix'] = '>';
				$changed = true;
			}
		}
	}
	if ( $changed ) {
		update_option( ILUHIN_OPTION, $saved );
	}
}
add_action( 'init', 'iluhin_upgrade_facts' );

/** Services saved before the services page get its "what is included" lists and links, matched by title. */
function iluhin_upgrade_services() {
	if ( get_option( 'iluhin_services_v1' ) ) {
		return;
	}
	update_option( 'iluhin_services_v1', 1, true );
	$saved = get_option( ILUHIN_OPTION, array() );
	if ( empty( $saved['services']['items'] ) || ! is_array( $saved['services']['items'] ) ) {
		return;
	}
	$defaults = array_column( iluhin_default_services(), null, 'title' );
	foreach ( $saved['services']['items'] as $i => $it ) {
		$d = isset( $it['title'], $defaults[ $it['title'] ] ) ? $defaults[ $it['title'] ] : null;
		if ( $d && empty( $it['more'] ) && empty( $it['link'] ) ) {
			$saved['services']['items'][ $i ]['more'] = $d['more'];
			$saved['services']['items'][ $i ]['link'] = $d['link'];
			$saved['services']['items'][ $i ]['link_label'] = $d['link_label'];
		}
	}
	update_option( ILUHIN_OPTION, $saved );
}
add_action( 'init', 'iluhin_upgrade_services' );

/**
 * 1.1 brought "always fresh" and load-on-scroll for works; a settings form opened before the update
 * saved both as off, so they are switched on once.
 */
function iluhin_upgrade_v11_checks() {
	if ( get_option( 'iluhin_v11_checks' ) ) {
		return;
	}
	update_option( 'iluhin_v11_checks', 1 );
	$saved = get_option( ILUHIN_OPTION, array() );
	if ( ! is_array( $saved ) || ! $saved ) {
		return;
	}
	$saved['look']['fresh']     = true;
	$saved['cases']['infinite'] = true;
	update_option( ILUHIN_OPTION, $saved );
}
add_action( 'init', 'iluhin_upgrade_v11_checks' );

/** The /resume/ page for the full CV, made once if the site has none (an existing one keeps its content). */
function iluhin_upgrade_resume_page() {
	if ( get_option( 'iluhin_resume_v1' ) || ! current_user_can( 'publish_pages' ) ) {
		return;
	}
	update_option( 'iluhin_resume_v1', 1, true );
	if ( get_page_by_path( 'resume' ) ) {
		return;
	}
	wp_insert_post(
		array(
			'post_type'     => 'page',
			'post_status'   => 'publish',
			'post_title'    => 'Резюме',
			'post_name'     => 'resume',
			'page_template' => 'page-resume.php',
		)
	);
}
add_action( 'admin_init', 'iluhin_upgrade_resume_page' );

/** The /tariffs/ page with all plans, made once if the site has none. */
function iluhin_upgrade_tariffs_page() {
	// files are uploaded one by one: a visit in the middle must not spend the flag (v1 was lost that way)
	if ( ! function_exists( 'iluhin_tariffs_page_id' ) || ! is_file( ILUHIN_DIR . '/page-tariffs.php' ) || ! is_file( ILUHIN_DIR . '/template-parts/plans.php' ) ) {
		return;
	}
	if ( get_option( 'iluhin_tariffs_v2' ) || ! add_option( 'iluhin_tariffs_v2', 1 ) ) {
		return;
	}
	if ( iluhin_tariffs_page_id() || get_page_by_path( 'tariffs' ) ) {
		return;
	}
	$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'orderby' => 'ID', 'fields' => 'ID' ) );
	wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Тарифы',
			'post_name'   => 'tariffs',
			'post_author' => $admins ? (int) $admins[0] : 0,
			'meta_input'  => array( '_wp_page_template' => 'page-tariffs.php' ),
		)
	);
}
add_action( 'init', 'iluhin_upgrade_tariffs_page', 20 );

function iluhin_is_accent_option( $color ) {
	return isset( iluhin_schema()['look']['fields']['accent']['options'][ $color ] );
}

/** The last five custom accent colours, newest first, without the current one. */
function iluhin_accent_history() {
	return array_slice( array_filter( array_map( 'sanitize_hex_color', (array) get_option( 'iluhin_accent_history', array() ) ) ), 0, 5 );
}

add_action(
	'update_option_' . ILUHIN_OPTION,
	function ( $old, $new ) {
		$was = strtolower( isset( $old['look']['accent_custom'] ) ? $old['look']['accent_custom'] : '' );
		$now = strtolower( isset( $new['look']['accent_custom'] ) ? $new['look']['accent_custom'] : '' );
		if ( $was === $now ) {
			return;
		}
		$past = array_diff( iluhin_accent_history(), array( $was, $now ) );
		if ( $was && ! iluhin_is_accent_option( $was ) ) {
			array_unshift( $past, $was );
		}
		update_option( 'iluhin_accent_history', array_slice( $past, 0, 5 ), false );
	},
	10,
	2
);

/** Read one value: iluhin_get( 'hero', 'role' ). */
function iluhin_get( $sec, $key = null ) {
	$all = iluhin_settings();
	if ( null === $key ) {
		return isset( $all[ $sec ] ) ? $all[ $sec ] : array();
	}
	return isset( $all[ $sec ][ $key ] ) ? $all[ $sec ][ $key ] : '';
}

/** Text with the inline HTML of iluhin_inline_html(); #discuss:Topic links survive (kses reads "#discuss:" as a scheme). */
function iluhin_kses_inline( $html, $profile = 'inline' ) {
	$tags = iluhin_inline_html();
	if ( 'format' === $profile ) {
		unset( $tags['a'] );
	} elseif ( 'block' === $profile ) {
		foreach ( array( 'p', 'div', 'ul', 'ol', 'li', 'blockquote', 'h3', 'h4', 'hr', 'pre' ) as $tag ) {
			$tags[ $tag ] = array( 'class' => true, 'style' => true );
		}
	}
	$protocols = array_merge( wp_allowed_protocols(), array( '#discuss' ) );
	return wp_kses( force_balance_tags( wp_kses( (string) $html, $tags, $protocols ) ), $tags, $protocols );
}

function iluhin_inline_html() {
	$tags = array( 'br' => array(), 'wbr' => array() );
	foreach ( array( 'strong', 'b', 'em', 'i', 'u', 's', 'span', 'small', 'sub', 'sup', 'mark', 'code', 'abbr', 'del', 'ins', 'kbd' ) as $tag ) {
		$tags[ $tag ] = array( 'class' => true, 'style' => true, 'title' => true );
	}
	$tags['a'] = array( 'href' => true, 'target' => true, 'rel' => true, 'title' => true, 'class' => true, 'style' => true, 'data-discuss' => true );
	return $tags;
}

/**
 * Item keys of an "order" field in the saved order: unknown keys dropped, missing ones appended
 * in the default order, so a contact added in an update still shows.
 *
 * @return string[]
 */
function iluhin_order_keys( $field, $value ) {
	$known = array_keys( $field['items'] );
	$keys  = array_values( array_intersect( array_unique( array_map( 'trim', explode( ',', (string) $value ) ) ), $known ) );
	$all   = array_merge( explode( ',', $field['default'] ), $known );
	return array_values( array_unique( array_merge( $keys, array_intersect( $all, $known ) ) ) );
}

function iluhin_sanitize_field( $field, $raw ) {
	if ( ! empty( $field['html'] ) ) {
		// a bare <a> after a link is a mistyped </a>
		$html = preg_replace( '~(<a\s[^>]*>[^<]*)<a>~i', '$1</a>', trim( (string) $raw ) );
		return iluhin_kses_inline( $html, $field['html'] );
	}
	switch ( $field['type'] ) {
		case 'checkbox':
			return ! empty( $raw );
		case 'textarea':
			return sanitize_textarea_field( (string) $raw );
		case 'url':
			$raw = trim( (string) $raw );
			// Site-relative paths like /resume/ stay relative; a leading // is collapsed so it cannot point off-site.
			if ( '' !== $raw && '/' === $raw[0] ) {
				return '/' . ltrim( preg_replace( '/[^\w\-\/.?=&#%~+]/u', '', $raw ), '/' );
			}
			return esc_url_raw( $raw );
		case 'email':
			return sanitize_email( (string) $raw );
		case 'image':
			return absint( $raw );
		case 'video': // attachment id; 0 is the theme's sample, -1 is "no video"
			return max( -1, (int) $raw );
		case 'date':
			return preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $raw ) ? (string) $raw : '';
		case 'number':
			$n = (int) $raw;
			if ( isset( $field['min'] ) ) {
				$n = max( (int) $field['min'], $n );
			}
			if ( isset( $field['max'] ) ) {
				$n = min( (int) $field['max'], $n );
			}
			return $n;
		case 'color':
			$c = sanitize_hex_color( (string) $raw );
			return $c ? $c : ( isset( $field['default'] ) ? $field['default'] : '' );
		case 'select':
			return array_key_exists( (string) $raw, $field['options'] ) ? (string) $raw : $field['default'];
		case 'order':
			return implode( ',', iluhin_order_keys( $field, $raw ) );
		case 'icon':
			return array_key_exists( (string) $raw, iluhin_service_icons() ) ? (string) $raw : 'globe';
		case 'repeater':
			$rows = array();
			$max  = isset( $field['max'] ) ? (int) $field['max'] : 30;
			foreach ( is_array( $raw ) ? $raw : array() as $row ) {
				if ( ! is_array( $row ) || count( $rows ) >= $max ) {
					continue;
				}
				$clean = array();
				foreach ( $field['fields'] as $k => $sub ) {
					$clean[ $k ] = iluhin_sanitize_field( $sub, isset( $row[ $k ] ) ? $row[ $k ] : null );
				}
				// Skip rows whose text fields were all left empty.
				$filled = false;
				foreach ( $field['fields'] as $k => $sub ) {
					if ( in_array( $sub['type'], array( 'text', 'textarea', 'number' ), true ) && '' !== (string) $clean[ $k ] && 0 !== $clean[ $k ] ) {
						$filled = true;
					}
				}
				if ( $filled ) {
					$rows[] = $clean;
				}
			}
			return $rows;
		default:
			return sanitize_text_field( (string) $raw );
	}
}

function iluhin_sanitize_settings( $input ) {
	$input = is_array( $input ) ? $input : array();
	$out   = array();
	foreach ( iluhin_schema() as $sec => $def ) {
		$in = isset( $input[ $sec ] ) && is_array( $input[ $sec ] ) ? $input[ $sec ] : array();
		foreach ( $def['fields'] as $key => $field ) {
			if ( 'checkbox' === $field['type'] && ! array_key_exists( $key, $in ) ) {
				// every checkbox the form shows posts 0 or 1; one it lacks (a page opened before an update) keeps its value
				$out[ $sec ][ $key ] = (bool) iluhin_get( $sec, $key );
				continue;
			}
			$out[ $sec ][ $key ] = iluhin_sanitize_field( $field, isset( $in[ $key ] ) ? $in[ $key ] : null );
		}
	}
	return $out;
}

add_action(
	'admin_init',
	function () {
		register_setting(
			'iluhin',
			ILUHIN_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'iluhin_sanitize_settings',
				'default'           => array(),
			)
		);
	}
);
