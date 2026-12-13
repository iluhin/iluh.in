<?php
/**
 * One job in the experience list. Args: role (row of the "Места работы" repeater),
 * full (true on the resume page: the whole text, no "Развернуть").
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$r    = wp_parse_args( $args['role'], array( 'year' => '', 'title' => '', 'text' => '', 'logo' => 0 ) );
$full = ! empty( $args['full'] );
$logo = $r['logo'] ? wp_get_attachment_image( (int) $r['logo'], 'thumbnail', false, array( 'class' => 'roles__img', 'alt' => '', 'loading' => 'lazy' ) ) : '';
?>
<li data-r>
	<span class="num"><?php echo esc_html( $r['year'] ); ?></span>
	<div class="roles__body">
		<div class="roles__head">
			<span class="roles__logo<?php echo $logo ? ' has-img' : ''; ?>" aria-hidden="true"><?php echo $logo ? $logo : esc_html( iluhin_monogram( $r['title'] ) ); // phpcs:ignore -- wp_get_attachment_image is safe ?></span>
			<h4><?php echo esc_html( $r['title'] ); ?></h4>
		</div>
		<?php if ( $r['text'] ) : ?>
			<div class="roles__text<?php echo $full ? '' : ' is-clamped'; ?>"><?php echo wp_kses_post( wpautop( esc_html( $r['text'] ) ) ); ?></div>
			<?php if ( ! $full ) : // main.js shows it only when the text is longer than the clamp ?>
				<button type="button" class="roles__more" aria-expanded="false" hidden>Развернуть</button>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</li>
