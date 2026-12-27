<?php
/**
 * ILUHIN TOOLS setup: the theme ships the plugin as bundled/iluhin-tools.zip (added when the theme ZIP
 * is built) and offers to install or switch it on. An installed plugin is never overwritten.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

const ILUHIN_PLUGIN = 'iluhin-tools/iluhin-tools.php';

add_action(
	'admin_notices',
	function () {
		if ( function_exists( 'iluhin_tools_active' ) && iluhin_tools_active() ) {
			return;
		}
		$installed = is_file( WP_PLUGIN_DIR . '/' . ILUHIN_PLUGIN );
		if ( ! current_user_can( $installed ? 'activate_plugins' : 'install_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p><b>Теме Iluhin нужен плагин ILUHIN TOOLS:</b> без него не работают разделы «Работы», «Заявки» и шорткоды.</p>';
		if ( ! $installed && ! is_file( ILUHIN_DIR . '/bundled/iluhin-tools.zip' ) ) {
			echo '<p>Загрузите архив плагина в разделе «Плагины» → «Добавить новый» → «Загрузить плагин».</p></div>';
			return;
		}
		printf(
			'<form method="post" action="%s"><input type="hidden" name="action" value="iluhin_plugin_setup">%s<p><button type="submit" class="button button-primary">%s</button></p></form></div>',
			esc_url( admin_url( 'admin-post.php' ) ),
			wp_nonce_field( 'iluhin_plugin_setup', '_wpnonce', true, false ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup
			$installed ? 'Включить плагин' : 'Установить плагин'
		);
	}
);

add_action(
	'admin_post_iluhin_plugin_setup',
	function () {
		check_admin_referer( 'iluhin_plugin_setup' );
		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_die( 'Недостаточно прав.', '', 403 );
		}
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		if ( ! is_file( WP_PLUGIN_DIR . '/' . ILUHIN_PLUGIN ) ) {
			if ( ! current_user_can( 'install_plugins' ) ) {
				wp_die( 'Недостаточно прав.', '', 403 );
			}
			// false when WordPress needs FTP details to write files
			$done = WP_Filesystem() ? unzip_file( ILUHIN_DIR . '/bundled/iluhin-tools.zip', WP_PLUGIN_DIR ) : false;
			if ( true !== $done ) {
				wp_die( 'Не удалось распаковать плагин. Загрузите его вручную: «Плагины» → «Добавить новый» → «Загрузить плагин».', '', array( 'back_link' => true ) );
			}
			wp_clean_plugins_cache();
		}
		$error = activate_plugin( ILUHIN_PLUGIN );
		if ( is_wp_error( $error ) ) {
			wp_die( esc_html( $error->get_error_message() ), '', array( 'back_link' => true ) );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=iluhin-tools' ) );
		exit;
	}
);
