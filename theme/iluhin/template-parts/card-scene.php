<?php
/** Decorative artwork in the front-page frame. */
defined( 'ABSPATH' ) || exit;
$panel  = $args['panel'];
$paper = 'prices' === $panel;
$art   = ILUHIN_URI . '/assets/art/' . ( 'reviews' === $panel ? 'letter' : ( 'services' === $panel ? 'services-work' : $panel ) );
$src   = $art . ( $paper && 0 === stripos( get_bloginfo( 'language' ), 'en' ) ? '-en' : '' ) . '.webp';
?>
<div class="ilu-scene ilu-scene--<?php echo esc_attr( $panel ); ?>" aria-hidden="true">
	<img class="ilu-art" alt="" loading="lazy" decoding="async" src="<?php echo esc_url( $src ); ?>"
		<?php if ( $paper ) : ?>
			data-ink-ru="<?php echo esc_url( $art . '.webp' ); ?>" data-ink-en="<?php echo esc_url( $art . '-en.webp' ); ?>"
		<?php endif; ?>
	>
	<?php if ( 'services' === $panel ) : ?>
<svg class="ilu-devices" viewBox="0 0 1086 1448" preserveAspectRatio="none" focusable="false"><defs><filter id="iluPenSoft"><feGaussianBlur stdDeviation="3"/></filter><linearGradient id="iluPenShine" x1="0%" y1="0%" x2="0%" y2="100%"><stop stop-color="#fff" stop-opacity=".05"/><stop offset=".25" stop-color="#fff" stop-opacity=".48"/><stop offset=".45" stop-color="#fff" stop-opacity="0"/><stop offset="1" stop-opacity=".72"/></linearGradient></defs><rect transform="rotate(18.5 895 1305)" x="795" y="1288" width="201" height="34" rx="4" fill="currentColor" filter="url(#iluPenSoft)"/><rect transform="rotate(18.5 895 1305)" x="795" y="1288" width="201" height="34" rx="4" fill="url(#iluPenShine)" filter="url(#iluPenSoft)"/>
  <g fill="currentColor">
    <rect x="463" y="564" width="20" height="21" rx="2"/>
    <rect x="666" y="563" width="44" height="22" rx="3"/>
    <rect x="438" y="698" width="69" height="20" rx="3" transform="rotate(-1 473 708)"/>
    <path d="M244 731h2v13h-2zM62 552h2v28h-2z"/>
  </g>
  <path d="M468 574h10m-5-5v10" stroke="#181819" stroke-width="1.7"/>
  <g fill="#121213" text-anchor="middle" font-family="Medeo Sans,sans-serif" font-weight="600">
    <g class="ilu-device-ru"><text x="688" y="577" font-size="8">Обновить</text><text x="472" y="712" font-size="10">Начать</text></g>
    <g class="ilu-device-en"><text x="688" y="577" font-size="9">Update</text><text x="472" y="712" font-size="10">Get Started</text></g>
  </g>
  <rect x="931" y="837" width="21" height="4" rx="2" fill="currentColor"/>
</svg>
	<?php endif; ?>
	<?php if ( 'reviews' === $panel ) : ?>
	<svg class="ilu-letter" viewBox="0 0 543 724" preserveAspectRatio="none" focusable="false"><g transform="translate(53 369) rotate(-12) skewX(-5)"><text x="0" y="0">Илья, спасибо!</text><text x="3" y="46">Теперь я сам меняю</text><text x="6" y="92">фото и тексты на сайте.</text><text x="9" y="138">Всё оказалось просто!</text></g></svg>
	<?php endif; ?>
</div>
