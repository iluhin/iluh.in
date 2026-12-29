<?php
/**
 * The search itself: walks through the site and judges every file. Knows nothing of settings, letters
 * and the database, so it can be tried on any folder.
 *
 * @package IluhinTools
 */

defined( 'ABSPATH' ) || exit;

const ICR_READ  = 2000000; // bytes of a file looked through for traits of a web shell
const ICR_CONFS = array( '.htaccess', '.user.ini', 'php.ini' );

/**
 * Every file under a folder, as paths from $root. A folder that cannot be looked into (closed, or a link
 * elsewhere) comes out as its path with a slash at the end. $skip tells which folders to pass by.
 */
function icr_walk( $root, $dir, $skip = null ) {
	$stack = array( $dir );
	while ( $stack ) {
		$at   = array_pop( $stack );
		$list = @scandir( $root . $at ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- reported below
		if ( false === $list ) {
			yield $at . '/';
			continue;
		}
		foreach ( $list as $name ) {
			$path = ( '' === $at ? '' : $at . '/' ) . $name;
			if ( '.' === $name || '..' === $name ) {
				continue;
			}
			if ( ! is_dir( $root . $path ) ) {
				yield $path;
			} elseif ( is_link( $root . $path ) ) {
				yield $path . '/';
			} elseif ( ! $skip || ! $skip( $path ) ) {
				$stack[] = $path;
			}
		}
	}
}

/** The path as it is stored and shown. The database refuses a whole list because of one odd byte in a name. */
function icr_key( $path ) {
	return preg_match( '/^[\x{20}-\x{FFFF}]*$/u', $path ) ? $path : str_replace( '%2F', '/', rawurlencode( $path ) );
}

function icr_runs( $path ) {
	return 1 === preg_match( '/' . ICR_RUNS . '/i', basename( $path ) );
}

function icr_code( $file ) {
	return (string) @file_get_contents( $file, false, null, 0, ICR_READ ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- a file may vanish during the search
}

/** Does nothing when opened: only a comment, or stops at the first word (plugins keep data in such files). */
function icr_is_blank( $file ) {
	if ( preg_match( '~^<\?php\s+(?:exit|die)\s*(?:\(\s*(?:\'[^\']*\'|"[^"$]*")?\s*\))?\s*;~', substr( icr_code( $file ), 0, 200 ) ) ) {
		return true;
	}
	return @filesize( $file ) < 500 && in_array( trim( php_strip_whitespace( $file ) ), array( '', '<?php', '<?php ?>' ), true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
}

/**
 * How a file outside the WordPress core is judged:
 * 'watch' = programs belong here, report new and changed ones; 'place' = they do not; 'cache' = plugins
 * write PHP here, it must not listen to requests; 'conf' = settings of the server; '' = of no interest.
 * $content and $uploads are paths from the site root.
 */
function icr_rule( $path, $content, $uploads ) {
	$name = basename( $path );
	if ( in_array( $name, ICR_CONFS, true ) ) {
		return $name === $path ? 'watch' : 'conf';
	}
	if ( ! icr_runs( $path ) ) {
		return '';
	}
	if ( 0 === strpos( $path, $uploads . '/' ) ) {
		return 'place';
	}
	if ( 0 === strpos( $path, $content . '/' ) ) {
		$parts = explode( '/', substr( $path, strlen( $content ) + 1 ) );
		if ( 1 === count( $parts ) ) { // WordPress loads only these from here, all switched on by plugins or the owner
			return in_array( $name, array( 'index.php', 'advanced-cache.php', 'object-cache.php', 'db.php', 'db-error.php', 'install.php', 'maintenance.php', 'php-error.php', 'fatal-error-handler.php', 'sunrise.php' ), true ) ? 'watch' : 'place';
		}
		if ( in_array( $parts[0], array( 'plugins', 'themes', 'mu-plugins' ), true ) ) {
			return 'watch';
		}
		return 'cache' === $parts[0] || ( 'languages' === $parts[0] && '.l10n.php' === substr( $name, -9 ) ) ? 'cache' : 'place';
	}
	$top = strstr( $path, '/', true );
	return '.well-known' === $top || 'cgi-bin' === $top ? 'place' : 'watch';
}

/** Kind and explanation for one file, or null when it is fine. $first: nothing is known yet. $was: this path is known, with other contents. */
function icr_judge( $file, $path, $rule, $first, $was ) {
	$code = icr_code( $file );
	if ( 'conf' === $rule ) {
		// Rules that switch programs off are what a careful plugin writes there.
		$code = preg_replace( '/^\s*(#.*|SetHandler\s+(none|default-handler)|php_flag\s+engine\s+off)\s*$/mi', '', $code );
		return preg_match( '/AddHandler|SetHandler|AddType\s.*php|ForceType|php_value|php_flag|auto_(ap|pre)pend/i', $code ) ? array( 'conf', '' ) : null;
	}
	if ( $first && in_array( $path, ICR_CONFS, true ) ) {
		// In the site root the hosting itself chooses the PHP version here; other names of files and code before every page are not its business.
		return preg_match( '/^\s*(AddHandler|AddType)\b.*php.*\s\.(?!ph)[a-z]|^[^#;]*auto_(ap|pre)pend/mi', $code ) ? array( 'conf', '' ) : null;
	}
	$why = icr_sign( $code );
	if ( 'place' === $rule ) {
		if ( icr_is_blank( $file ) ) {
			return null;
		}
		return $was && '' === $why ? array( 'changed', '' ) : array( 'place', $why );
	}
	if ( '' !== $why ) {
		return array( 'sign', $why );
	}
	if ( 'cache' === $rule ) {
		if ( strlen( $code ) >= ICR_READ ) {
			return array( 'place', 'слишком велик для проверки' );
		}
		return preg_match( '~\$_(GET|POST|REQUEST|COOKIE|FILES|SERVER)\b|php://~', $code ) ? array( 'place', 'лежит среди временных, но слушает запросы' ) : null;
	}
	if ( $first ) {
		return null;
	}
	return array( $was ? 'changed' : 'new', '' );
}

/**
 * Looks through the site. $root ends with a slash; $sums: path => md5 of WordPress, false if unknown;
 * $known: path => md5, null on the first check.
 * Returns found (rows for the screen), known (the list to keep) and count.
 */
function icr_scan_files( $root, $content, $uploads, $sums, $known ) {
	$found = array();
	$keep  = array();
	$count = 0;
	$first = null === $known;
	$known = (array) $known;
	$core  = array( 'wp-admin', 'wp-includes' );
	$sums  = $sums ? $sums : array();
	// The core may be seen for the first time later than the rest, if wordpress.org was silent then.
	$fresh = ! isset( $known['core:'] );
	if ( $sums || ! $fresh ) {
		$keep['core:'] = 'seen';
	}

	$same = function ( $path, $md5 ) use ( $known, &$keep ) {
		$key = icr_key( $path );
		if ( ! isset( $known[ $key ] ) || $known[ $key ] !== $md5 ) {
			return false;
		}
		$keep[ $key ] = $md5;
		return true;
	};
	$add  = function ( $kind, $path, $md5, $why = '' ) use ( &$found, &$keep, $known, $root ) {
		$key     = icr_key( $path );
		$found[] = array( 'kind' => $kind, 'path' => $key, 'md5' => $md5, 'why' => $why, 'time' => (int) @filemtime( $root . $path ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( isset( $known[ $key ] ) ) {
			$keep[ $key ] = $known[ $key ]; // still "changed" tomorrow
		}
	};
	$shut = function ( $path ) use ( $root, $same, $add ) {
		$dir = $root . rtrim( $path, '/' );
		$md5 = is_link( $dir ) ? md5( (string) readlink( $dir ) ) : 'closed';
		if ( ! $same( $path, $md5 ) ) {
			$add( 'closed', $path, $md5 );
		}
	};
	$other = function ( $path ) use ( &$count, &$keep, $root, $content, $uploads, $sums, $known, $first, $same, $add ) {
		++$count;
		$rule = icr_rule( $path, $content, $uploads );
		$md5  = '' === $rule ? '' : (string) @md5_file( $root . $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( '' === $rule || $same( $path, $md5 ) ) {
			return;
		}
		$key = icr_key( $path );
		if ( '' === $md5 ) { // gone meanwhile, or closed to us but not to the web server
			if ( file_exists( $root . $path ) ) {
				$add( 'closed', $path, 'closed' );
			}
			return;
		}
		if ( isset( $sums[ $path ] ) && $sums[ $path ] === $md5 ) { // themes and plugins that come with WordPress
			$keep[ $key ] = $md5;
			return;
		}
		$verdict = icr_judge( $root . $path, $path, $rule, $first, isset( $known[ $key ] ) );
		if ( $verdict ) {
			$add( $verdict[0], $path, $md5, $verdict[1] );
		} elseif ( 'watch' === $rule ) {
			$keep[ $key ] = $md5;
		}
	};

	// The core folders: every file in them must be WordPress's own.
	foreach ( $sums ? $core : array() as $dir ) {
		foreach ( icr_walk( $root, $dir ) as $path ) {
			if ( '/' === substr( $path, -1 ) ) {
				$shut( $path );
				continue;
			}
			++$count;
			$md5 = (string) @md5_file( $root . $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( 'error_log' === basename( $path ) || ( isset( $sums[ $path ] ) && $sums[ $path ] === $md5 ) || $same( $path, $md5 ) ) {
				continue;
			}
			// Old versions of WordPress leave scripts and pictures behind: the first check remembers what cannot run.
			if ( $fresh && '' !== $md5 && ! isset( $sums[ $path ] ) && ! icr_runs( $path ) && ! in_array( basename( $path ), ICR_CONFS, true )
				&& filesize( $root . $path ) < ICR_READ && false === stripos( icr_code( $root . $path ), '<?php' ) ) {
				$keep[ icr_key( $path ) ] = $md5;
			} else {
				$add( isset( $sums[ $path ] ) ? 'core' : 'foreign', $path, $md5 );
			}
		}
	}

	$own = '~^((index|xmlrpc|wp-(?!config\.php)[a-z-]+)\.php|license\.txt|readme\.html)$~';
	if ( ! $sums ) { // wordpress.org is silent: what was accepted among its files must not be forgotten
		$keep += array_filter( $known, function ( $path ) use ( $own ) {
			return 1 === preg_match( '~^wp-(admin|includes)/~', $path ) || 1 === preg_match( $own, $path );
		}, ARRAY_FILTER_USE_KEY );
	}

	// The site root: WordPress's own scripts, wp-config.php and whatever else lies there.
	foreach ( (array) scandir( $root ) as $name ) {
		if ( ! is_file( $root . $name ) || ( ! $sums && preg_match( $own, $name ) ) ) {
			continue;
		}
		if ( 'wp-config.php' === $name || in_array( $name, ICR_CONFS, true ) ) {
			$other( $name );
			continue;
		}
		$runs = icr_runs( $name );
		if ( ! $runs && ( isset( $sums[ $name ] ) || preg_match( '/^error_log$|\.log$|^sitemap/i', $name ) ) ) {
			continue;
		}
		++$count;
		// Pages and notes of burglars: a new file in the root is worth a line, a changed one is not.
		$md5 = $runs ? (string) md5_file( $root . $name ) : 'seen';
		if ( $same( $name, $md5 ) || ( isset( $sums[ $name ] ) && $sums[ $name ] === $md5 ) ) {
			continue;
		}
		if ( $runs ) {
			$add( isset( $sums[ $name ] ) ? 'core' : 'foreign', $name, $md5 );
		} elseif ( $first ) {
			$keep[ icr_key( $name ) ] = $md5;
		} else {
			$add( 'new', $name, $md5 );
		}
	}

	// Everything else. Another site in a folder of this one is passed by, but a new such folder is reported.
	$skip = function ( $path ) use ( $root, $core, $content, $first, $same, $add, &$keep ) {
		if ( in_array( $path, $core, true ) ) {
			return true;
		}
		if ( $path === $content || 0 === strpos( $path, $content . '/' ) || preg_match( '~^(\.well-known|cgi-bin)(/|$)~', $path )
			|| ! is_file( $root . $path . '/wp-load.php' ) || ! is_file( $root . $path . '/wp-includes/version.php' ) ) {
			return false;
		}
		if ( $first ) {
			$keep[ icr_key( $path . '/' ) ] = 'site';
		} elseif ( ! $same( $path . '/', 'site' ) ) {
			$add( 'site', $path . '/', 'site' );
		}
		return true;
	};
	foreach ( icr_walk( $root, '', $skip ) as $path ) {
		if ( '/' === substr( $path, -1 ) ) {
			$shut( $path );
		} elseif ( false !== strpos( $path, '/' ) ) {
			$other( $path );
		}
	}
	return array( 'found' => $found, 'known' => $keep, 'count' => $count );
}
