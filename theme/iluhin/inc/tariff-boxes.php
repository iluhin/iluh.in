<?php
/**
 * Boxes of a tariff page in "Редактировать страницу": which plan the page shows with that plan's
 * name, price and items (stored in the theme settings, the same as "Мой сайт" → "Тарифы"), and
 * the page's own lead text, screenshots and client projects (post meta _iluhin_tariff).
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'add_meta_boxes_page',
	function ( $post ) {
		if ( 'tariff' !== iluhin_page_kind( $post ) ) {
			return;
		}
		if ( current_user_can( 'manage_options' ) ) {
			add_meta_box( 'iluhin-tariff-plan', 'Тариф: название, цена, что входит', 'iluhin_tariff_plan_box', 'page', 'normal', 'high' );
		}
		add_meta_box( 'iluhin-tariff-page', 'Шапка и примеры', 'iluhin_tariff_page_box', 'page', 'normal', 'high' );
	}
);

/** Opens a card of fields, as on the settings screen. */
function iluhin_tariff_card( $title ) {
	echo '<details class="ilu-block" open><summary><span>' . esc_html( $title ) . '</span><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></summary><div class="ilu-grid">';
}

/** The plan box: plan choice, then the chosen plan's fields. */
function iluhin_tariff_plan_box( $post ) {
	$plans = array_values( (array) iluhin_get( 'prices', 'plans' ) );
	$at    = iluhin_page_plan( $post->ID );
	$opts  = array( '-1' => 'Не выбран' );
	foreach ( $plans as $i => $p ) {
		$opts[ (string) $i ] = '' !== (string) $p['name'] ? $p['name'] : sprintf( 'Тариф %d', $i + 1 );
	}
	echo '<div class="ilu ilu--box">';
	printf(
		'<p class="ilu-box__note">Название, цена и пункты общие с <a href="%s">«Мой сайт» → «Тарифы»</a>: правка здесь меняет тариф и на главной. Сохраняются вместе со страницей.</p>',
		esc_url( admin_url( 'admin.php?page=' . ILUHIN_PAGE . '#prices' ) )
	);
	iluhin_tariff_card( 'Тариф страницы' );
	iluhin_admin_field(
		'iluhin_tariff[plan]',
		array(
			'type'    => 'select',
			'label'   => 'Какой тариф показывает страница',
			'options' => $opts,
			'help'    => 'Кнопка «Подробнее» у этого тарифа на главной ведёт сюда. Выбрали другой: сохраните страницу, и ниже появятся его поля.',
		),
		(string) $at,
		'tariff-plan'
	);
	echo '</div></details>';
	if ( $at >= 0 ) {
		$fields = iluhin_schema()['prices']['fields']['plans']['fields'];
		printf( '<input type="hidden" name="iluhin_tariff[was]" value="%d">', (int) $at );
		iluhin_tariff_card( sprintf( 'Тариф «%s»', $plans[ $at ]['name'] ) );
		foreach ( array( 'name', 'price', 'features', 'featured' ) as $key ) {
			$value = isset( $plans[ $at ][ $key ] ) ? $plans[ $at ][ $key ] : ( 'featured' === $key ? false : '' );
			iluhin_admin_field( "iluhin_tariff[row][$key]", $fields[ $key ], $value, "tariff-$key" );
		}
		echo '</div></details>';
	}
	echo '</div>';
}

/** The page box: lead text and screenshots. */
function iluhin_tariff_page_box( $post ) {
	wp_nonce_field( 'iluhin_tariff', 'iluhin_tariff_nonce' );
	$meta = iluhin_tariff_meta( $post->ID );
	echo '<div class="ilu ilu--box">';
	iluhin_tariff_card( 'Шапка и примеры' );
	foreach ( iluhin_tariff_fields() as $key => $field ) {
		iluhin_admin_field( "iluhin_tariff[page][$key]", $field, $meta[ $key ], "tariff-page-$key" );
	}
	echo '</div></details>';
	iluhin_tariff_card( 'Работы' );
	iluhin_dev_picker( 'iluhin_tariff[page][works]', $meta['works'] );
	echo '</div></details>';
	echo '<p class="ilu-box__note">Ниже на странице сами собираются блоки «Что входит», «Работы», «Отзывы» и «Все тарифы». Текст из редактора страницы идёт в блок «Подробно».</p>';
	echo '</div>';
}

add_action(
	'save_post_page',
	function ( $post_id ) {
		if ( ! isset( $_POST['iluhin_tariff_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['iluhin_tariff_nonce'] ), 'iluhin_tariff' ) ) {
			return;
		}
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_page', $post_id ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned by iluhin_tariff_clean and iluhin_sanitize_settings
		$in = isset( $_POST['iluhin_tariff'] ) && is_array( $_POST['iluhin_tariff'] ) ? wp_unslash( $_POST['iluhin_tariff'] ) : array();
		update_post_meta( $post_id, '_iluhin_tariff', iluhin_tariff_clean( isset( $in['page'] ) ? $in['page'] : array() ) );
		if ( ! isset( $in['plan'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings                    = iluhin_settings(); // stored over defaults, as in inc/page-boxes.php
		$settings['prices']['plans'] = iluhin_tariff_relink(
			$settings['prices']['plans'],
			$in,
			wp_make_link_relative( get_permalink( $post_id ) ),
			static fn( $plan ) => (int) url_to_postid( iluhin_url( $plan['page'] ) ) === (int) $post_id
		);
		update_option( ILUHIN_OPTION, iluhin_sanitize_settings( $settings ) );
	}
);
