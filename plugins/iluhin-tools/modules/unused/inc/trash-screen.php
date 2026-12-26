<?php
/**
 * "Корзина" tab: what was deleted, when it goes for good, how to bring it back.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

function iluhin_unused_trash_row( $key, $entry ) {
	$path  = wp_check_invalid_utf8( $entry['path'], true );
	$title = '' !== $entry['title'] ? $entry['title'] : wp_basename( $path );
	$days  = iluhin_unused_days();
	$until = $days ? wp_date( 'j F', $entry['time'] + $days * DAY_IN_SECONDS ) : 'не удалится само';
	printf(
		'<tr><td class="iuf-pic"><span class="dashicons dashicons-%s" aria-hidden="true"></span></td><td class="iuf-name"><b>%s</b><small>%s</small></td><td data-label="Удалится навсегда">%s</td><td class="iuf-size" data-label="Размер">%s</td><td class="iuf-act"><button type="submit" class="itk-btn itk-btn--ghost" name="restore" value="%s" aria-label="%s">Вернуть</button></td></tr>',
		$entry['id'] ? 'format-image' : 'media-default',
		esc_html( $title ),
		esc_html( $path ),
		esc_html( $until ),
		esc_html( size_format( $entry['size'], 1 ) ),
		esc_attr( $key ),
		esc_attr( 'Вернуть ' . $title )
	);
}

function iluhin_unused_trash_tab() {
	$list = iluhin_unused_trash_list();
	printf( '<p class="itk-note">Файлы из корзины сайт не показывает, но место на диске они занимают, пока корзина не очищена. Всего: <b>%s</b>.</p>', esc_html( size_format( array_sum( array_column( $list, 'size' ) ), 1 ) ) );
	if ( ! $list ) {
		echo '<p class="itk-empty">Корзина пуста.</p>';
		return;
	}
	$page = iluhin_unused_paged( $list );
	iluhin_unused_form_open( 'trash', $page );
	echo '<div class="iuf-bulk"><button type="submit" class="itk-btn itk-btn--ghost" name="do" value="restore_all" data-iuf-confirm="Вернуть все файлы из корзины на место?">Вернуть всё</button>';
	printf( '<button type="submit" class="itk-btn itk-btn--ghost iuf-bad" name="do" value="empty" data-iuf-confirm="%s">Очистить корзину</button></div>', esc_attr( sprintf( 'Удалить навсегда всё из корзины (%d)? Вернуть файлы будет нельзя.', count( $list ) ) ) );
	echo '<section class="itk-card iuf-card"><table class="iuf-table"><thead><tr><th><span class="screen-reader-text">Вид</span></th><th>Файл</th><th>Удалится навсегда</th><th class="iuf-size">Размер</th><th><span class="screen-reader-text">Действие</span></th></tr></thead><tbody>';
	foreach ( array_slice( $list, ( $page - 1 ) * ILUHIN_UNUSED_PAGE, ILUHIN_UNUSED_PAGE, true ) as $key => $entry ) {
		iluhin_unused_trash_row( $key, $entry );
	}
	echo '</tbody></table></section></form>';
	iluhin_unused_pages( $list, $page, 'trash' );
}
