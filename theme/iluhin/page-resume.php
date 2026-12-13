<?php
/**
 * Template Name: Полное резюме
 *
 * Full CV built from the theme settings (hero, about, experience, contacts): used by the
 * /resume/ page automatically and selectable for any page. Prints cleanly on A4 (see main.css).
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
$facts  = iluhin_about_facts();
$skills = array_filter( array_map( 'trim', preg_split( '/\R/u', (string) $path['skills'] ) ) );
$phone  = preg_replace( '/\D+/', '', (string) $c['phone'] );
?>
<article class="ilu-page cvpage">
	<header class="cvpage__head">
		<img class="cvpage__photo" src="<?php echo esc_url( iluhin_field_image( 'about', 'card_image', 'medium_large' ) ); ?>" alt="" width="220" height="280">
		<div class="cvpage__who">
			<p class="page-head__kicker"><?php echo esc_html( get_the_title() ); ?></p>
			<h1><?php echo esc_html( trim( $hero['first_name'] . ' ' . $hero['last_name'] ) ); ?></h1>
			<?php if ( $hero['role'] ) : ?>
				<p class="lead"><?php echo esc_html( $hero['role'] ); ?></p>
			<?php endif; ?>
			<div class="cvpage__acts">
				<button type="button" class="btn btn--glass glass" data-print>Сохранить в PDF</button>
				<a class="btn btn--acc" href="#discuss" data-discuss="Резюме: предложение о работе">Предложить задачу</a>
			</div>
		</div>
	</header>

	<div class="cvpage__grid">
		<aside class="cvpage__side">
			<?php if ( $facts ) : ?>
				<section class="cvpage__box">
					<h2 class="roles__title">Факты</h2>
					<dl class="winfo">
						<?php foreach ( $facts as $f ) : ?>
							<dt><?php echo esc_html( $f['label'] ); ?></dt>
							<dd><?php echo esc_html( $f['value'] ); ?></dd>
						<?php endforeach; ?>
					</dl>
				</section>
			<?php endif; ?>
			<section class="cvpage__box">
				<h2 class="roles__title">Контакты</h2>
				<ul class="cvpage__contacts">
					<?php if ( $c['email'] ) : ?>
						<li><?php echo iluhin_icon( 'envelope' ); // phpcs:ignore ?><a href="mailto:<?php echo esc_attr( $c['email'] ); ?>"><?php echo esc_html( $c['email'] ); ?></a></li>
					<?php endif; ?>
					<?php if ( $phone ) : ?>
						<li><?php echo iluhin_icon( 'phone' ); // phpcs:ignore ?><a href="<?php echo esc_url( 'tel:+' . $phone, array( 'tel' ) ); ?>"><?php echo esc_html( $c['phone'] ); ?></a></li>
					<?php endif; ?>
					<?php if ( $c['telegram'] ) : ?>
						<li><?php echo iluhin_icon( 'telegram' ); // phpcs:ignore ?><a href="<?php echo esc_url( $c['telegram'] ); ?>"><?php echo esc_html( preg_replace( '~^https?://~', '', $c['telegram'] ) ); ?></a></li>
					<?php endif; ?>
					<li><?php echo iluhin_icon( 'globe' ); // phpcs:ignore ?><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ); ?></a></li>
				</ul>
			</section>
			<?php if ( $skills ) : ?>
				<section class="cvpage__box">
					<h2 class="roles__title">Навыки</h2>
					<ul class="cvpage__skills">
						<?php foreach ( $skills as $skill ) : ?>
							<li><?php echo esc_html( $skill ); ?></li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>
		</aside>

		<div class="cvpage__main">
			<?php if ( $about['lead'] ) : ?>
				<section class="cvpage__sec">
					<h2 class="roles__title">Обо мне</h2>
					<div class="prose"><?php echo wp_kses_post( wpautop( esc_html( $about['lead'] ) ) ); ?></div>
				</section>
			<?php endif; ?>
			<?php if ( $path['roles'] ) : ?>
				<section class="cvpage__sec">
					<h2 class="roles__title"><?php echo esc_html( $path['work_title'] ? $path['work_title'] : 'Опыт работы' ); ?></h2>
					<ol class="roles roles--full">
						<?php foreach ( $path['roles'] as $r ) : ?>
							<?php get_template_part( 'template-parts/cv-role', null, array( 'role' => $r, 'full' => true ) ); ?>
						<?php endforeach; ?>
					</ol>
				</section>
			<?php endif; ?>
			<?php if ( $path['education'] ) : ?>
				<section class="cvpage__sec">
					<h2 class="roles__title"><?php echo esc_html( $path['edu_title'] ? $path['edu_title'] : 'Образование' ); ?></h2>
					<ol class="roles roles--edu">
						<?php foreach ( $path['education'] as $e ) : ?>
							<?php $doc = ! empty( $e['doc'] ) ? wp_get_attachment_image_url( (int) $e['doc'], 'full' ) : ''; ?>
							<li data-r>
								<span class="num"><?php echo esc_html( $e['year'] ); ?></span>
								<div>
									<h4><?php echo esc_html( $e['title'] ); ?></h4>
									<?php if ( $e['text'] ) : ?><p><?php echo esc_html( $e['text'] ); ?></p><?php endif; ?>
									<?php if ( $doc ) : ?>
										<a class="roles__doc" href="<?php echo esc_url( $doc ); ?>" target="_blank" rel="noopener"><?php echo iluhin_icon( 'arrow-up-right' ); // phpcs:ignore ?> Документ</a>
									<?php endif; ?>
								</div>
							</li>
						<?php endforeach; ?>
					</ol>
				</section>
			<?php endif; ?>
			<?php
			while ( have_posts() ) {
				the_post();
				if ( '' !== trim( get_the_content() ) ) {
					echo '<section class="cvpage__sec prose">';
					the_content();
					echo '</section>';
				}
			}
			?>
		</div>
	</div>
</article>
<?php
get_footer();
