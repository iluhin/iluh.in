<?php
/**
 * The second step of signing in. WordPress checks the password; for an account with a second factor
 * no session is made until the code is right.
 */
defined( 'ABSPATH' ) || exit;

const ILUHIN_2FA_COOKIE = 'ilw_2fa';

function iluhin_t( $ru, $en ) {
	return 'ru' === substr( determine_locale(), 0, 2 ) ? $ru : $en;
}

/** A short-lived HttpOnly cookie that ties a pending sign-in to this browser. Empty value removes it. */
function iluhin_login_cookie( $name, $value ) {
	setcookie( $name, $value, array(
		'expires'  => '' === $value ? 1 : time() + 300,
		'path'     => SITECOOKIEPATH,
		'domain'   => (string) COOKIE_DOMAIN,
		'secure'   => is_ssl(),
		'httponly' => true,
		'samesite' => 'Lax',
	) );
}

function iluhin_request_text( $key ) {
	return isset( $_REQUEST[ $key ] ) && is_string( $_REQUEST[ $key ] ) ? wp_unslash( $_REQUEST[ $key ] ) : ''; // phpcs:ignore WordPress.Security -- checked by the caller
}

// After WordPress has checked the password (20, 30), before anything signs the user in.
add_filter( 'authenticate', 'iluhin_2fa_authenticate', 100, 3 );

function iluhin_2fa_authenticate( $user, $username, $password ) {
	// An empty password is the check of an existing session cookie, not a sign-in.
	if ( ! $user instanceof WP_User || '' === (string) $password || ! iluhin_2fa_enabled( $user->ID ) ) {
		return $user;
	}
	// XML-RPC, REST, AJAX and other forms have nowhere to ask for the code.
	if ( ! function_exists( 'login_header' ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || wp_doing_ajax() ) {
		return new WP_Error( 'iluhin_2fa', iluhin_t( 'Для этой учётной записи включён двухфакторный вход. Войдите через страницу входа сайта.', 'This account uses two-factor sign-in. Use the login page of the site.' ) );
	}
	$token = bin2hex( random_bytes( 32 ) );
	set_transient( 'ilw_c_' . hash( 'sha256', $token ), array(
		'user'     => $user->ID,
		// Read again: WordPress may have just rehashed it.
		'password' => hash( 'sha256', get_userdata( $user->ID )->user_pass ),
		'remember' => ! empty( $_POST['rememberme'] ), // phpcs:ignore WordPress.Security.NonceVerification.Missing
		'redirect' => iluhin_request_text( 'redirect_to' ),
		'interim'  => isset( $_REQUEST['interim-login'] ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		'customize' => isset( $_REQUEST['customize-login'] ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	), 300 );
	iluhin_login_cookie( ILUHIN_2FA_COOKIE, $token );
	wp_safe_redirect( add_query_arg( 'action', 'ilw_2fa', wp_login_url() ) );
	exit;
}

// An application password would skip the second step.
add_filter( 'wp_is_application_passwords_available_for_user', function ( $available, $user ) {
	return $available && ! iluhin_2fa_enabled( $user->ID );
}, 10, 2 );

/** Signs the user in after the last check and returns where to go, by the rules of wp-login.php. */
function iluhin_login_finish( $user, $remember, $requested ) {
	wp_set_auth_cookie( $user->ID, $remember );
	wp_set_current_user( $user->ID );
	// wp_signon() would drop a pending password reset link; the second step ends before it gets there.
	if ( ! empty( $user->user_activation_key ) ) {
		global $wpdb;
		$wpdb->update( $wpdb->users, array( 'user_activation_key' => '' ), array( 'ID' => $user->ID ) );
		clean_user_cache( $user->ID );
	}
	do_action( 'wp_login', $user->user_login, $user );
	$to = apply_filters( 'login_redirect', '' !== $requested ? $requested : admin_url(), $requested, $user );
	if ( ( empty( $to ) || 'wp-admin/' === $to || admin_url() === $to ) && ! $user->has_cap( 'edit_posts' ) ) {
		$to = $user->has_cap( 'read' ) ? admin_url( 'profile.php' ) : home_url();
	}
	return wp_validate_redirect( wp_sanitize_redirect( $to ), admin_url() );
}

/** The sign-in that passed the password and waits for the second step in this browser, or null. */
function iluhin_2fa_pending() {
	$token   = isset( $_COOKIE[ ILUHIN_2FA_COOKIE ] ) ? sanitize_key( $_COOKIE[ ILUHIN_2FA_COOKIE ] ) : '';
	$key     = 'ilw_c_' . hash( 'sha256', $token );
	$pending = '' !== $token ? get_transient( $key ) : false;
	$user    = $pending ? get_userdata( $pending['user'] ) : false;
	if ( ! $user || hash( 'sha256', $user->user_pass ) !== $pending['password'] ) {
		return null;
	}
	return array( 'key' => $key, 'user' => $user ) + array( 'sign_in' => $pending );
}

add_action( 'login_form_ilw_2fa', function () {
	$waiting = iluhin_2fa_pending();
	if ( ! $waiting ) {
		wp_safe_redirect( wp_login_url() );
		exit;
	}
	$key     = $waiting['key'];
	$user    = $waiting['user'];
	$pending = $waiting['sign_in'];
	$errors  = new WP_Error();
	$keys    = iluhin_login_settings()['passkey2'];
	if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
		$passkey = iluhin_request_text( 'passkey' );
		if ( '' === $passkey ) {
			$result = iluhin_2fa_check( $user->ID, iluhin_request_text( 'code' ) );
		} else {
			$result = $keys && iluhin_pk_sign_in( $passkey, 'second', $user->ID ) ? 'ok' : 'passkey';
		}
		if ( 'ok' === $result && delete_transient( $key ) ) {
			iluhin_login_cookie( ILUHIN_2FA_COOKIE, '' );
			$to = iluhin_login_finish( $user, $pending['remember'], $pending['redirect'] );
			if ( $pending['interim'] ) {
				// The "session expired" window of the admin closes itself on this class.
				global $interim_login;
				$interim_login = 'success';
				if ( $pending['customize'] ) {
					wp_enqueue_script( 'customize-base' );
				}
				login_header( '', '<p class="message">' . esc_html( iluhin_t( 'Вы вошли.', 'You have signed in.' ) ) . '</p>' );
				echo '</div>';
				do_action( 'login_footer' );
				if ( $pending['customize'] ) {
					// The same message wp-login.php sends to close the Customizer overlay.
					wp_print_inline_script_tag( 'setTimeout(function(){new wp.customize.Messenger({url:' . wp_json_encode( wp_customize_url() ) . ",channel:'login'}).send('login')},1000);" );
				}
				echo '</body></html>';
				exit;
			}
			wp_safe_redirect( $to );
			exit;
		}
		$errors->add( 'iluhin_2fa', 'locked' === $result
			? iluhin_t( 'Слишком много попыток. Подождите 15 минут.', 'Too many attempts. Wait 15 minutes.' )
			: ( 'passkey' === $result ? iluhin_t( 'Ключ не подошёл.', 'That passkey did not work.' ) : iluhin_t( 'Код не подошёл.', 'That code did not work.' ) ) );
	}
	if ( $pending['interim'] ) {
		global $interim_login;
		$interim_login = true;
	}
	login_header( iluhin_t( 'Код подтверждения', 'Verification code' ), '', $errors );
	?>
	<form id="ilw-code" method="post" action="<?php echo esc_url( add_query_arg( 'action', 'ilw_2fa', wp_login_url() ) ); ?>" data-backup="<?php echo esc_attr( iluhin_t( 'Ввести резервный код', 'Use a backup code' ) ); ?>" data-app="<?php echo esc_attr( iluhin_t( 'Код из приложения', 'Code from the app' ) ); ?>">
		<div class="ilw-app"><span class="dashicons dashicons-smartphone" aria-hidden="true"></span><div><b>Microsoft Authenticator</b><small><?php echo esc_html( sprintf( iluhin_t( '%s · код обновляется каждые 30 с', '%s · the code changes every 30 s' ), get_bloginfo( 'name' ) ) ); ?></small></div></div>
		<p><label for="ilw-otp"><?php echo esc_html( iluhin_t( 'Код из приложения или резервный код', 'Code from the app or a backup code' ) ); ?></label>
		<input type="text" name="code" id="ilw-otp" class="input" autocomplete="one-time-code" autocapitalize="off" spellcheck="false" maxlength="20" required autofocus></p>
		<p class="submit"><input type="submit" id="wp-submit" class="button button-primary button-large" value="<?php echo esc_attr( iluhin_t( 'Подтвердить', 'Confirm' ) ); ?>"></p>
		<?php
		if ( $keys && iluhin_pk_list( $user->ID ) ) {
			iluhin_pk_button( 'second' );
		}
		?>
	</form>
	<p id="backtoblog"><a href="<?php echo esc_url( $pending['interim'] ? add_query_arg( 'interim-login', '1', wp_login_url() ) : wp_login_url() ); ?>"><?php echo esc_html( iluhin_t( 'Вернуться ко входу', 'Back to sign-in' ) ); ?></a></p>
	<?php
	login_footer();
	exit;
} );
