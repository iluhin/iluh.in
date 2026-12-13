<?php
/**
 * Background work: translate a post after it is published or updated, and the queued texts.
 * Runs on WP-Cron, so a request never waits for the AI; the admin "Translate all" button
 * calls the same functions directly.
 *
 * @package   IluhinTranslate
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

// ---------- posts ----------

function ilt_on_save( $post_id, $post ) {
	if ( ! ilt_opt( 'auto' ) || ! ilt_ready() || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	if ( 'publish' !== $post->post_status || ! in_array( $post->post_type, ilt_post_types(), true ) ) {
		return;
	}
	ilt_queue_post( $post_id );
}
add_action( 'wp_after_insert_post', 'ilt_on_save', 20, 2 );

/** Marks the languages that need work and schedules the job. Returns true when anything was queued. */
function ilt_queue_post( $post_id ) {
	$any = false;
	foreach ( array_keys( ilt_targets() ) as $lang ) {
		if ( ilt_stale_fields( $post_id, $lang ) ) {
			$tr           = ilt_get_tr( $post_id, $lang );
			$tr['status'] = 'queued';
			ilt_put_tr( $post_id, $lang, $tr );
			$any = true;
		}
	}
	if ( $any && ! wp_next_scheduled( 'ilt_post_job', array( (int) $post_id ) ) ) {
		wp_schedule_single_event( time(), 'ilt_post_job', array( (int) $post_id ) );
		spawn_cron();
	}
	return $any;
}

/** Translates whatever is stale in every language. Returns true or the last WP_Error. */
function ilt_translate_post( $post_id ) {
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 600 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged
	}
	$result = true;
	foreach ( array_keys( ilt_targets() ) as $lang ) {
		$tr  = ilt_get_tr( $post_id, $lang );
		$src = ilt_source_fields( $post_id );
		// A field emptied in Russian is emptied in the translation too.
		foreach ( ILT_FIELDS as $field ) {
			if ( ! isset( $src[ $field ] ) && empty( $tr['edited'][ $field ] ) ) {
				$tr[ $field ] = '';
				unset( $tr['src'][ $field ] );
			}
		}
		$stale = ilt_stale_fields( $post_id, $lang );
		if ( ! $stale ) {
			$tr['status'] = 'ok';
			ilt_put_tr( $post_id, $lang, $tr );
			continue;
		}
		$done = ilt_translate_fields( $stale, $lang );
		if ( is_wp_error( $done ) ) {
			$tr['status'] = 'error';
			$tr['error']  = $done->get_error_message();
			ilt_put_tr( $post_id, $lang, $tr );
			$result = $done;
			continue;
		}
		// The AI call takes a while: re-read so hand edits saved meanwhile survive.
		wp_cache_delete( $post_id, 'post_meta' );
		$tr = ilt_get_tr( $post_id, $lang );
		// The AI can be talked into returning markup the author may not post.
		$trusted = user_can( (int) get_post_field( 'post_author', $post_id ), 'unfiltered_html' );
		foreach ( $done as $field => $value ) {
			if ( ! empty( $tr['edited'][ $field ] ) ) {
				continue;
			}
			$value               = 'title' === $field ? sanitize_text_field( $value ) : ( $trusted ? $value : wp_kses_post( $value ) );
			$tr[ $field ]        = $value;
			$tr['src'][ $field ] = md5( $stale[ $field ] );
		}
		$tr['status'] = 'ok';
		$tr['error']  = '';
		$tr['time']   = time();
		ilt_put_tr( $post_id, $lang, $tr );
	}
	return $result;
}
add_action( 'ilt_post_job', 'ilt_translate_post' );

/**
 * Title, excerpt and content go in as few requests as fit: every request repeats the instructions,
 * so a short post costs one request instead of two. Long content is split at blank lines.
 */
function ilt_translate_fields( array $fields, $lang ) {
	$short  = array_diff_key( $fields, array( 'content' => 1 ) );
	$chunks = array();
	$seps   = array();
	if ( isset( $fields['content'] ) ) {
		list( $chunks, $seps ) = ilt_split( $fields['content'] );
	}
	$done = ilt_ai_translate( array_merge( array_values( $short ), $chunks ), $lang );
	if ( is_wp_error( $done ) ) {
		return $done;
	}
	$out = $short ? array_combine( array_keys( $short ), array_slice( $done, 0, count( $short ) ) ) : array();
	if ( isset( $fields['content'] ) ) {
		$out['content'] = ilt_join( array_slice( $done, count( $short ) ), $seps );
	}
	return $out;
}

// ---------- texts ----------

function ilt_schedule_strings() {
	if ( ilt_ready() && ! wp_next_scheduled( 'ilt_strings_job' ) ) {
		wp_schedule_single_event( time() + 5, 'ilt_strings_job' );
	}
}

/**
 * Translates up to $limit queued texts into every language that lacks them.
 * Returns how many are still waiting, or WP_Error.
 */
function ilt_translate_strings( $limit = 200 ) {
	$pending = get_option( ILT_PENDING, array() );
	$pending = is_array( $pending ) ? $pending : array();
	if ( ! $pending ) {
		return 0;
	}
	$take = array_slice( $pending, 0, $limit, true );
	foreach ( array_keys( ilt_targets() ) as $lang ) {
		$dict = ilt_dict( $lang );
		$need = array_filter(
			$take,
			function ( $key ) use ( $dict ) {
				return ! isset( $dict[ $key ] ) || '' === $dict[ $key ]['t'];
			},
			ARRAY_FILTER_USE_KEY
		);
		if ( ! $need ) {
			continue;
		}
		$done = ilt_ai_translate( array_values( $need ), $lang );
		if ( is_wp_error( $done ) ) {
			update_option( 'ilt_last_error', $done->get_error_message(), false );
			return $done;
		}
		$entries = array();
		foreach ( array_values( array_keys( $need ) ) as $i => $key ) {
			$entries[ $key ] = array(
				's' => $need[ $key ],
				't' => $done[ $i ],
				'e' => false,
			);
		}
		ilt_dict_put( $lang, $entries );
	}
	// Re-read past the request cache: pages may have queued new texts while the AI was working.
	wp_cache_delete( ILT_PENDING, 'options' );
	$left = array_diff_key( (array) get_option( ILT_PENDING, array() ), $take );
	update_option( ILT_PENDING, $left, false );
	delete_option( 'ilt_last_error' );
	if ( $left ) {
		ilt_schedule_strings();
	}
	return count( $left );
}
add_action(
	'ilt_strings_job',
	function () {
		// A failed run (network, rate limit) tries again later instead of stalling the queue.
		if ( is_wp_error( ilt_translate_strings() ) ) {
			wp_schedule_single_event( time() + 300, 'ilt_strings_job' );
		}
	}
);
