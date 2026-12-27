<?php
/**
 * Sign-in by QR code. The login page shows a code, a phone that is already signed in approves it.
 * The QR holds only the public id of the request; the session goes to the browser that holds the
 * secret cookie, once, and only after the two digits from its screen were typed on the phone.
 */
defined( 'ABSPATH' ) || exit;

const ILUHIN_QR_COOKIE = 'ilw_qr';
const ILUHIN_QR_TTL    = 120;

function iluhin_qr_key( $id ) {
	return 'ilw_q_' . $id;
}

/** On while the switch is on and at least one account has a second factor: only such accounts may approve. */
function iluhin_qr_available() {
	return ! iluhin_2fa_off() && iluhin_login_settings()['qr']
		&& get_users( array( 'meta_key' => ILUHIN_2FA_META, 'number' => 1, 'fields' => 'ID' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
}

function iluhin_qr_ip() {
	return isset( $_SERVER['REMOTE_ADDR'] ) ? (string) filter_var( $_SERVER['REMOTE_ADDR'], FILTER_VALIDATE_IP ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
}

/** New request. False when this address asked too often. */
function iluhin_qr_create( $ip, $agent, $redirect ) {
	$limit = 'ilw_ql_' . md5( $ip );
	$used  = (int) get_transient( $limit );
	if ( $used >= 20 ) {
		return false;
	}
	set_transient( $limit, $used + 1, 600 );
	$request = array(
		'id'     => bin2hex( random_bytes( 16 ) ),
		'secret' => bin2hex( random_bytes( 32 ) ),
		'number' => (string) random_int( 10, 99 ),
	);
	set_transient( iluhin_qr_key( $request['id'] ), array(
		'secret'   => hash( 'sha256', $request['secret'] ),
		'number'   => $request['number'],
		'ip'       => $ip,
		'agent'    => substr( $agent, 0, 200 ),
		'redirect' => $redirect,
		'expires'  => time() + ILUHIN_QR_TTL,
		'user'     => 0,
	), ILUHIN_QR_TTL );
	return $request;
}

function iluhin_qr_get( $id ) {
	$request = preg_match( '/^[a-f0-9]{32}$/', $id ) ? get_transient( iluhin_qr_key( $id ) ) : false;
	return is_array( $request ) && $request['expires'] > time() ? $request : false;
}

/** A wrong number burns the request, so it cannot be guessed. */
function iluhin_qr_approve( $id, $number, $user_id ) {
	$request = iluhin_qr_get( $id );
	if ( ! $request || $request['user'] || ! iluhin_2fa_enabled( $user_id ) ) {
		return false;
	}
	if ( ! hash_equals( $request['number'], $number ) ) {
		delete_transient( iluhin_qr_key( $id ) );
		return false;
	}
	$request['user'] = $user_id;
	return set_transient( iluhin_qr_key( $id ), $request, $request['expires'] - time() );
}

/** 'expired', 'pending', or the approved request, which is handed out once. */
function iluhin_qr_claim( $id, $secret ) {
	$request = iluhin_qr_get( $id );
	if ( ! $request || ! hash_equals( $request['secret'], hash( 'sha256', $secret ) ) ) {
		return 'expired';
	}
	if ( ! $request['user'] ) {
		return 'pending';
	}
	return delete_transient( iluhin_qr_key( $id ) ) ? $request : 'expired';
}

function iluhin_qr_link( $text, $url ) {
	printf( '<p id="backtoblog"><a href="%s">%s</a></p>', esc_url( $url ), esc_html( $text ) );
}

// The computer: shows the QR and waits.
add_action( 'login_form_ilw_qr', function () {
	nocache_headers();
	if ( ! iluhin_qr_available() ) {
		wp_safe_redirect( wp_login_url() );
		exit;
	}
	$agent   = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	$request = iluhin_qr_create( iluhin_qr_ip(), $agent, iluhin_request_text( 'redirect_to' ) );
	if ( $request ) {
		iluhin_login_cookie( ILUHIN_QR_COOKIE, $request['secret'] );
	}
	login_header( iluhin_t( 'Вход по QR-коду', 'Sign in with QR' ), '', $request ? null : new WP_Error( 'iluhin_qr', iluhin_t( 'Слишком много запросов. Подождите 10 минут.', 'Too many requests. Wait 10 minutes.' ) ) );
	if ( $request ) {
		$approve = add_query_arg( array( 'action' => 'ilw_approve', 'q' => $request['id'] ), wp_login_url() );
		$poll    = add_query_arg( array( 'action' => 'ilw_qr_poll', 'q' => $request['id'] ), wp_login_url() );
		?>
		<div class="ilw-app"><span class="dashicons dashicons-camera" aria-hidden="true"></span><div><b><?php echo esc_html( iluhin_t( 'Камера телефона', 'Phone camera' ) ); ?></b><small><?php echo esc_html( sprintf( iluhin_t( '%s · код действует 2 минуты', '%s · the code lives 2 minutes' ), get_bloginfo( 'name' ) ) ); ?></small></div></div>
		<div class="ilw-qr" data-ilw-poll="<?php echo esc_url( $poll ); ?>" data-expired="<?php echo esc_attr( iluhin_t( 'Код устарел. Обновите страницу.', 'The code has expired. Reload the page.' ) ); ?>">
			<div class="ilw-qr__code" data-qr="<?php echo esc_url( $approve ); ?>" role="img" aria-label="<?php echo esc_attr( iluhin_t( 'QR-код для входа', 'Sign-in QR code' ) ); ?>"></div>
			<p><?php echo esc_html( iluhin_t( 'Отсканируйте камерой телефона и введите на нём это число:', 'Scan with the phone camera and type this number there:' ) ); ?></p>
			<strong class="ilw-qr__number"><i><?php echo esc_html( $request['number'][0] ); ?></i><i><?php echo esc_html( $request['number'][1] ); ?></i></strong>
			<p class="ilw-qr__state" role="status"></p>
		</div>
		<?php
	}
	iluhin_qr_link( iluhin_t( 'Войти с паролем', 'Use a password' ), wp_login_url() );
	login_footer();
	exit;
} );

add_action( 'login_form_ilw_qr_poll', function () {
	nocache_headers();
	if ( 'POST' !== $_SERVER['REQUEST_METHOD'] || ! iluhin_qr_available() ) {
		wp_send_json( array( 'status' => 'expired' ) );
	}
	$secret = isset( $_COOKIE[ ILUHIN_QR_COOKIE ] ) ? sanitize_key( $_COOKIE[ ILUHIN_QR_COOKIE ] ) : '';
	$result = iluhin_qr_claim( sanitize_key( iluhin_request_text( 'q' ) ), $secret );
	if ( ! is_array( $result ) ) {
		wp_send_json( array( 'status' => $result ) );
	}
	$user = get_userdata( $result['user'] );
	if ( ! $user || ! iluhin_2fa_enabled( $user->ID ) ) {
		wp_send_json( array( 'status' => 'expired' ) );
	}
	iluhin_login_cookie( ILUHIN_QR_COOKIE, '' );
	wp_send_json( array( 'status' => 'ok', 'url' => iluhin_login_finish( $user, false, $result['redirect'] ) ) );
} );

// The phone: says who is asking and takes the answer.
add_action( 'login_form_ilw_approve', function () {
	nocache_headers();
	header( 'X-Frame-Options: DENY' );
	$id   = sanitize_key( iluhin_request_text( 'q' ) );
	$here = add_query_arg( array( 'action' => 'ilw_approve', 'q' => $id ), wp_login_url() );
	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( wp_login_url( $here ) );
		exit;
	}
	$user    = wp_get_current_user();
	$request = iluhin_qr_get( $id );
	$message = '';
	if ( ! iluhin_2fa_enabled( $user->ID ) ) {
		$message = iluhin_t( 'Сначала включите двухфакторный вход для этой учётной записи.', 'Turn on two-factor sign-in for this account first.' );
	} elseif ( ! $request || $request['user'] ) {
		$message = iluhin_t( 'Код устарел или уже использован.', 'The code has expired or was already used.' );
	} elseif ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
		check_admin_referer( 'ilw_approve_' . $id );
		if ( 'yes' !== iluhin_request_text( 'answer' ) ) {
			delete_transient( iluhin_qr_key( $id ) );
			$message = iluhin_t( 'Вход отклонён.', 'Sign-in refused.' );
		} else {
			$message = iluhin_qr_approve( $id, trim( iluhin_request_text( 'number' ) ), $user->ID )
				? iluhin_t( 'Готово. Компьютер сейчас войдёт.', 'Done. The computer is signing in.' )
				: iluhin_t( 'Число не совпало. Обновите QR-код на компьютере.', 'The number did not match. Reload the QR code on the computer.' );
		}
		$request = false;
	}
	login_header( iluhin_t( 'Подтверждение входа', 'Approve sign-in' ), $message ? '<p class="message">' . esc_html( $message ) . '</p>' : '' );
	if ( $request && iluhin_2fa_enabled( $user->ID ) ) {
		?>
		<form id="ilw-approve" method="post" action="<?php echo esc_url( $here ); ?>">
			<?php wp_nonce_field( 'ilw_approve_' . $id ); ?>
			<p class="message"><?php echo esc_html( sprintf( iluhin_t( 'Войти как %s на этом устройстве?', 'Sign in as %s on this device?' ), $user->user_login ) ); ?><br>
			IP: <?php echo esc_html( $request['ip'] ); ?><br><?php echo esc_html( $request['agent'] ); ?><br>
			<strong><?php echo esc_html( iluhin_t( 'Если QR-код вам прислали или он не на вашем экране, откажитесь.', 'If somebody sent you this code, or it is not on your own screen, refuse.' ) ); ?></strong></p>
			<p><label for="ilw-number"><?php echo esc_html( iluhin_t( 'Число с экрана компьютера', 'Number on the computer screen' ) ); ?></label>
			<input type="text" name="number" id="ilw-number" class="input" inputmode="numeric" autocomplete="off" maxlength="2" pattern="[0-9]{2}"></p>
			<p class="submit"><button type="submit" id="wp-submit" class="button button-primary button-large" name="answer" value="yes"><?php echo esc_html( iluhin_t( 'Разрешить вход', 'Allow' ) ); ?></button>
			<button type="submit" class="ilw-refuse" name="answer" value="no" formnovalidate><?php echo esc_html( iluhin_t( 'Отклонить', 'Refuse' ) ); ?></button></p>
		</form>
		<?php
	}
	iluhin_qr_link( iluhin_t( 'На сайт', 'To the site' ), home_url( '/' ) );
	login_footer();
	exit;
} );
