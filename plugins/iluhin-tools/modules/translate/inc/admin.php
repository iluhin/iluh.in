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
		wp_localize_script(
			'ilt-admin',
			'ILT',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'ilt_admin' ),
			)
		);
	}
);


function ilt_admin_url( $tab, $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => 'ilt', 'tab' => $tab ), $args ), admin_url( 'admin.php' ) );
}

/** Published posts of the translated types, newest first. */
function ilt_admin_post_ids() {
	return ilt_bulk_ids();
}

function ilt_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$tabs = array(
		'status'   => 'Состояние',
		'settings' => 'Настройки',
		'texts'    => 'Тексты сайта',
		'posts'    => 'Страницы и записи',
	);
	$tab  = isset( $_GET['tab'] ) && isset( $tabs[ $_GET['tab'] ] ) ? sanitize_key( $_GET['tab'] ) : 'status'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$links = array();
	foreach ( $tabs as $key => $label ) {
		$links[ $key ] = array( $label, ilt_admin_url( $key ) );
	}
	// "Сохранено" comes from the kit's toast
	iluhin_tools_shell_open( 'translate', 'Перевод сайта', ilt_admin_summary(), iluhin_tools_seg( $links, $tab, 'Разделы перевода' ) );
	echo '<div class="ilt">';
	call_user_func( 'ilt_tab_' . $tab );
	echo '</div>';
	iluhin_tools_shell_close();
}

function ilt_admin_summary() {
	$langs = ilt_targets();
	if ( ! $langs ) {
		return 'Языки перевода не заданы: добавьте их в настройках.';
	}
	$prov = ilt_providers()[ ilt_opt( 'provider' ) ];
	$key  = 'test' === ilt_opt( 'provider' ) ? '' : ( '' !== ilt_api_key() ? ', ключ задан' : ', ключ не задан' );
	$warn = get_option( 'permalink_structure' ) ? '' : ' Включите постоянные ссылки (Настройки → Постоянные ссылки): без них адреса /en/ не откроются.';
	return sprintf( 'Русский → %s. %s%s.%s', implode( ', ', $langs ), $prov, $key, $warn );
}

// ---------- tab: state ----------

function ilt_tab_status() {
	$ids = ilt_admin_post_ids();
	echo '<div class="itk-cards">';
	foreach ( ilt_targets() as $lang => $name ) {
		$count = array_fill_keys( array( 'ok', 'outdated', 'none', 'queued', 'error' ), 0 );
		foreach ( $ids as $id ) {
			++$count[ ilt_post_state( $id, $lang ) ];
		}
		ilt_lang_card( $lang, $name, $count, count( $ids ) );
	}
	$pending = count( (array) get_option( ILT_PENDING, array() ) );
	$error   = (string) get_option( 'ilt_last_error', '' );
	echo '<section class="itk-card itk-card--wide ilt-run"><h3>Перевести всё</h3>';
	echo '<p>Переводит всё, что ещё не переведено или устарело, по порядку: тексты темы, страницы, работы, затем записи блога от новых к старым. Поправленное вручную не трогает. Вкладку можно закрыть: через 10 минут перевод продолжится в фоне. Если сервис трижды подряд ответит ошибкой (обычно это конец дневного лимита), перевод сам подождёт до следующего дня.</p>';
	$bulk = ilt_bulk_status_text();
	if ( $bulk ) {
		printf( '<p class="ilt-bulk"><strong>%s</strong> <button type="button" class="button-link" id="ilt-stop">Остановить</button></p>', esc_html( $bulk ) );
	}
	printf( '<p>Текстов ждут перевода: <strong id="ilt-pending">%d</strong></p>', (int) $pending );
	if ( $error ) {
		printf( '<p class="ilt-error">Последняя ошибка: %s</p>', esc_html( $error ) );
	}
	echo '<p class="ilt-run__btns"><button class="itk-btn" id="ilt-all"' . ( ilt_ready() && ilt_targets() ? '' : ' disabled' ) . '>Перевести всё</button> ';
	echo '<button class="itk-btn itk-btn--ghost" id="ilt-test"' . ( ilt_ready() && ilt_targets() ? '' : ' disabled' ) . '>Проверить подключение</button></p>';
	echo '<div class="ilt-progress itk-progress" hidden><span id="ilt-bar"></span></div><ol class="ilt-log" id="ilt-log" aria-live="polite"></ol>';
	if ( ! ilt_ready() ) {
		printf( '<p class="ilt-error">Сначала задайте ключ API в <a href="%s">настройках</a>.</p>', esc_url( ilt_admin_url( 'settings' ) ) );
	}
	echo '</section></div>';
}

/** One language on the "Состояние" tab: share of translated posts, a bar and what is left. */
function ilt_lang_card( $lang, $name, array $count, $total ) {
	$share = $total ? $count['ok'] / $total : 0;
	$chips = array(
		array( 'Устарело', $count['outdated'], 'warn' ),
		array( 'Не переведено', $count['none'], '' ),
		array( 'В очереди', $count['queued'], 'warn' ),
		array( 'Ошибки', $count['error'], 'bad' ),
	);
	printf( '<section class="itk-card ilt-lang-card"><div class="ilt-lang-card__top"><h3>%s%s</h3><span class="itk-chip%s">%d%%</span></div>', ilt_flag( $lang ), esc_html( $name ), $share >= 1 ? ' itk-chip--ok' : '', (int) round( $share * 100 ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- ilt_flag() returns fixed SVG
	printf( '<p class="ilt-big">%d <small>из %d страниц и записей</small></p><div class="itk-progress"><span style="--p:%s"></span></div><p class="ilt-chips">', (int) $count['ok'], (int) $total, esc_attr( round( $share, 3 ) ) );
	foreach ( $chips as $chip ) {
		if ( $chip[1] ) {
			printf( '<span class="itk-chip%s">%s: %d</span>', $chip[2] ? ' itk-chip--' . esc_attr( $chip[2] ) : '', esc_html( $chip[0] ), (int) $chip[1] );
		}
	}
	printf( '<span class="itk-chip">Текстов сайта: %d</span></p></section>', count( ilt_dict( $lang ) ) );
}

// ---------- tab: settings ----------

function ilt_tab_settings() {
	$s = ilt_settings();
	$n = ILT_OPTION;
	echo '<form method="post" action="options.php" class="ilt-form" data-itk-form>';
	settings_fields( 'ilt' );

	echo '<section class="ilt-card ilt-svc"><header class="ilt-svc__head"><h2>Сервис перевода</h2><p>Выберите сервис и нажмите «Сохранить»: переводить будет он. У каждого сервиса свои ключ и модель, при переключении они не теряются. Ключи хранятся в базе сайта и в браузер не отдаются.</p></header>';
	echo '<div class="ilt-svc__tabs" role="radiogroup" aria-label="Сервис перевода">';
	foreach ( ilt_services() as $id => $svc ) {
		$mark = $id === $s['provider'] ? '<em>сейчас</em>' : ( '' !== $s['services'][ $id ]['key'] ? '<i title="Ключ сохранён"></i>' : '' );
		printf(
			'<label class="ilt-svc__tab"><input type="radio" name="%s[provider]" value="%s"%s><span>%s</span>%s</label>',
			esc_attr( $n ),
			esc_attr( $id ),
			checked( $s['provider'], $id, false ),
			esc_html( $svc['name'] ),
			$mark // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup
		);
	}
	echo '</div>';
	foreach ( ilt_services() as $id => $svc ) {
		ilt_service_panel( $id, $svc, $s['services'][ $id ], $id === $s['provider'] );
	}
	echo '</section>';

	ilt_plan_card( $s );

	echo '<div class="ilt-cols">';
	echo '<section class="ilt-card"><h2>Как переводить</h2>';
	printf(
		'<p class="ilt-field"><label for="ilt-gloss"><strong>Словарь терминов</strong></label><textarea id="ilt-gloss" class="large-text" rows="4" name="%s[glossary]" placeholder="кейс = case study&#10;Илюхин">%s</textarea><small>По строке: «русский = перевод». Слово без перевода останется как есть.</small></p>',
		esc_attr( $n ),
		esc_textarea( $s['glossary'] )
	);
	printf(
		'<p class="ilt-field"><label for="ilt-style"><strong>Пожелания к стилю</strong></label><textarea id="ilt-style" class="large-text" rows="3" name="%s[style]" placeholder="Обращаться на you, без канцелярита.">%s</textarea></p>',
		esc_attr( $n ),
		esc_textarea( $s['style'] )
	);
	echo '</section></div>';

	ilt_settings_info();
	iluhin_tools_save_bar();
	echo '</form>';
}

/** "Translation plan": what to translate, into which languages and how much per hour or day. */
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
	printf( '<p class="ilt-field ilt-plan__since"><label for="ilt-since"><strong>Записи блога</strong></label><select id="ilt-since" name="%s[since]"><option value="0">все</option>', esc_attr( $n ) );
	for ( $year = (int) gmdate( 'Y' ); $year >= ilt_first_post_year(); $year-- ) {
		printf( '<option value="%1$d"%2$s>с %1$d года</option>', (int) $year, selected( (int) $s['since'], $year, false ) );
	}
	echo '</select><small>Старый архив можно перевести позже, когда будет готово главное.</small></p>';
	printf(
		'<label class="ilt-check"><input type="checkbox" name="%s[auto]" value="1"%s> Новые и изменённые страницы переводить сразу при сохранении</label>',
		esc_attr( $n ),
		checked( $s['auto'], true, false )
	);
	echo '</fieldset>';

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

	echo '<fieldset class="ilt-plan__part"><legend>Сколько переводить</legend>';
	printf( '<p class="ilt-field"><label for="ilt-per-day"><strong>Записей в день</strong></label><input id="ilt-per-day" type="number" min="0" step="1" name="%s[per_day]" value="%d"></p>', esc_attr( $n ), (int) $s['per_day'] );
	printf( '<p class="ilt-field"><label for="ilt-per-hour"><strong>Записей в час</strong></label><input id="ilt-per-hour" type="number" min="0" step="1" name="%s[per_hour]" value="%d"><small>0 значит без ограничения. Предел действует на «Перевести всё»; запись, которую вы только что сохранили, переводится сразу. Одна запись переводится на все выбранные языки.</small></p>', esc_attr( $n ), (int) $s['per_hour'] );
	echo '</fieldset></div>';

	$ids  = ilt_admin_post_ids();
	$todo = 0;
	foreach ( $ids as $id ) {
		foreach ( array_keys( $targets ) as $lang ) {
			if ( ilt_stale_fields( $id, $lang ) ) {
				++$todo;
				break;
			}
		}
	}
	printf(
		'<p class="ilt-plan__sum" data-total="%d" data-todo="%d" data-cf="%d" aria-live="polite"></p>',
		count( $ids ),
		(int) $todo,
		'cloudflare' === $s['provider'] ? 1 : 0
	);
	echo '</section>';
}

/** Year of the oldest published blog post, for the "since" list. */
function ilt_first_post_year() {
	$first = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'orderby'        => 'date',
			'order'          => 'ASC',
			'fields'         => 'ids',
		)
	);
	return $first ? (int) get_the_date( 'Y', $first[0] ) : (int) gmdate( 'Y' );
}

/** One service tab: what it is, its own fields and how to connect it. */
function ilt_service_panel( $id, array $svc, array $own, $active ) {
	$name = ILT_OPTION . '[services][' . $id . ']';
	printf( '<div class="ilt-svc__panel" data-svc="%s"%s>', esc_attr( $id ), $active ? '' : ' hidden' );
	echo '<div class="ilt-svc__intro"><h3>' . esc_html( $svc['title'] ) . '</h3><p>' . esc_html( $svc['about'] ) . '</p><ul class="ilt-tags">';
	foreach ( $svc['tags'] as $tag ) {
		printf( '<li class="ilt-tag ilt-tag--%s">%s</li>', esc_attr( $tag[0] ), esc_html( $tag[1] ) );
	}
	echo '</ul></div><div class="ilt-svc__body"><div class="ilt-svc__fields">';

	if ( false !== strpos( $svc['url'], '%s' ) ) {
		printf(
			'<p class="ilt-field"><label for="ilt-%1$s-account"><strong>ID аккаунта</strong></label><input id="ilt-%1$s-account" type="text" class="regular-text ilt-code" name="%2$s[account]" value="%3$s" placeholder="32 символа из адреса панели" autocomplete="off" spellcheck="false"></p>',
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr( $own['account'] )
		);
	} elseif ( 'openai' === $id ) {
		printf(
			'<p class="ilt-field"><label for="ilt-%1$s-url"><strong>Адрес API</strong></label><input id="ilt-%1$s-url" type="url" class="regular-text ilt-code" name="%2$s[url]" value="%3$s" placeholder="https://api.deepseek.com/v1"></p>',
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr( $own['url'] )
		);
	}
	if ( '' !== $svc['key'] ) {
		ilt_key_field( $id, $svc, $own, $active, $name );
		ilt_model_field( $id, $svc, $own, $name );
	}
	if ( $active ) {
		$ready = 'test' === $id || '' !== ilt_api_key();
		printf( '<p class="ilt-svc__check"><button type="button" class="button" data-ilt-test%s>Проверить подключение</button> <span class="ilt-svc__result" aria-live="polite"></span></p>', $ready ? '' : ' disabled' );
	} else {
		echo '<p class="ilt-svc__hint">Чтобы переводить через этот сервис, заполните поля и нажмите «Сохранить».</p>';
	}
	echo '</div>';
	if ( $svc['help'] ) {
		echo '<aside class="ilt-svc__help"><h4>Как подключить</h4><ol>';
		foreach ( $svc['help'] as $step ) {
			echo '<li>' . ilt_rich( $step ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by ilt_rich
		}
		echo '</ol></aside>';
	}
	echo '</div></div>';
}

function ilt_key_field( $id, array $svc, array $own, $active, $name ) {
	if ( $active && ilt_key_in_config() ) {
		echo '<p class="ilt-field"><strong>' . esc_html( $svc['key'] ) . '</strong><span class="ilt-saved">Задан в wp-config.php (ILT_API_KEY)</span></p>';
		return;
	}
	$has = '' !== $own['key'];
	printf(
		'<p class="ilt-field"><label for="ilt-%1$s-key"><strong>%2$s</strong>%3$s</label><input id="ilt-%1$s-key" type="password" class="regular-text" name="%4$s[key]" autocomplete="new-password" placeholder="%5$s">%6$s</p>',
		esc_attr( $id ),
		esc_html( $svc['key'] ),
		$has ? ' <span class="ilt-saved">сохранён</span>' : '',
		esc_attr( $name ),
		esc_attr( $has ? 'Чтобы заменить, вставьте новый' : 'Вставьте сюда' ),
		$has ? sprintf( '<label class="ilt-check ilt-check--small"><input type="checkbox" name="%s[forget]" value="1"> Удалить сохранённый</label>', esc_attr( $name ) ) : ''
	);
}

function ilt_model_field( $id, array $svc, array $own, $name ) {
	$list = $svc['models'] ? array_keys( $svc['models'] ) : ilt_remote_models( $id );
	printf(
		'<p class="ilt-field"><label for="ilt-%1$s-model"><strong>Модель</strong></label><input id="ilt-%1$s-model" type="text" class="regular-text ilt-code" name="%2$s[model]" value="%3$s" list="ilt-%1$s-models" placeholder="%4$s" spellcheck="false">',
		esc_attr( $id ),
		esc_attr( $name ),
		esc_attr( $own['model'] ),
		esc_attr( $svc['model'] )
	);
	printf( '<datalist id="ilt-%s-models">', esc_attr( $id ) );
	foreach ( $list as $model ) {
		printf( '<option value="%s">', esc_attr( $model ) );
	}
	echo '</datalist>';
	if ( $svc['models'] ) {
		echo '<span class="ilt-models">';
		foreach ( $svc['models'] as $model => $note ) {
			printf( '<button type="button" class="ilt-model%s" data-model="%s"><code>%s</code><span>%s</span></button>', $model === $own['model'] ? ' is-on' : '', esc_attr( $model ), esc_html( $model ), esc_html( $note ) );
		}
		echo '</span>';
	} elseif ( $list ) {
		echo '<small>Начните вводить, и появится список моделей, доступных вашему ключу.</small>';
	} else {
		echo '<small>Список моделей появится, когда ключ будет сохранён.</small>';
	}
	echo '</p>';
}

/** Things worth knowing whatever the service. */
function ilt_settings_info() {
	echo '<section class="ilt-card ilt-info"><h2>Полезно знать</h2><ul>';
	echo '<li><strong>Хостинг в России.</strong> Claude, ChatGPT, Gemini, OpenRouter и Groq отказывают запросам с российских серверов, а запросы идут именно с сервера сайта. Работают Cloudflare и DeepSeek (вкладка «Другой»).</li>';
	echo '<li><strong>Дневные лимиты.</strong> Когда бесплатный лимит кончается, сервис отвечает ошибкой. «Перевести всё» замечает это после трёх ошибок подряд и само продолжает на следующий день.</li>';
	echo '<li><strong>Порядок перевода.</strong> Сначала тексты темы, потом страницы, работы и записи блога от новых к старым: главное появляется на других языках в первый же день.</li>';
	echo '<li><strong>Ключ вне базы.</strong> Ключ активного сервиса можно задать в wp-config.php строкой define( \'ILT_API_KEY\', \'...\' ); тогда в базе он не хранится.</li>';
	echo '<li><strong>Бесплатные тарифы</strong> сервисы меняют без предупреждения, а тексты с них могут использовать для обучения моделей. Для своего сайта это обычно не важно.</li>';
	echo '</ul></section>';
}

// ---------- tab: texts ----------

function ilt_tab_texts() {
	$langs = ilt_targets();
	if ( ! $langs ) {
		echo '<p>Сначала добавьте язык в настройках.</p>';
		return;
	}
	$lang = isset( $_GET['lang'], $langs[ $_GET['lang'] ] ) ? sanitize_key( $_GET['lang'] ) : key( $langs ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$dict = ilt_dict( $lang );
	echo '<div class="ilt-card ilt-card--wide"><p>Надписи темы, кнопки, меню и тексты главной из «Мой сайт». Новые тексты появляются здесь сами, когда кто-то открывает сайт на этом языке, и переводятся в фоне. Исправленный вручную текст ИИ больше не меняет.</p>';
	if ( count( $langs ) > 1 ) {
		$links = array();
		foreach ( $langs as $code => $name ) {
			$links[ $code ] = array( $name, ilt_admin_url( 'texts', array( 'lang' => $code ) ) );
		}
		echo iluhin_tools_seg( $links, $lang, 'Язык' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside
	}
	if ( ! $dict ) {
		echo '<p>Пока пусто. Нажмите «Перевести всё» на вкладке «Состояние» или откройте сайт на этом языке.</p></div>';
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

// ---------- tab: posts ----------

function ilt_tab_posts() {
	$ids   = array_slice( ilt_admin_post_ids(), 0, 300 );
	$langs = ilt_targets();
	echo '<div class="ilt-card ilt-card--wide"><table class="widefat striped"><thead><tr><th>Страница или запись</th><th>Тип</th>';
	foreach ( $langs as $name ) {
		echo '<th>' . esc_html( $name ) . '</th>';
	}
	echo '</tr></thead><tbody>';
	foreach ( $ids as $id ) {
		$type = get_post_type_object( get_post_type( $id ) );
		printf( '<tr><td><a href="%s">%s</a></td><td>%s</td>', esc_url( get_edit_post_link( $id ) ), esc_html( get_the_title( $id ) ), esc_html( $type ? $type->labels->singular_name : '' ) );
		foreach ( array_keys( $langs ) as $lang ) {
			$state = ilt_post_state( $id, $lang );
			$tr    = ilt_get_tr( $id, $lang );
			printf( '<td><span class="ilt-badge ilt-badge--%s" title="%s">%s</span></td>', esc_attr( $state ), esc_attr( $tr['error'] ), esc_html( ilt_state_label( $state ) ) );
		}
		echo '</tr>';
	}
	echo '</tbody></table></div>';
}

// ---------- ajax for the "Translate all" button ----------

function ilt_ajax_guard() {
	if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'ilt_admin', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => 'Нет доступа.' ), 403 );
	}
}

add_action(
	'wp_ajax_ilt_plan',
	function () {
		ilt_ajax_guard();
		ilt_bulk_start();
		$todo = array();
		foreach ( ilt_admin_post_ids() as $id ) {
			foreach ( array_keys( ilt_targets() ) as $lang ) {
				if ( ilt_stale_fields( $id, $lang ) ) {
					$todo[] = array(
						'id'    => $id,
						'title' => get_the_title( $id ),
					);
					break;
				}
			}
		}
		wp_send_json_success(
			array(
				'posts'   => $todo,
				'pending' => ilt_seed_strings(),
			)
		);
	}
);

add_action(
	'wp_ajax_ilt_post',
	function () {
		ilt_ajax_guard();
		ilt_bulk_seen();
		$until = ilt_quota_check();
		if ( $until ) {
			wp_send_json_error(
				array(
					'message' => sprintf( 'По плану на этот час или день всё переведено. Перевод продолжится сам %s, вкладку можно закрыть.', wp_date( 'j F в H:i', $until ) ),
					'quota'   => true,
				)
			);
		}
		$id   = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$done = $id ? ilt_translate_post( $id ) : new WP_Error( 'ilt_id', 'Нет такой записи.' );
		if ( is_wp_error( $done ) ) {
			wp_send_json_error( array( 'message' => $done->get_error_message(), 'service' => ilt_is_service_error( $done ) ) );
		}
		ilt_quota_count();
		wp_send_json_success();
	}
);

add_action(
	'wp_ajax_ilt_texts',
	function () {
		ilt_ajax_guard();
		ilt_bulk_seen();
		$left = ilt_translate_strings( 60 );
		if ( is_wp_error( $left ) ) {
			wp_send_json_error( array( 'message' => $left->get_error_message(), 'service' => ilt_is_service_error( $left ) ) );
		}
		wp_send_json_success( array( 'pending' => $left ) );
	}
);

/** The tab gave up after errors in a row: the background run waits for the next day. */
add_action(
	'wp_ajax_ilt_pause',
	function () {
		ilt_ajax_guard();
		$s          = ilt_bulk_state();
		$s['on']    = true;
		$s['until'] = ilt_bulk_next_day();
		$s['fails'] = 0;
		$s['skip']  = array();
		$s['note']  = isset( $_POST['message'] ) ? sanitize_text_field( wp_unslash( $_POST['message'] ) ) : '';
		ilt_bulk_save( $s );
		ilt_bulk_schedule( $s['until'] );
		wp_send_json_success( array( 'until' => wp_date( 'j F, H:i', $s['until'] ) ) );
	}
);

add_action(
	'wp_ajax_ilt_stop',
	function () {
		ilt_ajax_guard();
		ilt_bulk_stop();
		wp_send_json_success();
	}
);

add_action(
	'wp_ajax_ilt_test',
	function () {
		ilt_ajax_guard();
		$lang = key( ilt_targets() );
		$done = ilt_ai_translate( array( 'Привет! Это проверка связи с сервисом перевода.' ), $lang );
		if ( is_wp_error( $done ) ) {
			wp_send_json_error( array( 'message' => $done->get_error_message() ) );
		}
		wp_send_json_success( array( 'message' => 'Работает. Ответ: ' . $done[0] ) );
	}
);

/**
 * Models the saved key can use, from the service's own /models list (OpenAI format).
 * Cached for 12 hours; a failed request is retried after 10 minutes.
 */
function ilt_remote_models( $id ) {
	$svc = ilt_service( $id );
	$own = ilt_settings()['services'][ $id ];
	$url = untrailingslashit( '' !== $svc['url'] ? $svc['url'] : $own['url'] );
	$key = $own['key'];
	if ( ! ilt_is_openai_style( $id ) || '' === $key || '' === $url || false !== strpos( $url, '%s' ) ) {
		return array();
	}
	$cache  = 'ilt_models_' . md5( $url . $key );
	$models = get_transient( $cache );
	if ( is_array( $models ) ) {
		return $models;
	}
	$res    = wp_safe_remote_get(
		$url . '/models',
		array(
			'timeout' => 8,
			'headers' => array( 'authorization' => 'Bearer ' . $key ),
		)
	);
	$data   = is_wp_error( $res ) ? null : json_decode( wp_remote_retrieve_body( $res ), true );
	$models = array();
	foreach ( isset( $data['data'] ) && is_array( $data['data'] ) ? $data['data'] : array() as $row ) {
		if ( isset( $row['id'] ) && is_string( $row['id'] ) ) {
			$models[] = preg_replace( '#^models/#', '', $row['id'] ); // Gemini lists ids as models/...
		}
	}
	sort( $models );
	$models = array_slice( array_unique( $models ), 0, 300 );
	set_transient( $cache, $models, $models ? 12 * HOUR_IN_SECONDS : 10 * MINUTE_IN_SECONDS );
	return $models;
}
