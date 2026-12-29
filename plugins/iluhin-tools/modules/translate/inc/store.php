<?php
/**
 * Where translations live.
 * Posts: one meta array per post, by language. Theme and other texts: a dictionary per language,
 * keyed by md5 of the Russian text, plus a queue of texts still waiting for the AI.
 *
 * @package   IluhinTranslate
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

const ILT_META    = '_ilt';
const ILT_PENDING = 'ilt_pending';
const ILT_FIELDS  = array( 'title', 'content', 'excerpt' );

// ---------- posts ----------

/** Russian fields that have text: title, content, excerpt. */
function ilt_source_fields( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return array();
	}
	$all = array(
		'title'   => $post->post_title,
		'content' => $post->post_content,
		'excerpt' => $post->post_excerpt,
	);
	return array_filter(
		$all,
		function ( $v ) {
			return '' !== trim( (string) $v );
		}
	);
}

function ilt_get_tr( $post_id, $lang ) {
	$all = get_post_meta( $post_id, ILT_META, true );
	$tr  = is_array( $all ) && isset( $all[ $lang ] ) && is_array( $all[ $lang ] ) ? $all[ $lang ] : array();
	return array_merge(
		array(
			'title'   => '',
			'content' => '',
			'excerpt' => '',
			'src'     => array(),   // field => md5 of the Russian text it was made from
			'edited'  => array(),   // field => true when changed by hand
			'status'  => '',        // '', queued, ok, error
			'error'   => '',
			'time'    => 0,
		),
		$tr
	);
}

function ilt_put_tr( $post_id, $lang, $tr ) {
	$all          = get_post_meta( $post_id, ILT_META, true );
	$all          = is_array( $all ) ? $all : array();
	$all[ $lang ] = $tr;
	update_post_meta( $post_id, ILT_META, wp_slash( $all ) );
}

/** Translated value of one field, or '' when there is none. */
function ilt_field( $post_id, $field, $lang = null ) {
	$post_id = (int) $post_id;
	if ( ! $post_id || ! in_array( get_post_type( $post_id ), ilt_post_types(), true ) ) {
		return '';
	}
	$tr = ilt_get_tr( $post_id, $lang ? $lang : ilt_lang() );
	// A deleted source must not leave the old excerpt or content on the public page.
	if ( ! isset( ilt_source_fields( $post_id )[ $field ] ) ) {
		return '';
	}
	return (string) $tr[ $field ];
}

function ilt_has_tr( $post_id, $lang ) {
	$tr = ilt_get_tr( $post_id, $lang );
	return '' !== $tr['title'] || '' !== $tr['content'];
}

/** Fields the AI should (re)translate: new or changed in Russian and not edited by hand. */
function ilt_stale_fields( $post_id, $lang ) {
	$tr  = ilt_get_tr( $post_id, $lang );
	$out = array();
	foreach ( ilt_source_fields( $post_id ) as $field => $value ) {
		if ( ! empty( $tr['edited'][ $field ] ) ) {
			continue;
		}
		$known = isset( $tr['src'][ $field ] ) ? $tr['src'][ $field ] : '';
		if ( md5( $value ) !== $known || '' === $tr[ $field ] ) {
			$out[ $field ] = $value;
		}
	}
	return $out;
}

/** none | queued | error | outdated | ok */
function ilt_post_state( $post_id, $lang ) {
	$tr = ilt_get_tr( $post_id, $lang );
	if ( 'error' === $tr['status'] ) {
		return $tr['status'];
	}
	if ( ! ilt_has_tr( $post_id, $lang ) ) {
		return 'none';
	}
	foreach ( ilt_source_fields( $post_id ) as $field => $value ) {
		$known = isset( $tr['src'][ $field ] ) ? $tr['src'][ $field ] : '';
		if ( empty( $tr['edited'][ $field ] ) && md5( $value ) !== $known ) {
			return 'outdated';
		}
	}
	return 'ok';
}

// ---------- dictionary ----------

function ilt_dict( $lang ) {
	if ( ! isset( $GLOBALS['ilt_dicts'][ $lang ] ) ) {
		$dict                          = get_option( 'ilt_dict_' . $lang, array() );
		$GLOBALS['ilt_dicts'][ $lang ] = is_array( $dict ) ? $dict : array();
	}
	return $GLOBALS['ilt_dicts'][ $lang ];
}

/** Adds or replaces entries: md5 => array( 's' => source, 't' => translation, 'e' => edited by hand ). */
function ilt_dict_put( $lang, $entries ) {
	// Merge into the stored copy, not the one cached at request start: a hand edit may have landed since.
	wp_cache_delete( 'ilt_dict_' . $lang, 'options' );
	wp_cache_delete( 'alloptions', 'options' );
	$dict = get_option( 'ilt_dict_' . $lang, array() );
	$dict = is_array( $dict ) ? $dict : array();
	foreach ( $entries as $key => $entry ) {
		if ( empty( $entry['e'] ) && ! empty( $dict[ $key ]['e'] ) ) {
			unset( $entries[ $key ] ); // keep the hand edit
		}
	}
	$dict = array_merge( $dict, $entries );
	update_option( 'ilt_dict_' . $lang, $dict, false );
	$GLOBALS['ilt_dicts'][ $lang ] = $dict;
}

function ilt_has_source_letters( $text ) {
	return (bool) preg_match( '/\p{Cyrillic}/u', (string) $text );
}

/** Translation of a short text in the current language; unknown texts are queued and shown in Russian meanwhile. */
function ilt_t( $text ) {
	if ( ! is_string( $text ) || ! ilt_is_translated() || ! ilt_has_source_letters( $text ) ) {
		return $text;
	}
	$dict = ilt_dict( ilt_lang() );
	$key  = md5( $text );
	if ( isset( $dict[ $key ]['t'] ) && '' !== $dict[ $key ]['t'] ) {
		return $dict[ $key ]['t'];
	}
	$GLOBALS['ilt_new'][ $key ] = $text;
	return $text;
}

/** Same for every string inside an array. */
function ilt_t_deep( $value ) {
	return is_array( $value ) ? array_map( 'ilt_t_deep', $value ) : ilt_t( $value );
}

/** Collect texts for the next local run. */
function ilt_enqueue_strings( $texts ) {
	$texts = array_filter( (array) $texts, 'ilt_has_source_letters' );
	if ( ! $texts ) {
		return 0;
	}
	$pending = get_option( ILT_PENDING, array() );
	$pending = is_array( $pending ) ? $pending : array();
	$before  = $pending;
	foreach ( $texts as $text ) {
		$pending[ md5( $text ) ] = $text;
	}
	// shortcut: the queue holds the newest 10000 texts; drop translated ones if a site outgrows that.
	$pending = array_slice( $pending, -10000, null, true );
	if ( $pending !== $before ) {
		update_option( ILT_PENDING, $pending, false );
	}
	return count( $pending );
}

/**
 * At the end of a translated page: queue what was missing in the dictionary.
 * Visitors control search pages and 404 addresses, so those never feed the local queue;
 * long or numerous strings are page content, not interface texts.
 */
function ilt_flush_new_strings() {
	$new                = isset( $GLOBALS['ilt_new'] ) ? $GLOBALS['ilt_new'] : array();
	$GLOBALS['ilt_new'] = array();
	if ( ! $new || is_search() || is_404() ) {
		return;
	}
	$new = array_filter(
		$new,
		function ( $text ) {
			return mb_strlen( $text ) <= 300;
		}
	);
	ilt_enqueue_strings( array_slice( array_values( $new ), 0, 40 ) );
}
add_action( 'shutdown', 'ilt_flush_new_strings', 100 );

/** Texts the theme declares up front (settings, scripts, form answers). */
function ilt_seed_strings() {
	return ilt_enqueue_strings( apply_filters( 'ilt_seed_strings', array( get_option( 'blogname' ), get_option( 'blogdescription' ) ) ) );
}
add_action( 'ilt_strings_changed', 'ilt_seed_strings' );
