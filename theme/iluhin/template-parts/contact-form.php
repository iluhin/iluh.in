<?php
/**
 * Request form. Sent by assets/js/main.js to admin-ajax (see inc/contact.php).
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

$privacy = iluhin_get( 'contact', 'privacy_url' );
?>
<form class="form glass" id="form" novalidate data-r>
	<div class="form__row">
		<label>Имя<input name="name" autocomplete="name" required maxlength="200"></label>
		<label>Почта или телефон<input name="contact" autocomplete="email" required maxlength="200"></label>
	</div>
	<label>Тема
		<select name="plan" id="plan">
			<option value="">Общий вопрос</option>
			<?php foreach ( iluhin_form_topics() as $topic ) : ?>
				<option><?php echo esc_html( $topic ); ?></option>
			<?php endforeach; ?>
		</select>
	</label>
	<label>Коротко о задаче<textarea name="message" rows="3" required maxlength="5000"></textarea></label>
	<label class="hp" aria-hidden="true">Сайт<input name="website" tabindex="-1" autocomplete="off"></label>
	<label class="check">
		<input type="checkbox" name="consent" value="1" required>
		<span>Согласен на обработку персональных данных<?php if ( $privacy ) : ?> по <a href="<?php echo esc_url( iluhin_url( $privacy ) ); ?>">политике конфиденциальности</a><?php endif; ?></span>
	</label>
	<p class="form__error" id="formError" role="alert"></p>
	<button class="btn btn--acc" type="submit"><span>Отправить</span> <?php echo iluhin_icon( 'arrow-right' ); // phpcs:ignore ?></button>
</form>
