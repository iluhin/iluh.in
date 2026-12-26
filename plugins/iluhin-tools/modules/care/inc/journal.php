<?php
/**
 * The visitor's address and the journal of sign-ins. The limit counts failures in the journal, so
 * parallel requests only add rows and never overwrite each other's count.
 *
 * @package IluhinTools
 */

defined( 'ABSPATH' ) || exit;

const ICR_KEEP_DAYS = 90;

function icr_table() {
	global $wpdb;
	return $wpdb->prefix . 'icr_events';
}

function icr_journal_table() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . icr_table() . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  time int(10) unsigned NOT NULL,
  type varchar(10) NOT NULL,
  ip varchar(45) NOT NULL,
  user varchar(60) NOT NULL,
  info varchar(190) NOT NULL,
  PRIMARY KEY  (id),
  KEY ip_type_time (ip,type,time),
  KEY time (time)
) " . $wpdb->get_charset_collate() . ';' );
}

/**
 * The visitor's address. Forwarded headers are believed only when the request came from the server
 * itself or its private network (nginx in front of Apache): anybody else can write there what they like.
 * Two headers that name different visitors mean that one of them came from outside: neither is believed.
 */
function icr_ip( $server = null ) {
	$server = null === $server ? $_SERVER : $server; // phpcs:ignore WordPress.Security -- validated below
	$remote = isset( $server['REMOTE_ADDR'] ) ? (string) $server['REMOTE_ADDR'] : '';
	$public = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
	$own    = isset( $server['SERVER_ADDR'] ) && $server['SERVER_ADDR'] === $remote;
	if ( $own || ! filter_var( $remote, FILTER_VALIDATE_IP, $public ) ) {
		$said = array();
		foreach ( array( 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP' ) as $header ) {
			$chain = array_filter( array_map( 'trim', explode( ',', isset( $server[ $header ] ) ? (string) $server[ $header ] : '' ) ), function ( $ip ) use ( $public ) {
				return false !== filter_var( $ip, FILTER_VALIDATE_IP, $public );
			} );
			if ( $chain ) {
				$said[] = end( $chain );
			}
		}
		$remote = 1 === count( array_unique( $said ) ) ? $said[0] : $remote;
	}
	if ( ! filter_var( $remote, FILTER_VALIDATE_IP ) ) {
		return '';
	}
	// One IPv6 customer owns a whole /64 network and could take a new address for every attempt.
	if ( false !== strpos( $remote, ':' ) && false === strpos( $remote, '.' ) ) {
		return inet_ntop( substr( inet_pton( $remote ), 0, 8 ) . str_repeat( "\0", 8 ) );
	}
	return $remote;
}

/** The hosting hides the visitors: everybody seems to come from one address, and a pause would stop them all. */
function icr_ip_shared() {
	$ip = icr_ip();
	return ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE )
		|| ( isset( $_SERVER['SERVER_ADDR'] ) && $ip === icr_ip( array( 'REMOTE_ADDR' => $_SERVER['SERVER_ADDR'] ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only compared
}

/** Is the address in a list of the settings: one address or mask with a star per line. */
function icr_ip_in( $ip, $list ) {
	foreach ( array_filter( explode( "\n", $list ) ) as $mask ) {
		if ( '*' === substr( $mask, -1 ) ) {
			if ( 0 === stripos( $ip, substr( $mask, 0, -1 ) ) ) {
				return true;
			}
		} elseif ( icr_ip( array( 'REMOTE_ADDR' => $mask ) ) === $ip ) {
			return true;
		}
	}
	return false;
}

/** Cut and stripped to letters the table surely takes: a refused row would be an attempt nobody counted. */
function icr_plain( $text, $length ) {
	$text = preg_replace( '/[^\x20-\x7E\x{0400}-\x{04FF}]/u', '?', wp_check_invalid_utf8( (string) $text, true ) );
	return mb_substr( (string) $text, 0, $length );
}

/** Types: fail, ok, admin. */
function icr_log( $type, $user, $info = '', $ip = null ) {
	global $wpdb;
	return $wpdb->insert( icr_table(), array(
		'time' => time(),
		'type' => $type,
		'ip'   => null === $ip ? icr_ip() : $ip,
		'user' => icr_plain( $user, 60 ),
		'info' => icr_plain( $info, 190 ),
	) );
}

/**
 * When the pause ends, 0 if there is none. $times: failures, the newest first.
 * $tries in a row within the pause: a pause. Four times as many within a day: a day.
 */
function icr_pause_end( array $times, $tries, $pause, $now ) {
	$end = 0;
	foreach ( array( array( $tries, $pause ), array( $tries * 4, DAY_IN_SECONDS ) ) as $rule ) {
		if ( isset( $times[ $rule[0] - 1 ] ) && $times[0] - $times[ $rule[0] - 1 ] <= $rule[1] ) {
			$end = max( $end, $times[0] + $rule[1] );
		}
	}
	return $end > $now ? $end : 0;
}

function icr_paused_until( $ip ) {
	global $wpdb;
	$tries = (int) icr_get( 'tries' );
	$times = $wpdb->get_col( $wpdb->prepare( 'SELECT time FROM ' . icr_table() . " WHERE ip = %s AND type = 'fail' AND time > %d ORDER BY time DESC LIMIT %d", $ip, time() - 2 * DAY_IN_SECONDS, $tries * 4 ) ); // phpcs:ignore WordPress.DB
	return icr_pause_end( array_map( 'intval', $times ), $tries, icr_get( 'pause' ) * MINUTE_IN_SECONDS, time() );
}

/** Addresses that wait now: ip => end of the pause. */
function icr_paused_list() {
	global $wpdb;
	$ips = $wpdb->get_col( $wpdb->prepare( 'SELECT ip FROM ' . icr_table() . " WHERE type = 'fail' AND time > %d GROUP BY ip HAVING COUNT(*) >= %d ORDER BY MAX(time) DESC LIMIT 100", time() - 2 * DAY_IN_SECONDS, icr_get( 'tries' ) ) ); // phpcs:ignore WordPress.DB
	$out = array();
	foreach ( $ips as $ip ) {
		$out[ $ip ] = icr_paused_until( $ip );
	}
	return array_filter( $out );
}

add_action( 'icr_daily', function () {
	global $wpdb;
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . icr_table() . ' WHERE time < %d', time() - ICR_KEEP_DAYS * DAY_IN_SECONDS ) ); // phpcs:ignore WordPress.DB
} );
