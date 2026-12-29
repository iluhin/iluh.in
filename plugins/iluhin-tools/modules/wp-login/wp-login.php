<?php
/**
 * ILUHIN TOOLS module "WP Login". The look of the login page, a second factor, sign-in by QR and passkeys.
 * WordPress still owns the forms of the password, the credentials and the notices.
 *
 * Version: 3.6
 */
defined( 'ABSPATH' ) || exit;

const ILUHIN_LOGIN_OPTION = 'iluhin_login';

function iluhin_login_defaults() {
	return array(
		'scheme'   => 'site',
		'picker'   => true,
		'accent'   => '#ff5b36',
		'brand'    => '',
		'copy'     => '',
		'title_ru' => '',
		'text_ru'  => '',
		'title_en' => '',
		'text_en'  => '',
		'print'    => true,
		'motion'   => true,
		'steps'    => true,
		'langs'    => true,
		'qr'       => true,
		'passkey'  => false,
		'passkey2' => false,
	);
}

function iluhin_login_settings() {
	$saved = get_option( ILUHIN_LOGIN_OPTION, array() );
	return array_merge( iluhin_login_defaults(), is_array( $saved ) ? array_intersect_key( $saved, iluhin_login_defaults() ) : array() );
}

// The plugin core shows the link and the tab of a module that names its screen here.
add_filter( 'iluhin_tools_modules', function ( $modules ) {
	$modules['wp-login'] += array( 'page' => 'ilw', 'nav' => 'Вход' );
	return $modules;
} );

require __DIR__ . '/totp.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/qr-login.php';
require __DIR__ . '/passkey.php';

if ( is_admin() ) {
	require __DIR__ . '/settings.php';
}

add_action( 'login_enqueue_scripts', 'iluhin_login_assets' );

function iluhin_login_assets() {
	global $action, $interim_login;
	if ( ! in_array( $action, array( 'login', 'register', 'lostpassword', 'retrievepassword', 'rp', 'resetpass', 'checkemail', 'ilw_2fa', 'ilw_qr', 'ilw_approve' ), true ) ) {
		return;
	}
	$version = iluhin_tools_module_version( __FILE__ ); // the module is updated apart from the plugin
	wp_enqueue_style( 'iluhin-login', plugins_url( 'login.css', __FILE__ ), array( 'login' ), $version );
	$settings = iluhin_login_settings();
	if ( iluhin_login_defaults()['accent'] !== $settings['accent'] ) {
		wp_add_inline_style( 'iluhin-login', 'body.login.ilw{--accent:' . sanitize_hex_color( $settings['accent'] ) . '}' );
	}
	wp_enqueue_script( 'iluhin-login', plugins_url( 'login.js', __FILE__ ), array(), $version, true );
	if ( 'login' === $action || 'ilw_2fa' === $action ) {
		wp_enqueue_script( 'iluhin-login-passkey', plugins_url( 'passkey.js', __FILE__ ), array( 'iluhin-login' ), $version, true );
	}
	if ( 'ilw_qr' === $action ) {
		wp_enqueue_script( 'iluhin-login-qrcode', plugins_url( 'qrcode.js', __FILE__ ), array(), $version, true );
		wp_enqueue_script( 'iluhin-login-auth', plugins_url( 'auth.js', __FILE__ ), array( 'iluhin-login-qrcode' ), $version, true );
	}
	add_filter( 'login_body_class', function ( $classes ) use ( $settings, $interim_login ) {
		$classes[] = $settings['motion'] ? 'ilw' : 'ilw ilw-still';
		if ( $interim_login ) {
			$classes[] = 'ilw-interim'; // the small "session expired" window of the admin
		}
		return $classes;
	} );
	add_filter( 'login_message', 'iluhin_login_intro', 20 );
	add_action( 'login_footer', 'iluhin_login_copy', 5 );
	add_filter( 'login_language_dropdown_args', 'iluhin_login_language_args' );
	add_filter( 'login_display_language_dropdown', function ( $show ) use ( $settings ) {
		return $show && $settings['langs'] && count( iluhin_login_languages() ) > 1;
	} );
}

/**
 * Locale => name: the site languages of the translate module, or Russian and English without it.
 * A language without a WordPress language pack is left out, its login page would be in English.
 */
function iluhin_login_languages() {
	$wanted    = function_exists( 'ilt_languages' ) ? ilt_languages() : array( 'ru' => 'Русский', 'en' => 'English' );
	$installed = array( 'en' => 'en_US' );
	foreach ( get_available_languages() as $locale ) {
		$installed += array( strtolower( explode( '_', $locale )[0] ) => $locale );
	}
	$list = array();
	foreach ( $wanted as $code => $name ) {
		$code = strtolower( explode( '-', $code )[0] );
		if ( isset( $installed[ $code ] ) ) {
			$list += array( $installed[ $code ] => $name );
		}
	}
	return $list;
}

function iluhin_login_language_args( $args ) {
	$translations = array();
	foreach ( iluhin_login_languages() as $locale => $name ) {
		$translations[ $locale ] = array( 'language' => $locale, 'native_name' => $name, 'iso' => array( strtolower( explode( '_', $locale )[0] ) ) );
	}
	// WordPress would add its own "English (United States)" to any list, so English comes from ours.
	return array( 'languages' => array_keys( $translations ), 'translations' => $translations, 'show_option_en_us' => false ) + $args;
}

/** The line under the card: the own text, else what the theme puts in its footer, else the site name. */
function iluhin_login_copy_default() {
	return function_exists( 'iluhin_copyright' ) ? wp_strip_all_tags( iluhin_copyright() ) : '© ' . wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' );
}

function iluhin_login_copy() {
	global $interim_login;
	$own = iluhin_login_settings()['copy'];
	// The small "session expired" window has no room for it.
	if ( ! $interim_login ) {
		printf( '<p class="ilw-copy">%s</p>', esc_html( '' !== $own ? $own : iluhin_login_copy_default() ) );
	}
}

function iluhin_login_intro( $message ) {
	global $action, $interim_login;
	$ru = 'ru' === substr( determine_locale(), 0, 2 );
	$settings = iluhin_login_settings();
	$scheme = $settings['scheme'];
	if ( 'site' === $scheme ) {
		$scheme = function_exists( 'iluhin_get' ) ? iluhin_get( 'look', 'scheme' ) : 'light';
	}
	// The "session expired" window is small, and nothing in it may lead away from the sign-in.
	if ( $interim_login ) {
		$settings['print'] = false;
	}
	$register = 'register' === $action;
	$login = 'login' === $action;
	$title = $ru ? 'Восстановление' : 'Reset password';
	$subtitle = '';
	if ( $login ) {
		$title = $ru ? 'С возвращением' : 'Welcome back';
		$subtitle = $ru ? 'Войдите в свой аккаунт' : 'Sign in to your space';
		$own_title = $settings[ $ru ? 'title_ru' : 'title_en' ];
		$own_text = $settings[ $ru ? 'text_ru' : 'text_en' ];
		$title = '' !== $own_title ? $own_title : $title;
		$subtitle = '' !== $own_text ? $own_text : $subtitle;
	} elseif ( $register ) {
		$title = $ru ? 'Создать аккаунт' : 'Create account';
		$subtitle = $ru ? 'Это займёт пару минут' : 'It takes seconds';
	} elseif ( 'ilw_2fa' === $action ) {
		$title = $ru ? 'Второй шаг' : 'Second step';
	} elseif ( 'ilw_qr' === $action ) {
		$title = $ru ? 'Вход по QR' : 'QR sign-in';
	} elseif ( 'ilw_approve' === $action ) {
		$title = $ru ? 'Подтверждение' : 'Approval';
	} elseif ( 'checkemail' === $action ) {
		$title = $ru ? 'Проверьте почту' : 'Check your email';
	}
	ob_start();
	?>
	<div class="ilw-intro" data-scheme="<?php echo esc_attr( $scheme ); ?>" data-steps="<?php echo $settings['steps'] ? '1' : '0'; ?>" data-next="<?php echo esc_attr( $ru ? 'Далее' : 'Next' ); ?>" data-back="<?php echo esc_attr( $ru ? 'Назад' : 'Back' ); ?>" data-user="<?php echo esc_attr( $ru ? 'Логин или почта' : 'Username or email' ); ?>">
		<?php if ( $settings['picker'] && ! $interim_login ) : ?>
		<div class="ilw-picker ilw-mode" hidden>
			<button type="button" class="ilw-trigger" aria-expanded="false" aria-controls="ilw-view" aria-label="<?php echo $ru ? 'Вид сайта' : 'Appearance'; ?>"><span class="dashicons dashicons-admin-generic" aria-hidden="true"></span></button>
			<div class="ilw-menu" id="ilw-view" hidden>
				<strong><?php echo $ru ? 'Тема' : 'Theme'; ?></strong>
				<div class="ilw-options">
					<button type="button" data-scheme="light"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/></svg><?php echo $ru ? 'Светлая' : 'Light'; ?></button>
					<button type="button" data-scheme="grey"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path fill="currentColor" d="M12 3a9 9 0 0 0 0 18Z"/></svg><?php echo $ru ? 'Серая' : 'Grey'; ?></button>
					<button type="button" data-scheme="dark"><svg viewBox="0 0 24 24"><path d="M21 13A9 9 0 0 1 11 3a9 9 0 1 0 10 10Z"/></svg><?php echo $ru ? 'Тёмная' : 'Dark'; ?></button>
				</div>
			</div>
		</div>
		<?php endif; ?>
		<?php
		$flags = dirname( __DIR__ ) . '/translate/inc/flags.php';
		if ( ! function_exists( 'ilt_flag' ) && is_readable( $flags ) ) {
			require_once $flags;
		}
		foreach ( function_exists( 'ilt_flag' ) ? array_keys( iluhin_login_languages() ) : array() as $locale ) {
			$code = strtolower( explode( '_', $locale )[0] );
			printf( '<template data-ilw-flag="%s">%s</template>', esc_attr( $code ), ilt_flag( $code ) );
		}
		?>
		<?php if ( ( $login || $register ) && ! $interim_login && get_option( 'users_can_register' ) ) : ?>
			<nav class="ilw-tabs">
				<a href="<?php echo esc_url( wp_login_url() ); ?>" <?php if ( $login ) echo 'aria-current="page"'; ?>><?php echo $ru ? 'Вход' : 'Sign in'; ?></a>
				<a href="<?php echo esc_url( wp_registration_url() ); ?>" <?php if ( $register ) echo 'aria-current="page"'; ?>><?php echo $ru ? 'Регистрация' : 'Join'; ?></a>
			</nav>
		<?php else : ?>
			<div class="ilw-brand"><?php echo esc_html( '' !== $settings['brand'] ? $settings['brand'] : get_bloginfo( 'name' ) ); ?></div>
		<?php endif; ?>
		<?php if ( $settings['print'] ) : ?>
		<div class="ilw-disc" aria-hidden="true">
			<svg class="ilw-orbit" viewBox="0 0 100 100"><circle cx="50" cy="50" r="44" pathLength="100"/></svg>
			<span class="ilw-print"></span>
		</div>
		<?php endif; ?>
		<h2><?php echo esc_html( $title ); ?></h2>
		<?php if ( $subtitle ) : ?><p><?php echo esc_html( $subtitle ); ?></p><?php endif; ?>
		<?php if ( $login && ! $interim_login && iluhin_qr_available() ) : ?>
			<p><a class="ilw-qr-go" href="<?php echo esc_url( add_query_arg( array( 'action' => 'ilw_qr', 'redirect_to' => rawurlencode( iluhin_request_text( 'redirect_to' ) ) ), wp_login_url() ) ); ?>"><?php echo $ru ? 'Войти по QR-коду' : 'Sign in with QR'; ?></a></p>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean() . $message;
}
