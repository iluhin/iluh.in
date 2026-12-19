<?php
/**
 * Site header: frame, rail navigation and the view dock.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$look  = iluhin_get( 'look' );
$bg_intensity = max( 0, min( 100, (int) ( $look['bg_intensity'] ?? 85 ) ) );
$front = is_front_page();
$preloader  = iluhin_preloader();
$html_class = $preloader ? 'is-loading' : '';
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> class="<?php echo esc_attr( $html_class ); ?>" data-scheme="dark" data-layout="v" data-menu="<?php echo esc_attr( $look['menu'] ); ?>" data-mmenu="<?php echo esc_attr( $look['mmenu'] ); ?>" data-bg="<?php echo esc_attr( $bg_intensity ? $look['bg'] : 'off' ); ?>" data-bg-intensity="<?php echo (int) $bg_intensity; ?>">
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

<?php if ( $preloader ) : ?>
<div class="loader loader--<?php echo esc_attr( $preloader ); ?>" aria-hidden="true">
	<div class="loader__in">
		<?php if ( 'draw' === $preloader ) : ?>
			<svg class="loader__draw" viewBox="0 0 64 64"><rect x="6" y="6" width="9" height="9"/><path pathLength="100" d="M22 6h36v52H6V22h9v27h34V15H22z"/><path pathLength="100" d="M22 22h20v20h-8V30h-4v12h-8z"/></svg>
		<?php elseif ( 'drop' === $preloader ) : ?>
			<div class="loader__drop"><span></span></div>
		<?php else : ?>
			<?php get_template_part( 'template-parts/logo' ); ?>
		<?php endif; ?>
		<?php if ( 'bars' === $preloader ) : ?>
			<div class="loader__bars"><span></span><span></span><span></span><span></span><span></span></div>
		<?php elseif ( 'curtain' === $preloader ) : ?>
			<div class="loader__line"></div>
		<?php endif; ?>
		<?php echo 'curtain' === $preloader ? '' : esc_html( iluhin_text( 'Загружаю' ) ); ?>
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
			<a href="<?php echo esc_url( $item['url'] ); ?>" style="--i:<?php echo (int) $iluhin_i; ?>" data-id="<?php echo esc_attr( $item['id'] ); ?>"<?php echo ( ! $front && 'blog' === $item['id'] && ( is_home() || is_singular( 'post' ) || is_archive() || is_page( 'blog' ) ) ) ? ' class="is-on" aria-current="page"' : ''; ?>><?php echo iluhin_kses_inline( $item['label'], 'format' ); ?></a>
		<?php endforeach; ?>
	</nav>
	<div class="rail__progress" aria-hidden="true"><span id="progress"></span></div>
</aside>
<div class="scrim" aria-hidden="true"></div>

<div class="dock glass lens" role="toolbar" aria-label="Вид сайта">
	<?php if ( $look['dock'] ) : ?>
		<div class="dock__view">
			<button type="button" class="dock__gear" popovertarget="viewPanel" aria-label="Настроить вид сайта" title="Вид сайта"><?php echo iluhin_icon( 'gear-six' ); // phpcs:ignore ?></button>
			<div id="viewPanel" class="dock__panel glass" popover>
				<p class="dock__panel-t">Тема</p>
				<div class="dock__group" role="group" aria-label="Цветовая схема">
					<span class="dock__pill" aria-hidden="true"></span>
					<button type="button" data-scheme="light" aria-label="Светлая тема"><?php echo iluhin_icon( 'sun' ); // phpcs:ignore ?><span>Светлая</span></button>
					<button type="button" data-scheme="grey" aria-label="Серая тема"><?php echo iluhin_icon( 'circle-half' ); // phpcs:ignore ?><span>Серая</span></button>
					<button type="button" data-scheme="dark" aria-label="Тёмная тема"><?php echo iluhin_icon( 'moon' ); // phpcs:ignore ?><span>Тёмная</span></button>
				</div>
				<?php if ( $front ) : ?>
					<p class="dock__panel-t dock__layout">Навигация</p>
					<div class="dock__group dock__layout" role="group" aria-label="Навигация">
						<span class="dock__pill" aria-hidden="true"></span>
						<button type="button" data-layout="v" aria-label="Вертикальная прокрутка"><?php echo iluhin_icon( 'rows' ); // phpcs:ignore ?><span>Вертикально</span></button>
						<button type="button" data-layout="h" aria-label="Горизонтальная лента"><?php echo iluhin_icon( 'columns' ); // phpcs:ignore ?><span>Горизонтально</span></button>
					</div>
				<?php endif; ?>
			</div>
		</div>
	<?php endif; ?>
	<?php do_action( 'iluhin_dock' ); // a language switcher plugs in here ?>
	<button type="button" class="dock__menu" id="menuBtn" aria-label="Меню" aria-expanded="false" aria-controls="rail"><?php echo iluhin_icon( 'list', 'i-open' ) . iluhin_icon( 'x', 'i-close' ); // phpcs:ignore ?><span class="dock__menu-t">Меню</span></button>
	<div class="hint glass" id="hint" role="status"></div>
</div>

<main class="stage" id="content">
