<?php
/**
 * Built-in browser for a work's own archive copy (a ZIP unpacked by ILUHIN TOOLS): a full-screen window with
 * back, forward, reload, the old address, three screen sizes and "open in a tab". The copy runs in a sandboxed
 * frame, so its scripts reach neither this page nor the site's cookies; assets/js/main.js drives it.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$zip  = $args['zip'];
$host = preg_replace( '~^www\.~', '', (string) $args['host'] );
?>
<dialog class="mdl abro" id="archDlg" aria-label="<?php echo esc_attr( 'Архивная копия сайта ' . $host ); ?>" data-src="<?php echo esc_url( $zip['url'] ); ?>" data-base="<?php echo esc_url( $zip['base'] ); ?>" data-host="<?php echo esc_attr( $host ); ?>">
	<div class="abro__win">
		<div class="abro__bar">
			<span class="abro__dots" aria-hidden="true"><i></i><i></i><i></i></span>
			<span class="abro__nav">
				<button type="button" class="abro__btn abro__btn--back" data-ab="back" aria-label="Назад"><?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></button>
				<button type="button" class="abro__btn" data-ab="forward" aria-label="Вперёд"><?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></button>
				<button type="button" class="abro__btn" data-ab="reload" aria-label="Обновить"><?php echo iluhin_icon( 'reload' ); // phpcs:ignore ?></button>
			</span>
			<span class="abro__addr" title="Архивная копия">
				<?php echo iluhin_icon( 'globe' ); // phpcs:ignore ?>
				<span class="abro__url"><b><?php echo esc_html( $host ); ?></b><span data-path>/</span></span>
				<span class="abro__tag"><?php echo esc_html( 'Архив' . ( $args['when'] ? ' · ' . $args['when'] : '' ) ); ?></span>
			</span>
			<span class="abro__dev" role="radiogroup" aria-label="Размер экрана">
				<button type="button" class="abro__btn" data-dev="0" role="radio" aria-checked="true" aria-label="Компьютер"><?php echo iluhin_icon( 'desktop' ); // phpcs:ignore ?></button>
				<button type="button" class="abro__btn" data-dev="820" role="radio" aria-checked="false" aria-label="Планшет"><?php echo iluhin_icon( 'tablet' ); // phpcs:ignore ?></button>
				<button type="button" class="abro__btn" data-dev="390" role="radio" aria-checked="false" aria-label="Телефон"><?php echo iluhin_icon( 'mobile' ); // phpcs:ignore ?></button>
			</span>
			<a class="abro__btn" data-ab="tab" href="<?php echo esc_url( $zip['url'] ); ?>" target="_blank" rel="noopener" aria-label="Открыть в новой вкладке"><?php echo iluhin_icon( 'arrow-up-right' ); // phpcs:ignore ?></a>
			<button type="button" class="abro__btn abro__btn--x" data-close aria-label="Закрыть"><?php echo iluhin_icon( 'x' ); // phpcs:ignore ?></button>
		</div>
		<div class="abro__stage">
			<p class="abro__wait">Загружаю архивную копию…</p>
		</div>
	</div>
</dialog>
