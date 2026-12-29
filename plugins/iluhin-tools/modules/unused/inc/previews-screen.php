<?php
/**
 * "Готовые копии" card of the settings tab: sizes found on the disk and the buttons that delete them.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

/** State => chip class, chip text. */
function iluhin_unused_size_chips() {
	return array(
		'needed' => array( 'itk-chip--warn', 'Нужен сайту' ),
		'made'   => array( 'itk-chip--ok', 'Создаётся при загрузке' ),
		'off'    => array( '', 'Запрещён' ),
		'old'    => array( '', 'Остался от старых тем и плагинов' ),
		'lost'   => array( '', 'Медиатека о них не знает' ),
	);
}

function iluhin_unused_size_row( $name, $group, $state ) {
	list( $class, $chip ) = iluhin_unused_size_chips()[ $state ];
	$title = 'lost' === $state ? 'Без записи' : $name;
	$ask   = 'needed' === $state
		? 'Размер «%s» нужен сайту: вместо копий будут загружаться большие файлы. Всё равно перенести его копии в корзину (%d)?'
		: 'Перенести в корзину копии размера «%s» (%d)?';
	printf(
		'<tr><td class="iuf-name"><b>%s</b> <span class="itk-chip %s">%s</span><small>%s</small></td><td data-label="Можно удалить">%d</td><td data-label="Останется">%s</td><td class="iuf-size" data-label="Размер">%s</td><td class="iuf-act">',
		esc_html( $title ),
		esc_attr( $class ),
		esc_html( $chip ),
		esc_html( implode( ', ', array_slice( $group['dims'], 0, 3 ) ) . ( count( $group['dims'] ) > 3 ? ' и другие' : '' ) ),
		(int) $group['count'],
		$group['used'] ? (int) $group['used'] : '<span class="iuf-none">—</span>',
		esc_html( size_format( $group['size'], 1 ) )
	);
	if ( $group['count'] ) {
		printf(
			'<button type="submit" form="iuf-sizes" class="itk-btn itk-btn--ghost iuf-bad" name="size" value="%s" aria-label="%s" data-iuf-confirm="%s">Удалить</button>',
			esc_attr( $name ),
			esc_attr( 'Удалить копии размера ' . $title ),
			esc_attr( sprintf( $ask, $title, $group['count'] ) )
		);
	}
	echo '</td></tr>';
}

/** The card sits inside the settings form, so its buttons belong to the form with the id iuf-sizes. */
function iluhin_unused_sizes_card( $result ) {
	$groups = $result['groups'] ?? null;
	echo '<section class="itk-card itk-card--wide iuf-copies"><h3>Готовые копии</h3><p>Уменьшенные копии, которые уже лежат в папке загрузок. Удалённые попадают в корзину. Копии, адрес которых стоит в записях или настройках, и копии моложе часа останутся.</p><p>Поиск не видит таблицы других плагинов и стили, которые плагины сохраняют в папке загрузок. После удаления очистите кэш страниц, если он есть, и просмотрите сайт.</p>';
	echo '<div class="iuf-bulk">';
	printf( '<button type="submit" form="iuf-sizes" class="itk-btn itk-btn--ghost" name="do" value="scan">%s</button>', null === $groups ? 'Найти копии' : 'Искать копии заново' );
	if ( $groups ) {
		$extra = array_intersect_key( $groups, array_flip( iluhin_unused_extra_sizes( array_keys( $groups ) ) ) );
		$count = array_sum( array_column( $extra, 'count' ) );
		if ( $count ) {
			printf(
				'<button type="submit" form="iuf-sizes" class="itk-btn itk-btn--ghost iuf-bad" name="do" value="sizes_all" data-iuf-confirm="%s">Удалить лишние · %d</button><small>%s. Размеры «Нужен сайту» и «Создаётся при загрузке» не удаляются.</small>',
				esc_attr( sprintf( 'Перенести в корзину все лишние копии (%d)?', $count ) ),
				(int) $count,
				esc_html( size_format( array_sum( array_column( $extra, 'size' ) ), 1 ) )
			);
		}
	}
	echo '</div>';
	if ( $groups ) {
		echo '<table class="iuf-table iuf-sizes"><thead><tr><th>Размер</th><th>Можно удалить</th><th>Останется</th><th class="iuf-size">Объём</th><th><span class="screen-reader-text">Действие</span></th></tr></thead><tbody>';
		$needed = iluhin_unused_needed_sizes();
		foreach ( $groups as $name => $group ) {
			iluhin_unused_size_row( (string) $name, $group, iluhin_unused_size_state( (string) $name, $needed ) );
		}
		echo '</tbody></table>';
	} elseif ( null !== $groups ) {
		echo '<p class="itk-empty">Уменьшенных копий нет.</p>';
	}
	echo '</section>';
}
