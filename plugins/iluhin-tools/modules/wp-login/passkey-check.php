<?php
/**
 * The WebAuthn checks of a passkey, without WordPress. Attestation is not asked for, so the public key
 * is the one the browser hands over, taken only from a user who is already signed in.
 */
defined( 'ABSPATH' ) || exit;

function iluhin_pk_b64( $bytes ) {
	return rtrim( strtr( base64_encode( $bytes ), '+/', '-_' ), '=' );
}

function iluhin_pk_unb64( $text ) {
	return (string) base64_decode( strtr( (string) $text, '-_', '+/' ), true );
}

/** The browser's statement: what was asked, for which challenge and on which page. */
function iluhin_pk_client( $json, $type, $challenge, $origin ) {
	$client = json_decode( (string) $json, true );
	return is_array( $client ) && '' !== (string) $challenge
		&& ( $client['type'] ?? '' ) === $type
		&& ( $client['challenge'] ?? '' ) === $challenge
		&& ( $client['origin'] ?? '' ) === $origin
		&& empty( $client['crossOrigin'] );
}

/** The authenticator's statement. Null unless it is for this site and the owner proved to be there (finger, face, PIN). */
function iluhin_pk_auth_data( $data, $rp_id ) {
	if ( strlen( $data ) < 37 || ! hash_equals( hash( 'sha256', $rp_id, true ), substr( $data, 0, 32 ) ) ) {
		return null;
	}
	$flags = ord( $data[32] );
	if ( 0x05 !== ( $flags & 0x05 ) ) { // user present and user verified
		return null;
	}
	$id = '';
	if ( $flags & 0x40 && strlen( $data ) >= 55 ) { // the new credential follows
		$length = unpack( 'n', substr( $data, 53, 2 ) )[1];
		$id     = strlen( $data ) >= 55 + $length ? substr( $data, 55, $length ) : '';
	}
	return array( 'count' => unpack( 'N', substr( $data, 33, 4 ) )[1], 'id' => $id );
}

/** The record to keep for a new passkey, or null. $spki is the DER public key, $alg is ES256 or RS256. */
function iluhin_pk_register( $client, $data, $spki, $alg, $challenge, $origin, $rp_id ) {
	$auth = iluhin_pk_auth_data( $data, $rp_id );
	if ( ! iluhin_pk_client( $client, 'webauthn.create', $challenge, $origin ) || ! $auth || '' === $auth['id'] ) {
		return null;
	}
	$pem  = "-----BEGIN PUBLIC KEY-----\n" . chunk_split( base64_encode( $spki ), 64, "\n" ) . "-----END PUBLIC KEY-----\n";
	$key  = openssl_pkey_get_public( $pem );
	$kind = array( -7 => OPENSSL_KEYTYPE_EC, -257 => OPENSSL_KEYTYPE_RSA );
	if ( ! $key || ! isset( $kind[ $alg ] ) || openssl_pkey_get_details( $key )['type'] !== $kind[ $alg ] ) {
		return null;
	}
	return array( 'id' => iluhin_pk_b64( $auth['id'] ), 'key' => $pem, 'count' => $auth['count'] );
}

/** The new signature counter when the answer is signed by this passkey, else false. */
function iluhin_pk_assert( $cred, $client, $data, $signature, $challenge, $origin, $rp_id ) {
	$auth = iluhin_pk_auth_data( $data, $rp_id );
	if ( ! iluhin_pk_client( $client, 'webauthn.get', $challenge, $origin ) || ! $auth ) {
		return false;
	}
	// A counter that stays behind means a copy of the key. Synced passkeys and Windows Hello may always send 0.
	if ( ( $auth['count'] || $cred['count'] ) && $auth['count'] <= $cred['count'] ) {
		return false;
	}
	return 1 === openssl_verify( $data . hash( 'sha256', $client, true ), $signature, $cred['key'], OPENSSL_ALGO_SHA256 ) ? $auth['count'] : false;
}
