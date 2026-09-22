<?php
/**
 * Transient caching
 */

/**
 * Option that stores a scope's generation.
 */
function iso_blog_cache_option( $scope = 'content' ) {
	return 'dates' === $scope ? 'iso_blog_cache_gen_dates' : 'iso_blog_cache_gen';
}

/**
 * Get the current cache generation of a scope.
 */
function iso_blog_cache_generation( $scope = 'content' ) {
	if ( 'static' === $scope ) {
		return 0;
	}
	return (int) get_option( iso_blog_cache_option( $scope ), 1 );
}

/**
 * Build a transient key for a cached value.
 */
function iso_blog_cache_key( $name, $args = [], $scope = 'content' ) {
	return 'iso_blog_' . sanitize_key( $name ) . '_' . md5( $scope . iso_blog_cache_generation( $scope ) . '|' . wp_json_encode( $args ) );
}

/**
 * Get a cached value, computing and storing it on a miss.
 */
function iso_blog_cache_remember( $name, $args, $callback, $ttl = HOUR_IN_SECONDS, $scope = 'content' ) {
	$key   = iso_blog_cache_key( $name, $args, $scope );
	$value = get_transient( $key );
	if ( false === $value ) {
		$value = call_user_func( $callback, $args );
		set_transient( $key, [ 'v' => $value ], iso_blog_cache_ttl( $ttl ) );
		return $value;
	}
	return is_array( $value ) && array_key_exists( 'v', $value ) ? $value['v'] : $value;
}

/**
 * Cache a value that belongs to one post, user or term.
 */
function iso_blog_cache_object_remember( $type, $id, $name, $callback, $ttl = HOUR_IN_SECONDS, $scope = 'content' ) {
	$id = (int) $id;
	if ( wp_using_ext_object_cache() ) {
		return iso_blog_cache_remember(
			$type . '_' . $name,
			[ $id ],
			static function ( $args ) use ( $callback ) {
				return call_user_func( $callback, (int) $args[0] );
			},
			$ttl,
			$scope
		);
	}

	$key        = '_iso_blog_c_' . sanitize_key( $name );
	$generation = iso_blog_cache_generation( $scope );
	$stored     = get_metadata( $type, $id, $key, true );
	if ( is_array( $stored ) && isset( $stored['g'], $stored['e'] ) && array_key_exists( 'v', $stored ) && (int) $stored['g'] === $generation && (int) $stored['e'] > time() ) {
		return $stored['v'];
	}
	$value = call_user_func( $callback, $id );
	update_metadata(
		$type,
		$id,
		$key,
		[
			'g' => $generation,
			'e' => time() + iso_blog_cache_ttl( $ttl ),
			'v' => $value,
		]
	);
	return $value;
}

/**
 * Spread expiry times by up to ±10% so entries created together do not all
 * expire (and get rebuilt) on the same request.
 */
function iso_blog_cache_ttl( $ttl ) {
	$ttl    = max( 60, (int) $ttl );
	$spread = (int) round( $ttl * 0.1 );
	return $ttl + wp_rand( -$spread, $spread );
}

/**
 * Invalidate every cache of a scope by bumping its generation.
 */
function iso_blog_cache_bump( $scope = 'content' ) {
	update_option( iso_blog_cache_option( $scope ), iso_blog_cache_generation( $scope ) + 1, true );
}

/**
 * Bump scopes for a post, at most once per post and scope per request
 * (publishing fires both transition_post_status and save_post).
 */
function iso_blog_cache_bump_for_post( $post_id, $scopes ) {
	static $done = [];
	foreach ( $scopes as $scope ) {
		$key = $scope . ':' . (int) $post_id;
		if ( isset( $done[ $key ] ) ) {
			continue;
		}
		$done[ $key ] = true;
		iso_blog_cache_bump( $scope );
	}
}

/**
 * Create the generation options (autoloaded) when the theme is activated, so
 * front-end reads never miss and fall through to a database query.
 */
function iso_blog_cache_install() {
	foreach ( [ 'content', 'dates' ] as $scope ) {
		$option = iso_blog_cache_option( $scope );
		if ( ! add_option( $option, 1, '', true ) && function_exists( 'wp_set_option_autoload' ) ) {
			wp_set_option_autoload( $option, true );
		}
	}
}

/**
 * Invalidate content caches when a published post or page is saved or deleted.
 */
function iso_blog_cache_flush_post( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	if ( 'post' !== get_post_type( $post_id ) && 'page' !== get_post_type( $post_id ) ) {
		return;
	}
	if ( 'publish' !== get_post_status( $post_id ) ) {
		return;
	}
	iso_blog_cache_bump_for_post( $post_id, [ 'content' ] );
}

/**
 * Invalidate all caches when a post is published or unpublished.
 */
function iso_blog_cache_flush_status( $new_status, $old_status, $post ) {
	if ( $new_status === $old_status || ( 'publish' !== $new_status && 'publish' !== $old_status ) ) {
		return;
	}
	if ( 'post' === $post->post_type || 'page' === $post->post_type ) {
		iso_blog_cache_bump_for_post( $post->ID, [ 'content', 'dates' ] );
	}
}

/**
 * Invalidate date caches when a published post's date changes.
 */
function iso_blog_cache_flush_dates( $post_id, $post_after, $post_before ) {
	if ( 'post' === $post_after->post_type && 'publish' === $post_after->post_status && $post_after->post_date !== $post_before->post_date ) {
		iso_blog_cache_bump_for_post( $post_id, [ 'dates' ] );
	}
}

/**
 * Invalidate content caches when categories or tags change.
 */
function iso_blog_cache_flush_term( $term_id, $tt_id = 0, $taxonomy = '' ) {
	unset( $term_id, $tt_id );
	if ( '' === $taxonomy || 'category' === $taxonomy || 'post_tag' === $taxonomy ) {
		iso_blog_cache_bump( 'content' );
	}
}
