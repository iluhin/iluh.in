<?php
/**
 * Languages, the current language and language-prefixed addresses (/en/...).
 *
 * @package   IluhinTranslate
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

function ilt_source() {
	return 'ru';
}

function ilt_source_name() {
	return 'Русский';
}

/** Languages offered as checkboxes: code => name in that language. Others can be typed as "code Name". */
function ilt_language_catalog() {
	return array(
		'en' => 'English',
		'de' => 'Deutsch',
		'fr' => 'Français',
		'es' => 'Español',
		'it' => 'Italiano',
		'pt' => 'Português',
		'pl' => 'Polski',
		'nl' => 'Nederlands',
		'uk' => 'Українська',
		'kk' => 'Қазақша',
		'tr' => 'Türkçe',
		'ar' => 'العربية',
		'hi' => 'हिन्दी',
		'zh' => '中文',
		'ja' => '日本語',
		'ko' => '한국어',
	);
}

/** Target languages: code => name. */
function ilt_targets() {
	return ilt_clean_languages( ilt_opt( 'languages' ) );
}

/** Source first, then targets. */
function ilt_languages() {
	return array_merge( array( ilt_source() => ilt_source_name() ), ilt_targets() );
}

function ilt_lang() {
	return isset( $GLOBALS['ilt_lang'] ) ? $GLOBALS['ilt_lang'] : ilt_source();
}

function ilt_is_translated() {
	return ilt_lang() !== ilt_source();
}

/** WordPress locale for a language code, so dates and core texts follow the language. */
function ilt_locale( $code ) {
	$map = array(
		'ru' => 'ru_RU',
		'en' => 'en_US',
		'de' => 'de_DE',
		'fr' => 'fr_FR',
		'es' => 'es_ES',
		'it' => 'it_IT',
		'pt' => 'pt_BR',
		'zh' => 'zh_CN',
		'ja' => 'ja',
		'ko' => 'ko_KR',
		'tr' => 'tr_TR',
		'uk' => 'uk',
		'kk' => 'kk',
		'ar' => 'ar',
	);
	if ( isset( $map[ $code ] ) ) {
		return $map[ $code ];
	}
	$parts = explode( '-', $code );
	return isset( $parts[1] ) ? $parts[0] . '_' . strtoupper( $parts[1] ) : $code;
}

/** Path of the site root, always with slashes on both ends: "/" or "/sub/". */
function ilt_home_path() {
	$path = wp_parse_url( get_option( 'home' ), PHP_URL_PATH );
	return '/' . ltrim( trailingslashit( $path ? $path : '/' ), '/' );
}

function ilt_codes_pattern() {
	$codes = array_keys( ilt_targets() );
	return $codes ? implode( '|', array_map( 'preg_quote', $codes ) ) : '';
}

function ilt_build_url( $p ) {
	return ( isset( $p['scheme'] ) ? $p['scheme'] . '://' : ( isset( $p['host'] ) ? '//' : '' ) )
		. ( isset( $p['host'] ) ? $p['host'] : '' )
		. ( isset( $p['port'] ) ? ':' . $p['port'] : '' )
		. ( isset( $p['path'] ) ? $p['path'] : '' )
		. ( isset( $p['query'] ) ? '?' . $p['query'] : '' )
		. ( isset( $p['fragment'] ) ? '#' . $p['fragment'] : '' );
}

/**
 * The same address in another language: /blog/ -> /en/blog/ and back.
 * Addresses of other sites, files, the admin and the REST API stay as they are.
 */
function ilt_localize_url( $url, $lang ) {
	$p = wp_parse_url( $url );
	if ( ! is_array( $p ) || ( ! isset( $p['path'] ) && ! isset( $p['host'] ) ) ) {
		return $url;
	}
	$p['path'] = isset( $p['path'] ) ? $p['path'] : '';
	$home_host = wp_parse_url( get_option( 'home' ), PHP_URL_HOST );
	if ( isset( $p['host'] ) && strtolower( $p['host'] ) !== strtolower( (string) $home_host ) ) {
		return $url;
	}
	$home = ilt_home_path();
	$path = $p['path'];
	if ( rtrim( $home, '/' ) === $path ) {
		$path = $home;
	}
	if ( 0 !== strpos( $path, $home ) ) {
		return $url;
	}
	$rest  = (string) substr( $path, strlen( $home ) );
	$codes = ilt_codes_pattern();
	if ( $codes && preg_match( '#^(?:' . $codes . ')(?:/|$)#', $rest, $m ) ) {
		$rest = (string) substr( $rest, strlen( $m[0] ) );
	}
	// Core paths and real files (cv.pdf, robots.txt) exist only once, without a language prefix.
	if ( preg_match( '#^(wp-admin|wp-content|wp-includes|wp-json|wp-login\.php|xmlrpc\.php|wp-cron\.php|wp-sitemap)#', $rest ) || preg_match( '#\.[a-z0-9]{2,5}$#i', $rest ) ) {
		return $url;
	}
	if ( ilt_source() !== $lang ) {
		$rest = $lang . '/' . $rest;
	}
	$p['path'] = $home . $rest;
	return ilt_build_url( $p );
}

/** Address of the current page in a language. */
function ilt_current_url( $lang ) {
	$p   = wp_parse_url( get_option( 'home' ) );
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$url = ( isset( $p['scheme'] ) ? $p['scheme'] : 'https' ) . '://' . $p['host'] . ( isset( $p['port'] ) ? ':' . $p['port'] : '' ) . $uri;
	return ilt_localize_url( esc_url_raw( $url ), $lang );
}

/**
 * Reads the language from the address prefix and removes it, so WordPress resolves
 * /en/blog/ exactly like /blog/. Ajax requests name the language in a "lang" field.
 */
function ilt_route() {
	$targets = ilt_targets();
	if ( ! $targets ) {
		return;
	}
	if ( wp_doing_ajax() ) {
		$asked = isset( $_REQUEST['lang'] ) ? strtolower( str_replace( '_', '-', sanitize_text_field( wp_unslash( $_REQUEST['lang'] ) ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		foreach ( array( $asked, substr( $asked, 0, 2 ) ) as $code ) {
			if ( isset( $targets[ $code ] ) ) {
				$GLOBALS['ilt_lang'] = $code;
				return;
			}
		}
		return;
	}
	if ( is_admin() || empty( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}
	$uri  = wp_unslash( $_SERVER['REQUEST_URI'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$home = ilt_home_path();
	if ( 0 !== strpos( $uri, $home ) ) {
		return;
	}
	$rest = (string) substr( $uri, strlen( $home ) );
	if ( preg_match( '#^(' . ilt_codes_pattern() . ')(?=/|$|\?)#', $rest, $m ) ) {
		$GLOBALS['ilt_lang']          = $m[1];
		$GLOBALS['ilt_original_uri']  = $uri;
		$_SERVER['REQUEST_URI']       = $home . ltrim( (string) substr( $rest, strlen( $m[1] ) ), '/' );
	}
}
