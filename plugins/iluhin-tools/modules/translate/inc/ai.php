<?php
/**
 * Talks to the AI: Claude (Anthropic Messages API) or any OpenAI-compatible chat API.
 * Plain HTTP through wp_remote_post: shared hosting has no Composer for an SDK.
 *
 * @package   IluhinTranslate
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

const ILT_CHUNK = 8000; // bytes of Russian text per request part

/**
 * Translates a list of texts into $lang, keeping order. Returns the list or WP_Error.
 */
function ilt_ai_translate( array $texts, $lang ) {
	$texts = array_values( $texts );
	$out   = array();
	foreach ( ilt_batches( $texts ) as $batch ) {
		$done = ilt_ai_request( $batch, $lang );
		// A model sometimes merges, drops or runs out of room in a long list: retry the items one by one.
		if ( is_wp_error( $done ) && ! ilt_is_service_error( $done ) && count( $batch ) > 1 ) {
			$done = array();
			foreach ( $batch as $one ) {
				$single = ilt_ai_request( array( $one ), $lang );
				if ( is_wp_error( $single ) ) {
					return $single;
				}
				$done[] = $single[0];
			}
		}
		if ( is_wp_error( $done ) ) {
			return $done;
		}
		$out = array_merge( $out, $done );
	}
	return $out;
}

/**
 * True when the service itself failed (no connection, an HTTP error such as a used-up limit or a bad key),
 * false when it answered but the translation came out wrong: that is about one text, not the service.
 */
function ilt_is_service_error( WP_Error $error ) {
	return in_array( $error->get_error_code(), array( 'ilt_http', 'ilt_api', 'ilt_key' ), true );
}

/** Groups texts so one request stays small: at most 40 items and ILT_CHUNK bytes. */
function ilt_batches( array $texts ) {
	$batches = array();
	$cur     = array();
	$size    = 0;
	foreach ( $texts as $text ) {
		$len = strlen( $text );
		if ( $cur && ( $size + $len > ILT_CHUNK || count( $cur ) >= 40 ) ) {
			$batches[] = $cur;
			$cur       = array();
			$size      = 0;
		}
		$cur[] = $text;
		$size += $len;
	}
	if ( $cur ) {
		$batches[] = $cur;
	}
	return $batches;
}

/**
 * Splits long content at blank lines (between blocks and paragraphs).
 * Returns array( parts, separators ); ilt_join() puts them back byte for byte.
 */
function ilt_split( $text, $limit = ILT_CHUNK ) {
	if ( strlen( $text ) <= $limit ) {
		return array( array( $text ), array( '' ) );
	}
	$bits    = preg_split( '/(\n{2,})/', $text, -1, PREG_SPLIT_DELIM_CAPTURE );
	$chunks  = array();
	$seps    = array();
	$cur     = '';
	$pending = '';
	$count   = count( $bits );
	for ( $i = 0; $i < $count; $i += 2 ) {
		$piece = $bits[ $i ];
		if ( '' !== $cur && strlen( $cur ) + strlen( $pending ) + strlen( $piece ) > $limit ) {
			$chunks[] = $cur;
			$seps[]   = $pending;
			$cur      = $piece;
		} else {
			$cur .= $pending . $piece;
		}
		$pending = isset( $bits[ $i + 1 ] ) ? $bits[ $i + 1 ] : '';
	}
	$chunks[] = $cur;
	$seps[]   = $pending;
	return array( $chunks, $seps );
}

function ilt_join( array $chunks, array $seps ) {
	$out = '';
	foreach ( $chunks as $i => $chunk ) {
		$out .= $chunk . ( isset( $seps[ $i ] ) ? $seps[ $i ] : '' );
	}
	return $out;
}

function ilt_system_prompt( $lang ) {
	$targets = ilt_targets();
	$name    = isset( $targets[ $lang ] ) ? $targets[ $lang ] : $lang;
	$prompt  = "You translate texts of a personal website (business card, resume, portfolio and blog) from Russian into {$name}.\n"
		. "Rules:\n"
		. "- Translate every item of the input list and return exactly as many items, in the same order.\n"
		. "- Keep HTML tags and attributes, HTML entities, WordPress block comments (<!-- wp:... -->), shortcodes in square brackets, URLs, e-mail addresses, placeholders such as %s or %1\$s and line breaks exactly as they are. Translate only the text people read, including alt and title attribute values.\n"
		. "- An item may be a fragment of a sentence or a single word from a button or a menu: translate it as such, briefly, without adding anything.\n"
		. "- Write the way a native {$name} speaker writes for a professional website: natural, confident, concise. Prices, numbers and names stay correct.\n"
		. "- Return only the translations, no notes.\n";
	$glossary = trim( (string) ilt_opt( 'glossary' ) );
	if ( '' !== $glossary ) {
		$prompt .= "Glossary (Russian = {$name}; keep a term unchanged when only one side is given):\n{$glossary}\n";
	}
	$style = trim( (string) ilt_opt( 'style' ) );
	if ( '' !== $style ) {
		$prompt .= "Notes from the site owner:\n{$style}\n";
	}
	return $prompt;
}

function ilt_user_prompt( array $texts ) {
	return "Translate these items. Answer with JSON: {\"translations\": [ ...one string per item... ]}\n"
		. wp_json_encode( array( 'items' => array_values( $texts ) ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
}

function ilt_ai_request( array $texts, $lang ) {
	$provider = ilt_opt( 'provider' );
	if ( 'test' === $provider ) {
		return array_map(
			function ( $t ) use ( $lang ) {
				return ilt_fake_translation( $t, $lang );
			},
			$texts
		);
	}
	// The request format comes from the service list, so a new chat-format service needs no change here.
	return ilt_is_openai_style( $provider ) ? ilt_openai_request( $texts, $lang ) : ilt_anthropic_request( $texts, $lang );
}

/** Test mode: marks text as "translated" without calling any service. */
function ilt_fake_translation( $text, $lang ) {
	$mark = '[' . strtoupper( $lang ) . '] ';
	if ( false === strpos( $text, '<' ) ) {
		return $mark . $text;
	}
	return preg_replace( '/>(\s*)([^<\s][^<]*)</u', '>$1' . $mark . '$2<', $text );
}

function ilt_anthropic_request( array $texts, $lang ) {
	$key = ilt_api_key();
	if ( '' === $key ) {
		return new WP_Error( 'ilt_key', 'Не задан ключ API.' );
	}
	$model   = (string) ilt_opt( 'model' );
	$headers = array(
		'content-type'      => 'application/json',
		'x-api-key'         => $key,
		'anthropic-version' => '2026-10-21',
	);
	$body    = array(
		'model'         => $model,
		'max_tokens'    => 16000,
		'system'        => ilt_system_prompt( $lang ),
		'messages'      => array(
			array(
				'role'    => 'user',
				'content' => ilt_user_prompt( $texts ),
			),
		),
		'output_config' => array(
			'format' => array(
				'type'   => 'json_schema',
				'schema' => array(
					'type'                 => 'object',
					'properties'           => array(
						'translations' => array(
							'type'  => 'array',
							'items' => array( 'type' => 'string' ),
						),
					),
					'required'             => array( 'translations' ),
					'additionalProperties' => false,
				),
			),
		),
	);
	// Newer models may decline a text on a safety check; the API then retries it on a fallback model.
	if ( preg_match( '/^claude-(opus-5|fable-5-[12]|sonnet-5-5)/', $model ) ) {
		$headers['anthropic-beta'] = 'server-side-fallback-2026-07-01';
		$body['fallbacks']         = 'default';
	}
	$data = ilt_post_json( 'https://api.anthropic.com/v1/messages', $headers, $body );
	if ( is_wp_error( $data ) ) {
		return $data;
	}
	$stop = isset( $data['stop_reason'] ) ? $data['stop_reason'] : '';
	if ( 'refusal' === $stop ) {
		return new WP_Error( 'ilt_refusal', 'Модель отказалась переводить этот текст.' );
	}
	if ( 'max_tokens' === $stop ) {
		return new WP_Error( 'ilt_long', 'Перевод не поместился в ответ модели.' );
	}
	$text = '';
	foreach ( isset( $data['content'] ) ? (array) $data['content'] : array() as $block ) {
		if ( isset( $block['type'], $block['text'] ) && 'text' === $block['type'] ) {
			$text .= $block['text'];
		}
	}
	return ilt_parse_translations( $text, count( $texts ) );
}

function ilt_openai_request( array $texts, $lang ) {
	$key = ilt_api_key();
	if ( '' === $key ) {
		return new WP_Error( 'ilt_key', 'Не задан ключ API.' );
	}
	$url     = ilt_base_url() . '/chat/completions';
	$headers = array(
		'content-type'  => 'application/json',
		'authorization' => 'Bearer ' . $key,
	);
	$body    = array(
		'model'           => (string) ilt_opt( 'model' ),
		'messages'        => array(
			array(
				'role'    => 'system',
				'content' => ilt_system_prompt( $lang ),
			),
			array(
				'role'    => 'user',
				'content' => ilt_user_prompt( $texts ),
			),
		),
		'response_format' => array( 'type' => 'json_object' ),
	);
	// Workers AI cuts every answer at 256 tokens unless told otherwise; 8192 fits a whole ILT_CHUNK with room to spare.
	if ( 'cloudflare' === ilt_opt( 'provider' ) ) {
		$body['max_tokens'] = 8192;
	}
	// Translation needs little thinking, and thinking is paid like output: gpt-oss is asked to keep it short and literal.
	if ( false !== stripos( $body['model'], 'gpt-oss' ) ) {
		$body['reasoning_effort'] = 'low';
		$body['temperature']      = 0.2;
	}
	$data = ilt_post_json( $url, $headers, $body );
	if ( is_wp_error( $data ) && isset( $body['reasoning_effort'] ) && 0 === strpos( $data->get_error_message(), 'Сервис ответил 400' ) ) {
		unset( $body['reasoning_effort'], $body['temperature'] ); // a service that does not know the options
		$data = ilt_post_json( $url, $headers, $body );
	}
	if ( is_wp_error( $data ) ) {
		return $data;
	}
	$choice = isset( $data['choices'][0] ) ? $data['choices'][0] : array();
	if ( isset( $choice['finish_reason'] ) && 'length' === $choice['finish_reason'] ) {
		return new WP_Error( 'ilt_long', 'Перевод не поместился в ответ модели.' );
	}
	return ilt_parse_translations( isset( $choice['message']['content'] ) ? (string) $choice['message']['content'] : '', count( $texts ) );
}

/** POST JSON, return the decoded answer or WP_Error with the service's own message. */
function ilt_post_json( $url, array $headers, array $body ) {
	$res = wp_safe_remote_post(
		$url,
		array(
			'timeout' => 180,
			'headers' => $headers,
			'body'    => wp_json_encode( $body ),
		)
	);
	if ( is_wp_error( $res ) ) {
		return new WP_Error( 'ilt_http', 'Нет связи с сервисом: ' . $res->get_error_message() );
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	$raw  = (string) wp_remote_retrieve_body( $res );
	$data = json_decode( $raw, true );
	if ( 200 !== $code ) {
		$msg = isset( $data['error']['message'] ) ? $data['error']['message'] : ( isset( $data['errors'][0]['message'] ) ? $data['errors'][0]['message'] : wp_strip_all_tags( substr( $raw, 0, 300 ) ) ); // errors[] is Cloudflare's shape
		return new WP_Error( 'ilt_api', sprintf( 'Сервис ответил %d: %s', $code, $msg ) );
	}
	return is_array( $data ) ? $data : new WP_Error( 'ilt_api', 'Сервис прислал непонятный ответ.' );
}

/** {"translations": [...]} -> list of exactly $count strings, or WP_Error 'ilt_shape'. */
function ilt_parse_translations( $text, $count ) {
	$text = trim( preg_replace( '/^```(?:json)?\s*|\s*```$/', '', trim( (string) $text ) ) );
	$json = json_decode( $text, true );
	$list = is_array( $json ) && isset( $json['translations'] ) ? $json['translations'] : $json;
	if ( ! is_array( $list ) || count( $list ) !== $count ) {
		return new WP_Error( 'ilt_shape', 'Модель вернула не то количество переводов.' );
	}
	$out = array();
	foreach ( array_values( $list ) as $item ) {
		if ( ! is_string( $item ) ) {
			return new WP_Error( 'ilt_shape', 'Модель вернула перевод не в виде текста.' );
		}
		$out[] = $item;
	}
	return $out;
}
