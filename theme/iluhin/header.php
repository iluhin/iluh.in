<?php
/**
 * Site header: frame, rail navigation and the view dock.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$look  = iluhin_get( 'look' );
$front = is_front_page();
$html_class = $look['loader'] ? 'is-loading' : '';
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> class="<?php echo esc_attr( $html_class ); ?>" data-scheme="dark" data-layout="v" data-menu="<?php echo esc_attr( $look['menu'] ); ?>" data-mmenu="<?php echo esc_attr( $look['mmenu'] ); ?>" data-bg="<?php echo esc_attr( $look['bg'] ); ?>">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class( $front ? 'is-front' : 'is-inner' ); ?>>
<?php
wp_body_open();
// SVG sprite is a bundled theme file, safe to print as is.
echo file_get_contents( ILUHIN_DIR . '/assets/icons.svg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
?>
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
	<filter id="lg-refract" x="0" y="0" width="100%" height="100%">
		<feTurbulence type="fractalNoise" baseFrequency="0.006 0.009" numOctaves="2" seed="11" result="noise"/>
		<feGaussianBlur in="noise" stdDeviation="2.4" result="soft"/>
		<feDisplacementMap in="SourceGraphic" in2="soft" scale="34" xChannelSelector="R" yChannelSelector="G"/>
	</filter>
</svg>

<?php if ( $look['loader'] ) : ?>
<div class="loader" aria-hidden="true">
	<div class="loader__in">
		<?php get_template_part( 'template-parts/logo' ); ?>
		<div class="loader__bars"><span></span><span></span><span></span><span></span><span></span></div>
		Загружаю
	</div>
</div>
<?php endif; ?>

<a class="skip" href="#content">К содержимому</a>
<div class="ambient" aria-hidden="true"></div>
<div class="frame" aria-hidden="true"></div>

<aside class="rail glass lens" id="rail">
	<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>, на главную">
		<?php get_template_part( 'template-parts/logo' ); ?>
	</a>
	<nav aria-label="Разделы">
		<span class="nav__pill" aria-hidden="true"></span>
		<?php foreach ( array_values( iluhin_nav_items() ) as $iluhin_i => $item ) : ?>
			<a href="<?php echo esc_url( $item['url'] ); ?>" style="--i:<?php echo (int) $iluhin_i; ?>" data-id="<?php echo esc_attr( $item['id'] ); ?>"<?php echo ( ! $front && 'blog' === $item['id'] && ( is_home() || is_singular( 'post' ) || is_archive() || is_page( 'blog' ) ) ) ? ' class="is-on" aria-current="page"' : ''; ?>><?php echo esc_html( $item['label'] ); ?></a>
		<?php endforeach; ?>
	</nav>
	<div class="rail__progress" aria-hidden="true"><span id="progress"></span></div>
</aside>
<div class="scrim" aria-hidden="true"></div>

<div class="dock glass lens" role="toolbar" aria-label="Вид сайта">
	<?php if ( $look['dock'] ) : ?>
		<div class="dock__group" role="group" aria-label="Цветовая схема">
			<span class="dock__pill" aria-hidden="true"></span>
			<button type="button" data-scheme="light" aria-label="Светлая тема" title="Светлая"><?php echo iluhin_icon( 'sun' ); // phpcs:ignore ?></button>
			<button type="button" data-scheme="grey" aria-label="Серая тема" title="Серая"><?php echo iluhin_icon( 'circle-half' ); // phpcs:ignore ?></button>
			<button type="button" data-scheme="dark" aria-label="Тёмная тема" title="Тёмная"><?php echo iluhin_icon( 'moon' ); // phpcs:ignore ?></button>
		</div>
		<?php if ( $front ) : ?>
			<span class="dock__sep dock__layout" aria-hidden="true"></span>
			<div class="dock__group dock__layout" role="group" aria-label="Навигация">
				<span class="dock__pill" aria-hidden="true"></span>
				<button type="button" data-layout="v" aria-label="Вертикальная прокрутка" title="Вертикально"><?php echo iluhin_icon( 'rows' ); // phpcs:ignore ?></button>
				<button type="button" data-layout="h" aria-label="Горизонтальная лента" title="Горизонтально"><?php echo iluhin_icon( 'columns' ); // phpcs:ignore ?></button>
			</div>
		<?php endif; ?>
	<?php endif; ?>
	<?php do_action( 'iluhin_dock' ); // a language switcher plugs in here ?>
	<button type="button" class="dock__menu" id="menuBtn" aria-label="Меню" aria-expanded="false" aria-controls="rail"><?php echo iluhin_icon( 'list', 'i-open' ) . iluhin_icon( 'x', 'i-close' ); // phpcs:ignore ?><span class="dock__menu-t">Меню</span></button>
	<div class="hint glass" id="hint" role="status"></div>
</div>

<main class="stage" id="content">
