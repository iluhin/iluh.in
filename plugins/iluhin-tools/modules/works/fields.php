<?php
/**
 * Detail fields that depend on the category: each field names the groups it belongs to ("site app" or
 * "all"), a category falls into a group by words in its name or address, and the box in the editor shows
 * the fields of the ticked categories at once. Shared by works ("О работе") and posts ("О записи").
 *
 * A field: array( label, ph (placeholder), type (text, textarea, url or a box's own), in (groups),
 * as (labels by group, optional), list (suggestions, optional) ).
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

/** A posted detail value made safe for its input type. */
function iluhin_work_clean( $type, $value ) {
	switch ( $type ) {
		case 'url':
			return esc_url_raw( trim( $value ), array( 'http', 'https' ) );
		case 'textarea':
			return sanitize_textarea_field( $value );
		case 'kind':
			return array_key_exists( $value, iluhin_work_kinds() ) ? $value : '';
		case 'archive':
			// a Wayback Machine address keeps only its date and the site's address, whatever view it was copied in
			$value = esc_url_raw( trim( $value ), array( 'http', 'https' ) );
			$snap  = iluhin_wayback_parse( $value );
			return $snap ? 'https://web.archive.org/web/' . $snap['ts'] . '/' . $snap['url'] : $value;
		case 'gallery':
			return implode( ',', array_unique( array_filter( array_map( 'absint', explode( ',', $value ) ) ) ) );
		default:
			return sanitize_text_field( $value );
	}
}

/** Group of a category by its name and address ($rules: group => regex body), 'other' when none fits. */
function iluhin_field_group( $name, $slug, $rules ) {
	$words = mb_strtolower( $name . ' ' . urldecode( $slug ) );
	foreach ( $rules as $group => $re ) {
		if ( preg_match( '/' . $re . '/u', $words ) ) {
			return $group;
		}
	}
	return 'other';
}

/** Groups of a post by its categories in $taxonomy; a post without one is 'other'. */
function iluhin_field_post_groups( $post_id, $taxonomy, $rules ) {
	$terms  = get_the_terms( $post_id, $taxonomy );
	$groups = array();
	foreach ( $terms && ! is_wp_error( $terms ) ? $terms : array() as $term ) {
		$groups[] = iluhin_field_group( $term->name, $term->slug, $rules );
	}
	return $groups ? array_values( array_unique( $groups ) ) : array( 'other' );
}

/** Whether a field belongs to any of the groups. */
function iluhin_field_in( $field, $groups ) {
	$in = explode( ' ', $field['in'] );
	return in_array( 'all', $in, true ) || array_intersect( $in, $groups );
}

/** A field's label for the groups: the first group with its own label, else the common one. */
function iluhin_field_label( $field, $groups ) {
	foreach ( $groups as $group ) {
		if ( isset( $field['as'][ $group ] ) ) {
			return $field['as'][ $group ];
		}
	}
	return $field['label'];
}

/** The fields of $fields that belong to the groups, key => label, in their order. */
function iluhin_field_labels( $fields, $groups ) {
	$out = array();
	foreach ( $fields as $key => $field ) {
		if ( iluhin_field_in( $field, $groups ) ) {
			$out[ $key ] = iluhin_field_label( $field, $groups );
		}
	}
	return $out;
}

/** Values of $fields from post meta $meta_key, every key present, as strings. */
function iluhin_field_values( $post_id, $meta_key, $fields ) {
	$raw = $post_id ? get_post_meta( $post_id, $meta_key, true ) : array();
	$out = array();
	foreach ( array_keys( $fields ) as $key ) {
		$out[ $key ] = is_array( $raw ) && isset( $raw[ $key ] ) ? (string) $raw[ $key ] : '';
	}
	return $out;
}

/** Saves the posted $name[] values of $fields into $meta_key, or removes it when all are empty. */
function iluhin_field_save( $post_id, $name, $meta_key, $fields ) {
	$in  = isset( $_POST[ $name ] ) && is_array( $_POST[ $name ] ) ? wp_unslash( $_POST[ $name ] ) : array(); // phpcs:ignore WordPress.Security -- the caller checked the nonce; sanitized per key below
	$out = array();
	foreach ( $fields as $key => $field ) {
		$out[ $key ] = iluhin_work_clean( $field['type'], isset( $in[ $key ] ) && is_string( $in[ $key ] ) ? $in[ $key ] : '' );
	}
	if ( array_filter( $out, 'strlen' ) ) {
		update_post_meta( $post_id, $meta_key, $out );
	} else {
		delete_post_meta( $post_id, $meta_key );
	}
}

/**
 * Prints the fields, each in a <p> that knows its groups and labels. $own( $key, $field, $value ) prints the
 * input of a type this file does not know (and returns true), else a plain input is printed.
 */
function iluhin_field_rows( $fields, $values, $name, $own = null ) {
	$lists = '';
	foreach ( $fields as $key => $field ) {
		$id = $name . '-' . $key;
		printf(
			'<p data-in="%s" data-as="%s"><label for="%s" style="display:block;font-weight:600;margin-bottom:4px">%s</label>',
			esc_attr( $field['in'] ),
			esc_attr( wp_json_encode( isset( $field['as'] ) ? $field['as'] : new stdClass() ) ),
			esc_attr( $id ),
			esc_html( $field['label'] )
		);
		if ( ! $own || ! $own( $key, $field, $values[ $key ] ) ) {
			$attrs = sprintf( 'class="widefat" id="%1$s" name="%2$s[%3$s]" placeholder="%4$s"', esc_attr( $id ), esc_attr( $name ), esc_attr( $key ), esc_attr( isset( $field['ph'] ) ? $field['ph'] : '' ) );
			if ( 'textarea' === $field['type'] ) {
				echo '<textarea ' . $attrs . ' rows="3">' . esc_textarea( $values[ $key ] ) . '</textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts
			} else {
				$list = empty( $field['list'] ) ? '' : ' list="' . esc_attr( $id . '-list' ) . '"';
				echo '<input ' . $attrs . ' type="' . ( 'url' === $field['type'] ? 'url' : 'text' ) . '" value="' . esc_attr( $values[ $key ] ) . '"' . $list . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts
			}
			if ( ! empty( $field['list'] ) ) {
				$lists .= '<datalist id="' . esc_attr( $id . '-list' ) . '"><option value="' . implode( '"><option value="', array_map( 'esc_attr', $field['list'] ) ) . '"></datalist>';
			}
		}
		echo '</p>';
	}
	echo $lists; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts
}

/**
 * Script that shows only the fields of the ticked categories, live: in the block editor from its store,
 * in the classic editor from the category checkboxes. $extra is the id of a select whose value is a group
 * too (the kind of a work). Rows whose groups are unknown stay visible.
 */
function iluhin_field_toggle( $box_id, $taxonomy, $rest_base, $rules, $extra = '' ) {
	$known = array();
	foreach ( get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) ) as $term ) {
		$known[ $term->term_id ] = iluhin_field_group( $term->name, $term->slug, $rules );
	}
	$cfg = array(
		'box'   => $box_id,
		'tax'   => $taxonomy,
		'rest'  => $rest_base,
		'rules' => $rules,
		'known' => (object) $known,
		'extra' => $extra,
	);
	?>
	<script>
	( ( cfg ) => {
		const box = document.getElementById( cfg.box );
		if ( ! box ) return;
		// a category made in the editor is not in the list yet: its group comes from its name
		const groupOf = ( id ) => {
			if ( cfg.known[ id ] ) return cfg.known[ id ];
			const t = window.wp?.data?.select( 'core' )?.getEntityRecord( 'taxonomy', cfg.tax, id );
			const words = t ? ( t.name + ' ' + decodeURIComponent( t.slug ) ).toLowerCase() : '';
			return Object.keys( cfg.rules ).find( ( g ) => new RegExp( cfg.rules[ g ], 'u' ).test( words ) ) || 'other';
		};
		const ticked = () => {
			const ed = window.wp?.data?.select( 'core/editor' );
			const ids = ed?.getEditedPostAttribute ? ed.getEditedPostAttribute( cfg.rest ) : null;
			if ( Array.isArray( ids ) ) return ids;
			return [ ...document.querySelectorAll( '#' + cfg.tax + 'checklist input:checked' ) ].map( ( i ) => +i.value );
		};
		let last = '';
		const apply = () => {
			const groups = [ ...new Set( ticked().map( groupOf ) ) ];
			const pick = cfg.extra && document.getElementById( cfg.extra )?.value;
			if ( pick && ! groups.includes( pick ) ) groups.unshift( pick );
			if ( ! groups.length ) groups.push( 'other' );
			const key = groups.join( ' ' );
			if ( key === last ) return;
			last = key;
			box.querySelectorAll( 'p[data-in]' ).forEach( ( row ) => {
				const inn = row.dataset.in.split( ' ' );
				row.hidden = ! inn.includes( 'all' ) && ! inn.some( ( g ) => groups.includes( g ) );
				const as = JSON.parse( row.dataset.as || '{}' ), label = row.querySelector( 'label' );
				if ( ! label ) return;
				label.dataset.base ??= label.textContent;
				label.textContent = as[ groups.find( ( g ) => as[ g ] ) ] || label.dataset.base;
			} );
		};
		// the block editor's scripts load after the boxes are printed
		const start = () => {
			apply();
			box.addEventListener( 'change', apply );
			document.addEventListener( 'change', ( e ) => e.target.closest?.( '[id$="checklist"]' ) && apply() );
			window.wp?.data?.subscribe?.( apply );
		};
		'loading' === document.readyState ? document.addEventListener( 'DOMContentLoaded', start ) : start();
	} )( <?php echo wp_json_encode( $cfg, JSON_UNESCAPED_UNICODE ); ?> );
	</script>
	<?php
}
