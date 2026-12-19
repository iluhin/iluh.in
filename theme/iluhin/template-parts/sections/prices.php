<?php
/**
 * Pricing panel of the front page: the plans (template-parts/plans.php) in the chosen view.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$s   = iluhin_get( 'prices' );
$all = iluhin_tariffs_page_id();

iluhin_panel_open( 'prices' );
?>
<?php get_template_part( 'template-parts/plans', null, array( 'view' => $s['view'] ) ); ?>
<?php if ( $s['note'] ) : ?>
	<p class="note" data-r><?php echo iluhin_kses_inline( $s['note'], 'inline' ); ?></p>
<?php endif; ?>
<?php if ( $all ) : ?>
	<div class="about__cta" data-r>
		<a class="btn btn--glass glass" href="<?php echo esc_url( get_permalink( $all ) ); ?>">Все о тарифах <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a>
	</div>
<?php endif; ?>
<?php
iluhin_panel_close();
