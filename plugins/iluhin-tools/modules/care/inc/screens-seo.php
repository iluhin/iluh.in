<?php
/**
 * The search tabs: settings, redirects, missing pages, and their buttons.
 *
 * @package IluhinTools
 */

defined( 'ABSPATH' ) || exit;

function icr_screen_seo() {
	if ( '' !== icr_seo_rival() ) {
		printf( '<p class="itk-note itk-note--warn">Заголовками, картой сайта и разметкой занимается %s. Чтобы не было двух разных ответов, эта часть модуля молчит, пока он включён. Редиректы и журнал 404 работают.</p>', esc_html( icr_seo_rival() ) );
	}
	if ( ! get_option( 'blog_public' ) ) {
		printf( '<p class="itk-note itk-note--warn">Сайт закрыт от поисковиков в настройках WordPress. Если он готов, снимите галочку в разделе <a href="%s">«Настройки → Чтение»</a>.</p>', esc_url( admin_url( 'options-reading.php' ) ) );
	}
	$map = '';
	if ( icr_seo_on( 'sitemap' ) && get_option( 'blog_public' ) ) {
		$url = get_sitemap_url( 'index' );
		$map = sprintf( '<p>Адрес карты: <a class="itk-link" href="%1$s" target="_blank" rel="noopener">%1$s</a>. Добавьте его в Яндекс Вебмастер и Google Search Console.</p>', esc_url( $url ) );
		$txt = ABSPATH . 'robots.txt';
		if ( is_file( $txt ) && false === strpos( (string) file_get_contents( $txt ), 'wp-sitemap.xml' ) ) {
			$map .= sprintf( '<p class="itk-note itk-note--warn">На сайте лежит свой файл robots.txt, и новой карты в нём нет. Допишите в него строку <code>Sitemap: %s</code></p>', esc_html( $url ) );
		}
	}
	icr_form( 'seo', array( 'snippet' => 'Заголовки и описания', 'index' => 'Что попадает в поиск', 'schema' => 'Разметка' ), array( 'index' => $map ) );
}

/** A redirect as the owner reads it: letters instead of %D0%.. */
function icr_show_url( $url ) {
	$text = rawurldecode( $url );
	return preg_match( '//u', $text ) ? $text : $url;
}

function icr_screen_redirects() {
	$typed = array( 'from' => '', 'to' => '', 'code' => '301', 'was' => '' );
	foreach ( $typed as $key => $value ) {
		$typed[ $key ] = isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? trim( wp_check_invalid_utf8( wp_unslash( $_GET[ $key ] ) ) ) : $value; // phpcs:ignore WordPress.Security -- only fills the form
	}
	echo '<section class="itk-card"><h3>' . ( '' === $typed['was'] ? 'Новый редирект' : 'Изменить редирект ' . esc_html( $typed['was'] ) ) . '</h3>';
	printf( '<form method="post" action="%s"><input type="hidden" name="action" value="icr_redirect"><input type="hidden" name="was" value="%s">', esc_url( admin_url( 'admin-post.php' ) ), esc_attr( $typed['was'] ) );
	wp_nonce_field( 'icr_redirect' );
	printf( '<div class="itk-fields"><p class="itk-field"><label for="icr-from">Старый адрес</label><input type="text" id="icr-from" name="from" value="%s" placeholder="/old-page/" required spellcheck="false" aria-describedby="icr-h-from"><small class="itk-hint" id="icr-h-from">Звёздочка в конце заменяет остаток адреса: /blog/*</small></p>', esc_attr( $typed['from'] ) );
	printf( '<p class="itk-field"><label for="icr-to">Новый адрес</label><input type="text" id="icr-to" name="to" value="%s" placeholder="/new-page/" required spellcheck="false" aria-describedby="icr-h-to"><small class="itk-hint" id="icr-h-to">На этом сайте или полный адрес другого. Звёздочка подставит тот же остаток: /news/*</small></p>', esc_attr( $typed['to'] ) );
	echo '<p class="itk-field"><label for="icr-code">Вид</label><select id="icr-code" name="code">';
	foreach ( icr_codes() as $code => $label ) {
		printf( '<option value="%d"%s>%s</option>', (int) $code, selected( (string) $code, $typed['code'], false ), esc_html( $label ) );
	}
	printf( '</select></p></div><div class="icr-acts"><button class="itk-btn">%s</button>%s</div></form></section>', '' === $typed['was'] ? 'Добавить' : 'Сохранить', '' === $typed['was'] ? '' : '<a class="itk-link" href="' . esc_url( icr_url( 'redirects' ) ) . '">Отмена</a>' );
	icr_clearfy_import();
	icr_redirect_list( icr_redirects() );
}

function icr_codes() {
	return array( 301 => 'Навсегда (301)', 302 => 'На время (302)', 410 => 'Страница удалена (410)' );
}

function icr_redirect_list( array $rules ) {
	if ( ! $rules ) {
		echo '<p class="itk-empty">Редиректов пока нет. Их удобно добавлять со вкладки «404».</p>';
		return;
	}
	if ( count( $rules ) > 10 ) {
		echo '<label class="itk-find"><span class="dashicons dashicons-search" aria-hidden="true"></span><input type="search" data-itk-filter=".icr-rule" data-itk-empty="icr-none" placeholder="Найти адрес" aria-label="Найти адрес"></label>';
	}
	echo '<section class="itk-card icr-scroll"><table class="icr-table icr-table--wrap"><thead><tr><th scope="col">Старый адрес</th><th scope="col">Новый адрес</th><th scope="col">Вид</th><th scope="col"><span class="screen-reader-text">Действия</span></th></tr></thead><tbody>';
	$codes = icr_codes();
	foreach ( $rules as $from => $rule ) {
		$from = (string) $from;
		printf( '<tr class="icr-rule"><td><code>%s</code></td><td>%s</td><td>%s</td><td><div class="icr-table__acts">', esc_html( $from ), 410 === $rule[1] ? '' : '<code>' . esc_html( icr_show_url( $rule[0] ) ) . '</code>', esc_html( $codes[ $rule[1] ] ) );
		printf( '<a class="itk-btn itk-btn--ghost icr-btn--small" href="%s">Изменить</a>', esc_url( icr_url( 'redirects', array( 'from' => $from, 'to' => $rule[0], 'code' => $rule[1], 'was' => $from ) ) ) );
		icr_button( 'redirect_off', 'Удалить', 'itk-btn itk-btn--ghost icr-btn--small', '<input type="hidden" name="from" value="' . esc_attr( $from ) . '">' );
		echo '</div></td></tr>';
	}
	echo '</tbody></table><p id="icr-none" hidden>Ничего не нашлось.</p></section>';
}

/** Clearfy's list, to be looked through: a stranger could add rules to it, so other sites are not ticked. */
function icr_clearfy_import() {
	$rows = icr_clearfy_rules();
	if ( ! $rows ) {
		return;
	}
	printf( '<form method="post" action="%s" class="itk-sec"><input type="hidden" name="action" value="icr_import"><h3 class="itk-sec__t">Редиректы из Clearfy Pro</h3><p class="itk-sec__d">Проверьте список: в Clearfy посторонний мог добавить свои. Правила на чужие сайты не отмечены.</p><section class="itk-card icr-list">', esc_url( admin_url( 'admin-post.php' ) ) );
	wp_nonce_field( 'icr_import' );
	foreach ( $rows as $row ) {
		printf(
			'<label class="icr-list__row icr-find"><input type="checkbox" name="ids[]" value="%s"%s><span class="icr-find__t"><code>%s</code><small class="itk-hint">→ %s%s</small></span>%s</label>',
			esc_attr( icr_rule_id( $row ) ),
			$row['wrong'] ? ' disabled' : checked( $row['own'], true, false ),
			esc_html( icr_show_url( $row['from'] ) ),
			esc_html( icr_show_url( $row['to'] ) ),
			$row['wrong'] ? '. ' . esc_html( $row['wrong'] ) : '',
			$row['wrong'] ? '<span class="itk-chip">Не перенести</span>' : ( $row['own'] ? '' : '<span class="itk-chip itk-chip--warn">Чужой сайт</span>' )
		);
	}
	echo '</section><div class="icr-acts"><button class="itk-btn">Перенести отмеченные</button></div></form>';
}

function icr_rule_id( array $row ) {
	return md5( $row['from'] . "\n" . $row['to'] );
}

function icr_screen_lost() {
	global $wpdb;
	$rows = $wpdb->get_results( 'SELECT * FROM ' . icr_lost_name() . ' ORDER BY hits DESC, time DESC LIMIT 200' ); // phpcs:ignore WordPress.DB
	if ( ! $rows ) {
		printf( '<p class="itk-empty">%s</p>', icr_on( 'log404' ) ? 'Пока пусто: все находят то, что ищут.' : 'Журнал выключен.' );
	} else {
		echo '<section class="itk-card icr-scroll"><table class="icr-table icr-table--wrap"><thead><tr><th scope="col">Адрес</th><th scope="col">Раз</th><th scope="col">Последний</th><th scope="col">Откуда пришли</th><th scope="col"><span class="screen-reader-text">Действия</span></th></tr></thead><tbody>';
		$rules = icr_redirects();
		foreach ( $rows as $row ) {
			$done = (bool) icr_redirect_find( $rules, $row->url );
			printf( '<tr><td><code>%s</code></td><td>%s</td><td>%s</td><td>%s</td><td><div class="icr-table__acts">', esc_html( $row->url ), esc_html( number_format_i18n( $row->hits ) ), esc_html( wp_date( 'd.m.Y H:i', (int) $row->time ) ), $row->ref ? '<code>' . esc_html( icr_show_url( $row->ref ) ) . '</code>' : '' );
			if ( $done ) {
				echo '<span class="itk-chip itk-chip--ok">Перенаправлен</span>';
			} else {
				printf( '<a class="itk-btn itk-btn--ghost icr-btn--small" href="%s">Перенаправить</a>', esc_url( icr_url( 'redirects', array( 'from' => $row->url ) ) ) );
			}
			icr_button( 'lost_off', 'Убрать', 'itk-btn itk-btn--ghost icr-btn--small', '<input type="hidden" name="hash" value="' . esc_attr( $row->hash ) . '">' );
			echo '</div></td></tr>';
		}
		echo '</tbody></table></section><div class="icr-acts">';
		icr_button( 'lost_clear', 'Очистить список', 'itk-btn itk-btn--ghost', '<input type="hidden" data-icr-sure="Очистить список? Вернуть его нельзя.">' );
		echo '<small class="itk-hint">Показаны до 200 самых частых. Записи старше 90 дней удаляются сами.</small></div>';
	}
	icr_form( 'lost', array( 'lost' => 'Настройки' ) );
}

// ---------- buttons ----------

/** One line of the posted form, letters of addresses kept as typed. The right and the nonce are checked in icr_action(). */
function icr_posted( $key ) {
	return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? trim( wp_check_invalid_utf8( wp_unslash( $_POST[ $key ] ) ) ) : ''; // phpcs:ignore WordPress.Security -- checked where it is used
}

icr_action( 'redirect', function () {
	$was   = icr_posted( 'was' );
	$typed = array( 'from' => icr_posted( 'from' ), 'to' => icr_posted( 'to' ), 'code' => icr_posted( 'code' ), 'was' => $was );
	$rules = icr_redirect_add( array_diff_key( icr_redirects(), array( $was => 1 ) ), $typed['from'], $typed['to'], $typed['code'], icr_home() );
	if ( is_string( $rules ) ) {
		return array( 'redirects', 'Не сохранено. ' . $rules, $typed );
	}
	update_option( ICR_REDIRECTS, $rules );
	return array( 'redirects', '' === $was ? 'Редирект добавлен.' : 'Редирект изменён.' );
} );

icr_action( 'redirect_off', function () {
	update_option( ICR_REDIRECTS, array_diff_key( icr_redirects(), array( icr_posted( 'from' ) => 1 ) ) );
	return array( 'redirects', 'Редирект удалён.' );
} );

icr_action( 'import', function () {
	$ids   = isset( $_POST['ids'] ) && is_array( $_POST['ids'] ) ? $_POST['ids'] : array(); // phpcs:ignore WordPress.Security -- only compared
	$rules = icr_redirects();
	$count = 0;
	foreach ( icr_clearfy_rules() as $row ) {
		$next = in_array( icr_rule_id( $row ), $ids, true ) ? icr_redirect_add( $rules, $row['from'], $row['to'], 301, icr_home() ) : '';
		if ( is_array( $next ) ) {
			$rules = $next;
			$count++;
		}
	}
	update_option( ICR_REDIRECTS, $rules );
	return array( 'redirects', "Перенесено: $count." );
} );

icr_action( 'lost_off', function () {
	global $wpdb;
	$wpdb->delete( icr_lost_name(), array( 'hash' => icr_posted( 'hash' ) ) );
	return array( 'lost', 'Адрес убран. Если его откроют снова, он вернётся.' );
} );

icr_action( 'lost_clear', function () {
	global $wpdb;
	$wpdb->query( 'DELETE FROM ' . icr_lost_name() ); // phpcs:ignore WordPress.DB
	return array( 'lost', 'Список очищен.' );
} );
