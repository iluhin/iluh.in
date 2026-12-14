<?php
/**
 * Pricing panel in one of three views: a comparison table (rows are the items of all
 * plans), plan cards with their own lists, or a plan per row. A leading minus in a
 * plan's list means the plan lacks that item. Each plan button preselects the form topic.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$s     = iluhin_get( 'prices' );
$plans = (array) $s['plans'];
$rows  = array(); // item => array( plan index => included )
foreach ( $plans as $i => $p ) {
	foreach ( iluhin_plan_items( $p ) as $it ) {
		$rows[ $it[0] ][ $i ] = $it[1];
	}
}
$buttons = (bool) $s['button']; // the popup form works even with the Contacts section hidden

iluhin_panel_open( 'prices' );
?>
<?php if ( in_array( $s['view'], array( 'cards', 'rows' ), true ) ) : ?>
	<ul class="pplans pplans--<?php echo esc_attr( $s['view'] ); ?>" style="--cols:<?php echo (int) ( 4 === count( $plans ) ? 2 : min( 3, max( 1, count( $plans ) ) ) ); // four read best as two by two ?>" data-r>
		<?php $prev = null; ?>
		<?php foreach ( $plans as $p ) : ?>
			<?php
			$page_id = iluhin_plan_page_id( $p );
			$items   = iluhin_plan_items( $p );
			$base    = '';
			if ( 'rows' === $s['view'] ) {
				// a row shows what this plan adds to the one above it, not the whole list again
				$had   = $prev ? array_column( array_filter( iluhin_plan_items( $prev ), fn( $it ) => $it[1] ), 0 ) : array();
				$items = array_filter( $items, fn( $it ) => $it[1] && ! in_array( $it[0], $had, true ) );
				$base  = $had ? $prev['name'] : '';
			}
			$prev = $p;
			?>
			<li class="pplan glass<?php echo $p['featured'] ? ' is-pro' : ''; ?>">
				<div class="pplan__head">
					<span class="ptable__name"><?php echo esc_html( $p['name'] ); ?></span>
					<b class="pplan__price"><?php echo esc_html( $p['price'] ); ?></b>
				</div>
				<ul class="pplan__items">
					<?php if ( $base ) : ?>
						<li class="is-base"><?php echo esc_html( 'Всё из «' . $base . '»' ); ?></li>
					<?php endif; ?>
					<?php foreach ( $items as $it ) : ?>
						<li class="<?php echo $it[1] ? '' : 'is-off'; ?>"><?php echo $it[1] ? iluhin_icon( 'check' ) : '<span class="ptable__no" aria-hidden="true"></span>'; // phpcs:ignore ?><?php echo esc_html( $it[0] ); ?><?php echo $it[1] ? '' : '<span class="screen-reader-text"> (не входит)</span>'; ?></li>
					<?php endforeach; ?>
				</ul>
				<?php if ( $buttons || $page_id ) : ?>
					<div class="pplan__acts">
						<?php if ( $buttons ) : ?>
							<a class="btn <?php echo $p['featured'] ? 'btn--acc' : 'btn--glass glass'; ?>" href="#discuss" data-discuss="<?php echo esc_attr( $p['name'] ); ?>" aria-label="<?php echo esc_attr( $s['button'] . ': ' . $p['name'] ); ?>"><?php echo esc_html( $s['button'] ); ?></a>
						<?php endif; ?>
						<?php if ( $page_id ) : ?>
							<a class="ptable__more" href="<?php echo esc_url( get_permalink( $page_id ) ); ?>">Подробнее<span class="screen-reader-text"> о тарифе «<?php echo esc_html( $p['name'] ); ?>»</span></a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
<?php else : ?>
<?php if ( count( $plans ) > 1 ) : // phones show one plan at a time, the tabs switch between them ?>
	<div class="ptable__tabs glass lens" data-r>
		<span class="ptable__pill" aria-hidden="true"></span>
		<?php foreach ( $plans as $i => $p ) : ?>
			<button type="button" class="ptable__tab"<?php echo 0 === $i ? ' aria-current="true"' : ''; ?>><?php echo esc_html( $p['name'] ); ?></button>
		<?php endforeach; ?>
	</div>
<?php endif; ?>
<div class="ptable" data-r tabindex="0" role="region" aria-label="Сравнение тарифов, таблица листается вбок" style="--n:<?php echo (int) count( $plans ); ?>">
	<table>
		<thead>
			<tr>
				<td></td>
				<?php foreach ( $plans as $p ) : ?>
					<th scope="col"<?php echo $p['featured'] ? ' class="is-pro"' : ''; ?>>
						<span class="ptable__name"><?php echo esc_html( $p['name'] ); ?></span>
						<b class="ptable__price"><?php echo esc_html( $p['price'] ); ?></b>
						<?php $page_id = iluhin_plan_page_id( $p ); ?>
						<?php if ( $page_id ) : ?>
							<a class="ptable__more" href="<?php echo esc_url( get_permalink( $page_id ) ); ?>">Подробнее<span class="screen-reader-text"> о тарифе «<?php echo esc_html( $p['name'] ); ?>»</span></a>
						<?php endif; ?>
					</th>
				<?php endforeach; ?>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $rows as $item => $has ) : ?>
				<tr>
					<th scope="row"><?php echo esc_html( $item ); ?></th>
					<?php foreach ( $plans as $i => $p ) : ?>
						<td<?php echo $p['featured'] ? ' class="is-pro"' : ''; ?>>
							<?php if ( ! empty( $has[ $i ] ) ) : ?>
								<?php echo iluhin_icon( 'check', 'ptable__yes' ); // phpcs:ignore ?><span class="screen-reader-text">входит</span>
							<?php else : ?>
								<span class="ptable__no" aria-hidden="true"></span><span class="screen-reader-text">не входит</span>
							<?php endif; ?>
						</td>
					<?php endforeach; ?>
				</tr>
			<?php endforeach; ?>
		</tbody>
		<?php if ( $buttons ) : ?>
			<tfoot>
				<tr>
					<td></td>
					<?php foreach ( $plans as $p ) : ?>
						<td<?php echo $p['featured'] ? ' class="is-pro"' : ''; ?>>
							<a class="btn <?php echo $p['featured'] ? 'btn--acc' : 'btn--glass glass'; ?>" href="#discuss" data-discuss="<?php echo esc_attr( $p['name'] ); ?>" aria-label="<?php echo esc_attr( $s['button'] . ': ' . $p['name'] ); ?>"><?php echo esc_html( $s['button'] ); ?></a>
						</td>
					<?php endforeach; ?>
				</tr>
			</tfoot>
		<?php endif; ?>
	</table>
</div>
<?php endif; ?>
<?php if ( $s['note'] ) : ?>
	<p class="note" data-r><?php echo esc_html( $s['note'] ); ?></p>
<?php endif; ?>
<?php
iluhin_panel_close();
