<?php
/**
 * PIN lock for password-protected posts, pages and works.
 *
 * A post whose password is four digits gets an animated lock (look -> lock in the settings) instead of
 * the standard form. The code still goes to wp-login.php?action=postpass, so the core cookie grants
 * access as usual. A protected single item renders inc/lock-page.php: only its title and the lock,
 * since several templates print covers, galleries and fields that the_content() alone does not hide.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

/** Lock variants offered in the settings; "form" keeps the standard WordPress form. */
function iluhin_lock_variants() {
	return array(
		'wheels' => 'Кодовые колёса',
		'dial'   => 'Сейфовый диск',
		'keypad' => 'Кнопки и засов',
		'flip'   => 'Перекидное табло',
		'form'   => 'Стандартная форма',
	);
}

/** Variant for a post, or '' when it gets the standard form (setting "form" or not a 4-digit password). */
function iluhin_lock_variant( $post = null ) {
	$post = get_post( $post );
	$kind = (string) iluhin_get( 'look', 'lock' );
	if ( ! $post || 'form' === $kind || ! preg_match( '/^\d{4}$/', (string) $post->post_password ) ) {
		return '';
	}
	return isset( iluhin_lock_variants()[ $kind ] ) ? $kind : 'wheels';
}

/** True on a single item that still asks for its password. */
function iluhin_lock_page() {
	return is_singular() && ! is_front_page() && post_password_required();
}

add_filter(
	'template_include',
	function ( $template ) {
		return iluhin_lock_page() ? ILUHIN_DIR . '/inc/lock-page.php' : $template;
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! iluhin_lock_page() ) {
			return;
		}
		wp_enqueue_style( 'iluhin-lock', ILUHIN_URI . '/assets/css/lock.css', array( 'iluhin' ), iluhin_ver( '/assets/css/lock.css' ) );
		if ( iluhin_lock_variant() ) {
			wp_enqueue_script( 'iluhin-lock', ILUHIN_URI . '/assets/js/lock.js', array(), iluhin_ver( '/assets/js/lock.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		}
	},
	20
);

add_filter( 'the_password_form', 'iluhin_lock_form', 10, 2 );

/** The lock markup. Without JS it is a plain numeric field that posts like the core form. */
function iluhin_lock_form( $output, $post = null ) {
	$post = get_post( $post );
	$kind = iluhin_lock_variant( $post );
	if ( ! $kind ) {
		return $output;
	}
	$id    = 'lock-' . $post->ID;
	$hints = array(
		'wheels' => 'Крутите колёса или наберите цифры на клавиатуре.',
		'dial'   => 'Поверните диск к цифре и отпустите, или наберите цифры на клавиатуре.',
		'keypad' => 'Наберите код кнопками или на клавиатуре.',
		'flip'   => 'Листайте цифры касанием и колесом мыши или наберите их на клавиатуре.',
	);
	ob_start();
	?>
	<form class="lock lock--<?php echo esc_attr( $kind ); ?> glass" data-lock="<?php echo esc_attr( $kind ); ?>"
		data-wrong="<?php echo esc_attr( iluhin_text( 'Код не подошёл' ) ); ?>"
		data-short="<?php echo esc_attr( iluhin_text( 'Наберите все четыре цифры' ) ); ?>"
		data-many="<?php echo esc_attr( iluhin_text( 'Слишком много попыток. Попробуйте через 15 минут.' ) ); ?>"
		data-open="<?php echo esc_attr( iluhin_text( 'Открыто' ) ); ?>"
		action="<?php echo esc_url( site_url( 'wp-login.php?action=postpass', 'login_post' ) ); ?>" method="post">
		<div class="lock__head">
			<p class="lock__title"><?php echo esc_html( iluhin_text( 'Введите код' ) ); ?></p>
			<p class="lock__hint" id="<?php echo esc_attr( $id ); ?>-hint"><?php echo esc_html( iluhin_text( $hints[ $kind ] ) ); ?></p>
		</div>
		<div class="lock__body">
			<label class="lock__field" for="<?php echo esc_attr( $id ); ?>">
				<span class="lock__label"><?php echo esc_html( iluhin_text( 'Код из четырёх цифр' ) ); ?></span>
				<input class="lock__input" id="<?php echo esc_attr( $id ); ?>" name="post_password" type="text" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="off" spellcheck="false" required aria-describedby="<?php echo esc_attr( $id ); ?>-hint <?php echo esc_attr( $id ); ?>-msg">
			</label>
			<button class="lock__go" type="submit" aria-label="<?php echo esc_attr( iluhin_text( 'Открыть' ) ); ?>">
				<svg viewBox="0 0 48 48" aria-hidden="true"><path class="lock__shackle" d="M15 22v-6a9 9 0 0 1 18 0v6"/><rect class="lock__case" x="9" y="21" width="30" height="22" rx="7"/><path class="lock__hole" d="M24 30v5"/></svg>
			</button>
		</div>
		<p class="lock__msg" id="<?php echo esc_attr( $id ); ?>-msg" role="status" aria-live="polite"></p>
		<input type="hidden" name="redirect_to" value="<?php echo esc_url( get_permalink( $post ) ); ?>">
		<input type="hidden" name="_wp_http_referer" value="<?php echo esc_url( get_permalink( $post ) ); ?>">
	</form>
	<?php
	return ob_get_clean();
}

/*
 * A four-digit code is easy to guess by brute force, so password checks are limited per visitor:
 * 20 tries, then a pause until 15 minutes pass without new tries.
 */
add_action(
	'login_form_postpass',
	function () {
		$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key  = 'iluhin_postpass_' . md5( $ip );
		$hits = (int) get_transient( $key );
		if ( $hits >= 20 ) {
			wp_die( esc_html( iluhin_text( 'Слишком много попыток. Попробуйте через 15 минут.' ) ), '', array( 'response' => 429, 'back_link' => true ) );
		}
		set_transient( $key, $hits + 1, 15 * MINUTE_IN_SECONDS );
	}
);
