<?php
/** Additional ILUHIN shortcodes. Dates use the site's timezone. */
defined( 'ABSPATH' ) || exit;

function ilus_extra_tags() {
	return array( 'pricing', 'plan', 'countdown', 'schedule', 'goal', 'qr', 'compare', 'expand', 'related', 'code' );
}

function ilus_extra_assets() {
	ilus_assets();
	wp_enqueue_style( 'ilus-extras', ILUS_URI . '/assets/extras.css', array( 'iluhin-shortcodes' ), ilus_ver( 'assets/extras.css' ) );
}

function ilus_extra_error( $message ) {
	return current_user_can( 'edit_posts' ) ? '<p class="ilus-error">' . esc_html( $message ) . '</p>' : '';
}

function ilus_time_value( $value ) {
	$value = str_replace( 'T', ' ', trim( $value ) );
	$date  = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $value, wp_timezone() );
	return $date && $date->format( 'Y-m-d H:i' ) === $value ? $date->getTimestamp() : false;
}

function ilus_schedule( $atts, $content = '' ) {
	$a = shortcode_atts( array( 'start' => '', 'end' => '', 'fallback' => '' ), $atts );
	$from = '' === $a['start'] ? 0 : ilus_time_value( $a['start'] );
	$to = '' === $a['end'] ? PHP_INT_MAX : ilus_time_value( $a['end'] );
	if ( false === $from || false === $to || $to <= $from || ( ! $a['start'] && ! $a['end'] ) ) {
		return ilus_extra_error( 'Проверьте начало и конец показа.' );
	}
	$now = time();
	return $now >= $from && $now < $to ? ilus_quote_content( $content ) : esc_html( $a['fallback'] );
}

function ilus_countdown( $atts ) {
	$a = shortcode_atts( array( 'end' => '', 'title' => 'До завершения акции', 'done' => 'Акция завершена' ), $atts );
	$end = ilus_time_value( $a['end'] );
	if ( false === $end ) {
		return ilus_extra_error( 'Укажите дату и время окончания.' );
	}
	ilus_extra_assets();
	if ( $end <= time() ) {
		return esc_html( $a['done'] );
	}
	wp_enqueue_script( 'ilus-clock', ILUS_URI . '/assets/clock.js', array(), ilus_ver( 'assets/clock.js' ), true );
	return sprintf( '<div class="ilus-clock" data-end="%d" data-done="%s"><strong>%s</strong><div role="timer">%s</div></div>',
		$end, esc_attr( $a['done'] ), esc_html( $a['title'] ), esc_html( wp_date( 'd.m.Y H:i', $end ) ) );
}

function ilus_goal( $atts ) {
	$a = shortcode_atts( array( 'title' => 'Прогресс', 'value' => '65', 'max' => '100', 'unit' => '', 'color' => '' ), $atts );
	$total = ilus_int( $a['max'], 1, 1000000000, 100 );
	$value = ilus_int( $a['value'], 0, 1000000000, 0 );
	$pct = round( $value / $total * 100, 1 );
	ilus_extra_assets();
	return sprintf( '<div class="ilus-goal"%s><strong>%s</strong><b>%s%%</b><progress aria-label="%s" max="%d" value="%d"></progress><small>%s из %s %s</small></div>',
		ilus_style( array( '--goal' => ilus_color( $a['color'] ) ) ), esc_html( $a['title'] ), esc_html( str_replace( '.', ',', (string) $pct ) ),
		esc_attr( $a['title'] ), $total, min( $total, $value ), number_format( $value, 0, ',', ' ' ), number_format( $total, 0, ',', ' ' ), esc_html( $a['unit'] ) );
}

function ilus_pricing( $atts, $content = '' ) {
	ilus_extra_assets();
	// Only the plan tags are direct children, so wpautop cannot leave stray grid items.
	preg_match_all( '/' . get_shortcode_regex( array( 'ilu_plan' ) ) . '/s', (string) $content, $matches, PREG_SET_ORDER );
	$html = '';
	foreach ( $matches as $match ) {
		$html .= ilus_plan( shortcode_parse_atts( $match[3] ), $match[5] ?? '' );
	}
	return $html ? '<div class="ilus-pricing">' . $html . '</div>' : ilus_extra_error( 'Добавьте тариф.' );
}

function ilus_plan( $atts, $content = '' ) {
	$a = shortcode_atts( array( 'title' => 'Тариф', 'price' => '', 'badge' => '', 'url' => '', 'button' => 'Выбрать' ), $atts );
	ilus_extra_assets();
	$badge = $a['badge'] ? '<span>' . esc_html( $a['badge'] ) . '</span>' : '';
	$button = $a['button'] && esc_url( $a['url'] ) ? '<a href="' . esc_url( $a['url'] ) . '">' . esc_html( $a['button'] ) . '</a>' : '';
	return '<div class="ilus-plan' . ( $badge ? ' is-featured' : '' ) . '">' . $badge . '<strong>' . esc_html( $a['title'] ) . '</strong><b>' . esc_html( $a['price'] ) . '</b><div>' . ilus_quote_content( $content ) . '</div>' . $button . '</div>';
}

function ilus_expand( $atts, $content = '' ) {
	$a = shortcode_atts( array( 'intro' => '', 'more' => 'Читать дальше', 'less' => 'Свернуть' ), $atts );
	ilus_extra_assets();
	return '<div class="ilus-expand"><p>' . esc_html( $a['intro'] ) . '</p><details><summary><span>' . esc_html( $a['more'] ?: 'Читать дальше' ) . '</span><span>' . esc_html( $a['less'] ?: 'Свернуть' ) . '</span></summary><div>' . ilus_quote_content( $content ) . '</div></details></div>';
}

function ilus_qr( $atts ) {
	$a = shortcode_atts( array( 'url' => '', 'size' => '168', 'caption' => 'Открыть ссылку' ), $atts );
	$url = esc_url_raw( $a['url'], array( 'http', 'https' ) );
	if ( ! preg_match( '~^https?://~i', $url ) || strlen( $url ) > 1000 ) {
		return ilus_extra_error( 'Укажите полную ссылку HTTP или HTTPS до 1000 байт.' );
	}
	ilus_extra_assets();
	wp_enqueue_script( 'ilus-qr', ILUS_URI . '/assets/qr.js', array(), ilus_ver( 'assets/qr.js' ), true );
	return sprintf( '<a class="ilus-qr" href="%s" data-size="%d"><span>%s</span></a>', esc_url( $url ), ilus_int( $a['size'], 100, 480, 168 ), esc_html( $a['caption'] ?: $url ) );
}

function ilus_compare( $atts ) {
	$a = shortcode_atts( array( 'before' => '', 'after' => '', 'left' => 'До', 'right' => 'После', 'position' => '50' ), $atts );
	$pos = ilus_int( $a['position'], 0, 100, 50 );
	$images = '';
	foreach ( array( 'before' => 'left', 'after' => 'right' ) as $key => $label ) {
		$v = $a[ $key ];
		$url = is_numeric( $v ) ? wp_get_attachment_image_url( (int) $v, 'large' ) : $v;
		if ( ! $v && ! $a['before'] && ! $a['after'] ) {
			$url = ILUS_URI . '/assets/' . $key . '.svg';
		}
		if ( ! $url || ! esc_url( $url ) ) {
			return ilus_extra_error( 'Выберите обе картинки для сравнения.' );
		}
		$images .= '<img loading="lazy" src="' . esc_url( $url ) . '" alt="' . esc_attr( $a[ $label ] ) . '">';
	}
	ilus_extra_assets();
	wp_enqueue_script( 'ilus-compare', ILUS_URI . '/assets/compare.js', array(), ilus_ver( 'assets/compare.js' ), true );
	return '<div class="ilus-compare" style="--split:' . $pos . '%">' . $images . '<span>' . esc_html( $a['left'] ) . '</span><span>' . esc_html( $a['right'] ) . '</span><i aria-hidden="true"></i><input aria-label="Граница сравнения" type="range" min="0" max="100" value="' . $pos . '"></div>';
}

function ilus_related( $atts ) {
	$a = shortcode_atts( array( 'title' => 'Читайте также', 'limit' => '3', 'by' => 'category', 'photos' => 'yes' ), $atts );
	$id = is_singular( 'post' ) ? get_queried_object_id() : 0;
	$args = array( 'post_type' => 'post', 'post_status' => 'publish', 'has_password' => false, 'numberposts' => ilus_int( $a['limit'], 1, 9, 3 ), 'post__not_in' => $id ? array( $id ) : array(), 'suppress_filters' => false );
	if ( $id && 'latest' !== $a['by'] ) {
		$tags = 'tag' === $a['by'];
		$terms = wp_get_post_terms( $id, $tags ? 'post_tag' : 'category', array( 'fields' => 'ids' ) );
		if ( is_wp_error( $terms ) || ! $terms ) {
			return '';
		}
		$args[ $tags ? 'tag__in' : 'category__in' ] = $terms;
	}
	$posts = get_posts( $args );
	if ( ! $posts ) {
		return wp_doing_ajax() ? ilus_extra_error( 'Нет опубликованных записей для примера.' ) : '';
	}
	ilus_extra_assets();
	$out = '';
	foreach ( $posts as $item ) {
		$thumb = ilus_yes( $a['photos'] ) ? get_the_post_thumbnail( $item, 'thumbnail', array( 'alt' => '' ) ) : '';
		$out .= '<a href="' . esc_url( get_permalink( $item ) ) . '">' . $thumb . '<span>' . esc_html( get_the_title( $item ) ?: 'Без названия' ) . '</span></a>';
	}
	return '<aside class="ilus-related"><strong>' . esc_html( $a['title'] ) . '</strong>' . $out . '</aside>';
}
