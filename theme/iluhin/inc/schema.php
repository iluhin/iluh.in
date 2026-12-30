<?php
/**
 * Settings schema: one place that drives the admin form, defaults and sanitizing.
 *
 * Field types: text, textarea, url, email, image, video, select, checkbox, color, number, date, icon, repeater.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

/** Icons available for service rows (ids of the bundled SVG sprite). */
function iluhin_service_icons() {
	return array(
		'globe'          => 'Сайт',
		'code'           => 'Код',
		'gear-six'       => 'Автоматизация',
		'graduation-cap' => 'Обучение',
		'briefcase'      => 'Управление',
		'camera'         => 'Фото',
		'video-camera'   => 'Видео',
		'pen-nib'        => 'Тексты',
		'chart-line-up'  => 'Рост',
		'users'          => 'Команда',
		'megaphone'      => 'Продвижение',
		'shopping-cart'  => 'Магазин',
		'wrench'         => 'Ремонт',
		'lightbulb'      => 'Идея',
		'rocket-launch'  => 'Запуск',
	);
}

/** Default services; also the source for filling "more" and "link" into services saved before those fields. */
function iluhin_default_services() {
	return array(
		array( 'icon' => 'globe', 'title' => 'Сайты под ключ', 'text' => 'Структура, дизайн, тексты, SEO и поддержка.', 'price' => 'от 5 000 ₽', 'more' => "Структура и прототип\nДизайн под бренд\nСайт на WordPress или HTML\nТексты и SEO-основа\nХостинг, домен и почта\nПоддержка после запуска", 'link' => '/#prices', 'link_label' => 'Тарифы на сайты' ),
		array( 'icon' => 'gear-six', 'title' => 'Автоматизация', 'text' => 'Bitrix24, 1С и веб-сервисы без ручной рутины.', 'price' => 'по задаче', 'more' => "Bitrix24: воронки, задачи, роботы\nОбмен с 1С\nЗаявки и запись с сайта\nУведомления в Telegram\nОтчёты без ручного сбора", 'link' => '', 'link_label' => 'Подробнее' ),
		array( 'icon' => 'graduation-cap', 'title' => 'Обучение команд', 'text' => 'Курсы и видеоинструкции для сотрудников.', 'price' => 'по задаче', 'more' => "Курсы для новых сотрудников\nВидеоинструкции по процессам\nАдаптация и наставничество\nHR-бренд", 'link' => '', 'link_label' => 'Подробнее' ),
		array( 'icon' => 'briefcase', 'title' => 'Операционное управление', 'text' => 'Запуск точек, люди, инвентаризации, аналитика.', 'price' => 'консультации', 'more' => "Запуск точек продаж\nПодбор и обучение команды\nИнвентаризации и учёт\nАналитика и планы продаж", 'link' => '', 'link_label' => 'Подробнее' ),
		array( 'icon' => 'camera', 'title' => 'Медиа и тексты', 'text' => 'Съёмка, монтаж, ретушь и посты живым языком.', 'price' => 'по задаче', 'more' => "Фото- и видеосъёмка\nМонтаж и ретушь\nПосты и статьи\nТексты для сайта", 'link' => '', 'link_label' => 'Подробнее' ),
	);
}

/** Fields every photo-card panel shares. */
function iluhin_panel_fields( $nav, $card_title, $image, $heading, $video = '' ) {
	return array(
		'enabled'    => array( 'type' => 'checkbox', 'label' => 'Показывать раздел', 'default' => true ),
		'nav'        => array( 'type' => 'text', 'label' => 'Пункт в меню', 'default' => $nav ),
		'heading'    => array( 'type' => 'text', 'label' => 'Заголовок раздела', 'default' => $heading ),
		'card_title' => array( 'type' => 'text', 'label' => 'Надпись на фото', 'default' => $card_title ),
		'card_image' => array( 'type' => 'image', 'label' => 'Фото карточки', 'default' => $image, 'help' => 'Вертикальное фото, от 900 px по ширине.' ),
		'card_video' => array( 'type' => 'video', 'label' => 'Видео карточки', 'default' => $video, 'help' => 'Вместо фото: стоит на первом кадре, играет при наведении мыши, на телефоне по касанию. Без звука, MP4 до 10 секунд и 2 МБ.' ),
	);
}

/** Kinds of a resume contact tile: key => array( label, icon ). */
function iluhin_resume_ways() {
	return array(
		'email'    => array( 'Почта', 'envelope' ),
		'phone'    => array( 'Телефон', 'phone' ),
		'telegram' => array( 'Telegram', 'telegram' ),
		'whatsapp' => array( 'WhatsApp', 'whatsapp' ),
		'zoom'     => array( 'Zoom', 'video-camera' ),
		'teams'    => array( 'Teams', 'teams' ),
		'github'   => array( 'GitHub', 'github' ),
		'vk'       => array( 'ВКонтакте', 'vk' ),
		'youtube'  => array( 'YouTube', 'youtube' ),
		'instagram' => array( 'Instagram', 'instagram' ),
		'facebook' => array( 'Facebook', 'facebook' ),
		'twitter'  => array( 'X', 'twitter' ),
		'pinterest' => array( 'Pinterest', 'pinterest' ),
		'nowapp'   => array( 'Now', 'nowapp' ),
		'site'     => array( 'Сайт', 'globe' ),
		'link'     => array( 'Ссылка', 'arrow-up-right' ),
	);
}

/** Preview address of the 404 page: a made-up path, so the real page opens; ?nf= shows a look without saving it. */
function iluhin_notfound_url( $style = '' ) {
	return home_url( '/404-page/' . ( $style ? '?nf=' . $style : '' ) );
}

/** "See it on the site" link for the notes under the 404 looks. */
function iluhin_notfound_link( $style ) {
	return '<a href="' . esc_url( iluhin_notfound_url( $style ) ) . '" target="_blank">Посмотреть на сайте</a>';
}

/** Kinds of a resume contact for the select. */
function iluhin_resume_way_kinds() {
	return array_map( fn( $w ) => $w[0], iluhin_resume_ways() );
}

function iluhin_schema() {
	static $schema = null;
	if ( null !== $schema ) {
		return $schema;
	}

	$schema = array(
		'hero'     => array(
			'title'  => 'Главный экран',
			'icon'   => 'admin-home',
			'fields' => array(
				'nav'        => array( 'type' => 'text', 'label' => 'Пункт в меню', 'default' => 'Главная' ),
				'hi'         => array( 'type' => 'text', 'label' => 'Приветствие', 'default' => 'Привет, я' ),
				'first_name' => array( 'type' => 'text', 'label' => 'Имя', 'default' => 'Илья' ),
				'last_name'  => array( 'type' => 'text', 'label' => 'Фамилия', 'default' => 'Анисимов' ),
				'role'       => array( 'type' => 'text', 'label' => 'Чем занимаетесь', 'default' => 'Управление, обучение и цифровые решения для бизнеса' ),
				'photo'      => array( 'type' => 'image', 'label' => 'Портрет', 'default' => 'portrait-hero.webp', 'help' => 'Лучше квадратное фото на тёмном фоне, человек справа.' ),
				'grayscale'  => array( 'type' => 'checkbox', 'label' => 'Чёрно-белый портрет', 'default' => true ),
				'effect'     => array(
					'type'    => 'select',
					'label'   => 'Эффект портрета',
					'default' => 'particles',
					'options' => array(
						'particles' => 'Частицы',
						'liquid'    => 'Жидкое стекло',
						'develop'   => 'Проявка',
						'slices'    => 'Жалюзи',
						'spot'      => 'Прожектор',
						'none'      => 'Без эффекта',
					),
					'help'    => 'Частицы: фото собирается из точек и рассыпается под курсором. Жидкое стекло: проступает сквозь рябь, за курсором ходит линза. Проявка: проявляется из темноты, как в фотолаборатории. Жалюзи: собирается из полос, полосы тянутся за курсором. Прожектор: свет выхватывает лицо и следует за курсором. Посетители с отключённой анимацией видят просто фото.',
				),
				'scroll_hint' => array(
					'type'    => 'select',
					'label'   => 'Подсказка «Листайте вниз»',
					'default' => 'mouse',
					'options' => array(
						'mouse'   => 'Мышь с колёсиком',
						'line'    => 'Бегущая линия',
						'chevron' => 'Две стрелки',
						'text'    => 'Надпись с чертой',
						'none'    => 'Без подсказки',
					),
					'help'    => 'Появляется внизу первого экрана главной, если гость несколько секунд ничего не делает, и исчезает при первой прокрутке, клике или нажатии клавиши.',
				),
				'cta'        => array( 'type' => 'text', 'label' => 'Главная кнопка', 'default' => 'Познакомиться' ),
				'cta2'       => array( 'type' => 'text', 'label' => 'Вторая кнопка (к кейсам)', 'default' => 'Кейсы', 'help' => 'Оставьте пустым, чтобы скрыть.' ),
			),
		),
		'about'    => array(
			'title'  => 'Обо мне',
			'icon'   => 'id-alt',
			'fields' => iluhin_panel_fields( 'Обо мне', 'История за кадром', 'portrait-light.webp', 'Обо мне', 'about-me.mp4' ) + array(
				'facts'      => array(
					'type'    => 'repeater',
					'label'   => 'Факты',
					'add'     => 'Добавить факт',
					'fields'  => array(
						'label' => array( 'type' => 'text', 'label' => 'Название' ),
						'value' => array( 'type' => 'text', 'label' => 'Значение' ),
					),
					'default' => array(
						array( 'label' => 'Имя', 'value' => 'Илья Анисимов' ),
						array( 'label' => 'Возраст', 'value' => '{age}' ),
						array( 'label' => 'Город', 'value' => 'Мурманск' ),
						array( 'label' => 'Образование', 'value' => 'Высшее' ),
						array( 'label' => 'Семья', 'value' => 'Холост' ),
						array( 'label' => 'Дети', 'value' => 'Нет' ),
						array( 'label' => 'Опыт', 'value' => '16 лет в управлении и цифре' ),
						array( 'label' => 'Почта', 'value' => 'web@iluh.in' ),
						array( 'label' => 'Формат', 'value' => 'Встреча в Мурманске или видеозвонок' ),
					),
				),
				'freelance'     => array(
					'type'    => 'select',
					'label'   => 'Фриланс',
					'default' => 'on',
					'options' => array( 'on' => 'Доступен', 'off' => 'Недоступен' ),
					'help'    => 'Плашка со статусом в «Обо мне» и в резюме. Факт «Фриланс» больше не нужен: он скрыт.',
				),
				'freelance_on'  => array( 'type' => 'text', 'label' => 'Текст, когда доступен', 'default' => 'Беру новые проекты' ),
				'freelance_off' => array( 'type' => 'text', 'label' => 'Текст, когда недоступен', 'default' => 'Сейчас без новых проектов' ),
				'freelance_look' => array(
					'type'    => 'select',
					'label'   => 'Вид плашки «Фриланс»',
					'default' => 'pill',
					'options' => array( 'pill' => 'Капсула', 'tag' => 'Ярлык', 'signal' => 'Сигнал без рамки', 'ticket' => 'Карточка с полосой', 'neon' => 'Неон' ),
					'help'    => 'Цвет плашки показывает статус: зелёный, когда доступен, серый, когда нет. Видна в «Обо мне» и в резюме.',
				),
				'birth'      => array( 'type' => 'date', 'label' => 'Дата рождения', 'default' => '', 'help' => 'Нужна для возраста: впишите {age} в значение факта, и там будет, например, «34 года». Возраст пересчитывается сам. Пока дата пуста, такой факт скрыт.' ),
				'lead_title' => array( 'type' => 'text', 'label' => 'Подзаголовок', 'default' => 'Коротко' ),
				'lead'       => array( 'type' => 'textarea', 'label' => 'Текст о себе', 'default' => 'Начинал в рознице, руководил сетью офисов, запускал сервисный центр с нуля и обучал команды. Сейчас делаю сайты и автоматизацию для бизнеса: беру задачу целиком и сам отвечаю за результат.' ),
				'btn_label'  => array( 'type' => 'text', 'label' => 'Кнопка', 'default' => 'Полное резюме' ),
				'btn_url'    => array( 'type' => 'url', 'label' => 'Ссылка кнопки', 'default' => '/resume/' ),
			),
		),
		'services' => array(
			'title'  => 'Услуги и цифры',
			'icon'   => 'portfolio',
			'fields' => iluhin_panel_fields( 'Услуги', 'Беру задачу целиком', 'portrait-suit.webp', 'Услуги', 'services.mp4' ) + array(
				'items'       => array(
					'type'    => 'repeater',
					'label'   => 'Услуги',
					'add'     => 'Добавить услугу',
					'fields'  => array(
						'icon'  => array( 'type' => 'icon', 'label' => 'Иконка' ),
						'title' => array( 'type' => 'text', 'label' => 'Название' ),
						'text'  => array( 'type' => 'text', 'label' => 'Одна строка описания' ),
						'price' => array( 'type' => 'text', 'label' => 'Цена' ),
						'more'  => array( 'type' => 'textarea', 'label' => 'Что входит (по строке на пункт)', 'help' => 'Показывается на странице «Услуги».' ),
						'link'  => array( 'type' => 'url', 'label' => 'Ссылка «Подробнее»', 'help' => 'Необязательно. Например /#prices для тарифов на сайты.' ),
						'link_label' => array( 'type' => 'text', 'label' => 'Текст ссылки', 'default' => 'Подробнее' ),
						'desc'  => array( 'type' => 'textarea', 'label' => 'Подробный рассказ', 'help' => 'Абзац или два на странице «Услуги»: для кого услуга, как проходит работа, что получится в итоге.' ),
						'photo' => array( 'type' => 'image', 'label' => 'Фото услуги', 'help' => 'Широкое фото или скриншот для страницы «Услуги». Без фото блок остаётся текстовым.' ),
						'color' => array( 'type' => 'color', 'label' => 'Цвет услуги', 'help' => 'Своя подсветка блока на странице «Услуги»: иконка, галочки, номер. Пусто: цвет сайта.' ),
					),
					'default' => iluhin_default_services(),
				),
				'btn_label'   => array( 'type' => 'text', 'label' => 'Кнопка под услугами', 'default' => 'Все услуги', 'help' => 'Пустой текст скрывает кнопку.' ),
				'btn_url'     => array( 'type' => 'url', 'label' => 'Ссылка кнопки', 'default' => '/services/' ),
				'page_photo'  => array( 'type' => 'image', 'label' => 'Фото в шапке страницы «Услуги»', 'default' => '', 'help' => 'Портрет или рабочее фото справа от заголовка. Пусто: берётся фото карточки услуг.' ),
				'page_lead'   => array( 'type' => 'textarea', 'label' => 'Вступление на странице «Услуги»', 'default' => 'От идеи и структуры до запуска, обучения людей и поддержки. Ниже то, с чем приходят чаще всего. Не нашли своего? Напишите, соберу решение под задачу.' ),
				'stats_title' => array( 'type' => 'text', 'label' => 'Подзаголовок цифр', 'default' => 'В цифрах' ),
				'stats'       => array(
					'type'    => 'repeater',
					'label'   => 'Цифры',
					'add'     => 'Добавить цифру',
					'max'     => 4,
					'fields'  => array(
						'prefix' => array( 'type' => 'text', 'label' => 'Перед числом', 'help' => 'Например > или ~. Можно оставить пустым.' ),
						'number' => array( 'type' => 'number', 'label' => 'Число' ),
						'suffix' => array( 'type' => 'text', 'label' => 'После числа', 'help' => 'Например + или %.' ),
						'label'  => array( 'type' => 'text', 'label' => 'Подпись' ),
					),
					'default' => array(
						array( 'number' => 16, 'label' => 'лет практики' ),
						array( 'number' => 53, 'label' => 'завершённых проекта' ),
						array( 'number' => 34, 'label' => 'довольных клиента' ),
						array( 'prefix' => '>', 'number' => 7000, 'label' => 'публикаций в блоге' ),
					),
				),
			),
		),
		'path'     => array(
			'title'  => 'Опыт',
			'icon'   => 'calendar-alt',
			'fields' => iluhin_panel_fields( 'Опыт', 'Шестнадцать лет пути', 'experience.webp', 'Опыт', 'experience.mp4' ) + array(
				'work_title' => array( 'type' => 'text', 'label' => 'Заголовок списка работы', 'default' => 'Работа', 'help' => 'На широком экране работа и образование стоят двумя колонками.' ),
				'roles'      => array(
					'type'    => 'repeater',
					'label'   => 'Места работы',
					'add'     => 'Добавить место работы',
					'fields'  => array(
						'year'  => array( 'type' => 'text', 'label' => 'Год' ),
						'title' => array( 'type' => 'text', 'label' => 'Должность и компания' ),
						'logo'  => array( 'type' => 'image', 'label' => 'Логотип компании', 'help' => 'Квадратный, от 120 px. Без логотипа покажутся буквы названия.' ),
						'text'  => array( 'type' => 'textarea', 'label' => 'Что делал', 'help' => 'Можно подробно, с абзацами. На главной видна первая строка и кнопка «Развернуть», в полном резюме текст целиком.' ),
					),
					'default' => array(
						array( 'year' => '2026', 'title' => 'Цифровые решения, пивоварня «Пилигрим»', 'text' => 'Сайт с доставкой, почта на домене, Bitrix24 и автоматизация.' ),
						array( 'year' => '2024', 'title' => 'Управляющий розничной сети', 'text' => 'Точки продаж, команда, инвентаризации и аналитика.' ),
						array( 'year' => '2021', 'title' => 'Обучение и развитие персонала', 'text' => 'OKRAINA.TEAM: курсы, видеоинструкции, HR-бренд.' ),
						array( 'year' => '2019', 'title' => 'Территориальный управляющий', 'text' => 'Сеть офисов в Мурманске и области.' ),
						array( 'year' => '2017', 'title' => 'Сервисный центр с нуля', 'text' => 'Ремонт техники Apple: менеджмент и инженерия.' ),
						array( 'year' => '2015', 'title' => 'Начальник отдела, федеральная сеть', 'text' => 'План продаж, люди, мерчандайзинг.' ),
					),
				),
				'edu_title'  => array( 'type' => 'text', 'label' => 'Заголовок списка образования', 'default' => 'Образование' ),
				'education'  => array(
					'type'    => 'repeater',
					'label'   => 'Образование, курсы и награды',
					'add'     => 'Добавить строку',
					'max'     => 12,
					'fields'  => array(
						'year'  => array( 'type' => 'text', 'label' => 'Год' ),
						'title' => array( 'type' => 'text', 'label' => 'Что и где' ),
						'text'  => array( 'type' => 'text', 'label' => 'Подробнее' ),
						'doc'   => array( 'type' => 'image', 'label' => 'Скан документа', 'help' => 'Откроется на весь экран по ссылке «Документ».' ),
					),
					'default' => array(
						array( 'year' => '2007', 'title' => 'Менеджер организации, МГТУ', 'text' => 'Диплом по специальности «Менеджмент организации», специализация: производственный менеджмент.', 'doc' => 0 ),
						array( 'year' => '2017', 'title' => 'Школа инженеров и менеджеров, Pedant.ru', 'text' => 'Теоретическое и практическое обучение.', 'doc' => 0 ),
						array( 'year' => '2014', 'title' => 'Благодарность, ОАО «Финотдел»', 'text' => 'За ответственность, упорство в достижении целей и профессионализм.', 'doc' => 0 ),
						array( 'year' => '2009', 'title' => 'Тренинг тренеров, МТС', 'text' => 'Программа «Практика продаж».', 'doc' => 0 ),
						array( 'year' => '2009', 'title' => 'Победитель конкурса, МТС', 'text' => '«Мастер дистанционных курсов».', 'doc' => 0 ),
						array( 'year' => '2001', 'title' => 'УКЦ ComLine', 'text' => 'Графический дизайн в Photoshop, основы веб-дизайна.', 'doc' => 0 ),
					),
				),
				'skills'     => array( 'type' => 'textarea', 'label' => 'Навыки (по строке)', 'default' => "Сайты на WordPress\nHTML, CSS, JavaScript\nBitrix24 и 1С\nАвтоматизация процессов\nУправление командой\nОбучение персонала\nФото, видео и монтаж\nТексты и SEO", 'help' => 'Показываются на странице полного резюме.' ),
				'link_label' => array( 'type' => 'text', 'label' => 'Ссылка под списком', 'default' => 'Полное резюме', 'help' => 'Страница /resume/ с шаблоном «Полное резюме» собирается сама из этих настроек: опыт, образование, навыки, факты и контакты. Её можно распечатать или сохранить в PDF.' ),
				'link_url'   => array( 'type' => 'url', 'label' => 'Адрес ссылки', 'default' => '/resume/' ),
				'cv_pdf'     => array( 'type' => 'url', 'label' => 'Файл резюме (PDF)', 'default' => '', 'help' => 'Его скачивает кнопка «Сохранить в PDF» на странице резюме. Пусто: резюме, которое идёт с темой. Чтобы заменить, загрузите PDF в «Медиафайлы» и вставьте сюда его адрес.' ),
			),
		),
		'cases'    => array(
			'title'  => 'Кейсы',
			'icon'   => 'format-gallery',
			'fields' => iluhin_panel_fields( 'Кейсы', 'Сделано руками', 'portrait-hero.webp', 'Кейсы', 'cases.mp4' ) + array(
				'view'      => array(
					'type'    => 'select',
					'label'   => 'Вид кейсов',
					'default' => 'grid',
					'pics'    => true,
					'options' => array( 'grid' => 'Сетка в две колонки', 'featured' => 'Первая крупно', 'mosaic' => 'Мозаика', 'list' => 'Список с миниатюрами' ),
					'help'    => 'На телефоне все виды выстраиваются в одну колонку.',
				),
				'count'     => array( 'type' => 'number', 'label' => 'Сколько работ показать', 'default' => 3, 'min' => 1, 'max' => 6, 'help' => 'Работы берутся из раздела «Работы» в меню слева: заголовок, миниатюра и отрывок.' ),
				'page_view' => array(
					'type'    => 'select',
					'label'   => 'Вид страницы «Работы»',
					'default' => 'grid',
					'pics'    => true,
					'options' => array( 'grid' => 'Сетка', 'featured' => 'Первая крупно', 'mosaic' => 'Мозаика', 'list' => 'Список' ),
					'help'    => 'Страница со всеми работами и категориями. Мозаика: плитки разного размера, подпись поверх фото. Список: миниатюра слева, текст справа. Нажатие на фото открывает карточку работы поверх страницы, стрелка ведёт сразу на страницу работы.',
				),
				'infinite'  => array( 'type' => 'checkbox', 'label' => 'Подгружать следующую страницу работ при прокрутке до конца', 'default' => true, 'help' => 'Как в блоге: внизу значок загрузки, работы добавляются в сетку. Выключено: внизу кнопки страниц.' ),
				'all_label' => array( 'type' => 'text', 'label' => 'Плитка «все работы»', 'default' => 'Все работы' ),
				'all_url'   => array( 'type' => 'url', 'label' => 'Ссылка плитки', 'default' => '/portfolio/' ),
			),
		),
		'prices'   => array(
			'title'  => 'Тарифы',
			'icon'   => 'money-alt',
			'fields' => iluhin_panel_fields( 'Тарифы', 'Цены без сюрпризов', 'pricing.webp', 'Тарифы на сайты', 'pricing.mp4' ) + array(
				'view'  => array(
					'type'    => 'select',
					'label'   => 'Вид тарифов на главной',
					'default' => 'table',
					'pics'    => true,
					'options' => array( 'table' => 'Таблица сравнения', 'cards' => 'Переключатель тарифов', 'rows' => 'Тариф в строку' ),
					'help'    => 'Таблица сравнивает пункты всех тарифов. Переключатель: одна карточка с кнопками тарифов, на младшем тарифе лишние пункты улетают в сторону, на телефоне вниз, нажатие на пункт возвращает тариф, где он есть. В строку: тариф, цена и то, что входит, одной полосой.',
				),
				'page_view'  => array(
					'type'    => 'select',
					'label'   => 'Вид страницы «Тарифы»',
					'default' => 'cards',
					'pics'    => true,
					'options' => array( 'cards' => 'Карточки', 'table' => 'Таблица', 'rows' => 'В строку', 'steps' => 'Лесенка', 'pick' => 'Витрина' ),
					'help'    => 'Отдельная страница со всеми тарифами. Карточки: полный список у каждого тарифа. Таблица: сравнение по пунктам. В строку и Лесенка: каждый тариф показывает, что добавляет к предыдущему. Витрина: слева выбор тарифа, справа он крупно, с текстом и скриншотом его страницы.',
				),
				'page_lead'  => array( 'type' => 'textarea', 'label' => 'Текст в шапке страницы «Тарифы»', 'default' => 'Выберите состав под свою задачу. Чего не хватает, можно добавить отдельно.' ),
				'page_photo' => array( 'type' => 'image', 'label' => 'Фото в шапке страницы «Тарифы»', 'default' => 0, 'help' => 'Пусто: фото карточки раздела. Вертикальное, от 900 px по ширине.' ),
				'plans' => array(
					'type'    => 'repeater',
					'label'   => 'Тарифы',
					'add'     => 'Добавить тариф',
					'max'     => 6,
					'fields'  => array(
						'name'     => array( 'type' => 'text', 'label' => 'Название' ),
						'price'    => array( 'type' => 'text', 'label' => 'Цена' ),
						'features' => array( 'type' => 'textarea', 'label' => 'Пункты (по строке на пункт)', 'help' => 'Перечислите все пункты во всех тарифах. Минус в начале строки значит «не входит»: пункт будет зачёркнут. После двоеточия можно написать своё значение для тарифа, например «Обслуживание: год».' ),
						'featured' => array( 'type' => 'checkbox', 'label' => 'Выделить' ),
						'page'     => array( 'type' => 'url', 'label' => 'Страница тарифа', 'help' => 'Пусто: подойдёт страница, в названии которой есть название тарифа в «кавычках», например «Тариф «PRO»». У тарифа со страницей в таблице появится ссылка «Подробнее».' ),
					),
					'default' => array(
						array( 'name' => 'Код', 'price' => 'от 5 000 ₽', 'features' => "Хостинг, домен и SSL\nМобильная версия\n-Управление сайтом\n-Почта на домене\n-Обслуживание и мониторинг\n-Тексты, графика и продвижение\n-Доработка плагинов\n-Приложение из сайта\n-Исходники проекта", 'featured' => false ),
						array( 'name' => 'Лайт', 'price' => 'от 15 000 ₽', 'features' => "Хостинг, домен и SSL\nМобильная версия\nУправление сайтом: простой редактор\nПочта на домене\n-Обслуживание и мониторинг\n-Тексты, графика и продвижение\n-Доработка плагинов\n-Приложение из сайта\n-Исходники проекта", 'featured' => false ),
						array( 'name' => 'Базовый', 'price' => 'от 40 000 ₽', 'features' => "Хостинг, домен и SSL\nМобильная версия\nУправление сайтом: WordPress\nПочта на домене\nОбслуживание и мониторинг: год\n-Тексты, графика и продвижение\nДоработка плагинов: один плагин\n-Приложение из сайта\n-Исходники проекта", 'featured' => false ),
						array( 'name' => 'PRO', 'price' => 'от 70 000 ₽', 'features' => "Хостинг, домен и SSL\nМобильная версия\nУправление сайтом: WordPress\nПочта на домене\nОбслуживание и мониторинг: год\nТексты, графика и продвижение\nДоработка плагинов: под задачу\nПриложение из сайта: APK или EXE\nИсходники проекта", 'featured' => true ),
					),
				),
				'button' => array( 'type' => 'text', 'label' => 'Кнопка тарифа', 'default' => 'Обсудить', 'help' => 'Кнопка открывает окно с формой, тариф уже вписан в поле «Тема». Тарифы показываются таблицей сравнения: строки берутся из пунктов, минус значит прочерк.' ),
				'note'   => array( 'type' => 'text', 'label' => 'Примечание', 'default' => 'Нужно что-то вне тарифов? Соберу состав под задачу.' ),
			),
		),
		'reviews'  => array(
			'title'  => 'Отзывы',
			'icon'   => 'format-quote',
			'fields' => iluhin_panel_fields( 'Отзывы', 'Слово клиентам', 'portrait-close.webp', 'Отзывы', 'testimonials.mp4' ) + array(
				'items' => array(
					'type'    => 'repeater',
					'label'   => 'Отзывы',
					'add'     => 'Добавить отзыв',
					'max'     => 12,
					'fields'  => array(
						'text'    => array( 'type' => 'textarea', 'label' => 'Отзыв' ),
						'name'    => array( 'type' => 'text', 'label' => 'Имя' ),
						'company' => array( 'type' => 'text', 'label' => 'Компания или роль' ),
						'photo'   => array( 'type' => 'image', 'label' => 'Фото', 'help' => 'Квадратное, от 200 px. Без фото покажутся инициалы.' ),
					),
					'default' => array(
						array( 'text' => 'Илья, хочу выразить огромную благодарность за невероятную поддержку и профессионализм. Весьма важно иметь возможность обратиться за помощью по любым техническим и прочим вопросам, и я чувствую себя очень удачливым, что могу полагаться на тебя. Всегда готов помочь, и я ценю дружелюбный подход и готовность решать любые проблемы до конца. Я чувствую себя уверенно в том, что любые технические сложности будут решены быстро и профессионально.', 'name' => 'Александр Кузьмин', 'company' => 'ООО «ПЗК ГРУПП»', 'photo' => 0 ),
						array( 'text' => 'Работать с Ильей очень приятно, внимательно выслушивает и предлагает несколько вариантов воплощения! Делаю уже не первый сайт его руками и головой. Оперативно вносит необходимые правки, всегда имеет несколько вариантов для решения вашей задачи. Сайт получается быстрым, удобным и понятным для пользователя. Я просил создать сайт для своей строительной компании, Илья сделал это быстро и качественно, а так же помог с настройкой продвижения и оптимизации. Рекомендую!', 'name' => 'Игорь Галашевский', 'company' => 'Компания «Хороший Плотник»', 'photo' => 0 ),
						array( 'text' => 'Благодарим за оперативную реализацию проекта! Одной из ключевых задач было создание простого, но яркого и информативного одностраничника под монопродукт. В течение двух дней уже был утвержден макет сайта, Илья очень точно понял смысл проекта. Ещё несколько дней понадобилось для согласования наполнения. Блоки расположены очень логично, и в тоже время нет перегруза информацией. За SEO-оптимизацию отдельная благодарность! Обязательно будем обращаться ещё и рекомендовать партнёрам и коллегам.', 'name' => 'Екатерина Благовещенкова', 'company' => 'Компания «Время Бизнеса»', 'photo' => 0 ),
						array( 'text' => 'Хочу выразить благодарность Илье. Услышал все пожелания, предложил сразу несколько вариантов на выбор. В результате получили сайт такой как представляли. Работа сделана очень быстро и качественно.', 'name' => 'Кристина Кондратьева', 'company' => 'Предприниматель', 'photo' => 0 ),
						array( 'text' => 'Илья сделал отличный сайт визитку, подобрали стиль, помог с идеями по изюминкам (720 батареей, 110 кусочком пиццы), остроумно и со вкусом. Хороший минимализм. Гляньте мой сайт, Ваш получится не хуже.', 'name' => 'Денис Ушаков', 'company' => 'Ведущий мероприятий', 'photo' => 0 ),
						array( 'text' => 'Сайт который сделал для меня Илья выше всех похвал. Стиль, динамика, учтены все пожелания. Илья профессионал своего дела. С ним легко и комфортно работать.', 'name' => 'Татьяна Курыпова', 'company' => 'Владелец ногтевой студии', 'photo' => 0 ),
						array( 'text' => 'Благодарю Илью за проделанную работу! Оперативно включился в начале сотрудничества. Потом мы долго не могли определится что нужно нашей компании. Остановились на сайт визитка. Сложные мы были клиенты, но Илья справился с задачей. Результатом довольны.', 'name' => 'Олеся', 'company' => 'Арт-директор «MIR KAZOKU»', 'photo' => 0 ),
					),
				),
				'view'      => array(
					'type'    => 'select',
					'label'   => 'Вид отзывов',
					'default' => 'spotlight',
					'pics'    => true,
					'options' => array( 'spotlight' => 'Один отзыв и лица', 'grid' => 'Сетка, все сразу', 'strip' => 'Лента карточек' ),
					'help'    => 'Сетка видна только на компьютере, на телефоне отзывы всегда листаются по одному.',
				),
				'cta_title' => array( 'type' => 'text', 'label' => 'Призыв: заголовок', 'default' => 'Работали вместе?', 'help' => 'Строка под отзывами. Пустой заголовок её скрывает.' ),
				'cta_text'  => array( 'type' => 'text', 'label' => 'Призыв: текст', 'default' => 'Расскажите, как всё прошло. Отзыв появится здесь.' ),
				'cta_label' => array( 'type' => 'text', 'label' => 'Призыв: кнопка', 'default' => 'Оставить отзыв' ),
			),
		),
		'blog'     => array(
			'title'  => 'Блог',
			'icon'   => 'welcome-write-blog',
			'fields' => iluhin_panel_fields( 'Блог', 'Пишу о работе и жизни', 'portrait-light.webp', 'Свежие записи', 'blog.mp4' ) + array(
				'view'      => array(
					'type'    => 'select',
					'label'   => 'Вид записей',
					'default' => 'grid',
					'pics'    => true,
					'options' => array( 'grid' => 'Сетка карточек с фото', 'featured' => 'Главная крупно и список', 'list' => 'Компактный список' ),
					'help'    => 'В сетке при нечётном числе записей первая растягивается на всю ширину.',
				),
				'page_view' => array(
					'type'    => 'select',
					'label'   => 'Вид страницы блога',
					'default' => 'grid',
					'pics'    => true,
					'options' => array( 'grid' => 'Сетка', 'magazine' => 'Журнал', 'mosaic' => 'Мозаика', 'feed' => 'Лента' ),
					'help'    => 'Страница со всеми записями, рубрики и поиск. Журнал: первая запись крупно, заголовок поверх фото. Мозаика: плитки разного размера. Лента: фото слева, текст справа.',
				),
				'infinite'  => array( 'type' => 'checkbox', 'label' => 'Подгружать следующую страницу блога при прокрутке до конца', 'default' => true, 'help' => 'Внизу появляется значок загрузки, и записи добавляются в список. Выключено: внизу кнопки страниц.' ),
				'sidebar'   => array(
					'type'    => 'select',
					'label'   => 'Сайдбар на странице блога',
					'default' => 'off',
					'options' => array( 'off' => 'Без сайдбара', 'right' => 'Справа', 'left' => 'Слева' ),
					'help'    => 'Колонка рядом со списком записей, рубриками и результатами поиска. На телефоне уходит под записи. Что в ней: Внешний вид → Виджеты → «Сайдбар блога». Пока там пусто, показывается набор по умолчанию: поиск, об авторе, рубрики, свежие записи, метки. Их же можно расставить там по одному: виджеты «Илюхин: …».',
				),
				'sidebar_post'  => array(
					'type'    => 'select',
					'label'   => 'Сайдбар внутри записей',
					'default' => 'off',
					'options' => array( 'off' => 'Без сайдбара', 'right' => 'Справа', 'left' => 'Слева' ),
					'help'    => 'Отдельно от страницы блога: колонка рядом с текстом каждой записи. На телефоне уходит под запись.',
				),
				'sidebar_about' => array( 'type' => 'textarea', 'label' => 'Текст «Об авторе» в сайдбаре', 'default' => 'Пишу о сайтах, полезном софте и работе с людьми. Только то, что сам проверил на практике.' ),
				'count'     => array( 'type' => 'number', 'label' => 'Сколько записей показать', 'default' => 4, 'min' => 1, 'max' => 6 ),
				'all_label' => array( 'type' => 'text', 'label' => 'Кнопка', 'default' => 'Весь блог' ),
				'all_url'   => array( 'type' => 'url', 'label' => 'Ссылка кнопки', 'default' => '/blog/' ),
			),
		),
		'contact'  => array(
			'title'  => 'Контакты',
			'icon'   => 'email-alt',
			'fields' => iluhin_panel_fields( 'Контакты', 'Давайте знакомиться', 'portrait-hero.webp', 'Контакты', 'contact.mp4' ) + array(
				'lead'        => array( 'type' => 'text', 'wide' => true, 'label' => 'Текст над плитками', 'default' => 'Встреча в Мурманске или видеозвонок. Отвечаю сам, обычно в тот же день.' ),
				'email'       => array( 'type' => 'email', 'label' => 'Почта на сайте', 'default' => 'web@iluh.in' ),
				'phone'       => array( 'type' => 'text', 'label' => 'Телефон', 'default' => '+7 (911) 333 96 33', 'help' => 'Пустое поле скрывает строку.' ),
				'whatsapp'    => array( 'type' => 'text', 'label' => 'WhatsApp (номер)', 'default' => '+7 (911) 333 96 33', 'help' => 'Ссылка на чат соберётся из номера. Пустое поле скрывает строку.' ),
				'teams'       => array( 'type' => 'text', 'label' => 'Microsoft Teams', 'default' => '@iluhin', 'help' => 'Подпись на плитке. Пустое поле скрывает плитку.' ),
				'teams_url'   => array( 'type' => 'url', 'label' => 'Ссылка-приглашение Teams', 'default' => 'https://teams.live.com/l/invite/FEAh1VlFAc9LiqZIg', 'help' => 'С ней плитка Teams открывает встречу по клику.' ),
				'github'      => array( 'type' => 'url', 'label' => 'GitHub', 'default' => 'https://github.com/iluhin', 'help' => 'Пустое поле скрывает кнопку.' ),
				'form_to'     => array( 'type' => 'email', 'label' => 'Куда приходят заявки', 'default' => 'web@iluh.in', 'help' => 'Письма с формы уходят сюда через почту WordPress.' ),
				'topics'      => array( 'type' => 'textarea', 'label' => 'Темы в форме (по строке)', 'default' => "Автоматизация\nОбучение команды", 'help' => 'Названия тарифов добавятся сами.' ),
				'ask_title'   => array( 'type' => 'text', 'label' => 'Окно «Обсудить»: заголовок', 'default' => 'Обсудим задачу', 'help' => 'Окно с формой открывают кнопки тарифов и любая ссылка с адресом #discuss в записи или работе. Тема подставится из ссылки вида #discuss:Тема или из шорткода [ilu_discuss topic="Тема"]Обсудить[/ilu_discuss]. Заявки приходят на почту выше и сохраняются в разделе «Заявки» админки.' ),
				'ask_text'    => array( 'type' => 'text', 'label' => 'Окно «Обсудить»: текст', 'default' => 'Расскажите коротко, что нужно. Отвечу сам, обычно в тот же день.' ),
				'social_title' => array( 'type' => 'text', 'label' => 'Заголовок над соцсетями', 'default' => 'Подписывайтесь' ),
				'telegram'     => array( 'type' => 'url', 'label' => 'Telegram', 'default' => '', 'help' => 'Ссылка вида https://t.me/имя. Появится плиткой рядом с телефоном. Пустое поле скрывает плитку.' ),
				'zoom'         => array( 'type' => 'url', 'label' => 'Комната Zoom', 'default' => '', 'help' => 'Ссылка на постоянную комнату. Пустое поле скрывает плитку.' ),
				'vk'           => array( 'type' => 'url', 'label' => 'ВКонтакте', 'default' => 'https://vk.com/iluh_in' ),
				'youtube'      => array( 'type' => 'url', 'label' => 'YouTube', 'default' => 'https://youtube.com/iluhin' ),
				'instagram'    => array( 'type' => 'url', 'label' => 'Instagram', 'default' => 'https://instagram.com/iluhin', 'help' => 'Для Instagram и Facebook под кнопками появится обязательная пометка о Meta.' ),
				'facebook'     => array( 'type' => 'url', 'label' => 'Facebook', 'default' => 'https://facebook.com/iluhin' ),
				'twitter'      => array( 'type' => 'url', 'label' => 'X (Twitter)', 'default' => '', 'help' => 'Ссылка вида https://x.com/имя. Пустое поле скрывает кнопку.' ),
				'nowapp'       => array( 'type' => 'url', 'label' => 'Now', 'default' => 'https://nowapp.me/iluhin' ),
				'pinterest'    => array( 'type' => 'url', 'label' => 'Pinterest', 'default' => 'https://www.pinterest.com/iluhin/', 'help' => 'Пустое поле скрывает кнопку.' ),
				'ways_order'   => array(
					'type'    => 'order',
					'label'   => 'Порядок плиток',
					'default' => 'email,phone,whatsapp,telegram,zoom,teams',
					'items'   => array( 'email' => array( 'email' ), 'phone' => array( 'phone' ), 'whatsapp' => array( 'whatsapp' ), 'telegram' => array( 'telegram' ), 'zoom' => array( 'zoom' ), 'teams' => array( 'teams', 'teams_url' ) ),
				),
				'social_order' => array(
					'type'    => 'order',
					'label'   => 'Порядок соцсетей',
					'default' => 'vk,youtube,instagram,facebook,twitter,github,pinterest,nowapp',
					'items'   => array( 'vk' => array( 'vk' ), 'youtube' => array( 'youtube' ), 'instagram' => array( 'instagram' ), 'facebook' => array( 'facebook' ), 'twitter' => array( 'twitter' ), 'github' => array( 'github' ), 'pinterest' => array( 'pinterest' ), 'nowapp' => array( 'nowapp' ) ),
				),
				'more'         => array(
					'type'    => 'repeater',
					'label'   => 'Ещё контакты',
					'add'     => 'Добавить контакт',
					'max'     => 12,
					'help'    => 'Свои плитки и кнопки соцсетей, кроме тех, что выше. Появляются после них.',
					'fields'  => array(
						'place' => array(
							'type'    => 'select',
							'label'   => 'Где показать',
							'default' => 'tile',
							'options' => array( 'tile' => 'Плитка', 'social' => 'Кнопка соцсети' ),
						),
						'kind'  => array(
							'type'    => 'select',
							'label'   => 'Что это',
							'default' => 'link',
							'options' => iluhin_resume_way_kinds(),
						),
						'value' => array( 'type' => 'text', 'label' => 'Что показать', 'help' => 'Почта, номер, @имя в Telegram или адрес сайта.' ),
						'label' => array( 'type' => 'text', 'label' => 'Подпись', 'help' => 'Пусто: по виду контакта, например «Почта».' ),
						'link'  => array( 'type' => 'url', 'label' => 'Ссылка', 'help' => 'Для почты, телефона и WhatsApp соберётся сама. Для остального: адрес вида https://….' ),
					),
					'default' => array(),
				),
				'privacy_url' => array( 'type' => 'url', 'label' => 'Политика конфиденциальности', 'default' => '/privacy-policy/' ),
				'copyright'   => array( 'type' => 'text', 'label' => 'Подпись в подвале', 'default' => 'Илья Анисимов', 'help' => 'На сайте будет: © год и эта подпись.' ),
				'chip'        => array( 'type' => 'text', 'label' => 'Значок подвала', 'default' => '©iluhin', 'help' => 'Короткая надпись внизу экрана; полная строка с политикой раскрывается из неё.' ),
				'cookie_on'   => array( 'type' => 'checkbox', 'label' => 'Показывать плашку про cookie', 'default' => true, 'help' => 'Появляется при первом визите и скрывается после нажатия кнопки.' ),
				'cookie_text' => array( 'type' => 'textarea', 'label' => 'Текст плашки', 'default' => 'Сайт использует файлы cookie в своей работе. Продолжая пользоваться сайтом, вы даёте согласие на работу с этими файлами.' ),
				'cookie_link' => array( 'type' => 'text', 'label' => 'Ссылка на политику в плашке', 'default' => 'Подробнее', 'help' => 'Ведёт на политику конфиденциальности. Пустое поле убирает ссылку.' ),
				'cookie_btn'  => array( 'type' => 'text', 'label' => 'Кнопка плашки', 'default' => 'Хорошо' ),
			),
		),
		'resume'   => array(
			'title'  => 'Страница «Резюме»',
			'icon'   => 'media-document',
			'fields' => array(
				'photo' => array( 'type' => 'image', 'label' => 'Фото в резюме', 'default' => '', 'help' => 'Пусто: берётся фото карточки «Обо мне».' ),
				'ways'  => array(
					'type'    => 'repeater',
					'label'   => 'Контакты в резюме',
					'add'     => 'Добавить контакт',
					'max'     => 16,
					'help'    => 'Плитки в блоке «Контакты» резюме, сверху вниз. Пустой список: телефон, почта и Telegram из раздела «Контакты».',
					'fields'  => array(
						'kind'  => array(
							'type'    => 'select',
							'label'   => 'Что это',
							'default' => 'link',
							'options' => iluhin_resume_way_kinds(),
						),
						'value' => array( 'type' => 'text', 'label' => 'Что показать', 'help' => 'Почта, номер, @имя в Telegram или адрес сайта.' ),
						'label' => array( 'type' => 'text', 'label' => 'Подпись', 'help' => 'Пусто: по виду контакта, например «Почта».' ),
						'link'  => array( 'type' => 'url', 'label' => 'Ссылка', 'help' => 'Для почты, телефона и WhatsApp соберётся сама. Для остального: адрес вида https://….' ),
					),
					'default' => array(),
				),
			),
		),
		'notfound' => array(
			'title'  => 'Страница 404',
			'icon'   => 'editor-unlink',
			'fields' => array(
				'style'    => array(
					'type'    => 'select',
					'label'   => 'Вид страницы',
					'default' => 'maze',
					'options' => array(
						'maze'  => 'Лабиринт',
						'lens'  => 'Стеклянная линза',
						'spot'  => 'Прожектор',
						'frame' => 'Галерея',
						'note'  => 'Записка',
						'random' => 'Случайно',
					),
					'notes'   => array(
						'maze'  => 'Вместо нуля в «404» стоит логотип, а его цветной квадрат бродит по ходам и ищет выход. ' . iluhin_notfound_link( 'maze' ),
						'lens'  => 'Огромные контурные цифры, над ними плавает стеклянная линза: увеличивает и закрашивает то, что под ней. Следует за курсором или пальцем. ' . iluhin_notfound_link( 'lens' ),
						'spot'  => 'Тёмная комната, луч выхватывает цифры и портрет с главного экрана. Следует за курсором или пальцем. ' . iluhin_notfound_link( 'spot' ),
						'frame' => 'На стене висят четыре случайные ваши работы с обложками, каждая открывается по нажатию. Пятой картины нет: рама перекосилась, внутри карточка с адресом, который искал гость, а цифры выпали на пол. Нужны опубликованные «Работы», без них останется одна пустая рама. ' . iluhin_notfound_link( 'frame' ),
						'note'  => 'Страница ушла и оставила записку от руки, приклеенную на скотч. Текст записки меняется здесь же. ' . iluhin_notfound_link( 'note' ),
						'random' => 'При каждом открытии выбирается один из пяти видов. ' . iluhin_notfound_link( 'random' ) . ' (обновите страницу, чтобы увидеть другой)',
					),
					'help'    => 'Гости с отключённой анимацией видят ту же страницу без движения.',
				),
				'letter'   => array( 'type' => 'textarea', 'label' => 'Текст записки', 'default' => "Ушла искать себя.\nКогда вернусь, не знаю.\nP. S. Код от двери: 404", 'show_if' => array( 'style', 'note random' ), 'help' => 'Каждая строка пишется с новой строки. Лучше до пяти коротких строк.' ),
				'search'   => array( 'type' => 'checkbox', 'label' => 'Показывать поиск по блогу', 'default' => true ),
				'kicker'   => array( 'type' => 'text', 'label' => 'Надпись над заголовком', 'default' => 'Ошибка 404' ),
				'heading'  => array( 'type' => 'text', 'label' => 'Заголовок', 'default' => 'Такой страницы нет' ),
				'lead'     => array( 'type' => 'textarea', 'label' => 'Пояснение', 'default' => 'Она переехала, спряталась или её никогда не было. Начните с главной или загляните в блог.' ),
				'cta'      => array( 'type' => 'text', 'label' => 'Главная кнопка', 'default' => 'На главную', 'help' => 'Оставьте пустым, чтобы скрыть.' ),
				'cta_url'  => array( 'type' => 'url', 'label' => 'Ссылка главной кнопки', 'default' => '/' ),
				'cta2'     => array( 'type' => 'text', 'label' => 'Вторая кнопка', 'default' => 'Блог', 'help' => 'Оставьте пустым, чтобы скрыть.' ),
				'cta2_url' => array( 'type' => 'url', 'label' => 'Ссылка второй кнопки', 'default' => '', 'help' => 'Пусто: страница блога из раздела «Блог».' ),
			),
		),
		'seo'      => array(
			'title'  => 'Превью ссылок',
			'icon'   => 'share',
			'fields' => array(
				'description' => array( 'type' => 'textarea', 'label' => 'Описание сайта', 'default' => 'Илья Анисимов: управление, обучение и цифровые решения для бизнеса.', 'help' => 'Короткий текст под ссылкой в поиске и мессенджерах, до 200 знаков. У записей блога берётся их собственный анонс.' ),
				'image'       => array( 'type' => 'image', 'label' => 'Картинка превью', 'default' => 'share.jpg', 'help' => 'Её показывают Telegram, ВКонтакте и другие сервисы, когда делятся ссылкой. Лучше 1200 × 630. У записей блога берётся их обложка.' ),
			),
		),
		'look'     => array(
			'title'  => 'Внешний вид',
			'icon'   => 'admin-appearance',
			'fields' => array(
				'editor_style' => array(
					'type'    => 'checkbox',
					'label'   => 'Использовать стиль сайта в редакторе',
					'default' => false,
					'help'    => 'Шрифты, интервалы и цвета сайта в записях, страницах и работах. После сохранения обновите открытые редакторы. Если выключено, используется оформление WordPress.',
				),
				'fresh'     => array( 'type' => 'checkbox', 'label' => 'Всегда показывать свежую версию сайта', 'default' => true, 'help' => 'Браузер не берёт страницы из своего кеша, не спросив сайт. А если посетитель всё же открыл старую копию (кнопка «Назад», сохранённая вкладка), страница сама перезагрузится после выкладки правок.' ),
				'scheme'    => array(
					'type'    => 'select',
					'label'   => 'Тема по умолчанию',
					'default' => 'auto',
					'options' => array( 'auto' => 'Как в системе', 'dark' => 'Тёмная', 'grey' => 'Серая', 'light' => 'Светлая' ),
				),
				'layout'    => array(
					'type'    => 'select',
					'label'   => 'Навигация по умолчанию',
					'default' => 'v',
					'options' => array( 'v' => 'Вертикальная прокрутка', 'h' => 'Горизонтальная лента' ),
				),
				'menu'      => array(
					'type'    => 'select',
					'label'   => 'Меню',
					'default' => 'top',
					'options' => array( 'top' => 'Верхняя панель', 'dock' => 'Нижний док', 'rail' => 'Боковая панель', 'overlay' => 'Кнопка и полный экран' ),
					'help'    => 'На телефоне любое меню открывается кнопкой.',
				),
				'mmenu'     => array(
					'type'    => 'select',
					'pics'    => true,
					'label'   => 'Меню на телефоне',
					'default' => 'drop',
					'options' => array( 'drop' => 'Капля', 'sheet' => 'Шторка', 'cascade' => 'Каскад', 'full' => 'Полный экран' ),
					'help'    => 'На телефоне вся панель сворачивается в одну кнопку «Меню». Здесь выбирается, как она раскрывается.',
				),
				'accent'    => array(
					'type'    => 'select',
					'label'   => 'Акцентный цвет',
					'default' => '#ffb627',
					'swatch'  => true,
					// one lightness and strength for all: readable on the dark and grey schemes, dark text on buttons
					'options' => array(
						'#ffb627' => 'Янтарь',
						'#ff7a66' => 'Коралл',
						'#4db2f0' => 'Лазурь',
						'#45d0a0' => 'Мята',
						'#b197fc' => 'Сирень',
						'custom'  => 'Свой',
					),
				),
				'accent_custom' => array( 'type' => 'color', 'label' => 'Свой цвет', 'default' => '#ffb627', 'show_if' => array( 'accent', 'custom' ), 'wide' => true, 'history' => true, 'help' => 'Выберите на палитре или впишите код, например #e4572e. Рядом пять ваших прошлых цветов: нажмите на любой, чтобы вернуть его. Прошлый цвет попадает туда, когда вы сохраняете новый. Для тёмных цветов текст на кнопках станет белым сам.' ),
				'bg'        => array(
					'type'    => 'select',
					'label'   => 'Движение фона',
					'default' => 'season',
					'options' => array( 'season' => 'Время года', 'aurora' => 'Северное сияние', 'drift' => 'Дрейф света', 'breathe' => 'Дыхание', 'rays' => 'Лучи', 'random' => 'Случайно', 'off' => 'Отключено' ),
					// one note per option, shown under the buttons for the picked one; links open the site with that effect
					'notes'   => array(
						'season' => 'Фон меняется вместе с сезоном. Весной (март–май) по ветру летят лепестки цветущих деревьев. Летом (июнь–август) светит солнце, по странице пробегает солнечный зайчик, иногда проходят тени облаков. Осенью идёт косой дождь, зимой падает снег. Посмотреть: <a href="' . esc_url( home_url( '/?bg=season&season=spring' ) ) . '" target="_blank">весна</a> · <a href="' . esc_url( home_url( '/?bg=season&season=summer' ) ) . '" target="_blank">лето</a> · <a href="' . esc_url( home_url( '/?bg=season&season=autumn' ) ) . '" target="_blank">осень</a> · <a href="' . esc_url( home_url( '/?bg=season&season=winter' ) ) . '" target="_blank">зима</a>',
						'aurora' => 'Волнистые ленты холодного света медленно колышутся поперёк фона и переливаются от бирюзового к сиреневому. <a href="' . esc_url( home_url( '/?bg=aurora' ) ) . '" target="_blank">Посмотреть на сайте</a>',
						'drift'  => 'Широкая тёплая полоса света неспешно проплывает по фону по диагонали, как солнечный блик по стене. <a href="' . esc_url( home_url( '/?bg=drift' ) ) . '" target="_blank">Посмотреть на сайте</a>',
						'breathe' => 'Мягкое пятно света в центре плавно расширяется и сжимается в ритме спокойного дыхания. <a href="' . esc_url( home_url( '/?bg=breathe' ) ) . '" target="_blank">Посмотреть на сайте</a>',
						'rays'   => 'Тёплые лучи расходятся из верхнего правого угла и чуть покачиваются, будто свет падает сквозь жалюзи. <a href="' . esc_url( home_url( '/?bg=rays' ) ) . '" target="_blank">Посмотреть на сайте</a>',
						'random' => 'При каждой загрузке страницы выбирается один из пяти эффектов. <a href="' . esc_url( home_url( '/?bg=random' ) ) . '" target="_blank">Посмотреть на сайте</a> (обновите страницу, чтобы увидеть другой)',
						'off'    => 'Фон неподвижен, остаётся только мягкая подсветка акцентным цветом.',
					),
					'help'    => 'У посетителей, которые отключили анимацию в системе, фон всегда неподвижен.',
				),
				'bg_intensity' => array(
					'type'    => 'number',
					'range'   => true,
					'label'   => 'Интенсивность',
					'default' => 85,
					'min'     => 0,
					'max'     => 100,
					'help'    => 'Чем выше значение, тем заметнее эффект. При 0% анимация отключается. Скорость остаётся прежней.',
				),
				'wip'       => array(
					'type'    => 'select',
					'label'   => 'Уведомление о работах',
					'default' => 'off',
					'options' => array( 'off' => 'Выключено', 'updating' => 'Сайт обновляется', 'dev' => 'Сайт в разработке' ),
					'help'    => 'При первом заходе посреди экрана опускается штамп, затем он улетает в угол и остаётся там печатью. Нажатие на печать снова показывает текст. Посмотреть, не включая: добавьте к адресу ?wip',
				),
				'wip_text'  => array( 'type' => 'text', 'html' => true, 'label' => 'Текст уведомления', 'default' => 'Кое-что здесь ещё меняется. Если заметите ошибку, <a href="#discuss">напишите мне</a>.', 'help' => 'Можно HTML: ссылки <a href="...">, <strong>, <em>, <br>. Ссылка на #discuss открывает окно «Обсудить задачу», на #discuss:Тема — сразу с темой.' ),
				'dock'      => array( 'type' => 'checkbox', 'label' => 'Показывать посетителям переключатели темы и навигации', 'default' => true ),
				'preloader' => array(
					'type'    => 'select',
					'label'   => 'Заставка при загрузке',
					'default' => 'bars',
					'options' => array( 'bars' => 'Полоски', 'draw' => 'Логотип рисуется', 'drop' => 'Капля наполняется', 'curtain' => 'Шторка', 'off' => 'Без заставки' ),
					'help'    => 'Показывается только при первом заходе за визит. Полоски, логотип и капля появляются, если страница грузится дольше трети секунды. Шторка закрывает страницу сразу и уезжает вверх, открывая её. Поисковики и сервисы превью ссылок заставку не получают, поэтому в превью она не попадёт.',
				),
				'lock'      => array(
					'type'    => 'select',
					'label'   => 'Замок закрытых записей',
					'default' => 'wheels',
					'options' => iluhin_lock_variants(),
					'help'    => 'Для записей, страниц и работ с паролем (редактор: «Видимость» → «Защищено паролем»). Замок с цифрами работает, когда пароль состоит из 3–8 цифр, колёс столько же, сколько цифр. Пароль с буквами всегда вводится в обычное поле. Посмотреть: откройте закрытую запись в окне инкогнито.',
				),
				'lock_mode' => array(
					'type'    => 'select',
					'label'   => 'Как появляется замок',
					'default' => 'flip',
					'options' => iluhin_lock_modes(),
					'help'    => 'Что происходит при нажатии на закрытую запись в списке. Карточка взлетает и переворачивается, на обороте замок; замок закрывает саму карточку; плашка с замком всплывает посреди экрана. Во всех трёх случаях переход на запись происходит только после верного кода. Последний вариант сразу открывает страницу записи, а замок уже на ней. По прямой ссылке закрытая запись всегда открывается страницей с замком.',
				),
				'drag'      => array( 'type' => 'checkbox', 'label' => 'Листать главную, потянув мышью', 'default' => true ),
				'arrows'    => array( 'type' => 'checkbox', 'label' => 'Навигация стрелками клавиатуры', 'default' => true, 'help' => 'На странице записи блога или работы стрелка влево открывает более раннюю, вправо — более позднюю. Когда гость дочитает до конца, по бокам от знака © внизу экрана появятся клавиши-подсказки. После первого перехода стрелкой этому гостю они больше не показываются.' ),
				'refract'   => array( 'type' => 'checkbox', 'label' => 'Преломление в стекле (Chrome, Edge)', 'default' => true ),
			),
		),
	);

	foreach ( array( 'services', 'path', 'cases', 'prices', 'reviews' ) as $panel ) {
		$schema[ $panel ]['fields']['card_scene'] = array(
			'type'    => 'checkbox',
			'label'   => 'Тематическая карточка',
			'default' => true,
			'help'    => 'На главной показывается тематическая композиция. Снимите галочку, чтобы вернуть выбранное фото или видео.',
		);
	}
	// Use a restricted markup profile for each display context.
	$formats = array(
		'format' => array( 'nav', 'first_name', 'last_name', 'hi', 'cta', 'cta2', 'card_title', 'heading', 'btn_label', 'all_label', 'link_label', 'cta_label', 'button', 'cookie_link', 'cookie_btn', 'freelance_on', 'freelance_off', 'ask_title', 'stats_title', 'social_title', 'work_title', 'edu_title', 'lead_title', 'cta_title' ),
		'inline' => array( 'role', 'lead', 'page_lead', 'ask_text', 'cookie_text', 'cta_text', 'note', 'sidebar_about', 'copyright' ),
	);
	foreach ( $schema as $section => $group ) {
		foreach ( $formats as $profile => $keys ) {
			foreach ( $keys as $key ) {
				if ( isset( $group['fields'][ $key ] ) && in_array( $group['fields'][ $key ]['type'], array( 'text', 'textarea' ), true ) ) {
					$schema[ $section ]['fields'][ $key ]['html'] = $profile;
				}
			}
		}
	}
	$schema['about']['fields']['lead']['html'] = 'block';
	$rows = array(
		array( 'services', 'items', array( 'title' => 'format', 'text' => 'inline', 'desc' => 'block', 'more' => 'inline', 'link_label' => 'format' ) ),
		array( 'services', 'stats', array( 'label' => 'format' ) ),
		array( 'path', 'roles', array( 'title' => 'format', 'text' => 'block' ) ),
		array( 'path', 'education', array( 'title' => 'format', 'text' => 'inline' ) ),
		array( 'reviews', 'items', array( 'text' => 'inline', 'company' => 'format' ) ),
		array( 'about', 'facts', array( 'label' => 'format' ) ),
	);
	foreach ( $rows as $row ) {
		foreach ( $row[2] as $key => $profile ) {
			if ( isset( $schema[ $row[0] ]['fields'][ $row[1] ]['fields'][ $key ]['type'] ) ) {
				$schema[ $row[0] ]['fields'][ $row[1] ]['fields'][ $key ]['html'] = $profile;
			}
		}
	}
	return $schema;
}

/** Panels shown on the front page, in order. */
function iluhin_panel_keys() {
	return array( 'about', 'services', 'path', 'cases', 'prices', 'reviews', 'blog', 'contact' );
}
