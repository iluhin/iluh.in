<?php
/**
 * Hashtags in the text (#Слово) as links to the site search, and the screen with the switch.
 *
 * @package   IluhinTools
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

const ILUHIN_HASHTAGS_OPTION = 'iluhin_seo_hashtags'; // '1' or '0', on by default

add_filter( 'the_content', 'iluhin_hashtags_content', 12 ); // after shortcodes (11): their output is seen as tags, not text

/**
 * Links only hashtags the post itself contains, so colour codes printed by shortcodes and translated
 * hashtags stay plain text and every link finds at least this post.
 */
function iluhin_hashtags_content( $html ) {
	$post = get_post();
	if ( ! $post || is_feed() || false === strpos( $html, '#' ) || '1' !== get_option( ILUHIN_HASHTAGS_OPTION, '1' ) ) {
		return $html;
	}
	return iluhin_hashtags_link( $html, $post->post_content );
}

function iluhin_hashtags_link( $html, $source ) {
	$skip = '';
	$deep = 0;
	$out  = '';
	foreach ( wp_html_split( $html ) as $part ) {
		if ( '' !== $part && '<' === $part[0] ) {
			// Inside a link, code or a control the text stays as it is.
			if ( '' === $skip && preg_match( '/^<(a|pre|code|script|style|textarea|button|select|svg)\b/i', $part, $m ) ) {
				$skip = strtolower( $m[1] );
				$deep = 1;
			} elseif ( '' !== $skip && preg_match( '/^<(\/?)' . $skip . '\b/i', $part, $m ) ) {
				$deep += '' === $m[1] ? 1 : -1;
				$skip  = $deep ? $skip : '';
			}
		} elseif ( '' === $skip ) {
			$linked = preg_replace_callback(
				'/(?<![\p{L}\p{N}_&\/#])#(?=[\p{N}_]*\p{L})[\p{L}\p{N}_]+/u', // at least one letter: "#1" is a number
				function ( $m ) use ( $source ) {
					// shortcut: WordPress search matches the start of a word, so #кот also finds #котик; add a REGEXP to the query if that gets in the way.
					return false === mb_stripos( $source, $m[0] ) ? $m[0] : sprintf( '<a class="hashtag" href="%s" rel="nofollow">%s</a>', esc_url( home_url( '/?s=' . rawurlencode( $m[0] ) ) ), $m[0] );
				},
				$part
			);
			$part = null === $linked ? $part : $linked;
		}
		$out .= $part;
	}
	return $out;
}

add_filter(
	'iluhin_tools_modules',
	function ( $modules ) {
		if ( isset( $modules['seo'] ) ) {
			$modules['seo'] += array( 'page' => 'iseo', 'nav' => 'Ссылки' );
		}
		return $modules;
	}
);

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'iluhin-tools', 'Превью ссылок и SEO', 'Ссылки', 'manage_options', 'iseo', 'iluhin_hashtags_page' );
	}
);

add_action(
	'admin_init',
	function () {
		register_setting(
			'iluhin_seo',
			ILUHIN_HASHTAGS_OPTION,
			array(
				'type'              => 'string',
				'sanitize_callback' => function ( $in ) {
					return '1' === $in ? '1' : '0'; // an unticked switch is absent from the form
				},
			)
		);
	}
);

function iluhin_hashtags_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	iluhin_tools_shell_open( 'seo', 'Превью ссылок и SEO', 'Описание и карточка ссылки составляются сами, здесь настраиваются хештеги в тексте.' );
	settings_errors();
	echo '<form method="post" action="options.php" class="itk-cards" data-itk-form>';
	settings_fields( 'iluhin_seo' );
	printf(
		'<section class="itk-card itk-card--wide"><h3>Хештеги</h3><div class="itk-fields itk-fields--one"><div class="itk-field"><label class="itk-switch"><input type="checkbox" name="%s" value="1"%s><span class="itk-switch__ui"></span><span>Хештеги в тексте ведут на поиск</span></label><small class="itk-hint">Слово с решёткой, например #НетВозможностиНеСделать, становится ссылкой. По нажатию открываются все записи с таким же хештегом. Работает в записях, работах и на страницах, сам текст не меняется.</small></div></div></section>',
		esc_attr( ILUHIN_HASHTAGS_OPTION ),
		checked( get_option( ILUHIN_HASHTAGS_OPTION, '1' ), '1', false )
	);
	iluhin_tools_save_bar();
	echo '</form>';
	iluhin_tools_shell_close();
}
