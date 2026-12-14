<?php
/**
 * "Шорткоды" reference page under ILUHIN TOOLS: every shortcode with a ready example to copy,
 * a live preview and a search.
 *
 * @package IluhinShortcodes
 */

defined( 'ABSPATH' ) || exit;

/** Reference entries: title, what it does, example, notable attributes, builder tag. */
function ilus_reference() {
	return array(
		array( 'Кнопка', 'Ссылка-кнопка в цветах сайта.', '[ilu_button url="/contacts/" style="accent" size="m"]Написать мне[/ilu_button]', 'style: accent, glass, ghost · size: s, m, l · target="blank" · wide="yes" · center="yes" · desc="подпись" · background="#hex" · color="#hex"', 'button' ),
		array( 'Блок с заголовком', 'Рамка с цветной шапкой.', '[ilu_box title="Что входит"]Хостинг, домен и год поддержки.[/ilu_box]', 'title · box_color="#hex" · title_color="#hex" · radius="0-40"', 'box' ),
		array( 'Заметка', 'Цветной блок для важного.', '[ilu_note type="warning"]Скидка действует до конца месяца.[/ilu_note]', 'type: info, success, warning, danger · note_color="#hex" · text_color="#hex"', 'note' ),
		array( 'Заголовок', 'Заголовок с янтарной чертой.', '[ilu_heading align="center"]Как я работаю[/ilu_heading]', 'level: 2-6 · align: left, center, right · size="px" · margin="px"', 'heading' ),
		array( 'Разделитель', 'Линия между частями текста.', '[ilu_divider top="yes"]', 'top="yes" (ссылка «Наверх») · text · style: solid, dotted, dashed, double · size · divider_color · margin', 'divider' ),
		array( 'Отступ', 'Пустое место по вертикали.', '[ilu_spacer size="40"]', 'size="0-800" (px)', 'spacer' ),
		array( 'Выделение', 'Маркер по тексту.', 'Сделаю [ilu_highlight]за три дня[/ilu_highlight].', 'background="#hex" · color="#hex"', 'highlight' ),
		array( 'Акцентный текст', 'Фраза с округлой заливкой. Анимацию можно повторять с паузой.', 'Проект [ilu_text_callout type="success" animation="wave" repeat="2" pause="700"]готов к запуску[/ilu_text_callout].', 'type: info, success, warning, danger · animation: none, flip, wave, pulse, bounce, swing, glide, fade, shake · исходные варианты с префиксом classic_, например classic_wave · repeat: 1 — один запуск, 0 — бесконечно · pause: пауза в мс · fill="no" · background, color="#hex" · radius="0–999"', 'text_callout' ),
		array( 'Метка', 'Маленький ярлык.', '[ilu_label type="success"]Готово[/ilu_label]', 'type: default, success, warning, important, black, info', 'label' ),
		array( 'Цитата', 'Цитата с автором.', '[ilu_quote cite="Игорь Галашевский" url="https://example.com"]Делаю уже не первый сайт его руками и головой.[/ilu_quote]', 'cite · url', 'quote' ),
		array( 'Буквица', 'Крупная первая буква абзаца.', '[ilu_dropcap]М[/ilu_dropcap]урманск встречает полярной ночью.', 'size: 1-5', 'dropcap' ),
		array( 'Список', 'Маркированный список с отметками.', "[ilu_list icon=\"check\"]\n<ul><li>Мобильная версия</li><li>SSL-сертификат</li></ul>\n[/ilu_list]", 'icon: dot, check, arrow, cross, star · icon_color="#hex"', 'list' ),
		array( 'Подсказка', 'Всплывает при наведении и фокусе.', 'Работаю с [ilu_tooltip text="Сайты на WordPress и без него"]вебом[/ilu_tooltip] с 2010 года.', 'text · title · position: top, bottom, left, right', 'tooltip' ),
		array( 'Колонки', 'Текст в несколько колонок; на телефоне друг под другом.', '[ilu_row][ilu_column size="1/3"]Левая[/ilu_column][ilu_column size="2/3"]Правая, вдвое шире[/ilu_column][/ilu_row]', 'size: 1/2, 1/3, 2/3, 1/4, 3/4 и т. п. · center="yes"', 'row' ),
		array( 'Вкладки', 'Переключаемые вкладки, работают и с клавиатуры.', '[ilu_tabs][ilu_tab title="Сайты"]Под ключ.[/ilu_tab][ilu_tab title="Обучение"]Для команд.[/ilu_tab][/ilu_tabs]', 'tabs: active="номер" · vertical="yes" · tab: title · disabled="yes"', 'tabs' ),
		array( 'Спойлер', 'Раскрывающийся блок со скрытым текстом. Пять стилей, свои цвета и значок.', '[ilu_spoiler title="Что входит в поддержку?" style="card" icon="plus"]Обновления, резервные копии и правки.[/ilu_spoiler]', 'title · open="yes" · anchor · style: line, card, glass, glass-dark · icon: plus, arrow, none · icon_pos="right" · title_color, title_bg, body_color, body_bg, accent="#hex" · radius', 'spoiler' ),
		array( 'Аккордеон', 'Несколько спойлеров; вид задаётся сразу для всех, открыт только один.', '[ilu_accordion style="line" icon="plus" icon_pos="right"][ilu_spoiler title="Сколько стоит сайт?"]От 5 000 ₽.[/ilu_spoiler][ilu_spoiler title="Сроки?"]От трёх дней.[/ilu_spoiler][/ilu_accordion]', 'single="no" (можно открыть несколько) · gap="px" · те же style, icon, icon_pos, цвета и radius, что у спойлера', 'accordion' ),
		array( 'Слайдер', 'Фото и видео: стрелки, точки, превью, свайп и клавиатура. Виды: классика, превью снизу, превью сбоку, карусель, истории.', "[ilu_slider view=\"thumbs\" ratio=\"16:9\"]\n[ilu_slide src=\"/wp-content/themes/iluhin/assets/video/blog.webp\" caption=\"Блог\"]\n[ilu_slide src=\"/wp-content/themes/iluhin/assets/video/cases.webp\" caption=\"Кейсы\"]\n[ilu_slide src=\"/wp-content/themes/iluhin/assets/video/contact.webp\" caption=\"Контакты\"]\n[/ilu_slider]", 'ids="1,2,3" (из медиатеки) · view: classic, thumbs, thumbs-side, carousel, stories · ratio · fit: cover, contain · arrows · arrow_style: circle, square, bare · dots: dots, lines, numbers, none · autoplay · interval · loop · captions · accent, arrow_bg, arrow_color, dot_color, background="#hex" · radius · slide: src (YouTube, картинка, видео), caption', 'slider' ),
		array( 'Слайдер текста', 'Отзывы и тезисы с иконкой или фото и подписью; по одному или лентой карточек.', "[ilu_text_slider view=\"cards\" per_view=\"2\"]\n[ilu_text_slide icon=\"quote\" caption=\"Анна, кофейня\"]Сайт сделали за неделю.[/ilu_text_slide]\n[ilu_text_slide icon=\"rocket\" caption=\"Олег, студия\"]Заявок стало вдвое больше.[/ilu_text_slide]\n[ilu_text_slide icon=\"star\" caption=\"Ирина, салон\"]Всё понятно и быстро.[/ilu_text_slide]\n[/ilu_text_slider]", 'view: single, cards · per_view: 1-3 · align: center, left · icon_shape: circle, square, none · background, color, icon_color="#hex" · навигация как у слайдера · slide: icon, image, title, caption', 'text_slider' ),
		array( 'Лайтбокс', 'Картинка или видео открывается на весь экран; между картинками страницы можно листать стрелками.', '[ilu_lightbox src="/wp-content/uploads/photo.jpg"]<img src="/wp-content/uploads/photo.jpg" alt="">[/ilu_lightbox]', 'src · type: image, iframe (видео YouTube или страница) · title (подпись)', 'lightbox' ),
		array( 'Обсудить проект', 'Кнопка открывает окно с формой заявки темы Iluhin, тема уже вписана. То же делает любая ссылка с адресом #discuss или #discuss:Тема.', '[ilu_discuss topic="Сайт для кафе"]Обсудить[/ilu_discuss]', 'topic (тема в форме) · style: accent, glass, ghost · size: s, m, l · center: yes', 'discuss' ),
		array( 'Приложение', 'Кнопки магазинов и расширений браузеров; ниже сведения о файле для тех, кто скачивает его сам. Для файла из медиатеки размер и MD5 считаются сами.', '[ilu_app google_play="https://play.google.com/store/apps/details?id=ru.example" app_store="https://apps.apple.com/app/id1" rustore="https://www.rustore.ru/catalog/app/ru.example" appgallery="https://appgallery.huawei.com/app/C1" microsoft_store="https://apps.microsoft.com/detail/9n" chrome="https://chromewebstore.google.com/detail/x" firefox="https://addons.mozilla.org/firefox/addon/x" edge="https://microsoftedge.microsoft.com/addons/detail/x" opera="https://addons.opera.com/extensions/details/x" apk="/files/app.apk" file="https://example.com/dl/Stable.exe" note="онлайн установщик" version="150.0.4078.105" filesize="1,63 МБ" bits="x86/x64" md5="156bd8373ca664497c30b7f254acaf4f"]', 'google_play, app_store, rustore, appgallery, microsoft_store, chrome, firefox, edge, opera, apk (ссылки) · file (номер в медиатеке или адрес) · name · note · version · version_url · filesize · bits · md5 · theme: dark, light · align: left, center · background, color="#hex"', 'app' ),
		array( 'Видео YouTube', 'Видео без слежки (youtube-nocookie), подстраивается под ширину.', '[ilu_youtube url="https://www.youtube.com/watch?v=dQw4w9WgXcQ"]', 'url · title · autoplay="yes" (без звука) · mute="yes" · responsive="no" + width, height', 'youtube' ),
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
				wp_enqueue_style( 'iluhin-slider' );
				wp_enqueue_script( 'iluhin-slider' );
				ilus_builder_enqueue( 'reference' );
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
		list( $title, $what, $example, $attrs, $tag ) = $row;
		printf(
			'<section class="itk-card ilus-ref__item" data-itk-copy-scope><div class="ilus-ref__code"><div class="ilus-ref__top"><h3>%s</h3><span><button type="button" class="itk-btn itk-btn--ghost ilus-ref__copy" data-ilus-builder-tag="%s">Открыть в конструкторе</button> <button type="button" class="itk-btn itk-btn--ghost ilus-ref__copy" data-itk-copy="textarea">Скопировать</button></span></div><p>%s</p><textarea rows="%d" readonly aria-label="Пример: %s">%s</textarea><small>Параметры: %s</small></div><div class="ilus-ref__demo">%s</div></section>',
			esc_html( $title ),
			esc_attr( $tag ),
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
