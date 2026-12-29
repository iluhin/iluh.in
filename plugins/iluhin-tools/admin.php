<?php
/**
 * ILUHIN TOOLS admin: the shared shell of every plugin screen (dark top bar, left navigation,
 * section head) and the "Обзор" screen, where modules are switched on and off.
 * Module screens (Перевод, Шорткоды) sit under the same menu and use the same shell.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		add_menu_page( 'ILUHIN TOOLS', 'ILUHIN TOOLS', 'manage_options', 'iluhin-tools', 'iluhin_tools_page', 'dashicons-admin-tools', 81 );
		add_submenu_page( 'iluhin-tools', 'Обзор ILUHIN TOOLS', 'Обзор', 'manage_options', 'iluhin-tools', 'iluhin_tools_page' );
	},
	9 // before the modules add their pages under this menu
);

add_action(
	'admin_init',
	function () {
		register_setting(
			'iluhin_tools',
			ILUHIN_TOOLS_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'iluhin_tools_sanitize',
				'default'           => array( 'shortcodes' ),
			)
		);
	}
);

/** Slugs of the plugin's own screens: the overview and every module page. */
function iluhin_tools_screens() {
	$out = array( 'iluhin-tools' );
	foreach ( iluhin_tools_modules() as $module ) {
		if ( ! empty( $module['page'] ) ) {
			$out[] = $module['page'];
		}
	}
	return $out;
}

// Priority 5: module screens enqueue their own files on 10 and may depend on the kit.
add_action(
	'admin_enqueue_scripts',
	function () {
		$uri = plugins_url( 'assets', ILUHIN_TOOLS_DIR . '/iluhin-tools.php' );
		wp_register_style( 'iluhin-tools-admin', $uri . '/admin.css', array( 'dashicons' ), ILUHIN_TOOLS_VERSION );
		wp_register_script( 'iluhin-tools-admin', $uri . '/admin.js', array(), ILUHIN_TOOLS_VERSION, true );
		$page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the screen
		if ( in_array( $page, iluhin_tools_screens(), true ) ) {
			wp_enqueue_style( 'iluhin-tools-admin' );
			wp_enqueue_script( 'iluhin-tools-admin' );
		}
	},
	5
);

// Offers to switch on what the Iluhin theme needs: on the plugin's screen and where themes and plugins are managed.
add_action(
	'admin_notices',
	function () {
		$screen  = get_current_screen();
		$missing = iluhin_tools_missing();
		if ( ! $missing || ! current_user_can( 'manage_options' ) || ! $screen || ! in_array( $screen->id, array( 'dashboard', 'themes', 'plugins', 'toplevel_page_iluhin-tools' ), true ) ) {
			return;
		}
		$modules = iluhin_tools_modules();
		$titles  = array();
		foreach ( $missing as $key ) {
			$titles[] = '«' . $modules[ $key ]['title'] . '»';
		}
		printf(
			'<div class="notice notice-warning"><p><b>Теме Iluhin нужны модули:</b> %s.</p><form method="post" action="%s"><input type="hidden" name="action" value="iluhin_tools_theme_modules">%s<p><button type="submit" class="button button-primary">Установить модули</button></p></form></div>',
			esc_html( implode( ', ', $titles ) ),
			esc_url( admin_url( 'admin-post.php' ) ),
			wp_nonce_field( 'iluhin_tools_theme_modules', '_wpnonce', true, false ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup
		);
	}
);

add_action(
	'admin_post_iluhin_tools_theme_modules',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Недостаточно прав.', '', 403 );
		}
		check_admin_referer( 'iluhin_tools_theme_modules' );
		iluhin_tools_add_modules( iluhin_tools_missing() );
		wp_safe_redirect( admin_url( 'admin.php?page=iluhin-tools' ) );
		exit;
	}
);

/** Only modules that exist. */
function iluhin_tools_sanitize( $in ) {
	$in  = is_array( $in ) ? array_map( 'sanitize_key', $in ) : array();
	$out = array();
	foreach ( iluhin_tools_modules() as $key => $module ) {
		if ( in_array( $key, $in, true ) ) {
			$out[] = $key;
		}
	}
	return $out;
}

/** Number of entries in a WordPress section, drafts and private ones included, without the trash. */
function iluhin_tools_count( $post_type ) {
	$counts = (array) wp_count_posts( $post_type );
	unset( $counts['trash'], $counts['auto-draft'] );
	return (int) array_sum( $counts );
}

/**
 * Left navigation the current user may open: the overview, screens of the modules switched on,
 * then the site sections the modules add. key => title, icon, url, count (or null), group.
 */
function iluhin_tools_nav() {
	$items = array(
		'overview' => array(
			'title' => 'Обзор',
			'icon'  => 'dashboard',
			'url'   => admin_url( 'admin.php?page=iluhin-tools' ),
			'count' => null,
			'group' => 'tools',
			'cap'   => 'manage_options',
		),
	);
	$site  = array();
	foreach ( iluhin_tools_modules() as $key => $module ) {
		if ( ! iluhin_tools_is_on( $key ) ) {
			continue;
		}
		if ( ! empty( $module['page'] ) ) {
			$items[ $key ] = array(
				'title' => isset( $module['nav'] ) ? $module['nav'] : $module['title'],
				'icon'  => $module['icon'],
				'url'   => admin_url( 'admin.php?page=' . $module['page'] ),
				'count' => null,
				'group' => 'tools',
				'cap'   => isset( $module['cap'] ) ? $module['cap'] : 'manage_options',
			);
		}
		if ( ! empty( $module['post_type'] ) && post_type_exists( $module['post_type'] ) ) {
			$type         = get_post_type_object( $module['post_type'] );
			$site[ $key ] = array(
				'title' => $type->labels->name,
				'icon'  => $module['icon'],
				'url'   => admin_url( 'edit.php?post_type=' . $module['post_type'] ),
				'count' => iluhin_tools_count( $module['post_type'] ),
				'group' => 'site',
				'cap'   => $type->cap->edit_posts,
			);
		}
	}
	return array_filter(
		$items + $site,
		function ( $item ) {
			return current_user_can( $item['cap'] );
		}
	);
}

/** The plugin's mark, the same "in" as the Iluhin theme's logo. */
function iluhin_tools_logo() {
	return '<svg viewBox="0 0 64 64" aria-hidden="true"><rect x="6" y="6" width="9" height="9" fill="var(--acc)"/><path fill="currentColor" d="M22 6h36v52H6V22h9v27h34V15H22z"/><path fill="currentColor" d="M22 22h20v20h-8V30h-4v12h-8z"/></svg>';
}

/**
 * Segmented switch of links (a module screen's tabs). $links: key => [label, url].
 * Returns HTML for the $side slot of iluhin_tools_shell_open().
 */
function iluhin_tools_seg( array $links, $current, $label ) {
	$out = '<nav class="itk-seg" aria-label="' . esc_attr( $label ) . '">';
	foreach ( $links as $key => $link ) {
		$out .= sprintf( '<a href="%s"%s>%s</a>', esc_url( $link[1] ), $key === $current ? ' aria-current="page"' : '', esc_html( $link[0] ) );
	}
	return $out . '</nav>';
}

/**
 * Opens a plugin screen: top bar, left navigation, section head with the title, a lead line
 * and an optional $side (ready HTML, e.g. iluhin_tools_seg()). Close with iluhin_tools_shell_close().
 */
function iluhin_tools_shell_open( $current, $title, $lead = '', $side = '' ) {
	echo '<div class="wrap itk">';
	printf( '<h1 class="screen-reader-text">%s</h1>', esc_html( $title ) );
	echo '<header class="itk-top"><div class="itk-brand"><span class="itk-logo">' . iluhin_tools_logo() . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG
	printf( '<div><b>ILUHIN TOOLS</b><small>Инструменты сайта · версия %s</small></div></div>', esc_html( ILUHIN_TOOLS_VERSION ) );
	printf( '<a class="itk-btn itk-btn--ghost" href="%s" target="_blank" rel="noopener">Открыть сайт<span class="dashicons dashicons-external" aria-hidden="true"></span></a></header>', esc_url( home_url( '/' ) ) );
	echo '<div class="itk-body"><nav class="itk-nav" aria-label="Разделы ILUHIN TOOLS">';
	$group = '';
	foreach ( iluhin_tools_nav() as $key => $item ) {
		if ( $item['group'] !== $group ) {
			$group = $item['group'];
			printf( '<p class="itk-nav__g">%s</p>', 'site' === $group ? 'Разделы сайта' : 'Инструменты' );
		}
		printf(
			'<a href="%s"%s><span class="dashicons dashicons-%s" aria-hidden="true"></span><span class="itk-nav__t">%s</span>%s</a>',
			esc_url( $item['url'] ),
			$key === $current ? ' aria-current="page"' : '',
			esc_attr( $item['icon'] ),
			esc_html( $item['title'] ),
			null === $item['count'] ? '' : '<span class="itk-nav__n">' . (int) $item['count'] . '</span>'
		);
	}
	echo '</nav><main class="itk-main"><div class="itk-head"><div class="itk-head__t">';
	printf( '<h2>%s</h2>%s</div>', esc_html( $title ), '' !== $lead ? '<p>' . esc_html( $lead ) . '</p>' : '' );
	echo $side; // phpcs:ignore WordPress.Security.EscapeOutput -- built by iluhin_tools_seg() or the module, escaped there
	echo '</div><hr class="wp-header-end">'; // WordPress moves its notices here
}

function iluhin_tools_shell_close() {
	printf( '</main></div><p class="itk-foot">ILUHIN TOOLS &copy; %s Илья Анисимов. Все права защищены.</p></div>', esc_html( gmdate( 'Y' ) ) );
}

/** Sticky bar with the save button; the kit's script marks it when the form has changes. */
function iluhin_tools_save_bar( $label = 'Сохранить' ) {
	printf( '<div class="itk-bar"><span class="itk-bar__state" data-dirty="Есть несохранённые изменения">Изменений нет</span><span class="itk-bar__key">Удерживайте S · 1,5 с</span><button type="submit" class="itk-btn">%s</button></div>', esc_html( $label ) );
}

/** One module card: icon, state, switch, title, description, what the theme needs it for, link. */
function iluhin_tools_card( $key, $module ) {
	if ( ! iluhin_tools_is_installed( $key ) ) {
		printf(
			'<article class="itk-card itk-mod is-off"><div class="itk-mod__top"><span class="itk-mod__ico dashicons dashicons-%s" aria-hidden="true"></span><span class="itk-chip">Удалён</span></div><h3>%s</h3><p>%s</p><p>Файлов модуля нет. Чтобы вернуть его, загрузите архив в «Обновить модуль» ниже.</p></article>',
			esc_attr( $module['icon'] ),
			esc_html( $module['title'] ),
			esc_html( $module['desc'] )
		);
		return;
	}
	$on     = iluhin_tools_is_on( $key );
	$legacy = in_array( $key, isset( $GLOBALS['iluhin_tools_legacy'] ) ? $GLOBALS['iluhin_tools_legacy'] : array(), true );
	printf( '<article class="itk-card itk-mod%s">', $on ? '' : ' is-off' );
	printf( '<div class="itk-mod__top"><span class="itk-mod__ico dashicons dashicons-%s" aria-hidden="true"></span>', esc_attr( $module['icon'] ) );
	printf(
		'<label class="itk-switch"><span class="itk-chip itk-chip--ok" data-on="Включён" data-off="Выключен">%4$s</span><input type="checkbox" name="%1$s[]" value="%2$s"%3$s><span class="itk-switch__ui"></span><span class="screen-reader-text">Модуль «%5$s»</span></label>',
		esc_attr( ILUHIN_TOOLS_OPTION ),
		esc_attr( $key ),
		checked( $on, true, false ),
		$on ? 'Включён' : 'Выключен',
	esc_html( $module['title'] )
	);
	printf( '</div><h3>%s <small class="itk-mod__v">%s</small></h3><p>%s</p>', esc_html( $module['title'] ), esc_html( iluhin_tools_module_version( ILUHIN_TOOLS_DIR . '/modules/' . $module['file'] ) ), esc_html( $module['desc'] ) );
	if ( iluhin_tools_needed( $key ) ) {
		printf( '<p%s><b>Нужен теме Iluhin.</b> Без него %s.</p>', $on ? '' : ' class="itk-warn"', esc_html( $module['theme'] ) );
	}
	if ( ! iluhin_tools_is_ready( $key ) ) {
		printf( '<p class="itk-warn">Не работает без модуля «%s», а он удалён.</p>', esc_html( iluhin_tools_modules()[ $module['requires'] ]['title'] ) );
	}
	if ( $legacy ) {
		echo '<p class="itk-warn">Пока работает старый отдельный плагин. Выключите его в разделе «Плагины», модуль подхватит все настройки.</p>';
	}
	$links = array();
	if ( $on && ! empty( $module['page'] ) ) {
		$links[] = sprintf( '<a class="itk-link" href="%s">%s<span aria-hidden="true"> →</span></a>', esc_url( admin_url( 'admin.php?page=' . $module['page'] ) ), esc_html( isset( $module['cta'] ) ? $module['cta'] : 'Настроить' ) );
	}
	if ( ! empty( $module['post_type'] ) && post_type_exists( $module['post_type'] ) ) {
		$links[] = sprintf( '<a class="itk-link" href="%s">Открыть раздел<span aria-hidden="true"> →</span></a>', esc_url( admin_url( 'edit.php?post_type=' . $module['post_type'] ) ) );
	}
	if ( iluhin_tools_can_update() ) {
		$links[] = sprintf(
			'<span class="itk-mod__files"><a class="itk-tool" href="%1$s" title="Скачать модуль" aria-label="Скачать модуль «%2$s»"><span class="dashicons dashicons-download" aria-hidden="true"></span></a><button type="submit" class="itk-tool itk-tool--del" form="itk-delete" name="module" value="%3$s" title="%4$s" aria-label="Удалить модуль «%2$s»" data-itk-confirm="Удалить файлы модуля «%2$s»? Настройки и данные останутся. Чтобы вернуть модуль, понадобится его архив."%5$s><span class="dashicons dashicons-trash" aria-hidden="true"></span></button></span>',
			esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=iluhin_tools_download&module=' . $key ), 'iluhin_tools_download' ) ),
			esc_attr( $module['title'] ),
			esc_attr( $key ),
			$on ? 'Сначала выключите модуль и сохраните' : 'Удалить модуль',
			disabled( $on, true, false )
		);
	}
	if ( $links ) {
		echo '<div class="itk-mod__foot">' . implode( '', $links ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
	}
	echo '</article>';
}

function iluhin_tools_page() {
	$modules = iluhin_tools_modules();
	iluhin_tools_shell_open( 'overview', 'Обзор', 'Модули сайта: каждый включается и выключается переключателем.' );
	if ( ! iluhin_tools_active() ) {
		echo '<p class="itk-note itk-note--warn">Плагин ILUHIN TOOLS выключен: тема загружает только нужные ей модули. Включите его в разделе «Плагины», чтобы работали остальные.</p>';
	}
	iluhin_tools_update_note();
	echo '<form method="post" action="options.php" data-itk-form>';
	settings_fields( 'iluhin_tools' );
	$sections = array();
	foreach ( $modules as $key => $module ) {
		$sections[ iluhin_tools_needed( $key ) ? 'theme' : 'other' ][ $key ] = $module;
	}
	$heads = array(
		'theme' => array( 'Нужны теме Iluhin', 'Без них часть сайта перестанет работать.' ),
		'other' => array( isset( $sections['theme'] ) ? 'Дополнительные' : 'Модули', 'Подходят для любого сайта, включаются по желанию.' ),
	);
	foreach ( $heads as $group => $head ) {
		if ( empty( $sections[ $group ] ) ) {
			continue;
		}
		printf( '<section class="itk-sec"><h3 class="itk-sec__t">%s</h3><p class="itk-sec__d">%s</p><div class="itk-cards">', esc_html( $head[0] ), esc_html( $head[1] ) );
		foreach ( $sections[ $group ] as $key => $module ) {
			iluhin_tools_card( $key, $module );
		}
		echo '</div></section>';
	}
	// an empty list must still reach the server, or switching everything off would not save
	printf( '<input type="hidden" name="%s[]" value="">', esc_attr( ILUHIN_TOOLS_OPTION ) );
	iluhin_tools_save_bar();
	echo '</form>';
	iluhin_tools_delete_form();
	iluhin_tools_update_form();
	iluhin_tools_shell_close();
}
