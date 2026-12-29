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

/** Video URL of a video field: an upload, the theme's file from assets/video, or '' when switched off (-1). */
function iluhin_video( $value, $default = '' ) {
	if ( (int) $value > 0 ) {
		$url = wp_get_attachment_url( (int) $value );
		if ( $url ) {
			return $url;
		}
	}
	return (int) $value < 0 || ! $default ? '' : ILUHIN_URI . '/assets/video/' . basename( $default );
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
		'more'    => 'Загружаю ещё',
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
function iluhin_panel_open( $key, $class = '', $projects = array() ) {
	$sec = iluhin_get( $key );
	$img = iluhin_field_image( $key, 'card_image', 'iluhin-card' );
	?>
	<section class="panel <?php echo esc_attr( $class ); ?>" id="<?php echo esc_attr( $key ); ?>">
		<div class="split">
			<figure class="card">
				<?php
				$fields = iluhin_schema()[ $key ]['fields'];
				$video  = iluhin_video( isset( $sec['card_video'] ) ? $sec['card_video'] : 0, $fields['card_video']['default'] );
				// the theme's own sample ships with a still of its first frame; an upload shows its own first frame
				$poster = 0 < (int) ( isset( $sec['card_video'] ) ? $sec['card_video'] : 0 ) ? '' : preg_replace( '/\.mp4$/', '.webp', $video );
				?>
				<?php if ( ! empty( $sec['card_scene'] ) ) : ?>
					<?php get_template_part( 'template-parts/card-scene', null, array( 'panel' => $key ) ); ?>
				<?php elseif ( $video ) : ?>
					<video src="<?php echo esc_url( $video ); ?>#t=0.001"<?php echo $poster ? ' poster="' . esc_url( $poster ) . '"' : ''; ?> muted loop playsinline preload="metadata" aria-hidden="true" data-card-video></video>
				<?php else : ?>
					<img src="<?php echo esc_url( $img ); ?>" alt="" loading="lazy" decoding="async">
				<?php endif; ?>
				<figcaption class="glass"><span></span><h2><?php echo iluhin_kses_inline( $sec['card_title'], 'format' ); ?></h2></figcaption>
			</figure>
			<div class="body">
				<div class="head"><h3><?php echo iluhin_kses_inline( $sec['heading'], 'format' ); ?></h3></div>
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
		if ( 'фриланс' === mb_strtolower( trim( wp_strip_all_tags( $f['label'] ) ) ) ) {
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
		'<p class="avail avail--%s avail--%s"><span class="avail__dot" aria-hidden="true"></span><span class="avail__t"><small>Фриланс</small><b>%s</b></span></p>',
		$on ? 'on' : 'off',
		esc_attr( isset( $s['freelance_look'] ) ? $s['freelance_look'] : 'pill' ),
		iluhin_kses_inline( $on ? $s['freelance_on'] : $s['freelance_off'], 'format' )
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

/** Side of the blog sidebar on this page, 'left' or 'right', or '' when there is none. */
function iluhin_blog_side() {
	// posts have their own setting, the blog list, rubrics and search share the other
	$side = iluhin_get( 'blog', is_singular( 'post' ) ? 'sidebar_post' : 'sidebar' );
	if ( ! in_array( $side, array( 'left', 'right' ), true ) ) {
		return '';
	}
	if ( is_singular( 'post' ) ) {
		return $side;
	}
	return is_home() || is_search() || is_category() || is_tag() || is_date() || is_author() || is_page_template( 'page-blog.php' ) || is_page( 'blog' ) ? $side : '';
}

/** Opens the two-column blog layout when this page has a sidebar. */
function iluhin_blog_open() {
	$side = iluhin_blog_side();
	if ( $side ) {
		printf( '<div class="blay blay--%s"><div class="blay__main">', esc_attr( $side ) );
	}
}

/** Closes the layout opened by iluhin_blog_open() and prints the sidebar. */
function iluhin_blog_close() {
	if ( iluhin_blog_side() ) {
		echo '</div>';
		get_template_part( 'template-parts/blog-sidebar' );
		echo '</div>';
	}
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

/**
 * One resume contact tile from a "resume.ways" row: array( icon, label, shown text, link ), or null
 * when the row has nothing to show. A missing link is built from the value for mail, phone,
 * WhatsApp, Telegram and site.
 */
/** Resume contacts when none are set: phone, mail and Telegram from the Contacts settings, as "resume.ways" rows. */
function iluhin_resume_default_ways() {
	$c    = iluhin_get( 'contact' );
	$rows = array();
	if ( $c['phone'] ) {
		$rows[] = array( 'kind' => 'phone', 'value' => $c['phone'], 'label' => '', 'link' => '' );
	}
	if ( $c['email'] ) {
		$rows[] = array( 'kind' => 'email', 'value' => $c['email'], 'label' => '', 'link' => '' );
	}
	if ( $c['telegram'] ) {
		$tg     = preg_match( '~t(?:elegram)?\.me/([A-Za-z0-9_]{3,})~', $c['telegram'], $m ) ? '@' . $m[1] : '';
		$rows[] = array( 'kind' => 'telegram', 'value' => $tg, 'label' => '', 'link' => $c['telegram'] );
	}
	return $rows;
}

function iluhin_resume_way( $row ) {
	$kinds = iluhin_resume_ways();
	$kind  = isset( $row['kind'] ) && isset( $kinds[ $row['kind'] ] ) ? $row['kind'] : 'link';
	$value = trim( (string) ( isset( $row['value'] ) ? $row['value'] : '' ) );
	$link  = trim( (string) ( isset( $row['link'] ) ? $row['link'] : '' ) );
	$label = trim( (string) ( isset( $row['label'] ) ? $row['label'] : '' ) );
	$nums  = preg_replace( '/\D+/', '', $value );
	if ( '' === $link && '' !== $value ) {
		if ( 'email' === $kind && is_email( $value ) ) {
			$link = 'mailto:' . $value;
		} elseif ( 'phone' === $kind && $nums ) {
			$link = 'tel:+' . $nums;
		} elseif ( 'whatsapp' === $kind && $nums ) {
			$link = 'https://wa.me/' . $nums;
		} elseif ( 'telegram' === $kind && preg_match( '/^@?([A-Za-z0-9_]{3,})$/', $value, $m ) ) {
			$link = 'https://t.me/' . $m[1];
		} elseif ( preg_match( '~^(https?://)?([a-z0-9-]+\.)+[a-z]{2,}(/\S*)?$~i', $value, $m ) ) {
			$link = ( $m[1] ? '' : 'https://' ) . $value;
		}
	}
	if ( '' === $link ) {
		return null;
	}
	if ( '' === $value ) {
		$value = (string) wp_parse_url( $link, PHP_URL_HOST );
	}
	return array( $kinds[ $kind ][1], '' !== $label ? $label : $kinds[ $kind ][0], '' !== $value ? $value : $link, $link );
}
