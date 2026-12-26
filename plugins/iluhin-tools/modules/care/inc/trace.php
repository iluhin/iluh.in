<?php
/**
 * Follows what a visitor sent (a field of the address, of a form, a cookie) through the text of a PHP file
 * and tells where it reaches a dangerous place without the cleaning that place needs. Reads the code only,
 * runs nothing. When in doubt it stays silent: a finding is a line worth reading, not a proven hole.
 *
 * shortcut: one function at a time, without loops over lists and object properties; a full trace needs a real analyser.
 *
 * @package IluhinTools
 */

defined( 'ABSPATH' ) || exit;

final class ICR_Trace {

	/** Where it is dangerous => how it is told. */
	const PLACES = array(
		'sql'    => 'в запрос к базе данных',
		'run'    => 'в выполнение команд',
		'file'   => 'в путь к файлу',
		'fetch'  => 'в адрес, который открывает сервер',
		'go'     => 'в адрес перехода',
		'object' => 'в распаковку объектов',
		'echo'   => 'на страницу без очистки',
	);

	/** Function => the place and the number of the dangerous argument (null: any). */
	const SINKS = array(
		'wpdb::query'          => array( 'sql', 0 ),
		'wpdb::get_results'    => array( 'sql', 0 ),
		'wpdb::get_var'        => array( 'sql', 0 ),
		'wpdb::get_row'        => array( 'sql', 0 ),
		'wpdb::get_col'        => array( 'sql', 0 ),
		'wpdb::prepare'        => array( 'sql', 0 ),
		'mysqli_query'         => array( 'sql', 1 ),
		'eval'                 => array( 'run', null ),
		'assert'               => array( 'run', 0 ),
		'system'               => array( 'run', 0 ),
		'exec'                 => array( 'run', 0 ),
		'shell_exec'           => array( 'run', 0 ),
		'passthru'             => array( 'run', 0 ),
		'popen'                => array( 'run', 0 ),
		'proc_open'            => array( 'run', 0 ),
		'call_user_func'       => array( 'run', 0 ),
		'call_user_func_array' => array( 'run', 0 ),
		'file_get_contents'    => array( 'file', 0 ),
		'file_put_contents'    => array( 'file', 0 ),
		'readfile'             => array( 'file', 0 ),
		'fopen'                => array( 'file', 0 ),
		'file'                 => array( 'file', 0 ),
		'unlink'               => array( 'file', 0 ),
		'wp_delete_file'       => array( 'file', 0 ),
		'wp_remote_get'        => array( 'fetch', 0 ),
		'wp_remote_post'       => array( 'fetch', 0 ),
		'wp_remote_head'       => array( 'fetch', 0 ),
		'wp_remote_request'    => array( 'fetch', 0 ),
		'curl_init'            => array( 'fetch', 0 ),
		'wp_redirect'          => array( 'go', 0 ),
		'header'               => array( 'go', 0 ),
		'unserialize'          => array( 'object', 0 ),
		'maybe_unserialize'    => array( 'object', 0 ),
		'printf'               => array( 'echo', null ),
		'wp_die'               => array( 'echo', 0 ),
		'exit'                 => array( 'echo', null ),
		'die'                  => array( 'echo', null ),
	);

	/** These change the text but clean nothing. '' is a pair of plain brackets. */
	const THROUGH = array( '', 'wp_unslash', 'stripslashes', 'stripslashes_deep', 'trim', 'ltrim', 'rtrim', 'strval', 'urldecode', 'rawurldecode', 'strtolower', 'strtoupper', 'base64_decode', 'html_entity_decode', 'sprintf', 'implode' );

	/** These clean, but not for every place: a tidy text is still a foreign address or a foreign piece of a query. */
	const PARTLY = array(
		'sanitize_text_field'     => array( 'sql', 'run', 'file', 'fetch', 'go' ),
		'sanitize_textarea_field' => array( 'sql', 'run', 'file', 'fetch', 'go' ),
		'strip_tags'              => array( 'sql', 'run', 'file', 'fetch', 'go' ),
		'wp_strip_all_tags'       => array( 'sql', 'run', 'file', 'fetch', 'go' ),
		'esc_url_raw'             => array( 'fetch', 'go' ),
		'sanitize_url'            => array( 'fetch', 'go' ),
		'esc_url'                 => array( 'fetch', 'go' ),
	);

	/** Asked about a value, they mean the author checks it. */
	const VALIDATORS = array( 'in_array', 'array_key_exists', 'preg_match', 'is_numeric', 'ctype_digit', 'ctype_alnum', 'ctype_alpha', 'validate_file', 'wp_http_validate_url', 'wp_validate_redirect', 'filter_var', 'realpath' );

	const INPUT = array( '$_GET', '$_POST', '$_REQUEST', '$_COOKIE' );

	private $tokens  = array(); // id, text, line; without spaces and comments
	private $frames  = array(); // open brackets: sign, function, number of the argument
	private $tainted = array(); // variable => places it is dangerous for, where it came from
	private $checked = array(); // what the author has checked
	private $target  = '';      // the variable this statement fills
	private $gets    = array(); // what it is filled with
	private $prints  = '';      // echo or include in this statement
	private $admins  = false;   // this function has asked for the rights of an administrator
	private $outer   = null;    // what was known before the word "function", until its body opens
	private $found   = array();

	/** Rows: line, place, what the visitor sent. */
	public static function look( $code ) {
		return ( new self() )->run( $code );
	}

	private function run( $code ) {
		$line = 1;
		foreach ( token_get_all( $code ) as $token ) {
			$line = is_array( $token ) ? $token[2] : $line;
			if ( ! is_array( $token ) || ! in_array( $token[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
				$this->tokens[] = is_array( $token ) ? $token : array( $token, $token, $line );
			}
		}
		foreach ( array_keys( $this->tokens ) as $i ) {
			$this->step( $i );
		}
		return array_values( $this->found );
	}

	private function step( $i ) {
		list( $id, $text ) = $this->tokens[ $i ];
		if ( T_VARIABLE === $id ) {
			$this->variable( $i );
		} elseif ( in_array( $id, array( '(', '[', '{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ), true ) ) {
			$this->open( $i );
		} elseif ( in_array( $id, array( ')', ']', '}' ), true ) ) {
			$this->close( $id );
		} elseif ( ',' === $id && $this->frames ) {
			++$this->frames[ count( $this->frames ) - 1 ][2];
		} elseif ( in_array( $id, array( ';', T_CLOSE_TAG, T_INLINE_HTML ), true ) ) {
			$this->finish();
			$this->restore( $this->outer ); // a function without a body: an interface, "use function"
			$this->outer = null;
		} elseif ( in_array( $id, array( T_ECHO, T_PRINT, T_OPEN_TAG_WITH_ECHO ), true ) ) {
			$this->prints = 'echo';
		} elseif ( in_array( $id, array( T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE ), true ) ) {
			$this->prints = 'file';
		} elseif ( T_FUNCTION === $id ) { // variables of its own
			$this->outer = array( $this->tainted, $this->checked, $this->admins, $this->target, $this->gets, $this->prints );
			$this->restore( array( array(), array(), false, '', array(), '' ) );
		} elseif ( T_CONSTANT_ENCAPSED_STRING === $id && 'manage_options' === trim( $text, '\'"' ) && $this->frames && 'current_user_can' === end( $this->frames )[1] ) {
			$this->admins = true;
		}
	}

	private function open( $i ) {
		$id = $this->tokens[ $i ][0];
		if ( '{' === $id ) {
			$this->finish();
			$this->frames[] = array( '{', '', 0, $this->outer );
			$this->outer    = null;
		} elseif ( '(' === $id ) {
			$this->frames[] = array( '(', $this->name( $i - 1 ), 0 );
		} else { // "[" picks from a list, "{$x}" stands inside a text
			$this->frames[] = '[' === $id ? array( '[', '[', 0 ) : array( '"', '', 0 );
		}
	}

	private function close( $id ) {
		$pair = array( ')' => array( '(' ), ']' => array( '[' ), '}' => array( '{', '"' ) );
		while ( $this->frames ) {
			$frame = array_pop( $this->frames );
			if ( in_array( $frame[0], $pair[ $id ], true ) ) {
				if ( '{' === $frame[0] ) {
					$this->finish();
					$this->restore( $frame[3] );
				}
				return;
			}
		}
	}

	private function restore( $state ) {
		if ( $state ) {
			list( $this->tainted, $this->checked, $this->admins, $this->target, $this->gets, $this->prints ) = $state;
		}
	}

	/** What is called with this bracket: a function, "wpdb::method", '' for plain brackets, "?" for anything of no interest. */
	private function name( $i ) {
		$id   = $this->id( $i );
		$text = isset( $this->tokens[ $i ] ) ? strtolower( ltrim( $this->tokens[ $i ][1], '\\' ) ) : '';
		if ( in_array( $id, array( T_EVAL, T_EXIT, T_ISSET ), true ) ) {
			return $text;
		}
		if ( ! preg_match( '/^[a-z_][\w\\\\]*$/', $text ) ) {
			return T_VARIABLE === $id || in_array( $id, array( ')', ']' ), true ) ? '?' : '';
		}
		if ( in_array( $id, array( T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE, T_ECHO, T_PRINT, T_RETURN ), true ) ) {
			return '';
		}
		if ( T_NS_SEPARATOR === $this->id( $i - 1 ) ) { // PHP 7.4 cuts \Foo\file into pieces
			if ( T_STRING === $this->id( $i - 2 ) ) {
				return '?';
			}
			--$i;
		}
		$before = $this->text( $i - 1 );
		if ( '->' === $before || '?->' === $before ) {
			return 'wpdb' === strtolower( ltrim( $this->text( $i - 2 ), '$' ) ) ? 'wpdb::' . $text : '?';
		}
		return '::' === $before || in_array( $this->id( $i - 1 ), array( T_NEW, T_FUNCTION ), true ) ? '?' : $text;
	}

	private function variable( $i ) {
		$name  = $this->tokens[ $i ][1];
		$outer = in_array( $name, self::INPUT, true );
		$end   = $this->after( $i );
		$key   = $outer ? $this->shown( $i, $end ) : $name;
		if ( ! $outer && in_array( $this->id( $i + 1 ), array( '=', T_CONCAT_EQUAL, T_COALESCE_EQUAL ), true ) && ! $this->in_call() ) {
			$this->target = $name;
			$this->gets   = '=' !== $this->id( $i + 1 ) && isset( $this->tainted[ $name ] ) ? $this->tainted[ $name ] : array();
			return;
		}
		$taint = $outer ? array( array_keys( self::PLACES ), $key ) : ( isset( $this->tainted[ $name ] ) ? $this->tainted[ $name ] : null );
		if ( $taint && ! isset( $this->checked[ $key ] ) && ! $this->harmless( $i, $end ) ) {
			$this->follow( $i, $key, $this->leads( $i ) ? $taint[0] : array_diff( $taint[0], array( 'fetch', 'go' ) ), $taint[1] );
		}
	}

	/** Does the value stand at the beginning: only there a foreign address can lead to another site. */
	private function leads( $i ) {
		$before = '.' === $this->id( $i - 1 ) ? $i - 2 : $i - ( T_CURLY_OPEN === $this->id( $i - 1 ) ? 2 : 1 );
		$joined = '.' === $this->id( $i - 1 ) || T_ENCAPSED_AND_WHITESPACE === $this->id( $before ) || T_CONCAT_EQUAL === $this->id( $before );
		return ! $joined || 1 === preg_match( '/^["\']?\s*location:\s*["\']?$/i', $this->text( $before ) );
	}

	/** From the innermost bracket outwards: who gets the value. */
	private function follow( $i, $key, array $places, $origin ) {
		for ( $n = count( $this->frames ) - 1; $n >= 0 && '{' !== $this->frames[ $n ][0]; $n-- ) {
			list( , $name, $argument ) = $this->frames[ $n ];
			if ( in_array( $name, self::VALIDATORS, true ) || ( '[' === $name && $n > 0 && 'isset' === $this->frames[ $n - 1 ][1] ) ) {
				$this->checked[ $key ] = true;
				return;
			}
			if ( isset( self::SINKS[ $name ] ) ) {
				list( $place, $number ) = self::SINKS[ $name ];
				if ( null === $number || $number === $argument ) {
					$this->report( $i, $place, $places, $origin );
				}
				return;
			}
			if ( isset( self::PARTLY[ $name ] ) ) {
				$places = array_intersect( $places, self::PARTLY[ $name ] );
			} elseif ( ! in_array( $name, self::THROUGH, true ) ) {
				return;
			}
		}
		if ( '' !== $this->prints ) {
			$this->report( $i, $this->prints, $places, $origin );
		} elseif ( '' !== $this->target ) {
			$this->gets = array( array_unique( array_merge( $this->gets ? $this->gets[0] : array(), $places ) ), $origin );
		}
	}

	private function report( $i, $place, array $places, $origin ) {
		// An administrator can do it all anyway, but a foreign script on the page is dangerous for him most of all.
		if ( in_array( $place, $places, true ) && ( 'echo' === $place || ! $this->admins ) ) {
			$line = $this->tokens[ $i ][2];
			$this->found[ "$line|$place" ] = array( $line, $place, $origin );
		}
	}

	/** A number, a comparison or a question "is it there": the text itself goes nowhere. */
	private function harmless( $i, $end ) {
		$signs = array( '==', '===', '!=', '!==', '<', '>', '<=', '>=', '<>', '+', '-', '*', '/', '%' );
		$left  = $this->id( $i - 1 );
		return in_array( $left, array( T_INT_CAST, T_DOUBLE_CAST, T_BOOL_CAST, '!' ), true )
			|| in_array( $this->sign( $i - 1 ), $signs, true ) || in_array( $this->sign( $end ), array_merge( $signs, array( '?', '&&', '||' ) ), true );
	}

	private function finish() {
		if ( '' !== $this->target ) {
			unset( $this->checked[ $this->target ], $this->tainted[ $this->target ] );
			if ( $this->gets && $this->gets[0] ) {
				$this->tainted[ $this->target ] = $this->gets;
			}
		}
		$this->target = '';
		$this->gets   = array();
		$this->prints = '';
	}

	/** The number of the token after $x['a']['b']. */
	private function after( $i ) {
		$depth = 0;
		for ( $n = $i + 1; isset( $this->tokens[ $n ] ); $n++ ) {
			$depth += '[' === $this->id( $n ) ? 1 : 0;
			if ( 0 === $depth ) {
				return $n;
			}
			$depth -= ']' === $this->id( $n ) ? 1 : 0;
		}
		return $n;
	}

	/** $_GET['a'] as it is written, short enough for the screen. */
	private function shown( $i, $end ) {
		$text = implode( '', array_column( array_slice( $this->tokens, $i, $end - $i ), 1 ) );
		return strlen( $text ) > 60 ? substr( $text, 0, 60 ) . '…' : $text;
	}

	private function in_call() {
		$top = end( $this->frames );
		return $top && '{' !== $top[0];
	}

	/** The text of a token as a sign of the language: a "/" inside "$dir/$x" is a letter. */
	private function sign( $i ) {
		return T_ENCAPSED_AND_WHITESPACE === $this->id( $i ) ? '' : $this->text( $i );
	}

	private function id( $i ) {
		return isset( $this->tokens[ $i ] ) ? $this->tokens[ $i ][0] : '';
	}

	private function text( $i ) {
		return isset( $this->tokens[ $i ] ) ? $this->tokens[ $i ][1] : '';
	}
}
