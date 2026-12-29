<?php
/**
 * "Неиспользуемые файлы" screen: the search, its three lists and the buttons that move files to the trash.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

const ILUHIN_UNUSED_PAGE = 100;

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
			$version = iluhin_tools_module_version( dirname( __DIR__ ) . '/unused.php' );
			wp_enqueue_style( 'iluhin-unused-admin', plugins_url( 'assets/admin.css', __DIR__ ), array( 'iluhin-tools-admin' ), $version );
			wp_enqueue_script( 'iluhin-unused-admin', plugins_url( 'assets/admin.js', __DIR__ ), array(), $version, true );
		}
	}
);

/** The lists: key => tab label, explanation, title of the "place" column. */
function iluhin_unused_tabs() {
	return array(
		'unused'  => array( 'Не используются', 'Файлы из медиатеки, на которые на сайте ничего не ссылается. Перед удалением проверьте, что адрес файла не разослан в письмах и не стоит на других сайтах.', 'Прикреплён к' ),
		'loose'   => array( 'Не прикреплены, но нужны', 'Файлы не прикреплены к записи, но сайт их показывает или упоминает. Удалять их нельзя.', 'Где найден' ),
		'orphans' => array( 'Нет в медиатеке', 'Файлы лежат в папке загрузок, но медиатека о них не знает. Если указано место, файл используется, и удалить его отсюда нельзя. Собственные таблицы других плагинов поиск не читает.', 'Где найден' ),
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
	$names = array( 'option' => 'Настройка', 'term' => 'Рубрика или метка', 'user' => 'Профиль', 'comment' => 'Комментарий', 'theme' => 'Файл темы', 'server' => 'Правила сервера' );
	return esc_html( trim( $names[ $kind ] . ' ' . $src ) );
}

/** Page of a list from the address, never past its end. */
function iluhin_unused_paged( $list ) {
	return min( max( 1, absint( $_GET['paged'] ?? 1 ) ), max( 1, (int) ceil( count( $list ) / ILUHIN_UNUSED_PAGE ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the page
}

/** Opens the form around a list; its buttons say what to do. */
function iluhin_unused_form_open( $tab, $page, $id = 'iuf-list' ) {
	printf( '<form method="post" action="%s" class="iuf-form" id="%s">', esc_url( admin_url( 'admin-post.php' ) ), esc_attr( $id ) );
	wp_nonce_field( 'iluhin_unused' );
	printf( '<input type="hidden" name="action" value="iluhin_unused"><input type="hidden" name="tab" value="%s"><input type="hidden" name="paged" value="%d">', esc_attr( $tab ), (int) $page );
}

function iluhin_unused_pages( $list, $page, $tab ) {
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

/** The last cell: a delete button, unless the file is in use. */
function iluhin_unused_button( $row, $tab, $title ) {
	if ( 'unused' === $tab || ( 'orphans' === $tab && '' === $row['where'] ) ) {
		return sprintf( '<button type="submit" class="itk-btn itk-btn--ghost iuf-bad" name="item" value="%s" aria-label="%s">Удалить</button>', esc_attr( iluhin_unused_key( $row ) ), esc_attr( 'Удалить в корзину ' . $title ) );
	}
	return '';
}

function iluhin_unused_row( $row, $column, $tab ) {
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
	printf( '</td><td data-label="%s">%s</td><td class="iuf-size" data-label="Размер">%s</td><td class="iuf-act">%s</td></tr>', esc_attr( $column ), iluhin_unused_where( $row['where'] ), esc_html( size_format( $row['size'], 1 ) ), iluhin_unused_button( $row, $tab, $title ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in iluhin_unused_where() and iluhin_unused_button()
}

function iluhin_unused_table( $list, $column, $tab ) {
	$page = iluhin_unused_paged( $list );
	iluhin_unused_form_open( $tab, $page );
	$bulk = 'orphans' === $tab ? count( array_filter( $list, 'iluhin_unused_in_bulk' ) ) : 0;
	if ( $bulk ) {
		printf( '<div class="iuf-bulk"><button type="submit" class="itk-btn itk-btn--ghost iuf-bad" name="do" value="all" data-iuf-confirm="%s">Удалить все · %d</button><small>Останутся файлы, которые используются, правила сервера .htaccess и всё, что появилось за последний час.</small></div>', esc_attr( sprintf( 'Перенести в корзину все неиспользуемые файлы из списка (%d)?', $bulk ) ), (int) $bulk );
	}
	echo '<section class="itk-card iuf-card"><table class="iuf-table"><thead><tr><th><span class="screen-reader-text">Картинка</span></th><th>Файл</th><th>' . esc_html( $column ) . '</th><th class="iuf-size">Размер</th><th><span class="screen-reader-text">Действие</span></th></tr></thead><tbody>';
	foreach ( array_slice( $list, ( $page - 1 ) * ILUHIN_UNUSED_PAGE, ILUHIN_UNUSED_PAGE ) as $row ) {
		iluhin_unused_row( $row, $column, $tab );
	}
	echo '</tbody></table></section></form>';
	iluhin_unused_pages( $list, $page, $tab );
}

/** Result of the last button, shown once. */
function iluhin_unused_note() {
	$name = 'iluhin_unused_note_' . get_current_user_id();
	$note = get_transient( $name );
	if ( is_array( $note ) ) {
		delete_transient( $name );
		printf( '<p class="itk-note%s" role="status">%s</p>', $note[0] ? '' : ' itk-note--warn', esc_html( $note[1] ) );
	}
}

function iluhin_unused_list_tab( $result, $tab ) {
	$info = iluhin_unused_tabs()[ $tab ];
	$list = $result['lists'][ $tab ];
	printf( '<p class="itk-note">%s Всего: <b>%s</b>.</p>', esc_html( $info[1] ), esc_html( size_format( array_sum( array_column( $list, 'size' ) ), 1 ) ) );
	if ( 'orphans' === $tab && $result['skipped'] ) {
		printf( '<p class="itk-note">Не проверялись служебные папки плагинов: %s.</p>', esc_html( implode( ', ', $result['skipped'] ) ) );
	}
	if ( $list ) {
		iluhin_unused_table( $list, $info[2], $tab );
	} else {
		echo '<p class="itk-empty">Таких файлов нет.</p>';
	}
}

function iluhin_unused_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$result = iluhin_unused_result();
	$ready  = isset( $result['lists'] );
	$tab    = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'unused'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the tab
	$tab    = in_array( $tab, array( 'trash', 'settings' ), true ) || isset( iluhin_unused_tabs()[ $tab ] ) ? $tab : 'unused';
	iluhin_tools_shell_open( 'unused', 'Неиспользуемые файлы', 'Находит лишнее в папке загрузок и убирает его в корзину.' );

	printf( '<form method="post" action="%s" class="itk-card iuf-run">', esc_url( admin_url( 'admin-post.php' ) ) );
	wp_nonce_field( 'iluhin_unused' );
	printf(
		'<input type="hidden" name="action" value="iluhin_unused"><p>%s</p><button type="submit" class="itk-btn" name="do" value="scan">%s</button></form>',
		$ready ? 'Последний поиск: ' . esc_html( wp_date( 'j F, H:i', $result['time'] ) ) . '. Список хранится сутки.' : 'Поиск проверит записи, поля, настройки, рубрики, профили, комментарии и файлы темы.',
		$ready ? 'Искать заново' : 'Найти файлы'
	);
	iluhin_unused_note();

	$links = array();
	foreach ( $ready ? iluhin_unused_tabs() : array() as $key => $info ) {
		$links[ $key ] = array( $info[0] . ' · ' . count( $result['lists'][ $key ] ), admin_url( 'admin.php?page=iuf&tab=' . $key ) );
	}
	$links['trash'] = array( 'Корзина · ' . count( iluhin_unused_trash_keys() ), admin_url( 'admin.php?page=iuf&tab=trash' ) );
	$links['settings'] = array( 'Настройки', admin_url( 'admin.php?page=iuf&tab=settings' ) );
	echo '<div>' . iluhin_tools_seg( $links, $tab, 'Списки файлов' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped there
	if ( 'trash' === $tab ) {
		iluhin_unused_trash_tab();
	} elseif ( 'settings' === $tab ) {
		iluhin_unused_settings_tab( $result );
	} elseif ( $ready ) {
		iluhin_unused_list_tab( $result, $tab );
	}
	iluhin_tools_shell_close();
}
