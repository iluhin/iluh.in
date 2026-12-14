<?php
/**
 * Self-check of the mail module. Run inside a local WordPress (e.g. Playground) while logged in as an
 * administrator: open /wp-content/plugins/iluhin-tools/modules/mail/tests/selfcheck.php. Never deployed.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

define( 'WP_ADMIN', true ); // the settings sanitizer lives in the admin part
require dirname( __DIR__, 6 ) . '/wp-load.php';
require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';
require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
header( 'Content-Type: text/plain; charset=utf-8' );

$fails = 0;
$check = function ( $name, $ok ) use ( &$fails ) {
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fails += $ok ? 0 : 1;
};
$was = get_option( ILUHIN_MAIL_OPTION );

// Password: stored encrypted, read back exactly, odd characters kept.
$pass   = "p@ss <word> %41 ü\t;'\"";
$sealed = iluhin_mail_seal( $pass );
$check( 'password is not stored as typed', false === strpos( $sealed, 'p@ss' ) && 0 === strpos( $sealed, 'enc:' ) );
$check( 'password opens back exactly', $pass === iluhin_mail_open( $sealed ) );
$check( 'a broken value opens to nothing', '' === iluhin_mail_open( 'enc:xx' ) );
$check( 'an old plain value is used as is', 'plain' === iluhin_mail_open( 'plain' ) );

// Saving: an empty password field keeps the saved one, the checkbox removes it, fields are cleaned.
delete_option( ILUHIN_MAIL_OPTION );
$first = iluhin_mail_sanitize( array( 'host' => ' Mail.Example.RU/ ', 'secure' => 'ssl', 'port' => '', 'user' => 'site@example.ru', 'pass' => $pass, 'from' => '', 'from_name' => '' ) );
$check( 'host is cleaned', 'mail.example.ru' === $first['host'] );
$check( 'empty port takes the usual one for SSL', 465 === $first['port'] );
$check( 'password saved encrypted', $pass === iluhin_mail_open( $first['pass'] ) );
update_option( ILUHIN_MAIL_OPTION, $first );
$again = iluhin_mail_sanitize( array( 'host' => 'mail.example.ru', 'secure' => 'tls', 'port' => '587', 'user' => 'site@example.ru', 'pass' => '' ) );
$check( 'empty password field keeps the saved password', $first['pass'] === $again['pass'] );
$check( 'unknown encryption keeps the saved one', 'ssl' === iluhin_mail_sanitize( array( 'secure' => 'starttls' ) )['secure'] );
$check( 'checkbox removes the password', '' === iluhin_mail_sanitize( array( 'pass' => 'x', 'forget' => '1' ) )['pass'] );

// Sending: PHPMailer goes to the SMTP server, from the mailbox itself.
update_option( ILUHIN_MAIL_OPTION, $first );
$mailer = new PHPMailer\PHPMailer\PHPMailer();
iluhin_mail_configure( $mailer );
$check( 'mailer uses SMTP with the saved server', 'smtp' === $mailer->Mailer && 'mail.example.ru' === $mailer->Host && 465 === $mailer->Port && 'ssl' === $mailer->SMTPSecure );
$check( 'mailer logs in with the saved password', $mailer->SMTPAuth && 'site@example.ru' === $mailer->Username && $pass === $mailer->Password );
$check( 'sender falls back to the login', 'site@example.ru' === apply_filters( 'wp_mail_from', 'wordpress@example.org' ) && 'site@example.ru' === $mailer->Sender );
$check( 'sender name falls back to the site name', get_bloginfo( 'name' ) === apply_filters( 'wp_mail_from_name', 'WordPress' ) );

delete_option( ILUHIN_MAIL_OPTION );
$plain = new PHPMailer\PHPMailer\PHPMailer();
iluhin_mail_configure( $plain );
$check( 'without a server WordPress keeps mail()', 'mail' === $plain->Mailer && 'wordpress@example.org' === apply_filters( 'wp_mail_from', 'wordpress@example.org' ) );

false === $was ? delete_option( ILUHIN_MAIL_OPTION ) : update_option( ILUHIN_MAIL_OPTION, $was );
echo $fails ? "\n$fails failed\n" : "\nall passed\n";
