<?php
/**
 * Entrances an ordinary site does not need, and the headers browsers look at.
 *
 * @package IluhinTools
 */

defined( 'ABSPATH' ) || exit;

if ( icr_on( 'file_edit' ) && ! defined( 'DISALLOW_FILE_EDIT' ) ) {
	define( 'DISALLOW_FILE_EDIT', true );
}

if ( icr_on( 'xmlrpc' ) ) {
	// The file is a door of its own: closed before it reads the request.
	if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
		http_response_code( 403 );
		exit;
	}
	add_filter( 'xmlrpc_enabled', '__return_false' );
	add_filter( 'pings_open', '__return_false', 99 );
	remove_action( 'wp_head', 'rsd_link' );
	add_filter( 'wp_headers', function ( $headers ) {
		unset( $headers['X-Pingback'] );
		return $headers;
	} );
}

if ( icr_on( 'app_pass' ) ) {
	add_filter( 'wp_is_application_passwords_available', '__return_false', 99 );
}

if ( icr_on( 'users' ) ) {
	add_filter( 'rest_pre_dispatch', function ( $result, $server, $request ) {
		// Any letter case: WordPress matches its routes that way.
		if ( ! is_user_logged_in() && preg_match( '~^/wp/v2/users\b~i', $request->get_route() ) ) {
			return new WP_Error( 'rest_no_route', icr_t( 'Не найдено.', 'Not found.' ), array( 'status' => 404 ) );
		}
		return $result;
	}, 10, 3 );

	// ?author=1 would lead to /author/<login>/. The archive itself, opened by name, stays.
	add_filter( 'request', function ( $vars ) {
		return ! is_admin() && ! is_user_logged_in() && ! empty( $vars['author'] ) ? array( 'error' => '404' ) : $vars;
	} );

	add_filter( 'wp_sitemaps_add_provider', function ( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	}, 10, 2 );

	add_filter( 'oembed_response_data', function ( $data ) {
		unset( $data['author_name'], $data['author_url'] );
		return $data;
	}, 99 );
}

function icr_headers() {
	if ( headers_sent() ) {
		return;
	}
	if ( icr_on( 'headers' ) ) {
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	}
	if ( icr_on( 'hsts' ) && is_ssl() ) {
		header( 'Strict-Transport-Security: max-age=15552000' );
	}
	if ( icr_on( 'frames' ) && ! is_admin() && ! doing_action( 'login_init' ) ) { // the admin and the sign-in page have their own rule in WordPress
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( "Content-Security-Policy: frame-ancestors 'self'", false );
	}
}
add_action( 'send_headers', 'icr_headers' );
add_action( 'admin_init', 'icr_headers' );
add_action( 'login_init', 'icr_headers' );
