<?php
/**
 * The card on the "Вход" screen where the signed-in user links an authenticator app.
 */
defined( 'ABSPATH' ) || exit;

/** With the emergency switch on, the lost app can be unlinked without a code: who set it holds wp-config.php. */
function iluhin_2fa_change_check( $user_id, $do, $code ) {
	return 'disable' === $do && iluhin_2fa_off() ? 'ok' : iluhin_2fa_check( $user_id, $code );
}

function iluhin_2fa_back( $note ) {
	wp_safe_redirect( admin_url( 'admin.php?page=ilw&two=' . $note ) );
	exit;
}

add_action( 'admin_post_iluhin_2fa', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Недостаточно прав.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'iluhin_2fa' );
	$user  = get_current_user_id();
	$setup = 'iluhin_2fa_setup_' . $user;
	$codes = 'iluhin_2fa_codes_' . $user;
	$code  = iluhin_request_text( 'code' );
	$do    = sanitize_key( iluhin_request_text( 'do' ) );
	if ( 'start' === $do && ! iluhin_2fa_state( $user ) ) {
		set_transient( $setup, iluhin_2fa_seal( iluhin_base32_encode( random_bytes( 20 ) ) ), 600 );
		iluhin_2fa_back( 'setup' );
	}
	if ( 'cancel' === $do ) {
		delete_transient( $setup );
		iluhin_2fa_back( '' );
	}
	if ( 'confirm' === $do && ! iluhin_2fa_state( $user ) ) {
		$secret = iluhin_2fa_open( (string) get_transient( $setup ) );
		$step   = iluhin_totp_step( $secret, preg_replace( '/\D/', '', $code ), time() );
		if ( ! $step ) {
			iluhin_2fa_back( '' === $secret ? 'stale' : 'bad' );
		}
		set_transient( $codes, iluhin_2fa_seal( implode( "\n", iluhin_2fa_enable( $user, $secret, $step ) ) ), 300 );
		delete_transient( $setup );
		wp_destroy_other_sessions();
		iluhin_2fa_back( 'on' );
	}
	// Changing the second factor needs the second factor: an open admin tab is not enough.
	if ( ( 'disable' === $do || 'codes' === $do ) && iluhin_2fa_state( $user ) ) {
		$result = iluhin_2fa_change_check( $user, $do, $code );
		if ( 'ok' !== $result ) {
			iluhin_2fa_back( $result );
		}
		if ( 'disable' === $do ) {
			delete_user_meta( $user, ILUHIN_2FA_META );
			iluhin_2fa_back( 'off' );
		}
		list( $plain, $hashes ) = iluhin_2fa_backup_codes();
		$was             = iluhin_2fa_state( $user );
		$state           = $was;
		$state['backup'] = $hashes;
		update_user_meta( $user, ILUHIN_2FA_META, $state, $was );
		set_transient( $codes, iluhin_2fa_seal( implode( "\n", $plain ) ), 300 );
		iluhin_2fa_back( 'codes' );
	}
	iluhin_2fa_back( '' );
} );

function iluhin_2fa_form_open() {
	printf( '<form method="post" action="%s"><input type="hidden" name="action" value="iluhin_2fa">', esc_url( admin_url( 'admin-post.php' ) ) );
	wp_nonce_field( 'iluhin_2fa' );
}

function iluhin_2fa_code_field( $label ) {
	printf( '<p class="itk-field"><label for="ilw-code">%s</label><input type="text" id="ilw-code" name="code" autocomplete="one-time-code" maxlength="20" required></p>', esc_html( $label ) );
}

function iluhin_2fa_card() {
	$user  = wp_get_current_user();
	$note  = sanitize_key( iluhin_request_text( 'two' ) );
	$notes = array(
		'on'     => array( '', 'Двухфакторный вход включён. Другие сеансы этой учётной записи завершены, прежние ключи входа удалены.' ),
		'off'    => array( '', 'Двухфакторный вход отключён.' ),
		'codes'  => array( '', 'Выпущены новые резервные коды, прежние больше не действуют.' ),
		'bad'    => array( ' itk-note--warn', 'Код не подошёл. Проверьте, что на телефоне верное время.' ),
		'locked' => array( ' itk-note--warn', 'Слишком много попыток. Подождите 15 минут.' ),
		'stale'  => array( ' itk-note--warn', 'QR-код устарел, начните привязку заново.' ),
	);
	echo '<div class="itk-cards"><section class="itk-card itk-card--wide"><h3>Двухфакторный вход</h3>';
	printf( '<p>Учётная запись <b>%s</b>. После пароля сайт спросит код из Microsoft Authenticator, Google Authenticator или другого такого приложения.</p>', esc_html( $user->user_login ) );
	if ( isset( $notes[ $note ] ) ) {
		printf( '<p class="itk-note%s" role="status">%s</p>', esc_attr( $notes[ $note ][0] ), esc_html( $notes[ $note ][1] ) );
	}
	if ( iluhin_2fa_off() ) {
		echo '<p class="itk-note itk-note--warn">Выключен для всех строкой ILUHIN_2FA_OFF в wp-config.php.</p>';
		if ( iluhin_2fa_state( $user->ID ) ) {
			echo '<p>Если телефон потерян, отвяжите приложение, уберите строку из wp-config.php и привяжите заново.</p>';
			iluhin_2fa_form_open();
			echo '<p><button type="submit" name="do" value="disable" class="itk-btn itk-btn--ghost">Отвязать приложение</button></p></form>';
		}
		echo '</section></div>';
		return;
	}
	$plain = iluhin_2fa_open( (string) get_transient( 'iluhin_2fa_codes_' . $user->ID ) );
	if ( $plain ) {
		delete_transient( 'iluhin_2fa_codes_' . $user->ID );
		printf( '<p class="itk-note itk-note--warn">Резервные коды показаны один раз. Сохраните их не на телефоне с приложением.</p><pre>%s</pre>', esc_html( $plain ) );
	}
	$state  = iluhin_2fa_state( $user->ID );
	$secret = $state ? '' : iluhin_2fa_open( (string) get_transient( 'iluhin_2fa_setup_' . $user->ID ) );
	if ( $state ) {
		printf( '<p class="itk-note">Включён. Осталось резервных кодов: %d.</p>', count( $state['backup'] ) );
		iluhin_2fa_form_open();
		iluhin_2fa_code_field( 'Код из приложения или резервный код' );
		echo '<p><button type="submit" name="do" value="codes" class="itk-btn itk-btn--ghost">Новые резервные коды</button> <button type="submit" name="do" value="disable" class="itk-btn itk-btn--ghost">Отключить</button></p></form>';
	} elseif ( $secret ) {
		$label = rawurlencode( wp_parse_url( home_url(), PHP_URL_HOST ) );
		$uri   = sprintf( 'otpauth://totp/%1$s:%2$s?secret=%3$s&issuer=%1$s', $label, rawurlencode( $user->user_login ), $secret );
		printf( '<p>1. В приложении добавьте учётную запись и отсканируйте код.</p><div data-qr="%s" style="width:220px" role="img" aria-label="QR-код для приложения"></div>', esc_attr( $uri ) );
		printf( '<p>Не сканируется? Введите ключ вручную: <code>%s</code></p><p>2. Введите шесть цифр, которые показало приложение.</p>', esc_html( trim( chunk_split( $secret, 4, ' ' ) ) ) );
		iluhin_2fa_form_open();
		iluhin_2fa_code_field( 'Код из приложения' );
		echo '<p><button type="submit" name="do" value="confirm" class="itk-btn">Подтвердить</button> <button type="submit" name="do" value="cancel" class="itk-btn itk-btn--ghost" formnovalidate>Отмена</button></p></form>';
	} else {
		iluhin_2fa_form_open();
		echo '<p><button type="submit" name="do" value="start" class="itk-btn">Привязать приложение</button></p></form>';
	}
	echo '</section></div>';
}
