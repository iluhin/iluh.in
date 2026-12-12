<?php
/**
 * Experience panel.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$s = iluhin_get( 'path' );
iluhin_panel_open( 'path' );
?>
<div class="cv"><div class="cv__grid">
<div class="cv__col">
<?php if ( ! empty( $s['work_title'] ) && ! empty( $s['education'] ) ) : ?>
	<h3 class="roles__title" data-r><?php echo esc_html( $s['work_title'] ); ?></h3>
<?php endif; ?>
<ol class="roles">
	<?php foreach ( $s['roles'] as $r ) : ?>
		<li data-r>
			<span class="num"><?php echo esc_html( $r['year'] ); ?></span>
			<div><h4><?php echo esc_html( $r['title'] ); ?></h4><?php if ( $r['text'] ) : ?><p><?php echo esc_html( $r['text'] ); ?></p><?php endif; ?></div>
		</li>
	<?php endforeach; ?>
</ol>
</div>
<?php if ( ! empty( $s['education'] ) ) : ?>
	<div class="cv__col">
	<?php
	// Scans open in the Iluhin Shortcodes lightbox when that plugin is active, otherwise as a plain file.
	if ( function_exists( 'ilus_assets' ) ) {
		ilus_assets( true );
	}
	?>
	<?php if ( $s['edu_title'] ) : ?>
		<h3 class="roles__title" data-r><?php echo esc_html( $s['edu_title'] ); ?></h3>
	<?php endif; ?>
	<ol class="roles roles--edu">
		<?php foreach ( $s['education'] as $e ) : ?>
			<?php $doc = ! empty( $e['doc'] ) ? wp_get_attachment_image_url( (int) $e['doc'], 'full' ) : ''; ?>
			<li data-r>
				<span class="num"><?php echo esc_html( $e['year'] ); ?></span>
				<div>
					<h4><?php echo esc_html( $e['title'] ); ?></h4>
					<?php if ( $e['text'] ) : ?><p><?php echo esc_html( $e['text'] ); ?></p><?php endif; ?>
					<?php if ( $doc ) : ?>
						<a class="roles__doc" href="<?php echo esc_url( $doc ); ?>" data-ilus-lightbox="image" data-title="<?php echo esc_attr( $e['title'] ); ?>"><?php echo iluhin_icon( 'arrow-up-right' ); // phpcs:ignore ?> Документ</a>
					<?php endif; ?>
				</div>
			</li>
		<?php endforeach; ?>
	</ol>
	</div>
<?php endif; ?>
</div></div>
<?php if ( $s['link_label'] && $s['link_url'] ) : ?>
	<p class="more" data-r><a class="link" href="<?php echo esc_url( iluhin_url( $s['link_url'] ) ); ?>"><?php echo esc_html( $s['link_label'] ); ?> <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></a></p>
<?php endif; ?>
<?php
iluhin_panel_close();
