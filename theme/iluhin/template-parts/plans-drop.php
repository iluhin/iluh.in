<?php
/**
 * The plans as one card with a switch on top. What only some plans include lies on the list as
 * chips; on a smaller plan the chips it lacks fall off into a tray beside the card (a pile under it
 * where there is no room), a click on one opens the plan that has it. Moves are in main.js, [data-drop].
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$s     = iluhin_get( 'prices' );
$plans = array_values( (array) $s['plans'] );
if ( ! $plans ) {
	return;
}
$open = (int) array_search( true, array_map( static fn( $p ) => ! empty( $p['featured'] ), $plans ), true ); // starts on the highlighted plan
$rows = array(); // item => indexes of the plans that include it
$vals = array(); // item => plan index => value, only for items with values
foreach ( $plans as $i => $p ) {
	foreach ( iluhin_plan_items( $p ) as $it ) {
		$rows += array( $it[0] => array() );
		if ( $it[1] ) {
			$rows[ $it[0] ][] = $i;
			if ( '' !== $it[2] ) {
				$vals[ $it[0] ][ $i ] = $it[2];
			}
		}
	}
}
/** The value of an item in one plan; main.js swaps it when the plan changes. */
$value = static function ( $item, $plan ) use ( $vals ) {
	if ( empty( $vals[ $item ] ) ) {
		return '';
	}
	$now = isset( $vals[ $item ][ $plan ] ) ? $vals[ $item ][ $plan ] : '';
	return sprintf( ' <b class="pval" data-vals="%s">%s</b>', esc_attr( wp_json_encode( (object) $vals[ $item ], JSON_UNESCAPED_UNICODE ) ), esc_html( $now ) );
};
$chip = static function ( $k, $item, $in ) use ( $plans, $open, $value ) {
	$from = $plans[ $in[0] ]['name'];
	$has  = in_array( $open, $in, true );
	printf(
		'<button type="button" class="pdrop__chip" data-k="%d" data-in="%s"%s><span class="pdrop__dot">%s%s</span><span class="pdrop__label">%s%s</span><em>%s</em></button>',
		(int) $k,
		esc_attr( implode( ',', $in ) ),
		$has ? ' disabled' : '',
		iluhin_icon( 'check' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		iluhin_icon( 'plus' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		esc_html( $item ),
		$value( $item, $has ? $open : $in[0] ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside
		esc_html( $from )
	);
};
$some = array_filter( $rows, static fn( $in ) => $in && count( $in ) < count( $plans ) ); // chips: in some plans, not in all
$left = array_filter( $some, static fn( $in ) => ! in_array( $open, $in, true ) );
$keys = array_flip( array_keys( $rows ) );
?>
<div class="pdrop" data-drop data-r>
	<div class="pdrop__in">
		<div class="pdrop__card glass">
			<?php if ( count( $plans ) > 1 ) : ?>
				<div class="pdrop__tabs" role="tablist" aria-label="Тарифы">
					<span class="pdrop__pill" aria-hidden="true"></span>
					<?php foreach ( $plans as $i => $p ) : ?>
						<button type="button" role="tab" id="drop-tab-<?php echo (int) $i; ?>" aria-controls="drop-panel" aria-selected="<?php echo $i === $open ? 'true' : 'false'; ?>"<?php echo $i === $open ? '' : ' tabindex="-1"'; ?>><?php echo esc_html( $p['name'] ); ?></button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<div id="drop-panel"<?php echo count( $plans ) > 1 ? ' role="tabpanel" aria-labelledby="drop-tab-' . (int) $open . '"' : ''; ?>>
				<div class="pdrop__prices" style="--at:<?php echo (int) $open; ?>">
					<?php foreach ( $plans as $i => $p ) : ?>
						<b style="--i:<?php echo (int) $i; ?>"<?php echo $i === $open ? '' : ' aria-hidden="true"'; ?>><?php echo esc_html( $p['price'] ); ?></b>
					<?php endforeach; ?>
				</div>
				<ul class="pdrop__rows">
					<?php foreach ( $rows as $item => $in ) : ?>
						<li>
							<?php if ( count( $in ) === count( $plans ) ) : ?>
								<span class="pdrop__base"><?php echo iluhin_icon( 'check' ); // phpcs:ignore ?><span class="pdrop__label"><?php echo esc_html( $item ) . $value( $item, $open ); // phpcs:ignore -- escaped inside ?></span></span>
							<?php else : ?>
								<span class="pdrop__off"<?php echo in_array( $open, $in, true ) ? ' aria-hidden="true"' : ''; ?>><i></i><?php echo esc_html( $item ); ?><span class="screen-reader-text"> (не входит)</span></span>
								<?php
								if ( in_array( $open, $in, true ) ) {
									$chip( $keys[ $item ], $item, $in );
								}
								?>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
				<?php foreach ( $plans as $i => $p ) : ?>
					<?php $page_id = iluhin_plan_page_id( $p ); ?>
					<div class="pdrop__acts"<?php echo $i === $open ? '' : ' hidden'; ?>>
						<?php if ( $s['button'] ) : ?>
							<a class="btn btn--acc" href="#discuss" data-discuss="<?php echo esc_attr( $p['name'] ); ?>" aria-label="<?php echo esc_attr( wp_strip_all_tags( $s['button'] ) . ': ' . $p['name'] ); ?>"><?php echo iluhin_kses_inline( $s['button'], 'format' ); // phpcs:ignore ?></a>
						<?php endif; ?>
						<?php if ( $page_id ) : ?>
							<a class="btn btn--glass glass" href="<?php echo esc_url( get_permalink( $page_id ) ); ?>">Подробнее<span class="screen-reader-text"> о тарифе «<?php echo esc_html( $p['name'] ); ?>»</span></a>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php if ( $some ) : ?>
			<div class="pdrop__side">
				<div class="pdrop__pile" role="group" aria-label="Не входит в тариф">
					<?php
					foreach ( array_reverse( $left, true ) as $item => $in ) {
						$chip( $keys[ $item ], $item, $in );
					}
					?>
				</div>
				<p class="pdrop__bar" aria-live="polite">
					<span data-all<?php echo $left ? ' hidden' : ''; ?>>В этом тарифе есть всё из списка.</span>
					<span data-left<?php echo $left ? '' : ' hidden'; ?>>Не вошло пунктов: <b><?php echo count( $left ); ?></b>. Нажмите на любой, чтобы добавить.</span>
				</p>
			</div>
		<?php endif; ?>
	</div>
</div>
