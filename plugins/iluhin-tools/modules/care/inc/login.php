<?php
/**
 * Sign-in: the limit of attempts, one error for a wrong name and a wrong password, letters to the owner.
 *
 * @package IluhinTools
 */

defined( 'ABSPATH' ) || exit;

/**
 * After WordPress has checked the password (20), before a second factor asks for its code (100).
 * The answer to a paused address is the same for a right and a wrong password.
 */
add_filter( 'authenticate', 'icr_authenticate', 99, 2 );

function icr_authenticate( $user, $username ) {
	if ( '' === (string) $username ) {
		return $user; // the check of a session cookie or an empty form
	}
	$ip = icr_ip();
	if ( icr_on( 'login_limit' ) && '' !== $ip && ! icr_ip_in( $ip, icr_get( 'allow' ) ) ) {
		if ( icr_ip_in( $ip, icr_get( 'deny' ) ) ) {
			return new WP_Error( 'icr_wait', icr_t( 'Вход с вашего адреса закрыт.', 'Sign-in from your address is closed.' ) );
		}
		$until = icr_paused_until( $ip );
		if ( $until ) {
			$minutes = (int) ceil( ( $until - time() ) / MINUTE_IN_SECONDS );
			return new WP_Error( 'icr_wait', sprintf( icr_t( 'Слишком много попыток. Подождите, минут: %d.', 'Too many attempts. Minutes to wait: %d.' ), $minutes ) );
		}
	}
	if ( icr_on( 'login_errors' ) && is_wp_error( $user ) && in_array( $user->get_error_code(), array( 'invalid_username', 'invalid_email', 'incorrect_password' ), true ) ) {
		return new WP_Error( 'icr_wrong', icr_t( 'Неверный логин или пароль.', 'Wrong username or password.' ) );
	}
	return $user;
}

add_action( 'wp_login_failed', function ( $username, $error = null ) {
	// A paused visitor's attempts are not counted, or the pause would never end.
	if ( ! is_wp_error( $error ) || 'icr_wait' !== $error->get_error_code() ) {
		icr_log( 'fail', $username );
	}
}, 10, 2 );

// REST checks an application password past the "authenticate" filter, so it is counted and stopped here.
add_action( 'application_password_failed_authentication', function () {
	if ( ! doing_filter( 'authenticate' ) ) {
		icr_log( 'fail', isset( $_SERVER['PHP_AUTH_USER'] ) ? wp_unslash( $_SERVER['PHP_AUTH_USER'] ) : '', 'REST API' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- cleaned by icr_plain()
	}
} );

add_filter( 'wp_is_application_passwords_available', function ( $available ) {
	if ( ! $available || ! isset( $_SERVER['PHP_AUTH_USER'] ) || ! icr_on( 'login_limit' ) ) {
		return $available;
	}
	$ip = icr_ip();
	return '' === $ip || icr_ip_in( $ip, icr_get( 'allow' ) ) || ! ( icr_ip_in( $ip, icr_get( 'deny' ) ) || icr_paused_until( $ip ) );
} );

add_action( 'wp_login', function ( $login, $user = null ) {
	global $wpdb;
	$user = $user instanceof WP_User ? $user : get_user_by( 'login', $login );
	$ip   = icr_ip();
	$seen = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . icr_table() . " WHERE ip = %s AND type = 'ok' AND user = %s LIMIT 1", $ip, icr_plain( $login, 60 ) ) ); // phpcs:ignore WordPress.DB
	icr_log( 'ok', $login );
	if ( ! $seen && $user && user_can( $user, 'manage_options' ) && icr_on( 'mail_login' ) ) {
		$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? icr_plain( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ), 190 ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		icr_mail( 'Вход администратора с нового адреса', sprintf( "%s вошёл на сайт %s.\nIP: %s\nБраузер: %s\n\nЕсли это не вы, смените пароль и завершите чужие сеансы в профиле.", $login, wp_date( 'd.m.Y H:i' ), $ip, $agent ) );
	}
}, 10, 2 );

/** Every way WordPress itself makes an administrator. One written straight into the database is found by the daily check. */
function icr_new_admin( $user_id, $role ) {
	if ( 'administrator' !== $role ) {
		return;
	}
	$user = get_userdata( $user_id );
	$by   = wp_get_current_user();
	$name = $user ? $user->user_login : (string) $user_id;
	icr_log( 'admin', $name, $by->exists() ? 'Права выдал ' . $by->user_login : 'Права выданы без входа в админку' );
	if ( icr_on( 'mail_admin' ) ) {
		icr_mail( 'Новый администратор', sprintf( "%s теперь администратор сайта.\nПрава выдал: %s\nIP: %s\n\nЕсли вы этого не делали, удалите эту учётную запись и смените пароли.", $name, $by->exists() ? $by->user_login : 'неизвестно, входа в админку не было', icr_ip() ) );
	}
}
add_action( 'set_user_role', 'icr_new_admin', 10, 2 );
add_action( 'add_user_role', 'icr_new_admin', 10, 2 );
