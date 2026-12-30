<?php
/**
 * The plans of the "Тарифы" settings in one of the views: a comparison table (rows are the items
 * of all plans), plan cards with their own lists, a plan per row, steps from the smallest plan to
 * the largest, or a picker with one plan open. A leading minus in a plan's list means the plan
 * lacks that item. Each plan button preselects the form topic.
 *
 * Args: view.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$s     = iluhin_get( 'prices' );
$view  = $args['view'];
$plans = array_values( (array) $s['plans'] );
$rows  = array(); // item => array( plan index => value, true without one, false if not included )
foreach ( $plans as $i => $p ) {
	foreach ( iluhin_plan_items( $p ) as $it ) {
		$rows[ $it[0] ][ $i ] = $it[1] && '' !== $it[2] ? $it[2] : $it[1];
	}
}
$buttons = (bool) $s['button']; // the popup form works even with the Contacts section hidden
$count   = max( 1, count( $plans ) );
$cols    = 4 === $count ? 4 : min( 3, $count );
$open    = (int) array_search( true, array_map( static fn( $p ) => ! empty( $p['featured'] ), $plans ), true ); // the picker starts on the highlighted plan
?>
<?php if ( 'pick' === $view ) : ?>
	<div class="ppick" data-pick data-r>
		<div class="ppick__tabs" role="tablist" aria-label="Тарифы">
			<?php foreach ( $plans as $i => $p ) : ?>
				<button type="button" role="tab" id="pick-tab-<?php echo (int) $i; ?>" aria-controls="pick-<?php echo (int) $i; ?>" aria-selected="<?php echo $i === $open ? 'true' : 'false'; ?>"<?php echo $i === $open ? '' : ' tabindex="-1"'; ?>>
					<span class="ptable__name"><?php echo esc_html( $p['name'] ); ?></span>
					<b><?php echo esc_html( $p['price'] ); ?></b>
				</button>
			<?php endforeach; ?>
		</div>
		<?php foreach ( $plans as $i => $p ) : ?>
			<?php
			$page_id = iluhin_plan_page_id( $p );
			$about   = $page_id ? iluhin_tariff_page( $page_id ) : array( 'lead' => '', 'shots' => array() );
			?>
			<div class="ppick__panel glass" role="tabpanel" id="pick-<?php echo (int) $i; ?>" aria-labelledby="pick-tab-<?php echo (int) $i; ?>" tabindex="0"<?php echo $i === $open ? '' : ' hidden'; ?>>
				<div class="ppick__top<?php echo $about['shots'] ? ' has-shot' : ''; ?>">
					<div>
						<h2><?php echo esc_html( $p['name'] ); ?></h2>
						<p class="thero__price"><?php echo esc_html( $p['price'] ); ?></p>
						<?php if ( $about['lead'] ) : ?>
							<p class="ppick__lead"><?php echo esc_html( $about['lead'] ); ?></p>
						<?php endif; ?>
					</div>
					<?php if ( $about['shots'] ) : ?>
						<figure class="thero__shot" aria-hidden="true"><span class="thero__bar"><i></i><i></i><i></i></span><img src="<?php echo esc_url( $about['shots'][0][0] ); ?>" alt="" loading="lazy" decoding="async"></figure>
					<?php endif; ?>
				</div>
				<ul class="pplan__items">
					<?php foreach ( iluhin_plan_items( $p ) as $it ) : ?>
						<li class="<?php echo $it[1] ? '' : 'is-off'; ?>"><?php echo $it[1] ? iluhin_icon( 'check' ) : '<span class="ptable__no" aria-hidden="true"></span>'; // phpcs:ignore ?><?php echo iluhin_plan_label( $it ); // phpcs:ignore -- escaped inside ?><?php echo $it[1] ? '' : '<span class="screen-reader-text"> (не входит)</span>'; ?></li>
					<?php endforeach; ?>
				</ul>
				<div class="pplan__acts">
					<?php if ( $buttons ) : ?>
						<a class="btn btn--acc" href="#discuss" data-discuss="<?php echo esc_attr( $p['name'] ); ?>" aria-label="<?php echo esc_attr( wp_strip_all_tags( $s['button'] ) . ': ' . $p['name'] ); ?>"><?php echo iluhin_kses_inline( $s['button'], 'format' ); ?></a>
					<?php endif; ?>
					<?php if ( $page_id ) : ?>
						<a class="btn btn--glass glass" href="<?php echo esc_url( get_permalink( $page_id ) ); ?>">Подробнее<span class="screen-reader-text"> о тарифе «<?php echo esc_html( $p['name'] ); ?>»</span></a>
					<?php endif; ?>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
<?php elseif ( in_array( $view, array( 'cards', 'rows', 'steps' ), true ) ) : ?>
	<ul class="pplans pplans--<?php echo esc_attr( $view ); ?>" style="--cols:<?php echo (int) $cols; ?>;--n:<?php echo (int) count( $plans ); ?>" data-r>
		<?php $prev = null; ?>
		<?php foreach ( $plans as $i => $p ) : ?>
			<?php
			$page_id = iluhin_plan_page_id( $p );
			$items   = iluhin_plan_items( $p );
			$base    = '';
			if ( 'cards' !== $view ) {
				// a row or a step shows what this plan adds to the one before it, not the whole list again
				$had   = $prev ? array_filter( iluhin_plan_items( $prev ), fn( $it ) => $it[1] ) : array();
				$items = array_filter( $items, fn( $it ) => $it[1] && ! in_array( $it, $had, true ) ); // a new value counts as added
				$base  = $had ? $prev['name'] : '';
			}
			$prev = $p;
			?>
			<li class="pplan glass<?php echo $p['featured'] ? ' is-pro' : ''; ?>" style="--i:<?php echo (int) $i; ?>">
				<div class="pplan__head">
					<span class="ptable__name"><?php echo esc_html( $p['name'] ); ?></span>
					<b class="pplan__price"><?php echo esc_html( $p['price'] ); ?></b>
				</div>
				<ul class="pplan__items">
					<?php if ( $base ) : ?>
						<li class="is-base"><?php echo esc_html( 'Всё из «' . $base . '»' ); ?></li>
					<?php endif; ?>
					<?php foreach ( $items as $it ) : ?>
						<li class="<?php echo $it[1] ? '' : 'is-off'; ?>"><?php echo $it[1] ? iluhin_icon( 'check' ) : '<span class="ptable__no" aria-hidden="true"></span>'; // phpcs:ignore ?><?php echo iluhin_plan_label( $it ); // phpcs:ignore -- escaped inside ?><?php echo $it[1] ? '' : '<span class="screen-reader-text"> (не входит)</span>'; ?></li>
					<?php endforeach; ?>
				</ul>
				<?php if ( $buttons || $page_id ) : ?>
					<div class="pplan__acts">
						<?php if ( $buttons ) : ?>
							<a class="btn <?php echo $p['featured'] ? 'btn--acc' : 'btn--glass glass'; ?>" href="#discuss" data-discuss="<?php echo esc_attr( $p['name'] ); ?>" aria-label="<?php echo esc_attr( wp_strip_all_tags( $s['button'] ) . ': ' . $p['name'] ); ?>"><?php echo iluhin_kses_inline( $s['button'], 'format' ); ?></a>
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
							<?php if ( ! empty( $has[ $i ] ) && is_string( $has[ $i ] ) ) : ?>
								<b class="pval"><?php echo esc_html( $has[ $i ] ); ?></b>
							<?php elseif ( ! empty( $has[ $i ] ) ) : ?>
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
							<a class="btn <?php echo $p['featured'] ? 'btn--acc' : 'btn--glass glass'; ?>" href="#discuss" data-discuss="<?php echo esc_attr( $p['name'] ); ?>" aria-label="<?php echo esc_attr( wp_strip_all_tags( $s['button'] ) . ': ' . $p['name'] ); ?>"><?php echo iluhin_kses_inline( $s['button'], 'format' ); ?></a>
						</td>
					<?php endforeach; ?>
				</tr>
			</tfoot>
		<?php endif; ?>
	</table>
</div>
<?php endif; ?>
