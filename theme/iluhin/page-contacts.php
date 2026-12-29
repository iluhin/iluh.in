<?php
/**
 * Template Name: Контакты
 *
 * A page with the contact ways, social buttons and the request form from the "Контакты" settings,
 * under a header with the contact photo. The page text, if any, follows them.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$s     = iluhin_get( 'contact' );
$photo = iluhin_field_image( 'contact', 'card_image', 'large' );
?>
<article class="ilu-page spage ctpage">
	<header class="cvhero shero">
		<div class="cvhero__text">
			<p class="page-head__kicker"><?php echo esc_html( get_the_title() ); ?></p>
			<h1><?php echo iluhin_kses_inline( $s['card_title'], 'format' ); ?></h1>
		</div>
		<?php if ( $photo ) : ?>
			<figure class="cvhero__photo"><img src="<?php echo esc_url( $photo ); ?>" alt=""></figure>
		<?php endif; ?>
	</header>

	<section class="ctpage__body" id="contact" aria-label="<?php echo esc_attr( wp_strip_all_tags( $s['heading'] ) ); ?>">
		<?php get_template_part( 'template-parts/contact-body' ); ?>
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
</article>
<?php
get_footer();
