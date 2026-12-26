<?php
/**
 * ILUHIN TOOLS module "Неиспользуемые файлы": finds media nobody refers to and files on the disk
 * the media library does not know. It only shows lists and never deletes anything.
 *
 * Version: 1.0
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

if ( is_admin() ) {
	require __DIR__ . '/inc/refs.php';
	require __DIR__ . '/inc/scan.php';
	require __DIR__ . '/inc/admin.php';
}
