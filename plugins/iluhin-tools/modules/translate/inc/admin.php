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
	echo '<div class="wrap ilt">';
	echo '<header class="ilt-head"><h1>Перевод сайта</h1><p>' . esc_html( ilt_admin_summary() ) . '</p></header>';
	echo '<nav class="ilt-tabs">';
	foreach ( $tabs as $key => $label ) {
		printf( '<a href="%s" class="%s">%s</a>', esc_url( ilt_admin_url( $key ) ), $key === $tab ? 'is-on' : '', esc_html( $label ) );
	}
	echo '</nav>';
	if ( isset( $_GET['saved'] ) || isset( $_GET['settings-updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="notice notice-success is-dismissible"><p>Сохранено.</p></div>';
	}
	call_user_func( 'ilt_tab_' . $tab );
	echo '<p class="ilt-foot">Iluhin Translate &copy; ' . esc_html( gmdate( 'Y' ) ) . ' Илья Анисимов. Все права защищены.</p></div>';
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
	echo '<div class="ilt-grid">';
	foreach ( ilt_targets() as $lang => $name ) {
		$count = array_fill_keys( array( 'ok', 'outdated', 'none', 'queued', 'error' ), 0 );
		foreach ( $ids as $id ) {
			++$count[ ilt_post_state( $id, $lang ) ];
		}
		$texts = count( ilt_dict( $lang ) );
		printf(
			'<section class="ilt-card"><h2>%s</h2><p class="ilt-big">%d <small>из %d страниц и записей</small></p><ul class="ilt-stats"><li>Устарело: %d</li><li>Не переведено: %d</li><li>В очереди: %d</li><li>Ошибки: %d</li><li>Текстов сайта в словаре: %d</li></ul></section>',
			esc_html( $name ),
			(int) $count['ok'],
			count( $ids ),
			(int) $count['outdated'],
			(int) $count['none'],
			(int) $count['queued'],
			(int) $count['error'],
			(int) $texts
		);
	}
	$pending = count( (array) get_option( ILT_PENDING, array() ) );
	$error   = (string) get_option( 'ilt_last_error', '' );
	echo '<section class="ilt-card ilt-card--wide"><h2>Перевести всё</h2>';
	echo '<p>Переводит всё, что ещё не переведено или устарело, по порядку: тексты темы, страницы, работы, затем записи блога от новых к старым. Поправленное вручную не трогает. Вкладку можно закрыть: через 10 минут перевод продолжится в фоне. Если сервис трижды подряд ответит ошибкой (обычно это конец дневного лимита), перевод сам подождёт до следующего дня.</p>';
	$bulk = ilt_bulk_status_text();
	if ( $bulk ) {
		printf( '<p class="ilt-bulk"><strong>%s</strong> <button type="button" class="button-link" id="ilt-stop">Остановить</button></p>', esc_html( $bulk ) );
	}
	printf( '<p>Текстов ждут перевода: <strong id="ilt-pending">%d</strong></p>', (int) $pending );
	if ( $error ) {
		printf( '<p class="ilt-error">Последняя ошибка: %s</p>', esc_html( $error ) );
	}
	echo '<p><button class="button button-primary button-hero" id="ilt-all"' . ( ilt_ready() && ilt_targets() ? '' : ' disabled' ) . '>Перевести всё</button> ';
	echo '<button class="button" id="ilt-test"' . ( ilt_ready() && ilt_targets() ? '' : ' disabled' ) . '>Проверить подключение</button></p>';
	echo '<div class="ilt-progress" hidden><span id="ilt-bar"></span></div><ol class="ilt-log" id="ilt-log" aria-live="polite"></ol>';
	if ( ! ilt_ready() ) {
		printf( '<p class="ilt-error">Сначала задайте ключ API в <a href="%s">настройках</a>.</p>', esc_url( ilt_admin_url( 'settings' ) ) );
	}
	echo '</section></div>';
}

// ---------- tab: settings ----------

function ilt_tab_settings() {
	$s = ilt_settings();
	echo '<form method="post" action="options.php" class="ilt-card ilt-form">';
	settings_fields( 'ilt' );
	$n = ILT_OPTION;

	echo '<h2>Сервис перевода</h2><div class="ilt-seg">';
	foreach ( ilt_providers() as $key => $label ) {
		printf( '<label><input type="radio" name="%s[provider]" value="%s"%s> <span>%s</span></label>', esc_attr( $n ), esc_attr( $key ), checked( $s['provider'], $key, false ), esc_html( $label ) );
	}
	echo '</div>';

	if ( ilt_key_in_config() ) {
		echo '<p class="ilt-field"><strong>Ключ API</strong><br>Задан в wp-config.php (ILT_API_KEY).</p>';
	} else {
		$has = '' !== $s['api_key'];
		printf(
			'<p class="ilt-field"><label><strong>Ключ API</strong><br><input type="password" class="regular-text" name="%s[api_key]" autocomplete="new-password" placeholder="%s"></label><br><small>Хранится в базе сайта и в браузер не отдаётся. Можно задать в wp-config.php: define( \'ILT_API_KEY\', \'...\' );</small>%s</p>',
			esc_attr( $n ),
			esc_attr( $has ? 'Ключ сохранён. Чтобы заменить, вставьте новый' : 'Вставьте ключ' ),
			$has ? sprintf( '<br><label><input type="checkbox" name="%s[forget_key]" value="1"> Удалить сохранённый ключ</label>', esc_attr( $n ) ) : ''
		);
	}
	ilt_key_help( $s['provider'] );
	printf(
		'<p class="ilt-field"><label><strong>Модель</strong><br><input type="text" class="regular-text" name="%s[model]" value="%s" list="ilt-models"></label><br><small>Для Claude: claude-opus-5-5 (лучшее качество), claude-sonnet-5-5 (дешевле), claude-haiku-5-5 (самая дешёвая). Для ChatGPT, Gemini, OpenRouter и Groq, когда ключ сохранён, в подсказке поля появятся модели, доступные вашему ключу. При смене сервиса модель подставится сама.</small></p>',
		esc_attr( $n ),
		esc_attr( $s['model'] )
	);
	$models = 'anthropic' === $s['provider'] ? array( 'claude-opus-5-5', 'claude-sonnet-5-5', 'claude-haiku-5-5' ) : ilt_remote_models();
	echo '<datalist id="ilt-models">';
	foreach ( $models as $model ) {
		printf( '<option value="%s">', esc_attr( $model ) );
	}
	echo '</datalist>';
	printf(
		'<p class="ilt-field"><label><strong>Адрес API</strong> (только для «Другой OpenAI-совместимый»; у остальных сервисов он задан сам)<br><input type="url" class="regular-text" name="%s[base_url]" value="%s"></label><br><small>OpenRouter: https://openrouter.ai/api/v1 · OpenAI: https://api.openai.com/v1 · DeepSeek: https://api.deepseek.com/v1</small></p>',
		esc_attr( $n ),
		esc_attr( $s['base_url'] )
	);

	echo '<h2>Языки</h2>';
	printf(
		'<p class="ilt-field"><label><strong>На какие языки переводить</strong><br><textarea class="large-text" rows="4" name="%s[languages]">%s</textarea></label><br><small>По строке на язык: код и название, например «en English» или «de Deutsch». Код станет началом адреса: iluh.in/en/. Русский — основной язык, его указывать не нужно.</small></p>',
		esc_attr( $n ),
		esc_textarea( $s['languages'] )
	);
	printf(
		'<p class="ilt-field"><label><input type="checkbox" name="%s[auto]" value="1"%s> Переводить автоматически, когда страница или запись публикуется или обновляется</label></p>',
		esc_attr( $n ),
		checked( $s['auto'], true, false )
	);

	echo '<h2>Как переводить</h2>';
	printf(
		'<p class="ilt-field"><label><strong>Словарь терминов</strong><br><textarea class="large-text" rows="5" name="%s[glossary]" placeholder="кейс = case study&#10;Илюхин">%s</textarea></label><br><small>По строке: «русский = перевод». Слово без перевода останется как есть.</small></p>',
		esc_attr( $n ),
		esc_textarea( $s['glossary'] )
	);
	printf(
		'<p class="ilt-field"><label><strong>Пожелания к стилю</strong><br><textarea class="large-text" rows="3" name="%s[style]" placeholder="Обращаться на you, без канцелярита.">%s</textarea></label></p>',
		esc_attr( $n ),
		esc_textarea( $s['style'] )
	);
	submit_button( 'Сохранить настройки' );
	echo '</form>';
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
		echo '<p class="ilt-seg">';
		foreach ( $langs as $code => $name ) {
			printf( '<a class="button%s" href="%s">%s</a> ', $code === $lang ? ' button-primary' : '', esc_url( ilt_admin_url( 'texts', array( 'lang' => $code ) ) ), esc_html( $name ) );
		}
		echo '</p>';
	}
	if ( ! $dict ) {
		echo '<p>Пока пусто. Нажмите «Перевести всё» на вкладке «Состояние» или откройте сайт на этом языке.</p></div>';
		return;
	}
	echo '<p><input type="search" id="ilt-filter" class="regular-text" placeholder="Найти текст"></p>';
	printf( '<form method="post" action="%s">', esc_url( admin_url( 'admin-post.php' ) ) );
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
	submit_button( 'Сохранить тексты' );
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
		$id   = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$done = $id ? ilt_translate_post( $id ) : new WP_Error( 'ilt_id', 'Нет такой записи.' );
		if ( is_wp_error( $done ) ) {
			wp_send_json_error( array( 'message' => $done->get_error_message() ) );
		}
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
			wp_send_json_error( array( 'message' => $left->get_error_message() ) );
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

/** Where to get an API key: short steps per service, opened by default while no key is set. */
function ilt_key_help( $provider ) {
	$link = static function ( $url, $text ) {
		return sprintf( '<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>', esc_url( $url ), esc_html( $text ) );
	};
	printf(
		'<details class="ilt-keyhelp"%s><summary>Где взять ключ API</summary>
		<h4>Claude (Anthropic)</h4>
		<ol>
			<li>Зарегистрируйтесь в %s. Это отдельный кабинет для разработчиков, подписка claude.ai для него не нужна.</li>
			<li>Пополните баланс в разделе %s. Оплата по факту: списываются только переведённые слова.</li>
			<li>Откройте %s, нажмите «Create Key», скопируйте ключ (начинается с sk-ant-) и вставьте его выше. Ключ показывается один раз.</li>
		</ol>
		<h4>OpenRouter (Claude и другие модели через один ключ, есть бесплатные)</h4>
		<ol>
			<li>Зарегистрируйтесь на %s. Для платных моделей пополните баланс в разделе %s.</li>
			<li>Создайте ключ в %s (начинается с sk-or-).</li>
			<li>Выше выберите «OpenRouter» и модель из подсказки поля. Бесплатные модели оканчиваются на «:free»: у них дневной лимит запросов, на большой сайт его может не хватить, тогда перевод продолжится на следующий день.</li>
		</ol>
		<h4>Groq (бесплатно, с дневным лимитом)</h4>
		<ol>
			<li>Войдите на %s.</li>
			<li>Создайте ключ на странице %s (начинается с gsk_) и вставьте его выше, выбрав «Groq». Модель подставится сама, другие видны в подсказке поля.</li>
		</ol>
		<h4>ChatGPT (OpenAI)</h4>
		<ol>
			<li>Войдите на %s и пополните баланс в разделе %s. Подписка ChatGPT Plus для API не подходит, это отдельная оплата.</li>
			<li>Создайте ключ в %s (начинается с sk-) и вставьте его выше, выбрав «ChatGPT (OpenAI)».</li>
		</ol>
		<h4>Google Gemini</h4>
		<ol>
			<li>Войдите в %s своим аккаунтом Google.</li>
			<li>Нажмите «Create API key» на странице %s и вставьте ключ выше, выбрав «Google Gemini». У Gemini есть бесплатный лимит, для большого сайта подключите оплату в Google Cloud.</li>
		</ol>
		<p><strong>Бесплатные лимиты</strong> у Groq, OpenRouter (модели «:free») и Gemini меняются сервисами без предупреждения; тексты на бесплатных тарифах сервис может использовать для обучения моделей. Для перевода личного сайта это обычно не важно, для чужих данных лучше платный тариф.</p>
		<p><strong>Важно для России.</strong> Anthropic, OpenAI и Google не работают с российскими аккаунтами и не отвечают на запросы с российских IP-адресов. Запросы к ним идут с сервера сайта, поэтому значение имеет, где стоит хостинг. Если хостинг в России, используйте OpenRouter.</p>
		<p>Если регистрация или оплата недоступны в вашей стране, используйте OpenRouter. Ключ никому не передавайте; если он попал в чужие руки, удалите его в том же кабинете и создайте новый.</p>
		</details>',
		'' === ilt_api_key() && 'test' !== $provider ? ' open' : '', // phpcs:ignore
		$link( 'https://platform.claude.com/', 'Claude Console' ), // phpcs:ignore
		$link( 'https://platform.claude.com/settings/billing', 'Billing' ), // phpcs:ignore
		$link( 'https://platform.claude.com/settings/keys', 'API Keys' ), // phpcs:ignore
		$link( 'https://openrouter.ai/', 'openrouter.ai' ), // phpcs:ignore
		$link( 'https://openrouter.ai/settings/credits', 'Credits' ), // phpcs:ignore
		$link( 'https://openrouter.ai/settings/keys', 'Keys' ), // phpcs:ignore
		$link( 'https://console.groq.com/', 'console.groq.com' ), // phpcs:ignore
		$link( 'https://console.groq.com/keys', 'API Keys' ), // phpcs:ignore
		$link( 'https://platform.openai.com/', 'platform.openai.com' ), // phpcs:ignore
		$link( 'https://platform.openai.com/settings/organization/billing/overview', 'Billing' ), // phpcs:ignore
		$link( 'https://platform.openai.com/api-keys', 'API keys' ), // phpcs:ignore
		$link( 'https://aistudio.google.com/', 'Google AI Studio' ), // phpcs:ignore
		$link( 'https://aistudio.google.com/apikey', 'Get API key' ) // phpcs:ignore
	);
}

/**
 * Models the saved key can use, from the service's own /models list (OpenAI format).
 * Cached for 12 hours; a failed request is retried after 10 minutes.
 */
function ilt_remote_models() {
	if ( ! ilt_is_openai_style( ilt_opt( 'provider' ) ) || '' === ilt_api_key() || '' === ilt_base_url() ) {
		return array();
	}
	$cache  = 'ilt_models_' . md5( ilt_base_url() . ilt_api_key() );
	$models = get_transient( $cache );
	if ( is_array( $models ) ) {
		return $models;
	}
	$res    = wp_safe_remote_get(
		ilt_base_url() . '/models',
		array(
			'timeout' => 8,
			'headers' => array( 'authorization' => 'Bearer ' . ilt_api_key() ),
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
