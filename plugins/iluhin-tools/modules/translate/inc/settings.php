<?php
/**
 * Plugin settings: provider, key, model, languages, glossary.
 *
 * @package   IluhinTranslate
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

const ILT_OPTION = 'ilt_settings';

function ilt_providers() {
	return array(
		'anthropic' => 'Claude (Anthropic)',
		'chatgpt'   => 'ChatGPT (OpenAI)',
		'gemini'    => 'Google Gemini',
		'openrouter' => 'OpenRouter (сотни моделей, есть бесплатные)',
		'groq'      => 'Groq (бесплатный дневной лимит)',
		'openai'    => 'Другой OpenAI-совместимый (DeepSeek…)',
		'test'      => 'Тестовый режим, без ИИ',
	);
}

/**
 * Fixed API address and starting model of each service; '' means "take it from the settings".
 * ChatGPT and Gemini both answer the OpenAI chat format, so they share one request function.
 */
function ilt_provider_info( $provider ) {
	$info = array(
		'anthropic' => array( '', 'claude-opus-5-5' ),
		'chatgpt'   => array( 'https://api.openai.com/v1', 'gpt-6.3-astra' ),
		'gemini'    => array( 'https://generativelanguage.googleapis.com/v1beta/openai', 'gemini-3.8-flash' ),
		'openrouter' => array( 'https://openrouter.ai/api/v1', 'openrouter/auto' ),
		'groq'      => array( 'https://api.groq.com/openai/v1', 'openai/gpt-oss-120b' ),
	);
	return isset( $info[ $provider ] ) ? $info[ $provider ] : array( '', '' );
}

/** Services that speak the OpenAI chat format. */
function ilt_is_openai_style( $provider ) {
	return in_array( $provider, array( 'openai', 'chatgpt', 'gemini', 'openrouter', 'groq' ), true );
}

function ilt_base_url() {
	list( $fixed ) = ilt_provider_info( ilt_opt( 'provider' ) );
	return untrailingslashit( '' !== $fixed ? $fixed : (string) ilt_opt( 'base_url' ) );
}

function ilt_defaults() {
	return array(
		'provider'  => 'anthropic',
		'api_key'   => '',
		'model'     => 'claude-opus-5-5',
		'base_url'  => 'https://openrouter.ai/api/v1',
		'languages' => 'en English',
		'auto'      => true,
		'glossary'  => '',
		'style'     => '',
	);
}

function ilt_settings() {
	$saved = get_option( ILT_OPTION, array() );
	return array_merge( ilt_defaults(), is_array( $saved ) ? $saved : array() );
}

function ilt_opt( $key ) {
	$all = ilt_settings();
	return isset( $all[ $key ] ) ? $all[ $key ] : null;
}

/** The key can live in wp-config.php (define( 'ILT_API_KEY', '...' )) to keep it out of the database. */
function ilt_api_key() {
	if ( defined( 'ILT_API_KEY' ) && ILT_API_KEY ) {
		return (string) ILT_API_KEY;
	}
	return (string) ilt_opt( 'api_key' );
}

function ilt_key_in_config() {
	return defined( 'ILT_API_KEY' ) && ILT_API_KEY;
}

function ilt_ready() {
	return 'test' === ilt_opt( 'provider' ) || '' !== ilt_api_key();
}

function ilt_post_types() {
	return apply_filters( 'ilt_post_types', array( 'post', 'page', 'portfolio' ) );
}

/** "en English" lines -> normalized text; unknown or duplicate codes are dropped. */
function ilt_clean_languages( $raw ) {
	$out = array();
	foreach ( preg_split( '/\R/u', (string) $raw ) as $line ) {
		if ( preg_match( '/^\s*([a-z]{2}(?:-[a-z]{2,4})?)\s+(.+?)\s*$/iu', $line, $m ) ) {
			$code = strtolower( $m[1] );
			if ( ilt_source() !== $code && ! isset( $out[ $code ] ) ) {
				$out[ $code ] = sanitize_text_field( $m[2] );
			}
		}
	}
	return $out;
}

function ilt_sanitize_settings( $in ) {
	$in   = is_array( $in ) ? $in : array();
	$old  = ilt_settings();
	$out  = ilt_defaults();
	$prov = isset( $in['provider'] ) ? sanitize_key( $in['provider'] ) : $old['provider'];

	$out['provider'] = isset( ilt_providers()[ $prov ] ) ? $prov : 'anthropic';
	// An empty key field keeps the saved key; the checkbox removes it.
	$key            = isset( $in['api_key'] ) ? trim( sanitize_text_field( $in['api_key'] ) ) : '';
	$out['api_key'] = ! empty( $in['forget_key'] ) ? '' : ( '' !== $key ? $key : $old['api_key'] );
	$out['model']   = isset( $in['model'] ) && '' !== trim( $in['model'] ) ? sanitize_text_field( $in['model'] ) : $old['model'];
	// Switching the service without touching the model would send e.g. a Claude model name to Gemini.
	list( , $start ) = ilt_provider_info( $out['provider'] );
	if ( $out['provider'] !== $old['provider'] && $out['model'] === $old['model'] && '' !== $start ) {
		$out['model'] = $start;
	}
	$out['base_url'] = isset( $in['base_url'] ) ? esc_url_raw( trim( $in['base_url'] ) ) : $old['base_url'];

	$langs = ilt_clean_languages( isset( $in['languages'] ) ? $in['languages'] : '' );
	$lines = array();
	foreach ( $langs as $code => $name ) {
		$lines[] = $code . ' ' . $name;
	}
	$out['languages'] = implode( "\n", $lines );
	$out['auto']      = ! empty( $in['auto'] );
	$out['glossary']  = isset( $in['glossary'] ) ? sanitize_textarea_field( $in['glossary'] ) : '';
	$out['style']     = isset( $in['style'] ) ? sanitize_textarea_field( $in['style'] ) : '';
	return $out;
}
