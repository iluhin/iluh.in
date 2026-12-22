<?php
/**
 * Detail fields that depend on the category: each field names the groups it belongs to ("site app" or
 * "all"), a category falls into a group by words in its name or address, and the box in the editor shows
 * the fields of the ticked categories at once. Shared by works ("О работе") and posts ("О записи").
 *
 * A field: array( label, ph (placeholder), type (text, textarea, url or a box's own), in (groups),
 * as (labels by group, optional), list (suggestions, optional), checks (true: the list is ticked, several at once;
 * stored as "a, b") ). A field with an empty "in" is retired: never shown, but its old value survives saving.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Official stores: the shape of an app's ID and the address of its page. The editor takes and shows the ID,
 * the full address is what is stored.
 */
function iluhin_stores() {
	return array(
		'gplay'    => array( '[a-z]\w*(?:\.\w+)+', 'https://play.google.com/store/apps/details?id=%s' ),
		'appstore' => array( '\d{6,}', 'https://apps.apple.com/app/id%s' ),
		'huawei'   => array( 'C\d{6,}', 'https://appgallery.huawei.com/app/%s' ),
	);
}

/** ID of an app from what was typed: the ID itself or a link to its page in that store; '' for anything else. */
function iluhin_store_id( $store, $value ) {
	$value = trim( $value );
	list( $id, $page ) = iluhin_stores()[ $store ];
	$host  = preg_quote( wp_parse_url( $page, PHP_URL_HOST ), '~' );
	$mark  = array( 'gplay' => '[?&]id=', 'appstore' => '/id', 'huawei' => '/app/' )[ $store ];
	if ( preg_match( '~^(?:https?://)?' . $host . '(?=/).*?' . $mark . '(' . $id . ')(?![\w.])~i', $value, $m ) ) {
		return $m[1];
	}
	// "id123" and a bare number are what people copy for the App Store and AppGallery
	$short = 'appstore' === $store ? preg_replace( '~^id~i', '', $value ) : ( 'huawei' === $store ? 'C' . ltrim( $value, 'CcСс' ) : $value );
	return preg_match( '~^' . $id . '$~iD', $short ) ? $short : '';
}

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
		case 'gplay':
		case 'appstore':
		case 'huawei':
			$id = iluhin_store_id( $type, $value );
			return '' === $id ? '' : sprintf( iluhin_stores()[ $type ][1], $id );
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

/** Ticked options and the typed ones ("a, b") as one string, each once. */
function iluhin_field_checks_join( $values ) {
	return implode( ', ', array_unique( array_filter( array_map( 'trim', explode( ',', implode( ',', array_filter( (array) $values, 'is_string' ) ) ) ), 'strlen' ) ) );
}

/** Saves the posted $name[] values of $fields into $meta_key, or removes it when all are empty. */
function iluhin_field_save( $post_id, $name, $meta_key, $fields ) {
	$in  = isset( $_POST[ $name ] ) && is_array( $_POST[ $name ] ) ? wp_unslash( $_POST[ $name ] ) : array(); // phpcs:ignore WordPress.Security -- the caller checked the nonce; sanitized per key below
	$out = array();
	foreach ( $fields as $key => $field ) {
		if ( ! empty( $field['checks'] ) && isset( $in[ $key ] ) ) {
			$in[ $key ] = iluhin_field_checks_join( $in[ $key ] );
		}
		$out[ $key ] = iluhin_work_clean( $field['type'], isset( $in[ $key ] ) && is_string( $in[ $key ] ) ? $in[ $key ] : '' );
	}
	if ( array_filter( $out, 'strlen' ) ) {
		update_post_meta( $post_id, $meta_key, $out );
	} else {
		delete_post_meta( $post_id, $meta_key );
	}
}

/**
 * A list to tick, folded under its current choice. A stored value the list lacks is offered too, and the
 * last input takes options of one's own.
 */
function iluhin_field_checks( $id, $name, $options, $value ) {
	$fold   = static function ( $v ) {
		return mb_strtolower( $v );
	};
	$picked = array_filter( array_map( 'trim', explode( ',', $value ) ), 'strlen' );
	$on     = array_map( $fold, $picked );
	$known  = array_map( $fold, $options );
	foreach ( $picked as $own ) {
		if ( ! in_array( $fold( $own ), $known, true ) ) {
			$options[] = $own;
		}
	}
	printf( '<details class="iluhin-checks" style="border:1px solid #8c8f94;border-radius:4px;background:#fff"><summary style="padding:8px 10px;cursor:pointer" id="%s">%s</summary>', esc_attr( $id ), esc_html( $picked ? implode( ', ', $picked ) : 'Выбрать' ) );
	echo '<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:8px 12px;padding:10px;border-top:1px solid #dcdcde">';
	foreach ( $options as $option ) {
		printf( '<label><input type="checkbox" name="%s[]" value="%s"%s> %s</label>', esc_attr( $name ), esc_attr( $option ), checked( in_array( $fold( $option ), $on, true ), true, false ), esc_html( $option ) );
	}
	printf( '<input type="text" name="%s[]" placeholder="Свой вариант" aria-label="Свой вариант" style="grid-column:1/-1"></div></details>', esc_attr( $name ) );
}

/**
 * Prints the fields, each in a row that knows its groups and labels. $own( $key, $field, $value ) prints the
 * input of a type this file does not know (and returns true), else a plain input is printed.
 */
function iluhin_field_rows( $fields, $values, $name, $own = null ) {
	$lists = '';
	foreach ( $fields as $key => $field ) {
		$id  = $name . '-' . $key;
		$tag = empty( $field['checks'] ) ? 'p' : 'div'; // a <p> cannot hold the folded list
		printf(
			'<%s data-in="%s" data-as="%s"' . ( 'div' === $tag ? ' style="margin:1em 0"' : '' ) . '><label for="%s" style="display:block;font-weight:600;margin-bottom:4px">%s</label>',
			$tag, // phpcs:ignore WordPress.Security.EscapeOutput -- one of two literals
			esc_attr( $field['in'] ),
			esc_attr( wp_json_encode( isset( $field['as'] ) ? $field['as'] : new stdClass() ) ),
			esc_attr( $id ),
			esc_html( $field['label'] )
		);
		if ( 'div' === $tag ) {
			iluhin_field_checks( $id, $name . '[' . $key . ']', $field['list'], $values[ $key ] );
		} elseif ( ! $own || ! $own( $key, $field, $values[ $key ] ) ) {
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
		echo '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- one of two literals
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
			box.querySelectorAll( '[data-in]' ).forEach( ( row ) => {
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
			// a folded list names its choice in its title
			box.querySelectorAll( '.iluhin-checks' ).forEach( ( d ) => d.addEventListener( 'input', () => {
				const all = [ ...d.querySelectorAll( 'input' ) ].filter( ( i ) => 'text' === i.type || i.checked ).map( ( i ) => i.value.trim() ).filter( Boolean );
				d.querySelector( 'summary' ).textContent = all.join( ', ' ) || 'Выбрать';
			} ) );
			document.addEventListener( 'change', ( e ) => e.target.closest?.( '[id$="checklist"]' ) && apply() );
			window.wp?.data?.subscribe?.( apply );
		};
		'loading' === document.readyState ? document.addEventListener( 'DOMContentLoaded', start ) : start();
	} )( <?php echo wp_json_encode( $cfg, JSON_UNESCAPED_UNICODE ); ?> );
	</script>
	<?php
}
