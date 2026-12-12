<?php
/**
 * Pricing panel: each plan button preselects the form topic.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$s = iluhin_get( 'prices' );
iluhin_panel_open( 'prices' );
?>
<div class="prices">
	<?php foreach ( $s['plans'] as $p ) : ?>
		<article class="price glass<?php echo $p['featured'] ? ' price--pro' : ''; ?>" data-r>
			<h4><?php echo esc_html( $p['name'] ); ?></h4>
			<b><?php echo esc_html( $p['price'] ); ?></b>
			<ul>
				<?php
				foreach ( preg_split( '/\R/u', $p['features'] ) as $line ) :
					$line = trim( $line );
					$off  = '-' === substr( $line, 0, 1 ); // a leading minus marks an item the plan does not include
					$line = ltrim( $line, '- ' );
					if ( '' === $line ) {
						continue;
					}
					?>
					<li<?php echo $off ? ' class="is-off"' : ''; ?>><?php echo $off ? '<del>' . esc_html( $line ) . '</del><span class="screen-reader-text"> (не входит)</span>' : esc_html( $line ); ?></li>
				<?php endforeach; ?>
			</ul>
			<?php if ( $s['button'] && iluhin_get( 'contact', 'enabled' ) ) : ?>
				<a class="btn <?php echo $p['featured'] ? 'btn--acc' : 'btn--glass glass'; ?>" href="#contact" data-plan="<?php echo esc_attr( $p['name'] ); ?>"><?php echo esc_html( $s['button'] ); ?></a>
			<?php endif; ?>
		</article>
	<?php endforeach; ?>
</div>
<?php if ( $s['note'] ) : ?>
	<p class="note" data-r><?php echo esc_html( $s['note'] ); ?></p>
<?php endif; ?>
<?php
iluhin_panel_close();
