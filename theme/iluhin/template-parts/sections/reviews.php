<?php
/**
 * Reviews panel.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$s = iluhin_get( 'reviews' );
iluhin_panel_open( 'reviews' );
?>
<div class="quotes" tabindex="0" aria-label="Отзывы, листаются вбок">
	<?php foreach ( $s['items'] as $q ) : ?>
		<?php
		$initials = '';
		foreach ( array_slice( preg_split( '/\s+/u', trim( $q['name'] ) ), 0, 2 ) as $part ) {
			$initials .= mb_strtoupper( mb_substr( $part, 0, 1 ) );
		}
		?>
		<figure class="quote glass" data-r>
			<?php echo iluhin_icon( 'quotes', 'quote__mark' ); // phpcs:ignore ?>
			<blockquote><?php echo esc_html( $q['text'] ); ?></blockquote>
			<button type="button" class="quote__more" hidden aria-expanded="false">Читать полностью</button>
			<figcaption>
				<?php $ava = ! empty( $q['photo'] ) ? wp_get_attachment_image_url( (int) $q['photo'], 'thumbnail' ) : ''; ?>
				<?php if ( $ava ) : ?>
					<img class="ava" src="<?php echo esc_url( $ava ); ?>" alt="" width="44" height="44" loading="lazy">
				<?php else : ?>
					<span class="ava" aria-hidden="true"><?php echo esc_html( $initials ); ?></span>
				<?php endif; ?>
				<div><b><?php echo esc_html( $q['name'] ); ?></b><?php if ( $q['company'] ) : ?><em><?php echo esc_html( $q['company'] ); ?></em><?php endif; ?></div>
			</figcaption>
		</figure>
	<?php endforeach; ?>
	<?php if ( $s['cta_title'] && $s['cta_label'] && iluhin_get( 'contact', 'enabled' ) ) : // fills the free cell of the desktop grid ?>
		<div class="quote quote--cta glass" data-r>
			<h4><?php echo esc_html( $s['cta_title'] ); ?></h4>
			<?php if ( $s['cta_text'] ) : ?><p><?php echo esc_html( $s['cta_text'] ); ?></p><?php endif; ?>
			<a class="btn btn--acc" href="#contact" data-plan="Отзыв"><?php echo esc_html( $s['cta_label'] ); ?> <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a>
		</div>
	<?php endif; ?>
</div>
<?php if ( count( $s['items'] ) > 1 ) : ?>
	<div class="quotes__nav">
		<button type="button" class="quotes__btn glass" data-dir="-1" aria-label="Предыдущий отзыв"><?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></button>
		<span class="quotes__count" aria-hidden="true"><b>1</b> / <?php echo count( $s['items'] ); ?></span>
		<button type="button" class="quotes__btn glass" data-dir="1" aria-label="Следующий отзыв"><?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></button>
	</div>
<?php endif; ?>
<?php
iluhin_panel_close();
