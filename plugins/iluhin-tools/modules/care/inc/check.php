<?php
/**
 * The check "from outside": the module tries on its own site what a burglar tries first and shows what came
 * of it. Every try only reads. A hole is reported with its proof, what could not be tried is told as such.
 * The idea of proof before report comes from the pentester Shannon (KeygraphHQ); its code is not used.
 *
 * @package IluhinTools
 */

defined( 'ABSPATH' ) || exit;

const ICR_CHECK = 'icr_check'; // the last result

/** Releases of PHP that closed CVE-2026-109618 and CVE-2026-109619, from the records PHP Group made in the CVE list. */
const ICR_PHP_FIXED = array( '8.2' => '8.2.35', '8.3' => '8.3.36', '8.4' => '8.4.27', '8.5' => '8.5.12' );

/** Id => title, the trying function, what to do about it, the tab with the switch, "hand": only by the button, "web": judges the PHP that shows the site. */
function icr_checks() {
	return array(
		'php'      => array( 'Версия PHP', 'icr_try_php', 'Выберите свежую версию PHP в панели хостинга. Если хостинг уверяет, что поставил исправление сам, попросите подтвердить это письменно.', '', 'web' => true ),
		'files'    => array( 'Забытые файлы', 'icr_try_files', 'Удалите эти файлы по FTP или перенесите выше папки сайта. Пароли, которые в них были, смените.', '' ),
		'uploads'  => array( 'Запуск PHP из папки загрузок', 'icr_try_uploads', 'Включите «Запретить запуск PHP в папке загрузок».', 'files' ),
		'pass'     => array( 'Пароли администраторов', 'icr_try_pass', 'Смените пароль в профиле. И включите «Не принимать слабые пароли».', 'login' ),
		'register' => array( 'Регистрация', 'icr_try_register', 'В «Настройки → Общие» выберите роль «Подписчик» или выключите регистрацию.', '' ),
		'https'    => array( 'Шифрование', 'icr_try_https', 'Включите в панели хостинга перенаправление с HTTP на HTTPS.', '' ),
		'users'    => array( 'Логины', 'icr_try_users', 'Включите «Не показывать список пользователей».', 'access' ),
		'xmlrpc'   => array( 'XML-RPC', 'icr_try_xmlrpc', 'Включите «Закрыть XML-RPC», если не пользуетесь Jetpack и старыми приложениями.', 'access' ),
		'headers'  => array( 'Заголовки безопасности', 'icr_try_headers', 'Включите заголовки. Если они включены, их теряет кеш или сервер: очистите кеш.', 'access' ),
		'listing'  => array( 'Содержимое папок', 'icr_try_listing', 'Попросите поддержку хостинга выключить показ содержимого папок (Options -Indexes).', '' ),
		'errors'   => array( 'Ошибки на страницах', 'icr_try_errors', 'Поставьте в wp-config.php WP_DEBUG_DISPLAY в false или выключите display_errors в настройках PHP на хостинге.', '', 'web' => true ),
		'code'     => array( 'Код плагинов и тем', 'icr_try_code', 'Это места, которые стоит прочитать, а не доказанные дыры. Обновите плагин, покажите строку его автору или разработчику сайта.', '', 'hand' => true ),
		'doors'    => array( 'Кто принимает запросы от гостей', 'icr_try_doors', 'Формам и корзинам это нужно. Насторожиться стоит, если плагин вам незнаком или давно не нужен.', '', 'hand' => true ),
	);
}

/** One request to this site, as a stranger: no cookies, no following. */
function icr_ask( $url, array $args = array() ) {
	return wp_remote_request( $url, $args + array( 'timeout' => 10, 'redirection' => 0, 'limit_response_size' => 200000, 'sslverify' => apply_filters( 'https_local_ssl_verify', false ) ) );
}

/** A result: bad, warn, ok, info, or skip (could not be tried); the proof; its details, one per line. */
function icr_result( $state, $text, array $list = array() ) {
	// The database refuses the whole result because of one odd byte in a name of a file.
	return array( 'state' => $state, 'text' => $text, 'list' => array_map( 'icr_key', array_slice( array_values( $list ), 0, 100 ) ), 'more' => max( 0, count( $list ) - 100 ) );
}

function icr_silent() {
	return icr_result( 'skip', 'Сайт не смог открыть сам себя или ответил непонятно, поэтому попробовать не вышло.' );
}

/** A plain yes or no. A redirect, a broken or a busy server and a password before the site prove nothing. */
function icr_answered( $answer ) {
	$code = is_wp_error( $answer ) ? 0 : (int) wp_remote_retrieve_response_code( $answer );
	return 200 === $code || ( $code >= 400 && $code < 500 && 429 !== $code && ! wp_remote_retrieve_header( $answer, 'www-authenticate' ) );
}

function icr_try_php() {
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	$api = wp_check_php_version();
	return icr_php_verdict( PHP_VERSION, is_array( $api ) && isset( $api['is_secure'] ) ? (bool) $api['is_secure'] : null );
}

/** $secure: does the branch still get fixes, by wordpress.org; null if it did not answer. */
function icr_php_verdict( $version, $secure ) {
	$branch = implode( '.', array_slice( explode( '.', $version ), 0, 2 ) );
	if ( version_compare( $branch, '8.2', '<' ) ) {
		return icr_result( 'bad', "Работает PHP $version. Эта ветка больше не получает исправлений, а в октябре 2026 в PHP нашли дыру, через которую сервер захватывают без пароля (CVE-2026-109618)." );
	}
	if ( isset( ICR_PHP_FIXED[ $branch ] ) && version_compare( $version, ICR_PHP_FIXED[ $branch ], '<' ) ) {
		return icr_result( 'bad', "Работает PHP $version. В ней дыра, через которую сервер захватывают без пароля, и её уже используют (CVE-2026-109618, CVE-2026-109619). Исправлено в " . ICR_PHP_FIXED[ $branch ] . '.' );
	}
	return false === $secure ? icr_result( 'warn', "Работает PHP $version. Эта ветка больше не получает исправлений." ) : icr_result( 'ok', "Работает PHP $version, известная дыра октября 2026 в ней закрыта." );
}

/** Copies, dumps and keys people leave next to the site: path => is it secret (an archive may be there on purpose). */
function icr_leftovers( $root, $content ) {
	$out  = array();
	$dirs = array_merge( array( '', $content . '/' ), array_map( function ( $dir ) use ( $root ) {
		return substr( $dir, strlen( $root ) ) . '/';
	}, array_filter( array_merge( (array) glob( $root . '*', GLOB_ONLYDIR ), (array) glob( $root . $content . '/*', GLOB_ONLYDIR ) ), function ( $dir ) use ( $root, $content ) {
		return $root . $content !== $dir && ! in_array( basename( $dir ), array( 'wp-admin', 'wp-includes', 'plugins', 'themes', 'mu-plugins', 'languages', 'cache' ), true );
	} ) ) );
	foreach ( $dirs as $dir ) {
		foreach ( (array) @scandir( $root . $dir ) as $name ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors -- a closed folder is not ours to tell about
			$secret  = 1 === preg_match( '~^\.env(?!.*\.(example|sample|dist)$)|^\.htpasswd$|^id_(rsa|ed25519)$|\.(key|ppk|sqlite3?)$|^sftp-config\.json$|\.sql(\.(gz|zip|bz2|xz))?$|\.log$|^error_log$|\.php[\~._-]|\.php\d*\.(bak|old|txt)|^wp-config[^/]*(?<!\.php)$|^wp-config.+\.(bak|old|orig|save|swp|txt)|\.(swp|bak)$~i', (string) $name );
			// Among pictures and in folders of the owner an archive is most likely there to be downloaded.
			$place   = '' === $dir || ( 0 === strpos( $dir, $content . '/' ) && $content . '/uploads/' !== $dir ) || preg_match( '~back|bak|old|dump|copy~i', $dir );
			$archive = $place && preg_match( '~^(?!sitemap).*\.(zip|rar|7z|tar|tgz|gz|bz2|wpress)$~i', (string) $name );
			if ( ( $secret || $archive ) && is_file( $root . $dir . $name ) && filesize( $root . $dir . $name ) ) {
				$out[ $dir . $name ] = $secret;
			}
		}
	}
	foreach ( array( '.git/config', '.svn/wc.db', '.vscode/sftp.json' ) as $path ) {
		if ( is_file( $root . $path ) ) {
			$out[ $path ] = true;
		}
	}
	arsort( $out );
	return $out;
}

/** The proof: the answer begins with the bytes of the file. A page "not found" with code 200 does not. */
function icr_served( $answer, $head ) {
	return ! is_wp_error( $answer ) && '' !== $head && in_array( wp_remote_retrieve_response_code( $answer ), array( 200, 206 ), true ) && 0 === strncmp( wp_remote_retrieve_body( $answer ), $head, strlen( $head ) );
}

function icr_try_files() {
	$root    = wp_normalize_path( ABSPATH );
	$content = icr_from_root( WP_CONTENT_DIR );
	$content = null === $content ? 'wp-content' : $content;
	$all     = icr_leftovers( $root, $content );
	$open    = array();
	$unclear = array_fill_keys( array_keys( array_slice( $all, 40 ) ), true );
	$start   = microtime( true );
	foreach ( array_slice( $all, 0, 40 ) as $path => $secret ) {
		$url    = 0 === strpos( $path, $content . '/' ) ? content_url( substr( $path, strlen( $content ) ) ) : site_url( '/' . $path );
		$answer = microtime( true ) - $start > 20 ? new WP_Error( 'late' ) : icr_ask( str_replace( $path, implode( '/', array_map( 'rawurlencode', explode( '/', $path ) ) ), $url ), array( 'limit_response_size' => 256, 'decompress' => false, 'headers' => array( 'Accept-Encoding' => 'identity', 'Range' => 'bytes=0-255' ) ) );
		if ( icr_served( $answer, (string) @file_get_contents( $root . $path, false, null, 0, 64 ) ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors -- closed to us, then nothing is proven
			$open[ $path ] = $secret;
		} elseif ( ! in_array( is_wp_error( $answer ) ? 0 : wp_remote_retrieve_response_code( $answer ), array( 403, 404, 410 ), true ) ) {
			$unclear[ $path ] = true;
		}
	}
	if ( $open ) {
		return icr_result( array_filter( $open ) ? 'bad' : 'warn', 'Любой может скачать файлов: ' . count( $open ) . '. Проверено: сервер их отдал.', array_keys( $open ) );
	}
	if ( $unclear ) {
		return icr_result( 'skip', 'Рядом с сайтом лежат копии или журналы, и понять, отдаёт ли их сервер, не вышло. Лучше убрать:', array_keys( $unclear ) );
	}
	return $all ? icr_result( 'ok', 'Копии и журналы рядом с сайтом есть, но сервер их не отдаёт. Лучше всё равно убрать.', array_keys( $all ) ) : icr_result( 'ok', 'Копий настроек, дампов базы и журналов рядом с сайтом нет.' );
}

function icr_try_uploads() {
	$state = icr_uploads_probe();
	if ( 'open' === $state ) {
		return icr_result( 'bad', 'Проверочная программа из папки загрузок запустилась. Чужая запустится так же.' );
	}
	return 'ok' === $state ? icr_result( 'ok', 'Проверочная программа из папки загрузок не запустилась.' ) : icr_silent();
}

/** Passwords a guessing program begins with. */
function icr_guesses( array $own, $year ) {
	$out = array( '123456', '12345678', '123456789', '1234567890', '12345', '111111', '000000', 'password', 'password1', 'Password1', 'P@ssw0rd', 'qwerty', 'qwerty123', 'qwertyuiop', '1q2w3e4r', 'admin', 'admin123', 'Admin123', 'admin1234', 'administrator', 'root', 'test', 'demo', 'welcome', 'letmein', 'changeme', 'iloveyou', 'пароль', 'йцукен' );
	foreach ( $own as $word ) {
		foreach ( array( '', '1', '123', '1234', '12345', '!', '@123', $year, $year - 1 ) as $tail ) {
			$out[] = $word . $tail;
		}
	}
	return array_values( array_unique( $out ) );
}

/** Tried against the stored hashes, not through the sign-in form: nobody gets locked and nothing leaves the site. */
function icr_try_pass() {
	$weak  = array();
	$count = 0;
	$start = microtime( true );
	$names = array_keys( icr_admins() );
	foreach ( $names as $name ) {
		$user = get_user_by( 'login', substr( $name, 5 ) );
		if ( ! $user || microtime( true ) - $start > 10 ) {
			continue;
		}
		++$count;
		foreach ( icr_guesses( icr_pass_own( $user->user_login, $user->user_email ), (int) gmdate( 'Y' ) ) as $guess ) {
			if ( wp_check_password( $guess, $user->user_pass ) ) {
				$weak[] = $user->user_login;
				break;
			}
		}
	}
	if ( $weak ) {
		return icr_result( 'bad', 'Пароль администратора угадан с первых попыток. Его надо сменить сегодня.', $weak );
	}
	return $count < count( $names ) ? icr_result( 'skip', "Проверено администраторов: $count из " . count( $names ) . '. На остальных не хватило времени.' ) : icr_result( 'ok', "Самые частые пароли не подошли ни к одному администратору (проверено: $count)." );
}

function icr_try_register() {
	$role = get_role( (string) get_option( 'default_role' ) );
	if ( ! get_option( 'users_can_register' ) ) {
		return icr_result( 'ok', 'Зарегистрироваться на сайте нельзя.' );
	}
	return $role && $role->has_cap( 'edit_posts' ) ? icr_result( 'bad', 'Любой может зарегистрироваться и сразу получить права на записи сайта.' ) : icr_result( 'ok', 'Регистрация открыта, но новые люди ничего не могут менять.' );
}

function icr_try_https() {
	if ( 0 !== strpos( home_url(), 'https://' ) ) {
		return icr_result( 'bad', 'Адрес сайта начинается с http://. Пароли и данные форм идут по сети открыто.' );
	}
	return icr_https_verdict( icr_ask( 'http' . substr( home_url( '/' ), 5 ) ) );
}

function icr_https_verdict( $answer ) {
	if ( is_wp_error( $answer ) ) {
		return icr_silent();
	}
	$code = (int) wp_remote_retrieve_response_code( $answer );
	if ( $code >= 300 && $code < 400 && 0 === stripos( (string) wp_remote_retrieve_header( $answer, 'location' ), 'https://' ) ) {
		return icr_result( 'ok', 'С http:// сайт сам переводит на https://.' );
	}
	return 200 === $code ? icr_result( 'bad', 'Сайт открывается и по http://, без шифрования.' ) : icr_result( 'skip', "По http:// сайт ответил кодом $code, понять по нему нельзя." );
}

/** The names a guest can read, as WordPress prints them in addresses. $archives: answers to ?author=N. */
function icr_names_seen( $rest, array $archives ) {
	$out  = array();
	$list = is_wp_error( $rest ) || 200 !== wp_remote_retrieve_response_code( $rest ) ? null : json_decode( wp_remote_retrieve_body( $rest ), true );
	foreach ( is_array( $list ) ? $list : array() as $row ) {
		if ( is_array( $row ) && isset( $row['slug'] ) && is_string( $row['slug'] ) ) {
			$out[] = $row['slug'];
		}
	}
	foreach ( $archives as $archive ) {
		if ( ! is_wp_error( $archive ) && preg_match( '~/author/([^/?]+)~', (string) wp_remote_retrieve_header( $archive, 'location' ), $m ) ) {
			$out[] = $m[1];
		}
	}
	return array_values( array_unique( $out ) );
}

function icr_try_users() {
	$rest     = icr_ask( add_query_arg( array( 'per_page' => 100, '_fields' => 'slug' ), rest_url( 'wp/v2/users' ) ) );
	$archives = array();
	foreach ( array_slice( array_keys( icr_admins() ), 0, 3 ) as $name ) { // whose login matters most
		$user       = get_user_by( 'login', substr( $name, 5 ) );
		$archives[] = icr_ask( add_query_arg( 'author', $user ? $user->ID : 1, home_url( '/' ) ) );
	}
	$logins = array_filter( icr_names_seen( $rest, $archives ), function ( $slug ) {
		$user = get_user_by( 'slug', $slug );
		return $user && sanitize_title( $user->user_login ) === $slug;
	} );
	if ( $logins ) {
		return icr_result( 'warn', 'Гость узнал логины. Взломщику остаётся подобрать пароль.', $logins );
	}
	$clear = icr_answered( $rest ) && ( 200 !== wp_remote_retrieve_response_code( $rest ) || is_array( json_decode( wp_remote_retrieve_body( $rest ), true ) ) );
	return $clear && count( array_filter( $archives, 'icr_answered' ) ) === count( $archives ) ? icr_result( 'ok', 'Узнать логины через REST API и адреса ?author= не вышло.' ) : icr_silent();
}

function icr_try_xmlrpc() {
	$answer = icr_ask( site_url( 'xmlrpc.php' ), array( 'method' => 'POST', 'headers' => array( 'Content-Type' => 'text/xml' ), 'body' => '<?xml version="1.0"?><methodCall><methodName>system.listMethods</methodName><params></params></methodCall>' ) );
	if ( ! icr_answered( $answer ) ) {
		return icr_silent();
	}
	return false !== strpos( wp_remote_retrieve_body( $answer ), 'wp.getUsersBlogs' ) ? icr_result( 'warn', 'XML-RPC отвечает и даёт проверять пароли.' ) : icr_result( 'ok', 'XML-RPC не принимает команды.' );
}

function icr_try_headers() {
	$answer = icr_ask( home_url( '/' ), array( 'redirection' => 3 ) );
	return is_wp_error( $answer ) || 200 !== wp_remote_retrieve_response_code( $answer ) ? icr_silent() : icr_headers_verdict( $answer );
}

function icr_headers_verdict( $answer ) {
	$policy = implode( ' ', (array) wp_remote_retrieve_header( $answer, 'content-security-policy' ) );
	$miss   = array_keys( array_filter( array(
		'X-Content-Type-Options: браузер угадывает тип файла' => ! wp_remote_retrieve_header( $answer, 'x-content-type-options' ),
		'X-Frame-Options: сайт можно показать внутри чужой страницы и подменить кнопки' => ! wp_remote_retrieve_header( $answer, 'x-frame-options' ) && false === stripos( $policy, 'frame-ancestors' ),
		'Referrer-Policy: полный адрес страницы уходит другим сайтам' => ! wp_remote_retrieve_header( $answer, 'referrer-policy' ),
	) ) );
	return $miss ? icr_result( 'warn', 'В ответе главной страницы нет заголовков:', $miss ) : icr_result( 'ok', 'Главная страница приходит с заголовками защиты.' );
}

function icr_try_listing() {
	$open = array();
	$told = 0;
	foreach ( array( wp_get_upload_dir()['baseurl'] . '/', includes_url() ) as $url ) {
		$answer = icr_ask( $url );
		$told  += icr_answered( $answer ) ? 1 : 0;
		if ( ! is_wp_error( $answer ) && preg_match( '~<title>\s*Index of /~i', wp_remote_retrieve_body( $answer ) ) ) {
			$open[] = $url;
		}
	}
	return $open ? icr_result( 'warn', 'Сервер показывает список файлов в папках:', $open ) : ( 2 === $told ? icr_result( 'ok', 'Список файлов в папках сервер не показывает.' ) : icr_silent() );
}

function icr_try_errors() {
	$shown = in_array( strtolower( (string) ini_get( 'display_errors' ) ), array( '1', 'on', 'yes', 'true', 'stdout' ), true );
	return $shown ? icr_result( 'warn', 'PHP выводит ошибки прямо на страницы: гость видит пути и куски кода.' ) : icr_result( 'ok', 'Ошибки PHP гостям не показываются.' );
}

/** Reads every program of plugins and themes. */
function icr_try_code() {
	$rows  = array();
	$count = 0;
	$big   = 0;
	$cut   = false;
	$start = microtime( true );
	foreach ( array_unique( array( WP_PLUGIN_DIR, WPMU_PLUGIN_DIR, get_theme_root() ) ) as $dir ) {
		$dir = wp_normalize_path( $dir );
		foreach ( is_dir( $dir ) ? icr_walk( $dir . '/', '' ) : array() as $path ) {
			$cut = $cut || microtime( true ) - $start > 25;
			if ( $cut || ! preg_match( '/\.(php|inc|phtml)$/i', $path ) ) {
				continue;
			}
			++$count;
			$code = icr_code( $dir . '/' . $path );
			$code = preg_match( '/\$_(GET|POST|REQUEST|COOKIE)\b/', $code ) ? $code : '';
			if ( strlen( $code ) > 300000 ) { // taking such a file apart needs more memory than many hostings give
				++$big;
				continue;
			}
			foreach ( '' !== $code ? ICR_Trace::look( $code ) : array() as $hit ) {
				$rows[] = icr_key( basename( $dir ) . '/' . $path ) . ':' . $hit[0] . '  ' . $hit[2] . ' → ' . ICR_Trace::PLACES[ $hit[1] ];
			}
		}
	}
	if ( $rows ) {
		return icr_result( 'warn', 'То, что прислал посетитель, попадает в опасное место без подходящей очистки. Мест: ' . count( $rows ) . ', прочитано программ: ' . number_format_i18n( $count ) . ( $cut ? ', на остальные не хватило времени.' : '.' ) . ( $big ? " Слишком больших пропущено: $big." : '' ), $rows );
	}
	if ( $big && ! $cut ) {
		return icr_result( 'skip', 'Прочитано программ: ' . number_format_i18n( $count - $big ) . ", опасных мест в них не видно. Слишком больших пропущено: $big." );
	}
	return $cut ? icr_result( 'skip', 'Прочитано программ: ' . number_format_i18n( $count ) . ', на остальные не хватило времени. В прочитанных опасных мест не видно.' ) : icr_result( 'ok', 'Прочитано программ: ' . number_format_i18n( $count ) . '. Явных опасных мест не видно.' );
}

/** "plugins/name" that a handler belongs to; '' for WordPress itself. */
function icr_owner( $callback ) {
	try {
		if ( is_string( $callback ) && false !== strpos( $callback, '::' ) ) {
			$callback = explode( '::', $callback, 2 );
		}
		$about = is_array( $callback ) ? new ReflectionMethod( $callback[0], $callback[1] ) : ( is_object( $callback ) && ! $callback instanceof Closure ? new ReflectionMethod( $callback, '__invoke' ) : new ReflectionFunction( $callback ) );
		$file  = wp_normalize_path( (string) $about->getFileName() );
	} catch ( Throwable $e ) { // a handler that does not exist, or a magic method
		return 'неизвестно чей';
	}
	return preg_match( '~/((?:mu-)?plugins|themes)/([^/]+)~', $file, $m ) ? $m[1] . '/' . $m[2] : '';
}

/** Requests that change something and that nobody asks a guest's rights for: owner => how many. */
function icr_guest_doors( array $routes, array $hooks ) {
	$out = array();
	foreach ( $routes as $handlers ) {
		foreach ( $handlers as $handler ) {
			$open = empty( $handler['permission_callback'] ) || '__return_true' === $handler['permission_callback'];
			if ( $open && isset( $handler['callback'], $handler['methods'] ) && array_intersect( array_keys( array_filter( (array) $handler['methods'] ) ), array( 'POST', 'PUT', 'PATCH', 'DELETE' ) ) ) {
				$out[] = icr_owner( $handler['callback'] );
			}
		}
	}
	foreach ( $hooks as $name => $hook ) {
		if ( preg_match( '/^(wp_ajax|admin_post)_nopriv_/', (string) $name ) ) {
			foreach ( $hook->callbacks as $level ) {
				foreach ( $level as $item ) {
					$out[] = icr_owner( $item['function'] );
				}
			}
		}
	}
	$out = array_count_values( array_filter( $out ) );
	arsort( $out );
	return $out;
}

function icr_try_doors() {
	$doors = icr_guest_doors( rest_get_server()->get_routes(), $GLOBALS['wp_filter'] );
	$list  = array();
	foreach ( $doors as $owner => $count ) {
		$list[] = "$owner: $count";
	}
	return $doors ? icr_result( 'info', 'Эти плагины и темы принимают запросы от людей без входа. Рядом число таких входов.', $list ) : icr_result( 'ok', 'Ни один плагин не принимает запросов от гостей.' );
}

/** The whole check. $daily: without what only a person can judge; those rows stay from the last time. */
function icr_check_run( $daily = false ) {
	ignore_user_abort( true );
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- closed on some hostings
	}
	wp_raise_memory_limit( 'admin' );
	$last = (array) get_option( ICR_CHECK, array() );
	$rows = array();
	foreach ( icr_checks() as $id => $check ) {
		if ( $daily && 'cli' === PHP_SAPI && ! empty( $check['web'] ) ) { // tasks of the hosting may run another PHP than the site does
			$rows[ $id ] = isset( $last['rows'][ $id ] ) ? $last['rows'][ $id ] : icr_result( 'skip', 'Проверяется только по кнопке: у ежедневной проверки на этом хостинге может быть другая версия PHP.' );
			continue;
		}
		if ( $daily && ! empty( $check['hand'] ) ) {
			if ( isset( $last['rows'][ $id ] ) ) {
				$rows[ $id ] = $last['rows'][ $id ];
			}
			continue;
		}
		$rows[ $id ] = call_user_func( $check[1] );
	}
	$out = array( 'time' => time(), 'rows' => $rows, 'mailed' => isset( $last['mailed'] ) ? $last['mailed'] : array() );
	update_option( ICR_CHECK, $out, false );
	return $out;
}

/** Marks of everything dangerous, "id|" and a hash: one for each file or person, or one for the row. */
function icr_check_marks( array $rows ) {
	$out = array();
	foreach ( $rows as $id => $row ) {
		foreach ( 'bad' === $row['state'] ? ( $row['list'] ? $row['list'] : array( '' ) ) : array() as $item ) {
			$out[] = $id . '|' . md5( $item );
		}
	}
	return $out;
}

add_action( 'icr_daily', function () {
	if ( ! icr_on( 'check' ) ) {
		return;
	}
	icr_check_letter( icr_check_run( true ) );
}, 20 );

/** Tells about each danger once. What the letter failed to say is said tomorrow. */
function icr_check_letter( array $check ) {
	$marks = icr_check_marks( $check['rows'] );
	$fresh = array_diff( $marks, $check['mailed'] );
	// What could not be tried today is not cured: it is not news tomorrow.
	$old   = array_filter( $check['mailed'], function ( $mark ) use ( $check ) {
		$id = strstr( $mark, '|', true );
		return ! isset( $check['rows'][ $id ] ) || 'skip' === $check['rows'][ $id ]['state'];
	} );
	$sent  = true;
	if ( $fresh ) {
		$text = '';
		foreach ( array_unique( array_map( function ( $mark ) {
			return strstr( $mark, '|', true );
		}, $fresh ) ) as $id ) {
			$row   = $check['rows'][ $id ];
			$list  = 'pass' === $id ? array( 'Чей именно, смотрите в админке.' ) : $row['list']; // a letter is read by others too
			$text .= icr_checks()[ $id ][0] . '. ' . $row['text'] . "\n" . implode( "\n", array_slice( $list, 0, 20 ) ) . "\nЧто делать: " . icr_checks()[ $id ][2] . "\n\n";
		}
		$sent = icr_mail( 'Сайт можно взломать', "Ежедневная проверка на прочность нашла опасное:\n\n" . $text . icr_url( 'check' ) );
	}
	if ( $sent ) {
		update_option( ICR_CHECK, array( 'mailed' => array_values( array_unique( array_merge( $marks, $old ) ) ) ) + $check, false );
	}
}
