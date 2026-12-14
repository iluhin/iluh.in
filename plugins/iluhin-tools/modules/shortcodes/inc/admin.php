<?php
/**
 * "Шорткоды" reference page under ILUHIN TOOLS: every shortcode with a ready example to copy,
 * a live preview and a search.
 *
 * @package IluhinShortcodes
 */

defined( 'ABSPATH' ) || exit;

/** Reference entries: title, what it does, example, notable attributes. */
function ilus_reference() {
	return array(
		array( 'Кнопка', 'Ссылка-кнопка в цветах сайта.', '[ilu_button url="/contacts/" style="accent" size="m"]Написать мне[/ilu_button]', 'style: accent, glass, ghost · size: s, m, l · target="blank" · wide="yes" · center="yes" · desc="подпись" · background="#hex" · color="#hex"' ),
		array( 'Блок с заголовком', 'Рамка с цветной шапкой.', '[ilu_box title="Что входит"]Хостинг, домен и год поддержки.[/ilu_box]', 'title · box_color="#hex" · title_color="#hex" · radius="0-40"' ),
		array( 'Заметка', 'Цветной блок для важного.', '[ilu_note type="warning"]Скидка действует до конца месяца.[/ilu_note]', 'type: info, success, warning, danger · note_color="#hex" · text_color="#hex"' ),
		array( 'Заголовок', 'Заголовок с янтарной чертой.', '[ilu_heading align="center"]Как я работаю[/ilu_heading]', 'level: 2-6 · align: left, center, right · size="px" · margin="px"' ),
		array( 'Разделитель', 'Линия между частями текста.', '[ilu_divider top="yes"]', 'top="yes" (ссылка «Наверх») · text · style: solid, dotted, dashed, double · size · divider_color · margin' ),
		array( 'Отступ', 'Пустое место по вертикали.', '[ilu_spacer size="40"]', 'size="0-800" (px)' ),
		array( 'Выделение', 'Маркер по тексту.', 'Сделаю [ilu_highlight]за три дня[/ilu_highlight].', 'background="#hex" · color="#hex"' ),
		array( 'Метка', 'Маленький ярлык.', '[ilu_label type="success"]Готово[/ilu_label]', 'type: default, success, warning, important, black, info' ),
		array( 'Цитата', 'Цитата с автором.', '[ilu_quote cite="Игорь Галашевский" url="https://example.com"]Делаю уже не первый сайт его руками и головой.[/ilu_quote]', 'cite · url' ),
		array( 'Буквица', 'Крупная первая буква абзаца.', '[ilu_dropcap]М[/ilu_dropcap]урманск встречает полярной ночью.', 'size: 1-5' ),
		array( 'Список', 'Маркированный список с отметками.', "[ilu_list icon=\"check\"]\n<ul><li>Мобильная версия</li><li>SSL-сертификат</li></ul>\n[/ilu_list]", 'icon: dot, check, arrow, cross, star · icon_color="#hex"' ),
		array( 'Подсказка', 'Всплывает при наведении и фокусе.', 'Работаю с [ilu_tooltip text="Сайты на WordPress и без него"]вебом[/ilu_tooltip] с 2010 года.', 'text · title · position: top, bottom, left, right' ),
		array( 'Колонки', 'Текст в несколько колонок; на телефоне друг под другом.', '[ilu_row][ilu_column size="1/3"]Левая[/ilu_column][ilu_column size="2/3"]Правая, вдвое шире[/ilu_column][/ilu_row]', 'size: 1/2, 1/3, 2/3, 1/4, 3/4 и т. п. · center="yes"' ),
		array( 'Вкладки', 'Переключаемые вкладки, работают и с клавиатуры.', '[ilu_tabs][ilu_tab title="Сайты"]Под ключ.[/ilu_tab][ilu_tab title="Обучение"]Для команд.[/ilu_tab][/ilu_tabs]', 'tabs: active="номер" · vertical="yes" · tab: title · disabled="yes"' ),
		array( 'Спойлер и аккордеон', 'Раскрывающийся блок; внутри аккордеона открыт только один.', '[ilu_accordion][ilu_spoiler title="Сколько стоит сайт?"]От 5 000 ₽.[/ilu_spoiler][ilu_spoiler title="Сроки?"]От трёх дней.[/ilu_spoiler][/ilu_accordion]', 'spoiler: title · open="yes" · anchor' ),
		array( 'Лайтбокс', 'Картинка или видео открывается на весь экран; между картинками страницы можно листать стрелками.', '[ilu_lightbox src="/wp-content/uploads/photo.jpg"]<img src="/wp-content/uploads/photo.jpg" alt="">[/ilu_lightbox]', 'src · type: image, iframe (видео YouTube или страница) · title (подпись)' ),
		array( 'Обсудить проект', 'Кнопка открывает окно с формой заявки темы Iluhin, тема уже вписана. То же делает любая ссылка с адресом #discuss или #discuss:Тема.', '[ilu_discuss topic="Сайт для кафе"]Обсудить[/ilu_discuss]', 'topic (тема в форме) · style: accent, glass, ghost · size: s, m, l · center: yes' ),
		array( 'Видео YouTube', 'Видео без слежки (youtube-nocookie), подстраивается под ширину.', '[ilu_youtube url="https://www.youtube.com/watch?v=dQw4w9WgXcQ"]', 'url · title · autoplay="yes" (без звука) · mute="yes" · responsive="no" + width, height' ),
	);
}

add_action(
	'admin_menu',
	function () {
		$hook = add_submenu_page( 'iluhin-tools', 'Шорткоды', 'Шорткоды', 'edit_posts', 'ilus', 'ilus_reference_page' );
		add_action(
			'admin_print_styles-' . $hook,
			function () {
				wp_enqueue_style( 'iluhin-shortcodes' );
				wp_enqueue_style( 'ilus-admin', plugins_url( 'assets/admin.css', __DIR__ ), array(), ILUHIN_TOOLS_VERSION );
				wp_enqueue_script( 'iluhin-shortcodes' );
			}
		);
	}
);

function ilus_reference_page() {
	// the shell lives in the plugin; the theme loads this module alone while the plugin is off
	$shell = function_exists( 'iluhin_tools_shell_open' );
	$lead  = 'Вставьте пример в текст записи или страницы (в редакторе блоков — в блок «Шорткод») и поменяйте слова. Старые [su_…] из Shortcodes Ultimate тоже работают.';
	if ( $shell ) {
		iluhin_tools_shell_open( 'shortcodes', 'Шорткоды', $lead, '<label class="itk-find"><span class="dashicons dashicons-search" aria-hidden="true"></span><input type="search" placeholder="Найти шорткод" aria-label="Найти шорткод" data-itk-filter=".ilus-ref__item" data-itk-empty="ilus-none"></label>' );
	} else {
		echo '<div class="wrap"><h1>Шорткоды</h1><p>' . esc_html( $lead ) . '</p>';
	}
	echo '<div class="ilus-ref">';
	foreach ( ilus_reference() as $row ) {
		list( $title, $what, $example, $attrs ) = $row;
		printf(
			'<section class="itk-card ilus-ref__item" data-itk-copy-scope><div class="ilus-ref__code"><div class="ilus-ref__top"><h3>%s</h3><button type="button" class="itk-btn itk-btn--ghost ilus-ref__copy" data-itk-copy="textarea">Скопировать</button></div><p>%s</p><textarea rows="%d" readonly aria-label="Пример: %s">%s</textarea><small>Параметры: %s</small></div><div class="ilus-ref__demo">%s</div></section>',
			esc_html( $title ),
			esc_html( $what ),
			max( 2, substr_count( $example, "\n" ) + 2 ),
			esc_attr( $title ),
			esc_textarea( $example ),
			esc_html( $attrs ),
			do_shortcode( shortcode_unautop( wpautop( $example ) ) ) // phpcs:ignore -- fixed examples above, rendered by our own shortcodes
		);
	}
	echo '<p class="itk-empty" id="ilus-none" hidden>Ничего не нашлось.</p></div>';
	if ( $shell ) {
		iluhin_tools_shell_close();
	} else {
		echo '</div>';
	}
}
