<?php
/**
 * Template Name: Услуги
 *
 * The /services/ page: header with the numbers, a row of quick links, then a numbered block
 * per service (what is included, price, discuss) and a closing call to action. All from the
 * "Услуги и цифры" settings (also editable in the page editor, see inc/page-boxes.php); the page
 * text, if any, goes before the call to action. Selectable for any page.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$s     = iluhin_get( 'services' );
$items = array_values( (array) $s['items'] );
?>
<article class="ilu-page spage">
	<header class="cvhero shero">
		<div class="cvhero__text">
			<p class="page-head__kicker"><?php echo esc_html( get_the_title() ); ?></p>
			<h1><?php echo iluhin_kses_inline( $s['card_title'], 'format' ); ?></h1>
			<?php if ( $s['page_lead'] ) : ?>
				<p class="cvhero__role"><?php echo iluhin_kses_inline( $s['page_lead'], 'inline' ); ?></p>
			<?php endif; ?>
			<div class="cvhero__acts">
				<a class="btn btn--acc" href="#discuss" data-discuss="Задача">Обсудить задачу <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a>
			</div>
		</div>
		<?php $iluhin_photo = (int) $s['page_photo'] > 0 ? iluhin_image( $s['page_photo'], 'large' ) : iluhin_field_image( 'services', 'card_image', 'large' ); ?>
		<?php if ( $iluhin_photo ) : ?>
			<figure class="cvhero__photo"><img src="<?php echo esc_url( $iluhin_photo ); ?>" alt=""></figure>
		<?php endif; ?>
		<?php if ( $s['stats'] ) : ?>
			<div class="cvhero__stats stats" data-r>
				<?php foreach ( $s['stats'] as $st ) : ?>
					<div><b><?php echo esc_html( isset( $st['prefix'] ) ? $st['prefix'] : '' ); ?><span data-count="<?php echo (int) $st['number']; ?>"><?php echo (int) $st['number']; ?></span><?php echo esc_html( isset( $st['suffix'] ) ? $st['suffix'] : '' ); ?></b><span><?php echo iluhin_kses_inline( $st['label'], 'format' ); ?></span></div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</header>

	<?php if ( count( $items ) > 1 ) : ?>
		<nav class="snav" aria-label="Услуги на странице">
			<?php foreach ( $items as $i => $it ) : ?>
				<a class="glass" href="#svc-<?php echo (int) $i + 1; ?>"><?php echo iluhin_icon( $it['icon'] ); // phpcs:ignore ?><?php echo iluhin_kses_inline( $it['title'], 'format' ); ?></a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>

	<?php foreach ( $items as $i => $it ) : ?>
		<?php $more = array_values( array_filter( array_map( 'trim', preg_split( '/\R/u', (string) ( isset( $it['more'] ) ? $it['more'] : '' ) ) ) ) ); ?>
		<?php
		// a service may have its own colour: the number, icon and ticks take it
		$iluhin_tint = ! empty( $it['color'] ) ? ' style="' . esc_attr( '--acc:' . $it['color'] . ';--acc-ink:color-mix(in oklab, ' . $it['color'] . ' 78%, var(--ink))' ) . '"' : '';
		$iluhin_pic  = ! empty( $it['photo'] ) ? wp_get_attachment_image( (int) $it['photo'], 'large', false, array( 'class' => 'ssvc__pic', 'loading' => 'lazy', 'alt' => '' ) ) : '';
		?>
		<section class="cvs ssvc<?php echo $iluhin_pic ? ' ssvc--pic' : ''; ?>" id="svc-<?php echo (int) $i + 1; ?>"<?php echo $iluhin_tint; // phpcs:ignore -- escaped above ?>>
			<header class="cvs__head">
				<span class="cvs__n"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span>
				<span class="svc__i"><?php echo iluhin_icon( $it['icon'] ); // phpcs:ignore ?></span>
				<h2><?php echo iluhin_kses_inline( $it['title'], 'format' ); ?></h2>
			</header>
			<div class="cvs__body">
				<?php echo $iluhin_pic; // phpcs:ignore -- core markup ?>
				<?php if ( $it['text'] ) : ?>
					<p class="cvs__lead"><?php echo iluhin_kses_inline( $it['text'], 'inline' ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $it['desc'] ) ) : ?>
					<div class="ssvc__desc"><?php echo wp_kses_post( wpautop( iluhin_kses_inline( $it['desc'], 'block' ) ) ); ?></div>
				<?php endif; ?>
				<?php if ( $more ) : ?>
					<ul class="tinc ssvc__list">
						<?php foreach ( $more as $line ) : ?>
							<li data-r><?php echo iluhin_icon( 'check' ); // phpcs:ignore ?><?php echo iluhin_kses_inline( $line ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<div class="ssvc__foot">
					<?php if ( $it['price'] ) : ?>
						<span class="thero__price"><?php echo esc_html( $it['price'] ); ?></span>
					<?php endif; ?>
					<a class="btn btn--acc" href="#discuss" data-discuss="<?php echo esc_attr( wp_strip_all_tags( $it['title'] ) ); ?>">Обсудить <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a>
					<?php if ( ! empty( $it['link'] ) ) : ?>
						<a class="btn btn--glass glass" href="<?php echo esc_url( iluhin_url( $it['link'] ) ); ?>"><?php echo iluhin_kses_inline( ! empty( $it['link_label'] ) ? $it['link_label'] : 'Подробнее', 'format' ); ?></a>
					<?php endif; ?>
				</div>
			</div>
		</section>
	<?php endforeach; ?>

	<?php
	while ( have_posts() ) {
		the_post();
		if ( '' !== trim( get_the_content() ) ) {
			echo '<section class="cvs cvs--free"><div class="cvs__body prose">';
			the_content();
			echo '</div></section>';
		}
	}
	?>

	<section class="tcta glass" data-r>
		<div>
			<h2>Не нашли своей задачи?</h2>
			<p>Опишите, что нужно, предложу решение и сроки. Отвечаю сам, обычно в тот же день.</p>
		</div>
		<a class="btn btn--acc" href="#discuss" data-discuss="Задача">Обсудить задачу <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a>
	</section>
</article>
<?php
get_footer();
