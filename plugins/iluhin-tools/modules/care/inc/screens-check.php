<?php
/**
 * The tab "Проверка" and its card on the overview.
 *
 * @package IluhinTools
 */

defined( 'ABSPATH' ) || exit;

/** State => colour of the mark, its text, place in the list. */
function icr_check_states() {
	return array(
		'bad'  => array( 'bad', 'Опасно', 0 ),
		'warn' => array( 'warn', 'Стоит исправить', 1 ),
		'skip' => array( '', 'Не проверено', 2 ),
		'info' => array( '', 'К сведению', 3 ),
		'ok'   => array( 'ok', 'Закрыто', 4 ),
	);
}

function icr_check_summary( $check ) {
	if ( empty( $check['time'] ) ) {
		echo '<p>Ещё не запускалась. Модуль сам попробует то, с чего начинает взломщик, и покажет, что вышло. Ничего не меняет, занимает до минуты.</p>';
		return;
	}
	$count = array_count_values( array_column( $check['rows'], 'state' ) ) + array( 'bad' => 0, 'warn' => 0, 'skip' => 0 );
	$chip  = $count['bad'] ? array( 'bad', 'Опасно: ' . $count['bad'] ) : ( $count['warn'] ? array( 'warn', 'Стоит исправить: ' . $count['warn'] ) : array( 'ok', 'Опасного не найдено' ) );
	printf( '<p><span class="itk-chip itk-chip--%s">%s</span></p><p>Проверено %s.%s</p>', esc_attr( $chip[0] ), esc_html( $chip[1] ), esc_html( icr_ago( $check['time'] ) ), $count['skip'] ? esc_html( ' Не вышло попробовать: ' . $count['skip'] . '.' ) : '' );
}

function icr_screen_check() {
	$check = (array) get_option( ICR_CHECK, array() );
	echo '<section class="itk-card"><h3>Последняя проверка</h3>';
	icr_check_summary( $check );
	icr_button( 'check', empty( $check['time'] ) ? 'Проверить сайт' : 'Проверить ещё раз' );
	echo '</section>';
	if ( ! empty( $check['rows'] ) ) {
		icr_check_rows( $check['rows'] );
	}
	icr_form( 'check', array( 'check' => 'Настройки' ) );
}

function icr_check_rows( array $rows ) {
	$states = icr_check_states();
	$tabs   = icr_tabs();
	$rows   = array_intersect_key( $rows, icr_checks() );
	uasort( $rows, function ( $a, $b ) use ( $states ) {
		return $states[ $a['state'] ][2] <=> $states[ $b['state'] ][2];
	} );
	echo '<section class="itk-card icr-list"><h3>Что вышло</h3>';
	foreach ( $rows as $id => $row ) {
		list( $title, , $advice, $tab ) = icr_checks()[ $id ];
		list( $color, $label )          = $states[ $row['state'] ];
		printf( '<div class="icr-list__row icr-try"><div class="icr-try__t"><b>%s</b><p>%s</p>', esc_html( $title ), esc_html( $row['text'] ) );
		if ( $row['list'] ) {
			$lines = '<ul class="icr-try__list"><li><code>' . implode( '</code></li><li><code>', array_map( 'esc_html', $row['list'] ) ) . '</code></li></ul>' . ( $row['more'] ? '<p class="itk-hint">И ещё ' . (int) $row['more'] . '.</p>' : '' );
			echo count( $row['list'] ) > 5 ? '<details><summary>Показать список</summary>' . $lines . '</details>' : $lines; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
		}
		if ( in_array( $row['state'], array( 'bad', 'warn', 'info' ), true ) ) {
			printf( '<p class="itk-hint">%s%s</p>', esc_html( $advice ), $tab ? sprintf( ' <a href="%s">Раздел «%s»</a>', esc_url( icr_url( $tab ) ), esc_html( $tabs[ $tab ][0] ) ) : '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside
		}
		printf( '</div><span class="itk-chip%s">%s</span></div>', $color ? ' itk-chip--' . esc_attr( $color ) : '', esc_html( $label ) );
	}
	echo '</section>';
}

icr_action( 'check', function () {
	icr_check_run();
	return array( 'check', 'Проверка закончена.' );
} );
