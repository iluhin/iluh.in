<?php
/**
 * ILUHIN TOOLS module "Заявки и формы" (required): the contact form endpoint. Validates, rate-limits,
 * keeps a copy in the private "Заявки" list and sends the request by wp_mail. The theme draws the
 * forms and posts them to admin-ajax.php with action=iluhin_contact.
 *
 * Version: 1.0
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

/** Answers the visitor sees, by key. */
function iluhin_contact_messages() {
	return array(
		'stale'   => 'Страница устарела. Обновите её и отправьте ещё раз.',
		'thanks'  => 'Спасибо!',
		'fill'    => 'Заполните, пожалуйста, все поля.',
		'consent' => 'Нужно согласие на обработку данных.',
		'long'    => 'Сообщение слишком длинное.',
		'wait'    => 'Заявка уже отправлена. Повторить можно через минуту.',
		'mail'    => 'Письмо не ушло. Напишите, пожалуйста, на почту напрямую.',
		'sent'    => 'Спасибо! Заявка отправлена, отвечу в ближайшее время.',
	);
}

function iluhin_contact_handle() {
	$say  = function ( $key ) {
		$all = iluhin_contact_messages();
		return apply_filters( 'iluhin_text', $all[ $key ] ); // the translation module hooks here
	};
	$fail = function ( $key, $code = 400 ) use ( $say ) {
		wp_send_json_error( array( 'message' => $say( $key ) ), $code );
	};

	if ( ! check_ajax_referer( 'iluhin_contact', 'nonce', false ) ) {
		$fail( 'stale', 403 );
	}
	// Honeypot: real visitors never fill this hidden field.
	if ( ! empty( $_POST['website'] ) ) {
		wp_send_json_success( array( 'message' => $say( 'thanks' ) ) );
	}

	$name    = sanitize_text_field( wp_unslash( isset( $_POST['name'] ) ? $_POST['name'] : '' ) );
	$contact = sanitize_text_field( wp_unslash( isset( $_POST['contact'] ) ? $_POST['contact'] : '' ) );
	$topic   = sanitize_text_field( wp_unslash( isset( $_POST['plan'] ) ? $_POST['plan'] : '' ) );
	$message = sanitize_textarea_field( wp_unslash( isset( $_POST['message'] ) ? $_POST['message'] : '' ) );
	$consent = ! empty( $_POST['consent'] );
	$page    = esc_url_raw( wp_unslash( isset( $_POST['page'] ) ? $_POST['page'] : '' ), array( 'http', 'https' ) );
	$page    = wp_parse_url( $page, PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST ) ? $page : ''; // only this site's pages

	if ( '' === $name || '' === $contact || '' === $message ) {
		$fail( 'fill' );
	}
	if ( ! $consent ) {
		$fail( 'consent' );
	}
	if ( mb_strlen( $message ) > 5000 || mb_strlen( $name ) > 200 || mb_strlen( $contact ) > 200 || mb_strlen( $topic ) > 200 ) {
		$fail( 'long' );
	}

	// One request per minute from one address.
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'iluhin_cf_' . md5( $ip );
	if ( get_transient( $key ) ) {
		$fail( 'wait', 429 );
	}
	set_transient( $key, 1, MINUTE_IN_SECONDS );

	/** Filters where requests are mailed; the Iluhin theme passes its Contacts setting. */
	$to = apply_filters( 'iluhin_tools_lead_to', get_option( 'admin_email' ) );
	$to = is_email( $to ) ? $to : get_option( 'admin_email' );

	$subject = sprintf( 'Заявка с сайта: %s', $topic ? $topic : 'общий вопрос' );
	$body    = sprintf( "Имя: %s\nКонтакт: %s\nТема: %s\n\n%s\n\nСтраница: %s", $name, $contact, $topic ? $topic : 'Общий вопрос', $message, $page );
	$headers = array();
	if ( is_email( $contact ) ) {
		$headers[] = 'Reply-To: ' . $name . ' <' . $contact . '>';
	}

	// The copy in the admin keeps the request even when the mail server fails.
	$saved = wp_insert_post(
		array(
			'post_type'    => ILUHIN_LEAD,
			'post_status'  => 'private',
			'post_title'   => sprintf( '%s: %s', $topic ? $topic : 'Общий вопрос', $name ),
			'post_content' => $body,
			'meta_input'   => array(
				'_iluhin_lead_contact' => $contact,
				'_iluhin_lead_page'    => $page,
			),
		),
		false,
		false
	);
	$mailed = wp_mail( $to, $subject, $body, $headers );
	if ( ! $mailed && ! $saved ) {
		delete_transient( $key );
		$fail( 'mail', 500 );
	}
	wp_send_json_success( array( 'message' => $say( 'sent' ) ) );
}

const ILUHIN_LEAD = 'iluhin_lead';

/** Requests from the forms, visible only in the admin. */
add_action(
	'init',
	function () {
		register_post_type(
			ILUHIN_LEAD,
			array(
				'labels'          => array(
					'name'          => 'Заявки',
					'singular_name' => 'Заявка',
					'menu_name'     => 'Заявки',
					'all_items'     => 'Все заявки',
					'edit_item'     => 'Заявка',
					'search_items'  => 'Найти заявку',
					'not_found'     => 'Заявок пока нет',
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'menu_position'   => 5,
				'menu_icon'       => 'dashicons-email-alt2',
				'supports'        => array( 'title', 'editor' ),
				'capability_type' => 'post',
				// personal data: only administrators see the list; new ones come only from the site
				'capabilities'    => array_merge(
					array_fill_keys( array( 'edit_posts', 'edit_others_posts', 'edit_private_posts', 'edit_published_posts', 'read_private_posts', 'delete_posts', 'delete_others_posts', 'delete_private_posts', 'delete_published_posts', 'publish_posts' ), 'manage_options' ),
					array( 'create_posts' => 'do_not_allow' )
				),
				'map_meta_cap'    => true,
				'show_in_rest'    => false,
			)
		);
	}
);

add_filter(
	'manage_' . ILUHIN_LEAD . '_posts_columns',
	function ( $cols ) {
		return array_slice( $cols, 0, 2, true ) + array( 'iluhin_contact' => 'Контакт', 'iluhin_page' => 'Страница' ) + $cols;
	}
);

add_action(
	'manage_' . ILUHIN_LEAD . '_posts_custom_column',
	function ( $col, $post_id ) {
		if ( 'iluhin_contact' === $col ) {
			echo esc_html( get_post_meta( $post_id, '_iluhin_lead_contact', true ) );
		} elseif ( 'iluhin_page' === $col ) {
			$url = get_post_meta( $post_id, '_iluhin_lead_page', true );
			if ( $url ) {
				printf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( $url ), esc_html( wp_parse_url( $url, PHP_URL_PATH ) ? wp_parse_url( $url, PHP_URL_PATH ) : '/' ) );
			}
		}
	},
	10,
	2
);
add_action( 'wp_ajax_iluhin_contact', 'iluhin_contact_handle' );
add_action( 'wp_ajax_nopriv_iluhin_contact', 'iluhin_contact_handle' );

/** The answers go to the translator together with the theme texts. */
add_filter(
	'ilt_seed_strings',
	function ( $strings ) {
		return array_merge( $strings, array_values( iluhin_contact_messages() ) );
	}
);
