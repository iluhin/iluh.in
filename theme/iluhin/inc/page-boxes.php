<?php
/**
 * The theme settings a special page shows, editable right in "Редактировать страницу":
 * the Резюме, Услуги and Тарифы pages get boxes with the same fields and the same stored values as
 * "Мой сайт". Saving the page saves those fields into the one theme option.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings fields a special page is built from: section => field keys ('*' for all).
 *
 * @return array<string, array<string, string[]|string>> Page kind => its sections.
 */
function iluhin_page_box_fields() {
	return array(
		'resume'   => array(
			'resume'   => '*',
			'hero'     => array( 'first_name', 'last_name', 'role' ),
			'about'    => array( 'lead', 'facts', 'birth', 'freelance', 'freelance_on', 'freelance_off' ),
			'path'     => array( 'work_title', 'roles', 'edu_title', 'education', 'skills', 'cv_pdf' ),
			'contact'  => array( 'email', 'phone', 'telegram' ),
			'services' => array( 'stats' ),
		),
		'services' => array(
			'services' => array( 'card_title', 'page_lead', 'page_photo', 'card_image', 'stats', 'items' ),
		),
		'tariffs'  => array(
			'prices' => array( 'card_title', 'page_lead', 'page_photo', 'page_view', 'plans', 'button', 'note' ),
		),
		'tariff'   => array(), // its own boxes, inc/tariff-boxes.php
	);
}

/** Box titles where the section's own name would mislead on that page. */
function iluhin_page_box_title( $kind, $sec ) {
	$titles = array(
		'resume' => array(
			'resume'   => 'Фото и контакты резюме',
			'hero'     => 'Имя и роль',
			'contact'  => 'Почта, телефон, Telegram',
			'services' => 'Цифры в шапке',
		),
	);
	if ( isset( $titles[ $kind ][ $sec ] ) ) {
		return $titles[ $kind ][ $sec ];
	}
	$schema = iluhin_schema();
	return $schema[ $sec ]['title'];
}

/** Which special page this is: by its chosen template, else by its address. '' for any other page. */
function iluhin_page_kind( $post ) {
	if ( ! $post || 'page' !== $post->post_type ) {
		return '';
	}
	$tpl = get_page_template_slug( $post );
	if ( preg_match( '/^page-(resume|services|tariffs|tariff)\.php$/', $tpl, $m ) ) {
		return $m[1];
	}
	if ( '' !== $tpl && 'default' !== $tpl ) {
		return '';
	}
	if ( in_array( $post->post_name, array( 'resume', 'services', 'tariffs' ), true ) ) {
		return $post->post_name;
	}
	return iluhin_page_plan( $post->ID ) >= 0 ? 'tariff' : ''; // old plan pages, routed to the tariff template
}

/** Fields of one section a page shows, in schema order. */
function iluhin_page_box_section( $sec, $keys ) {
	$schema = iluhin_schema();
	$fields = $schema[ $sec ]['fields'];
	return '*' === $keys ? $fields : array_intersect_key( $fields, array_flip( $keys ) );
}

add_action(
	'add_meta_boxes_page',
	function ( $post ) {
		$kind = iluhin_page_kind( $post );
		if ( ! $kind || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$first = true;
		foreach ( iluhin_page_box_fields()[ $kind ] as $sec => $keys ) {
			add_meta_box(
				'iluhin-sec-' . $sec,
				iluhin_page_box_title( $kind, $sec ),
				'iluhin_page_box',
				'page',
				'normal',
				'high',
				array(
					'sec'   => $sec,
					'keys'  => $keys,
					'first' => $first,
				)
			);
			$first = false;
		}
	}
);

/** One box: the section's cards, as on the settings screen. */
function iluhin_page_box( $post, $box ) {
	$sec    = $box['args']['sec'];
	$fields = iluhin_page_box_section( $sec, $box['args']['keys'] );
	$values = iluhin_settings();
	echo '<div class="ilu ilu--box">';
	// marks the section as shown: a list emptied in the box posts nothing else
	printf( '<input type="hidden" name="%s" value="1">', esc_attr( ILUHIN_OPTION . "[$sec][__shown]" ) );
	if ( $box['args']['first'] ) {
		wp_nonce_field( 'iluhin_page_box', 'iluhin_page_box_nonce' );
		echo file_get_contents( ILUHIN_DIR . '/assets/icons.svg' ); // phpcs:ignore -- the theme's own sprite, for icon fields
		printf(
			'<p class="ilu-box__note">Эти поля общие с <a href="%s">«Мой сайт»</a>: правка здесь меняет их и там. Сохраняются вместе со страницей.</p>',
			esc_url( admin_url( 'admin.php?page=' . ILUHIN_PAGE ) )
		);
	}
	foreach ( iluhin_admin_blocks( $sec, $fields ) as $title => $keys ) {
		echo '<details class="ilu-block" open><summary><span>' . esc_html( $title ) . '</span><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></summary><div class="ilu-grid">';
		foreach ( $keys as $key ) {
			$field = $fields[ $key ];
			if ( 'repeater' === $field['type'] ) {
				$field['label'] = ''; // the card title already names the list
			}
			iluhin_admin_field( ILUHIN_OPTION . "[$sec][$key]", $field, $values[ $sec ][ $key ], "$sec-$key" );
		}
		echo '</div></details>';
	}
	echo '</div>';
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! iluhin_page_kind( get_post() ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'iluhin-admin', ILUHIN_URI . '/assets/css/admin.css', array(), iluhin_ver( '/assets/css/admin.css' ) );
		wp_enqueue_script( 'iluhin-admin', ILUHIN_URI . '/assets/js/admin.js', array(), iluhin_ver( '/assets/js/admin.js' ), true );
		wp_add_inline_style( 'iluhin-admin', '.ilu{--acc:' . iluhin_accent() . '}' );
	}
);

/**
 * Settings sections posted with the page merged over the stored option: only the fields the page
 * showed change, everything else is kept as saved.
 */
function iluhin_page_box_merge( $saved, $posted, $kind ) {
	$saved = is_array( $saved ) ? $saved : array();
	foreach ( iluhin_page_box_fields()[ $kind ] as $sec => $keys ) {
		if ( empty( $posted[ $sec ]['__shown'] ) || ! is_array( $posted[ $sec ] ) ) {
			continue;
		}
		$fields = iluhin_page_box_section( $sec, $keys );
		$own    = array_intersect_key( $posted[ $sec ], $fields );
		foreach ( $fields as $key => $field ) {
			if ( 'repeater' === $field['type'] && ! isset( $own[ $key ] ) ) {
				$own[ $key ] = array(); // every row was deleted
			}
		}
		$saved[ $sec ] = array_merge( isset( $saved[ $sec ] ) ? (array) $saved[ $sec ] : array(), $own );
	}
	return $saved;
}

add_action(
	'save_post_page',
	function ( $post_id, $post ) {
		if ( ! isset( $_POST['iluhin_page_box_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['iluhin_page_box_nonce'] ), 'iluhin_page_box' ) ) {
			return;
		}
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$kind = iluhin_page_kind( $post );
		if ( ! $kind || empty( $_POST[ ILUHIN_OPTION ] ) || ! is_array( $_POST[ ILUHIN_OPTION ] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- iluhin_sanitize_settings runs over the whole option
		// stored values over defaults: a section never saved must keep its defaults, not turn empty
		$merged = iluhin_page_box_merge( iluhin_settings(), wp_unslash( $_POST[ ILUHIN_OPTION ] ), $kind );
		update_option( ILUHIN_OPTION, iluhin_sanitize_settings( $merged ) );
	},
	10,
	2
);
