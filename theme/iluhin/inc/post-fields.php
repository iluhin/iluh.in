<?php
/**
 * Post fields by rubric on the post page ("О записи" box of the ILUHIN TOOLS module "Поля записей"):
 * a program card for software, a summary and a source for technology, an epigraph for thoughts.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

/** Filled fields of a post that belong to its rubrics, key => value; empty without the module. */
function iluhin_post_filled( $post_id ) {
	if ( ! function_exists( 'iluhin_post_meta' ) ) {
		return array();
	}
	$meta   = iluhin_post_meta( $post_id );
	$groups = iluhin_post_groups( $post_id );
	$out    = array();
	foreach ( iluhin_post_fields() as $key => $field ) {
		if ( '' !== $meta[ $key ] && iluhin_field_in( $field, $groups ) ) {
			$out[ $key ] = $meta[ $key ];
		}
	}
	return $out;
}

/** What goes above the text: the epigraph, the summary, the program card. */
function iluhin_post_top_html( $post_id ) {
	$f   = iluhin_post_filled( $post_id );
	$out = '';
	if ( isset( $f['epigraph'] ) ) {
		$by   = isset( $f['epigraph_by'] ) ? '<cite>' . esc_html( $f['epigraph_by'] ) . '</cite>' : '';
		$out .= '<blockquote class="pepi"><p>' . nl2br( esc_html( $f['epigraph'] ) ) . '</p>' . $by . '</blockquote>';
	}
	if ( isset( $f['brief'] ) ) {
		$out .= '<aside class="pbrief glass" aria-label="Коротко"><b>Коротко</b><p>' . nl2br( esc_html( $f['brief'] ) ) . '</p></aside>';
	}
	$rows = '';
	foreach ( ( $f ? iluhin_post_fields() : array() ) as $key => $field ) {
		if ( isset( $f[ $key ] ) && 'soft' === $field['in'] && 'text' === $field['type'] ) {
			$rows .= '<div><dt>' . esc_html( $field['label'] ) . '</dt><dd>' . esc_html( $f[ $key ] ) . '</dd></div>';
		}
	}
	$acts = '';
	if ( isset( $f['download'] ) ) {
		$acts .= '<a class="btn btn--acc" href="' . esc_url( $f['download'] ) . '" target="_blank" rel="noopener nofollow">Скачать ' . iluhin_icon( 'arrow-up-right' ) . '</a>';
	}
	if ( isset( $f['site'] ) ) {
		$acts .= '<a class="btn btn--glass glass" href="' . esc_url( $f['site'] ) . '" target="_blank" rel="noopener nofollow">Сайт программы ' . iluhin_icon( 'arrow-up-right' ) . '</a>';
	}
	if ( $rows || $acts ) {
		$out .= '<aside class="pcard glass" aria-label="О программе">' . ( $rows ? '<dl class="winfo">' . $rows . '</dl>' : '' ) . ( $acts ? '<div class="pcard__acts">' . $acts . '</div>' : '' ) . '</aside>';
	}
	return $out;
}

/** What goes under the text: the source. */
function iluhin_post_bottom_html( $post_id ) {
	$f = iluhin_post_filled( $post_id );
	if ( ! isset( $f['source'] ) ) {
		return '';
	}
	$host = preg_replace( '/^www\./', '', (string) wp_parse_url( $f['source'], PHP_URL_HOST ) );
	return '<p class="psrc">Источник: <a href="' . esc_url( $f['source'] ) . '" target="_blank" rel="noopener nofollow">' . esc_html( $host ? $host : $f['source'] ) . '</a></p>';
}
