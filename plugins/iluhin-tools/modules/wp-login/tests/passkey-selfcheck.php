<?php
/**
 * Self-check of what happens to passkeys inside WordPress. Run in a local one (e.g. Playground) with the
 * WP Login module on: open /wp-content/plugins/iluhin-tools/modules/wp-login/tests/passkey-selfcheck.php.
 * Creates a user and deletes it again. Never deployed.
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

add_filter( 'pre_wp_mail', '__return_true' );
$id   = wp_insert_user( array( 'user_login' => 'pk_' . wp_generate_password( 8, false ), 'user_pass' => wp_generate_password(), 'role' => 'administrator' ) );
$give = function () use ( $id ) {
	iluhin_pk_save( $id, array( array( 'id' => 'a', 'key' => 'k', 'count' => 0, 'name' => 'n', 'created' => 1, 'used' => 0 ) ) );
};

$give();
reset_password( get_userdata( $id ), wp_generate_password() );
$check( 'a password reset removes the keys', ! iluhin_pk_list( $id ) );

$give();
wp_update_user( array( 'ID' => $id, 'display_name' => 'x' ) );
$check( 'editing the profile keeps them', 1 === count( iluhin_pk_list( $id ) ) );
wp_update_user( array( 'ID' => $id, 'user_pass' => wp_generate_password() ) );
$check( 'a new password in the profile removes them', ! iluhin_pk_list( $id ) );

// WordPress hashes what comes slashed from the form, so a quote must survive the check.
$typed = 'it\'s a "secret" \\ 1';
wp_set_password( wp_slash( $typed ), $id );
$check( 'a password with quotes confirms a new key', iluhin_pk_confirmed( get_userdata( $id ), $typed ) );
$check( 'a wrong one does not', ! iluhin_pk_confirmed( get_userdata( $id ), 'it' ) );

$give();
iluhin_2fa_enable( $id, iluhin_base32_encode( random_bytes( 20 ) ), 0 );
$check( 'turning the second factor on removes keys added without it', ! iluhin_pk_list( $id ) );

$user = get_userdata( $id );
$check( 'an ordinary account may use a key', iluhin_pk_allowed( $user ) instanceof WP_User );
add_filter( 'authenticate', function () {
	return new WP_Error( 'blocked', 'blocked' );
}, 99 );
$check( 'what blocks a password sign-in blocks a key too', ! iluhin_pk_allowed( $user ) );

wp_delete_user( $id );
echo $fails ? "\n$fails failed\n" : "\nall passed\n";
