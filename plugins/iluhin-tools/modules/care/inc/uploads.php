<?php
/**
 * No PHP from the uploads folder: a rule in its .htaccess, checked by a real request.
 *
 * @package IluhinTools
 */

defined( 'ABSPATH' ) || exit;

/** Names a web server may run. "photo.php.jpg" counts too: a careless server setup runs it. */
const ICR_RUNS = '(\.(php[0-9]*|phtml|pht|phar)(\.|$)|\.(phps|cgi|pl|py|sh)$)';

function icr_uploads_apply( $on ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	$file = wp_get_upload_dir()['basedir'] . '/.htaccess';
	if ( ! $on ) {
		delete_option( 'icr_uploads' );
		if ( is_file( $file ) && false !== strpos( (string) file_get_contents( $file ), '# BEGIN ILUHIN CARE' ) ) {
			icr_uploads_erase( $file );
		}
		return;
	}
	$rules = array(
		'<FilesMatch "(?i)' . ICR_RUNS . '">',
		'<IfModule mod_authz_core.c>',
		'Require all denied',
		'</IfModule>',
		'<IfModule !mod_authz_core.c>',
		'Order allow,deny',
		'Deny from all',
		'</IfModule>',
		'</FilesMatch>',
	);
	wp_mkdir_p( dirname( $file ) ); // a new site has no uploads folder yet
	$state = insert_with_markers( $file, 'ILUHIN CARE', $rules ) ? icr_uploads_probe() : 'readonly';
	if ( 'broken' === $state ) {
		icr_uploads_erase( $file );
	}
	update_option( 'icr_uploads', $state, false );
}

/** Takes out our block and keeps what others wrote there. */
function icr_uploads_erase( $file ) {
	$rest = trim( preg_replace( '/# BEGIN ILUHIN CARE.*?# END ILUHIN CARE\s*/s', '', (string) file_get_contents( $file ) ) );
	if ( '' === $rest ) {
		wp_delete_file( $file );
	} else {
		file_put_contents( $file, $rest . "\n", LOCK_EX );
	}
}

/** ok: PHP does not run; open: it does; broken: ordinary files stopped opening; unknown: the site cannot ask itself. */
function icr_uploads_probe() {
	$dir  = wp_get_upload_dir();
	$name = '/icr-probe-' . wp_generate_password( 12, false );
	file_put_contents( $dir['basedir'] . $name . '.txt', 'icr-text' );
	file_put_contents( $dir['basedir'] . $name . '.php', "<?php echo 'icr-', 'ran';" );
	$args  = array( 'timeout' => 10, 'sslverify' => apply_filters( 'https_local_ssl_verify', false ) );
	$text  = wp_remote_get( $dir['baseurl'] . $name . '.txt', $args );
	$php   = wp_remote_get( $dir['baseurl'] . $name . '.php', $args );
	wp_delete_file( $dir['basedir'] . $name . '.txt' );
	wp_delete_file( $dir['basedir'] . $name . '.php' );
	return icr_uploads_verdict( $text, $php );
}

function icr_uploads_verdict( $text, $php ) {
	if ( 500 === wp_remote_retrieve_response_code( $text ) ) {
		return 'broken';
	}
	if ( is_wp_error( $text ) || is_wp_error( $php ) ) {
		return 'unknown';
	}
	if ( 'icr-ran' === trim( wp_remote_retrieve_body( $php ) ) ) {
		return 'open';
	}
	return 'icr-text' === trim( wp_remote_retrieve_body( $text ) ) ? 'ok' : 'unknown';
}

/** The switch is on, but the server does not obey the rule or never got it. */
function icr_uploads_fails() {
	return icr_on( 'uploads' ) && in_array( get_option( 'icr_uploads' ), array( 'open', 'broken', 'readonly' ), true );
}

/** Follows the switch wherever it is changed. */
function icr_uploads_follow( $old, $new ) {
	$was = is_array( $old ) && ! empty( $old['uploads'] );
	$now = is_array( $new ) && ! empty( $new['uploads'] );
	if ( $was !== $now ) {
		icr_uploads_apply( $now );
	}
}
add_action( 'update_option_' . ICR_OPTION, 'icr_uploads_follow', 10, 2 );
