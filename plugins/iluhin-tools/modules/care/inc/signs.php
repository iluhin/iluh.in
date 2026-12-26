<?php
/**
 * Traits of a web shell in the text of a PHP file. They are the second line: a tidy file manager has
 * almost none of them, so the search relies first on where a file lies and whether it is new.
 *
 * @package IluhinTools
 */

defined( 'ABSPATH' ) || exit;

/** What gives the file away, or an empty string. */
function icr_sign( $code ) {
	$input = '\$_(?:GET|POST|REQUEST|COOKIE|FILES)\b';
	$run   = 'eval|assert|system|exec|shell_exec|passthru|popen|proc_open|create_function';
	$rules = array(
		// A command run straight from the request, also through decoders. No samples here: the search reads this file too.
		'~(?<![\w>:$])(?:' . $run . ')\s*\(\s*(?:@?\w+\s*\(\s*)*@?' . $input . '~i' => 'выполняет то, что пришло в запросе',
		'~(?<![\w>:$])eval\s*\(\s*(?:@?\w+\s*\(\s*)*@?(?:base64_decode|gzinflate|gzuncompress|gzdecode|str_rot13|strrev|hex2bin)\s*\(~i' => 'выполняет зашифрованный код',
		// A request field used as the name of a function.
		'~' . $input . '\s*\[[^\]]{1,60}\]\s*\(~i' => 'вызывает функцию, имя которой пришло в запросе',
	);
	foreach ( $rules as $rule => $why ) {
		if ( preg_match( $rule, $code ) ) {
			return $why;
		}
	}
	// A script of its own, outside WordPress, that takes orders from a request and changes files.
	if ( ! preg_match( '~\b(?:ABSPATH|WPINC|WP_UNINSTALL_PLUGIN)\b|wp-load\.php|wp-blog-header\.php|^\s*namespace\s~m', $code )
		&& preg_match( '~' . $input . '|php://input~i', $code )
		&& preg_match( '~(?<![\w>:$])(?:fwrite|file_put_contents|move_uploaded_file|' . $run . ')\s*\(~i', $code )
		&& preg_match( '~(?<![\w>:$])(?:unlink|readfile|opendir|scandir|chmod|base64_decode|' . $run . ')\s*\(~i', $code ) ) {
		return 'сам по себе управляет файлами по запросу извне';
	}
	return '';
}
