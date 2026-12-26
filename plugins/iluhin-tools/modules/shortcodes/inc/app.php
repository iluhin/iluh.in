<?php
/**
 * [ilu_app]: store and browser-extension buttons for an app, plus facts about its installer for
 * people who download the file directly (name, version, size, bitness, MD5).
 *
 * @package IluhinShortcodes
 */

defined( 'ABSPATH' ) || exit;

/** Stores in display order: attribute => [small line, big line, icon]. Icons are simplified marks. */
function ilus_app_stores() {
	$in  = 'Загрузите в';
	$ext = 'Расширение для';
	return array(
		'google_play'     => array( $in, 'Google Play', '<svg viewBox="0 0 24 24"><path fill="#00d7fe" d="M3.6 2.2 13.4 12l-9.8 9.8c-.4-.2-.6-.6-.6-1.1V3.3c0-.5.2-.9.6-1.1z"/><path fill="#ffce00" d="m16.8 8.6 3.6 2c1 .6 1 2.1 0 2.7l-3.6 2.1-3.4-3.4z"/><path fill="#ff3a44" d="M13.4 12 3.6 21.8c.4.2.9.2 1.3 0l11.9-6.4z"/><path fill="#00f076" d="M3.6 2.2c.4-.2.9-.2 1.3 0l11.9 6.4-3.4 3.4z"/></svg>' ),
		'app_store'       => array( $in, 'App Store', '<svg viewBox="0 0 24 24"><path fill="#fff" d="M16.4 12.6c0-2.4 2-3.6 2.1-3.7a4.5 4.5 0 0 0-3.6-1.9c-1.5-.2-3 .9-3.7.9-.8 0-2-.9-3.2-.9a4.8 4.8 0 0 0-4 2.5c-1.7 3-.4 7.3 1.2 9.7.8 1.2 1.8 2.5 3 2.4 1.2 0 1.7-.8 3.1-.8s1.9.8 3.2.8 2.1-1.2 2.9-2.4a10 10 0 0 0 1.3-2.7 4.2 4.2 0 0 1-2.3-3.9zM14 5.5A4.2 4.2 0 0 0 15 2.4a4.3 4.3 0 0 0-2.8 1.5 4 4 0 0 0-1 3 3.6 3.6 0 0 0 2.8-1.4z"/></svg>' ),
		'rustore'         => array( $in, 'RuStore', '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#0077ff"/><path fill="#fff" d="M6.5 6.2 11 7.3v10.6l-4.5-1.1zm5.6 1.4 4.5 1.1v10.6l-4.5-1.1zm5.6 1.4L19 9.3v10.6l-1.3-.3z"/></svg>' ),
		'appgallery'      => array( $in, 'AppGallery', '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#e3000f"/><path fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" d="M8.5 9a3.5 3.5 0 0 0 7 0M7 6h10"/></svg>' ),
		'microsoft_store' => array( $in, 'Microsoft Store', '<svg viewBox="0 0 24 24"><path fill="#f25022" d="M2 2h9.5v9.5H2z"/><path fill="#7fba00" d="M12.5 2H22v9.5h-9.5z"/><path fill="#00a4ef" d="M2 12.5h9.5V22H2z"/><path fill="#ffb900" d="M12.5 12.5H22V22h-9.5z"/></svg>' ),
		'github'          => array( 'Открыть на', 'GitHub', '<svg viewBox="0 0 16 16"><path fill="currentColor" fill-rule="evenodd" d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82A7.65 7.65 0 0 1 8 3.86c.68 0 1.36.09 2 .27 1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.013 8.013 0 0 0 16 8c0-4.42-3.58-8-8-8Z"/></svg>' ),
		'chrome'          => array( $ext, 'Chrome', '<svg viewBox="0 0 24 24"><path fill="#db4437" d="M12 2a10 10 0 0 1 8.7 5H12a5 5 0 0 0-4.7 3.3L4 5.6A10 10 0 0 1 12 2z"/><path fill="#0f9d58" d="M4 5.6l4.3 7.5A5 5 0 0 0 12 17l-3.3 4.4A10 10 0 0 1 4 5.6z"/><path fill="#ffcd40" d="M20.7 7A10 10 0 0 1 8.7 21.4l4.4-7.6A5 5 0 0 0 17 12a5 5 0 0 0-.9-3z"/><circle cx="12" cy="12" r="3.9" fill="#fff"/><circle cx="12" cy="12" r="3.1" fill="#4285f4"/></svg>' ),
		'firefox'         => array( $ext, 'Firefox', '<svg viewBox="0 0 24 24"><defs><linearGradient id="ilus-ff" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffbd4f"/><stop offset=".5" stop-color="#ff3750"/><stop offset="1" stop-color="#9059ff"/></linearGradient></defs><circle cx="12" cy="12" r="10" fill="url(#ilus-ff)"/><circle cx="12.5" cy="12.5" r="5" fill="#5b2bd4"/><path fill="#ffbd4f" d="M5 9c1-3 4-5 7-5-1 1-1 2 0 3-2 0-4 1-4 4 0 2 2 4 4.5 4 3 0 4.5-2 4.5-4.5 1.5 2 1 5-1.5 7S8 19 6 16.5 4.4 11 5 9z"/></svg>' ),
		'edge'            => array( $ext, 'Edge', '<svg viewBox="0 0 24 24"><defs><linearGradient id="ilus-edge" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#35c1f1"/><stop offset=".6" stop-color="#1e88d6"/><stop offset="1" stop-color="#5ad06b"/></linearGradient></defs><circle cx="12" cy="12" r="10" fill="url(#ilus-edge)"/><path fill="#0c59a4" d="M7 14.5c0-3 2.5-5 5.5-5 2.5 0 4.5 1.4 4.5 3.2 0 1.3-1.2 2.1-3 2.1-1.2 0-2-.3-2-.3.2 2.5 2.4 4.2 5.4 4.2a8 8 0 0 1-4.2 1.3c-3.5 0-6.2-2.3-6.2-5.5z"/></svg>' ),
		'opera'           => array( $ext, 'Opera', '<svg viewBox="0 0 24 24"><ellipse cx="12" cy="12" rx="8.6" ry="10" fill="none" stroke="#ff1b2d" stroke-width="3.4"/></svg>' ),
		'apk'             => array( 'Самостоятельная', 'Установка', '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="12" fill="#32de84"/><path fill="#fff" d="M6 15a6 6 0 0 1 12 0z"/><circle cx="9.5" cy="12.6" r=".8" fill="#32de84"/><circle cx="14.5" cy="12.6" r=".8" fill="#32de84"/><path stroke="#fff" stroke-width="1" stroke-linecap="round" d="m8 8 1.2 1.8M16 8l-1.2 1.8"/></svg>' ),
	);
}

/** A link a visitor may follow: http(s) or a path on this site. */
function ilus_app_url( $url ) {
	$url = trim( (string) $url );
	return ( 0 === strpos( $url, '/' ) && 0 !== strpos( $url, '//' ) ) || '' !== esc_url_raw( $url, array( 'http', 'https' ) ) ? $url : ''; // no network lookup per render
}

/** Link of a store button. Google Play, App Store and AppGallery also take the bare app ID. */
function ilus_app_store_url( $store, $value ) {
	$value = trim( (string) $value );
	$by_id = array(
		'google_play' => array( '/^([a-z]\w*(?:\.\w+)+)$/i', 'https://play.google.com/store/apps/details?id=' ),
		'app_store'   => array( '/^(?:id)?(\d+)$/i', 'https://apps.apple.com/app/id' ),
		'appgallery'  => array( '/^C?(\d+)$/i', 'https://appgallery.huawei.com/app/C' ),
	);
	if ( isset( $by_id[ $store ] ) && false === strpos( $value, '/' ) ) {
		return preg_match( $by_id[ $store ][0], $value, $m ) ? $by_id[ $store ][1] . $m[1] : '';
	}
	return ilus_app_url( $value );
}

add_action( 'add_attachment', 'ilus_app_hash_upload' );
add_action( 'attachment_updated', 'ilus_app_hash_upload' );

/** Hash a new or replaced file once, while it is uploaded, so public pages only read the result. */
function ilus_app_hash_upload( $id ) {
	$path = get_attached_file( $id );
	if ( $path && is_readable( $path ) ) {
		ilus_app_md5( $id, $path, true );
	}
}

/**
 * MD5 of an attachment's file, kept on the attachment until the file changes. Only uploads and
 * admin screens (the builder preview) may compute it: a big installer must not stall a public page.
 */
function ilus_app_md5( $id, $path, $compute = false ) {
	$stamp  = filemtime( $path ) . ':' . filesize( $path );
	$cached = (string) get_post_meta( $id, '_ilus_md5', true );
	if ( 0 === strpos( $cached, $stamp . ':' ) ) {
		return substr( $cached, strlen( $stamp ) + 1 );
	}
	if ( ! $compute && ! apply_filters( 'ilus_hash_files', is_admin() || wp_doing_ajax() ) ) {
		return '';
	}
	$md5 = md5_file( $path );
	if ( ! $md5 ) {
		return '';
	}
	update_post_meta( $id, '_ilus_md5', $stamp . ':' . $md5 );
	return $md5;
}

/** What is known about the installer: [url, name, size, md5]; media files fill the gaps themselves. */
function ilus_app_file( $a ) {
	$file = trim( (string) $a['file'] );
	$url  = '';
	$size = trim( (string) $a['filesize'] );
	$md5  = strtolower( preg_replace( '/[^0-9a-f]/i', '', (string) $a['md5'] ) );
	if ( ctype_digit( $file ) && 'attachment' === get_post_type( (int) $file ) ) {
		$url  = (string) wp_get_attachment_url( (int) $file );
		$path = get_attached_file( (int) $file );
		if ( $path && is_readable( $path ) ) {
			$bytes = (int) filesize( $path );
			$size  = $size ? $size : size_format( $bytes, $bytes >= KB_IN_BYTES ? 2 : 0 );
			$md5  = $md5 ? $md5 : ilus_app_md5( (int) $file, $path );
		}
	} else {
		$url = ilus_app_url( $file );
	}
	$name = trim( (string) $a['name'] );
	if ( '' === $name && $url ) {
		$name = rawurldecode( wp_basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) );
	}
	return array( $url, $name, $size, $md5 );
}

function ilus_app_buttons( $a ) {
	$out = '';
	foreach ( ilus_app_stores() as $key => $store ) {
		$url = ilus_app_store_url( $key, $a[ $key ] );
		if ( $url ) {
			$out .= sprintf(
				'<a class="ilus-store ilus-store--%s" href="%s" target="_blank" rel="noopener"><span class="ilus-store__icon" aria-hidden="true">%s</span><span class="ilus-store__text"><small>%s</small><b>%s</b></span></a>',
				esc_attr( $key ),
				esc_url( $url ),
				$store[2], // fixed markup above
				esc_html( $store[0] ),
				esc_html( $store[1] )
			);
		}
	}
	return $out ? '<div class="ilus-app__stores">' . $out . '</div>' : '';
}

function ilus_app_facts( $a ) {
	list( $url, $name, $size, $md5 ) = ilus_app_file( $a );
	$rows = array();
	if ( $name ) {
		$link   = $url ? '<a href="' . esc_url( $url ) . '" download>' . esc_html( $name ) . '</a>' : esc_html( $name );
		$rows[] = array( 'Имя файла', $link . ( $a['note'] ? ' (' . esc_html( $a['note'] ) . ')' : '' ) );
	}
	if ( $a['version'] ) {
		$ver    = ilus_app_url( $a['version_url'] );
		$rows[] = array( 'Последняя версия', $ver ? '<a href="' . esc_url( $ver ) . '">' . esc_html( $a['version'] ) . '</a>' : esc_html( $a['version'] ) );
	}
	if ( $size ) {
		$rows[] = array( 'Размер файла', esc_html( $size ) );
	}
	if ( $a['bits'] ) {
		$rows[] = array( 'Разрядность', esc_html( $a['bits'] ) );
	}
	if ( $md5 ) {
		$rows[] = array( 'MD5', '<code>' . esc_html( $md5 ) . '</code>' );
	}
	$out = '';
	foreach ( $rows as $row ) {
		$out .= '<li><span>' . esc_html( $row[0] ) . ':</span> ' . $row[1] . '</li>';
	}
	return $out ? '<ul class="ilus-app__file">' . $out . '</ul>' : '';
}

function ilus_app( $atts, $content = null, $tag = 'ilu_app' ) {
	$a = ilus_atts(
		array_fill_keys( array_keys( ilus_app_stores() ), '' ) + array(
			'file'        => '',
			'name'        => '',
			'note'        => '',
			'version'     => '',
			'version_url' => '',
			'filesize'    => '',
			'bits'        => '',
			'md5'         => '',
			'align'       => 'left',
			'theme'       => 'dark',
			'background'  => '',
			'color'       => '',
			'class'       => '',
		),
		$atts,
		$tag
	);
	$body = ilus_app_buttons( $a ) . ilus_app_facts( $a );
	if ( '' === $body ) {
		return ilus_slider_error( '[ilu_app]: нет ни ссылок на магазины, ни файла' );
	}
	ilus_assets();
	$class = 'ilus-app ilus-app--' . ilus_pick( $a['theme'], array( 'dark', 'light' ), 'dark' ) . ( 'center' === $a['align'] ? ' ilus-app--center' : '' );
	$style = ilus_style(
		array(
			'--ilus-store-bg'    => ilus_color( $a['background'] ),
			'--ilus-store-color' => ilus_color( $a['color'] ),
		)
	);
	return '<div class="' . esc_attr( ilus_class( $class, $a['class'] ) ) . '"' . $style . '>' . $body . '</div>';
}
