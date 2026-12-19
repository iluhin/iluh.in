<?php
/**
 * Blog sidebar boxes. Each one is a real widget for "Сайдбар блога", and while that area is empty
 * template-parts/blog-sidebar.php shows them all as the theme's default set.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

/** Box kinds in default order: kind => array( widget name, default title, description ). */
function iluhin_bside_kinds() {
	return array(
		'search' => array( 'Поиск по блогу', '', 'Строка поиска по записям блога.' ),
		'about'  => array( 'Об авторе', get_bloginfo( 'name' ), 'Фото из раздела «Обо мне», текст из настроек блога и кнопка «Обсудить задачу».' ),
		'cats'   => array( 'Рубрики', 'Рубрики', 'Рубрики блога с числом записей.' ),
		'recent' => array( 'Свежие записи', 'Свежие записи', 'Четыре последние записи с миниатюрами.' ),
		'tags'   => array( 'Метки', 'Метки', 'Двадцать самых частых меток.' ),
	);
}

/** Search form for posts. $class: extra classes of the form. */
function iluhin_search_form( $class = '' ) {
	ob_start();
	?>
	<form class="bsearch <?php echo esc_attr( $class ); ?>" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<?php echo iluhin_icon( 'magnifying-glass' ); // phpcs:ignore -- fixed markup ?>
		<input type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="Поиск по блогу" aria-label="Поиск по блогу" required>
		<input type="hidden" name="post_type" value="post">
		<button type="submit" class="bsearch__go">Найти</button>
	</form>
	<?php
	return ob_get_clean();
}

/** Inner markup of a box, or '' when it has nothing to show. */
function iluhin_bside_body( $kind ) {
	ob_start();
	switch ( $kind ) {
		case 'search':
			echo iluhin_search_form(); // phpcs:ignore -- escaped inside
			break;

		case 'about':
			$text = iluhin_get( 'blog', 'sidebar_about' );
			if ( $text ) {
				echo '<p>' . iluhin_kses_inline( $text ) . '</p>';
			}
			echo '<a class="btn btn--acc" href="#discuss" data-discuss="Из блога">Обсудить задачу</a>';
			break;

		case 'cats':
			$terms = get_terms(
				array(
					'taxonomy'   => 'category',
					'hide_empty' => true,
					'exclude'    => array( (int) get_option( 'default_category' ) ),
				)
			);
			if ( ! $terms || is_wp_error( $terms ) ) {
				break;
			}
			echo '<ul class="bside__cats">';
			foreach ( $terms as $t ) {
				printf(
					'<li><a href="%s"%s>%s <small>%d</small></a></li>',
					esc_url( get_term_link( $t ) ),
					is_category( $t->term_id ) ? ' aria-current="page"' : '',
					esc_html( $t->name ),
					(int) $t->count
				);
			}
			echo '</ul>';
			break;

		case 'recent':
			$recent = get_posts(
				array(
					'numberposts'  => 4,
					'post__not_in' => is_singular( 'post' ) ? array( get_the_ID() ) : array(),
				)
			);
			if ( ! $recent ) {
				break;
			}
			echo '<ul class="bside__posts">';
			foreach ( $recent as $p ) {
				printf(
					'<li><a href="%s">%s<span><small>%s</small>%s</span></a></li>',
					esc_url( get_permalink( $p ) ),
					get_the_post_thumbnail( $p, 'thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) ),
					esc_html( get_the_date( 'j F Y', $p ) ),
					esc_html( get_the_title( $p ) )
				);
			}
			echo '</ul>';
			break;

		case 'tags':
			$tags = get_tags( array( 'orderby' => 'count', 'order' => 'DESC', 'number' => 20 ) );
			if ( ! $tags || is_wp_error( $tags ) ) {
				break;
			}
			echo '<p class="bside__tags">';
			foreach ( $tags as $t ) {
				printf( '<a href="%s">#%s</a> ', esc_url( get_tag_link( $t ) ), esc_html( $t->name ) );
			}
			echo '</p>';
			break;
	}
	return trim( ob_get_clean() );
}

/** A whole box with the area's wrappers; $args as dynamic_sidebar gives them. */
function iluhin_bside_box( $kind, $title, $args ) {
	$body = iluhin_bside_body( $kind );
	if ( '' === $body ) {
		return;
	}
	$head = '';
	if ( 'about' === $kind ) { // the portrait sits above the name
		$photo = iluhin_field_image( 'about', 'card_image', 'medium' );
		$head  = $photo ? '<img src="' . esc_url( $photo ) . '" alt="" loading="lazy" width="64" height="64">' : '';
	}
	echo $args['before_widget'] . $head; // phpcs:ignore -- area markup
	if ( '' !== $title ) {
		echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore -- area markup
	}
	echo $body . $args['after_widget']; // phpcs:ignore -- escaped above
}

/** The theme's default set, for a sidebar without widgets. */
function iluhin_bside_defaults() {
	foreach ( iluhin_bside_kinds() as $kind => $info ) {
		iluhin_bside_box(
			$kind,
			$info[1],
			array(
				'before_widget' => '<section class="bside__box glass bside__' . $kind . '">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2 class="bside__title">',
				'after_title'   => '</h2>',
			)
		);
	}
}

/** One widget class, one registered instance per box kind. */
class Iluhin_Blog_Widget extends WP_Widget {
	/** @var string Box kind, a key of iluhin_bside_kinds(). */
	private $kind;

	public function __construct( $kind = 'about' ) {
		$this->kind = $kind;
		$info       = iluhin_bside_kinds()[ $kind ];
		parent::__construct(
			'iluhin_' . $kind,
			'Илюхин: ' . $info[0],
			array(
				'classname'             => 'bside__' . $kind,
				'description'           => $info[2],
				'show_instance_in_rest' => true,
			)
		);
	}

	public function widget( $args, $instance ) {
		$title = isset( $instance['title'] ) ? $instance['title'] : iluhin_bside_kinds()[ $this->kind ][1];
		iluhin_bside_box( $this->kind, (string) $title, $args );
	}

	public function form( $instance ) {
		$title = isset( $instance['title'] ) ? $instance['title'] : iluhin_bside_kinds()[ $this->kind ][1];
		printf(
			'<p><label for="%1$s">Заголовок</label><input class="widefat" id="%1$s" name="%2$s" type="text" value="%3$s"></p><p class="description">%4$s Пустой заголовок не показывается.</p>',
			esc_attr( $this->get_field_id( 'title' ) ),
			esc_attr( $this->get_field_name( 'title' ) ),
			esc_attr( $title ),
			esc_html( iluhin_bside_kinds()[ $this->kind ][2] )
		);
		return '';
	}

	public function update( $new_instance, $old_instance ) {
		return array( 'title' => sanitize_text_field( isset( $new_instance['title'] ) ? $new_instance['title'] : '' ) );
	}
}

add_action(
	'widgets_init',
	function () {
		foreach ( array_keys( iluhin_bside_kinds() ) as $kind ) {
			register_widget( new Iluhin_Blog_Widget( $kind ) );
		}
	}
);
