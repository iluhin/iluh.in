<?php
/**
 * A protected post, page or work before its password: the title and the lock (inc/lock.php), nothing else.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

// the kicker already says it is closed, so the title loses the core "Protected:" prefix
add_filter(
	'protected_title_format',
	function () {
		return '%s';
	}
);

$iluhin_kickers = array(
	'post'      => 'Закрытая запись',
	'portfolio' => 'Закрытая работа',
);

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'ilu-page ilu-page--article ilu-page--locked' ); ?>>
		<?php
		get_template_part(
			'template-parts/page-head',
			null,
			array(
				'title'  => get_the_title(),
				'kicker' => iluhin_text( isset( $iluhin_kickers[ get_post_type() ] ) ? $iluhin_kickers[ get_post_type() ] : 'Закрытая страница' ),
			)
		);
		echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts
		?>
	</article>
	<?php
endwhile;

get_footer();
