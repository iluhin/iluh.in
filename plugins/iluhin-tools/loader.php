<?php
/**
 * Module list and loader. The Iluhin theme also loads this file itself while the plugin is
 * switched off, so the modules it needs (works, posts, requests, mail, link previews) don't go missing.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

define( 'ILUHIN_TOOLS_VERSION', '1.15.0' );
define( 'ILUHIN_TOOLS_DIR', __DIR__ );
const ILUHIN_TOOLS_OPTION = 'iluhin_tools_modules';

/**
 * Every module: title, what it does, its file under modules/, "theme" (what breaks without it on the Iluhin theme),
 * its admin icon (dashicon) and, for modules that used to be separate plugins, the constant that
 * plugin defines. "page" is its screen under ILUHIN TOOLS (nav: short name, cap: who may open it,
 * cta: the overview link text); "post_type" is the WordPress section it adds.
 */
function iluhin_tools_modules() {
	// A module may add its own keys, such as its settings screen.
	return apply_filters( 'iluhin_tools_modules', array(
		'works'      => array(
			'title'     => 'Работы',
			'desc'      => 'Раздел «Работы» с категориями и полями «О работе», свои у каждой категории: сайты, приложения, фото, ремонт.',
			'file'      => 'works/works.php',
			'icon'      => 'format-gallery',
			'post_type' => 'portfolio',
			'theme'     => 'разделы «Работы» пропадут с сайта',
		),
		'posts'      => array(
			'title'    => 'Поля записей',
			'desc'     => 'Поля «О записи» по рубрике: карточка программы у «Софта», суть и источник у «Технологий», эпиграф у «Мыслей».',
			'file'     => 'posts/posts.php',
			'icon'     => 'admin-post',
			'requires' => 'works', // posts.php loads works/fields.php
			'theme'    => 'поля «О записи» не будут показываться в записях',
		),
		'leads'      => array(
			'title'     => 'Заявки и формы',
			'desc'      => 'Принимает заявки из форм сайта, отправляет их на почту и хранит копию в разделе «Заявки».',
			'file'      => 'leads/leads.php',
			'icon'      => 'email-alt2',
			'post_type' => 'iluhin_lead',
			'theme'     => 'формы на сайте перестанут отправляться',
		),
		'mail'       => array(
			'title'    => 'Отправка почты',
			'desc'     => 'Отправляет письма сайта через почтовый ящик хостинга (SMTP), чтобы заявки из форм доходили и не попадали в спам.',
			'file'     => 'mail/mail.php',
			'theme'    => 'письма пойдут через почту хостинга и могут не доходить',
			'icon'     => 'email',
			'page'     => 'ilm',
			'nav'      => 'Почта',
		),
		'seo'        => array(
			'title'    => 'Превью ссылок и SEO',
			'desc'     => 'Описание для поиска и карточка ссылки в соцсетях и мессенджерах: заголовок, текст, картинка.',
			'file'     => 'seo/seo.php',
			'icon'     => 'share',
			'theme'    => 'у ссылок на сайт пропадут описание и карточка',
		),
		'translate'  => array(
			'title'    => 'Перевод сайта',
			'desc'     => 'Переводит страницы, записи, работы и меню на другие языки. Работает на Kaggle или с моделью на вашем компьютере.',
			'file'     => 'translate/translate.php',
			'icon'     => 'translation',
			'nav'      => 'Перевод',
			'legacy'   => 'ILT_VERSION',
			'page'     => 'ilt',
		),
		'shortcodes' => array(
			'title'    => 'Шорткоды',
			'desc'     => 'Кнопки, блоки, колонки, вкладки, галереи и лайтбокс в тексте записей и работ. Понимает шорткоды Shortcodes Ultimate.',
			'file'     => 'shortcodes/shortcodes.php',
			'icon'     => 'editor-code',
			'nav'      => 'Шорткоды',
			'cap'      => 'edit_posts',
			'cta'      => 'Справка',
			'legacy'   => 'ILUS_VERSION',
			'page'     => 'ilus',
		),
		'wp-login'   => array(
			'title'    => 'WP Login',
			'desc'     => 'Пошаговый вход, регистрация и восстановление пароля в светлой и тёмной темах. Правила доступа задаёт WordPress.',
			'file'     => 'wp-login/wp-login.php',
			'icon'     => 'lock',
		),
		'unused'     => array(
			'title'    => 'Неиспользуемые файлы',
			'desc'     => 'Находит в папке загрузок файлы, которые сайт не использует, и файлы, о которых не знает медиатека. Ничего не удаляет.',
			'file'     => 'unused/unused.php',
			'icon'     => 'open-folder',
			'nav'      => 'Файлы',
			'cta'      => 'Открыть',
			'page'     => 'iuf',
		),
		'care'       => array(
			'title'    => 'Защита и SEO',
			'desc'     => 'Защищает вход, ищет чужие файлы. Заголовки и описания для поиска, карта сайта, Schema.org, редиректы и журнал 404.',
			'file'     => 'care/care.php',
			'icon'     => 'shield',
			'cta'      => 'Открыть',
			'required' => false,
			'legacy'   => 'ICR_VERSION',
			'page'     => 'icr',
		),
	) );
}

/** Version of one module, from the "Version:" line of its main file. Modules are versioned apart from the plugin. */
function iluhin_tools_module_version( $file ) {
	return is_readable( $file ) ? get_file_data( $file, array( 'v' => 'Version' ) )['v'] : '';
}

/** The two plugins ILUHIN TOOLS replaces, by module. */
function iluhin_tools_legacy_plugins() {
	return array(
		'translate'  => 'iluhin-translate/iluhin-translate.php',
		'shortcodes' => 'iluhin-shortcodes/iluhin-shortcodes.php',
	);
}

/** Keys of the modules switched on. */
function iluhin_tools_enabled() {
	$on = get_option( ILUHIN_TOOLS_OPTION, array( 'shortcodes' ) );
	return is_array( $on ) ? $on : array();
}

function iluhin_tools_is_on( $key ) {
	return iluhin_tools_is_ready( $key ) && in_array( $key, iluhin_tools_enabled(), true );
}

/** False once the module's files are deleted from the overview. */
function iluhin_tools_is_installed( $key ) {
	$modules = iluhin_tools_modules();
	return isset( $modules[ $key ] ) && is_file( ILUHIN_TOOLS_DIR . '/modules/' . $modules[ $key ]['file'] );
}

/** Installed, together with the module it takes code from. */
function iluhin_tools_is_ready( $key ) {
	$modules = iluhin_tools_modules();
	return iluhin_tools_is_installed( $key ) && ( empty( $modules[ $key ]['requires'] ) || iluhin_tools_is_installed( $modules[ $key ]['requires'] ) );
}

/** True if the site's theme is Iluhin and it relies on this module. */
function iluhin_tools_needed( $key ) {
	$modules = iluhin_tools_modules();
	return ! empty( $modules[ $key ]['theme'] ) && 'iluhin' === get_template();
}

/** Saves the module list with these keys added. */
function iluhin_tools_add_modules( array $keys ) {
	update_option( ILUHIN_TOOLS_OPTION, array_values( array_unique( array_merge( iluhin_tools_enabled(), $keys ) ) ) );
}

/** One-time changes of the saved module list. */
function iluhin_tools_migrate() {
	$installed = get_option( 'iluhin_tools_shortcodes_migrated' ); // set by every earlier version
	// Up to 1.11 the theme's modules were always on: an existing site keeps them. A new one is asked instead.
	if ( ! get_option( 'iluhin_tools_switches_migrated' ) ) {
		if ( $installed ) {
			iluhin_tools_add_modules( array_keys( array_filter( iluhin_tools_modules(), function ( $module ) {
				return ! empty( $module['theme'] );
			} ) ) );
		}
		add_option( 'iluhin_tools_switches_migrated', 1 );
	}
	// Before 1.5.0 shortcodes were mandatory and absent from saved module lists.
	if ( ! $installed ) {
		iluhin_tools_add_modules( array( 'shortcodes' ) );
		add_option( 'iluhin_tools_shortcodes_migrated', 1 );
	}
}

/** Modules the Iluhin theme needs that are still off (empty on any other theme). */
function iluhin_tools_missing() {
	return array_values(
		array_filter(
			array_keys( iluhin_tools_modules() ),
			function ( $key ) {
				return iluhin_tools_needed( $key ) && iluhin_tools_is_ready( $key ) && ! iluhin_tools_is_on( $key );
			}
		)
	);
}

/** True while the plugin itself is switched on (the theme may load the modules without it). */
function iluhin_tools_active() {
	return has_action( 'plugins_loaded', 'iluhin_tools_boot' ) !== false;
}

/**
 * Loads the modules once. $theme_only: only what the theme needs (the plugin is off).
 * A module whose old separate plugin is still on is skipped: both would declare the same functions.
 */
function iluhin_tools_boot( $theme_only = false ) {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;

	iluhin_tools_migrate();
	// a module may add a post type: rewrite rules are rebuilt on the next request
	add_action(
		'update_option_' . ILUHIN_TOOLS_OPTION,
		function () {
			delete_option( 'rewrite_rules' );
		}
	);

	foreach ( iluhin_tools_modules() as $key => $module ) {
		if ( ! iluhin_tools_is_on( $key ) || ( $theme_only && ! iluhin_tools_needed( $key ) ) ) {
			continue;
		}
		if ( ! empty( $module['legacy'] ) && defined( $module['legacy'] ) ) {
			$GLOBALS['iluhin_tools_legacy'][] = $key;
			continue;
		}
		require ILUHIN_TOOLS_DIR . '/modules/' . $module['file'];
	}
	if ( is_admin() ) {
		require ILUHIN_TOOLS_DIR . '/admin.php';
		require ILUHIN_TOOLS_DIR . '/update.php';
	}
}
