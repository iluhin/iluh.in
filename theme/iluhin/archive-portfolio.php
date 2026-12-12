<?php
/**
 * Works archive (/portfolio/).
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="ilu-page">
	<?php get_template_part( 'template-parts/page-head', null, array( 'title' => 'Работы' ) ); ?>
	<?php get_template_part( 'template-parts/works-filter' ); ?>
	<?php get_template_part( 'template-parts/works-grid' ); ?>
</div>
<?php
get_footer();
