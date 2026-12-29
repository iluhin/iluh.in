<?php
/**
 * "Настройки" tab: when the trash is emptied and which smaller copies of pictures are not made.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_init',
	function () {
		register_setting(
			'iluhin_unused',
			ILUHIN_UNUSED_DAYS,
			array(
				'type'              => 'integer',
				'sanitize_callback' => function ( $in ) {
					return isset( iluhin_unused_day_choices()[ absint( $in ) ] ) ? absint( $in ) : 30;
				},
				'default'           => 30,
			)
		);
		register_setting(
			'iluhin_unused',
			ILUHIN_UNUSED_SIZES,
			array(
				'type'              => 'array',
				'sanitize_callback' => function ( $in ) {
					return array_values( array_intersect( array_map( 'strval', array_keys( iluhin_unused_all_sizes() ) ), (array) $in ) );
				},
				'default'           => array(),
			)
		);
	}
);

function iluhin_unused_day_choices() {
	return array( 7 => '7 дней', 14 => '14 дней', 30 => '30 дней', 60 => '60 дней', 90 => '90 дней', 0 => 'Не очищать' );
}

function iluhin_unused_settings_tab( $result ) {
	iluhin_unused_form_open( 'settings', 1, 'iuf-sizes' ); // for the buttons of the "Готовые копии" card
	echo '</form>';
	echo '<form method="post" action="options.php" class="itk-cards itk-cards--two" data-itk-form>';
	settings_fields( 'iluhin_unused' );
	printf( '<section class="itk-card"><h3>Корзина</h3><p>Файлы старше этого срока удаляются навсегда, проверка раз в сутки.</p><p class="itk-field"><label for="iuf-days">Хранить в корзине</label><select id="iuf-days" name="%s">', esc_attr( ILUHIN_UNUSED_DAYS ) );
	foreach ( iluhin_unused_day_choices() as $days => $label ) {
		printf( '<option value="%d"%s>%s</option>', (int) $days, selected( iluhin_unused_days(), $days, false ), esc_html( $label ) );
	}
	echo '</select></p></section>';

	echo '<section class="itk-card"><h3>Не создавать уменьшенные копии</h3><p>При загрузке картинки WordPress делает копии вроде photo-1536x795.jpg. Отметьте размеры, которые не нужны.</p>';
	// an empty list must still reach the server
	printf( '<input type="hidden" name="%s[]" value="">', esc_attr( ILUHIN_UNUSED_SIZES ) );
	$needed = iluhin_unused_needed_sizes();
	$off    = (array) get_option( ILUHIN_UNUSED_SIZES, array() );
	foreach ( iluhin_unused_all_sizes() as $name => $size ) {
		printf(
			'<label class="itk-check"><input type="checkbox" name="%s[]" value="%s"%s> %s, до %s × %s%s</label>',
			esc_attr( ILUHIN_UNUSED_SIZES ),
			esc_attr( $name ),
			checked( in_array( (string) $name, $off, true ), true, false ),
			esc_html( $name ),
			$size['width'] ? (int) $size['width'] : '∞',
			$size['height'] ? (int) $size['height'] : '∞',
			in_array( (string) $name, $needed, true ) ? ' <span class="itk-chip itk-chip--warn">Нужен сайту</span>' : ''
		);
	}
	echo '<p class="itk-hint">Действует на новые загрузки, готовые копии удаляются ниже. Вместо запрещённого размера сайт покажет больший файл или оригинал, и страница может открываться дольше.</p></section>';
	iluhin_unused_sizes_card( $result );
	iluhin_tools_save_bar();
	echo '</form>';
}
