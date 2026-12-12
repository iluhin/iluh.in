<?php
/**
 * Site footer.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

?>
</main>
<?php // Pinned over the content at the bottom centre, faint until hovered, focused or tapped. ?>
<footer class="site-foot glass" id="siteFoot">
	<span><?php echo esc_html( iluhin_copyright() ); ?></span>
	<?php if ( iluhin_get( 'contact', 'privacy_url' ) ) : ?>
		<span class="foot-dot" aria-hidden="true"></span>
		<a href="<?php echo esc_url( iluhin_url( iluhin_get( 'contact', 'privacy_url' ) ) ); ?>"><span class="foot-full">Политика конфиденциальности</span><span class="foot-short">Конфиденциальность</span></a>
	<?php endif; ?>
</footer>
<?php $c = iluhin_get( 'contact' ); ?>
<?php if ( $c['cookie_on'] && $c['cookie_text'] ) : // shown by main.js until the visitor accepts ?>
	<div class="cookie glass" id="cookie" role="region" aria-label="Уведомление о cookie" hidden>
		<p>
			<?php echo esc_html( $c['cookie_text'] ); ?>
			<?php if ( $c['cookie_link'] && $c['privacy_url'] ) : ?>
				<a href="<?php echo esc_url( iluhin_url( $c['privacy_url'] ) ); ?>"><?php echo esc_html( $c['cookie_link'] ); ?></a>
			<?php endif; ?>
		</p>
		<button type="button" class="btn btn--acc" id="cookieOk"><?php echo esc_html( $c['cookie_btn'] ? $c['cookie_btn'] : 'OK' ); ?></button>
	</div>
<?php endif; ?>
<div class="toast glass" id="toast" role="status"></div>
<?php wp_footer(); ?>
</body>
</html>
