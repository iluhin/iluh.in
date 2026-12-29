<?php
/**
 * Theme supports, content types and front-end assets.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'iluhin', ILUHIN_DIR . '/languages' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
		if ( iluhin_get( 'look', 'editor_style' ) ) {
			add_theme_support( 'editor-styles' );
			add_editor_style( array( 'assets/fonts/medeo/medeo.css', 'assets/css/editor-style.css' ) );
		}
		add_image_size( 'iluhin-card', 1000, 1400, true );
		add_image_size( 'iluhin-wide', 1024, 640, true );
	}
);

/** "Always fresh": pages are revalidated on every visit instead of being taken from the browser cache. */
add_action(
	'send_headers',
	function () {
		if ( ! is_admin() && iluhin_get( 'look', 'fresh' ) ) {
			header( 'Cache-Control: no-cache, must-revalidate' );
		}
	}
);

/** Widget area next to the blog; empty, the theme fills it with its own set (template-parts/blog-sidebar.php). */
add_action(
	'widgets_init',
	function () {
		register_sidebar(
			array(
				'id'            => 'blog',
				'name'          => 'Сайдбар блога',
				'description'   => 'Колонка на страницах блога. Включается в «Мой сайт» → «Блог». Пока здесь пусто, показываются блоки темы: поиск, об авторе, рубрики, свежие записи, метки. Их же можно добавить сюда по одному: виджеты «Илюхин: …».',
				'before_widget' => '<section id="%1$s" class="bside__box glass %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2 class="bside__title">',
				'after_title'   => '</h2>',
			)
		);
	}
);

/** Rewrite rules change with the theme version (new taxonomy URLs): flush once per change. */
add_action(
	'init',
	function () {
		if ( get_option( 'iluhin_rewrite_v' ) !== '2' ) {
			flush_rewrite_rules( false );
			update_option( 'iluhin_rewrite_v', '2', true );
		}
	},
	99
);

add_action(
	'after_switch_theme',
	function () {
		flush_rewrite_rules();
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		// Medeo Sans — шрифт текста экосистемы iluh.in (копия из iluhin/eco design/fonts/medeo, SIL OFL 1.1).
		wp_enqueue_style( 'iluhin-medeo', ILUHIN_URI . '/assets/fonts/medeo/medeo.css', array(), iluhin_ver( '/assets/fonts/medeo/medeo.css' ) );
		wp_enqueue_style( 'iluhin', ILUHIN_URI . '/assets/css/main.css', array( 'iluhin-medeo' ), iluhin_ver( '/assets/css/main.css' ) );
		wp_enqueue_script( 'iluhin', ILUHIN_URI . '/assets/js/main.js', array(), iluhin_ver( '/assets/js/main.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_localize_script(
			'iluhin',
			'ILUHIN',
			apply_filters(
				'iluhin_script_data',
				array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'iluhin_contact' ),
				'email'   => iluhin_get( 'contact', 'email' ),
				'refract' => (bool) iluhin_get( 'look', 'refract' ),
				'drag'    => (bool) iluhin_get( 'look', 'drag' ),
				'i18n'    => iluhin_js_strings(),
				'build'   => iluhin_get( 'look', 'fresh' ) ? array(
					'id'  => iluhin_build(),
					'url' => ILUHIN_URI . '/build.txt',
				) : null,
				'privacy' => iluhin_privacy_page() ? array(
					'url'   => get_permalink( iluhin_privacy_page() ),
					'pages' => rest_url( 'wp/v2/pages' ),
				) : null,
				)
			)
		);

		if ( is_front_page() && 'particles' === iluhin_get( 'hero', 'effect' ) ) {
			wp_enqueue_script( 'iluhin-particles', ILUHIN_URI . '/assets/js/particles.js', array(), iluhin_ver( '/assets/js/particles.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		}
		if ( is_front_page() && in_array( iluhin_get( 'hero', 'effect' ), array( 'liquid', 'slices', 'spot' ), true ) ) {
			wp_enqueue_script( 'iluhin-hero-fx', ILUHIN_URI . '/assets/js/hero-fx.js', array(), iluhin_ver( '/assets/js/hero-fx.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		}

		if ( is_404() ) {
			wp_enqueue_style( 'iluhin-notfound', ILUHIN_URI . '/assets/css/notfound.css', array( 'iluhin' ), iluhin_ver( '/assets/css/notfound.css' ) );
			wp_enqueue_script( 'iluhin-notfound', ILUHIN_URI . '/assets/js/notfound.js', array(), iluhin_ver( '/assets/js/notfound.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		}

		$accent = iluhin_accent();
		if ( $accent && '#ffb627' !== strtolower( $accent ) ) {
			// darker accents (blue, violet, red) need white text on buttons
			list( $r, $g, $b ) = sscanf( $accent, '#%02x%02x%02x' );
			$light = ( 0.2126 * $r + 0.7152 * $g + 0.0722 * $b ) / 255 >= 0.5;
			wp_add_inline_style( 'iluhin', ':root{--acc-custom:' . $accent . '}' . ( $light ? '' : 'html[data-scheme]{--on-acc:#fff}' ) );
		}
	}
);

/** Preload fonts and the hero portrait; restore the saved scheme before first paint. */
add_action(
	'wp_head',
	function () {
		foreach ( array( 'oswald-cyrillic', 'medeo/MedeoSansVariable' ) as $font ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( ILUHIN_URI . '/assets/fonts/' . $font . '.woff2' ) );
		}
		if ( is_front_page() ) {
			printf( '<link rel="preload" as="image" href="%s">' . "\n", esc_url( iluhin_field_image( 'hero', 'photo' ) ) );
		}
		$look = iluhin_get( 'look' );
		?>
<script>(function(d){try{var s=localStorage.getItem("iluhin-scheme"),l=localStorage.getItem("iluhin-layout"),def=<?php echo wp_json_encode( $look['scheme'] ); ?>,dock=<?php echo $look['dock'] ? 'true' : 'false'; ?>;if(!dock){s=null;l=null}if(!s){s=def==="auto"?(matchMedia("(prefers-color-scheme: light)").matches?"light":"dark"):def}d.dataset.scheme=s;d.dataset.layout=l||<?php echo wp_json_encode( $look['layout'] ); ?>}catch(e){d.dataset.scheme="dark";d.dataset.layout="v"}try{if(sessionStorage.getItem("iluhin-visit"))d.classList.remove("is-loading");sessionStorage.setItem("iluhin-visit","1")}catch(e){}})(document.documentElement);</script>
		<?php
	},
	1
);

add_filter(
	'excerpt_length',
	function () {
		return 22;
	}
);

add_filter(
	'excerpt_more',
	function () {
		return '…';
	}
);

// Lighter front end: the theme ships its own icons, emoji scripts are not needed.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
