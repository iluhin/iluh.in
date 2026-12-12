<?php
/**
 * Experience panel.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$s = iluhin_get( 'path' );
iluhin_panel_open( 'path' );
?>
<ol class="roles">
	<?php foreach ( $s['roles'] as $r ) : ?>
		<li data-r>
			<span class="num"><?php echo esc_html( $r['year'] ); ?></span>
			<div><h4><?php echo esc_html( $r['title'] ); ?></h4><?php if ( $r['text'] ) : ?><p><?php echo esc_html( $r['text'] ); ?></p><?php endif; ?></div>
		</li>
	<?php endforeach; ?>
</ol>
<?php if ( $s['link_label'] && $s['link_url'] ) : ?>
	<p class="more" data-r><a class="link" href="<?php echo esc_url( iluhin_url( $s['link_url'] ) ); ?>"><?php echo esc_html( $s['link_label'] ); ?> <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a></p>
<?php endif; ?>
<?php
iluhin_panel_close();
