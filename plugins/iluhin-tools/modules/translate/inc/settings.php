<?php
/**
 * Plugin settings: active service, each service's own key and model, languages, glossary.
 *
 * @package   IluhinTranslate
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

const ILT_OPTION = 'ilt_settings';

/** API address of the active service: fixed, built from the Cloudflare account id, or typed by the user. */
function ilt_base_url() {
	$all  = ilt_settings();
	$svc  = ilt_service( $all['provider'] );
	$mine = $all['services'][ $all['provider'] ];
	if ( false !== strpos( $svc['url'], '%s' ) ) {
		return '' !== $mine['account'] ? sprintf( $svc['url'], $mine['account'] ) : '';
	}
	return untrailingslashit( '' !== $svc['url'] ? $svc['url'] : $mine['url'] );
}

function ilt_defaults() {
	return array(
		'provider'  => 'cloudflare',
		'services'  => array(),
		'languages' => 'en English',
		'auto'      => true,
		'types'     => array( 'page', 'post', 'portfolio' ),
		'since'     => 0, // first year of blog posts to translate, 0 = all
		'per_hour'  => 0, // posts "translate all" may do per hour, 0 = no limit
		'per_day'   => 0,
		'glossary'  => '',
		'style'     => '',
	);
}

/** One service's own fields, with its starting model. */
function ilt_service_defaults( $id ) {
	return array(
		'key'     => '',
		'model'   => ilt_service( $id )['model'],
		'url'     => '',
		'account' => '',
	);
}

/**
 * Saved settings plus, for the active service, the flat api_key, model and base_url the requests use.
 * Settings saved before services had their own fields (one key for all) move to the service they were for.
 */
function ilt_settings() {
	$saved = get_option( ILT_OPTION, array() );
	$saved = is_array( $saved ) ? $saved : array();
	$all   = array_merge( ilt_defaults(), $saved );
	if ( ! isset( $saved['services'] ) && isset( $saved['provider'] ) ) {
		$all['services'] = array( $saved['provider'] => ilt_legacy_service( $saved ) );
		if ( 'openai' === $saved['provider'] && preg_match( '#api\.cloudflare\.com/client/v4/accounts/([a-f0-9]+)/ai#i', (string) ( isset( $saved['base_url'] ) ? $saved['base_url'] : '' ), $m ) ) {
			$all['provider']                 = 'cloudflare';
			$all['services']['cloudflare']   = $all['services']['openai'];
			$all['services']['cloudflare']['account'] = $m[1];
			$all['services']['cloudflare']['url']     = '';
			unset( $all['services']['openai'] );
		}
	}
	if ( ! isset( ilt_services()[ $all['provider'] ] ) ) {
		$all['provider'] = 'cloudflare';
	}
	$services = array();
	foreach ( array_keys( ilt_services() ) as $id ) {
		$own             = isset( $all['services'][ $id ] ) && is_array( $all['services'][ $id ] ) ? $all['services'][ $id ] : array();
		$services[ $id ] = array_merge( ilt_service_defaults( $id ), array_intersect_key( $own, ilt_service_defaults( $id ) ) );
	}
	$all['services'] = $services;
	$mine            = $services[ $all['provider'] ];
	$all['api_key']  = $mine['key'];
	$all['model']    = '' !== $mine['model'] ? $mine['model'] : ilt_service( $all['provider'] )['model'];
	return $all;
}

/** Flat settings of the old format -> fields of the service they were for. */
function ilt_legacy_service( array $saved ) {
	return array(
		'key'     => isset( $saved['api_key'] ) ? (string) $saved['api_key'] : '',
		'model'   => isset( $saved['model'] ) ? (string) $saved['model'] : '',
		'url'     => isset( $saved['base_url'] ) ? (string) $saved['base_url'] : '',
		'account' => '',
	);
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
	$provider = ilt_opt( 'provider' );
	// A chat-format service also needs its address: Cloudflare's is built from the account id.
	return 'test' === $provider || ( '' !== ilt_api_key() && ( ! ilt_is_openai_style( $provider ) || '' !== ilt_base_url() ) );
}

/** Post types chosen in "what to translate". */
function ilt_post_types() {
	return apply_filters( 'ilt_post_types', array_values( (array) ilt_opt( 'types' ) ) );
}

/** Post types that can be offered: public ones, without media files. slug => label. */
function ilt_type_choices() {
	$out = array();
	foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $slug => $type ) {
		if ( 'attachment' !== $slug ) {
			$out[ $slug ] = $type->labels->name;
		}
	}
	return $out;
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

	$out['provider'] = isset( ilt_services()[ $prov ] ) ? $prov : $old['provider'];
	$sent            = isset( $in['services'] ) && is_array( $in['services'] ) ? $in['services'] : array();
	foreach ( $old['services'] as $id => $was ) {
		$out['services'][ $id ] = ilt_sanitize_service( isset( $sent[ $id ] ) && is_array( $sent[ $id ] ) ? $sent[ $id ] : array(), $was, $id );
	}

	$langs = isset( $in['languages'] ) ? ilt_clean_languages( $in['languages'] ) : ilt_picked_languages( $in );
	$lines = array();
	foreach ( $langs as $code => $name ) {
		$lines[] = $code . ' ' . $name;
	}
	$out['languages'] = implode( "\n", $lines );
	$out['auto']      = ! empty( $in['auto'] );
	$out['types']     = isset( $in['types'] ) ? array_values( array_intersect( array_map( 'sanitize_key', (array) $in['types'] ), array_keys( ilt_type_choices() ) ) ) : $old['types'];
	$since            = isset( $in['since'] ) ? absint( $in['since'] ) : (int) $old['since'];
	$out['since']     = $since >= 1990 && $since <= (int) gmdate( 'Y' ) ? $since : 0;
	$out['per_hour']  = isset( $in['per_hour'] ) ? min( 10000, absint( $in['per_hour'] ) ) : (int) $old['per_hour'];
	$out['per_day']   = isset( $in['per_day'] ) ? min( 100000, absint( $in['per_day'] ) ) : (int) $old['per_day'];
	$out['glossary']  = isset( $in['glossary'] ) ? sanitize_textarea_field( $in['glossary'] ) : '';
	$out['style']     = isset( $in['style'] ) ? sanitize_textarea_field( $in['style'] ) : '';
	return $out;
}

/** One service's fields: an empty key field keeps the saved key, the checkbox removes it, an empty model means the starting one. */
function ilt_sanitize_service( array $in, array $was, $id ) {
	$key   = isset( $in['key'] ) ? trim( sanitize_text_field( $in['key'] ) ) : '';
	$model = isset( $in['model'] ) ? trim( sanitize_text_field( $in['model'] ) ) : $was['model'];
	return array(
		'key'     => ! empty( $in['forget'] ) ? '' : ( '' !== $key ? $key : $was['key'] ),
		'model'   => '' !== $model ? $model : ilt_service( $id )['model'],
		'url'     => isset( $in['url'] ) ? esc_url_raw( trim( $in['url'] ) ) : $was['url'],
		'account' => isset( $in['account'] ) ? strtolower( preg_replace( '/[^a-f0-9]/i', '', $in['account'] ) ) : $was['account'],
	);
}

/** Languages from the form: ticked ones in catalog order, then typed "code Name" lines. */
function ilt_picked_languages( array $in ) {
	$out  = array();
	$pick = isset( $in['lang_pick'] ) ? array_map( 'sanitize_key', (array) $in['lang_pick'] ) : array();
	foreach ( ilt_language_catalog() as $code => $name ) {
		if ( in_array( $code, $pick, true ) && ilt_source() !== $code ) {
			$out[ $code ] = $name;
		}
	}
	return array_merge( $out, array_diff_key( ilt_clean_languages( isset( $in['lang_extra'] ) ? $in['lang_extra'] : '' ), $out ) );
}
