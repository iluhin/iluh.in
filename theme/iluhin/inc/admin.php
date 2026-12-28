<?php
/**
 * "Мой сайт": the theme settings screen. Rendered from iluhin_schema(), saved through the Settings API.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

const ILUHIN_PAGE = 'iluhin';

add_action(
	'admin_menu',
	function () {
		add_menu_page( 'Мой сайт', 'Мой сайт', 'manage_options', ILUHIN_PAGE, 'iluhin_admin_page', 'dashicons-id-alt', 3 );
	}
);

add_action( 'admin_enqueue_scripts', 'iluhin_admin_assets' );

function iluhin_admin_assets( $hook ) {
	if ( 'toplevel_page_' . ILUHIN_PAGE !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'iluhin-admin', ILUHIN_URI . '/assets/css/admin.css', array(), iluhin_ver( '/assets/css/admin.css' ) );
	wp_enqueue_script( 'iluhin-admin', ILUHIN_URI . '/assets/js/admin.js', array(), iluhin_ver( '/assets/js/admin.js' ), true );
	wp_add_inline_style( 'iluhin-admin', '.ilu{--acc:' . iluhin_accent() . '}' );
}

add_filter(
	'admin_footer_text',
	function ( $text ) {
		$screen = get_current_screen();
		if ( $screen && 'toplevel_page_' . ILUHIN_PAGE === $screen->id ) {
			return 'Тема Iluhin © ' . gmdate( 'Y' ) . ' Илья Анисимов. Все права защищены.';
		}
		return $text;
	}
);

/** Link to the settings screen on the Themes page. */
add_filter(
	'theme_action_links',
	function ( $links, $theme ) {
		if ( get_stylesheet() === $theme->get_stylesheet() ) {
			array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . ILUHIN_PAGE ) ) . '">Настройки</a>' );
		}
		return $links;
	},
	10,
	2
);

function iluhin_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$schema = iluhin_schema();
	$values = iluhin_settings();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display flag set by options.php redirect.
	$saved = ! empty( $_GET['settings-updated'] );
	?>
	<div class="wrap ilu">
		<?php echo file_get_contents( ILUHIN_DIR . '/assets/icons.svg' ); // phpcs:ignore ?>
		<h1 class="screen-reader-text">Мой сайт</h1>
		<header class="ilu-top">
			<div class="ilu-brand">
				<span class="ilu-logo"><?php get_template_part( 'template-parts/logo' ); ?></span>
				<div><b>Мой сайт</b><small>Всё, что видно на главной, меняется здесь</small></div>
			</div>
			<nav class="ilu-quick">
				<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=portfolio' ) ); ?>"><span class="dashicons dashicons-format-gallery"></span>Добавить работу</a>
				<a href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>"><span class="dashicons dashicons-edit"></span>Написать запись</a>
				<a class="ilu-btn ilu-btn--ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">Открыть сайт<span class="dashicons dashicons-external"></span></a>
			</nav>
		</header>

		<form method="post" action="options.php" class="ilu-form" id="iluForm">
			<?php settings_fields( 'iluhin' ); ?>
			<div class="ilu-body">
				<div class="ilu-side">
					<label class="ilu-find">
						<span class="dashicons dashicons-search" aria-hidden="true"></span>
						<input type="search" id="iluFind" placeholder="Найти настройку" aria-label="Найти настройку" autocomplete="off">
					</label>
					<nav class="ilu-tabs" role="tablist" aria-label="Разделы настроек" aria-orientation="vertical">
						<?php foreach ( iluhin_admin_groups( $schema ) as $group => $secs ) : ?>
							<p class="ilu-tabs__g"><?php echo esc_html( $group ); ?></p>
							<?php foreach ( $secs as $sec ) : ?>
								<?php
								$def = $schema[ $sec ];
								$off = isset( $def['fields']['enabled'] ) && empty( $values[ $sec ]['enabled'] );
								?>
								<button type="button" role="tab" id="tab-<?php echo esc_attr( $sec ); ?>" aria-controls="sec-<?php echo esc_attr( $sec ); ?>" data-sec="<?php echo esc_attr( $sec ); ?>" class="<?php echo $off ? 'is-off' : ''; ?>">
									<span class="dashicons dashicons-<?php echo esc_attr( $def['icon'] ); ?>"></span>
									<span class="ilu-tabs__t"><?php echo esc_html( $def['title'] ); ?></span>
									<span class="ilu-tabs__off" title="Раздел скрыт">скрыт</span>
								</button>
							<?php endforeach; ?>
						<?php endforeach; ?>
					</nav>
				</div>

				<div class="ilu-panes">
					<?php foreach ( $schema as $sec => $def ) : ?>
						<section class="ilu-pane" role="tabpanel" id="sec-<?php echo esc_attr( $sec ); ?>" aria-labelledby="tab-<?php echo esc_attr( $sec ); ?>" hidden>
							<div class="ilu-pane__head">
								<h2><?php echo esc_html( $def['title'] ); ?></h2>
								<?php $view = iluhin_admin_view_url( $sec ); ?>
								<?php if ( $view ) : ?>
									<a class="ilu-view" href="<?php echo esc_url( $view ); ?>" target="_blank" rel="noopener">Открыть на сайте<span class="dashicons dashicons-external" aria-hidden="true"></span></a>
								<?php endif; ?>
								<?php if ( isset( $def['fields']['enabled'] ) ) : ?>
									<label class="ilu-switch">
										<input type="hidden" name="<?php echo esc_attr( ILUHIN_OPTION . "[$sec][enabled]" ); ?>" value="0"><input type="checkbox" name="<?php echo esc_attr( ILUHIN_OPTION . "[$sec][enabled]" ); ?>" value="1" <?php checked( ! empty( $values[ $sec ]['enabled'] ) ); ?> data-toggle="<?php echo esc_attr( $sec ); ?>">
										<span class="ilu-switch__ui" aria-hidden="true"></span>
										<span>Показывать на главной</span>
									</label>
								<?php endif; ?>
							</div>
							<div class="ilu-cards">
							<?php foreach ( iluhin_admin_blocks( $sec, $def['fields'] ) as $title => $keys ) : ?>
								<details class="ilu-block" open>
									<summary><span><?php echo esc_html( $title ); ?></span><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></summary>
									<?php iluhin_admin_block_fields( $sec, $def['fields'], $keys, $values ); ?>
								</details>
							<?php endforeach; ?>
							</div>
						</section>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="ilu-bar">
				<span class="ilu-bar__state" id="iluState" aria-live="polite"></span>
				<span class="ilu-bar__key">Удерживайте S · 1,5 с</span>
				<button type="submit" class="ilu-btn" id="iluSave"><span>Сохранить</span></button>
			</div>
		</form>
		<div class="ilu-toast<?php echo $saved ? ' is-on' : ''; ?>" id="iluToast" role="status"><?php echo $saved ? 'Сохранено. Изменения уже на сайте.' : ''; ?></div>
	</div>
	<?php
}

/** Sections in the side menu, grouped; a section missing from the map lands in the last group. */
function iluhin_admin_groups( $schema ) {
	$groups = array(
		'Главная страница' => array( 'hero', 'about', 'services', 'path', 'cases', 'prices', 'reviews', 'blog', 'contact' ),
		'Страницы'         => array( 'resume', 'notfound' ),
		'Оформление'       => array( 'look' ),
		'Ссылки и поиск'   => array( 'seo' ),
	);
	$listed = array();
	foreach ( $groups as $name => $secs ) {
		$groups[ $name ] = array_values( array_filter( $secs, fn( $s ) => isset( $schema[ $s ] ) ) );
		$listed          = array_merge( $listed, $groups[ $name ] );
	}
	$rest = array_diff( array_keys( $schema ), $listed );
	if ( $rest ) {
		$groups['Ссылки и поиск'] = array_merge( $groups['Ссылки и поиск'], array_values( $rest ) );
	}
	return array_filter( $groups );
}

/** Where a section can be seen on the site, for the "Открыть на сайте" link. */
function iluhin_admin_view_url( $sec ) {
	if ( 'blog' === $sec ) {
		return iluhin_url( iluhin_get( 'blog', 'all_url' ) );
	}
	if ( in_array( $sec, iluhin_panel_keys(), true ) ) {
		return home_url( '/#' . $sec );
	}
	if ( 'resume' === $sec ) {
		return home_url( '/resume/' );
	}
	if ( 'notfound' === $sec ) {
		return iluhin_notfound_url();
	}
	return in_array( $sec, array( 'hero', 'look', 'seo' ), true ) ? home_url( '/' ) : '';
}

/**
 * Cards of fields inside a section: by kind (texts, photos, look), every list on its own card.
 * Appearance has hand-made cards because its fields are all of one kind.
 *
 * @return array<string, string[]> Card title => field keys.
 */
function iluhin_admin_blocks( $sec, $fields ) {
	unset( $fields['enabled'] );
	$cards = array();
	if ( 'look' === $sec ) {
		$cards = array(
			'Цвет и фон'             => array( 'scheme', 'accent', 'accent_custom', 'bg', 'bg_intensity', 'refract' ),
			'Меню и навигация'       => array( 'layout', 'menu', 'mmenu', 'dock', 'drag', 'arrows' ),
			'Загрузка и редактор'    => array( 'preloader', 'fresh', 'editor_style' ),
			'Уведомление о работах'  => array( 'wip', 'wip_text' ),
			'Замок закрытых записей' => array( 'lock', 'lock_mode' ),
		);
	} elseif ( 'notfound' === $sec ) {
		$cards = array(
			'Вид'             => array( 'style', 'letter', 'search' ),
			'Тексты и кнопки' => array( 'kicker', 'heading', 'lead', 'cta', 'cta_url', 'cta2', 'cta2_url' ),
		);
	} elseif ( 'contact' === $sec ) {
		// by what the visitor sees, top to bottom: the card, ways to reach, networks, the form, the footer
		$cards = array(
			'Карточка на главной'  => array( 'nav', 'heading', 'card_title', 'card_image', 'card_video' ),
			'Плитки для связи'     => array(
				'lead',
				array(
					'Контакты' => array( 'ways_order' ),
					'Соцсети'  => array( 'social_title', 'social_order' ),
				),
			),
			'Ещё контакты'         => array( 'more' ),
			'Форма заявки'         => array( 'form_to', 'ask_title', 'ask_text', 'topics' ),
			'Подвал'               => array( 'copyright', 'chip', 'privacy_url' ),
			'Плашка про cookie'    => array( 'cookie_on', 'cookie_text', 'cookie_link', 'cookie_btn' ),
		);
	} else {
		// texts on one card, photos and look switches on another; a section this small gets one card
		$kind = array_fill_keys( array( 'image', 'select', 'checkbox', 'icon' ), 'Фото и вид' );
		$cards = array(
			'Тексты'     => array(),
			'Фото и вид' => array(),
		);
		foreach ( $fields as $key => $f ) {
			if ( 'repeater' === $f['type'] ) {
				$cards[ $f['label'] ] = array( $key );
			} else {
				$cards[ isset( $kind[ $f['type'] ] ) ? $kind[ $f['type'] ] : 'Тексты' ][] = $key;
			}
		}
		if ( count( $cards['Тексты'] ) + count( $cards['Фото и вид'] ) <= 3 ) {
			$cards = array( 'Настройки' => array_merge( $cards['Тексты'], $cards['Фото и вид'] ) ) + array_slice( $cards, 2, null, true );
		}
	}
	$placed = array();
	foreach ( $cards as $t => $keys ) {
		$cards[ $t ] = array();
		foreach ( $keys as $k ) {
			if ( is_array( $k ) ) {
				// side-by-side columns: column title => field keys
				$cols = array_filter( array_map( fn( $c ) => array_values( array_filter( $c, fn( $ck ) => isset( $fields[ $ck ] ) ) ), $k ) );
				$cards[ $t ][] = $cols;
				foreach ( $cols as $col ) {
					foreach ( $col as $ck ) {
						$placed = array_merge( $placed, array( $ck ), iluhin_admin_order_fields( $fields[ $ck ] ) );
					}
				}
			} elseif ( isset( $fields[ $k ] ) ) {
				$cards[ $t ][] = $k;
				$placed[]      = $k;
			}
		}
	}
	$rest = array_diff( array_keys( $fields ), $placed );
	if ( $rest ) {
		$cards['Ещё'] = array_values( $rest );
	}
	return array_filter( $cards );
}

/**
 * The fields of one card: keys render in the two-column grid, a nested array renders as titled columns.
 *
 * @param string $sec    Section key.
 * @param array  $fields Section fields.
 * @param array  $keys   Field keys or column arrays from iluhin_admin_blocks().
 * @param array  $values Saved settings.
 */
function iluhin_admin_block_fields( $sec, $fields, $keys, $values ) {
	echo '<div class="ilu-grid">';
	foreach ( $keys as $key ) {
		if ( is_array( $key ) ) {
			echo '<div class="ilu-cols is-wide">';
			foreach ( $key as $title => $col ) {
				echo '<div class="ilu-col"><h4 class="ilu-col__title">' . esc_html( $title ) . '</h4><div class="ilu-grid ilu-grid--one">';
				foreach ( $col as $ck ) {
					if ( 'order' === $fields[ $ck ]['type'] ) {
						iluhin_admin_order( $sec, $ck, $fields, $values );
					} else {
						iluhin_admin_field( ILUHIN_OPTION . "[$sec][$ck]", $fields[ $ck ], $values[ $sec ][ $ck ], "$sec-$ck" );
					}
				}
				echo '</div></div>';
			}
			echo '</div>';
			continue;
		}
		$field = $fields[ $key ];
		if ( 'repeater' === $field['type'] ) {
			$field['label'] = ''; // the card title already names the list
		}
		iluhin_admin_field( ILUHIN_OPTION . "[$sec][$key]", $field, $values[ $sec ][ $key ], "$sec-$key" );
	}
	echo '</div>';
}

/** Field keys an "order" field moves around; none for other fields. */
function iluhin_admin_order_fields( $field ) {
	return 'order' === $field['type'] ? array_merge( ...array_values( $field['items'] ) ) : array();
}

/**
 * An "order" field: its items' fields in the saved order, each with up/down buttons; the order
 * itself travels in a hidden input that admin.js rewrites on every move.
 */
function iluhin_admin_order( $sec, $key, $fields, $values ) {
	$field = $fields[ $key ];
	$keys  = iluhin_order_keys( $field, $values[ $sec ][ $key ] );
	printf( '<div class="ilu-order" data-order><input type="hidden" name="%s" value="%s">', esc_attr( ILUHIN_OPTION . "[$sec][$key]" ), esc_attr( implode( ',', $keys ) ) );
	foreach ( $keys as $item ) {
		printf( '<div class="ilu-order__item" data-key="%s"><div class="ilu-order__btns">', esc_attr( $item ) );
		echo '<button type="button" class="ilu-ico" data-oup title="Выше" aria-label="Поднять выше"><span class="dashicons dashicons-arrow-up-alt2"></span></button>';
		echo '<button type="button" class="ilu-ico" data-odown title="Ниже" aria-label="Опустить ниже"><span class="dashicons dashicons-arrow-down-alt2"></span></button>';
		echo '</div><div class="ilu-order__fields">';
		foreach ( $field['items'][ $item ] as $fk ) {
			if ( isset( $fields[ $fk ] ) ) {
				iluhin_admin_field( ILUHIN_OPTION . "[$sec][$fk]", $fields[ $fk ], $values[ $sec ][ $fk ], "$sec-$fk" );
			}
		}
		echo '</div></div>';
	}
	echo '</div>';
}

/** Wide fields take the full row of the two-column grid. */
function iluhin_admin_is_wide( $field ) {
	return in_array( $field['type'], array( 'textarea', 'repeater', 'image', 'icon', 'select' ), true ) || ! empty( $field['wide'] );
}

/**
 * Render one field.
 *
 * @param string $name  Input name.
 * @param array  $field Schema field.
 * @param mixed  $value Current value.
 * @param string $id    Unique id base.
 */
function iluhin_admin_field( $name, $field, $value, $id ) {
	$type  = $field['type'];
	$class = 'ilu-field ilu-field--' . $type . ( iluhin_admin_is_wide( $field ) ? ' is-wide' : '' );
	$label = isset( $field['label'] ) ? $field['label'] : '';
	$help  = isset( $field['help'] ) ? '<p class="ilu-help">' . esc_html( $field['help'] ) . '</p>' : '';
	if ( ! empty( $field['html'] ) ) {
		$label .= ' · HTML';
		$help .= '<p class="ilu-help">Оформление: &lt;strong&gt;, &lt;em&gt;, &lt;br&gt;, &lt;span class="ilu-accent"&gt;текст&lt;/span&gt;'
			. ( 'format' === $field['html'] ? '. Без ссылок.' : ', &lt;a href="/portfolio/"&gt;ссылка&lt;/a&gt;.' )
			. ( 'block' === $field['html'] ? ' Также доступны абзацы, списки и цитаты.' : '' ) . '</p>';
	}
	$cond  = '';
	if ( isset( $field['show_if'] ) ) {
		// shown only while a sibling select has a given value, e.g. the custom accent colour
		$cond = sprintf( ' data-show-if="%s" data-show-value="%s"', esc_attr( preg_replace( '/\[[^\[\]]*\]$/', '[' . $field['show_if'][0] . ']', $name ) ), esc_attr( $field['show_if'][1] ) );
	}

	echo '<div class="' . esc_attr( $class ) . '"' . $cond . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above

	if ( 'number' === $type && ! empty( $field['range'] ) ) {
		printf(
			'<label for="%1$s">%2$s</label><div style="display:flex;align-items:center;gap:12px"><input type="range" id="%1$s" name="%3$s" min="%4$d" max="%5$d" step="1" value="%6$d" style="flex:1;min-width:0;margin:0;cursor:pointer"><output for="%1$s" style="min-width:5ch;text-align:right;font-variant-numeric:tabular-nums">%6$d%%</output></div>',
			esc_attr( $id ),
			esc_html( $label ),
			esc_attr( $name ),
			(int) $field['min'],
			(int) $field['max'],
			(int) $value
		);
		echo $help . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above
		return;
	}

	switch ( $type ) {
		case 'checkbox':
			printf(
				'<label class="ilu-check"><input type="hidden" name="%1$s" value="0"><input type="checkbox" name="%1$s" value="1" %2$s><span>%3$s</span></label>%4$s',
				esc_attr( $name ),
				checked( ! empty( $value ), true, false ),
				esc_html( $label ),
				$help // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			);
			break;

		case 'textarea':
			printf( '<label for="%1$s">%2$s</label><textarea id="%1$s" name="%3$s" rows="4">%4$s</textarea>%5$s', esc_attr( $id ), esc_html( $label ), esc_attr( $name ), esc_textarea( $value ), $help ); // phpcs:ignore
			break;

		case 'select':
			printf( '<span class="ilu-label">%s</span><div class="ilu-seg%s" role="radiogroup" aria-label="%s">', esc_html( $label ), ( empty( $field['pics'] ) ? '' : ' ilu-seg--pics' ) . ( empty( $field['swatch'] ) ? '' : ' ilu-seg--swatch' ), esc_attr( $label ) );
			foreach ( $field['options'] as $opt => $text ) {
				printf(
					'<label class="ilu-seg__o" data-v="%1$s"%5$s><input type="radio" name="%2$s" value="%1$s" %3$s><span>%4$s</span></label>',
					esc_attr( $opt ),
					esc_attr( $name ),
					checked( (string) $value, (string) $opt, false ),
					esc_html( $text ),
					empty( $field['swatch'] ) ? '' : ' style="--sw:' . esc_attr( 'custom' === $opt ? 'conic-gradient(#f43f5e, #f59e0b, #a3e635, #22b8cf, #6366f1, #ec4899, #f43f5e)' : $opt ) . '"'
				);
			}
			echo '</div>';
			foreach ( isset( $field['notes'] ) ? $field['notes'] : array() as $opt => $note ) {
				printf( '<p class="ilu-note" data-note="%s"%s>%s</p>', esc_attr( $opt ), (string) $value === (string) $opt ? '' : ' hidden', wp_kses( $note, array( 'a' => array( 'href' => true, 'target' => true ) ) ) );
			}
			echo $help; // phpcs:ignore
			break;

		case 'icon':
			printf( '<span class="ilu-label">%s</span><div class="ilu-icons" role="radiogroup" aria-label="%s">', esc_html( $label ), esc_attr( $label ) );
			foreach ( iluhin_service_icons() as $icon => $text ) {
				printf(
					'<label class="ilu-icons__o" title="%3$s"><input type="radio" name="%1$s" value="%2$s" %4$s><svg aria-hidden="true"><use href="#i-%2$s"></use></svg><span class="screen-reader-text">%3$s</span></label>',
					esc_attr( $name ),
					esc_attr( $icon ),
					esc_attr( $text ),
					checked( (string) $value, $icon, false )
				);
			}
			echo '</div>';
			break;

		case 'image':
			$default = isset( $field['default'] ) && ! is_numeric( $field['default'] ) ? $field['default'] : '';
			$current = is_numeric( $value ) ? (int) $value : 0;
			printf(
				'<span class="ilu-label">%1$s</span><div class="ilu-media" data-default="%2$s"><img src="%3$s" alt="" %8$s><div><input type="hidden" name="%4$s" value="%5$s"><button type="button" class="ilu-btn ilu-btn--ghost" data-pick>Выбрать фото</button><button type="button" class="ilu-link" data-reset %6$s>Вернуть исходное</button>%7$s</div></div>',
				esc_html( $label ),
				esc_url( iluhin_image( 0, 'medium', $default ) ),
				esc_url( iluhin_image( $current, 'medium', $default ) ),
				esc_attr( $name ),
				esc_attr( $current ),
				$current ? '' : 'hidden',
				$help, // phpcs:ignore
				iluhin_image( $current, 'medium', $default ) ? '' : 'hidden' // no picture yet: no broken frame
			);
			break;

		case 'video':
			$default = isset( $field['default'] ) ? $field['default'] : '';
			$current = (int) $value;
			printf(
				'<span class="ilu-label">%1$s</span><div class="ilu-media" data-kind="video" data-default="%2$s"><video src="%3$s" muted playsinline preload="metadata"></video><div><input type="hidden" name="%4$s" value="%5$s"><button type="button" class="ilu-btn ilu-btn--ghost" data-pick>Выбрать видео</button><button type="button" class="ilu-link" data-clear %6$s>Убрать видео</button><button type="button" class="ilu-link" data-reset %7$s>%8$s</button>%9$s</div></div>',
				esc_html( $label ),
				esc_url( iluhin_video( 0, $default ) ),
				esc_url( iluhin_video( $current, $default ) ),
				esc_attr( $name ),
				esc_attr( $current ),
				$current < 0 || ( ! $current && ! $default ) ? 'hidden' : '',
				$current ? '' : 'hidden',
				$default ? 'Вернуть пример темы' : 'Без видео',
				$help // phpcs:ignore
			);
			break;

		case 'repeater':
			iluhin_admin_repeater( $name, $field, is_array( $value ) ? $value : array(), $id );
			break;

		case 'color':
			$past = '';
			if ( ! empty( $field['history'] ) ) {
				foreach ( array_pad( iluhin_accent_history(), 5, '' ) as $c ) {
					$past .= $c ? sprintf( '<button type="button" class="ilu-past" data-color-set="%1$s" style="--sw:%1$s">%1$s</button>', esc_attr( $c ) ) : '<span class="ilu-past" aria-hidden="true"></span>';
				}
				$past = '<div class="ilu-pasts" role="group" aria-label="Прошлые цвета">' . $past . '</div>';
			}
			// the text box holds the value; the palette only fills it
			printf(
				'<label for="%1$s">%2$s</label><div class="ilu-color"><input type="color" value="%3$s" aria-label="Палитра" data-color-for="%1$s"><input id="%1$s" type="text" name="%4$s" value="%3$s" maxlength="7" pattern="#[0-9a-fA-F]{6}" spellcheck="false">%6$s</div>%5$s',
				esc_attr( $id ),
				esc_html( $label ),
				esc_attr( $value ),
				esc_attr( $name ),
				$help, // phpcs:ignore
				$past // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above
			);
			break;

		default:
			$input = array(
				'text'   => 'text',
				'url'    => 'text',
				'email'  => 'email',
				'number' => 'number',
				'color'  => 'color',
				'date'   => 'date',
			);
			$extra = '';
			if ( 'number' === $type ) {
				$extra .= isset( $field['min'] ) ? ' min="' . (int) $field['min'] . '"' : '';
				$extra .= isset( $field['max'] ) ? ' max="' . (int) $field['max'] . '"' : '';
			}
			if ( 'url' === $type ) {
				$extra .= ' placeholder="/page/ или https://…"';
			}
			printf(
				'<label for="%1$s">%2$s</label><input id="%1$s" type="%3$s" name="%4$s" value="%5$s"%6$s>%7$s',
				esc_attr( $id ),
				esc_html( $label ),
				esc_attr( isset( $input[ $type ] ) ? $input[ $type ] : 'text' ),
				esc_attr( $name ),
				esc_attr( $value ),
				$extra, // phpcs:ignore
				$help // phpcs:ignore
			);
	}

	echo '</div>';
}

function iluhin_admin_repeater( $name, $field, $rows, $id ) {
	$max = isset( $field['max'] ) ? (int) $field['max'] : 30;
	if ( '' !== $field['label'] ) {
		printf( '<span class="ilu-label">%s</span>', esc_html( $field['label'] ) );
	}
	printf( '<div class="ilu-rep" data-max="%d">', (int) $max );
	echo '<ol class="ilu-rep__list">';
	foreach ( array_values( $rows ) as $i => $row ) {
		iluhin_admin_row( $name, $field, $row, $i, $id );
	}
	echo '</ol>';
	echo '<template>';
	iluhin_admin_row( $name, $field, array(), '__i__', $id );
	echo '</template>';
	printf(
		'<button type="button" class="ilu-btn ilu-btn--ghost ilu-rep__add" data-add>+ %s</button>',
		esc_html( isset( $field['add'] ) ? $field['add'] : 'Добавить' )
	);
	echo isset( $field['help'] ) ? '<p class="ilu-help">' . esc_html( $field['help'] ) . '</p>' : '';
	echo '</div>';
}

function iluhin_admin_row( $name, $field, $row, $i, $id ) {
	// the row is named by its title or caption, else by its first filled text ("> 7000" is not a name)
	$texts = array_keys( array_filter( $field['fields'], fn( $sub ) => in_array( $sub['type'], array( 'text', 'textarea' ), true ) ) );
	$texts = array_values( array_unique( array_merge( array_intersect( array( 'title', 'label', 'name' ), $texts ), $texts ) ) );
	$first = '';
	foreach ( $texts as $k ) {
		if ( ! empty( $row[ $k ] ) ) {
			$first = $row[ $k ];
			break;
		}
	}
	// a row of a few short boxes (like the numbers) fits on one line
	$line = count( $field['fields'] ) <= 4 && ! array_diff( array_column( $field['fields'], 'type' ), array( 'text', 'number' ) );
	?>
	<li class="ilu-row is-closed" data-names="<?php echo esc_attr( implode( ',', $texts ) ); ?>">
		<div class="ilu-row__bar">
			<button type="button" class="ilu-row__title" data-fold aria-expanded="false"><?php echo esc_html( $first ? wp_trim_words( $first, 8 ) : 'Новый пункт' ); ?></button>
			<button type="button" class="ilu-ico" data-up title="Выше" aria-label="Поднять выше"><span class="dashicons dashicons-arrow-up-alt2"></span></button>
			<button type="button" class="ilu-ico" data-down title="Ниже" aria-label="Опустить ниже"><span class="dashicons dashicons-arrow-down-alt2"></span></button>
			<button type="button" class="ilu-ico ilu-ico--del" data-del title="Удалить" aria-label="Удалить пункт"><span class="dashicons dashicons-trash"></span></button>
		</div>
		<div class="ilu-grid<?php echo $line ? ' ilu-grid--line' : ''; ?>"<?php echo $line ? ' style="--n:' . ( count( $field['fields'] ) + 1 ) . '"' : ''; ?>>
			<?php
			foreach ( $field['fields'] as $k => $sub ) {
				iluhin_admin_field( $name . "[$i][$k]", $sub, isset( $row[ $k ] ) ? $row[ $k ] : ( 'checkbox' === $sub['type'] ? false : '' ), "$id-$i-$k" );
			}
			?>
		</div>
	</li>
	<?php
}
