<?php
/**
 * Not found.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="ilu-page ilu-page--404">
	<?php get_template_part( 'template-parts/page-head', null, array( 'kicker' => 'Ошибка 404', 'title' => 'Такой страницы нет', 'text' => 'Возможно, она переехала. Начните с главной или загляните в блог.' ) ); ?>
	<p class="about__cta">
		<a class="btn btn--acc" href="<?php echo esc_url( home_url( '/' ) ); ?>">На главную <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a>
		<a class="btn btn--glass glass" href="<?php echo esc_url( iluhin_url( iluhin_get( 'blog', 'all_url' ) ) ); ?>">Блог</a>
	</p>
</div>
<?php
get_footer();
