<?php
/**
 * Lightweight server side syntax highlighting for [code] and [tab].
 */

/**
 * Line classes shared by every highlighted line.
 */
function iso_blog_code_line_classes() {
	return 'pr-5 block whitespace-pre before:pr-[1.1rem] before:[counter-increment:ln] before:content-[counter(ln)] before:inline-block before:w-12 before:text-right before:text-codeline before:select-none';
}

/**
 * Wrap an already escaped token in a colour span.
 */
function iso_blog_code_token( $escaped, $color_class ) {
	return '<span class="' . esc_attr( $color_class ) . '">' . $escaped . '</span>';
}

/**
 * Highlight one line of code.
 */
function iso_blog_highlight_line( $line, $lang ) {
	$e = esc_html( $line );

	if ( 'css' === $lang ) {
		$e = preg_replace_callback( '#/\*.*?\*/#', static fn( $m ) => iso_blog_code_token( $m[0], 'text-codecomment italic' ), $e );
		if ( false !== strpos( $e, '{' ) ) {
			return preg_replace_callback( '/^(\s*)([^{<]+?)(\s*\{)/', static fn( $m ) => $m[1] . iso_blog_code_token( $m[2], 'text-violet-300' ) . $m[3], $e );
		}
		if ( preg_match( '/^(\s*)(--[\w-]+|[a-z-]+)(\s*:\s*)(.*?)(;?)(\s*<span.*)?$/', $e, $m ) ) {
			$value = preg_replace( '/\b(var|calc|rgba?|hsla?|url)\(/', '<span class="text-pink-300">$1</span>(', $m[4] );
			return $m[1] . iso_blog_code_token( $m[2], 'text-periwinkle' ) . $m[3] . iso_blog_code_token( $value, 'text-amber-200' ) . $m[5] . ( $m[6] ?? '' );
		}
		return $e;
	}

	if ( 'html' === $lang ) {
		$e = preg_replace( '/([a-z-]+)=(&quot;)(.*?)(&quot;)/i', '<span class="text-periwinkle">$1</span>=<span class="text-green-300">&quot;$3&quot;</span>', $e );
		return preg_replace( '/(&lt;\/?)([a-z0-9-]+)/i', '$1<span class="text-violet-300">$2</span>', $e );
	}

	if ( 'js' === $lang || 'javascript' === $lang || 'php' === $lang ) {
		$comment = '';
		if ( preg_match( '#^(.*?)(//.*|\#.*)$#', $e, $m ) && ( 'php' === $lang || 0 === strpos( $m[2], '//' ) ) ) {
			$e       = $m[1];
			$comment = iso_blog_code_token( $m[2], 'text-codecomment italic' );
		}
		$e = preg_replace( '/(&quot;.*?&quot;|&#039;.*?&#039;|`.*?`)/', '<span class="text-green-300">$1</span>', $e );
		$e = preg_replace( '/\b(const|let|var|function|return|if|else|for|while|new|class|import|export|from|async|await|echo|public|private|static|array|Math)\b(?![^<]*>)/', '<span class="text-pink-300">$1</span>', $e );
		return $e . $comment;
	}

	return $e;
}

/**
 * Highlight a block of code into numbered line spans.
 */
function iso_blog_highlight_code( $code, $lang ) {
	$cache_key = '';
	if ( wp_using_ext_object_cache() ) {
		$cache_key = md5( $lang . '|' . $code );
		$cached    = wp_cache_get( $cache_key, 'iso_blog_code' );
		if ( is_string( $cached ) ) {
			return $cached;
		}
	}
	$out = iso_blog_render_highlighted_code( $code, $lang );
	if ( '' !== $cache_key ) {
		wp_cache_set( $cache_key, $out, 'iso_blog_code', DAY_IN_SECONDS );
	}
	return $out;
}

/**
 * Highlight a block of code (uncached; see iso_blog_highlight_code()).
 */
function iso_blog_render_highlighted_code( $code, $lang ) {
	$code = str_replace( [ "\r\n", "\r" ], "\n", html_entity_decode( (string) $code, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	$code = trim( $code, "\n" );
	$code = str_replace( [ '[', ']' ], [ '&#91;', '&#93;' ], $code );
	$lang = strtolower( $lang );
	$open = '<span class="' . esc_attr( iso_blog_code_line_classes() ) . '">';
	$out  = '';
	foreach ( explode( "\n", $code ) as $line ) {
		$highlighted = iso_blog_highlight_line( $line, $lang );
		$out        .= $open . ( '' === $highlighted ? ' ' : $highlighted ) . '</span>';
	}
	return $out;
}
