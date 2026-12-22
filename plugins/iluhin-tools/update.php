<?php
/**
 * Updates one module from a ZIP, leaving the plugin and the other modules as they are.
 * The archive holds one folder named like the module, e.g. translate/translate.php.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

function iluhin_tools_can_update() {
	return current_user_can( 'update_plugins' ) && wp_is_file_mod_allowed( 'iluhin_tools_module' );
}

function iluhin_tools_update_form() {
	if ( ! iluhin_tools_can_update() ) {
		return;
	}
	echo '<section class="itk-sec"><h3 class="itk-sec__t">Обновить модуль</h3><p class="itk-sec__d">Заменяется только один модуль из архива. Остальные модули и версия плагина не меняются.</p>';
	printf( '<form class="itk-card itk-update" method="post" enctype="multipart/form-data" action="%s">', esc_url( admin_url( 'admin-post.php' ) ) );
	wp_nonce_field( 'iluhin_tools_module' );
	echo '<input type="hidden" name="action" value="iluhin_tools_module"><label class="itk-drop"><span class="dashicons dashicons-media-archive" aria-hidden="true"></span><span class="itk-drop__text"><b data-itk-file>Выберите архив модуля</b><small data-itk-file-hint>или перетащите его сюда. Подходит файл .zip</small></span><input type="file" name="module" accept=".zip" required aria-label="Архив модуля"></label><button type="submit" class="itk-btn">Обновить модуль</button></form></section>';
}

/** Result of the last update, shown once. */
function iluhin_tools_update_note() {
	$name = 'iluhin_tools_note_' . get_current_user_id();
	$note = get_transient( $name );
	if ( is_array( $note ) ) {
		delete_transient( $name );
		printf( '<p class="itk-note%s">%s</p>', $note[0] ? '' : ' itk-note--warn', esc_html( $note[1] ) );
	}
}

add_action(
	'admin_post_iluhin_tools_module',
	function () {
		check_admin_referer( 'iluhin_tools_module' );
		if ( ! iluhin_tools_can_update() ) {
			wp_die( 'Нет доступа.' );
		}
		$file = isset( $_FILES['module'] ) ? $_FILES['module'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only the temporary path is used
		if ( UPLOAD_ERR_OK !== ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			$result = new WP_Error( 'upload', 'Архив не загрузился. Возможно, он больше допустимого размера.' );
		} else {
			$result = iluhin_tools_install_module( $file['tmp_name'] );
		}
		set_transient( 'iluhin_tools_note_' . get_current_user_id(), array( ! is_wp_error( $result ), is_wp_error( $result ) ? $result->get_error_message() : $result ), 300 );
		wp_safe_redirect( admin_url( 'admin.php?page=iluhin-tools' ) );
		exit;
	}
);

/** Unpacks, checks and swaps the module folder. Returns a message or WP_Error; on error the old module stays. */
function iluhin_tools_install_module( $zip ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	if ( 'direct' !== get_filesystem_method() || ! WP_Filesystem() ) {
		return new WP_Error( 'fs', 'Хостинг не даёт плагину заменять файлы. Обновите плагин целиком в разделе «Плагины».' );
	}
	global $wp_filesystem;
	$tmp  = WP_CONTENT_DIR . '/upgrade/iluhin-module-' . wp_generate_password( 10, false );
	$done = unzip_file( $zip, $tmp );
	if ( ! is_wp_error( $done ) ) {
		$done = iluhin_tools_swap_module( $tmp );
	}
	if ( ! is_wp_error( $done ) || 'lost' !== $done->get_error_code() ) {
		$wp_filesystem->delete( $tmp, true );
	}
	return $done;
}

function iluhin_tools_swap_module( $tmp ) {
	$found   = array_values( array_diff( scandir( $tmp ), array( '.', '..', '__MACOSX' ) ) );
	$modules = iluhin_tools_modules();
	$key     = 1 === count( $found ) ? $found[0] : '';
	if ( ! isset( $modules[ $key ] ) ) {
		return new WP_Error( 'zip', 'Это не архив модуля ILUHIN TOOLS. Плагин целиком обновляется в разделе «Плагины».' );
	}
	$version = iluhin_tools_module_version( $tmp . '/' . $modules[ $key ]['file'] );
	if ( '' === $version ) {
		return new WP_Error( 'zip', 'В архиве нет главного файла модуля или его версии.' );
	}
	// A broken file would take the whole site down, so every script must at least parse.
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $tmp, FilesystemIterator::SKIP_DOTS ) ) as $script ) {
		if ( 'php' === strtolower( $script->getExtension() ) ) {
			try {
				token_get_all( file_get_contents( $script->getPathname() ), TOKEN_PARSE );
			} catch ( ParseError $e ) {
				return new WP_Error( 'php', 'В архиве повреждён файл ' . $script->getFilename() . '. Модуль не обновлён.' );
			}
		}
	}
	$dir = ILUHIN_TOOLS_DIR . '/modules/' . $key;
	$was = iluhin_tools_module_version( ILUHIN_TOOLS_DIR . '/modules/' . $modules[ $key ]['file'] );
	$old = $tmp . '/previous';
	if ( is_wp_error( move_dir( $dir, $old ) ) ) {
		return new WP_Error( 'fs', 'Не удалось заменить файлы модуля. Проверьте права на папку плагина.' );
	}
	if ( is_wp_error( move_dir( $tmp . '/' . $key, $dir, true ) ) ) {
		$back = move_dir( $old, $dir, true );
		return is_wp_error( $back )
			? new WP_Error( 'lost', 'Не удалось записать новую версию. Прежняя сохранена в папке ' . $old . '.' )
			: new WP_Error( 'fs', 'Не удалось записать новую версию. Возвращена прежняя.' );
	}
	return sprintf( 'Модуль «%s» обновлён. Версия %s → %s.', $modules[ $key ]['title'], $was ? $was : 'без номера', $version );
}
