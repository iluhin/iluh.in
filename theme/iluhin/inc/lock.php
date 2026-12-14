<?php
/**
 * Lock for password-protected posts, pages and works.
 *
 * A password of 3 to 8 digits gets an animated lock (look -> lock: wheels, dial, keypad, flip board),
 * any other password a glass text field. The code still goes to wp-login.php?action=postpass, so the
 * core cookie grants access as usual. How the lock shows up is look -> lock_mode: on the item's own
 * page, or right where its link is clicked (a card that flips over, the lock inside the card, a plate
 * in the middle of the screen); then the browser goes to the item only once the code is right.
 * A protected single item renders inc/lock-page.php: only its title and the lock.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

/** Lock looks offered in the settings; "form" is a plain glass field for any password. */
function iluhin_lock_variants() {
	return array(
		'wheels' => 'Кодовые колёса',
		'dial'   => 'Сейфовый диск',
		'keypad' => 'Кнопки и засов',
		'flip'   => 'Перекидное табло',
		'form'   => 'Обычное поле',
	);
}

/** Ways the lock shows up when a protected item's link is clicked. */
function iluhin_lock_modes() {
	return array(
		'flip'   => 'Карточка переворачивается',
		'inline' => 'Замок прямо в карточке',
		'modal'  => 'Плашка по центру экрана',
		'page'   => 'Переход на страницу с замком',
	);
}

/** Lock for a post: array( look, code length ); look "text" with length 0 for a word password. */
function iluhin_lock_of( $post ) {
	$pass = (string) get_post( $post )->post_password;
	$kind = (string) iluhin_get( 'look', 'lock' );
	if ( 'form' === $kind || ! preg_match( '/^\d{3,8}$/', $pass ) ) {
		return array( 'text', 0 );
	}
	return array( isset( iluhin_lock_variants()[ $kind ] ) ? $kind : 'wheels', strlen( $pass ) );
}

/** True on a single item that still asks for its password. */
function iluhin_lock_page() {
	return is_singular() && ! is_front_page() && post_password_required();
}

/** How the lock shows up: one of iluhin_lock_modes(). */
function iluhin_lock_mode() {
	$mode = (string) iluhin_get( 'look', 'lock_mode' );
	return isset( iluhin_lock_modes()[ $mode ] ) ? $mode : 'flip';
}

/** Published protected items this visitor has not opened yet; their links open the lock in place. */
function iluhin_lock_targets() {
	static $targets = null;
	if ( null === $targets ) {
		$targets = array();
		if ( ! is_admin() && 'page' !== iluhin_lock_mode() ) {
			$found = get_posts(
				array(
					'post_type'     => array( 'post', 'page', 'portfolio' ),
					'post_status'   => 'publish',
					'has_password'  => true,
					'numberposts'   => 100,
					'no_found_rows' => true,
				)
			);
			$here    = is_singular() ? get_queried_object_id() : 0;
			$targets = array_values( array_filter( $found, fn( $p ) => $p->ID !== $here && post_password_required( $p ) ) );
		}
	}
	return $targets;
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
		if ( ! iluhin_lock_page() && ! iluhin_lock_targets() ) {
			return;
		}
		wp_enqueue_style( 'iluhin-lock', ILUHIN_URI . '/assets/css/lock.css', array( 'iluhin' ), iluhin_ver( '/assets/css/lock.css' ) );
		wp_enqueue_script( 'iluhin-lock', ILUHIN_URI . '/assets/js/lock.js', array(), iluhin_ver( '/assets/js/lock.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	},
	20
);

/* The locks for links on this page wait in inert templates until a link is clicked. */
add_action(
	'wp_footer',
	function () {
		$targets = iluhin_lock_targets();
		if ( ! $targets ) {
			return;
		}
		printf( '<div id="lock-forms" hidden data-mode="%s" data-close="%s">', esc_attr( iluhin_lock_mode() ), esc_attr( iluhin_text( 'Закрыть' ) ) );
		foreach ( $targets as $post ) {
			printf( '<template data-lock-url="%s">%s</template>', esc_url( get_permalink( $post ) ), iluhin_lock_form( '', $post ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts
		}
		echo '</div>';
	}
);

// The visitor sees "Closed" around a protected item, so its title loses the core "Protected:" prefix.
add_filter(
	'protected_title_format',
	function ( $format ) {
		return is_admin() ? $format : '%s';
	}
);

// Lists show this line in place of a protected item's excerpt.
add_filter(
	'gettext',
	function ( $translation, $text ) {
		return 'There is no excerpt because this is a protected post.' === $text ? iluhin_text( 'Закрыто кодом.' ) : $translation;
	},
	10,
	2
);

add_filter( 'the_password_form', 'iluhin_lock_form', 10, 2 );

/** The lock markup. Without JS it is a plain field that posts like the core form. */
function iluhin_lock_form( $output, $post = null ) {
	$post = get_post( $post );
	list( $kind, $len ) = iluhin_lock_of( $post );
	$id    = 'lock-' . $post->ID;
	$hints = array(
		'wheels' => 'Крутите колёса или наберите цифры на клавиатуре.',
		'dial'   => 'Поверните диск к цифре и отпустите, или наберите цифры на клавиатуре.',
		'keypad' => 'Наберите код кнопками или на клавиатуре.',
		'flip'   => 'Листайте цифры касанием и колесом мыши или наберите их на клавиатуре.',
		'text'   => 'Введите пароль, который вам дали.',
	);
	$url   = get_permalink( $post );
	ob_start();
	?>
	<form class="lock lock--<?php echo esc_attr( $kind ); ?> glass" data-lock="<?php echo esc_attr( $kind ); ?>" data-len="<?php echo (int) $len; ?>"
		data-wrong="<?php echo esc_attr( iluhin_text( 'text' === $kind ? 'Пароль не подошёл' : 'Код не подошёл' ) ); ?>"
		data-short="<?php echo esc_attr( iluhin_text( 'text' === $kind ? 'Введите пароль' : 'Наберите все цифры кода' ) ); ?>"
		data-many="<?php echo esc_attr( iluhin_text( 'Слишком много попыток. Попробуйте через 15 минут.' ) ); ?>"
		data-open="<?php echo esc_attr( iluhin_text( 'Открыто' ) ); ?>"
		action="<?php echo esc_url( site_url( 'wp-login.php?action=postpass', 'login_post' ) ); ?>" method="post">
		<div class="lock__head">
			<p class="lock__for"><?php echo esc_html( wp_strip_all_tags( get_the_title( $post ) ) ); ?></p>
			<p class="lock__title"><?php echo esc_html( iluhin_text( 'text' === $kind ? 'Введите пароль' : 'Введите код' ) ); ?></p>
			<p class="lock__hint" id="<?php echo esc_attr( $id ); ?>-hint"><?php echo esc_html( iluhin_text( $hints[ $kind ] ) ); ?></p>
		</div>
		<div class="lock__body">
			<label class="lock__field" for="<?php echo esc_attr( $id ); ?>">
				<span class="lock__label"><?php echo esc_html( iluhin_text( 'text' === $kind ? 'Пароль' : sprintf( 'Код, цифр: %d', $len ) ) ); ?></span>
				<?php if ( 'text' === $kind ) : ?>
					<input class="lock__input" id="<?php echo esc_attr( $id ); ?>" name="post_password" type="password" autocomplete="off" spellcheck="false" required aria-describedby="<?php echo esc_attr( $id ); ?>-hint <?php echo esc_attr( $id ); ?>-msg">
				<?php else : ?>
					<input class="lock__input" id="<?php echo esc_attr( $id ); ?>" name="post_password" type="text" inputmode="numeric" pattern="[0-9]{<?php echo (int) $len; ?>}" maxlength="<?php echo (int) $len; ?>" autocomplete="off" spellcheck="false" required aria-describedby="<?php echo esc_attr( $id ); ?>-hint <?php echo esc_attr( $id ); ?>-msg">
				<?php endif; ?>
			</label>
			<button class="lock__go" type="submit" aria-label="<?php echo esc_attr( iluhin_text( 'Открыть' ) ); ?>">
				<svg viewBox="0 0 48 48" aria-hidden="true"><path class="lock__shackle" d="M15 22v-6a9 9 0 0 1 18 0v6"/><rect class="lock__case" x="9" y="21" width="30" height="22" rx="7"/><path class="lock__hole" d="M24 30v5"/></svg>
			</button>
		</div>
		<p class="lock__msg" id="<?php echo esc_attr( $id ); ?>-msg" role="status" aria-live="polite"></p>
		<input type="hidden" name="redirect_to" value="<?php echo esc_url( $url ); ?>">
		<input type="hidden" name="_wp_http_referer" value="<?php echo esc_url( $url ); ?>">
	</form>
	<?php
	return ob_get_clean();
}

/*
 * A short code is easy to guess by brute force, so password checks are limited per visitor:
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
