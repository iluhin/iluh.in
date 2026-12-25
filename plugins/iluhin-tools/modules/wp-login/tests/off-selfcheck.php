<?php
/**
 * Self-check of the emergency switch, which has to be set before WordPress loads. Run like
 * auth-selfcheck.php, in a local WordPress only. Never deployed.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

in_array( $_SERVER['REMOTE_ADDR'] ?? '', array( '127.0.0.1', '::1' ), true ) || exit;
define( 'ILUHIN_2FA_OFF', true );
define( 'WP_ADMIN', true ); // account.php loads only in the admin
require dirname( __DIR__, 6 ) . '/wp-load.php';
header( 'Content-Type: text/plain; charset=utf-8' );

$fails = 0;
$check = function ( $name, $ok ) use ( &$fails ) {
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fails += $ok ? 0 : 1;
};

$check( 'the switch turns the second factor off', iluhin_2fa_off() && ! iluhin_2fa_enabled( 1 ) && ! iluhin_qr_available() );
$check( 'the lost app can be unlinked without a code', 'ok' === iluhin_2fa_change_check( 1, 'disable', '' ) );
$check( 'other changes still need a code', 'ok' !== iluhin_2fa_change_check( 1, 'codes', '' ) );

echo $fails ? "\n$fails failed\n" : "\nall passed\n";
