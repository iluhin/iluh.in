<?php
/**
 * Module list and loader. The Iluhin theme also loads this file itself while the plugin is
 * switched off, so its required modules (works, posts, requests, mail, shortcodes) never go missing.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

define( 'ILUHIN_TOOLS_VERSION', '1.2.0' );
define( 'ILUHIN_TOOLS_DIR', __DIR__ );
const ILUHIN_TOOLS_OPTION = 'iluhin_tools_modules';

/**
 * Every module: title, what it does, its file under modules/, whether the theme needs it,
 * its admin icon (dashicon) and, for modules that used to be separate plugins, the constant that
 * plugin defines. "page" is its screen under ILUHIN TOOLS (nav: short name, cap: who may open it,
 * cta: the overview link text); "post_type" is the WordPress section it adds.
 */
function iluhin_tools_modules() {
	return array(
		'works'      => array(
			'title'     => 'Работы',
			'desc'      => 'Раздел «Работы» с категориями и полями «О работе», свои у каждой категории: сайты, приложения, фото, ремонт.',
			'file'      => 'works/works.php',
			'icon'      => 'format-gallery',
			'post_type' => 'portfolio',
			'required'  => true,
		),
		'posts'      => array(
			'title'    => 'Поля записей',
			'desc'     => 'Поля «О записи» по рубрике: карточка программы у «Софта», суть и источник у «Технологий», эпиграф у «Мыслей».',
			'file'     => 'posts/posts.php',
			'icon'     => 'admin-post',
			'required' => true,
		),
		'leads'      => array(
			'title'     => 'Заявки и формы',
			'desc'      => 'Принимает заявки из форм сайта, отправляет их на почту и хранит копию в разделе «Заявки».',
			'file'      => 'leads/leads.php',
			'icon'      => 'email-alt2',
			'post_type' => 'iluhin_lead',
			'required'  => true,
		),
		'mail'       => array(
			'title'    => 'Отправка почты',
			'desc'     => 'Отправляет письма сайта через почтовый ящик хостинга (SMTP), чтобы заявки из форм доходили и не попадали в спам.',
			'file'     => 'mail/mail.php',
			'required' => true,
			'icon'     => 'email',
			'page'     => 'ilm',
			'nav'      => 'Почта',
		),
		'shortcodes' => array(
			'title'    => 'Шорткоды',
			'desc'     => 'Кнопки, блоки, колонки, вкладки, галереи и лайтбокс в тексте записей и работ. Понимает шорткоды Shortcodes Ultimate.',
			'file'     => 'shortcodes/shortcodes.php',
			'icon'     => 'editor-code',
			'nav'      => 'Шорткоды',
			'cap'      => 'edit_posts',
			'cta'      => 'Справка',
			'required' => true,
			'legacy'   => 'ILUS_VERSION',
			'page'     => 'ilus',
		),
		'translate'  => array(
			'title'    => 'Перевод сайта ИИ',
			'desc'     => 'Переводит весь сайт на другие языки с помощью ИИ: страницы, записи, работы, меню и тексты темы. Адреса вида /en/.',
			'file'     => 'translate/translate.php',
			'icon'     => 'translation',
			'nav'      => 'Перевод',
			'required' => false,
			'legacy'   => 'ILT_VERSION',
			'page'     => 'ilt',
		),
		'seo'        => array(
			'title'    => 'Превью ссылок и SEO',
			'desc'     => 'Описание для поиска и карточка ссылки в соцсетях и мессенджерах: заголовок, текст, картинка.',
			'file'     => 'seo/seo.php',
			'icon'     => 'share',
			'required' => false,
		),
	);
}

/** The two plugins ILUHIN TOOLS replaces, by module. */
function iluhin_tools_legacy_plugins() {
	return array(
		'translate'  => 'iluhin-translate/iluhin-translate.php',
		'shortcodes' => 'iluhin-shortcodes/iluhin-shortcodes.php',
	);
}

/** Keys of the optional modules switched on. */
function iluhin_tools_enabled() {
	$on = get_option( ILUHIN_TOOLS_OPTION, array( 'seo' ) );
	return is_array( $on ) ? $on : array();
}

function iluhin_tools_is_on( $key ) {
	$modules = iluhin_tools_modules();
	return isset( $modules[ $key ] ) && ( $modules[ $key ]['required'] || in_array( $key, iluhin_tools_enabled(), true ) );
}

/** True while the plugin itself is switched on (the theme may load the modules without it). */
function iluhin_tools_active() {
	return has_action( 'plugins_loaded', 'iluhin_tools_boot' ) !== false;
}

/**
 * Loads the modules once. $required_only: only what the theme needs (the plugin is off).
 * A module whose old separate plugin is still on is skipped: both would declare the same functions.
 */
function iluhin_tools_boot( $required_only = false ) {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	foreach ( iluhin_tools_modules() as $key => $module ) {
		if ( ! $module['required'] && ( $required_only || ! iluhin_tools_is_on( $key ) ) ) {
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
	}
}
