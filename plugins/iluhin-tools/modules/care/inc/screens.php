<?php
/**
 * What the protection tabs show; the search tabs are in screens-seo.php.
 *
 * @package IluhinTools
 */

defined( 'ABSPATH' ) || exit;

/** One setting as a control of the kit. */
function icr_control( $key ) {
	$field = icr_fields()[ $key ];
	$value = icr_get( $key );
	$name  = ICR_OPTION . '[' . $key . ']';
	$hint  = isset( $field['hint'] ) ? $field['hint'] : '';
	if ( 'bool' === $field['type'] ) {
		printf(
			'<div class="icr-row"><label class="itk-switch"><input type="checkbox" name="%s" value="1"%s%s><span class="itk-switch__ui"></span><span><b>%s</b></span></label>%s</div>',
			esc_attr( $name ),
			checked( $value, true, false ),
			$hint ? ' aria-describedby="icr-h-' . esc_attr( $key ) . '"' : '',
			esc_html( $field['title'] ),
			$hint ? '<small class="itk-hint" id="icr-h-' . esc_attr( $key ) . '">' . esc_html( $hint ) . '</small>' : ''
		);
		return;
	}
	$told = $hint ? ' aria-describedby="icr-h-' . esc_attr( $key ) . '"' : '';
	printf( '<p class="itk-field"><label for="icr-%s">%s</label>', esc_attr( $key ), esc_html( $field['title'] ) );
	if ( 'choice' === $field['type'] ) {
		printf( '<select id="icr-%s" name="%s"%s>', esc_attr( $key ), esc_attr( $name ), $told ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
		foreach ( $field['options'] as $option => $label ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $option ), selected( $value, $option, false ), esc_html( $label ) );
		}
		echo '</select>';
	} elseif ( in_array( $field['type'], array( 'ips', 'urls' ), true ) ) {
		printf( '<textarea id="icr-%s" name="%s" rows="3" spellcheck="false"%s>%s</textarea>', esc_attr( $key ), esc_attr( $name ), $told, esc_textarea( $value ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
	} else {
		printf(
			'<input id="icr-%s" name="%s" value="%s" type="%s"%s%s>',
			esc_attr( $key ),
			esc_attr( $name ),
			esc_attr( $value ),
			array( 'int' => 'number', 'email' => 'email', 'slug' => 'text', 'text' => 'text' )[ $field['type'] ], // phpcs:ignore WordPress.Security.EscapeOutput -- fixed words
			'int' === $field['type'] ? sprintf( ' min="%d" max="%d"', $field['min'], $field['max'] ) : ( 'text' === $field['type'] ? sprintf( ' maxlength="%d"', $field['max'] ) : ' autocomplete="off" spellcheck="false"' ), // phpcs:ignore WordPress.Security.EscapeOutput -- numbers
			$told // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
		);
	}
	echo $hint ? '<small class="itk-hint" id="icr-h-' . esc_attr( $key ) . '">' . esc_html( $hint ) . '</small></p>' : '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped here
}

/** The settings of one page: a card per group. $after: extra HTML at the end of a card, by its key. */
function icr_form( $page, array $cards, array $after = array() ) {
	printf( '<form method="post" action="options.php" data-itk-form><input type="hidden" name="%s[_page]" value="%s">', esc_attr( ICR_OPTION ), esc_attr( $page ) );
	settings_fields( 'icr' );
	echo '<div class="itk-cards itk-cards--two">';
	foreach ( $cards as $card => $title ) {
		printf( '<section class="itk-card"><h3>%s</h3>', esc_html( $title ) );
		$plain = array();
		foreach ( icr_fields() as $key => $field ) {
			if ( $page !== $field['page'] || $card !== $field['card'] ) {
				continue;
			}
			if ( 'bool' === $field['type'] ) {
				icr_control( $key );
			} else {
				$plain[] = $key;
			}
		}
		if ( $plain ) {
			echo '<div class="itk-fields">';
			array_map( 'icr_control', $plain );
			echo '</div>';
		}
		echo isset( $after[ $card ] ) ? $after[ $card ] : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- built and escaped by the screens
		echo '</section>';
	}
	echo '</div>';
	iluhin_tools_save_bar();
	echo '</form>';
}

function icr_ago( $time ) {
	return human_time_diff( $time ) . ' назад';
}

/** How much of the recommended set works, with a button for the rest. $fails: switched on, but not working. */
function icr_recommended( $group, $title, $fails, $hint ) {
	$rec  = array_filter( icr_column( icr_switches( $group ), 'rec' ) );
	$on   = count( array_filter( array_keys( $rec ), 'seo' === $group ? 'icr_seo_on' : 'icr_on' ) );
	$done = $on - $fails;
	printf( '<section class="itk-card"><h3>%s</h3><p>Работает %d из %d.</p><div class="itk-progress"><span style="--p:%s"></span></div>', esc_html( $title ), (int) $done, count( $rec ), esc_attr( round( $done / count( $rec ), 2 ) ) );
	if ( 'seo' === $group && '' !== icr_seo_rival() ) {
		printf( '<p class="itk-note">Этим занимается %s, модуль ему не мешает.</p>', esc_html( icr_seo_rival() ) );
	} elseif ( $on < count( $rec ) ) {
		icr_button( 'recommended', 'Включить рекомендуемое', 'itk-btn', '<input type="hidden" name="group" value="' . esc_attr( $group ) . '">' );
		echo '<small class="itk-hint">' . esc_html( $hint ) . '</small>';
	}
	echo '</section>';
}

/** Every switch of a group with its state, each leading to its tab. */
function icr_switch_list( $group, $title ) {
	printf( '<section class="itk-card icr-list"><h3>%s</h3>', esc_html( $title ) );
	foreach ( icr_switches( $group ) as $key => $field ) {
		$on = 'seo' === $group ? icr_seo_on( $key ) : icr_on( $key );
		if ( 'uploads' === $key && $on && 'ok' !== get_option( 'icr_uploads' ) ) {
			$chip = array( 'warn', icr_uploads_fails() ? 'Не работает' : 'Не проверено' );
		} else {
			$chip = $on ? array( 'ok', 'Включено' ) : ( $field['rec'] ? array( 'warn', 'Выключено' ) : array( '', 'По желанию' ) );
		}
		printf(
			'<a class="icr-list__row" href="%s"><span>%s</span><span class="itk-chip%s">%s</span></a>',
			esc_url( icr_url( $field['page'] ) ),
			esc_html( $field['title'] ),
			$chip[0] ? ' itk-chip--' . esc_attr( $chip[0] ) : '',
			esc_html( $chip[1] )
		);
	}
	echo '</section>';
}

function icr_screen_overview() {
	$scan = get_option( ICR_SCAN, array() );
	echo '<div class="itk-cards">';
	icr_recommended( 'care', 'Рекомендуемая защита', icr_uploads_fails() ? 1 : 0, 'Свой адрес входа, HSTS и запрет паролей приложений не входят: их включают осознанно.' );
	icr_recommended( 'seo', 'Рекомендуемое для поиска', 0, 'Прятать метки не входит: это нужно не каждому сайту.' );
	echo '<section class="itk-card"><h3>Проверка на прочность</h3>';
	icr_check_summary( (array) get_option( ICR_CHECK, array() ) );
	printf( '<p class="icr-do"><a class="itk-btn itk-btn--ghost" href="%s">Открыть</a></p></section>', esc_url( icr_url( 'check' ) ) );
	echo '<section class="itk-card"><h3>Файлы сайта</h3>';
	icr_scan_summary( $scan );
	icr_button( 'scan', empty( $scan['time'] ) ? 'Проверить файлы' : 'Проверить ещё раз', 'itk-btn itk-btn--ghost' );
	echo '</section></div><div class="itk-cards itk-cards--two">';
	icr_switch_list( 'care', 'Защита' );
	icr_switch_list( 'seo', 'Поиск' );
	echo '</div>';
}

function icr_screen_login() {
	$ip   = icr_ip();
	$slug = icr_get( 'login_slug' );
	$mine = sprintf( '<p class="itk-hint">Ваш адрес сейчас: <code>%s</code>. Он должен совпадать с тем, что показывают сервисы вроде «мой IP». Если это адрес самого сервера, лимит не включайте: он остановит всех сразу.</p>', esc_html( $ip ? $ip : 'не определён' ) );
	if ( icr_ip_shared() ) {
		$mine .= '<p class="itk-note itk-note--warn">Хостинг не показывает сайту адреса посетителей: вместо них виден адрес самого сервера. Пока так, ограничение попыток не включайте.</p>';
	}
	$door = '';
	if ( '' !== $slug ) {
		$door = sprintf( '<p data-itk-copy-scope>%s <code class="icr-url">%s</code> <button type="button" class="itk-btn itk-btn--ghost icr-btn--small" data-itk-copy=".icr-url">Скопировать</button></p>', icr_on( 'login_hide' ) ? 'Вход открывается здесь:' : 'Вход будет открываться здесь:', esc_html( icr_door_url() ) );
	}
	$door .= '<p class="itk-hint">Сохраните адрес в закладки: другой подсказки не будет. Если забудете, добавьте в wp-config.php строку <code>define( \'ILUHIN_CARE_OFF\', true );</code> и войдите как раньше. Не включайте на сайте, где посетители сами регистрируются.</p>';
	icr_form( 'login', array( 'limit' => 'Перебор паролей', 'address' => 'Адрес входа', 'notify' => 'Пароли, подсказки и письма' ), array( 'limit' => $mine, 'address' => $door ) );
}

function icr_screen_access() {
	icr_form( 'access', array( 'doors' => 'Служебные входы', 'headers' => 'Заголовки ответа' ) );
}

function icr_scan_summary( $scan ) {
	if ( isset( $scan['started'] ) ) {
		printf( '<p class="itk-note%s">%s</p>', $scan['started'] < time() - 10 * MINUTE_IN_SECONDS ? ' itk-note--warn' : '', esc_html( $scan['started'] < time() - 10 * MINUTE_IN_SECONDS ? 'Проверка, начатая ' . icr_ago( $scan['started'] ) . ', не закончилась. Если это повторяется, хостинг обрывает её по времени.' : 'Проверка началась ' . icr_ago( $scan['started'] ) . ' и, возможно, ещё идёт. Обновите страницу через минуту.' ) );
	}
	if ( empty( $scan['time'] ) ) {
		echo '<p>Ещё не проверялись. Первая проверка запомнит плагины и темы такими, какие они сейчас, и сразу покажет подозрительное.</p>';
		return;
	}
	$chip = $scan['alarm'] ? array( 'bad', 'Подозрительных: ' . $scan['alarm'] ) : ( $scan['total'] ? array( 'warn', 'Изменений: ' . $scan['total'] ) : array( 'ok', 'Чужого не найдено' ) );
	printf( '<p><span class="itk-chip itk-chip--%s">%s</span></p>', esc_attr( $chip[0] ), esc_html( $chip[1] ) );
	printf( '<p>Проверено файлов: %s, %s. Заняло %s с.</p>', esc_html( number_format_i18n( $scan['count'] ) ), esc_html( icr_ago( $scan['time'] ) ), esc_html( number_format_i18n( $scan['took'], 1 ) ) );
	if ( ! $scan['core'] ) {
		echo '<p class="itk-note itk-note--warn">Файлы самого WordPress не проверены: wordpress.org не ответил. Попробуйте позже.</p>';
	}
	if ( isset( $scan['saved'] ) && ! $scan['saved'] ) {
		echo '<p class="itk-note itk-note--warn">База данных не приняла список известных файлов, поэтому новые и изменённые файлы не заметны. Покажите это сообщение поддержке хостинга: нужно увеличить max_allowed_packet.</p>';
	}
	if ( $scan['total'] && ! $scan['found'] ) {
		echo '<p class="itk-note">Остальные находки покажет новая проверка.</p>';
	}
}

function icr_screen_files() {
	$scan   = get_option( ICR_SCAN, array() );
	$states = array(
		'ok'       => array( 'ok', 'Проверено: PHP из папки загрузок не запускается.' ),
		'open'     => array( 'bad', 'Правило записано, но сервер его не слушает: PHP запускается. Попросите поддержку хостинга запретить выполнение PHP в wp-content/uploads.' ),
		'broken'   => array( 'bad', 'Сервер не принял правило, и картинки перестали открываться. Правило убрано, всё работает как раньше. Попросите поддержку хостинга запретить выполнение PHP в wp-content/uploads.' ),
		'readonly' => array( 'bad', 'Не удалось записать .htaccess в папку загрузок: нет прав.' ),
		'unknown'  => array( 'warn', 'Правило записано, но проверить его не вышло: сайт не смог открыть сам себя. Откройте любую картинку сайта: если она не открывается, выключите эту защиту.' ),
	);
	echo '<section class="itk-card"><h3>Последняя проверка</h3>';
	icr_scan_summary( $scan );
	icr_button( 'scan', empty( $scan['time'] ) ? 'Проверить файлы' : 'Проверить ещё раз' );
	echo '</section>';
	if ( ! empty( $scan['found'] ) ) {
		icr_findings( $scan );
	}
	$state = get_option( 'icr_uploads' );
	icr_form( 'files', array( 'files' => 'Настройки' ), array(
		'files' => icr_on( 'uploads' ) && isset( $states[ $state ] ) ? sprintf( '<p class="itk-note%s">%s</p>', 'ok' === $states[ $state ][0] ? '' : ' itk-note--warn', esc_html( $states[ $state ][1] ) ) : '',
	) );
	if ( icr_on( 'uploads' ) ) {
		icr_button( 'probe', 'Проверить папку загрузок ещё раз', 'itk-btn itk-btn--ghost' );
	}
}

/** The findings, alarming ones first, each with a box "this one is mine". */
function icr_findings( array $scan ) {
	$kinds = icr_kinds();
	printf( '<form method="post" action="%s" class="itk-sec" data-itk-copy-scope><input type="hidden" name="action" value="icr_accept">', esc_url( admin_url( 'admin-post.php' ) ) );
	wp_nonce_field( 'icr_accept' );
	echo '<h3 class="itk-sec__t">Что найдено</h3><p class="itk-sec__d">Отметьте то, что знаете: оно вернётся в список, только если изменится. Чужое удалите по FTP. Удалить один файл мало, если неизвестно, как он попал на сайт: смените пароли хостинга, FTP и админки.</p><section class="itk-card icr-list">';
	foreach ( $scan['found'] as $row ) {
		$kind = $kinds[ $row['kind'] ];
		$id   = icr_finding_id( $row );
		printf(
			'<label class="icr-list__row icr-find"><input type="checkbox" name="ids[]" value="%s"><span class="icr-find__t"><code>%s</code><small class="itk-hint">%s%s</small></span><span class="itk-chip itk-chip--%s">%s</span></label>',
			esc_attr( $id ),
			esc_html( 0 === strpos( $row['path'], 'user:' ) ? substr( $row['path'], 5 ) : $row['path'] ),
			esc_html( $row['why'] ? 'Файл ' . $row['why'] . '.' : $kind[2] ),
			$row['time'] ? esc_html( ' Изменён ' . wp_date( 'd.m.Y H:i', $row['time'] ) . '.' ) : '',
			$kind[0] ? 'bad' : 'warn',
			esc_html( $kind[1] )
		);
	}
	echo '</section>';
	if ( $scan['total'] > count( $scan['found'] ) ) {
		printf( '<p class="itk-hint">Показаны первые %d из %d.</p>', count( $scan['found'] ), (int) $scan['total'] );
	}
	printf( '<textarea class="screen-reader-text icr-paths" tabindex="-1" aria-hidden="true" readonly>%s</textarea>', esc_textarea( implode( "\n", array_filter( array_column( $scan['found'], 'path' ), function ( $path ) {
		return 0 !== strpos( $path, 'user:' );
	} ) ) ) );
	echo '<div class="icr-acts"><label class="itk-check"><input type="checkbox" data-icr-all> Отметить все</label><button class="itk-btn">Это моё, запомнить</button><button type="button" class="itk-btn itk-btn--ghost" data-itk-copy=".icr-paths">Скопировать пути</button></div></form>';
}

function icr_screen_log() {
	global $wpdb;
	$paused = icr_on( 'login_limit' ) ? icr_paused_list() : array();
	if ( $paused ) {
		echo '<section class="itk-card icr-list"><h3>Сейчас ждут</h3>';
		foreach ( $paused as $ip => $until ) {
			printf( '<div class="icr-list__row"><span><code>%s</code> <small class="itk-hint">до %s</small></span>', esc_html( $ip ), esc_html( wp_date( 'd.m H:i', $until ) ) );
			icr_button( 'unpause', 'Снять паузу', 'itk-btn itk-btn--ghost icr-btn--small', '<input type="hidden" name="ip" value="' . esc_attr( $ip ) . '">' );
			echo '</div>';
		}
		echo '</section>';
	}
	$rows  = $wpdb->get_results( 'SELECT * FROM ' . icr_table() . ' ORDER BY id DESC LIMIT 200' ); // phpcs:ignore WordPress.DB
	$types = array( 'fail' => array( 'bad', 'Не вошёл' ), 'ok' => array( 'ok', 'Вошёл' ), 'admin' => array( 'warn', 'Стал администратором' ), 'reset' => array( 'warn', 'Просил новый пароль' ) );
	if ( ! $rows ) {
		echo '<p class="itk-empty">Пока пусто. Здесь появятся входы и неудачные попытки.</p>';
		return;
	}
	echo '<section class="itk-card icr-scroll"><table class="icr-table"><thead><tr><th scope="col">Когда</th><th scope="col">Что</th><th scope="col">Логин</th><th scope="col">Адрес</th><th scope="col">Подробности</th></tr></thead><tbody>';
	foreach ( $rows as $row ) {
		$type = isset( $types[ $row->type ] ) ? $types[ $row->type ] : array( '', $row->type );
		printf( '<tr><td>%s</td><td><span class="itk-chip itk-chip--%s">%s</span></td><td>%s</td><td><code>%s</code></td><td>%s</td></tr>', esc_html( wp_date( 'd.m.Y H:i', (int) $row->time ) ), esc_attr( $type[0] ), esc_html( $type[1] ), esc_html( $row->user ), esc_html( $row->ip ), esc_html( $row->info ) );
	}
	echo '</tbody></table></section><p class="itk-hint">Показаны последние 200 записей.</p>';
}
