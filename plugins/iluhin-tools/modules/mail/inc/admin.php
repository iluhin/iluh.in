<?php
/**
 * "Почта" screen: SMTP server, mailbox login, sender, a test letter and the last sending error.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'iluhin-tools', 'Отправка почты', 'Почта', 'manage_options', 'ilm', 'iluhin_mail_page' );
	}
);

add_action(
	'admin_init',
	function () {
		register_setting(
			'iluhin_mail',
			ILUHIN_MAIL_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'iluhin_mail_sanitize',
			)
		);
	}
);

add_action(
	'admin_enqueue_scripts',
	function () {
		if ( 'ilm' !== ( isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the screen
			return;
		}
		wp_enqueue_style( 'iluhin-mail-admin', plugins_url( 'assets/admin.css', __DIR__ ), array( 'iluhin-tools-admin' ), ILUHIN_TOOLS_VERSION );
		wp_enqueue_script( 'iluhin-mail-admin', plugins_url( 'assets/admin.js', __DIR__ ), array(), ILUHIN_TOOLS_VERSION, true );
		wp_localize_script(
			'iluhin-mail-admin',
			'ILM',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'iluhin_mail' ),
			)
		);
	}
);

/** Encryption => the port it normally uses. */
function iluhin_mail_secure_choices() {
	return array(
		'ssl'  => array( 'SSL', 465 ),
		'tls'  => array( 'TLS', 587 ),
		'none' => array( 'Без шифрования', 25 ),
	);
}

/** An empty password field keeps the saved password; the checkbox removes it. */
function iluhin_mail_sanitize( $in ) {
	$in   = is_array( $in ) ? $in : array();
	$old  = iluhin_mail_settings();
	$port = isset( $in['port'] ) ? absint( $in['port'] ) : 0;
	$pass = isset( $in['pass'] ) ? str_replace( array( "\r", "\n" ), '', (string) $in['pass'] ) : ''; // any character may be in a password: no text sanitizing
	if ( ! empty( $in['forget'] ) ) {
		$pass = '';
	} else {
		$pass = '' !== $pass ? iluhin_mail_seal( $pass ) : $old['pass'];
	}
	$secure = isset( $in['secure'] ) && isset( iluhin_mail_secure_choices()[ $in['secure'] ] ) ? $in['secure'] : $old['secure'];
	return array(
		'host'      => isset( $in['host'] ) ? preg_replace( '/[^a-z0-9.\-]/', '', strtolower( trim( $in['host'] ) ) ) : $old['host'],
		'port'      => $port >= 1 && $port <= 65535 ? $port : iluhin_mail_secure_choices()[ $secure ][1],
		'secure'    => $secure,
		'user'      => isset( $in['user'] ) ? trim( sanitize_text_field( $in['user'] ) ) : $old['user'],
		'pass'      => $pass,
		'from'      => isset( $in['from'] ) ? sanitize_email( $in['from'] ) : $old['from'],
		'from_name' => isset( $in['from_name'] ) ? sanitize_text_field( $in['from_name'] ) : $old['from_name'],
	);
}

/** One labelled text field. */
function iluhin_mail_field( $key, $label, $value, $attrs = '', $hint = '' ) {
	printf(
		'<p class="itk-field"><label for="ilm-%1$s">%2$s</label><input id="ilm-%1$s" name="%3$s[%1$s]" value="%4$s" %5$s>%6$s</p>',
		esc_attr( $key ),
		esc_html( $label ),
		esc_attr( ILUHIN_MAIL_OPTION ),
		esc_attr( $value ),
		$attrs, // phpcs:ignore WordPress.Security.EscapeOutput -- fixed attributes from this file
		'' !== $hint ? '<small class="itk-hint">' . esc_html( $hint ) . '</small>' : ''
	);
}

function iluhin_mail_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s    = iluhin_mail_settings();
	$n    = ILUHIN_MAIL_OPTION;
	$chip = iluhin_mail_ready() ? '<span class="itk-chip itk-chip--ok">SMTP включён</span>' : '<span class="itk-chip itk-chip--warn">SMTP не настроен</span>';
	iluhin_tools_shell_open( 'mail', 'Отправка почты', 'Все письма сайта — заявки из форм, восстановление пароля, уведомления — уходят через почтовый ящик хостинга. Так они не попадают в спам.', $chip );

	$error = get_option( ILUHIN_MAIL_ERROR );
	if ( is_array( $error ) && ! empty( $error['message'] ) ) {
		printf( '<p class="itk-note itk-note--warn">Последняя ошибка отправки (%s): %s</p>', esc_html( wp_date( 'j F, H:i', (int) $error['time'] ) ), esc_html( $error['message'] ) );
	}
	if ( ! iluhin_mail_ready() ) {
		echo '<p class="itk-note">Пока сервер не задан, письма уходят через функцию mail() хостинга, и почтовые службы часто их отклоняют. Заполните поля ниже и нажмите «Сохранить».</p>';
	}

	echo '<form method="post" action="options.php" class="itk-cards itk-cards--two" data-itk-form>';
	settings_fields( 'iluhin_mail' );

	echo '<section class="itk-card itk-card--wide"><h3>Сервер</h3><p>Адрес SMTP и порт есть в панели хостинга, в разделе почты.</p><div class="itk-fields">';
	iluhin_mail_field( 'host', 'Сервер SMTP', $s['host'], 'type="text" placeholder="mail.example.ru" spellcheck="false" autocomplete="off"' );
	echo '<div class="itk-field"><span class="itk-label" id="ilm-secure">Шифрование</span><div class="itk-opts" role="radiogroup" aria-labelledby="ilm-secure">';
	foreach ( iluhin_mail_secure_choices() as $key => $choice ) {
		printf( '<label class="itk-opt"><input type="radio" name="%s[secure]" value="%s" data-port="%d"%s><span>%s</span></label>', esc_attr( $n ), esc_attr( $key ), (int) $choice[1], checked( $s['secure'], $key, false ), esc_html( $choice[0] ) );
	}
	echo '</div></div>';
	iluhin_mail_field( 'port', 'Порт', $s['port'], 'type="number" min="1" max="65535"', 'SSL — обычно 465, TLS — 587.' );
	echo '</div></section>';

	echo '<section class="itk-card"><h3>Вход в ящик</h3><div class="itk-fields itk-fields--one">';
	iluhin_mail_field( 'user', 'Логин', $s['user'], 'type="text" placeholder="site@example.ru" spellcheck="false" autocomplete="off"', 'Обычно это полный адрес ящика.' );
	if ( iluhin_mail_pass_in_config() ) {
		echo '<p class="itk-field"><span class="itk-label">Пароль</span><span class="itk-chip itk-chip--ok">Задан в wp-config.php (ILUHIN_SMTP_PASS)</span></p>';
	} else {
		$has = '' !== $s['pass'];
		printf(
			'<p class="itk-field"><label for="ilm-pass">Пароль %s</label><input id="ilm-pass" type="password" name="%s[pass]" autocomplete="new-password" placeholder="%s"><small class="itk-hint">Хранится в базе сайта в зашифрованном виде и обратно на страницу не выводится.</small></p>',
			$has ? '<span class="itk-chip itk-chip--ok">сохранён</span>' : '',
			esc_attr( $n ),
			$has ? 'Введите, только чтобы сменить' : 'Пароль от ящика'
		);
		if ( $has ) {
			printf( '<label class="itk-check"><input type="checkbox" name="%s[forget]" value="1"> Удалить сохранённый пароль</label>', esc_attr( $n ) );
		}
	}
	echo '</div></section>';

	echo '<section class="itk-card"><h3>Отправитель</h3><div class="itk-fields itk-fields--one">';
	iluhin_mail_field( 'from', 'Адрес отправителя', $s['from'], 'type="email" placeholder="Как логин" spellcheck="false"', 'Почта хостинга принимает письма только от ящика, под которым вход. Пусто — как логин.' );
	iluhin_mail_field( 'from_name', 'Имя отправителя', $s['from_name'], 'type="text" placeholder="' . esc_attr( get_bloginfo( 'name' ) ) . '"', 'Пусто — название сайта.' );
	echo '</div></section>';

	iluhin_tools_save_bar();
	echo '</form>';

	echo '<section class="itk-card"><h3>Проверка</h3><p>Отправит короткое письмо с текущими сохранёнными настройками.</p><div class="ilm-test">';
	printf( '<input type="email" id="ilm-to" value="%s" aria-label="Куда отправить" spellcheck="false">', esc_attr( get_option( 'admin_email' ) ) );
	echo '<button type="button" class="itk-btn itk-btn--ghost" id="ilm-send">Отправить тестовое письмо</button></div><p class="ilm-result" id="ilm-result" aria-live="polite"></p></section>';
	iluhin_tools_shell_close();
}

add_action(
	'wp_ajax_iluhin_mail_test',
	function () {
		if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'iluhin_mail', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => 'Нет доступа.' ), 403 );
		}
		$to = isset( $_POST['to'] ) ? sanitize_email( wp_unslash( $_POST['to'] ) ) : '';
		if ( ! is_email( $to ) ) {
			wp_send_json_error( array( 'message' => 'Укажите адрес почты.' ), 400 );
		}
		$why   = '';
		$catch = function ( $error ) use ( &$why ) {
			$why = wp_strip_all_tags( $error->get_error_message() );
		};
		add_action( 'wp_mail_failed', $catch );
		$via = iluhin_mail_ready() ? 'через SMTP ' . iluhin_mail_settings()['host'] : 'через mail() хостинга';
		$ok  = wp_mail( $to, 'Проверка почты сайта ' . wp_parse_url( home_url(), PHP_URL_HOST ), "Это проверочное письмо: почта сайта работает.\nОтправлено " . $via . '.' );
		remove_action( 'wp_mail_failed', $catch );
		if ( ! $ok ) {
			wp_send_json_error( array( 'message' => 'Не отправлено: ' . ( '' !== $why ? $why : 'неизвестная ошибка.' ) ), 500 );
		}
		delete_option( ILUHIN_MAIL_ERROR );
		wp_send_json_success( array( 'message' => sprintf( 'Отправлено %s на %s. Если письма нет во «Входящих», загляните в «Спам».', $via, $to ) ) );
	}
);
