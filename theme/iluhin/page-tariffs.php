<?php
/**
 * Template Name: Тарифы
 *
 * The /tariffs/ page: header with a photo, all plans in the view chosen in the settings
 * ("Вид страницы «Тарифы»", also in the page editor), the page text, if any, and a closing
 * call to action. One plan has its own template, page-tariff.php.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$s     = iluhin_get( 'prices' );
$photo = (int) $s['page_photo'] > 0 ? iluhin_image( $s['page_photo'], 'large' ) : iluhin_field_image( 'prices', 'card_image', 'large' );
?>
<article class="ilu-page spage tfpage">
	<header class="cvhero shero">
		<div class="cvhero__text">
			<p class="page-head__kicker"><?php echo esc_html( get_the_title() ); ?></p>
			<h1><?php echo iluhin_kses_inline( $s['card_title'], 'format' ); ?></h1>
			<?php if ( $s['page_lead'] ) : ?>
				<p class="cvhero__role"><?php echo iluhin_kses_inline( $s['page_lead'], 'inline' ); ?></p>
			<?php endif; ?>
			<div class="cvhero__acts">
				<a class="btn btn--acc" href="#plans">Выбрать тариф</a>
				<a class="btn btn--glass glass" href="#discuss" data-discuss="Помощь с выбором тарифа">Помочь с выбором</a>
			</div>
		</div>
		<?php if ( $photo ) : ?>
			<figure class="cvhero__photo"><img src="<?php echo esc_url( $photo ); ?>" alt=""></figure>
		<?php endif; ?>
	</header>

	<section class="tfpage__plans" id="plans" aria-label="Все тарифы">
		<?php get_template_part( 'template-parts/plans', null, array( 'view' => $s['page_view'], 'wide' => true ) ); ?>
	</section>

	<?php
	while ( have_posts() ) {
		the_post();
		if ( '' !== trim( get_the_content() ) ) {
			echo '<section class="cvs cvs--free"><div class="cvs__body prose">';
			the_content();
			echo '</div></section>';
		}
	}
	?>

	<section class="tcta glass" data-r>
		<div>
			<h2>Не нашли подходящий?</h2>
			<p><?php echo iluhin_kses_inline( $s['note'] ? $s['note'] : 'Опишите задачу, предложу состав и сроки.' ); ?></p>
		</div>
		<a class="btn btn--acc" href="#discuss" data-discuss="Тариф под задачу">Обсудить задачу <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a>
	</section>
</article>
<?php
get_footer();
