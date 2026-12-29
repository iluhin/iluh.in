<?php
/**
 * Redirects. A rule is "address on this site => where to, code". A star at the end stands for the rest
 * of the address. The admin, the sign-in page and the API are never redirected, whatever the rules say.
 *
 * @package IluhinTools
 */

defined( 'ABSPATH' ) || exit;

const ICR_REDIRECTS = 'icr_redirects'; // from => array( to, code )

function icr_redirects() {
	$rules = get_option( ICR_REDIRECTS, array() );
	return is_array( $rules ) ? $rules : array();
}

/** The site's address as saved, past the filters of the translation module. */
function icr_home() {
	return untrailingslashit( (string) get_option( 'home' ) );
}

function icr_lower( $text ) {
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
}

/**
 * An address on this site as "/path" or "/path?query": readable letters, no slash at the end, letter case kept.
 * Takes a full address too. Null for another site.
 */
function icr_path( $url, $home ) {
	$url  = trim( (string) $url );
	$base = (string) wp_parse_url( $home, PHP_URL_PATH );
	if ( preg_match( '~^(https?:)?//([^/?#]*)(.*)$~i', $url, $m ) ) {
		$host = preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( $home, PHP_URL_HOST ) ) );
		if ( preg_replace( '/^www\.|:\d+$/', '', strtolower( $m[2] ) ) !== $host ) {
			return null;
		}
		$url = $m[3];
	}
	$url   = '/' . ltrim( preg_replace( '/#.*$/s', '', $url ), '/' );
	$parts = explode( '?', $url, 2 );
	$path  = rawurldecode( $parts[0] );
	if ( '' !== $base && 0 === strpos( $path . '/', $base . '/' ) ) {
		$path = substr( $path, strlen( $base ) );
	}
	$path = '/' . trim( $path, '/' );
	return $path . ( isset( $parts[1] ) && '' !== $parts[1] ? '?' . $parts[1] : '' );
}

/** Never redirected: the owner must be able to come back and undo a rule. */
function icr_path_closed( $path ) {
	return 1 === preg_match( '~^/(wp-(admin|login|json|includes|cron|content/(plugins|themes))|xmlrpc\.php)~i', $path )
		|| 1 === preg_match( '~/(wp-(admin|includes|json)(/|$)|(wp-login|wp-cron|xmlrpc)\.php)~i', $path ); // WordPress in a folder of its own
}

/** A saved target as icr_path() would give it, null for another site. The site's folder is cut from it already. */
function icr_redirect_own( $to ) {
	if ( '/' !== substr( $to, 0, 1 ) ) {
		return null;
	}
	$parts = explode( '?', preg_replace( '/#.*$/s', '', $to ), 2 );
	return '/' . trim( $parts[0], '/' ) . ( isset( $parts[1] ) ? '?' . $parts[1] : '' );
}

/** Finds the rule for an address. Returns array( to, code ) with the star filled in, or null. */
function icr_redirect_find( array $rules, $path ) {
	$bare = strtok( $path, '?' );
	foreach ( array( $path, $bare ) as $try ) {
		$key = icr_lower( $try );
		if ( isset( $rules[ $key ] ) && '*' !== substr( $key, -1 ) ) {
			return $rules[ $key ];
		}
	}
	$best = null;
	$low  = icr_lower( $bare );
	foreach ( $rules as $from => $rule ) {
		$start = substr( $from, 0, -1 );
		if ( '*' === substr( $from, -1 ) && 0 === strpos( $low . '/', $start ) && ( null === $best || strlen( $start ) > strlen( $best ) ) ) {
			$best = $start;
		}
	}
	if ( null === $best ) {
		return null;
	}
	$rule = $rules[ $best . '*' ];
	$rest = mb_substr( $bare, mb_strlen( $best ) );
	// One slash at the start: "//name" would lead to another site.
	return array( '/' === substr( $rule[0], 0, 1 ) ? '/' . ltrim( str_replace( '*', $rest, $rule[0] ), '/' ) : str_replace( '*', icr_encode( $rest ), $rule[0] ), $rule[1] );
}

/** Readable letters of a path back into an address. */
function icr_encode( $path ) {
	return implode( '/', array_map( 'rawurlencode', explode( '/', $path ) ) );
}

/** "/path?query" of this site as an address: with the slash at the end when the site's own links have it. */
function icr_own_url( $path, $home ) {
	$parts = explode( '?', $path, 2 );
	$file  = 1 === preg_match( '~\.[a-z0-9]{2,5}$~i', $parts[0] );
	return $home . ( $file || '/' === $parts[0] ? icr_encode( $parts[0] ) : user_trailingslashit( icr_encode( $parts[0] ) ) ) . ( isset( $parts[1] ) ? '?' . $parts[1] : '' );
}

/** Adds one rule. Returns the new list, or a string that says what is wrong. */
function icr_redirect_add( array $rules, $from, $to, $code, $home ) {
	$from = preg_match( '~^\s*(/|https?://)~i', (string) $from ) ? icr_path( $from, $home ) : null;
	if ( null === $from ) {
		return 'Старый адрес начинается со слеша, вроде /old-page/, и должен вести на этот сайт.';
	}
	$from = icr_lower( $from );
	if ( in_array( $from, array( '/', '/*' ), true ) ) {
		return 'Главную страницу и весь сайт целиком перенаправить нельзя.';
	}
	if ( icr_path_closed( $from ) || ( '*' === substr( $from, -1 ) && preg_match( '~^/(w|wp|wp-)\*$~', $from ) ) ) {
		return 'Служебные адреса WordPress перенаправить нельзя.';
	}
	if ( false !== strpos( substr( $from, 0, -1 ), '*' ) || ! preg_match( '//u', $from ) || strlen( $from ) > 500 ) {
		return 'Старый адрес не подходит. Звёздочка может стоять только в конце.';
	}
	$code = in_array( (int) $code, array( 301, 302, 410 ), true ) ? (int) $code : 301;
	if ( 410 === $code ) {
		return array( $from => array( '', 410 ) ) + $rules;
	}
	$to   = trim( (string) $to );
	$own  = icr_path( $to, $home );
	$fits = preg_match( '~^(/|https?://)~i', $to ) && ( false === strpos( $to, '*' ) || '*' === substr( $from, -1 ) );
	// On another site the star may stand only after its name, or a visitor could choose the site.
	if ( ! $fits || ( null === $own && ( ! icr_is_url( $to ) || preg_match( '~^https?://[^/?#]*\*~i', $to ) ) ) ) {
		return 'Новый адрес не подходит. Впишите путь вроде /new-page/ или полный адрес с https://.';
	}
	$to  = null === $own ? esc_url_raw( $to, array( 'http', 'https' ) ) : $own . strstr( $to, '#' );
	$new = array( $from => array( $to, $code ) ) + $rules;
	// A rule with a star may close a circle that starts at another rule.
	foreach ( '*' === substr( $from, -1 ) ? array_keys( $new ) : array( $from ) as $start ) {
		if ( icr_redirect_circle( $new, (string) $start ) ) {
			return 'Получается круг: новый адрес ведёт обратно на старый.';
		}
	}
	return $new;
}

/** Follows the chain a visitor of the rule $from would follow. */
function icr_redirect_circle( array $rules, $from ) {
	$at = str_replace( '*', 'x', $from );
	for ( $i = 0; $i < 10; $i++ ) {
		$next = icr_redirect_find( $rules, $at );
		$to   = $next && 410 !== $next[1] ? icr_redirect_own( $next[0] ) : null;
		$same = null !== $to && icr_lower( $to ) === icr_lower( $at );
		if ( null === $to || ( $i && $same ) ) {
			return false;
		}
		if ( $same ) {
			return true;
		}
		$at = $to;
	}
	return true;
}

/** Where to send a visitor of $path: array( address, code ), or null. */
function icr_redirect_answer( array $rules, $path, $home ) {
	if ( icr_path_closed( $path ) ) {
		return null;
	}
	$rule = icr_redirect_find( $rules, $path );
	if ( ! $rule || 410 === $rule[1] ) {
		return $rule;
	}
	$own = icr_redirect_own( $rule[0] );
	if ( null !== $own && icr_lower( $own ) === icr_lower( $path ) ) {
		return null;
	}
	// Rules with stars can still cross in a way the check of a new rule did not meet.
	$back = null === $own ? null : icr_redirect_find( $rules, $own );
	if ( $back && 410 !== $back[1] && icr_lower( (string) icr_redirect_own( $back[0] ) ) === icr_lower( $path ) ) {
		return null;
	}
	$to    = explode( '#', null === $own ? $rule[0] : icr_own_url( $own, $home ) . strstr( $rule[0], '#' ), 2 );
	$query = (string) substr( (string) strstr( $path, '?' ), 1 );
	// The rule names a query of its own: "?p=5" has done its work and is not carried along.
	$used = '' !== $query && isset( $rules[ icr_lower( $path ) ] );
	$keep = '' !== $query && ! $used && false === strpos( $to[0], '?' );
	return array( $to[0] . ( $keep ? '?' . $query : '' ) . ( isset( $to[1] ) ? '#' . $to[1] : '' ), $rule[1] );
}

// After the private sign-in address (1), before anything is drawn.
add_action( 'init', function () {
	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only compared
	if ( icr_off() || is_admin() || 'wp-login.php' === $GLOBALS['pagenow'] || wp_doing_cron() || ! in_array( $method, array( 'GET', 'HEAD' ), true ) || ! isset( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}
	$home = icr_home();
	$path = icr_path( wp_unslash( $_SERVER['REQUEST_URI'] ), $home ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only looked up in the list
	if ( null === $path ) {
		return;
	}
	$go = null;
	if ( icr_translated() ) {
		// The translation module has cut "/en" off: a rule for that very address comes first and is taken literally.
		$go = icr_redirect_answer( icr_redirects(), (string) icr_path( $GLOBALS['ilt_original_uri'], $home ), $home );
	}
	if ( ! $go ) {
		$go = icr_redirect_answer( icr_redirects(), $path, $home );
		if ( $go && 410 !== $go[1] && icr_translated() ) {
			$go[0] = ilt_localize_url( $go[0], ilt_lang() );
		}
	}
	if ( ! $go && icr_seo_on( 'sitemap' ) && get_option( 'blog_public' ) && in_array( $path, array( '/sitemap.xml', '/sitemap_index.xml' ), true ) ) {
		$go = array( get_option( 'permalink_structure' ) ? $home . '/wp-sitemap.xml' : $home . '/?sitemap=index', 301 );
	}
	if ( ! $go ) {
		return;
	}
	if ( 410 === $go[1] ) {
		wp_die( esc_html( icr_t( 'Этой страницы больше нет.', 'This page is gone.' ) ), '410', array( 'response' => 410 ) );
	}
	header( 'Cache-Control: max-age=3600' ); // a browser keeps a permanent redirect for good: a mistake must be possible to undo
	wp_redirect( $go[0], $go[1], 'ILUHIN TOOLS' ); // phpcs:ignore WordPress.Security.SafeRedirect -- the owner typed the address
	exit;
}, 2 );

/** Rules left by Clearfy Pro that are not here yet: list of array( from, to, own site or not, what is wrong ). */
function icr_clearfy_rules() {
	$old = get_option( 'redirect_manager' );
	$now = icr_redirects();
	$out = array();
	foreach ( is_array( $old ) ? $old : array() as $row ) {
		if ( ! is_array( $row ) || empty( $row['from'] ) || empty( $row['to'] ) || ! is_string( $row['from'] ) || ! is_string( $row['to'] ) ) {
			continue;
		}
		$from = icr_path( $row['from'], icr_home() );
		if ( null !== $from && isset( $now[ icr_lower( $from ) ] ) ) {
			continue;
		}
		$try   = icr_redirect_add( $now, $row['from'], $row['to'], 301, icr_home() );
		$out[] = array( 'from' => $row['from'], 'to' => $row['to'], 'own' => null !== icr_path( $row['to'], icr_home() ), 'wrong' => is_string( $try ) ? $try : '' );
	}
	return $out;
}
