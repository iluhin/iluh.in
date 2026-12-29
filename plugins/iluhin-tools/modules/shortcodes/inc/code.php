<?php
/**
 * [ilu_code]: a block of code with highlighting, "select all", "copy" and a download button named by
 * the file extension. The text is packed before WordPress formats the post, so it arrives unchanged.
 *
 * @package IluhinShortcodes
 */

defined( 'ABSPATH' ) || exit;

// 2: after the translate module swaps in the translated text (1), before embeds, blocks and wpautop.
add_filter( 'the_content', 'ilus_code_protect', 2 );

/** Language => its name and the extensions it can be downloaded with. */
function ilus_code_langs() {
	return array(
		'js'   => array( 'JavaScript', array( 'js' ) ),
		'php'  => array( 'PHP', array( 'php' ) ),
		'html' => array( 'HTML', array( 'html' ) ),
		'css'  => array( 'CSS', array( 'css' ) ),
		'json' => array( 'JSON', array( 'json' ) ),
		'bat'  => array( 'Batch / CMD', array( 'bat', 'cmd' ) ),
		'ps1'  => array( 'PowerShell', array( 'ps1' ) ),
		'vbs'  => array( 'VBScript', array( 'vbs' ) ),
		'reg'  => array( 'Реестр Windows', array( 'reg' ) ),
		'sh'   => array( 'Shell', array( 'sh' ) ),
		'ini'  => array( 'INI', array( 'ini' ) ),
		'py'   => array( 'Python', array( 'py' ) ),
		'sql'  => array( 'SQL', array( 'sql' ) ),
		'txt'  => array( 'Текст', array( 'txt' ) ),
	);
}

/** Guesses the language; the order matters, the more telling signs come first. */
function ilus_code_detect( $code ) {
	$code = trim( $code );
	if ( '' !== $code && ( '{' === $code[0] || '[' === $code[0] ) && is_array( json_decode( $code, true ) ) ) {
		return 'json';
	}
	$signs = array(
		'reg'  => '/^(Windows Registry Editor|REGEDIT4)/',
		'php'  => '/<\?(php|=)/i',
		'html' => '/<(!doctype|html|head|body|div|p|a|span|table|ul|ol|form|section|script|meta)\b[^>]*>/i',
		'sh'   => '/^#!.*\b(ba|z)?sh\b|^\s*(sudo|apt(-get)?|chmod|export \w+=)\s|^\s*fi\s*$/m',
		'bat'  => '/^\s*(@echo |rem |setlocal\b|goto |if (not )?exist |set (\/[ap] )?\w+=)/mi',
		'vbs'  => '/CreateObject\(|WScript\.|^\s*(Dim \w+|End Sub|End Function)\s*$|\bMsgBox\b/mi',
		'ps1'  => '/\b(Get|Set|New|Remove|Write|Invoke|Start|Stop)-[A-Z]\w+|\$env:/',
		'py'   => '/^\s*(def \w+\(.*\).*:\s*$|from [\w.]+ import |import [\w.]+\s*$|if __name__ ==)/m',
		'sql'  => '/^\s*(SELECT\b[\s\S]+\bFROM\b|INSERT INTO\b|UPDATE \S+\s+SET\b|DELETE FROM\b|CREATE TABLE\b|ALTER TABLE\b)/i',
		'css'  => '/^\s*[^{}();=\n]+\{\s*[-\w]+\s*:[^{}]+\}/m',
		'ini'  => '/^\s*\[[^\]\n]+\]\s*$[\s\S]*^\s*[\w.\- ]+=/m',
		'js'   => '/\b(const|let|var|function)\s+[\w$]+|=>|console\.|document\.|^\s*import .+ from /m',
	);
	foreach ( $signs as $lang => $sign ) {
		if ( preg_match( $sign, $code ) ) {
			return $lang;
		}
	}
	return 'txt';
}

/** Swaps the enclosed text of every [ilu_code] for a packed attribute nothing on the way can touch. */
function ilus_code_protect( $content ) {
	if ( false === strpos( (string) $content, '[/ilu_code]' ) ) {
		return $content;
	}
	return preg_replace_callback(
		'/' . get_shortcode_regex( array( 'ilu_code' ) ) . '/',
		function ( $m ) {
			if ( '[' === $m[1] || ! isset( $m[5] ) || '' === $m[5] ) {
				return $m[0];
			}
			return '[ilu_code' . $m[3] . ' data="' . base64_encode( $m[5] ) . '"]'; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- transport, not hiding
		},
		$content
	);
}

function ilus_code( $atts, $content = '' ) {
	$a    = ilus_atts( array( 'lang' => '', 'name' => '', 'data' => '' ), $atts, 'ilu_code' );
	$code = '' !== $a['data'] ? (string) base64_decode( $a['data'], true ) : (string) $content; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	// blank lines around the code go, the indentation of its first line stays
	$code = rtrim( preg_replace( '/^([ \t]*\n)+/', '', str_replace( "\r", '', $code ) ) );
	if ( '' === $code ) {
		return ilus_extra_error( 'Вставьте код.' );
	}
	$langs = ilus_code_langs();
	$lang  = strtolower( $a['lang'] );
	$lang  = isset( $langs[ $lang ] ) ? $lang : ilus_code_detect( $code );
	ilus_assets();
	wp_enqueue_style( 'ilus-code', ILUS_URI . '/assets/code.css', array( 'iluhin-shortcodes' ), ilus_ver( 'assets/code.css' ) );
	wp_enqueue_script( 'ilus-code', ILUS_URI . '/assets/code.js', array(), ilus_ver( 'assets/code.js' ), true );
	$files = '';
	foreach ( $langs[ $lang ][1] as $ext ) {
		$files .= sprintf( '<button type="button" data-ext="%1$s">%1$s</button>', esc_attr( $ext ) );
	}
	$name = sanitize_file_name( $a['name'] );
	// htmlspecialchars, not esc_html: "&amp;" typed in the code must show as typed. "[" is not a shortcode here.
	$text = str_replace( '[', '&#91;', htmlspecialchars( $code, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ) );
	return '<div class="ilus-code" data-lang="' . esc_attr( $lang ) . '" data-name="' . esc_attr( $name ? $name : 'code' ) . '">'
		. '<div class="ilus-code__bar"><span>' . esc_html( $langs[ $lang ][0] ) . '</span><button type="button" data-act="select">Выделить всё</button><button type="button" data-act="copy">Скопировать</button></div>'
		. '<!--ilt:skip--><pre><code>' . $text . '</code></pre><!--/ilt:skip-->'
		. '<div class="ilus-code__files"><span>Скачать:</span>' . $files . '</div></div>';
}
