<?php
/**
 * Client projects kept in the ILUHIN DEV plugin, shown on tariff pages (page-tariff.php).
 * Only the name, description, demo address and cover of the projects ticked on a page go public;
 * archives, keys and buyers never leave the plugin.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

/** Projects of the plugin's library by id, empty without the plugin. */
function iluhin_dev_projects() {
	$items = function_exists( 'IluhinDev\projects' ) ? \IluhinDev\projects() : array();
	return is_array( $items ) ? $items : array();
}

/** Cleaned list of project ids: array or anything else from a form or meta. */
function iluhin_dev_ids( $raw ) {
	$ids = array_map( 'sanitize_key', array_filter( is_array( $raw ) ? $raw : array(), 'is_string' ) );
	return array_slice( array_values( array_unique( array_filter( $ids ) ) ), 0, 12 );
}

/** Cards for the ticked ids; projects deleted from the library drop out. */
function iluhin_dev_works( $ids ) {
	$items = iluhin_dev_projects();
	$out   = array();
	foreach ( $ids as $id ) {
		if ( isset( $items[ $id ]['name'] ) ) {
			$out[] = array(
				'name'  => (string) $items[ $id ]['name'],
				'text'  => isset( $items[ $id ]['description'] ) ? (string) $items[ $id ]['description'] : '',
				'url'   => isset( $items[ $id ]['url'] ) ? (string) $items[ $id ]['url'] : '',
				'cover' => iluhin_dev_cover( $id, $items[ $id ] ),
			);
		}
	}
	return $out;
}

/**
 * Public address of a project's cover, '' if none. The plugin keeps covers encrypted and serves them
 * to admins only, so a ticked project gets a copy in uploads/iluhin-covers, renewed when the cover changes.
 */
function iluhin_dev_cover( $id, $item ) {
	$file = isset( $item['files']['cover'] ) ? $item['files']['cover'] : null;
	if ( ! $file ) {
		return ! empty( $item['mira_cover'] ) && function_exists( 'IluhinDev\cover_url' ) ? \IluhinDev\cover_url( $item ) : '';
	}
	$ext = isset( $file['ext'] ) ? $file['ext'] : '';
	$up  = wp_upload_dir();
	if ( empty( $file['id'] ) || ! in_array( $ext, array( 'jpg', 'png', 'webp' ), true ) || ! empty( $up['error'] ) ) {
		return '';
	}
	$dir  = $up['basedir'] . '/iluhin-covers';
	$key  = sanitize_key( $id );
	$name = $key . '-' . substr( hash( 'sha256', $file['id'] ), 0, 12 ) . '.' . $ext;
	if ( ! is_file( "$dir/$name" ) && ! iluhin_dev_copy_cover( $file, $dir, $key, $name ) ) {
		return '';
	}
	return $up['baseurl'] . '/iluhin-covers/' . $name;
}

/** Writes the public copy, at most 1400 px wide, and removes the project's older ones. */
function iluhin_dev_copy_cover( $file, $dir, $key, $name ) {
	if ( ! function_exists( 'IluhinDev\read_file_stream' ) || ! wp_mkdir_p( $dir ) ) {
		return false;
	}
	$tmp = $dir . '/' . wp_generate_password( 12, false ) . '-' . $name;
	try {
		$in = \IluhinDev\read_file_stream( $file );
		$ok = false !== file_put_contents( $tmp, $in ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fclose( $in ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	} catch ( \Throwable $e ) {
		$ok = false; // the card shows without a picture
	}
	if ( ! $ok ) {
		wp_delete_file( $tmp );
		return false;
	}
	$editor = wp_get_image_editor( $tmp );
	if ( ! is_wp_error( $editor ) && $editor->get_size()['width'] > 1400 && ! is_wp_error( $editor->resize( 1400, null ) ) ) {
		$editor->save( $tmp );
	}
	foreach ( (array) glob( "$dir/$key-*" ) as $old ) {
		wp_delete_file( $old );
	}
	return rename( $tmp, "$dir/$name" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}

/** Tick list of the library's projects for the tariff page box. */
function iluhin_dev_picker( $name, $ids ) {
	$items = iluhin_dev_projects();
	echo '<div class="ilu-field is-wide"><span class="ilu-label">Работы из ILUHIN DEV</span>';
	if ( ! $items ) {
		foreach ( $ids as $id ) { // the plugin is off: keep the choice through a save
			printf( '<input type="hidden" name="%s[]" value="%s">', esc_attr( $name ), esc_attr( $id ) );
		}
		echo '<p class="ilu-note">Библиотека пуста или плагин ILUHIN DEV выключен. На странице стоит плашка о новых работах.</p></div>';
		return;
	}
	echo '<div class="ilu-works">';
	foreach ( $items as $id => $item ) {
		$cover = function_exists( 'IluhinDev\cover_url' ) ? \IluhinDev\cover_url( $item ) : '';
		printf(
			'<label class="ilu-works__o"><input type="checkbox" name="%1$s[]" value="%2$s" %3$s>%4$s<span><b>%5$s</b><small>%6$s</small></span></label>',
			esc_attr( $name ),
			esc_attr( $id ),
			checked( in_array( (string) $id, $ids, true ), true, false ),
			$cover ? '<img src="' . esc_url( $cover ) . '" alt="" loading="lazy">' : '<i></i>',
			esc_html( $item['name'] ),
			empty( $item['url'] ) ? 'Без ссылки на демо' : 'Есть демо'
		);
	}
	echo '</div><p class="ilu-note">Отмеченные стоят карточками между «Подробно» и «Отзывы», до 12 штук. Название, описание, обложка и ссылка на демо берутся из плагина. Ничего не отмечено: плашка о том, что новые работы готовятся.</p></div>';
}
