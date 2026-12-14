<?php
/**
 * "Translate all" that outlives the browser tab: WP-Cron goes on through the same list in priority
 * order (theme texts, pages, works, then posts from the newest) and waits for the next day when the
 * service keeps failing, which is how a used-up daily free allowance looks.
 *
 * @package   IluhinTranslate
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

const ILT_BULK       = 'ilt_bulk';
const ILT_BULK_FAILS = 3; // errors in a row on different items before waiting for the next day

/** State: on, until (pause end, unix time), fails (in a row), skip (ids that failed today), seen (last tab activity), note. */
function ilt_bulk_state() {
	$s = get_option( ILT_BULK, array() );
	return array_merge(
		array(
			'on'    => false,
			'until' => 0,
			'fails' => 0,
			'skip'  => array(),
			'seen'  => 0,
			'note'  => '',
			'why'   => '', // errors | plan: what the pause is for
		),
		is_array( $s ) ? $s : array()
	);
}

function ilt_bulk_save( array $s ) {
	update_option( ILT_BULK, $s, false );
}

/** Daily allowances renew at midnight UTC; ten minutes later is safe. */
function ilt_bulk_next_day( $now = null ) {
	$now = null === $now ? time() : (int) $now;
	return ( intdiv( $now, DAY_IN_SECONDS ) + 1 ) * DAY_IN_SECONDS + 600;
}

/** Rank of a post type in the queue: pages, then works, then the rest. */
function ilt_bulk_rank( $type ) {
	$order = array(
		'page'      => 0,
		'portfolio' => 1,
	);
	return isset( $order[ $type ] ) ? $order[ $type ] : 2;
}

/** Published ids in queue order: pages, works, then posts from the newest; their meta is cached. */
function ilt_bulk_ids() {
	$posts = get_posts(
		array(
			'post_type'              => ilt_post_types(),
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'update_post_term_cache' => false,
		)
	);
	$since = (int) ilt_opt( 'since' );
	if ( $since ) {
		$posts = array_filter(
			$posts,
			function ( $p ) use ( $since ) {
				return 'post' !== $p->post_type || (int) substr( $p->post_date, 0, 4 ) >= $since;
			}
		);
	}
	return ilt_bulk_sort( $posts );
}

/** Ids of the given posts in queue order: pages, works, then the rest from the newest. */
function ilt_bulk_sort( array $posts ) {
	usort(
		$posts,
		function ( $a, $b ) {
			$r = ilt_bulk_rank( $a->post_type ) <=> ilt_bulk_rank( $b->post_type );
			return $r ? $r : strcmp( $b->post_date_gmt, $a->post_date_gmt );
		}
	);
	return wp_list_pluck( $posts, 'ID' );
}

/** The next post that still needs work, skipping ones that failed today; 0 when none. */
function ilt_bulk_next_post( array $skip ) {
	foreach ( ilt_bulk_ids() as $id ) {
		if ( in_array( $id, $skip, true ) ) {
			continue;
		}
		foreach ( array_keys( ilt_targets() ) as $lang ) {
			if ( ilt_stale_fields( $id, $lang ) ) {
				return $id;
			}
		}
	}
	return 0;
}

/** Posts translated by "translate all" this hour and today (site time): [hour key, count, day key, count]. */
function ilt_quota_state( $now = null ) {
	$now = null === $now ? time() : (int) $now;
	$q   = get_option( 'ilt_quota', array() );
	$q   = is_array( $q ) ? $q : array();
	$h   = wp_date( 'YmdH', $now );
	$d   = wp_date( 'Ymd', $now );
	return array(
		'h'  => $h,
		'hn' => isset( $q['h'], $q['hn'] ) && $q['h'] === $h ? (int) $q['hn'] : 0,
		'd'  => $d,
		'dn' => isset( $q['d'], $q['dn'] ) && $q['d'] === $d ? (int) $q['dn'] : 0,
	);
}

function ilt_quota_count() {
	$q = ilt_quota_state();
	++$q['hn'];
	++$q['dn'];
	update_option( 'ilt_quota', $q, false );
}

/**
 * When the plan's hourly or daily limit is used up: the time it frees again, else 0.
 * Pure on its inputs so the self-check can test it.
 */
function ilt_quota_until( array $q, $per_hour, $per_day, $now ) {
	if ( $per_day && $q['dn'] >= $per_day ) {
		return ( new DateTimeImmutable( '@' . $now ) )->setTimezone( wp_timezone() )->modify( 'tomorrow' )->getTimestamp() + 60;
	}
	if ( $per_hour && $q['hn'] >= $per_hour ) {
		return ( intdiv( $now, HOUR_IN_SECONDS ) + 1 ) * HOUR_IN_SECONDS + 60; // shortcut: whole hours in UTC, off for zones with half-hour offsets
	}
	return 0;
}

/** 0 while the plan allows another post, else pauses "translate all" and returns when it goes on. */
function ilt_quota_check() {
	$until = ilt_quota_until( ilt_quota_state(), (int) ilt_opt( 'per_hour' ), (int) ilt_opt( 'per_day' ), time() );
	if ( $until ) {
		$s          = ilt_bulk_state();
		$s['on']    = true;
		$s['until'] = $until;
		$s['why']   = 'plan';
		ilt_bulk_save( $s );
		ilt_bulk_schedule( $until );
	}
	return $until;
}

/** Records a failure; the third one in a row pauses everything until the next day. */
function ilt_bulk_failed( array $s, $message, $post_id = 0 ) {
	$s['fails']++;
	$s['note'] = $message;
	if ( $post_id ) {
		$s['skip'][] = (int) $post_id;
	}
	if ( $s['fails'] >= ILT_BULK_FAILS ) {
		$s['why']   = 'errors';
		$s['until'] = ilt_bulk_next_day();
		$s['fails'] = 0;
		$s['skip']  = array();
	}
	return $s;
}

function ilt_bulk_schedule( $when ) {
	wp_clear_scheduled_hook( 'ilt_bulk_job' );
	wp_schedule_single_event( max( time(), (int) $when ), 'ilt_bulk_job' );
}

/** Turns the background run on (from the button) and plans its first step for when the tab may be gone. */
function ilt_bulk_start() {
	$s = array_merge(
		ilt_bulk_state(),
		array(
			'on'    => true,
			'until' => 0,
			'fails' => 0,
			'skip'  => array(),
			'seen'  => time(),
			'note'  => '',
			'why'   => '',
		)
	);
	ilt_bulk_save( $s );
	ilt_bulk_schedule( time() + 10 * MINUTE_IN_SECONDS );
}

function ilt_bulk_stop() {
	ilt_bulk_save( array_merge( ilt_bulk_state(), array( 'on' => false ) ) );
	wp_clear_scheduled_hook( 'ilt_bulk_job' );
}

/** The tab tells it is still working, so the background run keeps out of its way. */
function ilt_bulk_seen() {
	$s = ilt_bulk_state();
	if ( $s['on'] ) {
		$s['seen'] = time();
		ilt_bulk_save( $s );
	}
}

/** One background step: up to about three minutes of work, then the next step is planned. */
function ilt_bulk_run() {
	$s = ilt_bulk_state();
	if ( ! $s['on'] || ! ilt_ready() ) {
		return;
	}
	if ( $s['until'] > time() ) {
		ilt_bulk_schedule( $s['until'] );
		return;
	}
	if ( $s['seen'] > time() - 10 * MINUTE_IN_SECONDS ) {
		ilt_bulk_schedule( $s['seen'] + 10 * MINUTE_IN_SECONDS );
		return;
	}
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 600 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged
	}
	$start = time();
	$texts = true;
	while ( time() - $start < 180 ) {
		if ( $texts && get_option( ILT_PENDING, array() ) ) {
			$left = ilt_translate_strings( 60 );
			if ( is_wp_error( $left ) && ! ilt_is_service_error( $left ) ) {
				$texts = false; // these texts keep failing: go on with the pages, try them again next run
				continue;
			}
			if ( is_wp_error( $left ) ) {
				$s = ilt_bulk_failed( $s, $left->get_error_message() );
				break;
			}
			$s['fails'] = 0;
			continue;
		}
		if ( ilt_quota_check() ) {
			return; // paused and rescheduled by the check
		}
		$id = ilt_bulk_next_post( $s['skip'] );
		if ( ! $id ) {
			$s['on']   = false;
			$s['note'] = $s['skip'] ? $s['note'] : '';
			ilt_bulk_save( $s );
			wp_clear_scheduled_hook( 'ilt_bulk_job' );
			return;
		}
		$done = ilt_translate_post( $id );
		if ( is_wp_error( $done ) ) {
			update_option( 'ilt_last_error', $done->get_error_message(), false );
			if ( ! ilt_is_service_error( $done ) ) {
				$s['skip'][] = (int) $id; // a problem with this post's text, not with the service
				continue;
			}
			$s = ilt_bulk_failed( $s, $done->get_error_message(), $id );
			if ( $s['until'] ) {
				break;
			}
			continue;
		}
		ilt_quota_count();
		$s['fails'] = 0;
	}
	ilt_bulk_save( $s );
	ilt_bulk_schedule( $s['until'] > time() ? $s['until'] : time() + MINUTE_IN_SECONDS );
}
add_action( 'ilt_bulk_job', 'ilt_bulk_run' );

/** One line for the status card. */
function ilt_bulk_status_text() {
	$s = ilt_bulk_state();
	if ( ! $s['on'] ) {
		return '';
	}
	if ( $s['until'] > time() && 'plan' === $s['why'] ) {
		return sprintf( 'По плану на этот час или день всё переведено. Перевод продолжится сам %s.', wp_date( 'j F в H:i', $s['until'] ) );
	}
	if ( $s['until'] > time() ) {
		return sprintf(
			'Перевод на паузе до %s: сервис трижды подряд ответил ошибкой («%s»). Если это дневной лимит, дальше продолжится само; если другая причина, исправьте её и нажмите «Перевести всё».',
			wp_date( 'j F, H:i', $s['until'] ),
			$s['note']
		);
	}
	return 'Перевод идёт в фоне: можно закрыть вкладку, он продолжится сам, по нескольку минут за раз.';
}
