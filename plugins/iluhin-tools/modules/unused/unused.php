<?php
/**
 * ILUHIN TOOLS module "Неиспользуемые файлы": finds media nobody refers to and files on the disk
 * the media library does not know, and moves them to its own trash, from where they can be restored.
 * It can also keep WordPress from making smaller copies of pictures.
 *
 * Version: 1.4
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

const ILUHIN_UNUSED_META = '_iluhin_trash'; // key of the trash entry, on a media record that is in the trash

// while its files are in the trash, only this module may delete the record: others would take a new file of the same name
add_filter(
	'pre_delete_attachment',
	function ( $check, $post ) {
		return get_post_meta( $post->ID, ILUHIN_UNUSED_META, true ) ? false : $check;
	},
	10,
	2
);

// the module is updated apart from the plugin core, which holds the first description
add_filter(
	'iluhin_tools_modules',
	function ( $modules ) {
		$modules['unused']['desc'] = 'Находит в папке загрузок файлы, которые сайт не использует, и убирает их в корзину. Может запретить уменьшенные копии картинок.';
		return $modules;
	}
);

require __DIR__ . '/inc/sizes.php';
if ( is_admin() || wp_doing_cron() ) {
	require __DIR__ . '/inc/refs.php';
	require __DIR__ . '/inc/scan.php';
	require __DIR__ . '/inc/trash.php';
	require __DIR__ . '/inc/previews.php';
}
if ( is_admin() ) {
	require __DIR__ . '/inc/actions.php';
	require __DIR__ . '/inc/admin.php';
	require __DIR__ . '/inc/trash-screen.php';
	require __DIR__ . '/inc/previews-screen.php';
	require __DIR__ . '/inc/settings-screen.php';
}
