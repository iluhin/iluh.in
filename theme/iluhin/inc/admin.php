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
	$accent = iluhin_get( 'look', 'accent' );
	wp_add_inline_style( 'iluhin-admin', '.ilu{--acc:' . ( $accent ? $accent : '#ffb627' ) . '}' );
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
		if ( 'iluhin' === $theme->get_stylesheet() ) {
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
				<nav class="ilu-tabs" role="tablist" aria-label="Разделы настроек" aria-orientation="vertical">
					<?php foreach ( $schema as $sec => $def ) : ?>
						<?php $off = isset( $def['fields']['enabled'] ) && empty( $values[ $sec ]['enabled'] ); ?>
						<button type="button" role="tab" id="tab-<?php echo esc_attr( $sec ); ?>" aria-controls="sec-<?php echo esc_attr( $sec ); ?>" data-sec="<?php echo esc_attr( $sec ); ?>" class="<?php echo $off ? 'is-off' : ''; ?>">
							<span class="dashicons dashicons-<?php echo esc_attr( $def['icon'] ); ?>"></span>
							<span class="ilu-tabs__t"><?php echo esc_html( $def['title'] ); ?></span>
							<span class="ilu-tabs__off" title="Раздел скрыт">скрыт</span>
						</button>
					<?php endforeach; ?>
				</nav>

				<div class="ilu-panes">
					<?php foreach ( $schema as $sec => $def ) : ?>
						<section class="ilu-pane" role="tabpanel" id="sec-<?php echo esc_attr( $sec ); ?>" aria-labelledby="tab-<?php echo esc_attr( $sec ); ?>" hidden>
							<div class="ilu-pane__head">
								<h2><?php echo esc_html( $def['title'] ); ?></h2>
								<?php if ( isset( $def['fields']['enabled'] ) ) : ?>
									<label class="ilu-switch">
										<input type="checkbox" name="<?php echo esc_attr( ILUHIN_OPTION . "[$sec][enabled]" ); ?>" value="1" <?php checked( ! empty( $values[ $sec ]['enabled'] ) ); ?> data-toggle="<?php echo esc_attr( $sec ); ?>">
										<span class="ilu-switch__ui" aria-hidden="true"></span>
										<span>Показывать на главной</span>
									</label>
								<?php endif; ?>
							</div>
							<div class="ilu-grid">
								<?php
								foreach ( $def['fields'] as $key => $field ) {
									if ( 'enabled' === $key ) {
										continue;
									}
									iluhin_admin_field( ILUHIN_OPTION . "[$sec][$key]", $field, $values[ $sec ][ $key ], "$sec-$key" );
								}
								?>
							</div>
						</section>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="ilu-bar">
				<span class="ilu-bar__state" id="iluState" aria-live="polite"></span>
				<button type="submit" class="ilu-btn" id="iluSave"><span>Сохранить</span></button>
			</div>
		</form>
		<div class="ilu-toast<?php echo $saved ? ' is-on' : ''; ?>" id="iluToast" role="status"><?php echo $saved ? 'Сохранено. Изменения уже на сайте.' : ''; ?></div>
	</div>
	<?php
}

/** Wide fields take the full row of the two-column grid. */
function iluhin_admin_is_wide( $field ) {
	return in_array( $field['type'], array( 'textarea', 'repeater', 'image', 'icon' ), true ) || ( 'select' === $field['type'] );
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

	echo '<div class="' . esc_attr( $class ) . '">';

	switch ( $type ) {
		case 'checkbox':
			printf(
				'<label class="ilu-check"><input type="checkbox" name="%s" value="1" %s><span>%s</span></label>%s',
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
					empty( $field['swatch'] ) ? '' : ' style="--sw:' . esc_attr( $opt ) . '"'
				);
			}
			echo '</div>' . $help; // phpcs:ignore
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
				'<span class="ilu-label">%1$s</span><div class="ilu-media" data-default="%2$s"><img src="%3$s" alt=""><div><input type="hidden" name="%4$s" value="%5$s"><button type="button" class="ilu-btn ilu-btn--ghost" data-pick>Выбрать фото</button><button type="button" class="ilu-link" data-reset %6$s>Вернуть исходное</button>%7$s</div></div>',
				esc_html( $label ),
				esc_url( iluhin_image( 0, 'medium', $default ) ),
				esc_url( iluhin_image( $current, 'medium', $default ) ),
				esc_attr( $name ),
				esc_attr( $current ),
				$current ? '' : 'hidden',
				$help // phpcs:ignore
			);
			break;

		case 'repeater':
			iluhin_admin_repeater( $name, $field, is_array( $value ) ? $value : array(), $id );
			break;

		default:
			$input = array(
				'text'   => 'text',
				'url'    => 'text',
				'email'  => 'email',
				'number' => 'number',
				'color'  => 'color',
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
	printf( '<span class="ilu-label">%s</span>', esc_html( $field['label'] ) );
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
	$first = '';
	foreach ( $field['fields'] as $k => $sub ) {
		if ( in_array( $sub['type'], array( 'text', 'textarea' ), true ) && ! empty( $row[ $k ] ) ) {
			$first = $row[ $k ];
			break;
		}
	}
	?>
	<li class="ilu-row">
		<div class="ilu-row__bar">
			<span class="ilu-row__title"><?php echo esc_html( $first ? wp_trim_words( $first, 8 ) : 'Новый пункт' ); ?></span>
			<button type="button" class="ilu-ico" data-up title="Выше" aria-label="Поднять выше"><span class="dashicons dashicons-arrow-up-alt2"></span></button>
			<button type="button" class="ilu-ico" data-down title="Ниже" aria-label="Опустить ниже"><span class="dashicons dashicons-arrow-down-alt2"></span></button>
			<button type="button" class="ilu-ico ilu-ico--del" data-del title="Удалить" aria-label="Удалить пункт"><span class="dashicons dashicons-trash"></span></button>
		</div>
		<div class="ilu-grid">
			<?php
			foreach ( $field['fields'] as $k => $sub ) {
				iluhin_admin_field( $name . "[$i][$k]", $sub, isset( $row[ $k ] ) ? $row[ $k ] : ( 'checkbox' === $sub['type'] ? false : '' ), "$id-$i-$k" );
			}
			?>
		</div>
	</li>
	<?php
}
