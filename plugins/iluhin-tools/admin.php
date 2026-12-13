<?php
/**
 * ILUHIN TOOLS screen: required modules with a check mark, the other ones switched on and off.
 * Module settings pages (Перевод, Шорткоды) sit under the same menu.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		add_menu_page( 'ILUHIN TOOLS', 'ILUHIN TOOLS', 'manage_options', 'iluhin-tools', 'iluhin_tools_page', 'dashicons-admin-tools', 81 );
		add_submenu_page( 'iluhin-tools', 'Модули ILUHIN TOOLS', 'Модули', 'manage_options', 'iluhin-tools', 'iluhin_tools_page' );
	},
	9 // before the modules add their pages under this menu
);

add_action(
	'admin_init',
	function () {
		register_setting(
			'iluhin_tools',
			ILUHIN_TOOLS_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'iluhin_tools_sanitize',
				'default'           => array( 'seo' ),
			)
		);
	}
);

/** Only optional modules that exist; required ones are never stored. */
function iluhin_tools_sanitize( $in ) {
	$in  = is_array( $in ) ? array_map( 'sanitize_key', $in ) : array();
	$out = array();
	foreach ( iluhin_tools_modules() as $key => $module ) {
		if ( ! $module['required'] && in_array( $key, $in, true ) ) {
			$out[] = $key;
		}
	}
	return $out;
}

/** One module row: check mark or switch, title, description, link to its settings. */
function iluhin_tools_row( $key, $module ) {
	$on       = iluhin_tools_is_on( $key );
	$required = $module['required'];
	$legacy   = in_array( $key, isset( $GLOBALS['iluhin_tools_legacy'] ) ? $GLOBALS['iluhin_tools_legacy'] : array(), true );
	echo '<tr><th scope="row" class="check-column">';
	if ( $required ) {
		echo '<span class="dashicons dashicons-yes-alt" style="color:#00a32a;margin:4px 0 0 6px" title="Обязательный, всегда включён"></span>';
	} else {
		printf( '<input type="checkbox" id="itm-%1$s" name="%2$s[]" value="%1$s"%3$s>', esc_attr( $key ), esc_attr( ILUHIN_TOOLS_OPTION ), checked( $on, true, false ) );
	}
	echo '</th><td>';
	printf( '<label for="itm-%s"><strong>%s</strong></label>', esc_attr( $key ), esc_html( $module['title'] ) );
	if ( $required ) {
		echo ' <span style="color:#646970">· обязательный</span>';
	}
	printf( '<p style="margin:4px 0 0">%s</p>', esc_html( $module['desc'] ) );
	if ( $legacy ) {
		echo '<p style="margin:4px 0 0;color:#b32d2e">Пока работает старый отдельный плагин. Выключите его в разделе «Плагины», модуль подхватит все настройки.</p>';
	}
	echo '</td><td style="width:140px;vertical-align:middle">';
	if ( $on && ! empty( $module['page'] ) ) {
		printf( '<a href="%s">Настройки</a>', esc_url( admin_url( 'admin.php?page=' . $module['page'] ) ) );
	}
	echo '</td></tr>';
}

function iluhin_tools_page() {
	$modules = iluhin_tools_modules();
	echo '<div class="wrap"><h1>ILUHIN TOOLS</h1>';
	if ( ! iluhin_tools_active() ) {
		echo '<div class="notice notice-warning"><p>Плагин ILUHIN TOOLS выключен: тема загружает только обязательные модули. Включите его в разделе «Плагины», чтобы работали остальные.</p></div>';
	}
	echo '<form method="post" action="options.php">';
	settings_fields( 'iluhin_tools' );
	foreach ( array( true, false ) as $required ) {
		printf( '<h2>%s</h2><p>%s</p>', $required ? '✓ Обязательные' : 'Другие плагины', $required ? 'Нужны теме Iluhin для работы сайта. Включены всегда.' : 'Внешний вид и дополнительные возможности. Подходят для любого сайта, включаются по желанию.' );
		echo '<table class="wp-list-table widefat fixed striped"><tbody>';
		foreach ( $modules as $key => $module ) {
			if ( $module['required'] === $required ) {
				iluhin_tools_row( $key, $module );
			}
		}
		echo '</tbody></table>';
	}
	// an empty list must still reach the server, or switching everything off would not save
	printf( '<input type="hidden" name="%s[]" value="">', esc_attr( ILUHIN_TOOLS_OPTION ) );
	submit_button( 'Сохранить' );
	echo '</form></div>';
}
