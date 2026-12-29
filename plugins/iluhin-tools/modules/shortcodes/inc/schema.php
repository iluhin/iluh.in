<?php
/**
 * What the shortcode builder shows: groups, and for every shortcode its title, icon, fields and
 * children. The builder script draws its forms from this; nothing about single shortcodes lives in JS.
 *
 * @package IluhinShortcodes
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/extra-schema.php';

function ilus_schema_groups() {
	return array(
		'actions' => 'Услуги и продажи',
		'media'   => 'Медиа',
		'reading' => 'Чтение и навигация',
		'blocks'  => 'Структура',
		'text'    => 'Текст и акценты',
		'tools'   => 'Инструменты',
	);
}

/** One field: type, label, default and any extras (options, min, max, hint...). */
function ilus_f( $type, $label, $default = '', $extra = array() ) {
	return array(
		'type'    => $type,
		'label'   => $label,
		'default' => (string) $default,
	) + $extra;
}

function ilus_f_yes( $label, $default = 'no', $hint = '' ) {
	return ilus_f( 'toggle', $label, $default, $hint ? array( 'hint' => $hint ) : array() );
}

function ilus_f_color( $label, $hint = '' ) {
	return ilus_f( 'color', $label, '', $hint ? array( 'hint' => $hint ) : array() );
}

function ilus_f_num( $label, $default, $min, $max, $unit = '' ) {
	return ilus_f(
		'number',
		$label,
		$default,
		array(
			'min'  => $min,
			'max'  => $max,
			'unit' => $unit,
		)
	);
}

function ilus_f_select( $label, $default, $options, $hint = '' ) {
	return ilus_f( 'select', $label, $default, array( 'options' => $options ) + ( $hint ? array( 'hint' => $hint ) : array() ) );
}

/** Look fields shared by spoiler and accordion; empty selects keep the default look. */
function ilus_schema_spoiler_look() {
	return array(
		'style'       => ilus_f_select(
			'Стиль',
			'',
			array(
				''           => 'Обычный',
				'line'       => 'Линия',
				'card'       => 'Карточка',
				'glass'      => 'Стекло',
				'glass-dark' => 'Стекло тёмное',
			)
		),
		'icon'        => ilus_f_select(
			'Значок',
			'',
			array(
				''      => 'Уголок',
				'plus'  => 'Плюс',
				'arrow' => 'Стрелка',
				'none'  => 'Без значка',
			)
		),
		'icon_pos'    => ilus_f_select(
			'Значок с какой стороны',
			'',
			array(
				''      => 'Слева',
				'right' => 'Справа',
			)
		),
		'title_color' => ilus_f_color( 'Цвет заголовка' ),
		'title_bg'    => ilus_f_color( 'Фон заголовка' ),
		'body_color'  => ilus_f_color( 'Цвет текста' ),
		'body_bg'     => ilus_f_color( 'Фон' ),
		'accent'      => ilus_f_color( 'Цвет значка' ),
		'radius'      => ilus_f_num( 'Скругление', '', 0, 40, 'px' ),
	);
}

/** Navigation and colour fields shared by both sliders. */
function ilus_schema_slider_nav( $interval ) {
	return array(
		'arrows'      => ilus_f_yes( 'Стрелки', 'yes' ),
		'arrow_style' => ilus_f_select(
			'Вид стрелок',
			'circle',
			array(
				'circle' => 'Круглые',
				'square' => 'Квадратные',
				'bare'   => 'Без фона',
			)
		),
		'dots'        => ilus_f_select(
			'Под слайдом',
			'dots',
			array(
				'dots'    => 'Точки',
				'lines'   => 'Чёрточки',
				'numbers' => 'Счётчик «2 / 8»',
				'none'    => 'Ничего',
			)
		),
		'autoplay'    => ilus_f_yes( 'Листать сам', 'no', 'Останавливается, когда на слайдер наводят мышь.' ),
		'interval'    => ilus_f_num( 'Пауза между слайдами', $interval, 2, 30, 'с' ),
		'loop'        => ilus_f_yes( 'По кругу', 'yes', 'После последнего слайда снова первый.' ),
		'accent'      => ilus_f_color( 'Акцент', 'Активная точка, рамка превью, полоски «Историй».' ),
		'arrow_bg'    => ilus_f_color( 'Фон стрелок' ),
		'arrow_color' => ilus_f_color( 'Цвет стрелок' ),
		'dot_color'   => ilus_f_color( 'Цвет точек' ),
		'radius'      => ilus_f_num( 'Скругление', '', 0, 40, 'px' ),
	);
}

function ilus_schema_text() {
	return array(
		'heading'   => array(
			'title'   => 'Заголовок',
			'group'   => 'text',
			'icon'    => 'heading',
			'desc'    => 'Заголовок с янтарной чертой.',
			'content' => 'Как я работаю',
			'fields'  => array(
				'level'  => ilus_f_select(
					'Уровень',
					'3',
					array(
						'2' => 'H2',
						'3' => 'H3',
						'4' => 'H4',
						'5' => 'H5',
						'6' => 'H6',
					)
				),
				'align'  => ilus_f_select(
					'Выравнивание',
					'left',
					array(
						'left'   => 'Слева',
						'center' => 'По центру',
						'right'  => 'Справа',
					)
				),
				'size'   => ilus_f_num( 'Размер', '', 12, 120, 'px' ),
				'margin' => ilus_f_num( 'Отступ снизу', '', 0, 200, 'px' ),
			),
		),
		'highlight' => array(
			'title'   => 'Выделение',
			'group'   => 'text',
			'icon'    => 'admin-customizer',
			'desc'    => 'Маркер по тексту.',
			'content' => 'за три дня',
			'fields'  => array(
				'background' => ilus_f_color( 'Цвет маркера' ),
				'color'      => ilus_f_color( 'Цвет текста' ),
			),
		),
		'text_callout' => array(
			'title'   => 'Акцентный текст',
			'group'   => 'text',
			'icon'    => 'megaphone',
			'desc'    => 'Фраза с округлой заливкой и анимацией букв.',
			'content' => 'Готово к запуску',
			'fields'  => array(
				'type'       => ilus_f_select( 'Тип', 'info', ilus_text_callout_types() ),
				'animation'  => ilus_f_select( 'Анимация', 'none', ilus_text_callout_animations(), 'Эффекты с пометкой «первая версия» идут в конце списка.' ),
				'repeat'     => ilus_f_num( 'Количество повторов', '1', 0, 2147483647 ) + array( 'hint' => '1 — одно проигрывание, 0 — бесконечно.' ),
				'pause'      => ilus_f_num( 'Пауза между повторами', '1000', 0, 2147483647, 'мс' ),
				'fill'       => ilus_f_yes( 'Заливка', 'yes' ),
				'background' => ilus_f_color( 'Цвет фона' ),
				'color'      => ilus_f_color( 'Цвет текста' ),
				'radius'     => ilus_f_num( 'Скругление', '', 0, 999, 'px' ),
			),
		),
		'label'     => array(
			'title'   => 'Метка',
			'group'   => 'text',
			'icon'    => 'tag',
			'desc'    => 'Маленький ярлык.',
			'content' => 'Готово',
			'fields'  => array(
				'type' => ilus_f_select(
					'Вид',
					'default',
					array(
						'default'   => 'Обычная',
						'success'   => 'Зелёная',
						'warning'   => 'Янтарная',
						'important' => 'Красная',
						'black'     => 'Чёрная',
						'info'      => 'Синяя',
					)
				),
			),
		),
		'dropcap'   => array(
			'title'   => 'Буквица',
			'group'   => 'text',
			'icon'    => 'editor-textcolor',
			'desc'    => 'Крупная первая буква абзаца.',
			'content' => 'М',
			'fields'  => array( 'size' => ilus_f_num( 'Размер', '3', 1, 5 ) ),
		),
		'quote'     => array(
			'title'   => 'Цитата',
			'group'   => 'text',
			'icon'    => 'format-quote',
			'desc'    => 'Пустая строка разделяет абзацы. Для выделения текста используйте HTML-теги <strong>, <em>, <u>.',
			'content' => 'Делаю уже не первый сайт его руками и головой.',
			'fields'  => array(
				'cite' => ilus_f( 'text', 'Автор' ),
				'url'  => ilus_f( 'url', 'Ссылка на автора' ),
			),
		),
		'list'      => array(
			'title'   => 'Список',
			'group'   => 'text',
			'icon'    => 'editor-ul',
			'desc'    => 'Маркированный список с отметками.',
			'content' => "<ul>\n<li>Мобильная версия</li>\n<li>SSL-сертификат</li>\n</ul>",
			'fields'  => array(
				'icon'       => ilus_f_select(
					'Отметка',
					'dot',
					array(
						'dot'   => 'Точка',
						'check' => 'Галочка',
						'arrow' => 'Стрелка',
						'cross' => 'Крестик',
						'star'  => 'Звезда',
					)
				),
				'icon_color' => ilus_f_color( 'Цвет отметки' ),
			),
		),
		'tooltip'   => array(
			'title'   => 'Подсказка',
			'group'   => 'text',
			'icon'    => 'editor-help',
			'desc'    => 'Всплывает при наведении и фокусе.',
			'content' => 'вебом',
			'fields'  => array(
				'text'     => ilus_f( 'text', 'Текст подсказки', 'Сайты на WordPress и без него' ),
				'title'    => ilus_f( 'text', 'Заголовок подсказки' ),
				'position' => ilus_f_select(
					'Где показывать',
					'top',
					array(
						'top'    => 'Сверху',
						'bottom' => 'Снизу',
						'left'   => 'Слева',
						'right'  => 'Справа',
					)
				),
			),
		),
	);
}

function ilus_schema_blocks() {
	return array(
		'box'     => array(
			'title'   => 'Блок с заголовком',
			'group'   => 'blocks',
			'icon'    => 'feedback',
			'desc'    => 'Рамка с цветной шапкой.',
			'content' => 'Хостинг, домен и год поддержки.',
			'fields'  => array(
				'title'       => ilus_f( 'text', 'Заголовок', 'Что входит' ),
				'box_color'   => ilus_f_color( 'Цвет шапки и рамки' ),
				'title_color' => ilus_f_color( 'Цвет заголовка' ),
				'radius'      => ilus_f_num( 'Скругление', '', 0, 40, 'px' ),
			),
		),
		'note'    => array(
			'title'   => 'Заметка',
			'group'   => 'blocks',
			'icon'    => 'info-outline',
			'desc'    => 'Цветной блок для важного.',
			'content' => 'Скидка действует до конца месяца.',
			'fields'  => array(
				'type'       => ilus_f_select(
					'Вид',
					'info',
					array(
						'info'    => 'Сведения',
						'success' => 'Успех',
						'warning' => 'Внимание',
						'danger'  => 'Опасно',
					)
				),
				'note_color' => ilus_f_color( 'Цвет фона' ),
				'text_color' => ilus_f_color( 'Цвет текста' ),
				'radius'     => ilus_f_num( 'Скругление', '', 0, 40, 'px' ),
			),
		),
		'divider' => array(
			'title'   => 'Разделитель',
			'group'   => 'blocks',
			'icon'    => 'minus',
			'desc'    => 'Линия между частями текста.',
			'content' => false,
			'fields'  => array(
				'top'           => ilus_f_yes( 'Ссылка «Наверх»' ),
				'text'          => ilus_f( 'text', 'Текст ссылки', 'Наверх' ),
				'style'         => ilus_f_select(
					'Линия',
					'solid',
					array(
						'solid'  => 'Сплошная',
						'dotted' => 'Точки',
						'dashed' => 'Штрихи',
						'double' => 'Двойная',
					)
				),
				'size'          => ilus_f_num( 'Толщина', '1', 1, 10, 'px' ),
				'margin'        => ilus_f_num( 'Отступы', '28', 0, 200, 'px' ),
				'divider_color' => ilus_f_color( 'Цвет линии' ),
				'link_color'    => ilus_f_color( 'Цвет ссылки' ),
			),
		),
		'spacer'  => array(
			'title'   => 'Отступ',
			'group'   => 'blocks',
			'icon'    => 'image-flip-vertical',
			'desc'    => 'Пустое место по вертикали.',
			'content' => false,
			'fields'  => array( 'size' => ilus_f_num( 'Высота', '24', 0, 800, 'px' ) ),
		),
		'row'     => array(
			'title'   => 'Колонки',
			'group'   => 'blocks',
			'icon'    => 'columns',
			'desc'    => 'Текст в несколько колонок; на телефоне друг под другом.',
			'content' => '',
			'fields'  => array(),
			'child'   => array(
				'tag'     => 'column',
				'title'   => 'Колонка',
				'items'   => 2,
				'content' => 'Текст колонки',
				'fields'  => array(
					'size'   => ilus_f_select(
						'Ширина',
						'1/2',
						array(
							'1/2' => 'Половина',
							'1/3' => 'Треть',
							'2/3' => 'Две трети',
							'1/4' => 'Четверть',
							'3/4' => 'Три четверти',
						)
					),
					'center' => ilus_f_yes( 'По центру' ),
				),
			),
		),
	);
}

function ilus_schema_toggles() {
	return array(
		'tabs'      => array(
			'title'   => 'Вкладки',
			'group'   => 'toggles',
			'icon'    => 'index-card',
			'desc'    => 'Переключаемые вкладки, работают и с клавиатуры.',
			'content' => '',
			'fields'  => array(
				'active'   => ilus_f_num( 'Открыта вкладка №', '1', 1, 20 ),
				'vertical' => ilus_f_yes( 'Вкладки столбиком' ),
			),
			'child'   => array(
				'tag'     => 'tab',
				'title'   => 'Вкладка',
				'items'   => 2,
				'content' => 'Текст вкладки',
				'fields'  => array(
					'title'    => ilus_f( 'text', 'Название', 'Вкладка' ),
					'disabled' => ilus_f_yes( 'Скрыть' ),
				),
			),
		),
		'spoiler'   => array(
			'title'   => 'Спойлер',
			'group'   => 'toggles',
			'icon'    => 'hidden',
			'desc'    => 'Раскрывающийся блок со скрытым текстом.',
			'content' => 'Скрытый текст.',
			'fields'  => array(
				'title'  => ilus_f( 'text', 'Заголовок', 'Подробнее' ),
				'open'   => ilus_f_yes( 'Открыт сразу' ),
				'anchor' => ilus_f( 'text', 'Якорь', '', array( 'hint' => 'Ссылка вида /страница/#якорь откроет этот спойлер.' ) ),
			) + ilus_schema_spoiler_look(),
		),
		'accordion' => array(
			'title'   => 'Аккордеон',
			'group'   => 'toggles',
			'icon'    => 'list-view',
			'desc'    => 'Несколько спойлеров; вид задаётся сразу для всех.',
			'content' => '',
			'fields'  => array(
				'single' => ilus_f_yes( 'Открыт только один', 'yes', 'Открытие одного закрывает остальные.' ),
				'gap'    => ilus_f_num( 'Расстояние между пунктами', '', 0, 40, 'px' ),
			) + ilus_schema_spoiler_look(),
			'child'   => array(
				'tag'     => 'spoiler',
				'title'   => 'Пункт',
				'items'   => 2,
				'content' => 'Ответ.',
				'fields'  => array(
					'title' => ilus_f( 'text', 'Заголовок', 'Вопрос' ),
					'open'  => ilus_f_yes( 'Открыт сразу' ),
				),
			),
		),
	);
}

function ilus_schema_media() {
	return array(
		'slider'      => array(
			'title'   => 'Слайдер',
			'group'   => 'media',
			'icon'    => 'images-alt2',
			'desc'    => 'Фото и видео: стрелки, точки, превью, свайп. Пять видов.',
			'content' => '',
			'fields'  => array(
				'ids'        => ilus_f(
					'media',
					'Фото и видео из медиатеки',
					'',
					array(
						'multiple' => true,
						'library'  => 'image,video',
					)
				),
				'view'       => ilus_f_select(
					'Вид',
					'classic',
					array(
						'classic'     => 'Классика: стрелки и точки',
						'thumbs'      => 'Превью снизу',
						'thumbs-side' => 'Превью сбоку',
						'carousel'    => 'Карусель',
						'stories'     => 'Истории',
					),
					'«Истории»: вертикальный кадр, полоски сверху, касание слева и справа, удержание — пауза.'
				),
				'ratio'      => ilus_f_select(
					'Пропорции',
					'16:9',
					array(
						'16:9' => '16:9',
						'4:3'  => '4:3',
						'3:2'  => '3:2',
						'1:1'  => '1:1',
						'4:5'  => '4:5',
						'9:16' => '9:16',
					)
				),
				'fit'        => ilus_f_select(
					'Как вписать',
					'cover',
					array(
						'cover'   => 'Заполнить кадр',
						'contain' => 'Целиком, с полями',
					)
				),
				'captions'   => ilus_f_yes( 'Подписи', 'yes', 'Подписи берутся из медиатеки.' ),
				'background' => ilus_f_color( 'Фон кадра' ),
			) + ilus_schema_slider_nav( '5' ),
			'child'   => array(
				'tag'     => 'slide',
				'title'   => 'Видео YouTube или ссылка',
				'items'   => 0,
				'content' => false,
				'fields'  => array(
					'src'     => ilus_f( 'url', 'Адрес', '', array( 'hint' => 'Ролик YouTube, картинка или видеофайл. Идут после медиатеки.' ) ),
					'caption' => ilus_f( 'text', 'Подпись' ),
				),
			),
		),
		'text_slider' => array(
			'title'   => 'Слайдер текста',
			'group'   => 'media',
			'icon'    => 'testimonial',
			'desc'    => 'Отзывы и тезисы с иконкой и подписью.',
			'content' => '',
			'fields'  => array(
				'view'       => ilus_f_select(
					'Вид',
					'single',
					array(
						'single' => 'По одному',
						'cards'  => 'Лента карточек',
					)
				),
				'per_view'   => ilus_f_num( 'Карточек на экране', '3', 1, 3 ),
				'align'      => ilus_f_select(
					'Выравнивание',
					'center',
					array(
						'center' => 'По центру',
						'left'   => 'Слева',
						'right'  => 'Справа',
					)
				),
				'icon_shape' => ilus_f_select(
					'Подложка иконки',
					'circle',
					array(
						'circle' => 'Круг',
						'square' => 'Квадрат',
						'none'   => 'Без подложки',
					)
				),
				'background' => ilus_f_color( 'Фон карточки' ),
				'color'      => ilus_f_color( 'Цвет текста' ),
				'icon_color' => ilus_f_color( 'Цвет иконки' ),
			) + ilus_schema_slider_nav( '6' ),
			'child'   => array(
				'tag'     => 'text_slide',
				'title'   => 'Слайд',
				'items'   => 2,
				'content' => 'Сайт сделали за неделю.',
				'fields'  => array(
					'icon'    => ilus_f( 'icon', 'Иконка', 'quote' ),
					'image'   => ilus_f( 'image', 'Или картинка', '', array( 'hint' => 'Например, фото автора; заменяет иконку.' ) ),
					'title'   => ilus_f( 'text', 'Заголовок' ),
					'caption' => ilus_f( 'text', 'Подпись', 'Имя, должность' ),
				),
			),
		),
		'youtube'     => array(
			'title'   => 'Видео YouTube',
			'group'   => 'media',
			'icon'    => 'video-alt3',
			'desc'    => 'Видео без слежки, подстраивается под ширину.',
			'content' => false,
			'fields'  => array(
				'url'        => ilus_f( 'url', 'Адрес видео', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' ),
				'title'      => ilus_f( 'text', 'Название для экранных дикторов', 'Видео YouTube' ),
				'autoplay'   => ilus_f_yes( 'Запускать само (без звука)' ),
				'mute'       => ilus_f_yes( 'Без звука' ),
				'responsive' => ilus_f_yes( 'По ширине страницы', 'yes' ),
				'width'      => ilus_f_num( 'Ширина', '', 200, 1600, 'px' ),
				'height'     => ilus_f_num( 'Высота', '', 200, 1600, 'px' ),
			),
		),
		'lightbox'    => array(
			'title'   => 'Лайтбокс',
			'group'   => 'media',
			'icon'    => 'search',
			'desc'    => 'Картинка или видео открывается на весь экран.',
			'content' => 'Открыть',
			'fields'  => array(
				'src'   => ilus_f( 'url', 'Что открыть', '', array( 'hint' => 'Адрес картинки, ролика YouTube или страницы.' ) ),
				'type'  => ilus_f_select(
					'Тип',
					'image',
					array(
						'image'  => 'Картинка',
						'iframe' => 'Видео или страница',
					)
				),
				'title' => ilus_f( 'text', 'Подпись' ),
			),
		),
	);
}

function ilus_schema_actions() {
	$looks = array(
		'accent' => 'Янтарная',
		'glass'  => 'Стекло',
		'ghost'  => 'Контур',
	);
	$sizes = array(
		's' => 'Маленькая',
		'm' => 'Средняя',
		'l' => 'Большая',
	);
	return array(
		'button'  => array(
			'title'   => 'Кнопка',
			'group'   => 'actions',
			'icon'    => 'button',
			'desc'    => 'Ссылка-кнопка в цветах сайта.',
			'content' => 'Написать мне',
			'fields'  => array(
				'url'        => ilus_f( 'url', 'Ссылка', '/contacts/' ),
				'target'     => ilus_f_select(
					'Открывать',
					'self',
					array(
						'self'  => 'В этой вкладке',
						'blank' => 'В новой вкладке',
					)
				),
				'style'      => ilus_f_select( 'Вид', 'accent', $looks ),
				'size'       => ilus_f_select( 'Размер', 'm', $sizes ),
				'desc'       => ilus_f( 'text', 'Подпись под текстом' ),
				'wide'       => ilus_f_yes( 'На всю ширину' ),
				'center'     => ilus_f_yes( 'По центру' ),
				'background' => ilus_f_color( 'Цвет кнопки' ),
				'color'      => ilus_f_color( 'Цвет текста' ),
			),
		),
		'discuss' => array(
			'title'   => 'Обсудить проект',
			'group'   => 'actions',
			'icon'    => 'format-chat',
			'desc'    => 'Кнопка открывает окно с формой заявки, тема уже вписана.',
			'content' => 'Обсудить',
			'fields'  => array(
				'topic'  => ilus_f( 'text', 'Тема в форме', 'Сайт для кафе' ),
				'style'  => ilus_f_select( 'Вид', 'accent', $looks ),
				'size'   => ilus_f_select( 'Размер', 'm', $sizes ),
				'center' => ilus_f_yes( 'По центру' ),
			),
		),
		'app'     => array(
			'title'   => 'Приложение',
			'group'   => 'actions',
			'icon'    => 'download',
			'desc'    => 'Кнопки магазинов, GitHub и расширений и сведения о файле для тех, кто скачивает его сам.',
			'content' => false,
			'fields'  => array(
				'google_play'     => ilus_f( 'text', 'Google Play', '', array( 'hint' => 'ID, например ru.example.app, или ссылка.' ) ),
				'app_store'       => ilus_f( 'text', 'App Store', '', array( 'hint' => 'ID, например 1234567890, или ссылка.' ) ),
				'rustore'         => ilus_f( 'url', 'RuStore' ),
				'appgallery'      => ilus_f( 'text', 'AppGallery', '', array( 'hint' => 'ID, например C101234567, или ссылка.' ) ),
				'microsoft_store' => ilus_f( 'url', 'Microsoft Store' ),
				'github'          => ilus_f( 'url', 'GitHub', '', array( 'hint' => 'Ссылка на репозиторий или страницу релизов.' ) ),
				'chrome'          => ilus_f( 'url', 'Расширение для Chrome' ),
				'firefox'         => ilus_f( 'url', 'Расширение для Firefox' ),
				'edge'            => ilus_f( 'url', 'Расширение для Edge' ),
				'opera'           => ilus_f( 'url', 'Расширение для Opera' ),
				'apk'             => ilus_f( 'url', 'APK-файл', '', array( 'hint' => 'Кнопка «Самостоятельная установка».' ) ),
				'file'            => ilus_f( 'text', 'Файл для скачивания', '', array( 'hint' => 'Номер файла в медиатеке или адрес. Для файла из медиатеки размер и MD5 считаются сами.' ) ),
				'name'            => ilus_f( 'text', 'Имя файла', '', array( 'hint' => 'Пусто — берётся из адреса.' ) ),
				'note'            => ilus_f( 'text', 'Пометка к имени', '', array( 'hint' => 'Например: онлайн установщик.' ) ),
				'version'         => ilus_f( 'text', 'Последняя версия' ),
				'version_url'     => ilus_f( 'url', 'Ссылка на список изменений' ),
				'filesize'        => ilus_f( 'text', 'Размер файла', '', array( 'hint' => 'Пусто — посчитается для файла из медиатеки.' ) ),
				'bits'            => ilus_f( 'text', 'Разрядность', '', array( 'hint' => 'Например: x86/x64.' ) ),
				'md5'             => ilus_f( 'text', 'MD5', '', array( 'hint' => 'Пусто — посчитается для файла из медиатеки.' ) ),
				'theme'           => ilus_f_select(
					'Кнопки',
					'dark',
					array(
						'dark'  => 'Тёмные',
						'light' => 'Светлые',
					)
				),
				'align'           => ilus_f_select(
					'Выравнивание',
					'left',
					array(
						'left'   => 'Слева',
						'center' => 'По центру',
					)
				),
				'background'      => ilus_f_color( 'Фон кнопок' ),
				'color'           => ilus_f_color( 'Цвет текста кнопок' ),
			),
		),
	);
}

/**
 * Every shortcode the builder offers, by tag without prefix. Entries: title, group, icon (dashicon
 * name), desc, fields (name => field), content (default text, false for self-closing tags) and,
 * for containers, child (tag, title, items, content, fields).
 */
function ilus_schema() {
	$all = array_merge( ilus_schema_text(), ilus_schema_blocks(), ilus_schema_toggles(), ilus_schema_media(), ilus_schema_actions(), ilus_extra_schema() );
	$order = array(
		'actions' => array( 'pricing', 'button', 'discuss', 'countdown', 'app' ),
		'media' => array( 'compare', 'slider', 'text_slider', 'lightbox', 'youtube' ),
		'reading' => array( 'related', 'expand', 'accordion', 'spoiler', 'tabs', 'tooltip' ),
		'blocks' => array( 'box', 'note', 'row', 'divider', 'spacer' ),
		'text' => array( 'quote', 'text_callout', 'heading', 'highlight', 'label', 'list', 'dropcap' ),
		'tools' => array( 'goal', 'qr', 'schedule' ),
	);
	$sorted = array();
	foreach ( $order as $group => $tags ) {
		foreach ( $tags as $tag ) {
			$sorted[ $tag ] = array( 'group' => $group ) + $all[ $tag ];
		}
	}
	return $sorted + $all;
}
