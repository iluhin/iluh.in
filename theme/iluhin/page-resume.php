<?php
/**
 * Template Name: Полное резюме
 *
 * Full CV built from the theme settings: a header with photo and key numbers, then numbered
 * blocks (about with facts, experience timeline, skills, education, contacts). Used by the
 * /resume/ page automatically and selectable for any page. Prints on A4 (see main.css).
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$hero   = iluhin_get( 'hero' );
$about  = iluhin_get( 'about' );
$path   = iluhin_get( 'path' );
$c      = iluhin_get( 'contact' );
$stats  = (array) iluhin_get( 'services', 'stats' );
// the name heads the page and the mail is in Contacts, so those facts would only repeat
$facts  = array_values(
	array_filter(
		iluhin_about_facts(),
		static function ( $f ) use ( $hero ) {
			return ! is_email( $f['value'] ) && trim( wp_strip_all_tags( $hero['first_name'] . ' ' . $hero['last_name'] ) ) !== trim( $f['value'] );
		}
	)
);
$skills = array_values( array_filter( array_map( 'trim', preg_split( '/\R/u', (string) $path['skills'] ) ) ) );
$phone  = preg_replace( '/\D+/', '', (string) $c['phone'] );

// tiles set by hand in "Страница «Резюме»"; none: mail, phone and Telegram from Contacts plus the site
$ways = array_values( array_filter( array_map( 'iluhin_resume_way', (array) iluhin_get( 'resume', 'ways' ) ) ) );
if ( ! $ways ) {
	if ( $c['email'] ) {
		$ways[] = array( 'envelope', 'Почта', $c['email'], 'mailto:' . $c['email'] );
	}
	if ( $phone ) {
		$ways[] = array( 'phone', 'Телефон', $c['phone'], 'tel:+' . $phone );
	}
	if ( $c['telegram'] ) {
		$ways[] = array( 'telegram', 'Telegram', preg_match( '~t(?:elegram)?\.me/([A-Za-z0-9_]{3,})~', $c['telegram'], $m ) ? '@' . $m[1] : 'Написать', $c['telegram'] );
	}
	$ways[] = array( 'globe', 'Сайт', wp_parse_url( home_url(), PHP_URL_HOST ), home_url( '/' ) );
}

// Numbered blocks, only those with something to show.
$blocks = array_filter(
	array(
		'about'  => $about['lead'] || $facts,
		'work'   => ! empty( $path['roles'] ),
		'skills' => (bool) $skills,
		'edu'    => ! empty( $path['education'] ),
		'reach'  => true,
	)
);
$num = static function ( $key ) use ( $blocks ) {
	return sprintf( '%02d', array_search( $key, array_keys( $blocks ), true ) + 1 );
};
$head = static function ( $key, $title ) use ( $num ) {
	printf( '<header class="cvs__head"><span class="cvs__n">%s</span><h2>%s</h2></header>', esc_html( $num( $key ) ), esc_html( $title ) );
};
?>
<article class="ilu-page cvpage">
	<header class="cvhero">
		<div class="cvhero__text">
			<p class="page-head__kicker"><?php echo esc_html( get_the_title() ); ?></p>
			<h1><span><?php echo iluhin_kses_inline( $hero['first_name'], 'format' ); ?></span> <span><?php echo iluhin_kses_inline( $hero['last_name'], 'format' ); ?></span></h1>
			<?php if ( $hero['role'] ) : ?>
				<p class="cvhero__role"><?php echo iluhin_kses_inline( $hero['role'], 'inline' ); ?></p>
			<?php endif; ?>
			<?php echo iluhin_freelance_badge(); // phpcs:ignore -- escaped inside ?>
			<div class="cvhero__acts">
				<a class="btn btn--acc" href="#discuss" data-discuss="Резюме: предложение о работе">Предложить задачу <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a>
				<?php $pdf = $path['cv_pdf'] ? iluhin_url( $path['cv_pdf'] ) : ILUHIN_URI . '/assets/files/anisimov-resume.pdf'; ?>
				<a class="btn btn--glass glass" href="<?php echo esc_url( $pdf ); ?>" download="Anisimov-Ilya-resume.pdf">Сохранить в PDF</a>
			</div>
		</div>
		<figure class="cvhero__photo"><img src="<?php echo esc_url( (int) iluhin_get( 'resume', 'photo' ) > 0 ? iluhin_image( iluhin_get( 'resume', 'photo' ), 'large' ) : iluhin_field_image( 'about', 'card_image', 'large' ) ); ?>" alt="<?php echo esc_attr( trim( wp_strip_all_tags( $hero['first_name'] . ' ' . $hero['last_name'] ) ) ); ?>"></figure>
		<?php if ( $stats ) : ?>
			<div class="cvhero__stats stats" data-r>
				<?php foreach ( $stats as $st ) : ?>
					<div><b><?php echo esc_html( isset( $st['prefix'] ) ? $st['prefix'] : '' ); ?><span data-count="<?php echo (int) $st['number']; ?>"><?php echo (int) $st['number']; ?></span><?php echo esc_html( isset( $st['suffix'] ) ? $st['suffix'] : '' ); ?></b><span><?php echo iluhin_kses_inline( $st['label'], 'format' ); ?></span></div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</header>

	<?php if ( isset( $blocks['about'] ) ) : ?>
		<section class="cvs">
			<?php $head( 'about', 'Обо мне' ); ?>
			<div class="cvs__body">
				<?php if ( $about['lead'] ) : ?>
					<div class="cvs__lead"><?php echo wp_kses_post( wpautop( iluhin_kses_inline( $about['lead'], 'block' ) ) ); ?></div>
				<?php endif; ?>
				<?php if ( $facts ) : ?>
					<dl class="cvfacts">
						<?php foreach ( $facts as $f ) : ?>
							<div><dt><?php echo iluhin_kses_inline( $f['label'], 'format' ); ?></dt><dd><?php echo esc_html( $f['value'] ); ?></dd></div>
						<?php endforeach; ?>
					</dl>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( isset( $blocks['work'] ) ) : ?>
		<section class="cvs">
			<?php $head( 'work', $path['work_title'] ? $path['work_title'] : 'Опыт работы' ); ?>
			<div class="cvs__body">
				<ol class="roles roles--jobs">
					<?php foreach ( $path['roles'] as $r ) : ?>
						<?php get_template_part( 'template-parts/cv-role', null, array( 'role' => $r, 'full' => true ) ); ?>
					<?php endforeach; ?>
				</ol>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( isset( $blocks['skills'] ) ) : ?>
		<section class="cvs">
			<?php $head( 'skills', 'Навыки' ); ?>
			<div class="cvs__body">
				<ul class="cvskills">
					<?php foreach ( $skills as $i => $skill ) : ?>
						<li data-r><span class="cvskills__n"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span><?php echo esc_html( $skill ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( isset( $blocks['edu'] ) ) : ?>
		<section class="cvs">
			<?php $head( 'edu', $path['edu_title'] ? $path['edu_title'] : 'Образование' ); ?>
			<div class="cvs__body">
				<ol class="roles roles--edu">
					<?php foreach ( $path['education'] as $e ) : ?>
						<?php $doc = ! empty( $e['doc'] ) ? wp_get_attachment_image_url( (int) $e['doc'], 'full' ) : ''; ?>
						<li data-r>
							<span class="num"><?php echo esc_html( $e['year'] ); ?></span>
							<div>
								<h4><?php echo iluhin_kses_inline( $e['title'], 'format' ); ?></h4>
								<?php if ( $e['text'] ) : ?><p><?php echo iluhin_kses_inline( $e['text'], 'inline' ); ?></p><?php endif; ?>
								<?php if ( $doc ) : ?>
									<a class="roles__doc" href="<?php echo esc_url( $doc ); ?>" target="_blank" rel="noopener"><?php echo iluhin_icon( 'arrow-up-right' ); // phpcs:ignore ?> Документ</a>
								<?php endif; ?>
							</div>
						</li>
					<?php endforeach; ?>
				</ol>
			</div>
		</section>
	<?php endif; ?>

	<section class="cvs">
		<?php $head( 'reach', 'Контакты' ); ?>
		<div class="cvs__body">
			<ul class="cways cvs__ways">
				<?php foreach ( $ways as $way ) : ?>
					<li>
						<a class="cway cway--<?php echo esc_attr( $way[0] ); ?>" href="<?php echo esc_url( $way[3], array( 'mailto', 'tel', 'http', 'https' ) ); ?>">
							<?php echo iluhin_icon( $way[0] ); // phpcs:ignore ?>
							<span><small><?php echo esc_html( $way[1] ); ?></small><b><?php echo esc_html( $way[2] ); ?></b></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>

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
</article>
<?php
get_footer();
