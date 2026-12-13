<?php
/**
 * Category pills above a works grid: "All" plus every non-empty work category.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$terms = get_terms(
	array(
		'taxonomy'   => 'portfolio_categories',
		'hide_empty' => true,
	)
);
if ( is_wp_error( $terms ) || ! $terms ) {
	return;
}
$all     = is_page() ? get_permalink() : get_post_type_archive_link( 'portfolio' );
$current = is_tax( 'portfolio_categories' ) ? get_queried_object_id() : 0;
?>
<nav class="chips glass lens" aria-label="Категории работ">
	<span class="chips__pill" aria-hidden="true"></span>
	<a class="chips__item" href="<?php echo esc_url( $all ); ?>"<?php echo $current ? '' : ' aria-current="page"'; ?>>Все</a>
	<?php foreach ( $terms as $t ) : ?>
		<a class="chips__item" href="<?php echo esc_url( get_term_link( $t ) ); ?>"<?php echo $current === $t->term_id ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $t->name ); ?> <small><?php echo (int) $t->count; ?></small></a>
	<?php endforeach; ?>
</nav>
