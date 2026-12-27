<?php
defined( 'ABSPATH' ) || exit;

function ilus_extra_schema() {
	$end = wp_date( 'Y-m-d\T18:00', time() + 7 * DAY_IN_SECONDS );
	$zone = 'Часовой пояс сайта — ' . wp_timezone_string() . '.';
	$until = ilus_f( 'datetime-local', 'Окончание', $end, array( 'hint' => $zone ) );
	$entry = static function ( $title, $icon, $desc, $fields, $content = false ) {
		return compact( 'title', 'icon', 'desc', 'fields', 'content' ) + array( 'new' => true );
	};
	return array(
		'code' => array(
			'title' => 'Код', 'icon' => 'editor-code', 'group' => 'tools', 'new' => true,
			'desc' => 'Блок кода с подсветкой, кнопками «Выделить всё», «Скопировать» и скачиванием файлом.',
			'content' => "const hello = 'Привет';\nconsole.log(hello);",
			'fields' => array(
				'lang' => ilus_f_select( 'Язык', '', array( '' => 'Определить автоматически' ) + array_map( static function ( $lang ) {
					return $lang[0];
				}, ilus_code_langs() ) ),
				'name' => ilus_f( 'text', 'Имя файла без расширения', '', array( 'hint' => 'Пусто — code.' ) ),
			),
		),
		'pricing' => $entry( 'Тарифы', 'money-alt', 'Сравнение пакетов с ценами, условиями и кнопкой заказа.', array() ) + array(
			'child' => array(
				'tag' => 'plan', 'title' => 'Тариф', 'items' => 2, 'content' => 'Описание услуг',
				'presets' => array(
					array( 'title' => 'Старт', 'price' => '15 000 ₽', 'content' => "Дизайн страницы\nМобильная версия" ),
					array( 'title' => 'Бизнес', 'price' => '35 000 ₽', 'badge' => 'Рекомендую', 'content' => "Всё из тарифа «Старт»\nКаталог и аналитика" ),
				),
				'fields' => array(
					'title' => ilus_f( 'text', 'Название', 'Тариф' ), 'price' => ilus_f( 'text', 'Цена' ),
					'badge' => ilus_f( 'text', 'Метка выделенного тарифа' ),
					'button' => ilus_f( 'text', 'Кнопка', 'Выбрать' ), 'url' => ilus_f( 'url', 'Адрес кнопки', '/contacts/' ),
				),
			),
		),
		'countdown' => $entry( 'Обратный отсчёт', 'clock', 'Таймер до события с заменой на сообщение после окончания.', array(
			'title' => ilus_f( 'text', 'Заголовок', 'До завершения акции' ), 'end' => $until,
			'done' => ilus_f( 'text', 'После окончания', 'Акция завершена' ),
		) ),
		'schedule' => $entry( 'Показ по расписанию', 'calendar-alt', 'Публикация фрагмента на заданный срок. При кешировании страницы учитывайте срок обновления кеша.', array(
			'start' => ilus_f( 'datetime-local', 'Начало', '', array( 'hint' => 'Пусто — сразу.' ) ), 'end' => $until,
			'fallback' => ilus_f( 'text', 'Текст вне периода', '', array( 'hint' => 'Оставьте пустым, чтобы скрыть блок.' ) ),
		), 'Принимаю заявки на консультацию.' ),
		'goal' => $entry( 'Прогресс до цели', 'chart-bar', 'Процент рассчитывается по текущему значению и цели.', array(
			'title' => ilus_f( 'text', 'Заголовок', 'Места на семинаре' ),
			'value' => ilus_f_num( 'Уже занято / собрано', 18, 0, 1000000000 ), 'max' => ilus_f_num( 'Цель', 25, 1, 1000000000 ),
			'unit' => ilus_f( 'text', 'Единица', 'мест' ), 'color' => ilus_f_color( 'Цвет шкалы' ),
		) ),
		'qr' => $entry( 'QR-код', 'smartphone', 'Ссылка для перехода с компьютера на телефон. Код создаётся в браузере.', array(
			'url' => ilus_f( 'url', 'Полный адрес', home_url( '/' ) ),
			'caption' => ilus_f( 'text', 'Подпись', 'Открыть на телефоне' ), 'size' => ilus_f_num( 'Размер', 168, 100, 480, 'px' ),
		) ),
		'compare' => $entry( 'До и после', 'image-flip-horizontal', 'Сравнение двух изображений ползунком. Замените демонстрационные картинки своими.', array(
			'before' => ilus_f( 'image', 'До' ), 'after' => ilus_f( 'image', 'После' ),
			'left' => ilus_f( 'text', 'Слева', 'До' ), 'right' => ilus_f( 'text', 'Справа', 'После' ),
			'position' => ilus_f_num( 'Положение разделителя', 50, 0, 100, '%' ),
		) ),
		'expand' => $entry( 'Читать дальше', 'arrow-down-alt2', 'Вступление видно сразу, продолжение раскрывается без перехода.', array(
			'intro' => ilus_f( 'textarea', 'Вступление', 'С чего начинается работа над сайтом?' ),
			'more' => ilus_f( 'text', 'Открыть', 'Читать дальше' ), 'less' => ilus_f( 'text', 'Закрыть', 'Свернуть' ),
		), 'Сначала обсуждаем задачи, аудиторию и сроки. Затем согласуем структуру и прототип.' ),
		'related' => $entry( 'Похожие записи', 'admin-post', 'Подбор по рубрикам или меткам текущей записи. В предпросмотре и на страницах — последние публикации.', array(
			'title' => ilus_f( 'text', 'Заголовок', 'Читайте также' ),
			'by' => ilus_f_select( 'Подбирать', 'category', array( 'category' => 'По рубрикам', 'tag' => 'По меткам', 'latest' => 'Последние' ) ),
			'limit' => ilus_f_num( 'Количество', 3, 1, 9 ), 'photos' => ilus_f_yes( 'Миниатюры', 'yes' ),
		) ),
	);
}
