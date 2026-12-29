<?php
/**
 * The private sign-in address. Opening it leaves a cookie and leads to the usual wp-login.php, which
 * says "not found" to a browser without the cookie. Nothing rewrites the sign-in links, so no theme or
 * plugin can print the private address by accident, and other login plugins work as usual.
 *
 * @package IluhinTools
 */

defined( 'ABSPATH' ) || exit;

const ICR_DOOR_COOKIE = 'icr_door';

/** Changes with the address and the site's salts, so an old cookie stops working with them. */
function icr_door_key() {
	return hash_hmac( 'sha256', 'icr_door|' . icr_get( 'login_slug' ), wp_salt( 'auth' ) );
}

function icr_door_url( $slug = null ) {
	$slug = null === $slug ? icr_get( 'login_slug' ) : $slug;
	return get_option( 'permalink_structure' ) ? home_url( '/' . $slug . '/' ) : home_url( '/?' . $slug );
}

/** Did the visitor open the private address: /slug, or /?slug, which works without permalinks too. */
function icr_door_opened( $uri, $home, $slug ) {
	$path = trim( substr( (string) wp_parse_url( $uri, PHP_URL_PATH ), strlen( rtrim( (string) wp_parse_url( $home, PHP_URL_PATH ), '/' ) ) ), '/' );
	return $path === $slug || ( '' === $path && explode( '&', (string) wp_parse_url( $uri, PHP_URL_QUERY ) )[0] === $slug );
}

add_action( 'init', function () {
	if ( ! icr_on( 'login_hide' ) || '' === icr_get( 'login_slug' ) || ! isset( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}
	if ( icr_door_opened( wp_unslash( $_SERVER['REQUEST_URI'] ), home_url(), icr_get( 'login_slug' ) ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only compared
		nocache_headers();
		setcookie( ICR_DOOR_COOKIE, icr_door_key(), array(
			'expires'  => time() + 30 * DAY_IN_SECONDS,
			'path'     => '/',
			'domain'   => (string) COOKIE_DOMAIN,
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		) );
		wp_safe_redirect( wp_login_url() );
		exit;
	}
}, 1 );

/** Actions of wp-login.php that visitors reach from letters and pages, not from the sign-in form. */
function icr_door_free( $action ) {
	return in_array( $action, array( 'postpass', 'logout', 'rp', 'resetpass', 'confirmaction' ), true );
}

// wp-login.php calls this on every request, before it does anything, however its address was written.
add_action( 'login_init', function () {
	global $action;
	if ( ! icr_on( 'login_hide' ) || '' === icr_get( 'login_slug' ) || is_user_logged_in() || icr_door_free( (string) $action ) ) {
		return;
	}
	$cookie = isset( $_COOKIE[ ICR_DOOR_COOKIE ] ) && is_string( $_COOKIE[ ICR_DOOR_COOKIE ] ) ? $_COOKIE[ ICR_DOOR_COOKIE ] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only compared
	if ( ! hash_equals( icr_door_key(), $cookie ) ) {
		wp_die( esc_html( icr_t( 'Страница не найдена.', 'Page not found.' ) ), '404', array( 'response' => 404 ) );
	}
}, 0 );
