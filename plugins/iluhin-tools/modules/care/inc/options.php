<?php
/**
 * Every setting in one place: its screen, card, type, default and texts. The screens and the
 * overview are drawn from this list, saving is checked against it.
 *
 * @package IluhinTools
 */

defined( 'ABSPATH' ) || exit;

const ICR_OPTION = 'icr_settings';

/** Key => page (the tab), card, type, default, texts. "rec": part of the recommended set. */
function icr_fields() {
	return array(
		'login_limit'  => array( 'page' => 'login', 'card' => 'limit', 'type' => 'bool', 'default' => false, 'rec' => true, 'title' => 'Ограничить попытки входа', 'hint' => 'После нескольких неверных паролей адрес посетителя ждёт. Действует и на XML-RPC, и на пароли приложений, и на письма для сброса пароля.' ),
		'tries'        => array( 'page' => 'login', 'card' => 'limit', 'type' => 'int', 'default' => 5, 'min' => 3, 'max' => 50, 'title' => 'Неверных паролей подряд' ),
		'pause'        => array( 'page' => 'login', 'card' => 'limit', 'type' => 'int', 'default' => 15, 'min' => 1, 'max' => 1440, 'title' => 'Пауза, минут', 'hint' => 'Вчетверо больше ошибок за сутки: пауза на сутки.' ),
		'allow'        => array( 'page' => 'login', 'card' => 'limit', 'type' => 'ips', 'default' => '', 'title' => 'Никогда не блокировать', 'hint' => 'По одному IP-адресу в строке. Звёздочка заменяет хвост: 192.168.*' ),
		'deny'         => array( 'page' => 'login', 'card' => 'limit', 'type' => 'ips', 'default' => '', 'title' => 'Никогда не пускать', 'hint' => 'Пока ограничение включено, вход с этих адресов закрыт даже с верным паролем.' ),
		'login_hide'   => array( 'page' => 'login', 'card' => 'address', 'type' => 'bool', 'default' => false, 'rec' => false, 'title' => 'Свой адрес входа', 'hint' => 'Страница wp-login.php отвечает «не найдено», пока браузер не открыл ваш адрес.' ),
		'login_slug'   => array( 'page' => 'login', 'card' => 'address', 'type' => 'slug', 'default' => '', 'title' => 'Адрес', 'hint' => 'Латинские буквы, цифры и дефис, от 6 знаков.' ),
		'login_errors' => array( 'page' => 'login', 'card' => 'notify', 'type' => 'bool', 'default' => false, 'rec' => true, 'title' => 'Не подсказывать, что неверно', 'hint' => 'Одна и та же ошибка для неверного логина и неверного пароля. Форма «Забыли пароль» на странице входа тоже не выдаёт, есть ли такой человек.' ),
		'strong_pass'  => array( 'page' => 'login', 'card' => 'notify', 'type' => 'bool', 'default' => false, 'rec' => true, 'title' => 'Не принимать слабые пароли', 'hint' => 'От 12 знаков и без логина внутри. Для тех, кто может менять сайт. Старые пароли продолжают работать.' ),
		'mail_login'   => array( 'page' => 'login', 'card' => 'notify', 'type' => 'bool', 'default' => false, 'rec' => true, 'title' => 'Письмо о входе администратора с нового адреса' ),
		'mail_admin'   => array( 'page' => 'login', 'card' => 'notify', 'type' => 'bool', 'default' => false, 'rec' => true, 'title' => 'Письмо о новом администраторе' ),
		'mail'         => array( 'page' => 'login', 'card' => 'notify', 'type' => 'email', 'default' => '', 'title' => 'Куда писать', 'hint' => 'Пусто: на почту администратора сайта. Сюда же приходят письма о чужих файлах.' ),

		'xmlrpc'       => array( 'page' => 'access', 'card' => 'doors', 'type' => 'bool', 'default' => false, 'rec' => true, 'title' => 'Закрыть XML-RPC', 'hint' => 'Старый способ управлять сайтом извне, через него перебирают пароли. Нужен только Jetpack и старым приложениям.' ),
		'users'        => array( 'page' => 'access', 'card' => 'doors', 'type' => 'bool', 'default' => false, 'rec' => true, 'title' => 'Не показывать список пользователей', 'hint' => 'Закрывает гостям REST API, адреса ?author=1, карту сайта и oEmbed: по ним узнают логины.' ),
		'app_pass'     => array( 'page' => 'access', 'card' => 'doors', 'type' => 'bool', 'default' => false, 'rec' => false, 'title' => 'Запретить пароли приложений', 'hint' => 'Не включайте, если сайтом управляет внешняя программа или мобильное приложение WordPress.' ),
		'file_edit'    => array( 'page' => 'access', 'card' => 'doors', 'type' => 'bool', 'default' => false, 'rec' => true, 'title' => 'Убрать редактор кода из админки', 'hint' => 'Чужой, попавший в админку, не сможет дописать код в тему или плагин.' ),
		'headers'      => array( 'page' => 'access', 'card' => 'headers', 'type' => 'bool', 'default' => false, 'rec' => true, 'title' => 'Заголовки безопасности', 'hint' => 'Браузер не угадывает тип файла и не передаёт другим сайтам полный адрес страницы.' ),
		'frames'       => array( 'page' => 'access', 'card' => 'headers', 'type' => 'bool', 'default' => false, 'rec' => true, 'title' => 'Не показывать сайт внутри чужих страниц', 'hint' => 'Защита от подмены кнопок. Не включайте, если сайт встроен в другой через iframe.' ),
		'hsts'         => array( 'page' => 'access', 'card' => 'headers', 'type' => 'bool', 'default' => false, 'rec' => false, 'title' => 'Только HTTPS (HSTS)', 'hint' => 'Браузеры полгода будут открывать сайт только по HTTPS, даже если сертификат сломается. Отменить быстро нельзя.' ),

		'scan'         => array( 'page' => 'files', 'card' => 'files', 'type' => 'bool', 'default' => false, 'rec' => true, 'title' => 'Проверять файлы каждый день', 'hint' => 'И присылать письмо, если появилось что-то новое.' ),
		'uploads'      => array( 'page' => 'files', 'card' => 'files', 'type' => 'bool', 'default' => false, 'rec' => true, 'title' => 'Запретить запуск PHP в папке загрузок', 'hint' => 'Загруженный туда вредоносный файл не запустится. Картинки и документы открываются как раньше.' ),

		'check'        => array( 'page' => 'check', 'card' => 'check', 'type' => 'bool', 'default' => false, 'rec' => true, 'title' => 'Повторять проверку каждый день', 'hint' => 'И присылать письмо, если появилось что-то опасное. Код плагинов и список входов для гостей проверяются только по кнопке.' ),

		'seo_meta'     => array( 'page' => 'seo', 'card' => 'snippet', 'type' => 'bool', 'default' => false, 'rec' => true, 'title' => 'Свой заголовок и описание у каждой страницы', 'hint' => 'Добавляет поля «Вид в поиске» к записям, страницам и рубрикам. Где описание не вписано, оно берётся из текста страницы, а не одно на весь сайт.' ),
		'home_title'   => array( 'page' => 'seo', 'card' => 'snippet', 'type' => 'text', 'max' => 200, 'default' => '', 'title' => 'Заголовок главной', 'hint' => 'Пусто: название и описание сайта из настроек WordPress.' ),
		'home_desc'    => array( 'page' => 'seo', 'card' => 'snippet', 'type' => 'text', 'max' => 320, 'default' => '', 'title' => 'Описание главной', 'hint' => 'Пусто: как сейчас, из настроек темы или WordPress. Удобная длина до 160 знаков.' ),
		'sitemap'      => array( 'page' => 'seo', 'card' => 'index', 'type' => 'bool', 'default' => false, 'rec' => true, 'title' => 'Карта сайта', 'hint' => 'Адреса страниц для поисковиков, без спрятанных и закрытых паролем. Адреса /sitemap.xml и /sitemap_index.xml ведут на неё.' ),
		'noindex'      => array( 'page' => 'seo', 'card' => 'index', 'type' => 'bool', 'default' => false, 'rec' => true, 'title' => 'Прятать из поиска страницы-повторы', 'hint' => 'Архивы по датам и авторам, отдельные страницы картинок. Людям они открываются как раньше.' ),
		'noindex_tags' => array( 'page' => 'seo', 'card' => 'index', 'type' => 'bool', 'default' => false, 'rec' => false, 'title' => 'Прятать из поиска метки', 'hint' => 'Включайте, если меток много и под каждой одна-две записи.' ),
		'schema'       => array( 'page' => 'seo', 'card' => 'schema', 'type' => 'bool', 'default' => false, 'rec' => true, 'title' => 'Разметка Schema.org', 'hint' => 'Говорит поисковику, чей это сайт, что на странице и как к ней пройти от главной.' ),
		'who'          => array( 'page' => 'seo', 'card' => 'schema', 'type' => 'choice', 'options' => array( 'person' => 'Человек', 'org' => 'Компания' ), 'default' => 'person', 'title' => 'Чей сайт' ),
		'who_name'     => array( 'page' => 'seo', 'card' => 'schema', 'type' => 'text', 'max' => 200, 'default' => '', 'title' => 'Имя или название', 'hint' => 'Пусто: название сайта.' ),
		'who_links'    => array( 'page' => 'seo', 'card' => 'schema', 'type' => 'urls', 'default' => '', 'title' => 'Страницы в соцсетях', 'hint' => 'Полные адреса, по одному в строке.' ),
		'log404'       => array( 'page' => 'lost', 'card' => 'lost', 'type' => 'bool', 'default' => false, 'rec' => true, 'title' => 'Записывать ненайденные страницы', 'hint' => 'Адрес, откуда пришли и сколько раз. Адреса посетителей не хранятся, пробы взломщиков пропускаются.' ),
	);
}

function icr_settings() {
	$saved = get_option( ICR_OPTION, array() );
	return array_merge( icr_column( icr_fields(), 'default' ), is_array( $saved ) ? $saved : array() );
}

/** array_column() that keeps the keys. */
function icr_column( array $rows, $column ) {
	return array_map( function ( $row ) use ( $column ) {
		return $row[ $column ];
	}, $rows );
}

function icr_get( $key ) {
	return icr_settings()[ $key ];
}

/** ILUHIN_CARE_OFF in wp-config.php is the owner's way back in: it stops everything here. */
function icr_off() {
	return defined( 'ILUHIN_CARE_OFF' ) && ILUHIN_CARE_OFF;
}

function icr_on( $key ) {
	return ! icr_off() && ! empty( icr_get( $key ) );
}

/** Switches of one half of the module: "care" (protection) or "seo". */
function icr_switches( $group ) {
	return array_filter( icr_fields(), function ( $field ) use ( $group ) {
		return 'bool' === $field['type'] && ( 'seo' === $group ) === in_array( $field['page'], array( 'seo', 'lost' ), true );
	} );
}

/** A form posts one page of settings: the other pages keep their values, an unticked switch is simply absent. */
function icr_sanitize( $in ) {
	$in   = is_array( $in ) ? $in : array();
	$now  = icr_settings();
	$page = isset( $in['_page'] ) ? $in['_page'] : '';
	$out  = array();
	foreach ( icr_fields() as $key => $field ) {
		$ours = '' === $page ? isset( $in[ $key ] ) : $page === $field['page'];
		if ( ! $ours ) {
			$out[ $key ] = $now[ $key ];
			continue;
		}
		$raw         = isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? (string) $in[ $key ] : '';
		$out[ $key ] = icr_clean( $field, $raw );
		if ( icr_lost( $field['type'], $raw, $out[ $key ] ) && function_exists( 'add_settings_error' ) ) {
			add_settings_error( ICR_OPTION, $key, 'Поле «' . $field['title'] . '»: не всё подошло. Сохранено только то, что вы видите в нём сейчас.' );
		}
	}
	if ( $out['login_hide'] && '' === $out['login_slug'] ) {
		$out['login_hide'] = false;
		if ( function_exists( 'add_settings_error' ) ) {
			add_settings_error( ICR_OPTION, 'slug', 'Свой адрес входа не включён: впишите адрес от 6 знаков, который не занят страницей сайта.' );
		}
	}
	return $out;
}

/** Did cleaning throw away something the owner typed. */
function icr_lost( $type, $raw, $clean ) {
	if ( in_array( $type, array( 'ips', 'urls' ), true ) ) {
		$typed = preg_split( 'ips' === $type ? '/[\s,;]+/' : '/\s+/', $raw, -1, PREG_SPLIT_NO_EMPTY );
		return count( array_unique( $typed ) ) > count( array_filter( explode( "\n", $clean ) ) );
	}
	return in_array( $type, array( 'slug', 'email' ), true ) && '' !== trim( $raw ) && '' === $clean;
}

function icr_clean( array $field, $raw ) {
	switch ( $field['type'] ) {
		case 'bool':
			return ! empty( $raw );
		case 'int':
			return is_numeric( $raw ) ? min( $field['max'], max( $field['min'], (int) $raw ) ) : $field['default'];
		case 'ips':
			return implode( "\n", array_unique( array_filter( array_map( 'trim', preg_split( '/[\s,;]+/', $raw ) ), 'icr_is_mask' ) ) );
		case 'slug':
			return icr_clean_slug( $raw );
		case 'email':
			return (string) sanitize_email( $raw );
		case 'text':
			return mb_substr( sanitize_text_field( $raw ), 0, $field['max'] );
		case 'urls':
			return implode( "\n", array_unique( array_filter( preg_split( '/\s+/', $raw ), 'icr_is_url' ) ) );
		case 'choice':
			return isset( $field['options'][ $raw ] ) ? $raw : $field['default'];
	}
	return '';
}

/** A full address, or an address with the tail replaced by one star. A bare star would match everybody. */
function icr_is_mask( $text ) {
	return false !== filter_var( $text, FILTER_VALIDATE_IP ) || 1 === preg_match( '/^[0-9a-f]+[.:][0-9a-f.:]*\*$/i', $text );
}

/** A link to a page of another site. Not wp_http_validate_url(): that one asks DNS about every address. */
function icr_is_url( $text ) {
	return 1 === preg_match( '~^https?://[^\s/?#."<>]+\.[^\s"<>]+$~iu', $text );
}

function icr_clean_slug( $raw ) {
	$slug = strtolower( trim( $raw, "/ \t\n" ) );
	$busy = array( 'wp-admin', 'wp-login', 'wp-content', 'wp-includes', 'wp-json' );
	if ( ! preg_match( '/^[a-z0-9][a-z0-9-]{4,58}[a-z0-9]$/', $slug ) || in_array( $slug, $busy, true ) || get_page_by_path( $slug, OBJECT, array( 'page', 'post' ) ) ) {
		return '';
	}
	return $slug;
}

/** First start next to Clearfy Pro: takes over its values, but switches nothing on by itself. */
function icr_from_clearfy() {
	$old = get_option( 'clearfy_option' );
	$out = icr_column( icr_fields(), 'default' );
	if ( ! is_array( $old ) ) {
		return $out;
	}
	$map = array(
		'login_slug' => 'hide_wp_login_new_slug',
		'tries'      => 'login_attempts_allowed_retries',
		'pause'      => 'login_attempts_lockout_duration',
		'allow'      => 'login_attempts_whitelist',
		'deny'       => 'login_attempts_blacklist',
	);
	foreach ( $map as $key => $theirs ) {
		if ( ! empty( $old[ $theirs ] ) && is_scalar( $old[ $theirs ] ) ) {
			$out[ $key ] = icr_clean( icr_fields()[ $key ], (string) $old[ $theirs ] );
		}
	}
	return $out;
}

/** Address of a tab of the module's screen. */
function icr_url( $tab = 'overview', array $args = array() ) {
	return admin_url( 'admin.php?' . http_build_query( array( 'page' => 'icr', 'tab' => $tab ) + $args ) );
}

/** Texts the visitor may see: Russian for a Russian page, English otherwise. */
function icr_t( $ru, $en ) {
	return 'ru' === substr( determine_locale(), 0, 2 ) ? $ru : $en;
}

function icr_mail( $subject, $text ) {
	$to   = icr_get( 'mail' );
	$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	return wp_mail( $to ? $to : get_option( 'admin_email' ), "[$host] $subject", $text . "\n\nILUHIN TOOLS, " . home_url( '/' ) );
}
