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
		array( 'Слайдер текста', 'Отзывы и тезисы с иконкой или фото и подписью; по одному или лентой карточек.', "[ilu_text_slider view=\"cards\" per_view=\"2\"]\n[ilu_text_slide icon=\"quote\" caption=\"Анна, кофейня\"]Сайт сделали за неделю.[/ilu_text_slide]\n[ilu_text_slide icon=\"rocket\" caption=\"Олег, студия\"]Заявок стало вдвое больше.[/ilu_text_slide]\n[ilu_text_slide icon=\"star\" caption=\"Ирина, салон\"]Всё понятно и быстро.[/ilu_text_slide]\n[/ilu_text_slider]", 'view: single, cards · per_view: 1-3 · align: center, left, right · icon_shape: circle, square, none · background, color, icon_color="#hex" · навигация как у слайдера · slide: icon, image, title, caption', 'text_slider' ),
		array( 'Лайтбокс', 'Картинка или видео открывается на весь экран; между картинками страницы можно листать стрелками.', '[ilu_lightbox src="/wp-content/uploads/photo.jpg"]<img src="/wp-content/uploads/photo.jpg" alt="">[/ilu_lightbox]', 'src · type: image, iframe (видео YouTube или страница) · title (подпись)', 'lightbox' ),
		array( 'Обсудить проект', 'Кнопка открывает окно с формой заявки темы Iluhin, тема уже вписана. То же делает любая ссылка с адресом #discuss или #discuss:Тема.', '[ilu_discuss topic="Сайт для кафе"]Обсудить[/ilu_discuss]', 'topic (тема в форме) · style: accent, glass, ghost · size: s, m, l · center: yes', 'discuss' ),
		array( 'Приложение', 'Кнопки магазинов, GitHub и расширений браузеров; ниже сведения о файле для тех, кто скачивает его сам. Для файла из медиатеки размер и MD5 считаются сами.', '[ilu_app google_play="ru.example.app" app_store="1234567890" rustore="https://www.rustore.ru/catalog/app/ru.example" appgallery="C101234567" microsoft_store="https://apps.microsoft.com/detail/9n" github="https://github.com/iluhin/iluh.in" chrome="https://chromewebstore.google.com/detail/x" firefox="https://addons.mozilla.org/firefox/addon/x" edge="https://microsoftedge.microsoft.com/addons/detail/x" opera="https://addons.opera.com/extensions/details/x" apk="/files/app.apk" file="https://example.com/dl/Stable.exe" note="онлайн установщик" version="150.0.4078.105" filesize="1,63 МБ" bits="x86/x64" md5="156bd8373ca664497c30b7f254acaf4f"]', 'google_play, app_store, appgallery (ID или ссылка) · rustore, microsoft_store, github, chrome, firefox, edge, opera, apk (ссылки) · file (номер в медиатеке или адрес) · name · note · version · version_url · filesize · bits · md5 · theme: dark, light · align: left, center · background, color="#hex"', 'app' ),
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
				wp_enqueue_style( 'ilus-admin', ILUS_URI . '/assets/admin.css', array( 'dashicons' ), ilus_ver( 'assets/admin.css' ) );
				wp_enqueue_script( 'ilus-catalog', ILUS_URI . '/assets/catalog.js', array( 'ilus-builder' ), ilus_ver( 'assets/catalog.js' ), true );
				ilus_builder_enqueue( 'reference' );
			}
		);
	}
);

/** Examples are inert on the catalog page. The builder renders the live preview. */
function ilus_catalog_extras( $schema ) {
	$end = $schema['countdown']['fields']['end']['default'];
	return array(
		'code' => "[ilu_code]\nconst hello = 'Привет';\nconsole.log(hello);\n[/ilu_code]",
		'pricing' => "[ilu_pricing]\n[ilu_plan title=\"Старт\" price=\"15 000 ₽\" url=\"/contacts/\"]Дизайн страницы\nМобильная версия[/ilu_plan]\n[ilu_plan title=\"Бизнес\" price=\"35 000 ₽\" badge=\"Рекомендую\" url=\"/contacts/\"]Всё из тарифа «Старт»\nКаталог и аналитика[/ilu_plan]\n[/ilu_pricing]",
		'countdown' => '[ilu_countdown end="' . $end . '" title="До завершения акции" done="Акция завершена"]',
		'schedule' => '[ilu_schedule end="' . $end . '"]Принимаю заявки на консультацию.[/ilu_schedule]',
		'goal' => '[ilu_goal title="Места на семинаре" value="18" max="25" unit="мест"]',
		'qr' => '[ilu_qr url="' . home_url( '/' ) . '" caption="Открыть на телефоне"]',
		'compare' => '[ilu_compare left="До" right="После" position="50"]',
		'expand' => '[ilu_expand intro="С чего начинается работа над сайтом?"]Сначала обсуждаем задачи, аудиторию и сроки. Затем согласуем структуру и прототип.[/ilu_expand]',
		'related' => '[ilu_related by="category" limit="3" photos="yes" title="Читайте также"]',
	);
}

function ilus_reference_page() {
	$shell = function_exists( 'iluhin_tools_shell_open' );
	$schema = ilus_schema();
	$groups = ilus_schema_groups();
	$lead = 'Выберите пример, настройте его и вставьте код в блок «Шорткод ILUHIN».';
	if ( $shell ) {
		iluhin_tools_shell_open( 'shortcodes', 'Шорткоды', $lead );
	} else {
		echo '<div class="wrap"><h1>Шорткоды</h1><p>' . esc_html( $lead ) . '</p>';
	}
	$rows = array_column( ilus_reference(), null, 4 );
	$img = ILUS_URI . '/assets/';
	$rows['slider'][2] = '[ilu_slider ratio="16:9"][ilu_slide src="' . $img . 'before.svg" caption="До"][ilu_slide src="' . $img . 'after.svg" caption="После"][/ilu_slider]';
	$rows['lightbox'][2] = '[ilu_lightbox src="' . $img . 'after.svg"]Открыть изображение[/ilu_lightbox]';
	$extra = ilus_catalog_extras( $schema );
	$descriptions = array(
		'quote' => 'Цитата с автором, ссылкой и форматированием текста.',
		'schedule' => 'Показать фрагмент только в нужные даты.',
		'compare' => 'Сравнить две картинки, двигая ползунок.',
		'related' => 'Автоматическая подборка по рубрикам или меткам.',
		'goal' => 'Показать, сколько уже собрано или сколько мест занято.',
		'qr' => 'Открыть ссылку на телефоне без ручного ввода.',
		'countdown' => 'Показать время до события и сообщение после него.',
		'slider' => 'Галерея фото и видео с каруселью, превью или историями.',
		'app' => 'Кнопки магазинов, загрузка файла и данные о версии.',
		'text_callout' => 'Выделить фразу цветом и анимацией.',
		'discuss' => 'Открыть форму заявки с готовой темой проекта.',
	);
	?>
	<div class="ilcat">
		<div class="ic-tools">
			<label class="ic-find"><svg width="19" height="19" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="10" cy="10" r="7"/><path d="M15 15l6 6"/></svg><input type="search" aria-label="Найти шорткод" placeholder="Название, задача или код…" autocomplete="off"><kbd>/</kbd></label>
			<div class="ic-view" role="group" aria-label="Вид каталога">
				<button type="button" data-view="grid" aria-pressed="true" aria-label="Карточки" title="Карточки"><svg width="17" height="17" aria-hidden="true" viewBox="0 0 20 20" fill="currentColor"><path d="M1 1h8v8H1zM11 1h8v8h-8zM1 11h8v8H1zM11 11h8v8h-8z"/></svg></button>
				<button type="button" data-view="list" aria-pressed="false" aria-label="Список" title="Список"><svg width="18" height="18" aria-hidden="true" viewBox="0 0 20 20" stroke="currentColor" stroke-width="2"><path d="M1 4h3m2 0h13M1 10h3m2 0h13M1 16h3m2 0h13"/></svg></button>
			</div>
			<div class="ic-tabs" role="group" aria-label="Разделы каталога">
				<?php foreach ( array( 'all' => 'Все', 'fav' => '★ Избранное', 'new' => 'Новое' ) + $groups as $key => $label ) : ?>
					<button type="button" data-filter="<?php echo esc_attr( $key ); ?>" aria-pressed="<?php echo 'all' === $key ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?><small></small></button>
				<?php endforeach; ?>
			</div>
		</div>
		<div class="ic-results">
		<?php foreach ( $groups as $key => $label ) : ?>
			<section class="ic-section" data-group="<?php echo esc_attr( $key ); ?>">
				<h3><?php echo esc_html( $label ); ?> <small></small></h3>
				<div class="ic-grid">
				<?php foreach ( $schema as $tag => $entry ) :
					if ( $entry['group'] !== $key ) { continue; }
					$title = $entry['title'];
					$example = $extra[ $tag ] ?? $rows[ $tag ][2] ?? '[ilu_' . $tag . ']';
					$attrs = $rows[ $tag ][3] ?? implode( ' · ', array_keys( $entry['fields'] ) );
					if ( isset( $entry['child'] ) && isset( $extra[ $tag ] ) ) {
						$attrs .= 'ilu_' . $entry['child']['tag'] . ' — ' . implode( ' · ', array_keys( $entry['child']['fields'] ) );
					}
					?>
					<article class="ic-card" data-name="<?php echo esc_attr( $tag ); ?>" data-new="<?php echo isset( $extra[ $tag ] ) ? '1' : '0'; ?>">
						<div class="ic-visual">
							<button type="button" class="ic-sample" data-ilus-builder-tag="<?php echo esc_attr( $tag ); ?>" aria-label="<?php echo esc_attr( 'Посмотреть пример — ' . $title ); ?>"><span aria-hidden="true"></span></button>
							<?php if ( isset( $extra[ $tag ] ) ) { echo '<span class="ic-new">Новое</span>'; } ?>
							<button type="button" class="ic-star" aria-pressed="false" aria-label="<?php echo esc_attr( 'В избранное — ' . $title ); ?>" title="В избранное">☆</button>
						</div>
						<div class="ic-info"><span class="ic-category"><?php echo esc_html( $label ); ?></span><h4><?php echo esc_html( $title ); ?></h4>
						<p><?php echo esc_html( $descriptions[ $tag ] ?? $rows[ $tag ][1] ?? $entry['desc'] ); ?></p></div>
						<div class="ic-actions">
							<button type="button" class="ic-open" data-ilus-builder-tag="<?php echo esc_attr( $tag ); ?>">Настроить</button>
							<button type="button" class="ic-code" aria-expanded="false" aria-controls="ic-<?php echo esc_attr( $tag ); ?>">Код</button>
							<button type="button" class="ic-copy" title="Скопировать пример" aria-label="<?php echo esc_attr( 'Скопировать пример — ' . $title ); ?>"><svg width="17" height="17" viewBox="0 0 20 20" stroke="currentColor" stroke-width="1.6" fill="none" aria-hidden="true"><rect x="7" y="7" width="11" height="11" rx="2"/><path d="M4 13H2V2h11v2"/></svg></button>
						</div>
						<div class="ic-source" id="ic-<?php echo esc_attr( $tag ); ?>" hidden>
							<textarea rows="4" readonly aria-label="<?php echo esc_attr( 'Код — ' . $title ); ?>"><?php echo esc_textarea( $example ); ?></textarea>
							<?php if ( $attrs ) { echo '<small>' . esc_html( $attrs ) . '</small>'; } ?>
						</div>
					</article>
				<?php endforeach; ?>
				</div>
			</section>
		<?php endforeach; ?>
		</div>
		<div class="ic-empty" hidden><p></p><button type="button" class="ic-open">Показать все</button></div>
		<div class="ic-status" role="status" aria-live="polite"></div>
	</div>
	<?php
	if ( $shell ) { iluhin_tools_shell_close(); } else { echo '</div>'; }
}
