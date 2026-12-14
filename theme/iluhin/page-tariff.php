<?php
/**
 * One plan of the "Тарифы" section: header with price and a screenshot, then numbered blocks
 * (what is included, examples, details, reviews, other plans) and a closing call to action.
 * Name, price and items come from the theme settings, screenshots and text from the page.
 * Template Name: Тариф
 *
 * Chosen in the page's template list, or routed by inc/tariffs.php for the old plan pages.
 * Screenshots and the lead come from the page's box (inc/tariff-boxes.php), else from old content.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$s     = iluhin_get( 'prices' );
$plans = array_values( (array) $s['plans'] );
$at    = iluhin_page_plan( get_queried_object_id() );
$plan  = $at >= 0 ? $plans[ $at ] : array( 'name' => get_the_title(), 'price' => '', 'features' => '', 'featured' => false );
$items = iluhin_plan_items( $plan );
$on    = array_filter( $items, static fn( $it ) => $it[1] );
$off   = array_filter( $items, static fn( $it ) => ! $it[1] );
$next  = isset( $plans[ $at + 1 ] ) && $at >= 0 ? $plans[ $at + 1 ] : null;

$html   = apply_filters( 'the_content', get_post_field( 'post_content', get_queried_object_id() ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
$legacy = iluhin_tariff_legacy( $html );
$meta   = iluhin_tariff_meta( get_queried_object_id() );
$own    = array();
foreach ( $meta['shots'] as $row ) {
	$src = wp_get_attachment_image_url( $row['image'], 'large' );
	if ( $src ) {
		$own[] = array( $src, $row['title'] );
	}
}
$shots = $own ? $own : array_map( static fn( $src ) => array( $src, '' ), $legacy ? $legacy['shots'] : array() );
$text  = $legacy ? $legacy['text'] : array();
$lead  = '' !== $meta['lead'] ? $meta['lead'] : ( $text ? array_shift( $text ) : get_the_excerpt() );
$topic  = 'Тариф «' . $plan['name'] . '»';
$back   = iluhin_url( '/#prices' );

$reviews = array_slice( array_values( array_filter( (array) iluhin_get( 'reviews', 'items' ), static fn( $r ) => ! empty( $r['text'] ) ) ), 0, 3 );

$blocks = array_keys(
	array_filter(
		array(
			'inc'     => (bool) $items,
			'shots'   => count( $shots ) > 1,
			'more'    => $legacy ? (bool) $text : '' !== trim( wp_strip_all_tags( $html ) ),
			'reviews' => (bool) $reviews,
			'plans'   => count( $plans ) > 1,
		)
	)
);
$head = static function ( $key, $title ) use ( $blocks ) {
	printf( '<header class="cvs__head"><span class="cvs__n">%02d</span><h2>%s</h2></header>', array_search( $key, $blocks, true ) + 1, esc_html( $title ) );
};
?>
<article class="ilu-page tpage">
	<header class="thero">
		<div class="thero__text">
			<a class="thero__back" href="<?php echo esc_url( $back ); ?>"><?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?> Все тарифы</a>
			<p class="page-head__kicker">Тариф<?php echo $plan['featured'] ? ' · <span class="thero__hit">выбор клиентов</span>' : ''; // phpcs:ignore -- fixed markup ?></p>
			<h1><?php echo esc_html( $plan['name'] ); ?></h1>
			<?php if ( $plan['price'] ) : ?>
				<p class="thero__price"><?php echo esc_html( $plan['price'] ); ?></p>
			<?php endif; ?>
			<?php if ( $lead ) : ?>
				<p class="thero__lead"><?php echo esc_html( $lead ); ?></p>
			<?php endif; ?>
			<div class="cvhero__acts">
				<a class="btn btn--acc" href="#discuss" data-discuss="<?php echo esc_attr( $topic ); ?>">Обсудить тариф <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a>
				<a class="btn btn--glass glass" href="<?php echo esc_url( $back ); ?>">Сравнить тарифы</a>
			</div>
		</div>
		<?php if ( $shots || has_post_thumbnail() ) : ?>
			<figure class="thero__shot" aria-hidden="true">
				<span class="thero__bar"><i></i><i></i><i></i></span>
				<?php if ( $shots ) : ?>
					<img src="<?php echo esc_url( $shots[0][0] ); ?>" alt="" decoding="async">
				<?php else : ?>
					<?php the_post_thumbnail( 'large', array( 'alt' => '' ) ); ?>
				<?php endif; ?>
			</figure>
		<?php endif; ?>
	</header>

	<?php if ( in_array( 'inc', $blocks, true ) ) : ?>
		<section class="cvs">
			<?php $head( 'inc', 'Что входит' ); ?>
			<div class="cvs__body">
				<ul class="tinc">
					<?php foreach ( $on as $it ) : ?>
						<li data-r><?php echo iluhin_icon( 'check' ); // phpcs:ignore ?><?php echo esc_html( $it[0] ); ?></li>
					<?php endforeach; ?>
				</ul>
				<?php if ( $off ) : ?>
					<p class="tinc__label">Не входит, можно добавить отдельно</p>
					<ul class="tinc tinc--off">
						<?php foreach ( $off as $it ) : ?>
							<li><?php echo iluhin_icon( 'plus' ); // phpcs:ignore ?><?php echo esc_html( $it[0] ); ?></li>
						<?php endforeach; ?>
					</ul>
					<?php if ( $next ) : ?>
						<?php $next_id = iluhin_plan_page_id( $next ); ?>
						<a class="tinc__next" href="<?php echo esc_url( $next_id ? get_permalink( $next_id ) : $back ); ?>">Больше входит в тариф «<?php echo esc_html( $next['name'] ); ?>» <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( in_array( 'shots', $blocks, true ) ) : ?>
		<section class="cvs">
			<?php $head( 'shots', 'Примеры' ); ?>
			<div class="cvs__body">
				<ul class="tshots" tabindex="0" aria-label="Примеры сайтов, лента листается вбок">
					<?php foreach ( $shots as $i => $shot ) : ?>
						<li><a href="<?php echo esc_url( $shot[0] ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $shot[1] ? $shot[1] : sprintf( 'Пример %d в полном размере', $i + 1 ) ); ?>"><img src="<?php echo esc_url( $shot[0] ); ?>" alt="" loading="lazy" decoding="async"></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( in_array( 'more', $blocks, true ) ) : ?>
		<section class="cvs">
			<?php $head( 'more', 'Подробно' ); ?>
			<div class="cvs__body prose tmore">
				<?php if ( $legacy ) : ?>
					<?php foreach ( $text as $p ) : ?>
						<p><?php echo esc_html( $p ); ?></p>
					<?php endforeach; ?>
				<?php else : ?>
					<?php echo $html; // phpcs:ignore -- the_content output ?>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( in_array( 'reviews', $blocks, true ) ) : ?>
		<section class="cvs">
			<?php $head( 'reviews', 'Отзывы' ); ?>
			<div class="cvs__body">
				<ul class="trev">
					<?php foreach ( $reviews as $r ) : ?>
						<li data-r>
							<blockquote><?php echo esc_html( wp_trim_words( $r['text'], 40 ) ); ?></blockquote>
							<p class="trev__who"><?php echo iluhin_face( $r, 40 ); // phpcs:ignore -- escaped inside ?><span><b><?php echo esc_html( $r['name'] ); ?></b><small><?php echo esc_html( $r['company'] ); ?></small></span></p>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( in_array( 'plans', $blocks, true ) ) : ?>
		<section class="cvs">
			<?php $head( 'plans', 'Все тарифы' ); ?>
			<div class="cvs__body">
				<ul class="tplans">
					<?php foreach ( $plans as $i => $p ) : ?>
						<?php
						$pid   = iluhin_plan_page_id( $p );
						$all   = iluhin_plan_items( $p );
						$count = count( array_filter( $all, static fn( $it ) => $it[1] ) );
						$here  = $i === $at;
						$url   = $pid ? get_permalink( $pid ) : '#discuss';
						?>
						<li class="<?php echo $here ? 'is-here' : ''; ?>">
							<a href="<?php echo esc_url( $url ); ?>"<?php echo $pid ? '' : ' data-discuss="' . esc_attr( 'Тариф «' . $p['name'] . '»' ) . '"'; ?><?php echo $here ? ' aria-current="page"' : ''; ?>>
								<span class="tplans__name"><?php echo esc_html( $p['name'] ); ?></span>
								<b class="tplans__price"><?php echo esc_html( $p['price'] ); ?></b>
								<span class="tplans__bar" style="--p:<?php echo esc_attr( $all ? round( $count / count( $all ), 3 ) : 0 ); ?>"></span>
								<small><?php echo esc_html( $here ? 'Вы здесь' : sprintf( '%d из %d пунктов', $count, count( $all ) ) ); ?></small>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endif; ?>

	<section class="tcta glass" data-r>
		<div>
			<h2>Обсудим ваш проект?</h2>
			<p>Расскажите о задаче, отвечу в тот же день и предложу состав под неё.</p>
		</div>
		<a class="btn btn--acc" href="#discuss" data-discuss="<?php echo esc_attr( $topic ); ?>">Обсудить тариф <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a>
	</section>
</article>
<?php
get_footer();
