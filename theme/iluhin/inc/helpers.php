<?php
/**
 * Template helpers.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Image URL from an attachment id, or the bundled default file.
 *
 * @param int|string $value   Attachment id or bundled file name.
 * @param string     $size    Image size.
 * @param string     $default Bundled fallback file in assets/img.
 */
function iluhin_image( $value, $size = 'large', $default = '' ) {
	if ( is_numeric( $value ) && (int) $value > 0 ) {
		$url = wp_get_attachment_image_url( (int) $value, $size );
		if ( $url ) {
			return $url;
		}
	}
	$file = is_string( $value ) && '' !== $value && ! is_numeric( $value ) ? $value : $default;
	return $file ? ILUHIN_URI . '/assets/img/' . basename( $file ) : '';
}

/** Image of a settings field, falling back to the field's bundled default. */
function iluhin_field_image( $sec, $key, $size = 'large' ) {
	$schema = iluhin_schema();
	return iluhin_image( iluhin_get( $sec, $key ), $size, $schema[ $sec ]['fields'][ $key ]['default'] );
}

/** Inline SVG icon from the bundled sprite. */
function iluhin_icon( $name, $class = '' ) {
	return sprintf(
		'<svg class="i %s" aria-hidden="true" focusable="false"><use href="#i-%s"></use></svg>',
		esc_attr( $class ),
		esc_attr( $name )
	);
}

/** Site-relative paths (/resume/) become absolute, full URLs stay. */
function iluhin_url( $value ) {
	$value = (string) $value;
	if ( '' === $value ) {
		return '';
	}
	return '/' === $value[0] ? home_url( $value ) : $value;
}

/** Rail links: front-page sections plus the blog. */
function iluhin_nav_items() {
	$base  = is_front_page() ? '' : home_url( '/' );
	$items = array(
		array(
			'id'    => 'home',
			'label' => iluhin_get( 'hero', 'nav' ),
			'url'   => $base . '#home',
		),
	);
	foreach ( iluhin_panel_keys() as $key ) {
		$sec = iluhin_get( $key );
		if ( empty( $sec['enabled'] ) ) {
			continue;
		}
		$items[] = array(
			'id'    => $key,
			'label' => $sec['nav'],
			// Off the front page the blog link opens the full blog, not the teaser.
			'url'   => ( 'blog' === $key && ! is_front_page() ) ? iluhin_url( $sec['all_url'] ) : $base . '#' . $key,
		);
	}
	if ( ! is_front_page() && empty( iluhin_get( 'blog', 'enabled' ) ) ) {
		$items[] = array(
			'id'    => 'blog',
			'label' => 'Блог',
			'url'   => iluhin_url( iluhin_get( 'blog', 'all_url' ) ),
		);
	}
	return $items;
}

/** Opening markup of a photo-card panel. */
function iluhin_panel_open( $key, $class = '' ) {
	$sec = iluhin_get( $key );
	$img = iluhin_field_image( $key, 'card_image', 'iluhin-card' );
	?>
	<section class="panel <?php echo esc_attr( $class ); ?>" id="<?php echo esc_attr( $key ); ?>">
		<div class="split">
			<figure class="card">
				<img src="<?php echo esc_url( $img ); ?>" alt="" loading="lazy" decoding="async">
				<figcaption class="glass"><span></span><h2><?php echo esc_html( $sec['card_title'] ); ?></h2></figcaption>
			</figure>
			<div class="body">
				<div class="head"><h3><?php echo esc_html( $sec['heading'] ); ?></h3></div>
	<?php
}

function iluhin_panel_close() {
	echo "</div></div></section>\n";
}

/** "© 2026 Name" line used in footers. */
function iluhin_copyright() {
	return '© ' . gmdate( 'Y' ) . ' ' . iluhin_get( 'contact', 'copyright' );
}

/** Plan names plus extra topics for the form select. */
function iluhin_form_topics() {
	$topics = array();
	if ( iluhin_get( 'prices', 'enabled' ) ) {
		foreach ( (array) iluhin_get( 'prices', 'plans' ) as $plan ) {
			$topics[] = $plan['name'];
		}
	}
	foreach ( preg_split( '/\R/u', (string) iluhin_get( 'contact', 'topics' ) ) as $line ) {
		$line = trim( $line );
		if ( '' !== $line ) {
			$topics[] = $line;
		}
	}
	return array_values( array_unique( $topics ) );
}

/** Pagination with theme markup. */
function iluhin_pagination( $query = null ) {
	$links = paginate_links(
		array(
			'total'     => $query ? $query->max_num_pages : $GLOBALS['wp_query']->max_num_pages,
			'current'   => max( 1, get_query_var( 'paged' ), get_query_var( 'page' ) ),
			'prev_text' => 'Назад',
			'next_text' => 'Дальше',
			'type'      => 'list',
		)
	);
	if ( $links ) {
		echo '<nav class="pager" aria-label="Страницы">' . wp_kses_post( $links ) . '</nav>';
	}
}
