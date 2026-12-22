<?php
defined( 'ABSPATH' ) || exit;
const ILT_OPTION = 'ilt_settings';

function ilt_profiles() {
	return array(
		'Hy-MT2-7B' => 'Hy-MT2 · 7B',
		'Hy-MT2-1.8B' => 'Hy-MT2 · 1.8B',
		'Qwen3' => 'Qwen3',
		'TranslateGemma' => 'TranslateGemma',
	);
}

function ilt_defaults() {
	return array(
		'profile' => 'Hy-MT2-7B',
		'engine' => '',
		'languages' => 'en English',
		'types' => array( 'page', 'post', 'portfolio' ),
		'publish' => 'review',
		'glossary' => '',
		'style' => '',
	);
}

function ilt_settings() {
	$defaults = ilt_defaults();
	$saved = (array) get_option( ILT_OPTION, array() );
	return array_intersect_key( $saved, $defaults ) + $defaults;
}

function ilt_opt( $key ) {
	return ilt_settings()[ $key ] ?? null;
}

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
	$out['profile'] = in_array( $in['profile'] ?? '', array( 'Hy-MT2-7B', 'Hy-MT2-1.8B', 'Qwen3', 'TranslateGemma' ), true ) ? $in['profile'] : $old['profile'];
	// The plan screen and the settings form each send their own part; the rest stays as saved.
	$out['engine']  = in_array( $in['engine'] ?? '', array( 'local', 'kaggle' ), true ) ? $in['engine'] : $old['engine'];
	$out['publish'] = in_array( $in['publish'] ?? '', array( 'trust', 'review' ), true ) ? $in['publish'] : $old['publish'];
	$langs = isset( $in['languages'] ) ? ilt_clean_languages( $in['languages'] ) : ilt_picked_languages( $in );
	$lines = array();
	foreach ( $langs as $code => $name ) {
		$lines[] = $code . ' ' . $name;
	}
	$out['languages'] = implode( "\n", $lines );
	$out['types']     = isset( $in['types'] ) ? array_values( array_intersect( array_map( 'sanitize_key', (array) $in['types'] ), array_keys( ilt_type_choices() ) ) ) : $old['types'];
	$out['glossary']  = isset( $in['glossary'] ) ? sanitize_textarea_field( $in['glossary'] ) : $old['glossary'];
	$out['style']     = isset( $in['style'] ) ? sanitize_textarea_field( $in['style'] ) : $old['style'];
	// Retain unrecognized legacy options for rollback without loading them into the UI.
	return $out + (array) get_option( ILT_OPTION, array() );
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
