<?php
/**
 * "Вход" screen: the look and behaviour of the login page. Needs nothing from the plugin core but its admin kit.
 */
defined( 'ABSPATH' ) || exit;

require __DIR__ . '/account.php';

add_action( 'admin_menu', function () {
	add_submenu_page( 'iluhin-tools', 'Страница входа', 'Вход', 'manage_options', 'ilw', 'iluhin_login_page' );
} );

add_action( 'admin_init', function () {
	register_setting( 'iluhin_login', ILUHIN_LOGIN_OPTION, array(
		'type'              => 'array',
		'sanitize_callback' => 'iluhin_login_sanitize',
	) );
} );

add_action( 'admin_enqueue_scripts', function () {
	if ( 'ilw' === ( isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the screen
		wp_enqueue_style( 'iluhin-tools-admin' );
		wp_enqueue_script( 'iluhin-tools-admin' );
		$version = iluhin_tools_module_version( __DIR__ . '/wp-login.php' );
		wp_enqueue_script( 'iluhin-login-qrcode', plugins_url( 'qrcode.js', __FILE__ ), array(), $version, true );
		wp_enqueue_script( 'iluhin-login-auth', plugins_url( 'auth.js', __FILE__ ), array( 'iluhin-login-qrcode' ), $version, true );
		wp_enqueue_script( 'iluhin-login-passkey', plugins_url( 'passkey.js', __FILE__ ), array(), $version, true );
	}
} );

/** Site languages without a WordPress language pack: locale => name. */
function iluhin_login_missing() {
	$missing = array();
	foreach ( function_exists( 'ilt_languages' ) ? array_diff( ilt_languages(), iluhin_login_languages() ) : array() as $code => $name ) {
		$missing[ ilt_locale( $code ) ] = $name;
	}
	return $missing;
}

/** Downloads the missing packs from wordpress.org. The language of the site stays as it is. */
add_action( 'admin_post_iluhin_login_packs', function () {
	if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'install_languages' ) ) {
		wp_die( 'Недостаточно прав для установки языков.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'iluhin_login_packs' );
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/translation-install.php';
	$failed = false;
	foreach ( array_keys( iluhin_login_missing() ) as $locale ) {
		$failed = ! wp_can_install_language_pack() || ! wp_download_language_pack( $locale ) || $failed;
	}
	wp_safe_redirect( admin_url( 'admin.php?page=ilw&packs=' . ( $failed ? 'failed' : 'done' ) ) );
	exit;
} );

function iluhin_login_schemes() {
	return array( 'site' => 'Как на сайте', 'auto' => 'Как в системе', 'light' => 'Светлая', 'grey' => 'Серая', 'dark' => 'Тёмная' );
}

/** Empty texts mean "use the default". An unticked switch is absent from the form. */
function iluhin_login_sanitize( $in ) {
	$in  = is_array( $in ) ? $in : array();
	$out = array();
	foreach ( iluhin_login_defaults() as $key => $default ) {
		$value = isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? (string) $in[ $key ] : '';
		if ( is_bool( $default ) ) {
			$out[ $key ] = ! empty( $value );
		} elseif ( 'scheme' === $key ) {
			$out[ $key ] = isset( iluhin_login_schemes()[ $value ] ) ? $value : $default;
		} elseif ( 'accent' === $key ) {
			$color       = sanitize_hex_color( $value );
			$out[ $key ] = $color ? $color : $default;
		} else {
			$out[ $key ] = sanitize_text_field( $value );
		}
	}
	return $out;
}

function iluhin_login_text_field( $key, $label, $placeholder ) {
	printf(
		'<p class="itk-field"><label for="ilw-%1$s">%2$s</label><input type="text" id="ilw-%1$s" name="%3$s[%1$s]" value="%4$s" placeholder="%5$s" maxlength="80"></p>',
		esc_attr( $key ),
		esc_html( $label ),
		esc_attr( ILUHIN_LOGIN_OPTION ),
		esc_attr( iluhin_login_settings()[ $key ] ),
		esc_attr( $placeholder )
	);
}

function iluhin_login_switch( $key, $label, $hint ) {
	printf(
		'<div class="itk-field"><label class="itk-switch"><input type="checkbox" name="%s[%s]" value="1"%s><span class="itk-switch__ui"></span><span>%s</span></label><small class="itk-hint">%s</small></div>',
		esc_attr( ILUHIN_LOGIN_OPTION ),
		esc_attr( $key ),
		checked( iluhin_login_settings()[ $key ], true, false ),
		esc_html( $label ),
		esc_html( $hint )
	);
}

function iluhin_login_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s    = iluhin_login_settings();
	$name = ILUHIN_LOGIN_OPTION;
	$view = sprintf( '<a class="itk-btn itk-btn--ghost" href="%s" target="_blank" rel="noopener">Посмотреть страницу</a>', esc_url( wp_login_url() ) );
	iluhin_tools_shell_open( 'wp-login', 'Страница входа', 'Внешний вид страницы входа, двухфакторный вход, ключи входа и вход по QR-коду.', $view );
	$packs = isset( $_GET['packs'] ) ? sanitize_key( $_GET['packs'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the message
	if ( 'done' === $packs ) {
		echo '<p class="itk-note" role="status">Языковые пакеты установлены.</p>';
	} elseif ( 'failed' === $packs ) {
		echo '<p class="itk-note itk-note--warn" role="alert">Не все пакеты удалось установить. Для языка может не быть перевода WordPress, или хостинг не разрешает запись файлов.</p>';
	}
	iluhin_2fa_card();
	iluhin_pk_card();
	echo '<form method="post" action="options.php" class="itk-cards itk-cards--two" data-itk-form>';
	settings_fields( 'iluhin_login' );

	echo '<section class="itk-card itk-card--wide"><h3>Оформление</h3><div class="itk-fields itk-fields--one"><div class="itk-field"><span class="itk-label" id="ilw-scheme">Тема</span><div class="itk-opts" role="radiogroup" aria-labelledby="ilw-scheme">';
	foreach ( iluhin_login_schemes() as $key => $label ) {
		printf( '<label class="itk-opt"><input type="radio" name="%s[scheme]" value="%s"%s><span>%s</span></label>', esc_attr( $name ), esc_attr( $key ), checked( $s['scheme'], $key, false ), esc_html( $label ) );
	}
	echo '</div></div>';
	iluhin_login_switch( 'picker', 'Посетитель может сменить тему', 'Шестерёнка в углу. Выбор посетителя важнее темы, заданной здесь.' );
	printf(
		'<p class="itk-field"><label for="ilw-accent">Цвет акцента</label><input type="color" id="ilw-accent" name="%s[accent]" value="%s" style="width:72px;height:42px;padding:4px"><small class="itk-hint">Кольцо, точки шагов и сканирование отпечатка. Обычный цвет: %s.</small></p></div></section>',
		esc_attr( $name ),
		esc_attr( $s['accent'] ),
		esc_html( iluhin_login_defaults()['accent'] )
	);

	echo '<section class="itk-card itk-card--wide"><h3>Тексты</h3><p>Пустое поле оставляет обычный текст. Английский показывается на всех языках, кроме русского.</p><div class="itk-fields">';
	iluhin_login_text_field( 'title_ru', 'Заголовок на русском', 'С возвращением' );
	iluhin_login_text_field( 'text_ru', 'Подпись на русском', 'Войдите в свой аккаунт' );
	iluhin_login_text_field( 'title_en', 'Заголовок на английском', 'Welcome back' );
	iluhin_login_text_field( 'text_en', 'Подпись на английском', 'Sign in to your space' );
	iluhin_login_text_field( 'brand', 'Название над отпечатком', get_bloginfo( 'name' ) );
	iluhin_login_text_field( 'copy', 'Копирайт под формой', iluhin_login_copy_default() );
	echo '</div></section>';

	echo '<section class="itk-card"><h3>Отпечаток</h3><div class="itk-fields itk-fields--one">';
	iluhin_login_switch( 'print', 'Показывать отпечаток', 'Круг с отпечатком и кольцом над приветствием.' );
	iluhin_login_switch( 'motion', 'Анимация', 'Вращение кольца и сканирование отпечатка при входе.' );
	echo '</div></section>';

	echo '<section class="itk-card"><h3>Вход</h3><div class="itk-fields itk-fields--one">';
	iluhin_login_switch( 'steps', 'Вход по шагам', 'Сначала логин, потом пароль. Если выключить, оба поля будут на одном экране.' );
	iluhin_login_switch( 'langs', 'Выбор языка', 'Кнопка языков под формой.' );
	iluhin_login_switch( 'qr', 'Вход по QR-коду', 'Подтверждается с телефона, где вы уже вошли. Появляется, когда хотя бы у одной учётной записи включён двухфакторный вход.' );
	iluhin_login_switch( 'passkey', 'Вход по отпечатку, лицу или Windows Hello', 'Кнопка на странице входа: ключ заменяет и пароль, и код. Пароль остаётся запасным путём.' );
	iluhin_login_switch( 'passkey2', 'Ключ вместо кода на втором шаге', 'После пароля можно приложить палец вместо ввода кода. Нужен включённый двухфакторный вход.' );
	$languages = implode( ', ', iluhin_login_languages() );
	if ( function_exists( 'ilt_languages' ) ) {
		printf( '<p class="itk-note">Сейчас в списке: %s. Он берётся из раздела <a href="%s">«Языки сайта»</a>.</p>', esc_html( $languages ), esc_url( admin_url( 'admin.php?page=ilt&tab=settings' ) ) );
		$missing = iluhin_login_missing();
		if ( $missing ) {
			printf( '<p class="itk-note itk-note--warn">Не показаны: %s. Для них в WordPress не установлен языковой пакет.</p>', esc_html( implode( ', ', $missing ) ) );
			if ( current_user_can( 'install_languages' ) ) {
				echo '<div><button type="submit" form="ilw-packs" class="itk-btn itk-btn--ghost">Установить языковой пакет</button></div>';
			}
		}
	} else {
		printf( '<p class="itk-note">Сейчас в списке: %s. Другие языки появятся, если включить модуль «Перевод сайта».</p>', esc_html( $languages ) );
	}
	echo '</div></section>';

	iluhin_tools_save_bar();
	echo '</form>';
	printf( '<form method="post" id="ilw-packs" action="%s"><input type="hidden" name="action" value="iluhin_login_packs">', esc_url( admin_url( 'admin-post.php' ) ) );
	wp_nonce_field( 'iluhin_login_packs' );
	echo '</form>';
	iluhin_tools_shell_close();
}
