<?php
/**
 * ILUHIN TOOLS module "Работы" (required): the portfolio post type with its categories and the
 * "О работе" details (release, plan, client, state, link), edited in a box next to the editor.
 * Names match the previous theme, so old works and their /portfolio/ addresses stay as they are.
 *
 * Version: 1.5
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

require_once __DIR__ . '/fields.php';
require_once __DIR__ . '/archive-zip.php';

/**
 * Detail fields of a work (see fields.php): each shows for the categories of its groups.
 * Groups: site, app, photo, repair, other. Every value is stored as a string.
 */
function iluhin_work_fields() {
	// placeholders say "например" so an empty field is never mistaken for a filled one
	// software shows only release, client, kind, genre, platforms, its site, three stores and screens; its former fields are retired (see fields.php)
	return array(
		'kind'      => array( 'label' => 'Тип работы', 'type' => 'kind', 'in' => 'site photo repair other' ),
		'release'   => array( 'label' => 'Релиз', 'ph' => 'например: март 2016', 'type' => 'text', 'in' => 'all', 'as' => array( 'photo' => 'Дата съёмки', 'repair' => 'Дата' ) ),
		'client'    => array( 'label' => 'Клиент', 'ph' => 'например: ООО «Ромашка»', 'type' => 'text', 'in' => 'all', 'as' => array( 'photo' => 'Модель или клиент' ) ),
		'tariff'    => array( 'label' => 'Тариф', 'ph' => 'например: Базовый', 'type' => 'text', 'in' => 'site' ),
		'place'     => array( 'label' => 'Место', 'ph' => 'например: Мурманск, студия «Свет»', 'type' => 'text', 'in' => 'photo' ),
		'genre'     => array( 'label' => 'Вид съёмки', 'ph' => 'например: портрет', 'type' => 'text', 'in' => 'photo', 'list' => array( 'Портрет', 'Репортаж', 'Свадьба', 'Предметная', 'Пейзаж', 'Концерт', 'Love story' ) ),
		'gear'      => array( 'label' => 'Техника', 'ph' => 'например: Sony A7 III, 85mm f/1.8', 'type' => 'text', 'in' => 'photo' ),
		'device'    => array( 'label' => 'Устройство', 'ph' => 'например: iPhone 12 Pro', 'type' => 'text', 'in' => 'repair' ),
		'fault'     => array( 'label' => 'Неисправность', 'ph' => 'например: не заряжается', 'type' => 'text', 'in' => 'repair' ),
		'fix'       => array( 'label' => 'Что сделано', 'ph' => 'например: замена разъёма зарядки', 'type' => 'text', 'in' => 'repair' ),
		'term'      => array( 'label' => 'Срок', 'ph' => 'например: 1 день', 'type' => 'text', 'in' => 'repair' ),
		'warranty'  => array( 'label' => 'Гарантия', 'ph' => 'например: 3 месяца', 'type' => 'text', 'in' => 'repair' ),
		'soft'      => array( 'label' => 'Вид софта', 'type' => 'text', 'in' => 'app', 'checks' => true, 'list' => array( 'Игра', 'Приложение', 'Программа', 'Утилита', 'Плагин', 'Расширение браузера', 'Бот', 'Скрипт' ) ),
		'topic'     => array( 'label' => 'Жанр или раздел', 'type' => 'text', 'in' => 'app', 'checks' => true, 'list' => array( 'Стратегия', 'Головоломка', 'Настольная', 'Словесная', 'Аркада', 'Экшен', 'Приключения', 'Ролевая', 'Симулятор', 'Гонки', 'Викторина', 'Карточная', 'Общение', 'Финансы', 'Инструменты', 'Продуктивность', 'Образование', 'Здоровье и спорт', 'Фото и видео', 'Музыка', 'Покупки', 'Еда и напитки', 'Путешествия', 'Бизнес', 'Разработка' ) ),
		'platforms' => array( 'label' => 'Платформы', 'type' => 'text', 'in' => 'app', 'checks' => true, 'list' => array( 'Android', 'iOS', 'HarmonyOS', 'Windows', 'macOS', 'Linux', 'Веб', 'Telegram', 'WordPress' ) ),
		'needs'     => array( 'label' => 'Требования', 'ph' => 'например: Android 8.0 и новее', 'type' => 'text', 'in' => '' ),
		'version'   => array( 'label' => 'Версия', 'ph' => 'например: 2.4', 'type' => 'text', 'in' => '' ),
		'updated'   => array( 'label' => 'Обновлено', 'ph' => 'например: 12.05.2026', 'type' => 'text', 'in' => '' ),
		'size'      => array( 'label' => 'Вес', 'ph' => 'например: 45 МБ', 'type' => 'text', 'in' => '' ),
		'langs'     => array( 'label' => 'Языки', 'ph' => 'например: русский, английский', 'type' => 'text', 'in' => '' ),
		'price'     => array( 'label' => 'Цена', 'ph' => 'например: Бесплатно', 'type' => 'text', 'in' => '', 'list' => array( 'Бесплатно', 'Бесплатно, есть покупки', 'Платно', 'По подписке' ) ),
		'license'   => array( 'label' => 'Лицензия', 'ph' => 'например: MIT', 'type' => 'text', 'in' => '', 'list' => array( 'Проприетарная', 'MIT', 'GPL-3.0', 'Apache-2.0' ) ),
		'age'       => array( 'label' => 'Возраст', 'ph' => 'например: 6+', 'type' => 'text', 'in' => '', 'list' => array( '0+', '6+', '12+', '16+', '18+' ) ),
		'package'   => array( 'label' => 'Имя пакета', 'ph' => 'например: com.example.app', 'type' => 'text', 'in' => '' ),
		'state'     => array( 'label' => 'Состояние', 'ph' => 'например: Работает', 'type' => 'text', 'in' => 'site', 'list' => array( 'Работает', 'Архивный', 'В разработке', 'На поддержке', 'Не работает' ) ),
		'stack'     => array( 'label' => 'Технологии', 'ph' => 'например: WordPress, PHP, Figma', 'type' => 'text', 'in' => 'site' ),
		'link'      => array( 'label' => 'Ссылка', 'ph' => 'https://', 'type' => 'url', 'in' => 'site app other', 'as' => array( 'app' => 'Сайт приложения или игры' ) ),
		'download'  => array( 'label' => 'Скачать файл', 'ph' => 'https://…/app.apk', 'type' => 'url', 'in' => '' ),
		'hash'      => array( 'label' => 'Хэш файла', 'ph' => 'SHA-256, SHA-1 или MD5', 'type' => 'text', 'in' => '' ),
		'gplay'     => array( 'label' => 'Google Play: ID приложения', 'ph' => 'например: com.example.app', 'type' => 'gplay', 'in' => 'app' ),
		'appstore'  => array( 'label' => 'App Store: ID приложения', 'ph' => 'например: 1234567890', 'type' => 'appstore', 'in' => 'app' ),
		'huawei'    => array( 'label' => 'AppGallery: ID приложения', 'ph' => 'например: C100315379', 'type' => 'huawei', 'in' => 'app' ),
		'rustore'   => array( 'label' => 'RuStore', 'ph' => 'https://www.rustore.ru/…', 'type' => 'url', 'in' => '' ),
		'msstore'   => array( 'label' => 'Microsoft Store', 'ph' => 'https://apps.microsoft.com/…', 'type' => 'url', 'in' => '' ),
		'steam'     => array( 'label' => 'Steam', 'ph' => 'https://store.steampowered.com/…', 'type' => 'url', 'in' => '' ),
		'itch'      => array( 'label' => 'itch.io', 'ph' => 'https://….itch.io/…', 'type' => 'url', 'in' => '' ),
		'github'    => array( 'label' => 'GitHub', 'ph' => 'https://github.com/…', 'type' => 'url', 'in' => '' ),
		'album'     => array( 'label' => 'Полный альбом', 'ph' => 'https://', 'type' => 'url', 'in' => 'photo' ),
		'link2'     => array( 'label' => 'Вторая ссылка', 'ph' => 'https://', 'type' => 'url', 'in' => 'site other' ),
		'archive'   => array( 'label' => 'Архивная копия', 'ph' => 'https://web.archive.org/web/…', 'type' => 'archive', 'in' => 'site' ),
		'gallery'   => array( 'label' => 'Галерея', 'type' => 'gallery', 'in' => 'all', 'as' => array( 'repair' => 'Фото до и после', 'app' => 'Экраны' ) ),
	);
}

/** Words in a category's name or address that put it in a group of fields. */
function iluhin_work_rules() {
	return array(
		'photo'  => 'photo|foto|фото',
		'site'   => 'web|site|sajt|сайт|лендинг',
		'app'    => 'app|mobile|prilozh|приложен|soft|софт|програм|program|game|игр',
		'repair' => 'repair|remont|ремонт',
	);
}

/** Groups of fields a work shows: by its categories, plus the kind picked by hand. */
function iluhin_work_groups( $post_id ) {
	$groups = iluhin_field_post_groups( $post_id, 'portfolio_categories', iluhin_work_rules() );
	$kind   = (string) iluhin_work_meta( $post_id )['kind'];
	if ( '' !== $kind && ! in_array( $kind, $groups, true ) ) {
		$groups = array_values( array_diff( array_merge( array( $kind ), $groups ), 'other' === $kind ? array() : array( 'other' ) ) );
	}
	return $groups;
}

/** Kinds of work: each has its own showcase on the work page; '' picks it by the category. */
function iluhin_work_kinds() {
	return array(
		''      => 'По категории',
		'photo' => 'Фото',
		'site'  => 'Сайт',
		'app'   => 'Софт (приложение, игра)',
		'other' => 'Другое',
	);
}

/** Stored details of a work, every key present. */
function iluhin_work_meta( $post_id ) {
	$out = iluhin_field_values( $post_id, ILUHIN_WORK_META, iluhin_work_fields() );
	foreach ( $out as $key => $val ) {
		// the first import took the old theme's field references ("field_605b…") for values
		$out[ $key ] = preg_match( '~^(https?://)?field_[0-9a-f]{6,}/?$~i', $val ) ? '' : $val;
	}
	return $out;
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
	foreach ( array_keys( iluhin_stores() ) as $store ) {
		$meta[ $store ] = iluhin_store_id( $store, $meta[ $store ] );
	}
	wp_nonce_field( 'iluhin_work_save', 'iluhin_work_nonce' );
	echo '<div id="iluhin-work-box">';
	echo '<p style="margin-top:0;color:#646970">Показываются на странице работы и во всплывающей карточке. Пустые строки скрыты. Поля меняются по отмеченной категории.</p>';
	iluhin_field_rows(
		iluhin_work_fields(),
		$meta,
		'iluhin_work',
		static function ( $key, $field, $value ) {
			if ( 'kind' === $field['type'] ) {
				echo '<select class="widefat" id="iluhin_work-kind" name="iluhin_work[kind]">';
				foreach ( iluhin_work_kinds() as $kind => $name ) {
					printf( '<option value="%s"%s>%s</option>', esc_attr( $kind ), selected( $value, $kind, false ), esc_html( $name ) );
				}
				echo '</select><span style="display:block;margin-top:4px;color:#646970">От типа зависит верх страницы: фото крупно, сайт в окне браузера, приложение в телефонах.</span>';
			} elseif ( 'gallery' === $field['type'] ) {
				iluhin_work_gallery_field( $value );
			} elseif ( 'archive' === $field['type'] ) {
				iluhin_work_archive_field( $value );
			} else {
				return false;
			}
			return true;
		}
	);
	echo '</div>';
	iluhin_field_toggle( 'iluhin-work-box', 'portfolio_categories', 'portfolio_categories', iluhin_work_rules(), 'iluhin_work-kind' );
}

/**
 * Archive copy: an address of the site's copy, with a button that asks the Wayback Machine for the copy
 * closest to the release date (the site as it was handed over). The search runs in the editor's browser.
 */
function iluhin_work_archive_field( $value ) {
	printf( '<input class="widefat" id="iluhin_work-archive" type="url" name="iluhin_work[archive]" value="%s" placeholder="https://web.archive.org/web/…">', esc_attr( $value ) );
	echo '<span style="display:flex;align-items:center;gap:8px;margin-top:6px"><button type="button" class="button" id="iluhin-work-find">Найти в архиве</button><span id="iluhin-work-found" style="color:#646970" aria-live="polite"></span></span>';
	echo '<span style="display:block;margin-top:4px;color:#646970">Для сайтов, которые больше не работают: на странице работы его можно будет открыть таким, каким он был. Ищется копия, ближайшая к дате релиза; адрес сайта берётся из «Ссылки».</span>';
	iluhin_work_zip_field( get_the_ID() );
	?>
	<script>
	( () => {
		const months = [ 'янв', 'фев', 'мар', 'апр', 'мая', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек' ];
		const out = document.getElementById( 'iluhin_work-archive' ), say = document.getElementById( 'iluhin-work-found' );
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
			const addr = site( document.getElementById( 'iluhin_work-link' ).value.trim() );
			if ( ! addr ) { say.textContent = 'Сначала заполните «Ссылку»'; return; }
			say.textContent = 'Ищу…';
			try {
				const when = stamp( document.getElementById( 'iluhin_work-release' ).value );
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

/**
 * Own copy of the site: a ZIP from the media library, unpacked when the work is saved. Shown before the
 * Wayback copy on the work page, in its built-in browser.
 */
function iluhin_work_zip_field( $post_id ) {
	wp_enqueue_media();
	$z   = get_post_meta( $post_id, ILUHIN_WORK_ZIP_META, true );
	$z   = is_array( $z ) ? $z : array();
	$att = isset( $z['att'] ) ? (int) $z['att'] : 0;
	$zip = iluhin_work_zip( $post_id );
	echo '<span style="display:block;margin-top:12px;padding-top:10px;border-top:1px solid #dcdcde;font-weight:600">Свой архив сайта (ZIP)</span>';
	printf( '<input type="hidden" id="iluhin-work-zip" name="iluhin_work_zip" value="%d">', esc_attr( $att ) );
	echo '<span id="iluhin-work-zip-name" style="display:block;margin:4px 0;word-break:break-all">' . esc_html( $att ? basename( (string) get_attached_file( $att ) ) : 'Не выбран' ) . '</span>';
	if ( ! empty( $z['error'] ) ) {
		echo '<span style="display:block;color:#b32d2e">' . esc_html( $z['error'] ) . '</span>';
	} elseif ( $zip ) {
		printf(
			'<span style="display:block;color:#646970">Распаковано: %s, %s. <a href="%s" target="_blank" rel="noopener">Посмотреть</a></span>',
			esc_html( sprintf( _n( '%d файл', '%d файлов', $zip['files'] ), $zip['files'] ) ),
			esc_html( size_format( $zip['bytes'] ) ),
			esc_url( $zip['url'] )
		);
	}
	echo '<span style="display:flex;gap:6px;margin-top:6px"><button type="button" class="button" id="iluhin-work-zip-pick">Загрузить ZIP</button>';
	echo '<button type="button" class="button-link" id="iluhin-work-zip-clear"' . ( $att ? '' : ' hidden' ) . '>Убрать</button></span>';
	echo '<span style="display:block;margin-top:4px;color:#646970">Папка сайта в ZIP с index.html. Распакуется при сохранении работы. Остаются только файлы сайта (страницы, стили, скрипты, картинки, шрифты, видео), PHP отбрасывается. Дата на кнопке берётся из «Релиза».</span>';
	?>
	<script>
	( () => {
		const input = document.getElementById( 'iluhin-work-zip' ), name = document.getElementById( 'iluhin-work-zip-name' ), clear = document.getElementById( 'iluhin-work-zip-clear' );
		let frame;
		document.getElementById( 'iluhin-work-zip-pick' ).addEventListener( 'click', () => {
			frame = frame || wp.media( { title: 'ZIP с сайтом', button: { text: 'Выбрать' }, library: { type: 'application/zip' }, multiple: false } );
			frame.off( 'select' ).on( 'select', () => {
				const a = frame.state().get( 'selection' ).first().toJSON();
				input.value = a.id;
				name.textContent = ( a.filename || a.title ) + ' — сохраните работу, чтобы распаковать';
				clear.hidden = false;
			} );
			frame.open();
		} );
		clear.addEventListener( 'click', () => { input.value = '0'; name.textContent = 'Не выбран — сохраните работу'; clear.hidden = true; } );
	} )();
	</script>
	<?php
}

/** Picture picker for the gallery: ids in a hidden input, thumbnails below, the media library to choose. With nothing picked it shows what the page takes by itself. */
function iluhin_work_gallery_field( $value ) {
	wp_enqueue_media();
	$ids  = array_filter( array_map( 'absint', explode( ',', $value ) ) );
	$auto = ! $ids && function_exists( 'iluhin_work_gallery' ) ? iluhin_work_gallery( get_the_ID() ) : array();
	echo '<input type="hidden" id="iluhin-work-gallery" name="iluhin_work[gallery]" value="' . esc_attr( implode( ',', $ids ) ) . '" data-auto="' . esc_attr( implode( ',', $auto ) ) . '">';
	if ( $auto ) {
		echo '<span id="iluhin-work-auto" style="display:block;margin-bottom:6px">Страница сама берёт эти картинки: они загружены в эту работу. Чтобы изменить состав или порядок, нажмите «Выбрать фото».</span>';
	}
	echo '<span id="iluhin-work-shots" style="display:grid;grid-template-columns:repeat(4,1fr);gap:4px">';
	foreach ( $ids ? $ids : $auto as $id ) {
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
				const ids = input.value || input.dataset.auto;
				sel.reset( ids ? ids.split( ',' ).map( ( id ) => wp.media.attachment( id ) ) : [] );
				// a picture the library has not loaded yet has no sizes to draw its thumbnail from
				sel.each( ( a ) => a.fetch() );
				frame.content.mode( 'browse' );
			} );
			frame.on( 'select', () => {
				const picked = frame.state().get( 'selection' ).toJSON();
				input.value = picked.map( ( a ) => a.id ).join( ',' );
				shots.replaceChildren( ...picked.map( ( a ) => Object.assign( document.createElement( 'img' ), { src: ( a.sizes.thumbnail || a.sizes.full ).url, alt: '', style: 'width:100%;aspect-ratio:1;object-fit:cover;border-radius:3px' } ) ) );
				clear.hidden = ! picked.length;
				document.getElementById( 'iluhin-work-auto' )?.remove();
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
		iluhin_field_save( $post_id, 'iluhin_work', ILUHIN_WORK_META, iluhin_work_fields() );
		if ( isset( $_POST['iluhin_work_zip'] ) ) {
			iluhin_work_zip_sync( $post_id, absint( $_POST['iluhin_work_zip'] ) );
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

/** Adds the "Софт" category once; deleted or renamed later, it does not come back. */
function iluhin_add_soft_category() {
	if ( get_option( 'iluhin_work_soft_v1' ) || ! current_user_can( 'manage_categories' ) ) {
		return;
	}
	update_option( 'iluhin_work_soft_v1', 1, true );
	if ( ! term_exists( 'Софт', 'portfolio_categories' ) && ! term_exists( 'soft', 'portfolio_categories' ) ) {
		wp_insert_term( 'Софт', 'portfolio_categories', array( 'slug' => 'soft' ) );
	}
}
add_action( 'admin_init', 'iluhin_add_soft_category' );
