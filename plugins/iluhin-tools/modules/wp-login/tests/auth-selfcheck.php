<?php
/**
 * Self-check of the second factor and the QR requests. Run inside a local WordPress (e.g. Playground)
 * with the WP Login module on: open /wp-content/plugins/iluhin-tools/modules/wp-login/tests/auth-selfcheck.php.
 * Creates a user and deletes it again. Never deployed.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

// It creates an administrator for a moment: never answer anybody but this machine.
in_array( $_SERVER['REMOTE_ADDR'] ?? '', array( '127.0.0.1', '::1' ), true ) || exit;
require dirname( __DIR__, 6 ) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/user.php';
header( 'Content-Type: text/plain; charset=utf-8' );

$fails = 0;
$check = function ( $name, $ok ) use ( &$fails ) {
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fails += $ok ? 0 : 1;
};

// RFC 6238, appendix B (SHA-1), cut to six digits.
$key = '12345678901234567890';
foreach ( array( 59 => '287082', 1111111109 => '081804', 1111111111 => '050471', 1234567890 => '005924', 2000000000 => '279037', 20000000000 => '353130' ) as $time => $code ) {
	$check( "RFC 6238 at $time", iluhin_totp( $key, intdiv( $time, 30 ) ) === $code );
}
$secret = iluhin_base32_encode( $key );
$check( 'base32 both ways', 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ' === $secret && iluhin_base32_decode( $secret ) === $key );
$check( 'one step of drift passes, two do not', 1 === iluhin_totp_step( $secret, iluhin_totp( $key, 1 ), 60 ) && 0 === iluhin_totp_step( $secret, iluhin_totp( $key, 1 ), 90 ) );
$check( 'a used step is refused', 0 === iluhin_totp_step( $secret, iluhin_totp( $key, 2 ), 60, 2 ) );
$check( 'the secret is stored encrypted', iluhin_2fa_open( iluhin_2fa_seal( $secret ) ) === $secret && false === strpos( iluhin_2fa_seal( $secret ), $secret ) && '' === iluhin_2fa_open( 'broken' ) );

$id    = wp_insert_user( array( 'user_login' => 'ilw_test_' . wp_generate_password( 6, false ), 'user_pass' => wp_generate_password(), 'role' => 'administrator' ) );
$now   = 1800000000;
$codes = iluhin_2fa_enable( $id, $secret, 0 );
$code  = iluhin_totp( $key, intdiv( $now, 30 ) );
$check( 'ten distinct backup codes, only hashes kept', 10 === count( array_unique( $codes ) ) && ! in_array( $codes[0], iluhin_2fa_state( $id )['backup'], true ) );
$check( 'a right code works', 'ok' === iluhin_2fa_check( $id, $code, $now ) );
$check( 'the same code does not work twice', 'bad' === iluhin_2fa_check( $id, $code, $now ) );
$check( 'a backup code works once', 'ok' === iluhin_2fa_check( $id, strtoupper( $codes[0] ), $now ) && 'bad' === iluhin_2fa_check( $id, $codes[0], $now ) );
for ( $i = 0; $i < ILUHIN_2FA_TRIES; $i++ ) {
	iluhin_2fa_check( $id, 'nonsense', $now + 100 );
}
$check( 'locked after five wrong codes, right code included', 'locked' === iluhin_2fa_check( $id, $codes[1], $now + 101 ) );
$check( 'open again after the pause', 'ok' === iluhin_2fa_check( $id, $codes[1], $now + 100 + ILUHIN_2FA_LOCK ) );
$sent = 0;
add_filter( 'pre_wp_mail', function () use ( &$sent ) {
	++$sent;
	return true;
} );
for ( $i = 0; $i <= ILUHIN_2FA_TRIES; $i++ ) {
	iluhin_2fa_check( $id, '000000x', $now + 5000 );
}
$check( 'one letter to the owner when the lock closes', 1 === $sent );
$check( 'backup codes carry 80 bits', 16 === strlen( str_replace( '-', '', $codes[2] ) ) );
$check( 'no application passwords with a second factor', ! wp_is_application_passwords_available_for_user( $id ) );

$request = iluhin_qr_create( '192.0.2.1', 'test', '' );
$wrong   = '10' === $request['number'] ? '11' : '10';
$check( 'the computer waits', 'pending' === iluhin_qr_claim( $request['id'], $request['secret'] ) );
$check( 'a wrong number burns the request', ! iluhin_qr_approve( $request['id'], $wrong, $id ) && ! iluhin_qr_get( $request['id'] ) );
$request = iluhin_qr_create( '192.0.2.1', 'test', '' );
$check( 'approval with the right number', iluhin_qr_approve( $request['id'], $request['number'], $id ) );
$check( 'the id from the QR alone gets nothing', 'expired' === iluhin_qr_claim( $request['id'], str_repeat( '0', 64 ) ) );
$claim = iluhin_qr_claim( $request['id'], $request['secret'] );
$check( 'the session is handed out once', is_array( $claim ) && $claim['user'] === $id && 'expired' === iluhin_qr_claim( $request['id'], $request['secret'] ) );
delete_user_meta( $id, ILUHIN_2FA_META );
$request = iluhin_qr_create( '192.0.2.1', 'test', '' );
$check( 'an account without a second factor cannot approve', ! iluhin_qr_approve( $request['id'], $request['number'], $id ) );
for ( $i = 0; $i < 20; $i++ ) {
	$last = iluhin_qr_create( '192.0.2.2', 'test', '' );
}
$check( 'requests from one address are limited', false !== $last && false === iluhin_qr_create( '192.0.2.2', 'test', '' ) );
delete_transient( 'ilw_ql_' . md5( '192.0.2.1' ) );
delete_transient( 'ilw_ql_' . md5( '192.0.2.2' ) );
wp_delete_user( $id );

echo $fails ? "\n$fails failed\n" : "\nall passed\n";
