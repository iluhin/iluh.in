<?php
/**
 * ILUHIN TOOLS module "Отправка почты" (required): every letter of the site (forms, password
 * resets, notifications) goes through the hosting's SMTP mailbox instead of PHP mail(), which
 * mail services often reject or put into spam. Settings live on the "Почта" screen.
 *
 * Version: 1.0
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

const ILUHIN_MAIL_OPTION = 'iluhin_mail';
const ILUHIN_MAIL_ERROR  = 'iluhin_mail_last_error';

function iluhin_mail_defaults() {
	return array(
		'host'      => '',
		'port'      => 465,
		'secure'    => 'ssl', // ssl, tls or none
		'user'      => '',
		'pass'      => '',    // encrypted, see iluhin_mail_seal()
		'from'      => '',
		'from_name' => '',
	);
}

function iluhin_mail_settings() {
	$saved = get_option( ILUHIN_MAIL_OPTION, array() );
	return array_merge( iluhin_mail_defaults(), is_array( $saved ) ? array_intersect_key( $saved, iluhin_mail_defaults() ) : array() );
}

/** SMTP is used once a server is set; without it WordPress keeps its own mail(). */
function iluhin_mail_ready() {
	return '' !== iluhin_mail_settings()['host'];
}

/** The password can live in wp-config.php (define( 'ILUHIN_SMTP_PASS', '...' )) to keep it out of the database. */
function iluhin_mail_pass_in_config() {
	return defined( 'ILUHIN_SMTP_PASS' ) && ILUHIN_SMTP_PASS;
}

function iluhin_mail_key() {
	return hash( 'sha256', wp_salt( 'auth' ) . 'iluhin_mail', true );
}

/**
 * Encrypts the password for the database, so a copy of the database alone does not give the
 * mailbox away. The key comes from wp-config.php salts: after the salts change, enter the password again.
 */
function iluhin_mail_seal( $plain ) {
	if ( '' === $plain || ! function_exists( 'openssl_encrypt' ) ) {
		return $plain;
	}
	$iv  = random_bytes( 16 );
	$enc = openssl_encrypt( $plain, 'aes-256-cbc', iluhin_mail_key(), OPENSSL_RAW_DATA, $iv );
	return false === $enc ? $plain : 'enc:' . base64_encode( $iv . $enc ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- binary to text
}

function iluhin_mail_open( $stored ) {
	if ( 0 !== strpos( (string) $stored, 'enc:' ) || ! function_exists( 'openssl_decrypt' ) ) {
		return (string) $stored;
	}
	$raw   = base64_decode( substr( $stored, 4 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- text to binary
	$plain = false === $raw || strlen( $raw ) < 17 ? false : openssl_decrypt( substr( $raw, 16 ), 'aes-256-cbc', iluhin_mail_key(), OPENSSL_RAW_DATA, substr( $raw, 0, 16 ) );
	return false === $plain ? '' : $plain;
}

function iluhin_mail_pass() {
	return iluhin_mail_pass_in_config() ? (string) ILUHIN_SMTP_PASS : iluhin_mail_open( iluhin_mail_settings()['pass'] );
}

/** Points PHPMailer at the SMTP server. Public: the self-check calls it on its own PHPMailer. */
function iluhin_mail_configure( $mailer ) {
	$s = iluhin_mail_settings();
	if ( '' === $s['host'] ) {
		return;
	}
	$mailer->isSMTP();
	$mailer->Host        = $s['host'];
	$mailer->Port        = (int) $s['port'];
	$mailer->SMTPSecure  = 'none' === $s['secure'] ? '' : $s['secure'];
	$mailer->SMTPAutoTLS = 'none' !== $s['secure'];
	$mailer->SMTPAuth    = '' !== $s['user'];
	$mailer->Username    = $s['user'];
	$mailer->Password    = iluhin_mail_pass();
	$mailer->Timeout     = 20;
	$from                = iluhin_mail_from();
	if ( '' !== $from ) {
		$mailer->Sender = $from; // the bounce address must be the mailbox itself, or the server refuses
	}
}
add_action( 'phpmailer_init', 'iluhin_mail_configure' );

/** Sender address: the one set here, else the SMTP login when it is an address. */
function iluhin_mail_from() {
	$s = iluhin_mail_settings();
	if ( is_email( $s['from'] ) ) {
		return $s['from'];
	}
	return is_email( $s['user'] ) ? $s['user'] : '';
}

// Hosting SMTP servers refuse letters "from" an address other than the mailbox they log into.
add_filter(
	'wp_mail_from',
	function ( $from ) {
		return iluhin_mail_ready() && '' !== iluhin_mail_from() ? iluhin_mail_from() : $from;
	},
	20
);
add_filter(
	'wp_mail_from_name',
	function ( $name ) {
		$own = iluhin_mail_settings()['from_name'];
		return iluhin_mail_ready() ? ( '' !== $own ? $own : get_bloginfo( 'name' ) ) : $name;
	},
	20
);

/** Remembers why the last letter failed, for the "Почта" screen. */
add_action(
	'wp_mail_failed',
	function ( $error ) {
		update_option(
			ILUHIN_MAIL_ERROR,
			array(
				'time'    => time(),
				'message' => wp_strip_all_tags( $error->get_error_message() ),
			),
			false
		);
	}
);

if ( is_admin() ) {
	require __DIR__ . '/inc/admin.php';
}
