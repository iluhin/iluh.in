<?php
defined( 'ABSPATH' ) || exit;

function ilt_scope_cards() {
	global $wpdb;
	$types = array_filter( ilt_post_types(), 'post_type_exists' );
	$counts = array( '__all' => 0 );
	if ( $types ) {
		$slots = implode( ',', array_fill( 0, count( $types ), '%s' ) );
		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT post_type, COUNT(*) AS total FROM $wpdb->posts WHERE post_status='publish' AND post_password='' AND post_type IN ($slots) GROUP BY post_type",
			array_values( $types )
		) );
		foreach ( $rows as $row ) {
			$counts[ $row->post_type ] = (int) $row->total;
			$counts['__all'] += (int) $row->total;
		}
	}
	$cards = array(
		'__all' => array( 'Весь сайт', 'Выбранные разделы и интерфейс', '#fff1cd', '#f4ab1e',
			'<rect x="36" y="12" width="116" height="76" rx="8" fill="white"/><path d="M37 27H151" stroke="#eee"/><circle cx="46" cy="20" r="2"/><circle cx="53" cy="20" r="2"/><circle cx="60" cy="20" r="2"/><rect x="46" y="36" width="64" height="10" rx="3" fill="#232428"/><path d="M46 56H95 M46 64H84" stroke="#dbdce1" stroke-width="4"/><rect x="46" y="72" width="31" height="8" rx="4"/><rect x="106" y="32" width="42" height="40" rx="9" fill="#202124"/><rect x="134" y="51" width="41" height="40" rx="9"/><text x="118" y="59" fill="white">Я</text><text x="146" y="79" fill="#222">A</text>' ),
		'page' => array( 'Страницы', 'Текст, тарифы и подписи', '#eeeaff', '#9781e5',
			'<g transform="rotate(-10 100 50)"><rect x="56" y="12" width="74" height="78" rx="6" opacity=".55"/></g><rect x="69" y="8" width="74" height="84" rx="6" fill="white"/><rect x="78" y="17" width="56" height="33" rx="4" opacity=".35"/><circle cx="119" cy="27" r="6" fill="white"/><path d="M78 49L96 29L112 44L119 38L134 50Z"/><rect x="78" y="57" width="39" height="6" rx="2" fill="#232428"/><path d="M78 71H133M78 79H118" stroke="#dadbe1" stroke-width="4"/>' ),
		'post' => array( 'Записи', 'Текст, рубрики, метки и поля', '#ddf4ec', '#48ad90',
			'<rect x="44" y="14" width="112" height="73" rx="7" fill="white"/><circle cx="60" cy="29" r="7"/><path d="M73 29H112" stroke="#222" stroke-width="5"/><path d="M54 46H121M54 56H111M54 66H98" stroke="#d7e3de" stroke-width="5"/><g transform="rotate(39 138 48)"><rect x="131" y="10" width="15" height="62" rx="3"/><path d="M131 72H146L138 86Z M131 17H146V24H131Z" fill="#222"/></g>' ),
		'portfolio' => array( 'Работы', 'Метабоксы, категории и галерея', '#ffe6df', '#f18266',
			'<rect x="39" y="10" width="122" height="80" rx="8" fill="white"/><rect x="46" y="17" width="54" height="66" rx="4"/><circle cx="81" cy="37" r="11" fill="#ffdb9c"/><path d="M46 73L65 47L88 83H46Z" fill="#303036"/><rect x="106" y="17" width="48" height="30" rx="4" fill="#303036"/><path d="M115 39L126 26L137 38L145 29" stroke="#ffdb9c" stroke-width="4" fill="none"/><rect x="106" y="53" width="48" height="30" rx="4" opacity=".4"/><circle cx="130" cy="68" r="10"/>' ),
	);
	echo '<div class="iq-scopes" role="group" aria-label="Что перевести">';
	foreach ( array_unique( array_merge( array( '__all' ), array_intersect( array_keys( $cards ), $types ), $types ) ) as $type ) {
		list( $name, $hint, $bg, $color, $art ) = $cards[ $type ] ?? array_merge( array( get_post_type_object( $type )->labels->name, 'Текст и поля материала' ), array_slice( $cards['page'], 2 ) );
		printf( '<button type="button" data-scope="%s" aria-pressed="%s"><span class="iq-art" style="background:%s"><svg aria-hidden="true" viewBox="0 0 200 100" fill="%s">%s</svg></span><strong>%s <small title="Опубликовано без пароля">%s</small></strong><span>%s</span></button>',
			esc_attr( $type ), '__all' === $type ? 'true' : 'false', $bg, $color, $art, esc_html( $name ), esc_html( number_format_i18n( $counts[ $type ] ?? 0 ) ), esc_html( $hint ) );
	}
	echo '</div>';
}

function ilt_tab_guide() {
	?>
	<div class="ilt-guide">
	<section class="ilt-card">
	<h2>Первый перевод</h2>
	<p>Браузер берёт русский текст из WordPress, отправляет фрагменты модели на вашем компьютере и сохраняет результат на сайте. Ключи API не нужны. Для работы нужна связь с WordPress.</p>
	<ol>
	<li><h3>Подготовьте модель</h3>
	Скачайте <a href="https://github.com/Mozilla-Ocho/llamafile/releases" target="_blank" rel="noopener noreferrer">llamafile</a> для вашей системы и совместимую модель в формате GGUF. Для начала подойдёт Hy-MT2 1.8B. Положите оба файла в одну папку и откройте в ней терминал.</li>
	<li><h3>Запустите локальный сервер</h3>
	Замените model.gguf именем файла модели. В Windows назовите программу llamafile.exe и выполните в PowerShell
	<pre>.\llamafile.exe -m "model.gguf" --host 127.0.0.1 --port 8080</pre>
	В macOS или Linux дайте программе право на запуск и выполните
	<pre>chmod +x ./llamafile
./llamafile -m "model.gguf" --host 127.0.0.1 --port 8080</pre>
	Если ваша версия требует флаг <code>--server</code>, добавьте его по инструкции к выпуску. Дождитесь загрузки и оставьте терминал открытым.</li>
	<li><h3>Проверьте подключение</h3>
	Откройте <a href="<?php echo esc_url( ilt_admin_url( 'plan' ) ); ?>">«Перевод»</a>. На шаге 1 выберите «Локальная модель», версию запущенной модели и нажмите «Проверить связь».</li>
	<li><h3>Переведите одну запись</h3>
	Выберите «Записи», укажите 1 в поле количества, отметьте язык и выберите «Проверка». Нажмите «Перевести и проверить». Оставьте вкладку открытой и отключите спящий режим до завершения.</li>
	<li><h3>Сравните и опубликуйте</h3>
	Откройте <a href="<?php echo esc_url( ilt_admin_url( 'review' ) ); ?>">«Проверку»</a>, выберите материал, поправьте перевод рядом с оригиналом и подтвердите публикацию. В режиме «Полное доверие» удачные переводы публикуются сразу. Проверяйте отложенные материалы и ошибки отдельно.</li>
	</ol></section>
	<section class="ilt-card"><h2>Частые вопросы</h2>
	<details open><summary>Модель не отвечает</summary><p>Проверьте, что llamafile работает на компьютере с браузером. Сервер должен принимать запросы на <code>127.0.0.1:8080/v1/chat/completions</code>. Разрешите вашему сайту доступ к локальной сети в браузере. При ошибке CORS проверьте разрешения сервера для адреса сайта. Не открывайте порт в интернет.</p></details>
	<details><summary>Как продолжить после паузы?</summary><p>Вернитесь в том же браузере под тем же пользователем. Запустите ту же модель и нажмите «Продолжить». Очередь хранится в браузере, отправленные черновики — в WordPress. Для старой очереди внешнего сервиса нажмите «Сбросить» и создайте локальную.</p></details>
	<details><summary>Как обновить один перевод?</summary><p>В списке записей, страниц или работ нажмите код нужного языка в колонке переводов. После изменения оригинала метка теряет активный цвет. В разделе «Страницы и записи» можно найти материал по названию и языку.</p></details>
	<details><summary>Что означает число на карточке?</summary><p>Это количество опубликованных материалов без пароля, включая уже переведённые. Ноль в поле количества снимает лимит. «Весь сайт» включает разделы из плана и общие строки сверх лимита. Кнопки, меню и подписи можно поправить в «Текстах сайта».</p></details>
	<details><summary>Как подготовить скрытый язык?</summary><p>Отметьте язык на шаге 3 и выберите «Проверка». Посетители его не увидят. При «Полном доверии» выбранный язык сразу появится на сайте. Скрыть или показать язык можно в разделе «Языки сайта».</p></details>
	<details><summary>Можно ли перевести через файл?</summary><p>Да. Откройте <a href="<?php echo esc_url( ilt_admin_url( 'plan', array( 'files' => 1 ) ) ); ?>">«Перевод» с файлами</a>. Внизу экрана появятся задания для PowerShell и Kaggle.</p></details>
	<details><summary>Как повторить перевод другой системой?</summary><p>Откройте черновик в «Проверке» и нажмите «Повторить локально» или «Повторить на Kaggle». Если выбранная система недоступна, модуль попробует вторую. Прежний черновик остаётся, пока новый перевод не готов.</p></details>
<details><summary>Как перевести много записей на GPU Kaggle?</summary><p>На шаге 1 выберите Kaggle и один раз подключите аккаунт. Затем отметьте материалы, языки и нажмите кнопку внизу. Держите вкладку открытой, пока готовятся тексты. Дальше сайт сам дождётся результата и сохранит его.</p></details>
	</section></div>
	<?php
}
