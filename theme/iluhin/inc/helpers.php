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

/** The accent colour as a hex code: a palette colour or the custom one. */
function iluhin_accent() {
	$look  = iluhin_get( 'look' );
	$color = 'custom' === $look['accent'] ? $look['accent_custom'] : $look['accent'];
	$color = sanitize_hex_color( (string) $color );
	return $color ? $color : '#ffb627';
}

/** Image of a settings field, falling back to the field's bundled default. */
function iluhin_field_image( $sec, $key, $size = 'large' ) {
	$schema = iluhin_schema();
	return iluhin_image( iluhin_get( $sec, $key ), $size, $schema[ $sec ]['fields'][ $key ]['default'] );
}

/** Inline SVG icon from the bundled sprite. */
/** Visitor-facing text that a translation plugin may replace (hook: iluhin_text). */
function iluhin_text( $text ) {
	return apply_filters( 'iluhin_text', $text );
}

/** Texts the front-end script shows; passed through iluhin_script_data. */
function iluhin_js_strings() {
	return array(
		'light'   => 'Светлая тема',
		'grey'    => 'Серая тема',
		'dark'    => 'Тёмная тема',
		'v'       => 'Вертикальная прокрутка',
		'h'       => 'Горизонтальная лента',
		'copied'  => 'Почта скопирована',
		'consent' => 'Нужно согласие на обработку данных.',
		'fill'    => 'Заполните, пожалуйста, все поля.',
		'sending' => 'Отправляю…',
		'send'    => 'Отправить',
		'failed'  => 'Не получилось отправить. Попробуйте ещё раз.',
		'like'    => 'Похожий проект',
		'archived' => 'Копия в веб-архиве',
	);
}

/** Every Russian text of the theme settings and scripts, so a translator can prepare them up front. */
function iluhin_seed_strings( $strings ) {
	$walk = function ( $value ) use ( &$walk, &$strings ) {
		if ( is_array( $value ) ) {
			array_map( $walk, $value );
		} elseif ( is_string( $value ) && preg_match( '/\p{Cyrillic}/u', $value ) ) {
			$strings[] = $value;
		}
	};
	$walk( iluhin_settings() );
	$walk( iluhin_js_strings() );
	$walk( iluhin_contact_messages() );
	return $strings;
}
add_filter( 'ilt_seed_strings', 'iluhin_seed_strings' );
add_action(
	'update_option_iluhin_settings',
	function () {
		do_action( 'ilt_strings_changed' );
	}
);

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

/** Reviewer photo, or initials without one. $q: review row (photo, name). */
function iluhin_face( $q, $size ) {
	$url = ! empty( $q['photo'] ) ? wp_get_attachment_image_url( (int) $q['photo'], 'thumbnail' ) : '';
	if ( $url ) {
		return sprintf( '<img class="ava" src="%s" alt="" width="%2$d" height="%2$d" loading="lazy">', esc_url( $url ), (int) $size );
	}
	$initials = '';
	foreach ( array_slice( preg_split( '/\s+/u', trim( (string) $q['name'] ) ), 0, 2 ) as $part ) {
		$initials .= mb_strtoupper( mb_substr( $part, 0, 1 ) );
	}
	return '<span class="ava" aria-hidden="true">' . esc_html( $initials ) . '</span>';
}

/** "© 2026 Name" line used in footers. */
/** Up to two capital letters of a company for a logo stand-in: the name in «quotes», after the last comma, or the title itself. */
function iluhin_monogram( $title ) {
	$name  = preg_match( '/«([^»]+)»/u', (string) $title, $m ) ? $m[1] : trim( (string) preg_replace( '/^.*,/u', '', (string) $title ) );
	$out   = '';
	foreach ( array_slice( preg_split( '/[\s\-]+/u', $name, -1, PREG_SPLIT_NO_EMPTY ), 0, 2 ) as $word ) {
		$out .= mb_strtoupper( mb_substr( $word, 0, 1 ) );
	}
	return $out;
}

/** About facts ready to print: {age} filled from the birth date, rows without a date dropped. */
function iluhin_about_facts() {
	$s   = iluhin_get( 'about' );
	$out = array();
	foreach ( (array) $s['facts'] as $f ) {
		if ( 'фриланс' === mb_strtolower( trim( $f['label'] ) ) ) {
			continue; // shown as the status badge, iluhin_freelance_badge()
		}
		if ( false !== strpos( $f['value'], '{age}' ) ) {
			$age = iluhin_age( isset( $s['birth'] ) ? $s['birth'] : '' );
			if ( '' === $age ) {
				continue;
			}
			$f['value'] = str_replace( '{age}', $age, $f['value'] );
		}
		$out[] = $f;
	}
	return $out;
}

/** Id of the published privacy policy page from Contacts settings, 0 if none. */
function iluhin_privacy_page() {
	$url = iluhin_get( 'contact', 'privacy_url' );
	$id  = $url ? url_to_postid( iluhin_url( $url ) ) : 0;
	return $id && 'publish' === get_post_status( $id ) ? (int) $id : 0;
}

/** Freelance status badge: a quiet pill with a live dot when open to projects. */
function iluhin_freelance_badge() {
	$s  = iluhin_get( 'about' );
	$on = 'off' !== ( isset( $s['freelance'] ) ? $s['freelance'] : 'on' );
	return sprintf(
		'<p class="avail avail--%s glass"><span class="avail__dot" aria-hidden="true"></span><small>Фриланс</small><b>%s</b></p>',
		$on ? 'on' : 'off',
		esc_html( $on ? $s['freelance_on'] : $s['freelance_off'] )
	);
}

/** Russian plural: iluhin_plural( 3, 'год', 'года', 'лет' ) gives "года". */
function iluhin_plural( $n, $one, $few, $many ) {
	$n  = abs( (int) $n ) % 100;
	$n1 = $n % 10;
	if ( $n > 10 && $n < 20 ) {
		return $many;
	}
	if ( 1 === $n1 ) {
		return $one;
	}
	return ( $n1 > 1 && $n1 < 5 ) ? $few : $many;
}

/** Full years since a Y-m-d date in the site's time zone, as "34 года"; empty for a missing date. */
function iluhin_age( $birth ) {
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', (string) $birth, $m ) ) {
		return '';
	}
	$now = current_datetime();
	$age = (int) $now->format( 'Y' ) - (int) $m[1] - ( $now->format( 'md' ) < $m[2] . $m[3] ? 1 : 0 );
	return $age >= 0 ? $age . ' ' . iluhin_plural( $age, 'год', 'года', 'лет' ) : '';
}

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
	// The "leave a review" card in the reviews grid preselects this topic.
	if ( iluhin_get( 'reviews', 'enabled' ) && iluhin_get( 'reviews', 'cta_title' ) ) {
		$topics[] = 'Отзыв';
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
