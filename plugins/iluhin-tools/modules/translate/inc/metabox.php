<?php
/**
 * "Translation" box in the post editor: see and correct the AI translation by hand.
 * A field changed here is never overwritten by the AI again until "Translate again" is ticked.
 *
 * @package   IluhinTranslate
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'add_meta_boxes',
	function ( $post_type ) {
		if ( ilt_targets() && in_array( $post_type, ilt_post_types(), true ) ) {
			add_meta_box( 'ilt-box', 'Перевод', 'ilt_metabox', $post_type, 'normal', 'default' );
		}
	}
);

function ilt_state_label( $state ) {
	$labels = array(
		'none'     => 'Ещё не переведено',
		'queued'   => 'Переводится…',
		'error'    => 'Ошибка перевода',
		'outdated' => 'Русский текст изменился, перевод устарел',
		'ok'       => 'Переведено',
	);
	return isset( $labels[ $state ] ) ? $labels[ $state ] : $state;
}

function ilt_metabox( $post ) {
	wp_nonce_field( 'ilt_box', 'ilt_box_nonce' );
	echo '<div class="ilt-box">';
	foreach ( ilt_targets() as $lang => $name ) {
		$tr    = ilt_get_tr( $post->ID, $lang );
		$state = ilt_post_state( $post->ID, $lang );
		printf( '<h4 class="ilt-box__lang">%s <span class="ilt-badge ilt-badge--%s">%s</span></h4>', esc_html( $name ), esc_attr( $state ), esc_html( ilt_state_label( $state ) ) );
		if ( 'error' === $state && $tr['error'] ) {
			// Raw service messages may name the account; authors see only that it failed.
			printf( '<p class="ilt-box__error">%s</p>', esc_html( current_user_can( 'manage_options' ) ? $tr['error'] : 'Подробности видит администратор на странице «Перевод».' ) );
		}
		$fields = array(
			'title'   => array( 'Заголовок', 1 ),
			'excerpt' => array( 'Анонс', 3 ),
			'content' => array( 'Текст (HTML)', 12 ),
		);
		foreach ( $fields as $field => $meta ) {
			$name_attr = sprintf( 'ilt[%s][%s]', $lang, $field );
			$edited    = ! empty( $tr['edited'][ $field ] ) ? ' <em>поправлено вручную</em>' : '';
			printf( '<p><label><strong>%s</strong>%s<br>', esc_html( $meta[0] ), wp_kses_post( $edited ) );
			if ( 1 === $meta[1] ) {
				printf( '<input type="text" class="widefat" name="%s" value="%s">', esc_attr( $name_attr ), esc_attr( $tr[ $field ] ) );
			} else {
				printf( '<textarea class="widefat ilt-code" rows="%d" name="%s">%s</textarea>', (int) $meta[1], esc_attr( $name_attr ), esc_textarea( $tr[ $field ] ) );
			}
			// What the box showed: a field counts as edited only if the person changed it here.
			printf( '<input type="hidden" name="ilt_was[%s][%s]" value="%s"></label></p>', esc_attr( $lang ), esc_attr( $field ), esc_attr( md5( $tr[ $field ] ) ) );
		}
		if ( current_user_can( 'manage_options' ) && 'publish' === $post->post_status && function_exists( 'ilt_local_status' ) ) {
			list( $status, $label ) = ilt_local_status( $post, $lang );
			$url = ilt_admin_url( 'plan', array( 'material' => $post->ID, 'kind' => $post->post_type, 'target' => $lang, 'view' => $status ) );
			if ( in_array( $status, array( 'missing', 'changed' ), true ) ) {
				printf( '<button class="button" type="submit" form="ilt-quick-form" formtarget="_blank" formmethod="post" formaction="%s" name="ilt_quick" value="%s">Перевести сохранённую версию · %s</button>', esc_url( $url ), esc_attr( wp_create_nonce( 'ilt_quick_' . $post->ID . '_' . $lang ) ), esc_html( strtoupper( $lang ) ) );
			} elseif ( in_array( $status, array( 'review', 'dictionary' ), true ) ) {
				printf( '<a class="button" target="_blank" rel="noopener" href="%s">Проверить · %s</a>', esc_url( $url ), esc_html( strtoupper( $lang ) ) );
			}
		}
	}
	echo '</div>';
}

/** Browsers send textarea line breaks as CRLF; stored text uses LF. */
function ilt_box_value( $value ) {
	return str_replace( "\r\n", "\n", $value );
}

/** True only when the person changed the field in the box. */
function ilt_box_changed( $value, $shown_md5, $current ) {
	return md5( $value ) !== $shown_md5 && $value !== $current;
}

function ilt_metabox_save( $post_id ) {
	if ( ! isset( $_POST['ilt_box_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['ilt_box_nonce'] ), 'ilt_box' ) ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$posted = isset( $_POST['ilt'] ) && is_array( $_POST['ilt'] ) ? wp_unslash( $_POST['ilt'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per field below
	$was    = isset( $_POST['ilt_was'] ) && is_array( $_POST['ilt_was'] ) ? wp_unslash( $_POST['ilt_was'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	foreach ( array_keys( ilt_targets() ) as $lang ) {
		$tr      = ilt_get_tr( $post_id, $lang );
		$changed = false;
		foreach ( ILT_FIELDS as $field ) {
			if ( ! isset( $posted[ $lang ][ $field ] ) ) {
				continue;
			}
			$value = ilt_box_value( (string) $posted[ $lang ][ $field ] );
			$value = 'title' === $field ? sanitize_text_field( $value ) : ( current_user_can( 'unfiltered_html' ) ? $value : wp_kses_post( $value ) );
			$shown = isset( $was[ $lang ][ $field ] ) ? (string) $was[ $lang ][ $field ] : '';
			if ( ! ilt_box_changed( $value, $shown, $tr[ $field ] ) ) {
				continue;
			}
			$tr[ $field ]            = $value;
			$tr['edited'][ $field ] = '' !== $value;
			$tr['src'][ $field ] = '' !== $value ? md5( ilt_source_fields( $post_id )[ $field ] ?? '' ) : '';
			$tr['time']              = time();
			$changed                 = true;
		}
		// Write only real edits: a background translation may have finished since the box was shown.
		if ( $changed ) {
			ilt_put_tr( $post_id, $lang, $tr );
		}
	}
}
add_action( 'save_post', 'ilt_metabox_save', 5 );

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_style( 'ilt-admin', ILT_URI . '/assets/admin.css', array(), ILT_VERSION );
		}
	}
);
