<?php
/**
 * Admin page "Перевод": state, "Translate all", settings, texts of the site, posts.
 *
 * @package   IluhinTranslate
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'iluhin-tools', 'Перевод сайта', 'Перевод сайта', 'manage_options', 'ilt', 'ilt_admin_page' );
	}
);

add_action(
	'admin_init',
	function () {
		register_setting(
			'ilt',
			ILT_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'ilt_sanitize_settings',
			)
		);
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'ilt' !== ( isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the screen
			return;
		}
		wp_enqueue_style( 'ilt-admin', ILT_URI . '/assets/admin.css', array(), ILT_VERSION );
		wp_enqueue_script( 'ilt-admin', ILT_URI . '/assets/admin.js', array(), ILT_VERSION, true );
	}
);


function ilt_admin_url( $tab, $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => 'ilt', 'tab' => $tab ), $args ), admin_url( 'admin.php' ) );
}

function ilt_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$tab = sanitize_key( $_GET['tab'] ?? 'plan' );
	if ( in_array( $tab, array( 'settings', 'texts', 'posts', 'guide' ), true ) ) {
		$links = array();
		foreach ( array( 'plan' => 'Перевод', 'review' => 'Проверка', 'settings' => 'Настройки', 'texts' => 'Тексты сайта', 'posts' => 'Страницы и записи', 'guide' => 'Инструкция' ) as $key => $label ) {
			$links[ $key ] = array( $label, ilt_admin_url( $key ) );
		}
		iluhin_tools_shell_open( 'translate', 'Локальный перевод', '' );
		echo '<div class="ilt-nav">' . iluhin_tools_seg( $links, $tab, 'Перевод' ) . '</div>';
		echo '<div class="ilt">';
		call_user_func( 'ilt_tab_' . $tab );
		echo '</div>';
	} else {
		iluhin_tools_shell_open( 'translate', 'Локальный перевод', '' );
		echo '<div class="ilt">';
		ilt_tab_local();
		echo '</div>';
	}
	iluhin_tools_shell_close();
}

function ilt_tab_settings() {
	$s = ilt_settings();
	$n = ILT_OPTION;
	echo '<form method="post" action="options.php" class="ilt-form" data-itk-form>';
	settings_fields( 'ilt' );
	echo '<div class="ilt-settings"><section class="ilt-card ilt-models-local"><h2>Профиль модели</h2>';
	echo '<p>Выберите модель, которую запускаете в llamafile. Профиль задаёт формат запроса. Саму модель нужно запустить на компьютере.</p>';
	foreach ( ilt_profiles() as $id => $label ) {
		printf( '<label><input type="radio" name="%s[profile]" value="%s" %s><strong>%s</strong></label>', esc_attr( $n ), esc_attr( $id ), checked( $s['profile'], $id, false ), esc_html( $label ) );
	}
	printf( '<p>Адрес подключения<br><code>127.0.0.1:8080</code></p><a class="itk-link" href="%s">Как запустить модель →</a></section>', esc_url( ilt_admin_url( 'guide' ) ) );
	ilt_plan_card( $s );
	echo '</div>';
	iluhin_tools_save_bar();
	echo '</form>';
}

function ilt_plan_card( array $s ) {
	$n = ILT_OPTION;
	echo '<section class="ilt-card ilt-plan"><h2>План перевода</h2><div class="ilt-plan__grid">';

	echo '<fieldset class="ilt-plan__part"><legend>Что переводить</legend>';
	printf( '<input type="hidden" name="%s[types][]" value="">', esc_attr( $n ) );
	foreach ( ilt_type_choices() as $slug => $label ) {
		printf(
			'<label class="ilt-check"><input type="checkbox" name="%s[types][]" value="%s"%s> %s</label>',
			esc_attr( $n ),
			esc_attr( $slug ),
			checked( in_array( $slug, $s['types'], true ), true, false ),
			esc_html( $label )
		);
	}
	echo '<p>Тексты, метаполя, категории и метки входят в перевод автоматически.</p></fieldset>';
	$targets = ilt_targets();
	echo '<fieldset class="ilt-plan__part"><legend>На какие языки</legend><div class="ilt-langs">';
	foreach ( ilt_language_catalog() as $code => $name ) {
		printf(
			'<label class="ilt-lang"><input type="checkbox" name="%s[lang_pick][]" value="%s"%s data-saved="%d">%s<span>%s</span></label>',
			esc_attr( $n ),
			esc_attr( $code ),
			checked( isset( $targets[ $code ] ), true, false ),
			isset( $targets[ $code ] ) ? 1 : 0,
			ilt_flag( $code ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup
			esc_html( $name )
		);
	}
	$extra = array_diff_key( $targets, ilt_language_catalog() );
	$lines = array();
	foreach ( $extra as $code => $name ) {
		$lines[] = $code . ' ' . $name;
	}
	printf(
		'</div><p class="ilt-field"><label for="ilt-extra"><strong>Другие языки</strong></label><textarea id="ilt-extra" rows="2" name="%s[lang_extra]" placeholder="sv Svenska">%s</textarea><small>По строке: код и название. Код станет началом адреса, например iluh.in/en/.</small></p>',
		esc_attr( $n ),
		esc_textarea( implode( "\n", $lines ) )
	);
	echo '</fieldset>';

	echo '<fieldset class="ilt-plan__part"><legend>После перевода</legend>';
	foreach ( array( 'review' => 'Проверка перед публикацией', 'trust' => 'Полное доверие' ) as $mode => $label ) {
		printf( '<label class="ilt-check"><input type="radio" name="%s[publish]" value="%s"%s> %s</label>', esc_attr( $n ), $mode, checked( $s['publish'], $mode, false ), esc_html( $label ) );
	}
	echo '</fieldset></div><div class="ilt-how"><h3>Как переводить</h3>';
	printf(
		'<p class="ilt-field"><label for="ilt-gloss"><strong>Словарь терминов</strong></label><textarea id="ilt-gloss" class="large-text" rows="3" name="%s[glossary]" placeholder="кейс = case study&#10;Илюхин">%s</textarea><small>По строке: «русский = перевод». Слово без перевода останется как есть.</small></p>',
		esc_attr( $n ),
		esc_textarea( $s['glossary'] )
	);
	printf(
		'<p class="ilt-field"><label for="ilt-style"><strong>Пожелания к стилю</strong></label><textarea id="ilt-style" class="large-text" rows="3" name="%s[style]" placeholder="Обращаться на you, без канцелярита.">%s</textarea></p>',
		esc_attr( $n ),
		esc_textarea( $s['style'] )
	);
	echo '</div></section>';
}

function ilt_tab_texts() {
	$langs = ilt_targets();
	if ( ! $langs ) {
		echo '<p>Сначала добавьте язык в настройках.</p>';
		return;
	}
	$lang = isset( $_GET['lang'], $langs[ $_GET['lang'] ] ) ? sanitize_key( $_GET['lang'] ) : key( $langs ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$dict = ilt_dict( $lang );
	echo '<div class="ilt-card ilt-card--wide"><p>Надписи темы, кнопки, меню и тексты главной из «Мой сайт». Новые строки обрабатываются при запуске плана «Весь сайт». Ручные правки сохраняются при повторном переводе.</p>';
	if ( count( $langs ) > 1 ) {
		$links = array();
		foreach ( $langs as $code => $name ) {
			$links[ $code ] = array( $name, ilt_admin_url( 'texts', array( 'lang' => $code ) ) );
		}
		echo iluhin_tools_seg( $links, $lang, 'Язык' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside
	}
	if ( ! $dict ) {
		echo '<p>Пока пусто. Запустите план для всего сайта или откройте сайт на этом языке.</p></div>';
		return;
	}
	echo '<label class="itk-find"><span class="dashicons dashicons-search" aria-hidden="true"></span><input type="search" id="ilt-filter" placeholder="Найти текст" aria-label="Найти текст"></label>';
	printf( '<form method="post" action="%s" data-itk-form>', esc_url( admin_url( 'admin-post.php' ) ) );
	wp_nonce_field( 'ilt_texts' );
	printf( '<input type="hidden" name="action" value="ilt_texts"><input type="hidden" name="lang" value="%s">', esc_attr( $lang ) );
	echo '<table class="widefat striped ilt-texts"><thead><tr><th>Русский</th><th>Перевод</th></tr></thead><tbody>';
	foreach ( $dict as $key => $row ) {
		printf(
			'<tr><td>%s%s</td><td><textarea rows="2" class="large-text" name="t[%s]">%s</textarea></td></tr>',
			esc_html( $row['s'] ),
			! empty( $row['e'] ) ? ' <em class="ilt-mark">вручную</em>' : '',
			esc_attr( $key ),
			esc_textarea( $row['t'] )
		);
	}
	echo '</tbody></table>';
	iluhin_tools_save_bar( 'Сохранить тексты' );
	echo '</form></div>';
}

add_action(
	'admin_post_ilt_texts',
	function () {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'ilt_texts' ) ) {
			wp_die( 'Нет доступа.' );
		}
		$lang  = isset( $_POST['lang'] ) ? sanitize_key( $_POST['lang'] ) : '';
		$input = isset( $_POST['t'] ) && is_array( $_POST['t'] ) ? wp_unslash( $_POST['t'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per row
		if ( ! isset( ilt_targets()[ $lang ] ) ) {
			wp_die( 'Неизвестный язык.' );
		}
		$dict    = ilt_dict( $lang );
		$changed = array();
		foreach ( $input as $key => $value ) {
			$key   = sanitize_key( $key );
			$value = wp_kses_post( trim( (string) $value ) );
			if ( isset( $dict[ $key ] ) && $value !== $dict[ $key ]['t'] ) {
				$changed[ $key ] = array(
					's' => $dict[ $key ]['s'],
					't' => $value,
					'e' => '' !== $value,
				);
			}
		}
		if ( $changed ) {
			ilt_dict_put( $lang, $changed );
		}
		wp_safe_redirect( ilt_admin_url( 'texts', array( 'lang' => $lang, 'saved' => 1 ) ) );
		exit;
	}
);

function ilt_tab_posts() {
	$langs = ilt_targets();
	$types = array_intersect( ilt_post_types(), get_post_types( array( 'public' => true ) ) );
	if ( ! $langs || ! $types ) {
		echo '<p>Выберите языки и типы материалов в настройках перевода.</p>';
		return;
	}
	$lang = sanitize_key( $_GET['lang'] ?? '' );
	$lang = isset( $langs[ $lang ] ) ? $lang : '';
	$search = sanitize_text_field( wp_unslash( $_GET['find'] ?? '' ) );
	$page = max( 1, absint( $_GET['paged'] ?? 1 ) );
	$args = array( 'find' => $search, 'lang' => $lang );
	$links = array();
	foreach ( array( '' => 'Все языки' ) + $langs as $code => $name ) {
		$links[ $code ] = array( $name, ilt_admin_url( 'posts', array( 'find' => $search, 'lang' => $code ) ) );
	}
	$query = new WP_Query( array(
		'post_type' => array_values( $types ), 'post_status' => 'publish', 'has_password' => false,
		'posts_per_page' => 30, 'paged' => $page, 's' => $search, 'orderby' => array( 'date' => 'DESC', 'ID' => 'DESC' ),
	) );
	$visible = $lang ? array( $lang => $langs[ $lang ] ) : $langs;
	echo '<section class="ilt-card ilt-library"><div class="ilt-tools">';
	echo iluhin_tools_seg( $links, $lang, 'Язык перевода' );
	?>
	<form method="get" class="ilt-search" role="search">
		<input type="hidden" name="page" value="ilt"><input type="hidden" name="tab" value="posts">
		<input type="hidden" name="lang" value="<?php echo esc_attr( $lang ); ?>">
		<label class="itk-find"><span class="dashicons dashicons-search" aria-hidden="true"></span>
		<input type="search" name="find" aria-label="Найти материал" placeholder="Найти по названию или тексту" value="<?php echo esc_attr( $search ); ?>"></label>
		<button class="itk-btn" type="submit">Найти</button>
	</form></div>
	<div id="ilt-results" aria-live="polite">
	<?php
	printf( '<p>Найдено материалов — %d</p>', (int) $query->found_posts );
	if ( $query->posts ) {
		echo '<div class="ilt-scroll"><table class="widefat striped"><thead><tr><th>Название</th><th>Тип</th>';
		foreach ( $visible as $name ) {
			echo '<th>' . esc_html( $name ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $query->posts as $post ) {
			$title = $post->post_title ?: 'Без названия';
			$edit = get_edit_post_link( $post->ID );
			echo '<tr><td>' . ( $edit ? '<a href="' . esc_url( $edit ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title ) ) . '</td>';
			echo '<td>' . esc_html( get_post_type_object( $post->post_type )->labels->singular_name ) . '</td>';
			foreach ( $visible as $code => $name ) {
				if ( function_exists( 'ilt_local_status' ) ) {
					list( $state, $label ) = ilt_local_status( $post, $code );
				} else {
					$state = ilt_post_state( $post->ID, $code );
					$label = ilt_state_label( $state );
				}
				$label = array( 'done' => 'Переведено', 'changed' => 'Обновить', 'missing' => 'Нет' === $label ? 'Перевести' : $label )[ $state ] ?? $label;
				$url = ilt_admin_url( 'plan', array( 'material' => $post->ID, 'kind' => $post->post_type, 'target' => $code, 'view' => $state ) );
				echo '<td>';
				if ( in_array( $state, array( 'changed', 'missing' ), true ) && $edit ) {
					printf( '<form method="post" action="%s"><button class="itk-chip" name="ilt_quick" value="%s">%s</button></form>', esc_url( $url ), esc_attr( wp_create_nonce( 'ilt_quick_' . $post->ID . '_' . $code ) ), esc_html( $label ) );
				} elseif ( in_array( $state, array( 'done', 'review', 'dictionary' ), true ) ) {
					$done = 'done' === $state;
					printf( '<a class="itk-chip %s" href="%s">%s</a>', $done ? 'itk-chip--ok' : 'ilt-check-link', esc_url( $done ? ilt_localize_url( get_permalink( $post ), $code ) : $url ), esc_html( $label ) );
				} else {
					echo esc_html( $label );
				}
				echo '</td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table></div>';
	}
	if ( $query->max_num_pages > 1 ) {
		echo '<nav class="ilt-pages" aria-label="Страницы результатов">';
		echo wp_kses_post( paginate_links( array(
			'base' => str_replace( '99999999', '%#%', ilt_admin_url( 'posts', $args + array( 'paged' => 99999999 ) ) ),
			'current' => $page, 'total' => $query->max_num_pages, 'prev_text' => '←', 'next_text' => '→',
		) ) );
		echo '</nav>';
	}
	echo '</div></section>';
}
