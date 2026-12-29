<?php
/**
 * Test of the passkey checks, no WordPress needed: php tests/passkey.php (with the openssl extension).
 */
define( 'ABSPATH', __DIR__ );
require dirname( __DIR__ ) . '/passkey-check.php';

$fails = 0;
$check = function ( $name, $ok ) use ( &$fails ) {
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fails += $ok ? 0 : 1;
};

$conf   = array( 'config' => dirname( PHP_BINARY ) . '/extras/ssl/openssl.cnf' );
$conf   = is_file( $conf['config'] ) ? $conf : array();
$rp     = 'example.test';
$origin = 'https://example.test';
$id     = random_bytes( 32 );

$client = function ( $type, $challenge, $from, $extra = array() ) {
	return json_encode( array( 'type' => $type, 'challenge' => $challenge, 'origin' => $from ) + $extra );
};
$data = function ( $flags, $count, $host = 'example.test', $tail = '' ) {
	return hash( 'sha256', $host, true ) . chr( $flags ) . pack( 'N', $count ) . $tail;
};
$attested = str_repeat( "\0", 16 ) . pack( 'n', 32 ) . $id . 'cose';

foreach ( array(
	-7   => array( 'private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1' ),
	-257 => array( 'private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048 ),
) as $alg => $kind ) {
	$private = openssl_pkey_new( $kind + $conf );
	$spki    = base64_decode( preg_replace( '/-----[^-]+-----|\s/', '', openssl_pkey_get_details( $private )['key'] ) );
	$register = function ( $c = null, $d = null, $key = null, $a = null ) use ( $client, $data, $attested, $spki, $alg, $origin, $rp ) {
		return iluhin_pk_register( $c ?? $client( 'webauthn.create', 'abc', $origin ), $d ?? $data( 0x45, 0, 'example.test', $attested ), $key ?? $spki, $a ?? $alg, 'abc', $origin, $rp );
	};
	$cred = $register();
	$check( "$alg: a good registration gives the key", $cred && iluhin_pk_b64( $id ) === $cred['id'] && 0 === $cred['count'] );
	$check( "$alg: registration refuses another challenge", null === $register( $client( 'webauthn.create', 'xyz', $origin ) ) );
	$check( "$alg: registration refuses another origin", null === $register( $client( 'webauthn.create', 'abc', 'https://evil.test' ) ) );
	$check( "$alg: registration refuses no user verification", null === $register( null, $data( 0x41, 0, 'example.test', $attested ) ) );
	$check( "$alg: registration refuses another site", null === $register( null, $data( 0x45, 0, 'evil.test', $attested ) ) );
	$check( "$alg: registration refuses a key of another kind", null === $register( null, null, null, -7 === $alg ? -257 : -7 ) );
	$check( "$alg: registration refuses rubbish for a key", null === $register( null, null, 'rubbish' ) );

	$sign = function ( $c, $d ) use ( $private ) {
		openssl_sign( $d . hash( 'sha256', $c, true ), $signature, $private, OPENSSL_ALGO_SHA256 );
		return $signature;
	};
	$assert = function ( $c, $d, $stored = 0, $signature = null ) use ( $sign, $cred, $origin, $rp ) {
		return iluhin_pk_assert( array( 'count' => $stored ) + $cred, $c, $d, $signature ?? $sign( $c, $d ), 'abc', $origin, $rp );
	};
	$c = $client( 'webauthn.get', 'abc', $origin );
	$check( "$alg: a good answer passes", 0 === $assert( $c, $data( 0x05, 0 ) ) );
	$check( "$alg: a counter goes forward", 7 === $assert( $c, $data( 0x05, 7 ), 6 ) );
	$check( "$alg: a counter that does not move is refused", false === $assert( $c, $data( 0x05, 6 ), 6 ) );
	$check( "$alg: a bad signature is refused", false === $assert( $c, $data( 0x05, 0 ), 0, $sign( $c, $data( 0x05, 1 ) ) ) );
	$check( "$alg: the registration answer is not a sign-in", false === $assert( $client( 'webauthn.create', 'abc', $origin ), $data( 0x05, 0 ) ) );
	$check( "$alg: an old challenge is refused", false === $assert( $client( 'webauthn.get', 'old', $origin ), $data( 0x05, 0 ) ) );
	$check( "$alg: a cross-origin frame is refused", false === $assert( $client( 'webauthn.get', 'abc', $origin, array( 'crossOrigin' => true ) ), $data( 0x05, 0 ) ) );
	$check( "$alg: no user verification is refused", false === $assert( $c, $data( 0x01, 0 ) ) );
	$check( "$alg: short data is refused", false === $assert( $c, 'short' ) );
}

echo $fails ? "\n$fails failed\n" : "\nall passed\n";
exit( $fails ? 1 : 0 );
