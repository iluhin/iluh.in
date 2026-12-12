<?php
/**
 * Settings storage: defaults, reading and sanitizing, all driven by iluhin_schema().
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

const ILUHIN_OPTION = 'iluhin_settings';

function iluhin_defaults() {
	$out = array();
	foreach ( iluhin_schema() as $sec => $def ) {
		foreach ( $def['fields'] as $key => $field ) {
			$out[ $sec ][ $key ] = isset( $field['default'] ) ? $field['default'] : ( 'repeater' === $field['type'] ? array() : '' );
		}
	}
	return $out;
}

/** All settings, stored values over defaults. Cached per request. */
function iluhin_settings() {
	static $cache = null;
	if ( null === $cache ) {
		$saved    = get_option( ILUHIN_OPTION, array() );
		$defaults = iluhin_defaults();
		$cache    = array();
		foreach ( $defaults as $sec => $fields ) {
			$cache[ $sec ] = array_merge( $fields, isset( $saved[ $sec ] ) && is_array( $saved[ $sec ] ) ? $saved[ $sec ] : array() );
		}
	}
	return $cache;
}

/** Read one value: iluhin_get( 'hero', 'role' ). */
function iluhin_get( $sec, $key = null ) {
	$all = iluhin_settings();
	if ( null === $key ) {
		return isset( $all[ $sec ] ) ? $all[ $sec ] : array();
	}
	return isset( $all[ $sec ][ $key ] ) ? $all[ $sec ][ $key ] : '';
}

function iluhin_sanitize_field( $field, $raw ) {
	switch ( $field['type'] ) {
		case 'checkbox':
			return ! empty( $raw );
		case 'textarea':
			return sanitize_textarea_field( (string) $raw );
		case 'url':
			$raw = trim( (string) $raw );
			// Site-relative paths like /resume/ stay relative; a leading // is collapsed so it cannot point off-site.
			if ( '' !== $raw && '/' === $raw[0] ) {
				return '/' . ltrim( preg_replace( '/[^\w\-\/.?=&#%~+]/u', '', $raw ), '/' );
			}
			return esc_url_raw( $raw );
		case 'email':
			return sanitize_email( (string) $raw );
		case 'image':
			return absint( $raw );
		case 'number':
			$n = (int) $raw;
			if ( isset( $field['min'] ) ) {
				$n = max( (int) $field['min'], $n );
			}
			if ( isset( $field['max'] ) ) {
				$n = min( (int) $field['max'], $n );
			}
			return $n;
		case 'color':
			$c = sanitize_hex_color( (string) $raw );
			return $c ? $c : ( isset( $field['default'] ) ? $field['default'] : '' );
		case 'select':
			return array_key_exists( (string) $raw, $field['options'] ) ? (string) $raw : $field['default'];
		case 'icon':
			return array_key_exists( (string) $raw, iluhin_service_icons() ) ? (string) $raw : 'globe';
		case 'repeater':
			$rows = array();
			$max  = isset( $field['max'] ) ? (int) $field['max'] : 30;
			foreach ( is_array( $raw ) ? $raw : array() as $row ) {
				if ( ! is_array( $row ) || count( $rows ) >= $max ) {
					continue;
				}
				$clean = array();
				foreach ( $field['fields'] as $k => $sub ) {
					$clean[ $k ] = iluhin_sanitize_field( $sub, isset( $row[ $k ] ) ? $row[ $k ] : null );
				}
				// Skip rows whose text fields were all left empty.
				$filled = false;
				foreach ( $field['fields'] as $k => $sub ) {
					if ( in_array( $sub['type'], array( 'text', 'textarea', 'number' ), true ) && '' !== (string) $clean[ $k ] && 0 !== $clean[ $k ] ) {
						$filled = true;
					}
				}
				if ( $filled ) {
					$rows[] = $clean;
				}
			}
			return $rows;
		default:
			return sanitize_text_field( (string) $raw );
	}
}

function iluhin_sanitize_settings( $input ) {
	$input = is_array( $input ) ? $input : array();
	$out   = array();
	foreach ( iluhin_schema() as $sec => $def ) {
		$in = isset( $input[ $sec ] ) && is_array( $input[ $sec ] ) ? $input[ $sec ] : array();
		foreach ( $def['fields'] as $key => $field ) {
			$out[ $sec ][ $key ] = iluhin_sanitize_field( $field, isset( $in[ $key ] ) ? $in[ $key ] : null );
		}
	}
	return $out;
}

add_action(
	'admin_init',
	function () {
		register_setting(
			'iluhin',
			ILUHIN_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'iluhin_sanitize_settings',
				'default'           => array(),
			)
		);
	}
);
