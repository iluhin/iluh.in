<?php
/**
 * Settings schema: one place that drives the admin form, defaults and sanitizing.
 *
 * Field types: text, textarea, url, email, image, select, checkbox, color, number, icon, repeater.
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

/** Fields every photo-card panel shares. */
function iluhin_panel_fields( $nav, $card_title, $image, $heading ) {
	return array(
		'enabled'    => array( 'type' => 'checkbox', 'label' => 'Показывать раздел', 'default' => true ),
		'nav'        => array( 'type' => 'text', 'label' => 'Пункт в меню', 'default' => $nav ),
		'heading'    => array( 'type' => 'text', 'label' => 'Заголовок раздела', 'default' => $heading ),
		'card_title' => array( 'type' => 'text', 'label' => 'Надпись на фото', 'default' => $card_title ),
		'card_image' => array( 'type' => 'image', 'label' => 'Фото карточки', 'default' => $image, 'help' => 'Вертикальное фото, от 900 px по ширине.' ),
	);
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
					'options' => array( 'particles' => 'Частицы', 'none' => 'Без эффекта' ),
					'help'    => 'Частицы: фото собирается из точек при загрузке, а на компьютере рассыпается под курсором.',
				),
				'cta'        => array( 'type' => 'text', 'label' => 'Главная кнопка', 'default' => 'Познакомиться' ),
				'cta2'       => array( 'type' => 'text', 'label' => 'Вторая кнопка (к кейсам)', 'default' => 'Кейсы', 'help' => 'Оставьте пустым, чтобы скрыть.' ),
			),
		),
		'about'    => array(
			'title'  => 'Обо мне',
			'icon'   => 'id-alt',
			'fields' => iluhin_panel_fields( 'Обо мне', 'История за кадром', 'portrait-light.webp', 'Обо мне' ) + array(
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
						array( 'label' => 'Город', 'value' => 'Мурманск' ),
						array( 'label' => 'Опыт', 'value' => '16 лет в управлении и цифре' ),
						array( 'label' => 'Почта', 'value' => 'web@iluh.in' ),
						array( 'label' => 'Формат', 'value' => 'Встреча в Мурманске или видеозвонок' ),
					),
				),
				'lead_title' => array( 'type' => 'text', 'label' => 'Подзаголовок', 'default' => 'Коротко' ),
				'lead'       => array( 'type' => 'textarea', 'label' => 'Текст о себе', 'default' => 'Начинал в рознице, руководил сетью офисов, запускал сервисный центр с нуля и обучал команды. Сейчас делаю сайты и автоматизацию для бизнеса: беру задачу целиком и сам отвечаю за результат.' ),
				'btn_label'  => array( 'type' => 'text', 'label' => 'Кнопка', 'default' => 'Полное резюме' ),
				'btn_url'    => array( 'type' => 'url', 'label' => 'Ссылка кнопки', 'default' => '/resume/' ),
			),
		),
		'services' => array(
			'title'  => 'Услуги и цифры',
			'icon'   => 'portfolio',
			'fields' => iluhin_panel_fields( 'Услуги', 'Беру задачу целиком', 'portrait-suit.webp', 'Услуги' ) + array(
				'items'       => array(
					'type'    => 'repeater',
					'label'   => 'Услуги',
					'add'     => 'Добавить услугу',
					'fields'  => array(
						'icon'  => array( 'type' => 'icon', 'label' => 'Иконка' ),
						'title' => array( 'type' => 'text', 'label' => 'Название' ),
						'text'  => array( 'type' => 'text', 'label' => 'Одна строка описания' ),
						'price' => array( 'type' => 'text', 'label' => 'Цена' ),
					),
					'default' => array(
						array( 'icon' => 'globe', 'title' => 'Сайты под ключ', 'text' => 'Структура, дизайн, тексты, SEO и поддержка.', 'price' => 'от 5 000 ₽' ),
						array( 'icon' => 'gear-six', 'title' => 'Автоматизация', 'text' => 'Bitrix24, 1С и веб-сервисы без ручной рутины.', 'price' => 'по задаче' ),
						array( 'icon' => 'graduation-cap', 'title' => 'Обучение команд', 'text' => 'Курсы и видеоинструкции для сотрудников.', 'price' => 'по задаче' ),
						array( 'icon' => 'briefcase', 'title' => 'Операционное управление', 'text' => 'Запуск точек, люди, инвентаризации, аналитика.', 'price' => 'консультации' ),
						array( 'icon' => 'camera', 'title' => 'Медиа и тексты', 'text' => 'Съёмка, монтаж, ретушь и посты живым языком.', 'price' => 'по задаче' ),
					),
				),
				'stats_title' => array( 'type' => 'text', 'label' => 'Подзаголовок цифр', 'default' => 'В цифрах' ),
				'stats'       => array(
					'type'    => 'repeater',
					'label'   => 'Цифры',
					'add'     => 'Добавить цифру',
					'max'     => 4,
					'fields'  => array(
						'number' => array( 'type' => 'number', 'label' => 'Число' ),
						'label'  => array( 'type' => 'text', 'label' => 'Подпись' ),
					),
					'default' => array(
						array( 'number' => 16, 'label' => 'лет практики' ),
						array( 'number' => 53, 'label' => 'завершённых проекта' ),
						array( 'number' => 34, 'label' => 'довольных клиента' ),
						array( 'number' => 7000, 'label' => 'публикаций в блоге' ),
					),
				),
			),
		),
		'path'     => array(
			'title'  => 'Опыт',
			'icon'   => 'calendar-alt',
			'fields' => iluhin_panel_fields( 'Опыт', 'Шестнадцать лет пути', 'portrait-close.webp', 'Опыт' ) + array(
				'roles'      => array(
					'type'    => 'repeater',
					'label'   => 'Места работы',
					'add'     => 'Добавить место работы',
					'fields'  => array(
						'year'  => array( 'type' => 'text', 'label' => 'Год' ),
						'title' => array( 'type' => 'text', 'label' => 'Должность и компания' ),
						'text'  => array( 'type' => 'text', 'label' => 'Что делал' ),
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
				'link_label' => array( 'type' => 'text', 'label' => 'Ссылка под списком', 'default' => 'Полное резюме' ),
				'link_url'   => array( 'type' => 'url', 'label' => 'Адрес ссылки', 'default' => '/resume/' ),
			),
		),
		'cases'    => array(
			'title'  => 'Кейсы',
			'icon'   => 'format-gallery',
			'fields' => iluhin_panel_fields( 'Кейсы', 'Сделано руками', 'portrait-hero.webp', 'Кейсы' ) + array(
				'count'     => array( 'type' => 'number', 'label' => 'Сколько работ показать', 'default' => 3, 'min' => 1, 'max' => 6, 'help' => 'Работы берутся из раздела «Работы» в меню слева: заголовок, миниатюра и отрывок.' ),
				'all_label' => array( 'type' => 'text', 'label' => 'Плитка «все работы»', 'default' => 'Все работы' ),
				'all_url'   => array( 'type' => 'url', 'label' => 'Ссылка плитки', 'default' => '/portfolio/' ),
			),
		),
		'prices'   => array(
			'title'  => 'Тарифы',
			'icon'   => 'money-alt',
			'fields' => iluhin_panel_fields( 'Тарифы', 'Цены без сюрпризов', 'portrait-suit.webp', 'Тарифы на сайты' ) + array(
				'plans' => array(
					'type'    => 'repeater',
					'label'   => 'Тарифы',
					'add'     => 'Добавить тариф',
					'max'     => 6,
					'fields'  => array(
						'name'     => array( 'type' => 'text', 'label' => 'Название' ),
						'price'    => array( 'type' => 'text', 'label' => 'Цена' ),
						'features' => array( 'type' => 'textarea', 'label' => 'Пункты (по строке на пункт)', 'help' => 'Перечислите все пункты во всех тарифах. Минус в начале строки значит «не входит»: пункт будет зачёркнут.' ),
						'featured' => array( 'type' => 'checkbox', 'label' => 'Выделить' ),
					),
					'default' => array(
						array( 'name' => 'Код', 'price' => 'от 5 000 ₽', 'features' => "Хостинг и домен\nSSL-сертификат\nМобильная версия\n-Корпоративная почта\n-Панель управления\n-Год обслуживания\n-Мониторинг сайта\n-Тексты и графика\n-Базовое продвижение\n-Исходники проекта", 'featured' => false ),
						array( 'name' => 'Лайт', 'price' => 'от 15 000 ₽', 'features' => "Хостинг и домен\nSSL-сертификат\nМобильная версия\nКорпоративная почта\nПанель управления\n-Год обслуживания\n-Мониторинг сайта\n-Тексты и графика\n-Базовое продвижение\n-Исходники проекта", 'featured' => false ),
						array( 'name' => 'Базовый', 'price' => 'от 40 000 ₽', 'features' => "Хостинг и домен\nSSL-сертификат\nМобильная версия\nКорпоративная почта\nПанель управления\nГод обслуживания\nМониторинг сайта\n-Тексты и графика\n-Базовое продвижение\n-Исходники проекта", 'featured' => false ),
						array( 'name' => 'PRO', 'price' => 'от 70 000 ₽', 'features' => "Хостинг и домен\nSSL-сертификат\nМобильная версия\nКорпоративная почта\nПанель управления\nГод обслуживания\nМониторинг сайта\nТексты и графика\nБазовое продвижение\nИсходники проекта", 'featured' => true ),
					),
				),
				'button' => array( 'type' => 'text', 'label' => 'Кнопка тарифа', 'default' => 'Обсудить', 'help' => 'Кнопка ведёт к форме и сразу выбирает тариф в поле «Тема».' ),
				'note'   => array( 'type' => 'text', 'label' => 'Примечание', 'default' => 'Нужно что-то вне тарифов? Соберу состав под задачу.' ),
			),
		),
		'reviews'  => array(
			'title'  => 'Отзывы',
			'icon'   => 'format-quote',
			'fields' => iluhin_panel_fields( 'Отзывы', 'Слово клиентам', 'portrait-close.webp', 'Отзывы' ) + array(
				'items' => array(
					'type'    => 'repeater',
					'label'   => 'Отзывы',
					'add'     => 'Добавить отзыв',
					'max'     => 6,
					'fields'  => array(
						'text'    => array( 'type' => 'textarea', 'label' => 'Отзыв (2-3 строки)' ),
						'name'    => array( 'type' => 'text', 'label' => 'Имя' ),
						'company' => array( 'type' => 'text', 'label' => 'Компания' ),
					),
					'default' => array(
						array( 'text' => 'Внимательно выслушивает и предлагает несколько вариантов. Делаю уже не первый сайт его руками и головой.', 'name' => 'Игорь Галашевский', 'company' => '«Хороший Плотник»' ),
						array( 'text' => 'За два дня утвердили макет: Илья точно понял смысл проекта. За SEO отдельная благодарность.', 'name' => 'Екатерина Благовещенкова', 'company' => '«Время Бизнеса»' ),
						array( 'text' => 'Невероятная поддержка и профессионализм. Любые технические сложности решаются быстро.', 'name' => 'Александр Кузьмин', 'company' => 'ООО «ПЗК ГРУПП»' ),
					),
				),
			),
		),
		'blog'     => array(
			'title'  => 'Блог',
			'icon'   => 'welcome-write-blog',
			'fields' => iluhin_panel_fields( 'Блог', 'Пишу о работе и жизни', 'portrait-light.webp', 'Свежие записи' ) + array(
				'count'     => array( 'type' => 'number', 'label' => 'Сколько записей показать', 'default' => 3, 'min' => 1, 'max' => 6 ),
				'all_label' => array( 'type' => 'text', 'label' => 'Кнопка', 'default' => 'Весь блог' ),
				'all_url'   => array( 'type' => 'url', 'label' => 'Ссылка кнопки', 'default' => '/blog/' ),
			),
		),
		'contact'  => array(
			'title'  => 'Контакты',
			'icon'   => 'email-alt',
			'fields' => iluhin_panel_fields( 'Контакты', 'Давайте знакомиться', 'portrait-hero.webp', 'Контакты' ) + array(
				'lead'        => array( 'type' => 'text', 'label' => 'Текст над почтой', 'default' => 'Встреча в Мурманске или видеозвонок. Отвечаю сам, обычно в тот же день.' ),
				'email'       => array( 'type' => 'email', 'label' => 'Почта на сайте', 'default' => 'web@iluh.in' ),
				'form_to'     => array( 'type' => 'email', 'label' => 'Куда приходят заявки', 'default' => 'web@iluh.in', 'help' => 'Письма с формы уходят сюда через почту WordPress.' ),
				'topics'      => array( 'type' => 'textarea', 'label' => 'Темы в форме (по строке)', 'default' => "Автоматизация\nОбучение команды", 'help' => 'Названия тарифов добавятся сами.' ),
				'privacy_url' => array( 'type' => 'url', 'label' => 'Политика конфиденциальности', 'default' => '/privacy-policy/' ),
				'copyright'   => array( 'type' => 'text', 'label' => 'Подпись в подвале', 'default' => 'Илья Анисимов', 'help' => 'На сайте будет: © год и эта подпись.' ),
			),
		),
		'look'     => array(
			'title'  => 'Внешний вид',
			'icon'   => 'admin-appearance',
			'fields' => array(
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
				'accent'    => array( 'type' => 'color', 'label' => 'Акцентный цвет', 'default' => '#ffb627' ),
				'dock'      => array( 'type' => 'checkbox', 'label' => 'Показывать посетителям переключатели темы и навигации', 'default' => true ),
				'loader'    => array( 'type' => 'checkbox', 'label' => 'Заставка при долгой загрузке', 'default' => true ),
				'drag'      => array( 'type' => 'checkbox', 'label' => 'Листать главную, потянув мышью', 'default' => true ),
				'refract'   => array( 'type' => 'checkbox', 'label' => 'Преломление в стекле (Chrome, Edge)', 'default' => true ),
			),
		),
	);

	return $schema;
}

/** Panels shown on the front page, in order. */
function iluhin_panel_keys() {
	return array( 'about', 'services', 'path', 'cases', 'prices', 'reviews', 'blog', 'contact' );
}
