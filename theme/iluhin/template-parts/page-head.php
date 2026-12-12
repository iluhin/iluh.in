<?php
/**
 * Inner page heading. Args: title, kicker (optional), text (optional).
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$args = wp_parse_args( $args, array( 'title' => '', 'kicker' => '', 'text' => '' ) );
?>
<header class="page-head in">
	<?php if ( $args['kicker'] ) : ?>
		<p class="page-head__kicker"><?php echo esc_html( $args['kicker'] ); ?></p>
	<?php endif; ?>
	<h1><?php echo esc_html( $args['title'] ); ?></h1>
	<?php if ( $args['text'] ) : ?>
		<p class="lead"><?php echo esc_html( $args['text'] ); ?></p>
	<?php endif; ?>
</header>
