<?php
/**
 * "Вид в поиске" in the editor of posts and pages and on the edit screen of categories and tags:
 * title, description, "do not show in search", and how it will look.
 *
 * @package IluhinTools
 */

defined( 'ABSPATH' ) || exit;

function icr_editor_types() {
	return array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) );
}

add_action( 'add_meta_boxes', function ( $type ) {
	if ( icr_seo_on( 'seo_meta' ) && in_array( $type, icr_editor_types(), true ) ) {
		add_meta_box( 'icr-look', 'Вид в поиске', 'icr_editor_post', $type, 'side', 'low' );
	}
} );

add_action( 'admin_init', function () {
	if ( ! icr_seo_on( 'seo_meta' ) ) {
		return;
	}
	foreach ( get_taxonomies( array( 'public' => true, 'show_ui' => true ) ) as $taxonomy ) {
		add_action( $taxonomy . '_edit_form', 'icr_editor_term', 20 );
	}
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( icr_seo_on( 'seo_meta' ) && in_array( $hook, array( 'post.php', 'post-new.php', 'term.php' ), true ) ) {
		wp_enqueue_style( 'icr-editor', plugins_url( 'assets/editor.css', __DIR__ ), array(), ICR_MODULE );
		wp_enqueue_script( 'icr-editor', plugins_url( 'assets/editor.js', __DIR__ ), array(), ICR_MODULE, true );
	}
} );

// shortcut: the automatic title and text are those of the last save; follow the editor live if owners miss it.
function icr_editor_post( WP_Post $post ) {
	$front = 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === $post->ID;
	$home  = $front ? icr_get( 'home_title' ) : '';
	$title = '' !== $home ? $home : ( $front ? get_bloginfo( 'name' ) . ' – ' . get_bloginfo( 'description' ) : ( '' === $post->post_title ? 'Заголовок страницы' : $post->post_title ) . ' – ' . get_bloginfo( 'name' ) );
	$desc  = $front ? ( '' !== icr_get( 'home_desc' ) ? icr_get( 'home_desc' ) : (string) apply_filters( 'iluhin_tools_seo_description', get_bloginfo( 'description' ) ) ) : ( '' === $post->post_password ? icr_seo_line( '' !== $post->post_excerpt ? $post->post_excerpt : $post->post_content ) : '' );
	icr_editor_fields( function ( $key ) use ( $post ) {
		return (string) get_post_meta( $post->ID, $key, true );
	}, $title, $desc, (string) get_permalink( $post ), ! $front );
}

function icr_editor_term( WP_Term $term ) {
	if ( ! current_user_can( 'edit_term', $term->term_id ) ) {
		return;
	}
	$link = get_term_link( $term );
	echo '<h2>Вид в поиске</h2>';
	icr_editor_fields( function ( $key ) use ( $term ) {
		return (string) get_term_meta( $term->term_id, $key, true );
	}, $term->name . ' – ' . get_bloginfo( 'name' ), icr_seo_line( $term->description ), is_string( $link ) ? $link : '', true );
}

/** $read: meta key => saved value. $title and $desc: what the search shows while the fields are empty. */
function icr_editor_fields( $read, $title, $desc, $url, $can_hide ) {
	$own_title = $read( ICR_META['title'] );
	$own_desc  = $read( ICR_META['desc'] );
	wp_nonce_field( 'icr_look', 'icr_look_nonce', false );
	echo '<div class="icr-look">';
	printf(
		'<div class="icr-look__card" aria-hidden="true"><small>%s</small><b data-icr-auto="%s">%s</b><span data-icr-auto="%s">%s</span></div>',
		esc_html( icr_show_url( $url ) ),
		esc_attr( html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) ),
		esc_html( '' !== $own_title ? $own_title : html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) ),
		esc_attr( '' !== $desc ? $desc : 'Описания нет: поисковик сам выберет кусок текста со страницы.' ),
		esc_html( '' !== $own_desc ? $own_desc : ( '' !== $desc ? $desc : 'Описания нет: поисковик сам выберет кусок текста со страницы.' ) )
	);
	printf( '<p><label for="icr-snippet-title">Заголовок <small data-icr-count="60"></small></label><input type="text" id="icr-snippet-title" name="icr_look[title]" value="%s" maxlength="200"></p>', esc_attr( $own_title ) );
	printf( '<p><label for="icr-snippet-desc">Описание <small data-icr-count="160"></small></label><textarea id="icr-snippet-desc" name="icr_look[desc]" rows="3" maxlength="320">%s</textarea></p>', esc_textarea( $own_desc ) );
	echo '<p class="icr-look__hint">Пустые поля заполняются сами, как показано выше.</p>';
	if ( $can_hide ) {
		printf( '<p><label class="icr-look__hide"><input type="checkbox" name="icr_look[noindex]" value="1"%s> Не показывать в поиске</label></p>', checked( '' !== $read( ICR_META['noindex'] ), true, false ) );
	}
	echo '</div>';
}

/** Posted fields as meta key => value; null when the form was not ours. An empty value means "delete". */
function icr_editor_posted() {
	if ( ! isset( $_POST['icr_look_nonce'], $_POST['icr_look'] ) || ! is_array( $_POST['icr_look'] ) || ! wp_verify_nonce( sanitize_key( $_POST['icr_look_nonce'] ), 'icr_look' ) ) {
		return null;
	}
	$in  = array_filter( wp_unslash( $_POST['icr_look'] ), 'is_string' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- cleaned below
	$out = array();
	foreach ( array( 'title' => 200, 'desc' => 320 ) as $key => $max ) {
		$out[ ICR_META[ $key ] ] = isset( $in[ $key ] ) ? mb_substr( sanitize_text_field( $in[ $key ] ), 0, $max ) : '';
	}
	$out[ ICR_META['noindex'] ] = empty( $in['noindex'] ) ? '' : '1';
	return $out;
}

function icr_editor_save( $kind, $id ) {
	$values = icr_editor_posted();
	foreach ( null === $values ? array() : $values as $key => $value ) {
		if ( '' === $value ) {
			delete_metadata( $kind, $id, $key );
		} else {
			update_metadata( $kind, $id, $key, wp_slash( $value ) );
		}
	}
}

add_action( 'save_post', function ( $id, $post ) {
	// Only the post the form was opened for: saving it may save others along the way.
	$asked = isset( $_POST['post_ID'] ) ? (int) $_POST['post_ID'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in icr_editor_posted()
	if ( $asked === $id && ! wp_is_post_revision( $id ) && ! wp_is_post_autosave( $id ) && in_array( $post->post_type, icr_editor_types(), true ) && current_user_can( 'edit_post', $id ) ) {
		icr_editor_save( 'post', $id );
	}
}, 10, 2 );

add_action( 'edited_term', function ( $id ) {
	$asked = isset( $_POST['tag_ID'] ) ? (int) $_POST['tag_ID'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in icr_editor_posted()
	if ( $asked === (int) $id && current_user_can( 'edit_term', $id ) ) {
		icr_editor_save( 'term', $id );
	}
} );
