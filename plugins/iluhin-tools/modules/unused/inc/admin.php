<?php
/**
 * "Неиспользуемые файлы" screen: starts the search and shows its three lists. Nothing is deleted here.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

const ILUHIN_UNUSED_RESULT = 'iluhin_unused';
const ILUHIN_UNUSED_PAGE   = 100;

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'iluhin-tools', 'Неиспользуемые файлы', 'Файлы', 'manage_options', 'iuf', 'iluhin_unused_page' );
	}
);

add_action(
	'admin_enqueue_scripts',
	function () {
		if ( 'iuf' === ( isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the screen
			wp_enqueue_style( 'iluhin-unused-admin', plugins_url( 'assets/admin.css', __DIR__ ), array( 'iluhin-tools-admin' ), iluhin_tools_module_version( dirname( __DIR__ ) . '/unused.php' ) );
		}
	}
);

add_action(
	'admin_post_iluhin_unused',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Нет доступа.', '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'iluhin_unused' );
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 300 );
		}
		try {
			$result = iluhin_unused_scan();
		} catch ( Exception $e ) {
			$result = array( 'error' => $e->getMessage() );
		}
		// encoded: the database refuses text with a file name that is not UTF-8
		$saved = set_transient( ILUHIN_UNUSED_RESULT, base64_encode( serialize( $result ) ), DAY_IN_SECONDS ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- see above
		wp_safe_redirect( admin_url( 'admin.php?page=iuf' . ( $saved ? '' : '&failed=1' ) ) );
		exit;
	}
);

/** The last result: time, lists and skipped folders, or an error; empty when there is none. */
function iluhin_unused_result() {
	$data = unserialize( (string) base64_decode( (string) get_transient( ILUHIN_UNUSED_RESULT ) ), array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- written by the search above
	return is_array( $data ) ? $data : array();
}

/** The lists: key => tab label, explanation, title of the "place" column. */
function iluhin_unused_tabs() {
	return array(
		'unused'  => array( 'Не используются', 'Файлы из медиатеки, на которые на сайте ничего не ссылается. Перед удалением проверьте, что адрес файла не разослан в письмах и не стоит на других сайтах.', 'Прикреплён к' ),
		'loose'   => array( 'Не прикреплены, но нужны', 'Файлы не прикреплены к записи, но сайт их показывает или упоминает. Удалять их нельзя.', 'Где найден' ),
		'orphans' => array( 'Нет в медиатеке', 'Файлы лежат в папке загрузок, но медиатека о них не знает. Если указано место, файл используется.', 'Где найден' ),
	);
}

/** Ready HTML for a place such as "post:12" or "option:name". */
function iluhin_unused_where( $where ) {
	if ( '' === $where ) {
		return '<span class="iuf-none">—</span>';
	}
	list( $kind, $src ) = explode( ':', $where, 2 );
	if ( 'post' === $kind ) {
		$title = get_the_title( (int) $src );
		$title = '' === $title ? 'Запись ' . $src : $title;
		$link  = get_edit_post_link( (int) $src );
		return $link ? sprintf( '<a href="%s">%s</a>', esc_url( $link ), esc_html( $title ) ) : esc_html( $title );
	}
	$names = array( 'option' => 'Настройка', 'term' => 'Рубрика или метка', 'user' => 'Профиль', 'comment' => 'Комментарий' );
	return esc_html( $names[ $kind ] . ' ' . $src );
}

function iluhin_unused_row( $row, $column ) {
	$up    = wp_get_upload_dir();
	$path  = wp_check_invalid_utf8( $row['path'], true ); // for showing only
	$id    = $row['id'] ?? 0;
	$post  = $id ? get_post( $id ) : null;
	$gone  = ( $id && ! $post ) || ( '' !== $row['path'] && ! is_file( $up['basedir'] . '/' . $row['path'] ) );
	$title = $post && '' !== $post->post_title ? $post->post_title : wp_basename( $path );
	$link  = $post ? get_edit_post_link( $id ) : '';
	echo '<tr><td class="iuf-pic">' . ( $post ? wp_get_attachment_image( $id, 'thumbnail', true, array( 'alt' => '', 'loading' => 'lazy' ) ) : '<span class="dashicons dashicons-media-default" aria-hidden="true"></span>' ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built by WordPress
	echo '<td class="iuf-name">' . ( $link ? sprintf( '<a class="itk-link" href="%s">%s</a>', esc_url( $link ), esc_html( $title ) ) : '<b>' . esc_html( $title ) . '</b>' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside
	if ( $gone ) {
		echo ' <span class="itk-chip itk-chip--warn">Файла нет на диске</span><small>' . esc_html( $path ) . '</small>';
	} elseif ( preg_match( '/\.(?:php\d?|pht|phtml|shtml|phar|cgi|pl|py|sh)(?:\.|$)/i', $row['path'] ) ) {
		// no link: opening it would run it on the server
		echo ' <span class="itk-chip itk-chip--bad">Скрипт</span><small>' . esc_html( $path ) . '</small>';
	} elseif ( ! preg_match( '/\.(?:jpe?g|png|gif|webp|avif|mp4|webm|mp3|pdf|zip)$/i', $row['path'] ) ) {
		// no link either: an html or svg file could run its code on this site
		echo '<small>' . esc_html( $path ) . '</small>';
	} else {
		$url = $up['baseurl'] . '/' . implode( '/', array_map( 'rawurlencode', explode( '/', $row['path'] ) ) );
		printf( '<small><a href="%s" target="_blank" rel="noopener">%s</a></small>', esc_url( $url ), esc_html( $path ) );
	}
	printf( '</td><td data-label="%s">%s</td><td class="iuf-size" data-label="Размер">%s</td></tr>', esc_attr( $column ), iluhin_unused_where( $row['where'] ), esc_html( size_format( $row['size'], 1 ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in iluhin_unused_where()
}

function iluhin_unused_table( $list, $column, $tab ) {
	$page = max( 1, absint( $_GET['paged'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the page
	echo '<section class="itk-card iuf-card"><table class="iuf-table"><thead><tr><th><span class="screen-reader-text">Картинка</span></th><th>Файл</th><th>' . esc_html( $column ) . '</th><th class="iuf-size">Размер</th></tr></thead><tbody>';
	foreach ( array_slice( $list, ( $page - 1 ) * ILUHIN_UNUSED_PAGE, ILUHIN_UNUSED_PAGE ) as $row ) {
		iluhin_unused_row( $row, $column );
	}
	echo '</tbody></table></section>';
	$links = paginate_links(
		array(
			'base'    => admin_url( 'admin.php?page=iuf&tab=' . $tab . '&paged=%#%' ),
			'format'  => '',
			'current' => $page,
			'total'   => (int) ceil( count( $list ) / ILUHIN_UNUSED_PAGE ),
		)
	);
	if ( $links ) {
		echo '<nav class="iuf-pages" aria-label="Страницы списка">' . $links . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built by WordPress
	}
}

function iluhin_unused_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$result = iluhin_unused_result();
	$ready  = isset( $result['lists'] );
	$tabs   = iluhin_unused_tabs();
	$tab    = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'unused'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the tab
	$tab    = isset( $tabs[ $tab ] ) ? $tab : 'unused';
	iluhin_tools_shell_open( 'unused', 'Неиспользуемые файлы', 'Показывает лишнее в папке загрузок. Сам ничего не удаляет.' );

	printf( '<form method="post" action="%s" class="itk-card iuf-run">', esc_url( admin_url( 'admin-post.php' ) ) );
	wp_nonce_field( 'iluhin_unused' );
	printf(
		'<input type="hidden" name="action" value="iluhin_unused"><p>%s</p><button type="submit" class="itk-btn">%s</button></form>',
		$ready ? 'Последний поиск: ' . esc_html( wp_date( 'j F, H:i', $result['time'] ) ) . '. Список хранится сутки.' : 'Поиск проверит записи, поля, настройки, рубрики, профили и комментарии.',
		$ready ? 'Искать заново' : 'Найти файлы'
	);
	if ( isset( $_GET['failed'] ) || isset( $result['error'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only shows a message
		printf( '<p class="itk-note itk-note--warn">Поиск не завершён, список не составлен. %s</p>', esc_html( $result['error'] ?? 'Результат не сохранился в базе.' ) );
	}
	if ( $ready ) {
		$links = array();
		foreach ( $tabs as $key => $info ) {
			$links[ $key ] = array( $info[0] . ' · ' . count( $result['lists'][ $key ] ), admin_url( 'admin.php?page=iuf&tab=' . $key ) );
		}
		echo '<div>' . iluhin_tools_seg( $links, $tab, 'Списки файлов' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped there
		$list = $result['lists'][ $tab ];
		printf( '<p class="itk-note">%s Всего: <b>%s</b>.</p>', esc_html( $tabs[ $tab ][1] ), esc_html( size_format( array_sum( array_column( $list, 'size' ) ), 1 ) ) );
		if ( 'orphans' === $tab && $result['skipped'] ) {
			printf( '<p class="itk-note">Не проверялись служебные папки плагинов: %s.</p>', esc_html( implode( ', ', $result['skipped'] ) ) );
		}
		if ( $list ) {
			iluhin_unused_table( $list, $tabs[ $tab ][2], $tab );
		} else {
			echo '<p class="itk-empty">Таких файлов нет.</p>';
		}
	}
	iluhin_tools_shell_close();
}
