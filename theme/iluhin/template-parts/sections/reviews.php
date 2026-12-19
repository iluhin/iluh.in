<?php
/**
 * Reviews panel: one review at a time, the authors' faces switch between them.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$s     = iluhin_get( 'reviews' );
$items = array_values( $s['items'] );
iluhin_panel_open( 'reviews' );

?>
<div class="quotes quotes--<?php echo esc_attr( $s['view'] ); ?>" tabindex="0" aria-label="Отзывы, листаются вбок" data-r>
	<?php foreach ( $items as $q ) : ?>
		<figure class="quote glass">
			<?php echo iluhin_icon( 'quotes', 'quote__mark' ); // phpcs:ignore ?>
			<blockquote><?php echo iluhin_kses_inline( $q['text'], 'inline' ); ?></blockquote>
			<button type="button" class="quote__more" hidden aria-expanded="false">Читать полностью</button>
			<figcaption>
				<?php echo iluhin_face( $q, 52 ); // phpcs:ignore ?>
				<div><b><?php echo esc_html( $q['name'] ); ?></b><?php if ( $q['company'] ) : ?><em><?php echo iluhin_kses_inline( $q['company'], 'format' ); ?></em><?php endif; ?></div>
			</figcaption>
		</figure>
	<?php endforeach; ?>
</div>
<?php if ( count( $items ) > 1 ) : ?>
	<div class="quotes__nav" data-r>
		<div class="quotes__faces">
			<?php foreach ( $items as $i => $q ) : ?>
				<button type="button" class="quotes__face" data-i="<?php echo (int) $i; ?>" aria-label="Отзыв: <?php echo esc_attr( $q['name'] ); ?>"<?php echo 0 === $i ? ' aria-current="true"' : ''; ?>><?php echo iluhin_face( $q, 44 ); // phpcs:ignore ?></button>
			<?php endforeach; ?>
		</div>
		<div class="quotes__arrows">
			<button type="button" class="quotes__btn glass" data-dir="-1" aria-label="Предыдущий отзыв"><?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></button>
			<button type="button" class="quotes__btn glass" data-dir="1" aria-label="Следующий отзыв"><?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></button>
		</div>
	</div>
<?php endif; ?>
<?php if ( $s['cta_title'] && $s['cta_label'] && iluhin_get( 'contact', 'enabled' ) ) : ?>
	<div class="quotes-cta" data-r>
		<div>
			<h4><?php echo iluhin_kses_inline( $s['cta_title'], 'format' ); ?></h4>
			<?php if ( $s['cta_text'] ) : ?><p><?php echo iluhin_kses_inline( $s['cta_text'], 'inline' ); ?></p><?php endif; ?>
		</div>
		<a class="btn btn--acc" href="#contact" data-plan="Отзыв"><?php echo iluhin_kses_inline( $s['cta_label'], 'format' ); ?> <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a>
	</div>
<?php endif; ?>
<?php
iluhin_panel_close();
