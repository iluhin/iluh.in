<?php
/**
 * One plan of the "Тарифы" section: header with price and a screenshot, then numbered blocks
 * (what is included, examples, details, client projects, reviews, other plans) and a closing call to action.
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

$about  = iluhin_tariff_page( get_queried_object_id() );
$html   = $about['html'];
$legacy = $about['legacy'];
$shots  = $about['shots'];
$text   = $about['text'];
$lead   = $about['lead'];
$topic  = 'Тариф «' . $plan['name'] . '»';
$works  = $about['works'];
$back   = iluhin_tariffs_url();

// three reviews picked at random on each visit, the rest turn in a slider card after them
$pool    = array_values( array_filter( (array) iluhin_get( 'reviews', 'items' ), static fn( $r ) => ! empty( $r['text'] ) ) );
$picked  = $pool ? (array) array_rand( $pool, min( 3, count( $pool ) ) ) : array();
shuffle( $picked );
$reviews = array_map( static fn( $k ) => $pool[ $k ], $picked );
$rest    = array_values( array_diff_key( $pool, array_flip( $picked ) ) );
$review  = static function ( $r ) {
	printf(
		'<blockquote>%s</blockquote><p class="trev__who">%s<span><b>%s</b><small>%s</small></span></p>',
		esc_html( wp_trim_words( $r['text'], 40 ) ),
		iluhin_face( $r, 40 ), // phpcs:ignore -- escaped inside
		esc_html( $r['name'] ),
		esc_html( $r['company'] )
	);
};
/** Arrows, dots and a counter under a slider; the dots are added by main.js. */
$slider_nav = static function ( $what ) {
	printf(
		'<div class="tslider__nav"><button type="button" class="tslider__btn" data-prev aria-label="%1$s">%3$s</button><span class="tslider__dots" data-dots></span><span class="tslider__count" data-count aria-live="polite"></span><button type="button" class="tslider__btn" data-next aria-label="%2$s">%3$s</button></div>',
		esc_attr( 'Предыдущий ' . $what ),
		esc_attr( 'Следующий ' . $what ),
		iluhin_icon( 'arrow-right' ) // phpcs:ignore -- fixed markup
	);
};

$blocks = array_keys(
	array_filter(
		array(
			'inc'     => (bool) $items,
			'shots'   => count( $shots ) > 1,
			'more'    => $legacy ? (bool) $text : '' !== trim( wp_strip_all_tags( $html ) ),
			'works'   => true, // without projects a "new ones are on the way" note stands here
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
						<li data-r><?php echo iluhin_icon( 'check' ); // phpcs:ignore ?><?php echo iluhin_plan_label( $it ); // phpcs:ignore -- escaped inside ?></li>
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
				<div class="tslider tslider--<?php echo esc_attr( $about['look'] ); ?>" data-slider data-what="Пример">
					<ul class="tshots" data-track tabindex="0" aria-label="Примеры сайтов, листаются вбок">
						<?php foreach ( $shots as $i => $shot ) : ?>
							<li data-cap="<?php echo esc_attr( $shot[1] ); ?>"><button type="button" class="tshots__open" data-shot="<?php echo (int) $i; ?>" aria-label="<?php echo esc_attr( sprintf( 'Открыть пример %d из %d', $i + 1, count( $shots ) ) . ( $shot[1] ? ': ' . $shot[1] : '' ) ); ?>"><img src="<?php echo esc_url( $shot[0] ); ?>" alt="" loading="lazy" decoding="async"></button></li>
						<?php endforeach; ?>
					</ul>
					<p class="tslider__cap" data-caption aria-live="polite"></p>
					<?php $slider_nav( 'пример' ); ?>
					<?php if ( 'thumbs' === $about['look'] ) : ?>
						<div class="tslider__thumbs" data-thumbs>
							<?php foreach ( $shots as $i => $shot ) : ?>
								<button type="button" aria-label="<?php echo esc_attr( sprintf( 'Пример %d', $i + 1 ) ); ?>"><img src="<?php echo esc_url( $shot[0] ); ?>" alt="" loading="lazy" decoding="async"></button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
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

	<section class="cvs">
		<?php $head( 'works', 'Работы' ); ?>
		<div class="cvs__body">
			<?php if ( $works ) : ?>
				<ul class="twork">
					<?php foreach ( $works as $w ) : ?>
						<li data-r>
							<?php if ( $w['cover'] ) : ?>
								<span class="twork__pic"><img src="<?php echo esc_url( $w['cover'] ); ?>" alt="" loading="lazy" decoding="async"></span>
							<?php endif; ?>
							<div class="twork__text">
								<h3><?php echo esc_html( $w['name'] ); ?></h3>
								<?php if ( $w['text'] ) : ?>
									<p><?php echo esc_html( $w['text'] ); ?></p>
								<?php endif; ?>
								<div class="twork__acts">
									<?php if ( $w['url'] ) : ?>
										<a class="btn btn--acc" href="<?php echo esc_url( $w['url'] ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( 'Открыть демо: ' . $w['name'] ); ?>">Открыть демо <?php echo iluhin_icon( 'arrow-up-right' ); // phpcs:ignore ?></a>
									<?php endif; ?>
									<a class="btn btn--glass glass" href="#discuss" data-discuss="<?php echo esc_attr( $topic . ', похоже на «' . $w['name'] . '»' ); ?>">Хочу похожий</a>
								</div>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<div class="tbench" data-r>
					<div class="tbench__draft" aria-hidden="true">
						<span></span><span></span><span></span><span></span><span></span><span></span>
						<b><?php echo iluhin_icon( 'pen-nib' ); // phpcs:ignore ?></b>
					</div>
					<div class="tbench__text">
						<h3>На верстаке</h3>
						<p>Работы для этого тарифа ещё в мастерской. Я тщательно выбираю темы, перебираю идеи и довожу до конца только те концепции, под которыми готов подписаться.</p>
						<ol class="tbench__steps">
							<li>Тема</li><li>Идея</li><li>Концепция</li><li>Сборка</li>
						</ol>
						<a class="btn btn--glass glass" href="#discuss" data-discuss="<?php echo esc_attr( $topic . ', своя тема' ); ?>">Предложить тему <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<?php if ( in_array( 'reviews', $blocks, true ) ) : ?>
		<section class="cvs">
			<?php $head( 'reviews', 'Отзывы' ); ?>
			<div class="cvs__body">
				<ul class="trev">
					<?php foreach ( $reviews as $r ) : ?>
						<li data-r><?php $review( $r ); ?></li>
					<?php endforeach; ?>
					<?php if ( $rest ) : ?>
						<li class="trev__more tslider" data-r data-slider data-what="Отзыв" data-auto="7000">
							<ul class="trev__track" data-track tabindex="0" aria-label="Ещё отзывы, листаются вбок">
								<?php foreach ( $rest as $r ) : ?>
									<li><?php $review( $r ); ?></li>
								<?php endforeach; ?>
							</ul>
							<?php if ( count( $rest ) > 1 ) : ?>
								<?php $slider_nav( 'отзыв' ); ?>
							<?php endif; ?>
						</li>
					<?php endif; ?>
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
	<?php if ( $shots ) : ?>
		<dialog class="mdl mdl--shots" id="shotDlg" aria-label="Примеры">
			<div class="shots__strip" tabindex="-1">
				<?php foreach ( $shots as $shot ) : ?>
					<figure><img src="<?php echo esc_url( $shot[2] ); ?>" alt="<?php echo esc_attr( $shot[1] ); ?>" loading="lazy" decoding="async"></figure>
				<?php endforeach; ?>
			</div>
			<button type="button" class="mdl__x glass" data-close aria-label="Закрыть"><?php echo iluhin_icon( 'x' ); // phpcs:ignore ?></button>
			<?php if ( count( $shots ) > 1 ) : ?>
				<span class="shots__count glass" aria-live="polite"></span>
				<button type="button" class="wdlg__step wdlg__step--prev glass" data-go="-1" aria-label="Предыдущая картинка"><?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></button>
				<button type="button" class="wdlg__step wdlg__step--next glass" data-go="1" aria-label="Следующая картинка"><?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></button>
			<?php endif; ?>
		</dialog>
	<?php endif; ?>
</article>
<?php
get_footer();
