<?php
/**
 * Contact form endpoint: validates, rate-limits and sends the request by wp_mail.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

function iluhin_contact_handle() {
	$fail = function ( $msg, $code = 400 ) {
		wp_send_json_error( array( 'message' => $msg ), $code );
	};

	if ( ! check_ajax_referer( 'iluhin_contact', 'nonce', false ) ) {
		$fail( 'Страница устарела. Обновите её и отправьте ещё раз.', 403 );
	}
	// Honeypot: real visitors never fill this hidden field.
	if ( ! empty( $_POST['website'] ) ) {
		wp_send_json_success( array( 'message' => 'Спасибо!' ) );
	}

	$name    = sanitize_text_field( wp_unslash( isset( $_POST['name'] ) ? $_POST['name'] : '' ) );
	$contact = sanitize_text_field( wp_unslash( isset( $_POST['contact'] ) ? $_POST['contact'] : '' ) );
	$topic   = sanitize_text_field( wp_unslash( isset( $_POST['plan'] ) ? $_POST['plan'] : '' ) );
	$message = sanitize_textarea_field( wp_unslash( isset( $_POST['message'] ) ? $_POST['message'] : '' ) );
	$consent = ! empty( $_POST['consent'] );

	if ( '' === $name || '' === $contact || '' === $message ) {
		$fail( 'Заполните, пожалуйста, все поля.' );
	}
	if ( ! $consent ) {
		$fail( 'Нужно согласие на обработку данных.' );
	}
	if ( mb_strlen( $message ) > 5000 || mb_strlen( $name ) > 200 || mb_strlen( $contact ) > 200 ) {
		$fail( 'Сообщение слишком длинное.' );
	}

	// One request per minute from one address.
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'iluhin_cf_' . md5( $ip );
	if ( get_transient( $key ) ) {
		$fail( 'Заявка уже отправлена. Повторить можно через минуту.', 429 );
	}
	set_transient( $key, 1, MINUTE_IN_SECONDS );

	$to = iluhin_get( 'contact', 'form_to' );
	$to = is_email( $to ) ? $to : get_option( 'admin_email' );

	$subject = sprintf( 'Заявка с сайта: %s', $topic ? $topic : 'общий вопрос' );
	$body    = sprintf( "Имя: %s\nКонтакт: %s\nТема: %s\n\n%s\n\n%s", $name, $contact, $topic ? $topic : 'Общий вопрос', $message, home_url( '/' ) );
	$headers = array();
	if ( is_email( $contact ) ) {
		$headers[] = 'Reply-To: ' . $name . ' <' . $contact . '>';
	}

	if ( ! wp_mail( $to, $subject, $body, $headers ) ) {
		delete_transient( $key );
		$fail( 'Письмо не ушло. Напишите, пожалуйста, на почту напрямую.', 500 );
	}
	wp_send_json_success( array( 'message' => 'Спасибо! Заявка отправлена, отвечу в ближайшее время.' ) );
}
add_action( 'wp_ajax_iluhin_contact', 'iluhin_contact_handle' );
add_action( 'wp_ajax_nopriv_iluhin_contact', 'iluhin_contact_handle' );
