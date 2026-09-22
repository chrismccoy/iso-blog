<?php
/**
 * Post view counting for the Trending widget.
 */

/**
 * Schema version of the view table (bump when the table definition changes).
 */
const ISO_BLOG_VIEWS_DB_VERSION = '2';

/**
 * Name of the view table.
 */
function iso_blog_views_table() {
	global $wpdb;
	return $wpdb->prefix . 'iso_blog_views';
}

/**
 * Create or update the view table
 */
function iso_blog_views_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table   = iso_blog_views_table();
	$charset = $wpdb->get_charset_collate();
	dbDelta(
		"CREATE TABLE {$table} (
			post_id bigint(20) unsigned NOT NULL,
			day int(8) unsigned NOT NULL,
			views int(10) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (post_id,day),
			KEY day_post (day,post_id,views)
		) {$charset};"
	);

	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s OR meta_key IN ( %s, %s, %s )",
			$wpdb->esc_like( '_iso_blog_views_d_' ) . '%',
			'_iso_blog_views_total',
			'_iso_blog_views_daily',
			'_iso_blog_views_last'
		)
	);

	update_option( 'iso_blog_views_db_version', ISO_BLOG_VIEWS_DB_VERSION, true );
}

/**
 * Install the table when it is missing or outdated.
 */
function iso_blog_views_maybe_install() {
	if ( ISO_BLOG_VIEWS_DB_VERSION !== get_option( 'iso_blog_views_db_version' ) ) {
		iso_blog_views_install();
	}
}

/**
 * Day number used in the table (UTC, e.g. 20260922).
 */
function iso_blog_views_day( $timestamp ) {
	return (int) gmdate( 'Ymd', $timestamp );
}

/**
 * Record views of a post for today: one atomic upsert, no reads.
 */
function iso_blog_record_view( $post_id, $amount = 1 ) {
	global $wpdb;
	$table  = iso_blog_views_table();
	$amount = max( 1, (int) $amount );
	$wpdb->query(
		$wpdb->prepare(
			"INSERT INTO {$table} (post_id, day, views) VALUES (%d, %d, %d) ON DUPLICATE KEY UPDATE views = views + %d",
			$post_id,
			iso_blog_views_day( time() ),
			$amount,
			$amount
		)
	);
}

/**
 * Most viewed published posts over the last N days.
 */
function iso_blog_views_top_posts( $count, $days ) {
	global $wpdb;
	$table = iso_blog_views_table();
	$ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT v.post_id FROM {$table} v
			INNER JOIN {$wpdb->posts} p ON p.ID = v.post_id
			WHERE v.day >= %d AND p.post_type = 'post' AND p.post_status = 'publish'
			GROUP BY v.post_id
			ORDER BY SUM(v.views) DESC
			LIMIT %d",
			iso_blog_views_day( time() - ( max( 1, (int) $days ) - 1 ) * DAY_IN_SECONDS ),
			max( 1, (int) $count )
		)
	);
	return array_map( 'intval', (array) $ids );
}

/**
 * Whether a view came from a page on this site.
 */
function iso_blog_view_request_allowed( $request ) {
	$fetch_site = strtolower( (string) $request->get_header( 'sec_fetch_site' ) );
	if ( '' !== $fetch_site ) {
		return 'same-origin' === $fetch_site;
	}
	$origin = (string) $request->get_header( 'origin' );
	if ( '' !== $origin ) {
		return strtolower( (string) wp_parse_url( $origin, PHP_URL_HOST ) ) === strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	}
	return false;
}

/**
 * How many views one counted request stands for (1 = count every view).
 */
function iso_blog_view_sample_rate() {
	return max( 1, (int) apply_filters( 'iso_blog_view_sample_rate', 1 ) );
}

/**
 * Delete view rows older than 30 days (daily WP-Cron event).
 */
function iso_blog_prune_view_logs() {
	global $wpdb;
	$table = iso_blog_views_table();
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$table} WHERE day < %d",
			iso_blog_views_day( time() - 30 * DAY_IN_SECONDS )
		)
	);
}

/**
 * Delete a post's view rows when the post is deleted.
 */
function iso_blog_delete_post_views( $post_id ) {
	global $wpdb;
	$table = iso_blog_views_table();
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$table} WHERE post_id = %d",
			(int) $post_id
		)
	);
}

/**
 * Schedule the daily view cleanup once.
 */
function iso_blog_schedule_view_pruning() {
	if ( ! wp_next_scheduled( 'iso_blog_prune_view_logs' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'iso_blog_prune_view_logs' );
	}
}

/**
 * Remove the theme's scheduled events when switching to another theme.
 */
function iso_blog_unschedule_events() {
	wp_unschedule_hook( 'iso_blog_prune_view_logs' );
	wp_unschedule_hook( 'iso_blog_build_gallery_zips' );
	wp_unschedule_hook( 'iso_blog_backfill_reading_time' );
	wp_unschedule_hook( 'iso_blog_refresh_trending' );
}
