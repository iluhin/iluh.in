<?php
/**
 * Not found. Texts and one of five looks (or a random one) come from «Мой сайт» → «Страница 404»; ?nf=lens previews a look.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$nf    = iluhin_get( 'notfound' );
$looks = iluhin_schema()['notfound']['fields']['style']['options'];
$ask   = isset( $_GET['nf'] ) ? sanitize_key( wp_unslash( $_GET['nf'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- read-only preview switch
$style = isset( $looks[ $ask ] ) ? $ask : $nf['style'];
if ( 'random' === $style ) {
	unset( $looks['random'] );
	$style = array_rand( $looks );
}
$blog  = $nf['cta2_url'] ? $nf['cta2_url'] : iluhin_get( 'blog', 'all_url' );

get_header();
?>
<div class="ilu-page ilu-page--404">
	<section class="nf nf--<?php echo esc_attr( $style ); ?>">
		<?php get_template_part( 'template-parts/notfound-art', null, array( 'style' => $style ) ); ?>
		<div class="nf__text page-head">
			<div class="nf__head up" style="--d:1">
				<?php if ( $nf['kicker'] ) : ?>
					<p class="page-head__kicker"><?php echo esc_html( $nf['kicker'] ); ?></p>
				<?php endif; ?>
				<h1><?php echo iluhin_kses_inline( $nf['heading'], 'format' ); ?></h1>
			</div>
			<div class="nf__side up" style="--d:2">
				<?php if ( $nf['lead'] ) : ?>
					<p class="lead"><?php echo iluhin_kses_inline( $nf['lead'], 'inline' ); ?></p>
				<?php endif; ?>
				<?php if ( $nf['cta'] || $nf['cta2'] ) : ?>
					<p class="about__cta">
						<?php if ( $nf['cta'] ) : ?>
							<a class="btn btn--acc" href="<?php echo esc_url( iluhin_url( $nf['cta_url'] ? $nf['cta_url'] : '/' ) ); ?>"><?php echo iluhin_kses_inline( $nf['cta'], 'format' ); ?> <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a>
						<?php endif; ?>
						<?php if ( $nf['cta2'] ) : ?>
							<a class="btn btn--glass glass" href="<?php echo esc_url( iluhin_url( $blog ) ); ?>"><?php echo iluhin_kses_inline( $nf['cta2'], 'format' ); ?></a>
						<?php endif; ?>
					</p>
				<?php endif; ?>
				<?php echo $nf['search'] ? iluhin_search_form( 'glass' ) : ''; // phpcs:ignore -- escaped inside ?>
			</div>
		</div>
	</section>
</div>
<?php
get_footer();
