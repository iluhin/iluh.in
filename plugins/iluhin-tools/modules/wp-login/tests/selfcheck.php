<?php
/**
 * Self-check of the login page settings. Run inside a local WordPress (e.g. Playground) with the WP Login
 * module on: open /wp-content/plugins/iluhin-tools/modules/wp-login/tests/selfcheck.php. Never deployed.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

define( 'WP_ADMIN', true ); // settings.php loads only in the admin
require dirname( __DIR__, 6 ) . '/wp-load.php';
header( 'Content-Type: text/plain; charset=utf-8' );

$fails = 0;
$check = function ( $name, $ok ) use ( &$fails ) {
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fails += $ok ? 0 : 1;
};

$defaults = iluhin_login_defaults();
$was      = get_option( ILUHIN_LOGIN_OPTION );
$saved    = function ( $value ) {
	return function () use ( $value ) {
		return $value;
	};
};

$broken = $saved( 'broken' );
add_filter( 'pre_option_' . ILUHIN_LOGIN_OPTION, $broken );
$check( 'a broken option gives the defaults', iluhin_login_settings() === $defaults );
remove_filter( 'pre_option_' . ILUHIN_LOGIN_OPTION, $broken );

$clean = iluhin_login_sanitize( array( 'scheme' => 'evil', 'accent' => 'red;}body{x', 'title_ru' => '<b>Привет</b>', 'text_ru' => array( 'a' ), 'steps' => '1', 'foo' => '1' ) );
$check( 'unknown scheme and bad color fall back', $defaults['scheme'] === $clean['scheme'] && $defaults['accent'] === $clean['accent'] );
$check( 'texts lose tags, arrays and unknown keys go', 'Привет' === $clean['title_ru'] && '' === $clean['text_ru'] && ! isset( $clean['foo'] ) );
$check( 'an unticked box is off', true === $clean['steps'] && false === $clean['langs'] );
$check( 'cleaning twice changes nothing', iluhin_login_sanitize( $clean ) === $clean );

$languages = iluhin_login_languages();
$installed = array_merge( array( 'en_US' ), get_available_languages() );
$check( 'every offered language has a pack', $languages && ! array_diff( array_keys( $languages ), $installed ) );
if ( function_exists( 'ilt_languages' ) ) {
	$check( 'site languages are either offered or reported missing', count( ilt_languages() ) === count( $languages ) + count( iluhin_login_missing() ) );
} else {
	$check( 'without the translate module only ru and en', ! array_diff( array_keys( $languages ), array( 'ru_RU', 'en_US' ) ) && array() === iluhin_login_missing() );
}
$check( 'nothing was saved', get_option( ILUHIN_LOGIN_OPTION ) === $was );

echo $fails ? "\n$fails failed\n" : "\nall passed\n";
