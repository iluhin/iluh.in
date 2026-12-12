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
<div class="quotes">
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
			<figcaption>
				<span class="ava" aria-hidden="true"><?php echo esc_html( $initials ); ?></span>
				<div><b><?php echo esc_html( $q['name'] ); ?></b><?php if ( $q['company'] ) : ?><em><?php echo esc_html( $q['company'] ); ?></em><?php endif; ?></div>
			</figcaption>
		</figure>
	<?php endforeach; ?>
</div>
<?php
iluhin_panel_close();
