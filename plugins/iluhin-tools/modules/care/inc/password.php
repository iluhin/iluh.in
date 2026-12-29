<?php
/**
 * Passwords: weak ones are refused, and the form "lost password" neither tells who has an account here nor
 * sends letters without end.
 *
 * @package IluhinTools
 */

defined( 'ABSPATH' ) || exit;

const ICR_PASS_MIN = 12;

/** What is wrong with a password, or an empty string. $own: words of this person and this site. */
function icr_pass_fault( $pass, array $own ) {
	if ( mb_strlen( $pass ) < ICR_PASS_MIN ) {
		return sprintf( icr_t( 'Пароль короче %d знаков.', 'The password is shorter than %d characters.' ), ICR_PASS_MIN );
	}
	if ( count( array_unique( preg_split( '//u', mb_strtolower( $pass ), -1, PREG_SPLIT_NO_EMPTY ) ) ) < 6 ) {
		return icr_t( 'В пароле повторяются одни и те же знаки.', 'The password repeats the same characters.' );
	}
	foreach ( $own as $word ) {
		// Without the word itself too little is left to guess.
		if ( mb_strlen( $word ) > 2 && mb_strlen( str_replace( mb_strtolower( $word ), '', mb_strtolower( $pass ) ) ) < 8 && false !== mb_stripos( $pass, $word ) ) {
			return icr_t( 'Пароль построен на логине, почте или названии сайта.', 'The password is built on the username, the email or the name of the site.' );
		}
	}
	return '';
}

/** Words a stranger tries first for this person: the login, the mailbox, the name of the site. */
function icr_pass_own( $login, $email ) {
	$host = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	return array_unique( array_filter( array( (string) $login, (string) strstr( (string) $email, '@', true ), $host, (string) strstr( $host, '.', true ) ) ) );
}

/** Only for people who can change the site: a buyer or a subscriber chooses for themself. */
function icr_pass_matters( $user_id, $role ) {
	$role = $role ? get_role( $role ) : null;
	return ( $role && $role->has_cap( 'edit_posts' ) ) || ( $user_id && user_can( $user_id, 'edit_posts' ) );
}

// shortcut: the profile, "add user" and the reset letter; a password set through REST or WP-CLI is not looked at, WordPress has no way to refuse it there
add_action( 'user_profile_update_errors', function ( $errors, $update, $user ) {
	if ( ! icr_on( 'strong_pass' ) || empty( $user->user_pass ) || ! icr_pass_matters( isset( $user->ID ) ? $user->ID : 0, isset( $user->role ) ? $user->role : '' ) ) {
		return;
	}
	$login = isset( $user->user_login ) ? $user->user_login : '';
	$fault = icr_pass_fault( wp_unslash( $user->user_pass ), icr_pass_own( $login, isset( $user->user_email ) ? $user->user_email : '' ) );
	if ( '' !== $fault ) {
		$errors->add( 'icr_pass', $fault, array( 'form-field' => 'pass1' ) );
	}
}, 10, 3 );

add_action( 'validate_password_reset', function ( $errors, $user ) {
	$pass = isset( $_POST['pass1'] ) && is_string( $_POST['pass1'] ) ? wp_unslash( $_POST['pass1'] ) : ''; // phpcs:ignore WordPress.Security -- WordPress has checked the key of the letter, a password is not cleaned
	if ( '' === $pass || ! icr_on( 'strong_pass' ) || ! $user instanceof WP_User || ! icr_pass_matters( $user->ID, '' ) ) {
		return;
	}
	$fault = icr_pass_fault( $pass, icr_pass_own( $user->user_login, $user->user_email ) );
	if ( '' !== $fault ) {
		$errors->add( 'icr_pass', $fault );
	}
}, 10, 2 );

/** Letters asked for from one address within an hour are limited like wrong passwords. */
add_action( 'lostpassword_post', function ( $errors ) {
	global $wpdb;
	$ip = icr_ip();
	if ( ! is_wp_error( $errors ) || current_user_can( 'edit_users' ) || ! icr_on( 'login_limit' ) || '' === $ip || icr_ip_in( $ip, icr_get( 'allow' ) ) ) {
		return;
	}
	$asked = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . icr_table() . " WHERE ip = %s AND type = 'reset' AND time > %d", $ip, time() - HOUR_IN_SECONDS ) ); // phpcs:ignore WordPress.DB
	if ( $asked >= icr_get( 'tries' ) || icr_ip_in( $ip, icr_get( 'deny' ) ) ) {
		$errors->add( 'icr_wait', icr_t( 'Слишком много запросов. Попробуйте через час.', 'Too many requests. Try again in an hour.' ) );
		return;
	}
	icr_log( 'reset', isset( $_POST['user_login'] ) && is_string( $_POST['user_login'] ) ? wp_unslash( $_POST['user_login'] ) : '' ); // phpcs:ignore WordPress.Security -- cleaned by icr_plain()
} );

/** Is the answer going to say only that there is no such person. For an unknown login WordPress adds its error after the filter. */
function icr_reset_tells( WP_Error $errors, $user ) {
	return ! $user && ! array_diff( $errors->get_error_codes(), array( 'invalid_email', 'invalidcombo' ) );
}

// The same answer as for a real account: "look into your mail", at the same address.
add_filter( 'lostpassword_errors', function ( $errors, $user ) {
	if ( ! icr_on( 'login_errors' ) || ! is_wp_error( $errors ) || $user || 'wp-login.php' !== $GLOBALS['pagenow'] ) {
		return $errors;
	}
	if ( icr_reset_tells( $errors, $user ) ) {
		// Word for word what WordPress does after a real letter: any difference would tell them apart.
		wp_safe_redirect( ! empty( $_REQUEST['redirect_to'] ) ? $_REQUEST['redirect_to'] : 'wp-login.php?checkemail=confirm' ); // phpcs:ignore WordPress.Security -- cleaned inside and kept on this site
		exit;
	}
	// Another error is shown (too many requests, a captcha): alone, as it is for a real account.
	$errors->remove( 'invalid_email' );
	$errors->remove( 'invalidcombo' );
	return $errors;
}, 99, 2 );
