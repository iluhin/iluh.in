<?php
/**
 * Contact form endpoint: validates, rate-limits and sends the request by wp_mail.
 *
 * @package   Iluhin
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
		return iluhin_text( $all[ $key ] );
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

	if ( '' === $name || '' === $contact || '' === $message ) {
		$fail( 'fill' );
	}
	if ( ! $consent ) {
		$fail( 'consent' );
	}
	if ( mb_strlen( $message ) > 5000 || mb_strlen( $name ) > 200 || mb_strlen( $contact ) > 200 ) {
		$fail( 'long' );
	}

	// One request per minute from one address.
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'iluhin_cf_' . md5( $ip );
	if ( get_transient( $key ) ) {
		$fail( 'wait', 429 );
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
		$fail( 'mail', 500 );
	}
	wp_send_json_success( array( 'message' => $say( 'sent' ) ) );
}
add_action( 'wp_ajax_iluhin_contact', 'iluhin_contact_handle' );
add_action( 'wp_ajax_nopriv_iluhin_contact', 'iluhin_contact_handle' );
