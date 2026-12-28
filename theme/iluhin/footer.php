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
	<button type="button" class="site-foot__chip glass" aria-expanded="false" aria-controls="siteFootFull" aria-label="<?php echo esc_attr( wp_strip_all_tags( iluhin_copyright() ) ); ?>"><?php echo esc_html( iluhin_get( 'contact', 'chip' ) ? iluhin_get( 'contact', 'chip' ) : '©' ); ?></button>
	<div class="site-foot__full glass" id="siteFootFull">
		<span><?php echo iluhin_kses_inline( iluhin_copyright() ); ?></span>
		<span class="foot-ver" title="Версия сайта">v<?php echo esc_html( ILUHIN_VERSION ); ?></span>
		<?php if ( iluhin_get( 'contact', 'privacy_url' ) ) : ?>
			<span class="foot-dot" aria-hidden="true"></span>
			<a href="<?php echo esc_url( iluhin_url( iluhin_get( 'contact', 'privacy_url' ) ) ); ?>"><span class="foot-full">Политика конфиденциальности</span><span class="foot-short">Конфиденциальность</span></a>
		<?php endif; ?>
	</div>
</footer>
<?php
// Neighbours for the left and right arrow keys, with a hint in the manner of the front page (assets/js/main.js).
$near = is_singular( array( 'post', 'portfolio' ) ) && iluhin_get( 'look', 'arrows' ) ? array_filter( array( 'prev' => get_previous_post(), 'next' => get_next_post() ) ) : array();
?>
<?php if ( $near ) : ?>
	<div class="shint shint--keys glass" aria-hidden="true"<?php foreach ( $near as $side => $near_post ) { printf( ' data-%s="%s"', esc_attr( $side ), esc_url( get_permalink( $near_post ) ) ); } ?>>
		<?php foreach ( $near as $side => $near_post ) : ?>
			<kbd class="shint__key shint__key--<?php echo esc_attr( $side ); ?>"><?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></kbd>
		<?php endforeach; ?>
		<span class="shint__t">Листайте стрелками</span>
	</div>
<?php endif; ?>
<?php $c = iluhin_get( 'contact' ); ?>
<?php if ( $c['cookie_on'] && $c['cookie_text'] ) : // shown by main.js until the visitor accepts ?>
	<div class="cnote glass" id="cnote" role="region" aria-label="Уведомление о файлах" hidden>
		<p>
			<?php echo iluhin_kses_inline( $c['cookie_text'], 'inline' ); ?>
			<?php if ( $c['cookie_link'] && $c['privacy_url'] ) : ?>
				<a href="<?php echo esc_url( iluhin_url( $c['privacy_url'] ) ); ?>"><?php echo iluhin_kses_inline( $c['cookie_link'], 'format' ); ?></a>
			<?php endif; ?>
		</p>
		<button type="button" class="btn btn--acc" id="cnoteOk"><?php echo iluhin_kses_inline( $c['cookie_btn'] ? $c['cookie_btn'] : 'OK', 'format' ); ?></button>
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
		<p class="wip__note glass" id="wipNote"><?php echo iluhin_kses_inline( iluhin_get( 'look', 'wip_text' ) ); ?></p>
	</div>
<?php endif; ?>
<?php if ( iluhin_work_dialog_needed() ) : // filled from the clicked card by main.js ?>
	<dialog class="mdl mdl--work" id="workDlg" aria-labelledby="workDlgTitle">
		<div class="mdl__in glass">
			<button type="button" class="mdl__x glass" data-close aria-label="Закрыть"><?php echo iluhin_icon( 'x' ); // phpcs:ignore ?></button>
			<figure class="wdlg__media">
				<div class="wdlg__pic"></div>
				<span class="wdlg__count glass" aria-live="polite"></span>
				<button type="button" class="wdlg__step wdlg__step--prev glass" data-step="-1" aria-label="Предыдущая работа"><?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></button>
				<button type="button" class="wdlg__step wdlg__step--next glass" data-step="1" aria-label="Следующая работа"><?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></button>
				<div class="wdlg__thumbs glass" role="group" aria-label="Фото работы" hidden></div>
				<a class="wdlg__site glass" href="#" target="_blank" rel="noopener" hidden><?php echo iluhin_icon( 'globe' ); // phpcs:ignore ?><span></span><?php echo iluhin_icon( 'arrow-up-right' ); // phpcs:ignore ?></a>
			</figure>
			<div class="wdlg__body">
				<div class="wdlg__main">
					<small class="work__cat wdlg__cat"></small>
					<h2 class="wdlg__title" id="workDlgTitle"></h2>
					<div class="wdlg__text"></div>
				</div>
				<div class="wdlg__side">
					<div class="wdlg__info"></div>
					<div class="wdlg__acts">
						<a class="btn btn--acc wdlg__go" href="#">Подробнее <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a>
						<a class="btn btn--glass glass wdlg__ask" href="#discuss">Хочу похожий</a>
					</div>
				</div>
			</div>
		</div>
	</dialog>
<?php endif; ?>
<?php // "Discuss" popup: tariff buttons, #discuss links in any text and the [ilu_discuss] shortcode open it. ?>
<dialog class="mdl mdl--ask" id="discussDlg" aria-labelledby="discussTitle">
	<div class="mdl__in glass">
		<button type="button" class="mdl__x glass" data-close aria-label="Закрыть"><?php echo iluhin_icon( 'x' ); // phpcs:ignore ?></button>
		<div class="ask__head">
			<h2 class="ask__title" id="discussTitle"><?php echo iluhin_kses_inline( iluhin_get( 'contact', 'ask_title' ), 'format' ); ?></h2>
			<?php if ( iluhin_get( 'contact', 'ask_text' ) ) : ?>
				<p class="ask__text"><?php echo iluhin_kses_inline( iluhin_get( 'contact', 'ask_text' ), 'inline' ); ?></p>
			<?php endif; ?>
		</div>
		<?php get_template_part( 'template-parts/contact-form', null, array( 'id' => 'askForm', 'free_topic' => true ) ); ?>
		<div class="ask__done" hidden>
			<span class="ask__ok"><?php echo iluhin_icon( 'check' ); // phpcs:ignore ?></span>
			<h2 class="ask__title" tabindex="-1">Заявка отправлена</h2>
			<p class="ask__text"></p>
			<button type="button" class="btn btn--glass glass" data-close>Закрыть</button>
		</div>
	</div>
</dialog>
<?php $iluhin_doc = iluhin_privacy_page(); ?>
<?php if ( $iluhin_doc ) : // privacy policy links open it here; main.js loads the text on first open ?>
	<dialog class="mdl mdl--doc" id="docDlg" aria-labelledby="docTitle">
		<div class="mdl__in glass">
			<button type="button" class="mdl__x glass" data-close aria-label="Закрыть"><?php echo iluhin_icon( 'x' ); // phpcs:ignore ?></button>
			<button type="button" class="doc__back" hidden><?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?> Назад</button>
			<h2 class="ask__title doc__title" id="docTitle" tabindex="-1"><?php echo esc_html( get_the_title( $iluhin_doc ) ); ?></h2>
			<div class="doc__body prose" aria-live="polite"><p class="doc__wait">Загружаю текст…</p></div>
			<p class="doc__foot"><a href="<?php echo esc_url( get_permalink( $iluhin_doc ) ); ?>">Открыть отдельной страницей <?php echo iluhin_icon( 'arrow-up-right' ); // phpcs:ignore ?></a></p>
		</div>
	</dialog>
<?php endif; ?>
<div class="toast glass" id="toast" role="status"></div>
<?php wp_footer(); ?>
</body>
</html>
