<?php
/**
 * Work page. One layout for every kind of work; only the showcase on top changes with the kind:
 * a photo large on its own blurred colours, a site in a browser window (with its phone screen
 * when the gallery has one), an app in phones, anything else as a plain picture. Then the details
 * bar with the buttons, the story, the gallery (photos in columns, screens in a row) and more works.
 * Every picture opens the viewer (#shotDlg, assets/js/main.js).
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$iluhin_id    = get_the_ID();
	$iluhin_kind  = iluhin_work_kind( $iluhin_id );
	$iluhin_meta  = iluhin_work_meta( $iluhin_id );
	$iluhin_cover = (int) get_post_thumbnail_id();
	// the viewer shows the cover first, then the gallery; showcase pictures point into this list
	$iluhin_all   = array_merge( $iluhin_cover ? array( $iluhin_cover ) : array(), iluhin_work_gallery( $iluhin_id ) );
	$iluhin_tall  = array_values( array_filter( $iluhin_all, 'iluhin_is_portrait' ) );
	$iluhin_names = array(
		'photo' => 'Фото',
		'site'  => 'Сайт',
		'app'   => 'Софт',
		'other' => 'Другое',
	);
	$iluhin_cats  = iluhin_work_cats( $iluhin_id );
	$iluhin_arch  = iluhin_work_archive( $iluhin_meta['archive'] );
	// own copy from a ZIP: opens in the built-in browser (#archDlg); a Wayback link stays as a second button
	$iluhin_zip   = 'site' === $iluhin_kind && function_exists( 'iluhin_work_zip' ) ? iluhin_work_zip( $iluhin_id ) : null;
	$iluhin_when  = $iluhin_zip ? iluhin_work_date( $iluhin_meta['release'] ) : '';
	$iluhin_tone  = iluhin_work_state_tone( $iluhin_meta['state'] );
	// a site that is off and has its archive copy does not send visitors to the dead address
	$iluhin_links = 'app' === $iluhin_kind || ( $iluhin_arch || $iluhin_zip ) && 'off' === $iluhin_tone ? array() : iluhin_work_links( $iluhin_id );
	$iluhin_frame = 'site' === $iluhin_kind && ( $iluhin_zip || ( $iluhin_arch && $iluhin_arch['frame'] ) );
	$iluhin_stack = 'app' === $iluhin_kind ? array() : array_filter( array_map( 'trim', explode( ',', $iluhin_meta['stack'] ) ) );
	// software shows its cover as it is; without one its phone screens stand in phone frames
	$iluhin_show  = 'app' === $iluhin_kind && ( $iluhin_cover || ! $iluhin_tall ) ? 'other' : $iluhin_kind;
	$iluhin_shot  = static function ( $att, $class, $sizes ) use ( $iluhin_all ) {
		$at = array_search( $att, $iluhin_all, true );
		return sprintf(
			'<button type="button" class="%s" data-shot="%d" aria-label="%s">%s</button>',
			esc_attr( $class ),
			(int) $at,
			esc_attr( sprintf( 'Открыть картинку %d из %d', $at + 1, count( $iluhin_all ) ) ),
			wp_get_attachment_image( $att, 'full', false, array( 'sizes' => $sizes, 'alt' => '' ) )
		);
	};
	?>
	<article <?php post_class( 'ilu-page wpage wpage--' . $iluhin_kind ); ?>>
		<?php
		get_template_part(
			'template-parts/page-head',
			null,
			array(
				'title'  => get_the_title(),
				'kicker' => 'Работа · ' . ( $iluhin_cats ? $iluhin_cats : $iluhin_names[ $iluhin_kind ] ),
				'text'   => has_excerpt() ? wp_strip_all_tags( get_the_excerpt() ) : '',
			)
		);
		?>

		<?php if ( $iluhin_all || $iluhin_frame ) : ?>
			<div class="wshow wshow--<?php echo esc_attr( $iluhin_show ); ?>">
				<?php if ( 'site' === $iluhin_show ) : ?>
					<?php
					$iluhin_wide  = array_values( array_diff( $iluhin_all, $iluhin_tall ) );
					$iluhin_main  = $iluhin_wide ? $iluhin_wide[0] : ( $iluhin_all ? $iluhin_all[0] : 0 );
					$iluhin_phone = $iluhin_tall && $iluhin_tall[0] !== $iluhin_main ? $iluhin_tall[0] : 0;
					$iluhin_host  = $iluhin_meta['link'] ? iluhin_work_site_host( $iluhin_meta['link'] ) : '';
					$iluhin_host  = $iluhin_frame && ! $iluhin_zip ? $iluhin_arch['host'] : $iluhin_host;
					?>
					<div class="mock-b">
						<div class="mock-b__bar" aria-hidden="true"><i></i><i></i><i></i><span><?php echo esc_html( $iluhin_host ? $iluhin_host : get_the_title() ); ?></span></div>
						<?php if ( $iluhin_main ) : ?>
							<?php echo $iluhin_shot( $iluhin_main, 'mock-b__screen', '(max-width: 900px) 100vw, 1100px' ); // phpcs:ignore -- built from escaped parts ?>
						<?php elseif ( $iluhin_zip ) : // no screenshot: the copy itself, small and still, loads when scrolled to ?>
							<div class="mock-b__screen mock-b__screen--peek" aria-hidden="true"><iframe src="<?php echo esc_url( $iluhin_zip['url'] ); ?>" sandbox="allow-scripts" loading="lazy" tabindex="-1" scrolling="no" title=""></iframe></div>
						<?php else : ?>
							<div class="mock-b__screen mock-b__screen--empty"></div>
						<?php endif; ?>
						<?php if ( $iluhin_zip ) : ?>
							<button type="button" class="mock-b__live btn btn--acc" data-arch-open><?php echo esc_html( 'Открыть сайт как он был' . ( $iluhin_when ? ' · ' . $iluhin_when : '' ) ); ?></button>
						<?php elseif ( $iluhin_frame ) : // the copy loads in the window on a click (nothing from the archive before it); phones open it in a tab ?>
							<a class="mock-b__live btn btn--acc" href="<?php echo esc_url( $iluhin_arch['url'] ); ?>" target="_blank" rel="noopener" data-when="<?php echo esc_attr( $iluhin_arch['when'] ); ?>">
								<?php echo esc_html( 'Открыть сайт как он был' . ( $iluhin_arch['when'] ? ' · ' . $iluhin_arch['when'] : '' ) ); ?>
							</a>
						<?php endif; ?>
					</div>
					<?php if ( $iluhin_phone ) : ?>
						<div class="mock-p mock-p--float"><?php echo $iluhin_shot( $iluhin_phone, 'mock-p__screen', '260px' ); // phpcs:ignore ?></div>
					<?php endif; ?>
				<?php elseif ( 'app' === $iluhin_show ) : ?>
					<?php foreach ( array_slice( $iluhin_tall, 0, 3 ) as $iluhin_att ) : ?>
						<div class="mock-p"><?php echo $iluhin_shot( $iluhin_att, 'mock-p__screen', '300px' ); // phpcs:ignore ?></div>
					<?php endforeach; ?>
				<?php else : ?>
					<?php $iluhin_src = wp_get_attachment_image_url( $iluhin_all[0], 'medium' ); ?>
					<div class="wshow__photo<?php echo 'app' === $iluhin_kind && ! iluhin_is_portrait( $iluhin_all[0] ) ? ' wshow__photo--wide' : ''; ?>" style="<?php echo esc_attr( '--blur: url("' . esc_url( (string) $iluhin_src ) . '")' ); ?>">
						<?php echo $iluhin_shot( $iluhin_all[0], 'wshow__pic', '(max-width: 1180px) 100vw, 1100px' ); // phpcs:ignore ?>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php $iluhin_story = '' !== trim( get_the_content() ); ?>
		<div class="wbody<?php echo $iluhin_story ? ' wbody--story' : ''; ?>">
		<section class="wbar glass" aria-label="О работе">
			<?php $iluhin_info = iluhin_work_info_html( $iluhin_id ); ?>
			<?php if ( $iluhin_info ) : ?>
				<?php
				// the state gets a coloured dot: works, in progress, archived
				if ( $iluhin_tone ) {
					$iluhin_info = str_replace( '<dd>' . esc_html( $iluhin_meta['state'] ) . '</dd>', '<dd><span class="wdot wdot--' . $iluhin_tone . '"></span>' . esc_html( $iluhin_meta['state'] ) . '</dd>', $iluhin_info );
				}
				echo $iluhin_info; // phpcs:ignore -- escaped inside
				?>
			<?php endif; ?>
			<?php if ( $iluhin_stack ) : ?>
				<ul class="wstack" aria-label="Технологии">
					<?php foreach ( $iluhin_stack as $iluhin_tech ) : ?>
						<li><?php echo esc_html( $iluhin_tech ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<div class="wbar__acts">
				<?php // software: its site and the official stores; the texts stay in the markup, the translation reads them from here ?>
				<?php if ( 'app' === $iluhin_kind && $iluhin_meta['link'] ) : ?>
					<a class="btn btn--glass glass wbar__site" href="<?php echo esc_url( $iluhin_meta['link'] ); ?>" target="_blank" rel="noopener"><?php echo iluhin_icon( 'globe' ); // phpcs:ignore ?> <?php if ( preg_match( '/игра/iu', $iluhin_meta['soft'] ?? '' ) ) : ?>Сайт игры<?php else : ?>Сайт приложения<?php endif; ?> <?php echo iluhin_icon( 'arrow-up-right' ); // phpcs:ignore ?></a>
				<?php endif; ?>
				<?php if ( 'app' === $iluhin_kind && ! empty( $iluhin_meta['gplay'] ) ) : ?>
					<a class="btn btn--glass glass" href="<?php echo esc_url( $iluhin_meta['gplay'] ); ?>" target="_blank" rel="noopener" aria-label="Установить из Google Play"><?php echo iluhin_icon( 'android' ); // phpcs:ignore ?> Установить</a>
				<?php endif; ?>
				<?php if ( 'app' === $iluhin_kind && ! empty( $iluhin_meta['appstore'] ) ) : ?>
					<a class="btn btn--glass glass" href="<?php echo esc_url( $iluhin_meta['appstore'] ); ?>" target="_blank" rel="noopener" aria-label="Установить из App Store"><?php echo iluhin_icon( 'apple' ); // phpcs:ignore ?> Установить</a>
				<?php endif; ?>
				<?php if ( 'app' === $iluhin_kind && ! empty( $iluhin_meta['huawei'] ) ) : ?>
					<a class="btn btn--glass glass" href="<?php echo esc_url( $iluhin_meta['huawei'] ); ?>" target="_blank" rel="noopener" aria-label="Установить из AppGallery"><?php echo iluhin_icon( 'huawei' ); // phpcs:ignore ?> Установить</a>
				<?php endif; ?>
				<?php foreach ( $iluhin_links as $iluhin_url ) : ?>
					<?php $iluhin_snap = iluhin_wayback_parse( $iluhin_url ) ? iluhin_work_archive( $iluhin_url ) : null; // old links to the archive open without its toolbar too ?>
					<a class="btn btn--glass glass" href="<?php echo esc_url( $iluhin_snap ? $iluhin_snap['url'] : $iluhin_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( ( $iluhin_meta['download'] ?? '' ) === $iluhin_url ? 'Скачать' : iluhin_work_link_label( $iluhin_url, $iluhin_kind ) ); ?> <?php echo iluhin_icon( 'arrow-up-right' ); // phpcs:ignore ?></a>
				<?php endforeach; ?>
				<?php if ( $iluhin_zip ) : ?>
					<button type="button" class="btn btn--glass glass" data-arch-open><?php echo esc_html( 'Архив' . ( $iluhin_when ? ' · ' . $iluhin_when : '' ) ); ?> <?php echo iluhin_icon( 'arrow-up-right' ); // phpcs:ignore ?></button>
				<?php endif; ?>
				<?php if ( $iluhin_arch ) : ?>
					<a class="btn btn--glass glass" href="<?php echo esc_url( $iluhin_arch['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( 'Архивная копия' . ( $iluhin_arch['when'] ? ' · ' . $iluhin_arch['when'] : '' ) ); ?> <?php echo iluhin_icon( 'arrow-up-right' ); // phpcs:ignore ?></a>
				<?php endif; ?>
				<a class="btn btn--acc" href="#discuss" data-discuss="<?php echo esc_attr( 'Похожий проект: ' . wp_strip_all_tags( get_the_title() ) ); ?>">Хочу похожий</a>
			</div>
		</section>

		<?php if ( $iluhin_story ) : ?>
			<div class="prose wstory">
				<?php
				the_content();
				wp_link_pages();
				?>
			</div>
		<?php endif; ?>
		</div>

		<?php
		$iluhin_rest = array_slice( $iluhin_all, 1 );
		// photos keep one flow of columns; screens split: wide ones in a grid, phone ones in a row
		$iluhin_row  = in_array( $iluhin_kind, array( 'site', 'app' ), true ) ? array_values( array_intersect( $iluhin_rest, $iluhin_tall ) ) : array();
		$iluhin_grid = array_values( array_diff( $iluhin_rest, $iluhin_row ) );
		?>
		<?php if ( $iluhin_rest ) : ?>
			<section class="wgal wgal--<?php echo esc_attr( $iluhin_kind ); ?>">
				<h2 class="wsec"><?php echo esc_html( 'photo' === $iluhin_kind ? 'Фото' : ( 'other' === $iluhin_kind ? 'Галерея' : 'Экраны' ) ); ?> <small><?php echo count( $iluhin_rest ); ?></small></h2>
				<?php if ( $iluhin_grid ) : ?>
					<div class="wgal__grid">
						<?php foreach ( $iluhin_grid as $iluhin_att ) : ?>
							<?php echo $iluhin_shot( $iluhin_att, 'wgal__item', '(max-width: 640px) 50vw, 560px' ); // phpcs:ignore ?>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<?php if ( $iluhin_row ) : ?>
					<div class="wgal__row">
						<?php foreach ( $iluhin_row as $iluhin_att ) : ?>
							<?php echo $iluhin_shot( $iluhin_att, 'wgal__item', '220px' ); // phpcs:ignore ?>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</section>
		<?php endif; ?>

		<div data-end></div>
		<?php
		$iluhin_terms = wp_get_post_terms( $iluhin_id, 'portfolio_categories', array( 'fields' => 'ids' ) );
		$iluhin_more  = new WP_Query(
			array(
				'post_type'           => 'portfolio',
				'posts_per_page'      => 3,
				'post__not_in'        => array( $iluhin_id ),
				'orderby'             => 'rand',
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
				'tax_query'           => $iluhin_terms && ! is_wp_error( $iluhin_terms ) ? array( array( 'taxonomy' => 'portfolio_categories', 'terms' => $iluhin_terms ) ) : array(), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		?>
		<?php if ( $iluhin_more->have_posts() ) : ?>
			<section class="wmore">
				<h2 class="wsec">Ещё работы <a href="<?php echo esc_url( get_post_type_archive_link( 'portfolio' ) ); ?>">Все работы <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a></h2>
				<div class="works">
					<?php
					while ( $iluhin_more->have_posts() ) {
						$iluhin_more->the_post();
						get_template_part( 'template-parts/work-card' );
					}
					wp_reset_postdata();
					?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $iluhin_zip ) : ?>
			<?php get_template_part( 'template-parts/archive-browser', null, array( 'zip' => $iluhin_zip, 'host' => $iluhin_meta['link'] ? iluhin_work_site_host( $iluhin_meta['link'] ) : get_the_title(), 'when' => $iluhin_when ) ); ?>
		<?php endif; ?>

		<?php if ( $iluhin_all ) : ?>
			<dialog class="mdl mdl--shots" id="shotDlg" aria-label="Картинки работы">
				<div class="shots__strip" tabindex="-1">
					<?php foreach ( $iluhin_all as $iluhin_att ) : ?>
						<?php $iluhin_m = wp_get_attachment_metadata( $iluhin_att ); // a whole-page screenshot is read by scrolling, not shrunk ?>
						<figure<?php echo ! empty( $iluhin_m['width'] ) && $iluhin_m['height'] > 2.2 * $iluhin_m['width'] ? ' class="is-long"' : ''; ?>><?php echo wp_get_attachment_image( $iluhin_att, 'full', false, array( 'sizes' => '100vw', 'loading' => 'lazy', 'alt' => '' ) ); ?></figure>
					<?php endforeach; ?>
				</div>
				<button type="button" class="mdl__x glass" data-close aria-label="Закрыть"><?php echo iluhin_icon( 'x' ); // phpcs:ignore ?></button>
				<?php if ( count( $iluhin_all ) > 1 ) : ?>
					<span class="shots__count glass" aria-live="polite"></span>
					<button type="button" class="wdlg__step wdlg__step--prev glass" data-go="-1" aria-label="Предыдущая картинка"><?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></button>
					<button type="button" class="wdlg__step wdlg__step--next glass" data-go="1" aria-label="Следующая картинка"><?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></button>
				<?php endif; ?>
			</dialog>
		<?php endif; ?>
	</article>
	<?php
endwhile;

get_footer();
