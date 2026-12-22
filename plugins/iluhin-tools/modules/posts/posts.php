<?php
/**
 * ILUHIN TOOLS module "Поля записей" (required): a box "О записи" in the post editor whose fields depend
 * on the post's rubric: a program card for software, a short summary and a source for technology,
 * an epigraph for thoughts. The theme shows the filled ones on the post page.
 *
 * Version: 1.0
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

require_once dirname( __DIR__ ) . '/works/fields.php';

const ILUHIN_POST_META = '_iluhin_post';

/** Fields of a post by rubric group (see works/fields.php). Groups: soft, tech, thoughts, other. */
function iluhin_post_fields() {
	return array(
		'version'     => array( 'label' => 'Версия', 'ph' => 'например: 7.22.7', 'type' => 'text', 'in' => 'soft' ),
		'developer'   => array( 'label' => 'Разработчик', 'ph' => 'например: AdGuard Software', 'type' => 'text', 'in' => 'soft' ),
		'platforms'   => array( 'label' => 'Платформы', 'ph' => 'например: Windows, macOS, Android', 'type' => 'text', 'in' => 'soft' ),
		'license'     => array( 'label' => 'Лицензия', 'ph' => 'например: Бесплатно', 'type' => 'text', 'in' => 'soft', 'list' => array( 'Бесплатно', 'Платно', 'Пробный период', 'Открытый код' ) ),
		'size'        => array( 'label' => 'Размер', 'ph' => 'например: 45 МБ', 'type' => 'text', 'in' => 'soft' ),
		'site'        => array( 'label' => 'Официальный сайт', 'ph' => 'https://', 'type' => 'url', 'in' => 'soft' ),
		'download'    => array( 'label' => 'Скачать', 'ph' => 'https://', 'type' => 'url', 'in' => 'soft' ),
		'brief'       => array( 'label' => 'Коротко', 'ph' => 'Суть записи в двух-трёх строках', 'type' => 'textarea', 'in' => 'tech' ),
		'source'      => array( 'label' => 'Источник', 'ph' => 'https://', 'type' => 'url', 'in' => 'tech' ),
		'epigraph'    => array( 'label' => 'Эпиграф', 'ph' => 'Цитата перед записью', 'type' => 'textarea', 'in' => 'thoughts' ),
		'epigraph_by' => array( 'label' => 'Автор эпиграфа', 'ph' => 'например: Сенека', 'type' => 'text', 'in' => 'thoughts' ),
	);
}

/** Words in a rubric's name or address that put it in a group of fields. */
function iluhin_post_rules() {
	return array(
		'soft'     => 'soft|софт|програм|program',
		'tech'     => 'tech|технолог',
		'thoughts' => 'thought|мысл',
	);
}

/** Stored fields of a post, every key present. */
function iluhin_post_meta( $post_id ) {
	return iluhin_field_values( $post_id, ILUHIN_POST_META, iluhin_post_fields() );
}

/** Rubric groups of a post. */
function iluhin_post_groups( $post_id ) {
	return iluhin_field_post_groups( $post_id, 'category', iluhin_post_rules() );
}

add_action(
	'add_meta_boxes_post',
	function () {
		add_meta_box( 'iluhin-post', 'О записи', 'iluhin_post_box', 'post', 'side', 'high' );
	}
);

function iluhin_post_box( $post ) {
	wp_nonce_field( 'iluhin_post_save', 'iluhin_post_nonce' );
	echo '<div id="iluhin-post-box">';
	echo '<p style="margin-top:0;color:#646970">Поля зависят от рубрики: у «Софта» карточка программы, у «Технологий» краткая суть и источник, у «Мыслей» эпиграф. Пустые не показываются.</p>';
	iluhin_field_rows( iluhin_post_fields(), iluhin_post_meta( $post->ID ), 'iluhin_post' );
	echo '<p data-in="other" style="color:#646970">У этой рубрики своих полей нет.</p>';
	echo '</div>';
	iluhin_field_toggle( 'iluhin-post-box', 'category', 'categories', iluhin_post_rules() );
}

add_action(
	'save_post_post',
	function ( $post_id ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! isset( $_POST['iluhin_post_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['iluhin_post_nonce'] ) ), 'iluhin_post_save' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		iluhin_field_save( $post_id, 'iluhin_post', ILUHIN_POST_META, iluhin_post_fields() );
	}
);
