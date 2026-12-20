<?php
defined( 'ABSPATH' ) || exit;

add_action( 'admin_enqueue_scripts', function () {
	if ( function_exists( 'iluq_page' ) || 'ilt' !== ( $_GET['page'] ?? '' ) || in_array( $_GET['tab'] ?? '', array( 'settings', 'texts', 'posts', 'guide' ), true ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	wp_enqueue_style( 'ilt-local', ILT_URI . '/local/workspace.css', array( 'ilt-admin' ), ILT_VERSION );
	wp_enqueue_script( 'iluq', ILT_URI . '/local/local.js', array(), ILT_VERSION, true );
	wp_localize_script( 'iluq', 'iluq', array(
		'style' => ilt_opt( 'style' ),
		'glossary' => ilt_opt( 'glossary' ),
		'profile' => ilt_opt( 'profile' ),
		'trust' => 'trust' === ilt_opt( 'publish' ),
		'quick' => isset( $_POST['ilt_quick'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ilt_quick'] ) ), 'ilt_quick_' . absint( $_GET['material'] ?? 0 ) . '_' . sanitize_key( $_GET['target'] ?? '' ) ) ? 'yes' : '',
		'nonce' => wp_create_nonce( 'iluq' ),
		'site'  => get_current_blog_id() . '-' . get_current_user_id(),
	) );
} );

function ilt_tab_local() {
	if ( function_exists( 'iluq_page' ) ) {
		echo '<p class="itk-note itk-note--warn">Сейчас работает отдельный Iluhin Local. Завершите текущую операцию и деактивируйте его в разделе «Плагины», чтобы перейти на встроенную версию.</p>';
		return;
	}
	?>
    <div id="iluq">
    <nav class="iq-tabs" aria-label="Перевод сайта">
      <button id="iq-main" aria-pressed="true">Перевод</button>
      <button id="iq-inbox" aria-pressed="false">Проверка</button>
      <a href="<?php echo esc_url(ilt_admin_url('settings')); ?>">Настройки</a>
      <a href="<?php echo esc_url(ilt_admin_url('texts')); ?>">Тексты сайта</a>
      <a href="<?php echo esc_url(ilt_admin_url('posts')); ?>">Страницы и записи</a>
      <a class="iq-guide" href="<?php echo esc_url(ilt_admin_url('guide')); ?>"><span class="dashicons dashicons-editor-help"></span>Инструкция</a>
      <button hidden id="iq-site"  aria-pressed="false">Словарь</button>
    </nav>
    <div id="iq-interface" hidden>
      <div class="iq-top"><h2 class="iq-heading">Проверка общих строк</h2><button onclick="document.getElementById('iq-inbox').click()">← К материалам</button><span id="iq-engine"></span></div>
      <section>
        <div class="iq-bar"><label>Перевести на <select id="iq-destinationLang"></select></label>
        <button id="iq-scanSite">Найти непереведённые строки</button></div>
        <p>Шаблоны, меню, кнопки, поля записей и работ, категории портфолио, тарифы и сообщения темы. Одинаковые строки переводятся один раз для всего сайта.</p>
        <div class="iq-bar">
          <label>Сохранение <select id="iq-siteMode"><option value="review">На проверку</option><option value="trust">Публиковать сразу</option></select></label>
          <button class="iq-primary" id="iq-siteRun" disabled>Перевести</button>
          <button id="iq-sitePause" hidden>Пауза</button>
        </div>
        <p id="iq-siteStatus"  role="status">Выберите язык и запустите поиск. Черновики хранятся в WordPress и доступны здесь после повторного поиска.</p>
        <progress id="iq-siteProgress" hidden aria-label="Ход перевода интерфейса"></progress>
      </section>
      <section id="iq-siteResults" hidden>
        <div class="iq-bar"><h2 class="iq-name" id="iq-siteCount"></h2>
          <select id="iq-siteFilter" aria-label="Фильтр"><option value="all">Все строки</option><option value="drafts">Все черновики</option><option value="new">Без перевода</option><option value="review">На проверку</option><option value="error">Ошибки</option></select>
          <input type="search" id="iq-find" placeholder="Поиск по тексту" aria-label="Поиск по тексту">
        </div>
        <div class="iq-head pair"><span>Оригинал</span><span>Перевод</span></div>
        <div id="iq-siteRows"></div>
        <div class="iq-bar"><button id="iq-earlier">Назад</button><span id="iq-sitePage"></span><button id="iq-laterPage">Дальше</button></div>
      </section>
    </div>
    <div id="iq-work">
    <section class="iq-service">
      <span class="iq-machine dashicons dashicons-desktop" aria-hidden="true"></span>
      <div class="iq-name"><small>Модель на этом компьютере</small><h2 id="iq-model-name"><?php echo esc_html(ilt_opt('profile')); ?></h2></div>
      <span id="iq-health" role="status">Связь не проверена</span>
      <button id="iq-test">Проверить связь</button>
      <a class="itk-link" href="<?php echo esc_url(ilt_admin_url('settings')); ?>">Настроить →</a>
      <p id="iq-test-result" role="status" hidden></p>
    </section>
    <?php if(!ilt_targets()||!ilt_post_types()): ?>
    <p class="itk-note itk-note--warn">Выберите типы материалов и языки в настройках. Для скрытого языка можно подготовить черновики.</p>
    <?php endif; ?>
    <section class="iq-plan">
    <div class="iq-top"><h2 class="iq-heading">Что перевести</h2><span id="iq-profile"></span>
    <button id="iq-toggle" aria-controls="iq-options" aria-expanded="true">Свернуть</button></div>
    <div id="iq-options">
    <fieldset id="iq-settings">
    <div hidden><select id="iq-model"><?php foreach(ilt_profiles() as $id=>$name)printf('<option value="%s">%s</option>',esc_attr($id),esc_html($name)); ?></select></div>
    <?php ilt_scope_cards(); ?>
    <div class="iq-controls">
    <label>Перевести на <select id="iq-lang">
    <?php foreach(ilt_targets()+['de'=>'Deutsch']+ilt_language_catalog() as $code=>$name)
        printf('<option value="%s" data-active="%d">%s%s</option>',esc_attr($code),(int)isset(ilt_targets()[$code]),esc_html($name),isset(ilt_targets()[$code])?'':' · показ выключен'); ?>
    </select></label>
    <label hidden>Что перевести <select id="iq-type"><option value="__all" selected>Весь сайт</option>
    <?php foreach(ilt_post_types() as $type) if(post_type_exists($type))
        printf('<option value="%s" %s>%s</option>',esc_attr($type),'',esc_html(get_post_type_object($type)->labels->name)); ?>
    </select></label>
    <label>Сколько материалов <input id="iq-count" type="number" min="0" value="0"><button type="button" id="iq-all">Без лимита</button></label>
    </div>
    <h2>Как сохранить</h2>
    <div class="iq-modes">
      <label><input type="radio" name="iq-mode" id="iq-auto"><span><strong>Полное доверие</strong>Сразу публиковать. Отправлять на проверку только спорные переводы.</span></label>
      <label><input type="radio" name="iq-mode" id="iq-night" checked><span><strong>Проверка</strong>Сохранять черновики. Публиковать после вашего одобрения.</span></label>
      <label hidden><input type="radio" name="iq-mode" id="iq-manualmode"><span><strong>По одному</strong>Подтверждать каждый материал. Общие строки оставить на проверку.</span></label>
    </div>
    <div id="iq-summary" aria-live="polite"></div>
    <details class="iq-more"><summary>Стиль, термины и повторный перевод</summary>
    <label>Начать с ID <input type="number" id="iq-start" min="1" value="1" style="width:95px"></label>
    <small>Материалы с меньшим номером будут пропущены.</small>
    <div hidden><?php foreach(['title','content','excerpt','tags','cats','bundle'] as $key)
        echo '<input type="checkbox" checked name="iq-fields" value="'.$key.'">'; ?></div>
    <p id="iq-redoline"><label><input id="iq-redo" type="checkbox"> Повторно перевести заполненные поля без ручных правок</label></p>
    <div>
    <label>Стиль <select id="iq-style"><option value="">По умолчанию</option><option value="natural editorial prose">Редакционный</option><option value="formal business writing">Деловой</option><option value="friendly conversational prose">Разговорный</option><option value="precise technical writing">Технический</option></select></label>
    <label><input id="iq-context" type="checkbox" checked> Учитывать заголовок и соседние фрагменты</label>
    <details><summary>Словарь терминов для выбранного языка</summary>
    <textarea id="iq-gloss" rows="4" maxlength="4000" placeholder="Например, для немецкого языка&#10;запись = Beitrag&#10;рубрика = Kategorie"></textarea>
    <p>Одна пара на строку через знак равенства. Настройки сохраняются в этом браузере.</p></details></div>
    </details>
    </fieldset>
    </div>
    </section>
    <section class="iq-desk">
    <div class="iq-bar">
    <div class="iq-name"><small id="iq-meta">Новая очередь</small><h2 id="iq-title">Выберите материалы</h2></div>
    <button id="iq-jump" hidden>Открыть проверку →</button>
    <button id="iq-run" class="iq-primary" data-unavailable="<?php echo (int)(!ilt_post_types()); ?>">Начать</button>
    <button id="iq-pause" disabled hidden>Пауза</button>
    <button id="iq-reset" hidden>Сбросить</button>
    </div>
    <div class="iq-line"><span role="status" id="iq-status">Оставьте вкладку и llamafile открытыми до конца перевода.</span><span id="iq-stats"></span></div>
    <progress id="iq-progress" max="1" value="0" aria-label="Ход перевода"></progress>
    <div id="iq-actions" hidden><button id="iq-repair" hidden>Восстановить фрагменты</button><button class="iq-primary" id="iq-save">Сохранить перевод</button>
    <button id="iq-stage">Дальше всё на проверку</button><button id="iq-skip">Пропустить запись</button></div>
    <div class="iq-head pair"><span>Русский</span><span id="iq-target">Перевод</span></div>
    <div id="iq-live" hidden><div class="pair"><div id="iq-source"></div><div id="iq-output" dir="auto"></div></div></div>
    <div id="iq-fix" hidden>
      <label for="iq-manual">Исправьте перевод вручную или нажмите «Продолжить» для повторного запроса.</label>
      <textarea id="iq-manual" dir="auto" rows="5"></textarea>
      <button id="iq-apply" class="iq-primary">Принять фрагмент и продолжить</button>
    </div>
    <div id="iq-empty">Здесь появятся оригинал и перевод каждого фрагмента.</div>
    <div id="iq-review"></div></section>
    <section class="iq-help">
    <details><summary>Перевести через файл в PowerShell</summary>
    <p>После запуска очереди скачайте задание для текущей записи. Положите файл в отдельную папку, откройте в ней PowerShell и вставьте команды ниже. Выберите полученный result.json для проверки.</p>
    <button class="button" id="iq-export">Скачать job.json</button> <input type="file" id="iq-import" accept=".json">
    <textarea readonly rows="10"><?php echo esc_textarea(file_get_contents(__DIR__.'/powershell.txt')); ?></textarea>
    </details></section></div>
    <div id="iq-box" hidden>
      <div class="iq-top"><h2 class="iq-heading">Проверка переводов</h2><button id="iq-sharedReview">Общие строки</button><button id="iq-refresh">Обновить</button></div>
      <p role="status" id="iq-note"></p>
      <section id="iq-list"><div class="iq-bar">
        <button id="iq-ready">К проверке</button><button id="iq-later">Отложено</button><button id="iq-error">Ошибки</button>
      </div><div id="iq-rows"></div>
      <div class="iq-bar"><button id="iq-prev">Назад</button><span id="iq-page"></span><button id="iq-next">Дальше</button></div></section>
      <section id="iq-card" hidden><div class="iq-bar"><button id="iq-back">← Список</button><h2 class="iq-name" id="iq-caption"></h2></div>
      <p id="iq-warning"></p>
      <div class="iq-bar iq-tools"><button class="iq-primary" id="iq-ok">Одобрить</button><button id="iq-repeat">Повторить</button><button id="iq-defer">Отложить</button></div>
      <div class="pair iq-head"><span>Русский</span><span id="iq-destination"></span></div><div id="iq-pairs"></div></section>
    </div></div>
    <?php
}
