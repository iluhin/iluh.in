<?php
/**
 * ILUHIN TOOLS module "Работы" (required): the portfolio post type with its categories and the
 * "О работе" details (release, plan, client, state, link), edited in a box next to the editor.
 * Names match the previous theme, so old works and their /portfolio/ addresses stay as they are.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

/** Works: keeps the /portfolio/ URLs of the previous theme. */
add_action(
	'init',
	function () {
		register_post_type(
			'portfolio',
			array(
				'labels'        => array(
					'name'          => 'Работы',
					'singular_name' => 'Работа',
					'add_new'       => 'Добавить работу',
					'add_new_item'  => 'Новая работа',
					'edit_item'     => 'Редактировать работу',
					'all_items'     => 'Все работы',
					'menu_name'     => 'Работы',
				),
				'public'        => true,
				'has_archive'   => true,
				'rewrite'       => array( 'slug' => 'portfolio' ),
				'menu_icon'     => 'dashicons-format-gallery',
				'menu_position' => 4,
				'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
				'show_in_rest'  => true,
			)
		);
		// Same taxonomy name as the previous theme, so the old "Фото / Сайты / Ремонт" terms come back as they are.
		register_taxonomy(
			'portfolio_categories',
			'portfolio',
			array(
				'labels'            => array(
					'name'          => 'Категории работ',
					'singular_name' => 'Категория работ',
					'menu_name'     => 'Категории',
					'add_new_item'  => 'Новая категория',
					'edit_item'     => 'Редактировать категорию',
					'all_items'     => 'Все категории',
				),
				'hierarchical'      => true,
				'public'            => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => array( 'slug' => 'portfolio-category' ),
			)
		);
	}
);

const ILUHIN_WORK_META = '_iluhin_work';

/** Detail fields: key => array( label, placeholder, input type ). Every value is stored as a string. */
function iluhin_work_fields() {
	return array(
		'kind'    => array( 'Тип работы', '', 'kind' ),
		// placeholders say "например" so an empty field is never mistaken for a filled one
		'release' => array( 'Релиз', 'например: март 2016', 'text' ),
		'tariff'  => array( 'Тариф', 'например: Базовый', 'text' ),
		'client'  => array( 'Клиент', 'например: ООО «Ромашка»', 'text' ),
		'state'   => array( 'Состояние', 'например: Работает', 'text' ),
		'stack'   => array( 'Технологии', 'например: WordPress, PHP, Figma', 'text' ),
		'link'    => array( 'Ссылка', 'https://', 'url' ),
		'link2'   => array( 'Вторая ссылка', 'например: Google Play', 'url' ),
		'archive' => array( 'Архивная копия', 'https://web.archive.org/web/…', 'archive' ),
		'gallery' => array( 'Галерея', '', 'gallery' ),
	);
}

/** Kinds of work: each has its own showcase on the work page; '' picks it by the category. */
function iluhin_work_kinds() {
	return array(
		''      => 'По категории',
		'photo' => 'Фото',
		'site'  => 'Сайт',
		'app'   => 'Приложение',
		'other' => 'Другое',
	);
}

/** Stored details of a work, every key present. */
function iluhin_work_meta( $post_id ) {
	$raw = get_post_meta( $post_id, ILUHIN_WORK_META, true );
	$out = array();
	foreach ( array_keys( iluhin_work_fields() ) as $key ) {
		$val         = is_array( $raw ) && isset( $raw[ $key ] ) ? (string) $raw[ $key ] : '';
		// the first import took the old theme's field references ("field_605b…") for values
		$out[ $key ] = preg_match( '~^(https?://)?field_[0-9a-f]{6,}/?$~i', $val ) ? '' : $val;
	}
	return $out;
}

/** A posted detail value made safe for its input type. */
function iluhin_work_clean( $type, $value ) {
	switch ( $type ) {
		case 'url':
			return esc_url_raw( trim( $value ), array( 'http', 'https' ) );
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

/**
 * Date and site address of a Wayback Machine snapshot link, or null for any other address.
 * "ts" is the 4 to 14 digit timestamp, "url" the archived address.
 */
function iluhin_wayback_parse( $url ) {
	if ( ! preg_match( '~^https?://web\.archive\.org/web/(\d{4,14})[a-z_]*/(.+)$~i', (string) $url, $m ) ) {
		return null;
	}
	$site = preg_match( '~^https?://~i', $m[2] ) ? $m[2] : 'http://' . $m[2];
	return array( 'ts' => $m[1], 'url' => $site );
}

add_action(
	'add_meta_boxes_portfolio',
	function () {
		add_meta_box( 'iluhin-work', 'О работе', 'iluhin_work_box', 'portfolio', 'side', 'high' );
	}
);

function iluhin_work_box( $post ) {
	$meta = iluhin_work_meta( $post->ID );
	wp_nonce_field( 'iluhin_work_save', 'iluhin_work_nonce' );
	echo '<p style="margin-top:0;color:#646970">Показываются на странице работы и во всплывающей карточке. Пустые строки скрыты.</p>';
	$label = '<label for="iluhin-work-%1$s" style="display:block;font-weight:600;margin-bottom:4px">%2$s</label>';
	foreach ( iluhin_work_fields() as $key => $field ) {
		echo '<p>';
		printf( $label, esc_attr( $key ), esc_html( $field[0] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- format is a literal
		if ( 'kind' === $field[2] ) {
			echo '<select class="widefat" id="iluhin-work-kind" name="iluhin_work[kind]">';
			foreach ( iluhin_work_kinds() as $value => $name ) {
				printf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( $meta['kind'], $value, false ), esc_html( $name ) );
			}
			echo '</select><span style="display:block;margin-top:4px;color:#646970">От типа зависит верх страницы: фото крупно, сайт в окне браузера, приложение в телефонах.</span>';
		} elseif ( 'gallery' === $field[2] ) {
			iluhin_work_gallery_field( $meta['gallery'] );
		} elseif ( 'archive' === $field[2] ) {
			iluhin_work_archive_field( $meta['archive'] );
		} else {
			printf(
				'<input class="widefat" id="iluhin-work-%1$s" type="%2$s" name="iluhin_work[%1$s]" value="%3$s" placeholder="%4$s"%5$s>',
				esc_attr( $key ),
				esc_attr( $field[2] ),
				esc_attr( $meta[ $key ] ),
				esc_attr( $field[1] ),
				'state' === $key ? ' list="iluhin-work-states"' : ''
			);
		}
		echo '</p>';
	}
	echo '<datalist id="iluhin-work-states"><option value="Работает"><option value="Архивный"><option value="В разработке"><option value="На поддержке"></datalist>';
}

/**
 * Archive copy: an address of the site's copy, with a button that asks the Wayback Machine for the copy
 * closest to the release date (the site as it was handed over). The search runs in the editor's browser.
 */
function iluhin_work_archive_field( $value ) {
	printf( '<input class="widefat" id="iluhin-work-archive" type="url" name="iluhin_work[archive]" value="%s" placeholder="https://web.archive.org/web/…">', esc_attr( $value ) );
	echo '<span style="display:flex;align-items:center;gap:8px;margin-top:6px"><button type="button" class="button" id="iluhin-work-find">Найти в архиве</button><span id="iluhin-work-found" style="color:#646970" aria-live="polite"></span></span>';
	echo '<span style="display:block;margin-top:4px;color:#646970">Для сайтов, которые больше не работают: на странице работы его можно будет открыть таким, каким он был. Ищется копия, ближайшая к дате релиза; адрес сайта берётся из «Ссылки».</span>';
	?>
	<script>
	( () => {
		const months = [ 'янв', 'фев', 'мар', 'апр', 'мая', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек' ];
		const out = document.getElementById( 'iluhin-work-archive' ), say = document.getElementById( 'iluhin-work-found' );
		// "март 2016" -> 20160315; a year alone -> the middle of it
		const stamp = ( text ) => {
			const year = ( text.match( /(19|20)\d{2}/ ) || [] )[ 0 ];
			if ( ! year ) return '';
			const low = text.toLowerCase(), m = months.findIndex( ( x ) => low.includes( x ) || ( 'мая' === x && low.includes( 'май' ) ) );
			return year + ( m < 0 ? '0701' : String( m + 1 ).padStart( 2, '0' ) + '15' );
		};
		// old copies kept on drive hosts had the site's own address in the path: .../sites/example.ru
		const site = ( link ) => {
			try {
				const u = new URL( link );
				const kept = u.pathname.match( /\/sites\/([^/]+\.[a-z]{2,})/i );
				return kept && /drv\.tw$/.test( u.hostname ) ? kept[ 1 ] : u.hostname + u.pathname.replace( /\/$/, '' );
			} catch ( e ) {
				return '';
			}
		};
		document.getElementById( 'iluhin-work-find' ).addEventListener( 'click', async () => {
			const addr = site( document.getElementById( 'iluhin-work-link' ).value.trim() );
			if ( ! addr ) { say.textContent = 'Сначала заполните «Ссылку»'; return; }
			say.textContent = 'Ищу…';
			try {
				const when = stamp( document.getElementById( 'iluhin-work-release' ).value );
				const res = await fetch( 'https://archive.org/wayback/available?url=' + encodeURIComponent( addr ) + ( when ? '&timestamp=' + when : '' ) );
				const snap = ( await res.json() ).archived_snapshots?.closest;
				if ( ! snap?.available ) { say.textContent = 'В архиве нет копий ' + addr; return; }
				out.value = snap.url.replace( /^http:/, 'https:' );
				const t = snap.timestamp;
				say.textContent = 'Копия от ' + t.slice( 6, 8 ) + '.' + t.slice( 4, 6 ) + '.' + t.slice( 0, 4 ) + ' — сохраните работу';
			} catch ( e ) {
				say.textContent = 'Архив не ответил, попробуйте позже';
			}
		} );
	} )();
	</script>
	<?php
}

/** Picture picker for the gallery: ids in a hidden input, thumbnails below, the media library to choose. */
function iluhin_work_gallery_field( $value ) {
	wp_enqueue_media();
	$ids = array_filter( array_map( 'absint', explode( ',', $value ) ) );
	echo '<input type="hidden" id="iluhin-work-gallery" name="iluhin_work[gallery]" value="' . esc_attr( implode( ',', $ids ) ) . '">';
	echo '<span id="iluhin-work-shots" style="display:grid;grid-template-columns:repeat(4,1fr);gap:4px">';
	foreach ( $ids as $id ) {
		echo wp_get_attachment_image( $id, 'thumbnail', false, array( 'style' => 'width:100%;height:auto;aspect-ratio:1;object-fit:cover;border-radius:3px' ) );
	}
	echo '</span><span style="display:flex;gap:6px;margin-top:6px"><button type="button" class="button" id="iluhin-work-pick">Выбрать фото</button>';
	echo '<button type="button" class="button-link" id="iluhin-work-clear"' . ( $ids ? '' : ' hidden' ) . '>Очистить</button></span>';
	echo '<span style="display:block;margin-top:4px;color:#646970">Скриншоты или фото после обложки, в выбранном порядке. Пусто: берутся картинки, загруженные в эту работу.</span>';
	?>
	<script>
	( () => {
		const input = document.getElementById( 'iluhin-work-gallery' ), shots = document.getElementById( 'iluhin-work-shots' ), clear = document.getElementById( 'iluhin-work-clear' );
		let frame;
		document.getElementById( 'iluhin-work-pick' ).addEventListener( 'click', () => {
			frame = frame || wp.media( { title: 'Галерея работы', button: { text: 'Готово' }, library: { type: 'image' }, multiple: 'add' } );
			frame.off( 'open select' );
			frame.on( 'open', () => {
				const sel = frame.state().get( 'selection' );
				sel.reset( input.value ? input.value.split( ',' ).map( ( id ) => wp.media.attachment( id ) ) : [] );
			} );
			frame.on( 'select', () => {
				const picked = frame.state().get( 'selection' ).toJSON();
				input.value = picked.map( ( a ) => a.id ).join( ',' );
				shots.replaceChildren( ...picked.map( ( a ) => Object.assign( document.createElement( 'img' ), { src: ( a.sizes.thumbnail || a.sizes.full ).url, alt: '', style: 'width:100%;aspect-ratio:1;object-fit:cover;border-radius:3px' } ) ) );
				clear.hidden = ! picked.length;
			} );
			frame.open();
		} );
		clear.addEventListener( 'click', () => { input.value = ''; shots.replaceChildren(); clear.hidden = true; } );
	} )();
	</script>
	<?php
}

add_action(
	'save_post_portfolio',
	function ( $post_id ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! isset( $_POST['iluhin_work_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['iluhin_work_nonce'] ) ), 'iluhin_work_save' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in  = isset( $_POST['iluhin_work'] ) && is_array( $_POST['iluhin_work'] ) ? wp_unslash( $_POST['iluhin_work'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per key below
		$out = array();
		foreach ( iluhin_work_fields() as $key => $field ) {
			$out[ $key ] = iluhin_work_clean( $field[2], isset( $in[ $key ] ) ? (string) $in[ $key ] : '' );
		}
		if ( array_filter( $out ) ) {
			update_post_meta( $post_id, ILUHIN_WORK_META, $out );
		} else {
			delete_post_meta( $post_id, ILUHIN_WORK_META );
		}
	}
);

/**
 * Which detail an old meta key most likely holds, by its name, or ''.
 * shortcut: guesses by key names because the previous theme's keys are unknown; if it misses, the details are typed in by hand.
 */
function iluhin_work_legacy_key( $meta_key ) {
	$k = strtolower( $meta_key );
	if ( preg_match( '/^_(edit|wp|thumbnail|oembed|iluhin|encloseme|pingme)|^_?field_/', $k ) ) {
		return '';
	}
	$map = array(
		'release' => '/releas|релиз|date_?pub|launch/',
		'tariff'  => '/tarif|тариф|plan|package/',
		'client'  => '/client|customer|клиент|заказчик/',
		'state'   => '/status|state|состоян/',
		'link'    => '/(^|_)(link|url|site|website)($|_)/',
	);
	foreach ( $map as $detail => $re ) {
		if ( preg_match( $re, $k ) ) {
			return $detail;
		}
	}
	return '';
}

/** One-time import of the details the previous theme kept in post meta, for works that have none yet. */
function iluhin_upgrade_work_meta() {
	if ( get_option( 'iluhin_work_meta_v1' ) || ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	update_option( 'iluhin_work_meta_v1', 1, true );
	$ids = get_posts(
		array(
			'post_type'      => 'portfolio',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);
	foreach ( $ids as $id ) {
		if ( get_post_meta( $id, ILUHIN_WORK_META, true ) ) {
			continue;
		}
		$found = array();
		foreach ( get_post_meta( $id ) as $key => $values ) {
			$detail = iluhin_work_legacy_key( $key );
			$value  = isset( $values[0] ) ? trim( wp_strip_all_tags( (string) $values[0] ) ) : '';
			if ( ! $detail || isset( $found[ $detail ] ) || '' === $value || mb_strlen( $value ) > 200 || is_serialized( $value ) ) {
				continue;
			}
			if ( 'link' === $detail ) {
				$value = esc_url_raw( $value, array( 'http', 'https' ) );
			}
			if ( '' !== $value ) {
				$found[ $detail ] = sanitize_text_field( $value );
			}
		}
		if ( $found ) {
			update_post_meta( $id, ILUHIN_WORK_META, $found );
		}
	}
}
add_action( 'admin_init', 'iluhin_upgrade_work_meta' );
