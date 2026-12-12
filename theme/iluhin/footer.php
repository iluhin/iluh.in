<?php
/**
 * Site footer.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_front_page() ) :
	?>
	<footer class="site-foot">
		<span><?php echo esc_html( iluhin_copyright() ); ?></span>
		<?php if ( iluhin_get( 'contact', 'privacy_url' ) ) : ?>
			<a href="<?php echo esc_url( iluhin_url( iluhin_get( 'contact', 'privacy_url' ) ) ); ?>">Политика конфиденциальности</a>
		<?php endif; ?>
	</footer>
<?php endif; ?>
</main>
<div class="toast glass" id="toast" role="status"></div>
<?php wp_footer(); ?>
</body>
</html>
