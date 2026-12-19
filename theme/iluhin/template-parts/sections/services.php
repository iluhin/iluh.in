<?php
/**
 * Services panel with counters.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$s = iluhin_get( 'services' );
iluhin_panel_open( 'services' );
?>
<ul class="svc">
	<?php foreach ( $s['items'] as $it ) : ?>
		<li data-r>
			<span class="svc__i"><?php echo iluhin_icon( $it['icon'] ); // phpcs:ignore ?></span>
			<div>
				<h4><?php echo iluhin_kses_inline( $it['title'], 'format' ); ?></h4>
				<?php if ( $it['text'] ) : ?><p><?php echo iluhin_kses_inline( $it['text'], 'inline' ); ?></p><?php endif; ?>
				<?php if ( $it['price'] ) : ?><small><?php echo esc_html( $it['price'] ); ?></small><?php endif; ?>
			</div>
		</li>
	<?php endforeach; ?>
</ul>
<?php if ( $s['stats'] ) : ?>
	<?php if ( $s['stats_title'] ) : ?>
		<p class="sub" data-r><?php echo iluhin_kses_inline( $s['stats_title'], 'format' ); ?></p>
	<?php endif; ?>
	<div class="stats" data-r>
		<?php foreach ( $s['stats'] as $st ) : ?>
			<div><b><?php echo esc_html( isset( $st['prefix'] ) ? $st['prefix'] : '' ); ?><span data-count="<?php echo (int) $st['number']; ?>">0</span><?php echo esc_html( isset( $st['suffix'] ) ? $st['suffix'] : '' ); ?></b><span><?php echo iluhin_kses_inline( $st['label'], 'format' ); ?></span></div>
		<?php endforeach; ?>
	</div>
<?php endif; ?>
<?php if ( $s['btn_label'] && $s['btn_url'] ) : ?>
	<div class="about__cta" data-r>
		<a class="btn btn--glass glass" href="<?php echo esc_url( iluhin_url( $s['btn_url'] ) ); ?>"><?php echo iluhin_kses_inline( $s['btn_label'], 'format' ); ?> <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a>
	</div>
<?php endif; ?>
<?php
iluhin_panel_close();
