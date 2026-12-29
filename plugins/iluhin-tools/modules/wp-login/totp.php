<?php
/**
 * Second factor of an account: RFC 6238 codes, backup codes and the attempt limit.
 * All of it lives in one user meta value, changed only by compare-and-swap, so a code works once.
 */
defined( 'ABSPATH' ) || exit;

const ILUHIN_2FA_META  = 'iluhin_2fa';
const ILUHIN_2FA_TRIES = 5;
const ILUHIN_2FA_LOCK  = 900;
const ILUHIN_BASE32    = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

function iluhin_base32_encode( $bytes ) {
	$bits = '';
	foreach ( str_split( $bytes ) as $char ) {
		$bits .= sprintf( '%08b', ord( $char ) );
	}
	$out = '';
	foreach ( str_split( $bits, 5 ) as $chunk ) {
		$out .= ILUHIN_BASE32[ bindec( str_pad( $chunk, 5, '0' ) ) ];
	}
	return $out;
}

function iluhin_base32_decode( $text ) {
	$bits = '';
	foreach ( str_split( strtoupper( $text ) ) as $char ) {
		$index = strpos( ILUHIN_BASE32, $char );
		if ( false !== $index ) {
			$bits .= sprintf( '%05b', $index );
		}
	}
	$out = '';
	foreach ( str_split( $bits, 8 ) as $chunk ) {
		$out .= 8 === strlen( $chunk ) ? chr( bindec( $chunk ) ) : '';
	}
	return $out;
}

/** Six digits, SHA-1, 30 seconds: what Microsoft and Google Authenticator expect. */
function iluhin_totp( $key, $step ) {
	$hash   = hash_hmac( 'sha1', pack( 'N2', 0, $step ), $key, true );
	$offset = ord( $hash[19] ) & 0x0f;
	$number = unpack( 'N', substr( $hash, $offset, 4 ) )[1] & 0x7fffffff;
	return str_pad( (string) ( $number % 1000000 ), 6, '0', STR_PAD_LEFT );
}

/** The time step the code belongs to (one step of clock drift either way), if newer than the last used one. */
function iluhin_totp_step( $secret, $code, $now, $last = 0 ) {
	$key  = iluhin_base32_decode( $secret );
	$here = intdiv( $now, 30 );
	foreach ( array( 0, -1, 1 ) as $drift ) {
		$step = $here + $drift;
		if ( '' !== $key && $step > $last && hash_equals( iluhin_totp( $key, $step ), $code ) ) {
			return $step;
		}
	}
	return 0;
}

// The secret is encrypted with a key from wp-config.php, so a database dump alone does not give codes.
function iluhin_2fa_seal( $secret ) {
	$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
	return base64_encode( $nonce . sodium_crypto_secretbox( $secret, $nonce, hash( 'sha256', wp_salt( 'auth' ), true ) ) );
}

/** Empty when the keys in wp-config.php were changed since; backup codes still work then. */
function iluhin_2fa_open( $sealed ) {
	$raw = (string) base64_decode( $sealed, true );
	if ( strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
		return '';
	}
	$nonce  = substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
	$secret = sodium_crypto_secretbox_open( substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), $nonce, hash( 'sha256', wp_salt( 'auth' ), true ) );
	return false === $secret ? '' : $secret;
}

/** Emergency switch for wp-config.php: define( 'ILUHIN_2FA_OFF', true ); */
function iluhin_2fa_off() {
	return defined( 'ILUHIN_2FA_OFF' ) && ILUHIN_2FA_OFF;
}

function iluhin_2fa_state( $user_id ) {
	$state = get_user_meta( $user_id, ILUHIN_2FA_META, true );
	return is_array( $state ) && ! empty( $state['secret'] ) ? $state : array();
}

function iluhin_2fa_enabled( $user_id ) {
	return ! iluhin_2fa_off() && iluhin_2fa_state( $user_id );
}

/** Ten one-time codes: the plain ones to show once, and their hashes to keep. */
function iluhin_2fa_backup_codes() {
	$plain = array();
	for ( $i = 0; $i < 10; $i++ ) {
		// 80 bits, too many to guess from the stored hashes.
		$code    = strtolower( iluhin_base32_encode( random_bytes( 10 ) ) );
		$plain[] = substr( $code, 0, 8 ) . '-' . substr( $code, 8 );
	}
	$hashes = array_map( function ( $code ) {
		return hash( 'sha256', str_replace( '-', '', $code ) );
	}, $plain );
	return array( $plain, $hashes );
}

/** Turns the second factor on and returns the backup codes. */
function iluhin_2fa_enable( $user_id, $secret, $used_step ) {
	list( $plain, $hashes ) = iluhin_2fa_backup_codes();
	// Keys added with a password alone would go around the second factor.
	if ( function_exists( 'iluhin_pk_forget' ) ) {
		iluhin_pk_forget( $user_id );
	}
	update_user_meta( $user_id, ILUHIN_2FA_META, array(
		'secret' => iluhin_2fa_seal( $secret ),
		'step'   => $used_step,
		'fails'  => 0,
		'since'  => 0,
		'backup' => $hashes,
	) );
	return $plain;
}

/** The last allowed attempt failed: whoever is typing has got past the password, so the owner hears of it. */
function iluhin_2fa_failed( $user_id, $locked_now ) {
	$user = $locked_now ? get_userdata( $user_id ) : false;
	if ( $user ) {
		wp_mail(
			$user->user_email,
			'Пять неверных кодов входа: ' . wp_parse_url( home_url(), PHP_URL_HOST ),
			"Для учётной записи {$user->user_login} пять раз подряд введён неверный код подтверждения. Проверка кодов остановлена на 15 минут.\n\nЕсли это были не вы, кто-то знает ваш пароль: смените его."
		);
	}
	return 'bad';
}

/** Checks a code from the app or a backup code. Returns 'ok', 'bad' or 'locked'. */
function iluhin_2fa_check( $user_id, $code, $now = 0 ) {
	$now   = $now ? $now : time();
	$state = iluhin_2fa_state( $user_id );
	if ( ! $state ) {
		return 'bad';
	}
	$try = $state;
	if ( $now - $try['since'] >= ILUHIN_2FA_LOCK ) {
		$try['fails'] = 0;
		$try['since'] = $now;
	}
	if ( $try['fails'] >= ILUHIN_2FA_TRIES ) {
		return 'locked';
	}
	// The attempt is counted before the code is looked at, so parallel requests cannot outrun the limit.
	++$try['fails'];
	if ( ! update_user_meta( $user_id, ILUHIN_2FA_META, $try, $state ) ) {
		return 'bad';
	}
	$code = strtolower( preg_replace( '/[^a-z0-9]/i', '', (string) $code ) );
	$last = ILUHIN_2FA_TRIES === $try['fails'];
	$done = $try;
	if ( preg_match( '/^\d{6}$/', $code ) ) {
		$step = iluhin_totp_step( iluhin_2fa_open( $try['secret'] ), $code, $now, $try['step'] );
		if ( ! $step ) {
			return iluhin_2fa_failed( $user_id, $last );
		}
		$done['step'] = $step;
	} else {
		$left = array_values( array_diff( $try['backup'], array( hash( 'sha256', $code ) ) ) );
		if ( count( $left ) === count( $try['backup'] ) ) {
			return iluhin_2fa_failed( $user_id, $last );
		}
		$done['backup'] = $left;
	}
	$done['fails'] = 0;
	return update_user_meta( $user_id, ILUHIN_2FA_META, $done, $try ) ? 'ok' : 'bad';
}
