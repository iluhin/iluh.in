<?php
/**
 * Journal of pages visitors asked for and did not find: one row per address with a count. No visitor
 * addresses are kept, and the endless probes of robots are left out.
 *
 * @package IluhinTools
 */

defined( 'ABSPATH' ) || exit;

const ICR_LOST_MAX = 1000;

function icr_lost_name() {
	global $wpdb;
	return $wpdb->prefix . 'icr_404';
}

function icr_lost_table() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . icr_lost_name() . " (
  hash char(32) NOT NULL,
  url varchar(1000) NOT NULL,
  ref varchar(300) NOT NULL,
  hits int(10) unsigned NOT NULL,
  time int(10) unsigned NOT NULL,
  PRIMARY KEY  (hash)
) " . $wpdb->get_charset_collate() . ';' );
}

/** The address to write down, or an empty string for what no reader would ask for. */
function icr_lost_address( $uri, $home ) {
	$path = icr_path( $uri, $home );
	// A star would become a rule for a whole section, an encoded "?" would hide what was really asked for.
	if ( null === $path || ! preg_match( '//u', $path ) || preg_match( '/[\x00-\x1F<>"*]/', $path ) || false !== stripos( $uri, '%3f' ) ) {
		return '';
	}
	$parts = explode( '?', $path, 2 );
	$path  = '/' === $parts[0] && isset( $parts[1] ) ? $path : $parts[0]; // on "/?p=5" the query is the address
	$probe = '~/\.|^/(wp-|(wordpress|xmlrpc|cgi-bin|vendor|admin|phpmyadmin)(/|$))'
		. '|\.(php[0-9]*|phtml|aspx?|jsp|cgi|env|ini|ya?ml|sql|bak|old|log|gz|tgz|tar|zip|rar|7z|sh|key|pem|map)$'
		. '|^/(favicon\.ico|robots\.txt|ads\.txt|app-ads\.txt|security\.txt|humans\.txt|llms(-full)?\.txt|apple-touch-icon[^/]*|browserconfig\.xml)$~i';
	return preg_match( $probe, $path ) || strlen( icr_encode( $path ) ) > 1000 ? '' : $path;
}

/** Counts one visit. When the journal is full, addresses asked for once and long ago give up their place. */
function icr_lost_add( $path, $ref, $max = ICR_LOST_MAX ) {
	global $wpdb;
	$table = icr_lost_name();
	$ref   = esc_url_raw( (string) $ref, array( 'http', 'https' ) );
	$ref   = preg_match( '/^[\x21-\x7E]{1,300}$/', $ref ) ? $ref : '';
	$hash  = md5( icr_lower( $path ) );
	$known = $wpdb->query( $wpdb->prepare( "UPDATE $table SET hits = hits + 1, time = %d, ref = IF(%s = '', ref, %s) WHERE hash = %s", time(), $ref, $ref, $hash ) ); // phpcs:ignore WordPress.DB
	if ( $known ) {
		return;
	}
	if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" ) >= $max ) { // phpcs:ignore WordPress.DB
		$wpdb->query( $wpdb->prepare( "DELETE FROM $table ORDER BY hits ASC, time ASC LIMIT %d", max( 1, (int) ( $max / 20 ) ) ) ); // phpcs:ignore WordPress.DB
	}
	$wpdb->query( $wpdb->prepare( "INSERT INTO $table (hash, url, ref, hits, time) VALUES (%s, %s, %s, 1, %d) ON DUPLICATE KEY UPDATE hits = hits + 1", $hash, $path, $ref, time() ) ); // phpcs:ignore WordPress.DB
}

// Last: WordPress and other plugins have had their chance to lead the visitor to the right page.
add_action( 'template_redirect', function () {
	if ( ! is_404() || ! icr_on( 'log404' ) || ! isset( $_SERVER['REQUEST_URI'], $_SERVER['REQUEST_METHOD'] ) || 'GET' !== $_SERVER['REQUEST_METHOD'] ) {
		return;
	}
	$path = icr_lost_address( wp_unslash( $_SERVER['REQUEST_URI'] ), icr_home() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- cleaned there
	// Words after "?" can make WordPress lose a page that is there: such a visit says nothing about the page.
	if ( '' !== $path && ( ! $_GET || ! url_to_postid( icr_own_url( $path, icr_home() ) ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only asked whether there is anything
		icr_lost_add( $path, isset( $_SERVER['HTTP_REFERER'] ) ? wp_unslash( $_SERVER['HTTP_REFERER'] ) : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- cleaned there
	}
}, 9999 );

add_action( 'icr_daily', function () {
	global $wpdb;
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . icr_lost_name() . ' WHERE time < %d', time() - ICR_KEEP_DAYS * DAY_IN_SECONDS ) ); // phpcs:ignore WordPress.DB
} );
