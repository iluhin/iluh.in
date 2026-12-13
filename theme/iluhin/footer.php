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
<?php
// A small "©" chip; the full line opens on a deliberate hover (after a pause), on focus or on a tap,
// so a passing pointer never lands on the privacy link by accident. With the bottom dock it moves to the right edge.
?>
<footer class="site-foot" id="siteFoot">
	<button type="button" class="site-foot__chip glass" aria-expanded="false" aria-controls="siteFootFull" aria-label="<?php echo esc_attr( iluhin_copyright() ); ?>">©</button>
	<div class="site-foot__full glass" id="siteFootFull">
		<span><?php echo esc_html( iluhin_copyright() ); ?></span>
		<span class="foot-ver" title="Версия сайта">v<?php echo esc_html( ILUHIN_VERSION ); ?></span>
		<?php if ( iluhin_get( 'contact', 'privacy_url' ) ) : ?>
			<span class="foot-dot" aria-hidden="true"></span>
			<a href="<?php echo esc_url( iluhin_url( iluhin_get( 'contact', 'privacy_url' ) ) ); ?>"><span class="foot-full">Политика конфиденциальности</span><span class="foot-short">Конфиденциальность</span></a>
		<?php endif; ?>
	</div>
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
<?php
$wip = iluhin_get( 'look', 'wip' );
if ( 'off' === $wip && isset( $_GET['wip'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- read-only preview switch
	$wip = 'dev';
}
?>
<?php if ( 'off' !== $wip ) : // main.js lands the stamp mid-screen on the first visit of a session ?>
	<div class="wip" id="wip" data-state="seal">
		<button type="button" class="wip__stamp" aria-expanded="false" aria-controls="wipNote"><span>Сайт</span><b><?php echo 'updating' === $wip ? 'обновляется' : 'в разработке'; ?></b></button>
		<p class="wip__note glass" id="wipNote"><?php echo esc_html( iluhin_get( 'look', 'wip_text' ) ); ?></p>
	</div>
<?php endif; ?>
<div class="toast glass" id="toast" role="status"></div>
<?php wp_footer(); ?>
</body>
</html>
