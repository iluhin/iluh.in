<?php
defined( 'ABSPATH' ) || exit;

add_action( 'admin_enqueue_scripts', function () {
	if ( function_exists( 'iluq_page' ) || 'ilt' !== ( $_GET['page'] ?? '' ) || in_array( $_GET['tab'] ?? '', array( 'settings', 'texts', 'posts', 'guide' ), true ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	wp_enqueue_style( 'ilt-local', ILT_URI . '/local/workspace.css', array( 'ilt-admin' ), ILT_VERSION );
	wp_enqueue_script( 'iluq', ILT_URI . '/local/local.js', array(), ILT_VERSION, true );
	wp_localize_script( 'iluq', 'iluq', array(
		'engine' => ilt_opt( 'engine' ),
		'profile' => ilt_opt( 'profile' ),
		'trust' => 'trust' === ilt_opt( 'publish' ),
		'quick' => isset( $_POST['ilt_quick'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ilt_quick'] ) ), 'ilt_quick_' . absint( $_GET['material'] ?? 0 ) . '_' . sanitize_key( $_GET['target'] ?? '' ) ) ? 'yes' : '',
		'nonce' => wp_create_nonce( 'iluq' ),
		'kaggle' => ilt_kg_view(),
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
      <a href="<?php echo esc_url(ilt_admin_url('settings')); ?>">Языки сайта</a>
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
        <div class="iq-bar"><span>Пакетом на Kaggle</span><button id="iq-siteExport">Скачать задание</button> <label>Загрузить результат <input type="file" id="iq-siteImport" accept=".json"></label></div>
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
    <?php if(!ilt_post_types()): ?>
    <p class="itk-note itk-note--warn">Выберите разделы сайта в <a href="<?php echo esc_url(ilt_admin_url('settings')); ?>">настройках</a>.</p>
    <?php endif; ?>
    <section class="iq-step"><h2><b>1</b>Модель перевода</h2>
    <fieldset class="iq-lock"><div class="iq-modes">
      <label><input type="radio" name="iq-engine" id="iq-engineLocal" checked><span><strong>Локальная модель</strong>Работает на вашем компьютере через llamafile. Вкладка должна быть открыта до конца.</span></label>
      <label><input type="radio" name="iq-engine" id="iq-engineKaggle"><span><strong>Kaggle</strong>Работает на видеокартах Google. После подготовки вкладку можно закрыть. Тексты отправляются в ваш аккаунт.</span></label>
    </div></fieldset>
    <div class="iq-bar iq-connect">
      <fieldset class="iq-lock"><label>Версия <select id="iq-model"><?php foreach(ilt_profiles() as $id=>$name)printf('<option value="%s">%s</option>',esc_attr($id),esc_html($name)); ?></select></label></fieldset>
      <div class="iq-bar" id="iq-localPanel">
        <span id="iq-health" role="status">Связь не проверена</span>
        <button type="button" id="iq-test">Проверить связь</button>
        <a class="itk-link" href="<?php echo esc_url(ilt_admin_url('guide')); ?>">Как запустить модель →</a>
      </div>
      <div class="iq-bar" id="iq-kgAccount" hidden>
        <span id="iq-kgUser"></span>
        <button type="button" id="iq-kgCheck">Проверить связь</button><button type="button" id="iq-kgForget">Удалить ключ</button>
      </div>
    </div>
    <p id="iq-test-result" role="status" hidden></p>
    <div id="iq-kgForm" hidden>
      <p>Один раз подключите аккаунт. Откройте <a href="https://www.kaggle.com/settings/api" target="_blank" rel="noopener noreferrer">настройки API на Kaggle</a>, создайте ключ и вставьте его сюда. Ключ даёт доступ к вашему аккаунту Kaggle. Он хранится в базе сайта и больше не показывается. Телефон в аккаунте должен быть подтверждён.</p>
      <div class="iq-bar"><label>Ключ <input type="password" id="iq-kgToken" autocomplete="off" spellcheck="false" placeholder="KGAT_…"></label>
      <button type="button" class="iq-primary" id="iq-kgConnect">Подключить</button></div>
    </div>
    <p id="iq-kgNote" role="status" hidden></p>
    </section>

    <section class="iq-step"><h2><b>2</b>Что перевести</h2>
    <fieldset class="iq-lock">
    <?php ilt_scope_cards(); ?>
    <div class="iq-controls">
    <label>Сколько материалов <input id="iq-count" type="number" min="0" value="0"><button type="button" id="iq-all">Без лимита</button><small>0 означает все материалы.</small></label>
    <label>Начать с ID <input type="number" id="iq-start" min="1" value="1"><small>Материалы с меньшим номером будут пропущены.</small></label>
    </div>
    <div hidden><select id="iq-type"><option value="__all" selected>Весь сайт</option>
    <?php foreach(ilt_post_types() as $type) if(post_type_exists($type))
        printf('<option value="%s">%s</option>',esc_attr($type),esc_html(get_post_type_object($type)->labels->name)); ?>
    </select>
    <?php foreach(['title','content','excerpt','tags','cats','bundle'] as $key)
        echo '<input type="checkbox" checked name="iq-fields" value="'.$key.'">'; ?></div>
    </fieldset></section>

    <section class="iq-step"><h2><b>3</b>План перевода</h2>
    <fieldset class="iq-lock">
    <h3>На какие языки</h3>
    <div class="ilt-langs">
    <?php foreach(ilt_targets()+ilt_language_catalog() as $code=>$name)
        printf('<label class="ilt-lang"><input type="checkbox" name="iq-langs" value="%s" data-active="%d">%s<span>%s</span></label>',esc_attr($code),(int)isset(ilt_targets()[$code]),ilt_flag($code),esc_html($name)); ?>
    </div>
    <select id="iq-lang" hidden>
    <?php foreach(ilt_targets()+ilt_language_catalog() as $code=>$name)
        printf('<option value="%s" data-active="%d">%s</option>',esc_attr($code),(int)isset(ilt_targets()[$code]),esc_html($name)); ?>
    </select>
    <h3>После перевода</h3>
    <div class="iq-modes">
      <label><input type="radio" name="iq-mode" id="iq-auto"><span><strong>Полное доверие</strong>Сразу публиковать. На проверку попадут только спорные переводы.</span></label>
      <label><input type="radio" name="iq-mode" id="iq-night" checked><span><strong>Проверка</strong>Сохранить черновики. Публиковать после вашего одобрения.</span></label>
      <label hidden><input type="radio" name="iq-mode" id="iq-manualmode"><span><strong>По одному</strong>Подтверждать каждый материал.</span></label>
    </div>
    <p id="iq-redoline"><label><input id="iq-redo" type="checkbox"> Перевести заново то, что уже переведено. Ручные правки останутся.</label></p>
    <h3>Как переводить</h3>
    <div class="iq-cols">
      <div><label for="iq-gloss">Словарь терминов</label>
      <textarea id="iq-gloss" rows="5" maxlength="8000" placeholder="Илюхин&#10;en: кейс = case study&#10;de: кейс = Fallstudie"><?php echo esc_textarea(ilt_opt('glossary')); ?></textarea>
      <small>По одному термину на строку. Код языка в начале ограничивает строку этим языком. Слово без перевода останется как есть.</small></div>
      <div><label for="iq-wishes">Пожелания к стилю</label>
      <textarea id="iq-wishes" rows="5" maxlength="2000" placeholder="Обращаться на you, без канцелярита."><?php echo esc_textarea(ilt_opt('style')); ?></textarea>
      <div class="iq-bar"><label>Стиль <select id="iq-style"><option value="">По умолчанию</option><option value="natural editorial prose">Редакционный</option><option value="formal business writing">Деловой</option><option value="friendly conversational prose">Разговорный</option><option value="precise technical writing">Технический</option></select></label>
      <label><input id="iq-context" type="checkbox" checked> Учитывать заголовок и соседние фрагменты</label></div></div>
    </div>
    </fieldset></section>
    <section class="iq-desk">
    <p id="iq-summary" aria-live="polite"></p>
    <div id="iq-localRun">
    <div class="iq-bar">
    <div class="iq-name"><small id="iq-meta"></small><h2 id="iq-title">Запуск</h2></div>
    <button id="iq-jump" hidden>Открыть проверку →</button>
    <button id="iq-run" class="iq-primary" data-unavailable="<?php echo (int)(!ilt_post_types()); ?>">Начать</button>
    <button id="iq-pause" disabled hidden>Пауза</button>
    <button id="iq-reset" hidden>Сбросить</button>
    </div>
    <div class="iq-line"><span role="status" id="iq-status">Оставьте вкладку и модель открытыми до конца перевода.</span><span id="iq-stats"></span></div>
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
    <div id="iq-review"></div></div>
    <div id="iq-kaggle" hidden>
    <div class="iq-bar">
      <div class="iq-name"><h2>Запуск</h2></div>
      <button class="iq-primary" id="iq-kgRun">Перевести</button>
      <button id="iq-kgRetry" hidden>Продолжить</button>
      <button id="iq-kgStop" hidden>Остановить</button>
    </div>
    <p id="iq-kgStatus" role="status"></p>
    <p id="iq-kgTime" hidden></p>
    <progress id="iq-kgProgress" max="1" value="0" hidden aria-label="Ход перевода на Kaggle"></progress>
    <p id="iq-kgLink" hidden><a target="_blank" rel="noopener noreferrer">Открыть запуск на Kaggle</a></p>
    </div></section>
    <section class="iq-step" id="iq-filesBox"<?php echo isset($_GET['files'])?'':' hidden'; ?>>
    <h2>Через файл в PowerShell</h2>
    <p>После запуска очереди скачайте задание для текущей записи. Положите файл в отдельную папку, откройте в ней PowerShell и вставьте команды ниже. Выберите полученный result.json для проверки.</p>
    <button class="button" id="iq-export">Скачать job.json</button> <input type="file" id="iq-import" accept=".json">
    <textarea readonly rows="10"><?php echo esc_textarea(file_get_contents(__DIR__.'/powershell.txt')); ?></textarea>
    <h2>Kaggle вручную, через файлы</h2>
    <ol>
    <li>Выберите материалы, язык и способ сохранения выше. Нажмите «Скачать задание». Материалы с готовым переводом или черновиком не попадут в файл.</li>
    <li>Скачайте <a href="<?php echo esc_url(ILT_URI.'/local/iluhin-translate-kaggle.ipynb'); ?>" download>ноутбук</a> и импортируйте его в Kaggle. Добавьте скачанный файл kaggle-job как приватный датасет, в один датасет можно положить несколько заданий. Включите GPU T4 x2 и интернет.</li>
    <li>Запустите Save Version → Save &amp; Run All. Скачайте файлы kaggle-result из раздела Output и выберите их здесь по одному.</li>
    </ol>
    <p>Файлы содержат тексты материалов. Общие строки шаблонов и меню выгружаются отдельно. Откройте «Проверка» → «Общие строки».</p>
    <button class="button" id="iq-batchExport">Скачать задание</button> <label>Загрузить результат <input type="file" id="iq-batchImport" accept=".json"></label>
    </section></div>
    <div id="iq-box" hidden>
      <div class="iq-top"><h2 class="iq-heading">Проверка переводов</h2><button id="iq-sharedReview">Общие строки</button><button id="iq-refresh">Обновить</button></div>
      <p role="status" id="iq-note"></p>
      <section id="iq-list"><div class="iq-bar">
        <button id="iq-ready">К проверке</button><button id="iq-later">Отложено</button><button id="iq-error">Ошибки</button>
      </div><div id="iq-rows"></div>
      <div class="iq-bar"><button id="iq-prev">Назад</button><span id="iq-page"></span><button id="iq-next">Дальше</button></div></section>
      <section id="iq-card" hidden><div class="iq-bar"><button id="iq-back">← Список</button><h2 class="iq-name" id="iq-caption"></h2></div>
      <p id="iq-warning"></p>
      <div class="iq-bar iq-tools"><button class="iq-primary" id="iq-ok">Одобрить</button><button id="iq-repeat">Повторить локально</button><button id="iq-repeatKg">Повторить на Kaggle</button><button id="iq-defer">Отложить</button></div>
      <div class="pair iq-head"><span>Русский</span><span id="iq-destination"></span></div><div id="iq-pairs"></div></section>
    </div></div>
    <?php
}
