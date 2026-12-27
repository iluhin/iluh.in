<?php
/**
 * Sign-in by passkey: fingerprint or face on a phone, Windows Hello on a computer. An extra way next to
 * the password, on the first screen (instead of password and code) and on the second step (instead of the code).
 */
defined( 'ABSPATH' ) || exit;

require __DIR__ . '/passkey-check.php';

const ILUHIN_PK_META   = 'iluhin_passkeys';
const ILUHIN_PK_COOKIE = 'ilw_pk';
const ILUHIN_PK_MAX    = 10;

function iluhin_pk_list( $user_id ) {
	$list = get_user_meta( $user_id, ILUHIN_PK_META, true );
	return is_array( $list ) ? $list : array();
}

/** With $was, writes only if nobody changed the list since it was read. */
function iluhin_pk_save( $user_id, $list, $was = '' ) {
	// An account without keys has no record, so the login page can tell whether anyone has one.
	if ( ! $list && '' === $was ) {
		return delete_user_meta( $user_id, ILUHIN_PK_META );
	}
	return update_user_meta( $user_id, ILUHIN_PK_META, wp_slash( array_values( $list ) ), $was );
}

// A new password must end every way in, a key somebody else may have added included.
// Not on wp_set_password: WordPress calls that to rehash during an ordinary sign-in.
function iluhin_pk_forget( $user_id ) {
	delete_user_meta( $user_id, ILUHIN_PK_META );
}

add_action( 'after_password_reset', function ( $user ) {
	iluhin_pk_forget( $user->ID );
} );

add_action( 'profile_update', function ( $user_id, $old ) {
	if ( get_userdata( $user_id )->user_pass !== $old->user_pass ) {
		iluhin_pk_forget( $user_id );
	}
}, 10, 2 );

/**
 * The account a key named, unless something blocks it. A passkey skips the password form, so the filters
 * other code blocks sign-in with (deny lists, attempt pauses) run here. An empty password asks for no code.
 */
function iluhin_pk_allowed( $user ) {
	$user = $user ? apply_filters( 'authenticate', $user, $user->user_login, '' ) : null;
	$user = $user instanceof WP_User ? apply_filters( 'wp_authenticate_user', $user, '' ) : null;
	return $user instanceof WP_User && ! ( is_multisite() && is_user_spammy( $user ) ) ? $user : false;
}

/** Where the browser must be: the origin of the login page and its host, which the keys are tied to. */
function iluhin_pk_site() {
	$url = wp_parse_url( wp_login_url() );
	return array( $url['scheme'] . '://' . $url['host'] . ( isset( $url['port'] ) ? ':' . $url['port'] : '' ), $url['host'] );
}

/** A challenge for one answer, tied to this browser by a cookie. */
function iluhin_pk_challenge( $use, $user_id ) {
	$token     = bin2hex( random_bytes( 32 ) );
	$challenge = iluhin_pk_b64( random_bytes( 32 ) );
	set_transient( 'ilw_pkc_' . hash( 'sha256', $token ), array( 'challenge' => $challenge, 'use' => $use, 'user' => $user_id ), 300 );
	iluhin_login_cookie( ILUHIN_PK_COOKIE, $token );
	return $challenge;
}

/** Checks the posted answer against the challenge of this browser, which is spent either way. The user, or false. */
function iluhin_pk_sign_in( $posted, $use, $user_id = 0 ) {
	$token = isset( $_COOKIE[ ILUHIN_PK_COOKIE ] ) ? sanitize_key( $_COOKIE[ ILUHIN_PK_COOKIE ] ) : '';
	$key   = 'ilw_pkc_' . hash( 'sha256', $token );
	$asked = get_transient( $key );
	$in    = json_decode( $posted, true );
	if ( ! $asked || ! delete_transient( $key ) || $asked['use'] !== $use || $asked['user'] !== $user_id || ! is_array( $in ) ) {
		return false;
	}
	iluhin_login_cookie( ILUHIN_PK_COOKIE, '' );
	$field = function ( $name ) use ( $in ) {
		return is_string( $in[ $name ] ?? null ) ? iluhin_pk_unb64( $in[ $name ] ) : '';
	};
	// Without a password the key itself names the account.
	$owner = $user_id ? $user_id : absint( $field( 'user' ) );
	$list  = $owner ? iluhin_pk_list( $owner ) : array();
	$was   = $list;
	list( $origin, $rp ) = iluhin_pk_site();
	foreach ( $list as $index => $cred ) {
		if ( ! hash_equals( $cred['id'], (string) ( is_string( $in['id'] ?? null ) ? $in['id'] : '' ) ) ) {
			continue;
		}
		$count = iluhin_pk_assert( $cred, $field( 'client' ), $field( 'data' ), $field( 'signature' ), $asked['challenge'], $origin, $rp );
		if ( false === $count ) {
			return false;
		}
		$list[ $index ] = array( 'count' => $count, 'used' => time() ) + $cred;
		// A key removed meanwhile must not come back with this write.
		return iluhin_pk_save( $owner, $list, $was ) ? get_userdata( $owner ) : false;
	}
	return false;
}

/** The button of the login screens; passkey.js shows it when the browser can do passkeys. */
function iluhin_pk_button( $use ) {
	printf(
		'<div class="ilw-pk" data-ilw-pk="%s" data-url="%s" data-error="%s" data-touch="%s" hidden><button type="button" class="ilw-pk__go"><span class="ilw-pk__print" aria-hidden="true"></span>%s</button><p class="ilw-pk__state" role="status"></p></div>',
		esc_attr( $use ),
		esc_url( add_query_arg( 'action', 'ilw_pk', wp_login_url() ) ),
		esc_attr( iluhin_t( 'Не получилось. Попробуйте ещё раз или войдите обычным способом.', 'That did not work. Try again or sign in the usual way.' ) ),
		esc_attr( iluhin_t( 'Нажмите на значок, чтобы войти', 'Press the icon to sign in' ) ),
		esc_html( iluhin_t( 'Отпечаток, лицо или Windows Hello', 'Fingerprint, face or Windows Hello' ) )
	);
}

add_action( 'login_form', function () {
	global $interim_login;
	// shortcut: not in the "session expired" window, add it there if signing in again by password annoys.
	if ( ! $interim_login && iluhin_login_settings()['passkey']
		&& get_users( array( 'meta_key' => ILUHIN_PK_META, 'number' => 1, 'fields' => 'ID' ) ) ) { // phpcs:ignore WordPress.DB.SlowDBQuery
		iluhin_pk_button( 'login' );
	}
} );

add_filter( 'wp_login_errors', function ( $errors ) {
	if ( 'failed' === iluhin_request_text( 'ilw_pk' ) ) {
		$errors->add( 'iluhin_pk', iluhin_t( 'Ключ не подошёл. Войдите с паролем.', 'That passkey did not work. Use your password.' ) );
	}
	return $errors;
} );

add_action( 'login_form_ilw_pk', function () {
	nocache_headers();
	if ( 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
		wp_safe_redirect( wp_login_url() );
		exit;
	}
	$settings = iluhin_login_settings();
	if ( 'options' === iluhin_request_text( 'do' ) ) {
		$second = 'second' === iluhin_request_text( 'use' );
		$user   = $second ? iluhin_2fa_pending()['user'] ?? null : null;
		$limit  = 'ilw_pkl_' . md5( iluhin_qr_ip() );
		$used   = (int) get_transient( $limit );
		if ( ! $settings[ $second ? 'passkey2' : 'passkey' ] || ( $second && ! $user ) || $used >= 30 ) {
			wp_send_json( array() );
		}
		set_transient( $limit, $used + 1, 600 );
		wp_send_json( array(
			'challenge' => iluhin_pk_challenge( $second ? 'second' : 'login', $user ? $user->ID : 0 ),
			'rpId'      => iluhin_pk_site()[1],
			'allow'     => $user ? wp_list_pluck( iluhin_pk_list( $user->ID ), 'id' ) : array(),
		) );
	}
	$user = $settings['passkey'] ? iluhin_pk_sign_in( iluhin_request_text( 'passkey' ), 'login' ) : false;
	$user = iluhin_pk_allowed( $user );
	if ( ! $user ) {
		wp_safe_redirect( add_query_arg( 'ilw_pk', 'failed', wp_login_url() ) );
		exit;
	}
	wp_safe_redirect( iluhin_login_finish( $user, '' !== iluhin_request_text( 'rememberme' ), iluhin_request_text( 'redirect_to' ) ) );
	exit;
} );

/* Adding and removing keys, on the "Вход" screen. */

function iluhin_pk_guard() {
	check_ajax_referer( 'iluhin_pk' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'Недостаточно прав.', 403 );
	}
	return wp_get_current_user();
}

/** A new way in needs more than an open admin tab: the second factor, or the password without one. */
function iluhin_pk_confirmed( $user, $value ) {
	if ( iluhin_2fa_enabled( $user->ID ) ) {
		return 'ok' === iluhin_2fa_check( $user->ID, $value );
	}
	$limit = 'ilw_pkp_' . $user->ID;
	$used  = (int) get_transient( $limit );
	if ( $used >= 5 ) {
		return false;
	}
	set_transient( $limit, $used + 1, 900 );
	// WordPress hashed the password as the form sent it: slashed and trimmed.
	$ok = wp_check_password( trim( wp_slash( $value ) ), $user->user_pass, $user->ID );
	if ( $ok ) {
		delete_transient( $limit );
	}
	return $ok;
}

add_action( 'wp_ajax_iluhin_pk_options', function () {
	$user = iluhin_pk_guard();
	$list = iluhin_pk_list( $user->ID );
	if ( count( $list ) >= ILUHIN_PK_MAX ) {
		wp_send_json_error( 'Ключей уже десять, удалите лишний.' );
	}
	if ( ! iluhin_pk_confirmed( $user, iluhin_request_text( 'confirm' ) ) ) {
		wp_send_json_error( iluhin_2fa_enabled( $user->ID ) ? 'Код не подошёл. После пяти ошибок подождите 15 минут.' : 'Пароль не подошёл. После пяти ошибок подождите 15 минут.' );
	}
	$challenge = iluhin_pk_b64( random_bytes( 32 ) );
	set_transient( 'ilw_pkr_' . $user->ID, $challenge, 300 );
	wp_send_json_success( array(
		'challenge' => $challenge,
		'rpId'      => iluhin_pk_site()[1],
		'rpName'    => get_bloginfo( 'name' ),
		'userId'    => iluhin_pk_b64( (string) $user->ID ),
		'userName'  => $user->user_login,
		'exclude'   => wp_list_pluck( $list, 'id' ),
	) );
} );

add_action( 'wp_ajax_iluhin_pk_add', function () {
	$user      = iluhin_pk_guard();
	$challenge = (string) get_transient( 'ilw_pkr_' . $user->ID );
	$in        = json_decode( iluhin_request_text( 'passkey' ), true );
	$cred      = null;
	if ( delete_transient( 'ilw_pkr_' . $user->ID ) && is_array( $in ) ) {
		$field = function ( $name ) use ( $in ) {
			return is_string( $in[ $name ] ?? null ) ? iluhin_pk_unb64( $in[ $name ] ) : '';
		};
		list( $origin, $rp ) = iluhin_pk_site();
		$cred = iluhin_pk_register( $field( 'client' ), $field( 'data' ), $field( 'key' ), (int) ( $in['alg'] ?? 0 ), $challenge, $origin, $rp );
	}
	if ( ! $cred ) {
		wp_send_json_error( 'Ключ не принят. Обновите страницу и попробуйте снова.' );
	}
	$name   = mb_substr( sanitize_text_field( iluhin_request_text( 'name' ) ), 0, 40 );
	$list   = iluhin_pk_list( $user->ID );
	$list[] = $cred + array( 'name' => '' !== $name ? $name : 'Ключ', 'created' => time(), 'used' => 0 );
	iluhin_pk_save( $user->ID, $list );
	wp_mail(
		$user->user_email,
		'Добавлен ключ входа: ' . wp_parse_url( home_url(), PHP_URL_HOST ),
		"Для учётной записи {$user->user_login} добавлен ключ входа по отпечатку, лицу или Windows Hello.\n\nЕсли это были не вы, удалите его на странице «Вход» и смените пароль."
	);
	wp_send_json_success();
} );

add_action( 'admin_post_iluhin_pk_delete', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Недостаточно прав.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'iluhin_pk_delete' );
	$user = get_current_user_id();
	$id   = iluhin_request_text( 'id' );
	iluhin_pk_save( $user, array_filter( iluhin_pk_list( $user ), function ( $cred ) use ( $id ) {
		return $cred['id'] !== $id;
	} ) );
	wp_safe_redirect( admin_url( 'admin.php?page=ilw&pk=removed' ) );
	exit;
} );

function iluhin_pk_card() {
	$user     = wp_get_current_user();
	$list     = iluhin_pk_list( $user->ID );
	$settings = iluhin_login_settings();
	list( $origin, $rp ) = iluhin_pk_site();
	echo '<div class="itk-cards"><section class="itk-card itk-card--wide"><h3>Ключи входа</h3>';
	printf( '<p>Отпечаток или лицо на телефоне, Windows Hello на компьютере. Ключи учётной записи <b>%s</b>; сам отпечаток остаётся на устройстве. Смена пароля и включение двухфакторного входа удаляют ключи.</p>', esc_html( $user->user_login ) );
	if ( 'removed' === sanitize_key( iluhin_request_text( 'pk' ) ) ) {
		echo '<p class="itk-note" role="status">Ключ удалён. Из самого устройства его можно стереть в настройках паролей.</p>';
	}
	if ( 0 !== strpos( $origin, 'https://' ) && 'localhost' !== $rp ) {
		echo '<p class="itk-note itk-note--warn">Ключи работают только по HTTPS.</p></section></div>';
		return;
	}
	if ( ! $settings['passkey'] && ! $settings['passkey2'] ) {
		echo '<p class="itk-note itk-note--warn">Вход по ключам выключен: включите переключатели в блоке «Вход» ниже.</p>';
	}
	if ( ! $list ) {
		echo '<p class="itk-note">Ключей пока нет. Кнопка на странице входа появится после добавления первого.</p>';
	}
	foreach ( $list as $cred ) {
		printf( '<form method="post" action="%s"><input type="hidden" name="action" value="iluhin_pk_delete"><input type="hidden" name="id" value="%s">', esc_url( admin_url( 'admin-post.php' ) ), esc_attr( $cred['id'] ) );
		wp_nonce_field( 'iluhin_pk_delete' );
		printf(
			'<p><b>%s</b> · добавлен %s%s <button type="submit" class="itk-btn itk-btn--ghost">Удалить</button></p></form>',
			esc_html( $cred['name'] ),
			esc_html( wp_date( 'd.m.Y', $cred['created'] ) ),
			$cred['used'] ? esc_html( ', вход ' . wp_date( 'd.m.Y', $cred['used'] ) ) : ''
		);
	}
	$code = iluhin_2fa_enabled( $user->ID );
	// A wrong format is stopped by the browser, so it does not use up one of the five tries.
	$format = '\s*(\d{3}\s?\d{3}|[a-zA-Z2-7]{8}-?[a-zA-Z2-7]{8})\s*';
	printf( '<form data-ilw-pk-add data-url="%s" data-nonce="%s">', esc_url( admin_url( 'admin-ajax.php' ) ), esc_attr( wp_create_nonce( 'iluhin_pk' ) ) );
	echo '<div class="itk-fields itk-fields--one"><p class="itk-field"><label for="ilw-pk-name">Название устройства</label><input type="text" id="ilw-pk-name" name="name" maxlength="40" placeholder="Телефон или ноутбук"></p>';
	if ( $code ) {
		printf(
			'<p class="itk-field"><label for="ilw-pk-confirm">Подтвердите, что это вы: 6 цифр из Microsoft Authenticator</label><input type="text" id="ilw-pk-confirm" name="confirm" autocomplete="one-time-code" placeholder="123 456" pattern="%s" title="6 цифр из приложения или резервный код" required><small class="itk-hint">Тот же код, что при входе на сайт: откройте приложение на телефоне. Вместо него подойдёт резервный код.</small></p>',
			esc_attr( $format )
		);
	} else {
		echo '<p class="itk-field"><label for="ilw-pk-confirm">Подтвердите, что это вы: пароль от сайта</label><input type="password" id="ilw-pk-confirm" name="confirm" autocomplete="current-password" required></p>';
	}
	echo '<p><button type="submit" class="itk-btn">Добавить ключ</button></p><p class="itk-note itk-note--warn" role="alert" hidden></p></div></form></section></div>';
}
