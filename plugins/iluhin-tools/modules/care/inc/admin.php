<?php
/**
 * The admin side: the tabs, saving, actions. The shell and the controls are the kit of ILUHIN TOOLS.
 *
 * @package IluhinTools
 */

defined( 'ABSPATH' ) || exit;

/** Tab => label, title, lead, drawing function. */
function icr_tabs() {
	return array(
		'overview'  => array( 'Обзор', 'Защита и SEO', 'Что включено сейчас и что ещё можно включить.', 'icr_screen_overview' ),
		'check'     => array( 'Проверка', 'Проверка на прочность', 'Модуль сам пробует то, с чего начинает взломщик. Только смотрит, ничего не ломает.', 'icr_screen_check' ),
		'login'     => array( 'Вход', 'Вход на сайт', 'Кто и как может войти в админку.', 'icr_screen_login' ),
		'access'    => array( 'Доступ', 'Служебные входы', 'Закрывает то, чем обычный сайт не пользуется, а взломщики пользуются.', 'icr_screen_access' ),
		'files'     => array( 'Файлы', 'Проверка файлов', 'Ищет чужие и изменённые файлы. Ничего не удаляет.', 'icr_screen_files' ),
		'log'       => array( 'Журнал', 'Журнал входов', 'Входы, ошибки, запросы нового пароля и новые администраторы за последние 90 дней.', 'icr_screen_log' ),
		'seo'       => array( 'Поиск', 'Сайт в поиске', 'Что поисковики видят и показывают в результатах.', 'icr_screen_seo' ),
		'redirects' => array( 'Редиректы', 'Редиректы', 'Ведут посетителей и поисковики со старых адресов на новые.', 'icr_screen_redirects' ),
		'lost'      => array( '404', 'Ненайденные страницы', 'Адреса, по которым приходили и ничего не нашли.', 'icr_screen_lost' ),
	);
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'iluhin-tools', 'Защита и SEO', 'Защита и SEO', 'manage_options', 'icr', 'icr_page' );
} );

add_action( 'admin_init', function () {
	register_setting( 'icr', ICR_OPTION, array( 'type' => 'array', 'sanitize_callback' => 'icr_sanitize' ) );
} );

add_action( 'admin_enqueue_scripts', function () {
	if ( 'icr' === ( isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the screen
		wp_enqueue_style( 'icr-admin', plugins_url( 'assets/admin.css', __DIR__ ), array( 'iluhin-tools-admin' ), ICR_MODULE );
		wp_enqueue_script( 'icr-admin', plugins_url( 'assets/admin.js', __DIR__ ), array( 'iluhin-tools-admin' ), ICR_MODULE, true );
	}
} );

function icr_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$tabs  = icr_tabs();
	$tab   = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the screen
	$tab   = isset( $tabs[ $tab ] ) ? $tab : 'overview';
	$scan  = get_option( ICR_SCAN, array() );
	$links = array();
	foreach ( $tabs as $key => $item ) {
		$links[ $key ] = array( $item[0] . ( 'files' === $key && ! empty( $scan['total'] ) ? ' (' . (int) $scan['total'] . ')' : '' ), icr_url( $key ) );
	}
	iluhin_tools_shell_open( 'care', $tabs[ $tab ][1], $tabs[ $tab ][2], iluhin_tools_seg( $links, $tab, 'Разделы защиты и SEO' ) );
	icr_notes();
	call_user_func( $tabs[ $tab ][3] );
	iluhin_tools_shell_close();
}

/** What the owner must know on every screen. */
function icr_notes() {
	settings_errors( ICR_OPTION );
	$note = get_transient( 'icr_note_' . get_current_user_id() );
	if ( is_string( $note ) ) {
		delete_transient( 'icr_note_' . get_current_user_id() );
		printf( '<p class="itk-note" role="status">%s</p>', esc_html( $note ) );
	}
	if ( icr_off() ) {
		echo '<p class="itk-note itk-note--warn">Весь модуль остановлен строкой ILUHIN_CARE_OFF в wp-config.php. Уберите её, чтобы настройки заработали.</p>';
	}
	if ( class_exists( 'Clearfy_Plugin', false ) ) {
		printf( '<p class="itk-note itk-note--warn">Включён Clearfy Pro: через его менеджер редиректов посторонний может менять переадресации сайта, а защита входа двух плагинов мешает друг другу. <a href="%s">Выключите Clearfy Pro</a>. Если он прятал страницу входа, сначала включите свой адрес в разделе «Вход».</p>', esc_url( admin_url( 'plugins.php' ) ) );
	}
}

/** One entry for every button: checks the right to press it, does the work ($work returns tab, text, address parameters), comes back. */
function icr_action( $name, $work ) {
	add_action( 'admin_post_icr_' . $name, function () use ( $name, $work ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Нет доступа.', '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'icr_' . $name );
		list( $tab, $note, $args ) = $work() + array( 2 => array() );
		set_transient( 'icr_note_' . get_current_user_id(), $note, 300 );
		wp_safe_redirect( icr_url( $tab, $args ) );
		exit;
	} );
}

icr_action( 'recommended', function () {
	$group = isset( $_POST['group'] ) && 'seo' === $_POST['group'] ? 'seo' : 'care'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in icr_action()
	$on    = array_fill_keys( array_keys( array_filter( icr_column( icr_switches( $group ), 'rec' ) ) ), true );
	$note  = 'seo' === $group ? 'Рекомендуемое для поиска включено.' : 'Рекомендуемая защита включена.';
	if ( isset( $on['login_limit'] ) && icr_ip_shared() && ! icr_get( 'login_limit' ) ) {
		unset( $on['login_limit'] );
		$note .= ' Кроме ограничения попыток: хостинг не показывает сайту адреса посетителей, и пауза остановила бы всех сразу.';
	}
	update_option( ICR_OPTION, $on + icr_settings() );
	return array( 'overview', $note . ( 'care' === $group && icr_uploads_fails() ? ' Папку загрузок сервер защитить не дал, подробности в разделе «Файлы».' : '' ) );
} );

icr_action( 'scan', function () {
	$scan = icr_scan_run();
	return array( 'files', $scan['first'] ? 'Первая проверка закончена. Плагины и темы запомнены такими, какие они сейчас.' : 'Проверка закончена.' );
} );

icr_action( 'accept', function () {
	$ids = isset( $_POST['ids'] ) && is_array( $_POST['ids'] ) ? array_map( 'sanitize_key', $_POST['ids'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in icr_action()
	return array( 'files', 'Запомнено: ' . icr_accept( $ids ) . '.' );
} );

icr_action( 'probe', function () {
	icr_uploads_apply( icr_on( 'uploads' ) );
	return array( 'files', 'Папка загрузок проверена заново.' );
} );

icr_action( 'unpause', function () {
	global $wpdb;
	$ip = isset( $_POST['ip'] ) ? sanitize_text_field( wp_unslash( $_POST['ip'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in icr_action()
	$wpdb->delete( icr_table(), array( 'ip' => $ip, 'type' => 'fail' ) );
	return array( 'log', "Пауза для $ip снята." );
} );

/** A button with its own small form. */
function icr_button( $action, $label, $class = 'itk-btn', $fields = '' ) {
	printf( '<form method="post" action="%s" class="icr-do">%s<input type="hidden" name="action" value="icr_%s">', esc_url( admin_url( 'admin-post.php' ) ), $fields, esc_attr( $action ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped by the caller
	wp_nonce_field( 'icr_' . $action );
	printf( '<button class="%s">%s</button></form>', esc_attr( $class ), esc_html( $label ) );
}
