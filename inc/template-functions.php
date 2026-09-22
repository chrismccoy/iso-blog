<?php
/**
 * Helper functions
 */

/**
 * Whether the current view uses the two-column layout with the right sidebar.
 */
function iso_blog_has_sidebar() {
	if ( is_page() ) {
		return false;
	}
	return is_home() || is_archive() || is_search() || is_404() || is_singular( 'post' );
}

/**
 * Card styles offered by the "Card style" metabox.
 */
function iso_blog_card_styles() {
	return [
		'featured'      => __( 'Featured', 'iso-blog' ),
		'banner-blue'   => __( 'Banner (blue)', 'iso-blog' ),
		'banner-violet' => __( 'Banner (violet)', 'iso-blog' ),
		'compact'       => __( 'Compact', 'iso-blog' ),
	];
}

/**
 * Get the card style chosen for a post.
 */
function iso_blog_get_card_style( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$style   = (string) get_post_meta( $post_id, '_iso_blog_card_style', true );
	return array_key_exists( $style, iso_blog_card_styles() ) ? $style : 'compact';
}

/**
 * Compact-card thumbnail palettes (outer square, inner tilted square).
 */
function iso_blog_compact_palettes() {
	return [
		[ 'bg-isoright', 'bg-isotop' ],
		[ 'bg-isotop', 'bg-white' ],
		[ 'bg-accleft', 'bg-acctop' ],
		[ 'bg-isoleft', 'bg-white' ],
		[ 'bg-accright', 'bg-isotop' ],
		[ 'bg-acctop', 'bg-isotop' ],
	];
}

/**
 * Get the compact palette for a card position.
 */
function iso_blog_get_compact_palette( $index ) {
	$palettes = iso_blog_compact_palettes();
	return $palettes[ absint( $index ) % count( $palettes ) ];
}

/**
 * Isometric scenes for banner cards (tilted flat shapes from the design).
 */
function iso_blog_banner_scenes() {
	return [
		[
			'wrap'   => 'flex gap-2',
			'blocks' => [ 'w-12 h-12 bg-white', 'w-12 h-12 bg-acctop' ],
		],
		[
			'wrap'   => 'flex items-end gap-1',
			'blocks' => [ 'w-8 h-8 bg-white', 'w-8 h-12 bg-isotop', 'w-8 h-16 bg-isoright' ],
		],
		[
			'wrap'   => 'grid grid-cols-2 gap-1.5',
			'blocks' => [ 'w-7 h-7 bg-white', 'w-7 h-7 bg-acctop', 'w-7 h-7 bg-isoright', 'w-7 h-7 bg-white border-2 border-isoright' ],
		],
		[
			'wrap'   => 'flex items-end gap-1.5',
			'blocks' => [ 'w-6 h-6 bg-white', 'w-6 h-10 bg-acctop', 'w-6 h-14 bg-isotop', 'w-6 h-[4.5rem] bg-isoright' ],
		],
		[
			'wrap'   => 'flex items-end gap-2',
			'blocks' => [ 'w-14 h-14 bg-white', 'w-7 h-7 bg-acctop' ],
		],
		[
			'wrap'   => 'flex items-end gap-2',
			'blocks' => [ 'w-10 h-16 bg-white', 'w-10 h-10 bg-isoright', 'w-10 h-6 bg-acctop' ],
		],
	];
}

/**
 * Get the banner scene for a card position.
 */
function iso_blog_get_banner_scene( $index ) {
	$scenes = iso_blog_banner_scenes();
	$count  = count( $scenes );
	return $scenes[ ( ( absint( $index ) - 1 ) % $count + $count ) % $count ];
}

/**
 * Recent-posts widget thumbnail colours (design order), cycled by position.
 */
function iso_blog_get_recent_thumb_color( $index ) {
	$colors = [ 'bg-isotop', 'bg-accleft', 'bg-isoleft', 'bg-isoright', 'bg-acctop', 'bg-accright' ];
	return $colors[ absint( $index ) % count( $colors ) ];
}

/**
 * Icons offered for categories (term meta "iso_blog_icon").
 */
function iso_blog_category_icon_choices() {
	return [
		'cube'           => __( 'Cube', 'iso-blog' ),
		'wind'           => __( 'Wind', 'iso-blog' ),
		'layer-group'    => __( 'Layers', 'iso-blog' ),
		'graduation-cap' => __( 'Graduation cap', 'iso-blog' ),
		'chart-line'     => __( 'Line chart', 'iso-blog' ),
		'palette'        => __( 'Palette', 'iso-blog' ),
		'font'           => __( 'Font', 'iso-blog' ),
		'gamepad'        => __( 'Gamepad', 'iso-blog' ),
		'table-cells'    => __( 'Grid', 'iso-blog' ),
		'arrow-pointer'  => __( 'Pointer', 'iso-blog' ),
		'code'           => __( 'Code', 'iso-blog' ),
		'lightbulb'      => __( 'Light bulb', 'iso-blog' ),
		'book'           => __( 'Book', 'iso-blog' ),
		'pen-nib'        => __( 'Pen', 'iso-blog' ),
		'flask'          => __( 'Flask', 'iso-blog' ),
		'rocket'         => __( 'Rocket', 'iso-blog' ),
		'puzzle-piece'   => __( 'Puzzle piece', 'iso-blog' ),
		'camera'         => __( 'Camera', 'iso-blog' ),
		'music'          => __( 'Music', 'iso-blog' ),
		'heart'          => __( 'Heart', 'iso-blog' ),
		'globe'          => __( 'Globe', 'iso-blog' ),
		'bolt'           => __( 'Bolt', 'iso-blog' ),
		'star'           => __( 'Star', 'iso-blog' ),
	];
}

/**
 * Get the icon name stored for a term.
 */
function iso_blog_get_term_icon( $term_id ) {
	$icon = (string) get_term_meta( $term_id, 'iso_blog_icon', true );
	return array_key_exists( $icon, iso_blog_category_icon_choices() ) ? $icon : 'cube';
}

/**
 * Get a post's primary category (the first assigned category).
 */
function iso_blog_get_primary_category( $post_id = 0 ) {
	$post_id    = $post_id ? $post_id : get_the_ID();
	$categories = get_the_category( $post_id );
	return empty( $categories ) ? null : $categories[0];
}

/**
 * Calculate reading time from post content (about 200 words per minute).
 */
function iso_blog_calculate_reading_time( $post_id ) {
	/**
	 * Filter the reading speed used for reading time.
	 */
	$wpm = max( 1, (int) apply_filters( 'iso_blog_words_per_minute', 200 ) );
	return max( 1, (int) ceil( iso_blog_count_words( $post_id ) / $wpm ) );
}

/**
 * Words in a post's content (shortcodes and tags removed).
 */
function iso_blog_count_words( $post_id ) {
	$content = (string) get_post_field( 'post_content', $post_id );
	$text    = wp_strip_all_tags( strip_shortcodes( $content ) );
	return count( preg_split( '/\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY ) );
}

/**
 * Word count for JSON-LD: stored with the reading time on save, so single
 * post views do not re-strip the content.
 */
function iso_blog_get_word_count( $post_id ) {
	$stored = get_post_meta( $post_id, '_iso_blog_reading_time', true );
	if ( is_array( $stored ) && isset( $stored['w'], $stored['t'] ) && (string) get_post_modified_time( 'U', true, $post_id ) === (string) $stored['t'] ) {
		return (int) $stored['w'];
	}
	return iso_blog_count_words( $post_id );
}

/**
 * Get a post's reading time.
 */
function iso_blog_get_reading_time( $post_id = 0 ) {
	$post_id  = $post_id ? $post_id : get_the_ID();
	$modified = (string) get_post_modified_time( 'U', true, $post_id );
	$stored   = get_post_meta( $post_id, '_iso_blog_reading_time', true );
	if ( is_array( $stored ) && isset( $stored['m'], $stored['t'] ) && $modified === (string) $stored['t'] ) {
		return (int) $stored['m'];
	}
	return iso_blog_calculate_reading_time( $post_id );
}

/**
 * Store a post's reading time with the modified time it was calculated for.
 */
function iso_blog_store_reading_time( $post_id ) {
	update_post_meta(
		$post_id,
		'_iso_blog_reading_time',
		[
			'm' => iso_blog_calculate_reading_time( $post_id ),
			'w' => iso_blog_count_words( $post_id ),
			't' => (string) get_post_modified_time( 'U', true, $post_id ),
		]
	);
}

/**
 * Refresh the stored reading time when a post is saved.
 */
function iso_blog_refresh_reading_time( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || 'post' !== get_post_type( $post_id ) ) {
		return;
	}
	iso_blog_store_reading_time( $post_id );
}

/**
 * Background backfill: store reading time for posts that have none.
 */
function iso_blog_backfill_reading_time( $after_id = 0 ) {
	global $wpdb;
	$ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE ID > %d AND post_type = 'post' ORDER BY ID ASC LIMIT 100",
			(int) $after_id
		)
	);
	$ids = array_map( 'intval', (array) $ids );
	if ( empty( $ids ) ) {
		return;
	}
	update_meta_cache( 'post', $ids );
	foreach ( $ids as $id ) {
		$stored = get_post_meta( $id, '_iso_blog_reading_time', true );
		if ( ! is_array( $stored ) || ! isset( $stored['w'] ) ) {
			iso_blog_store_reading_time( $id );
		}
	}
	if ( 100 === count( $ids ) ) {
		wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'iso_blog_backfill_reading_time', [ end( $ids ) ] );
	}
}

/**
 * Schedule the reading-time backfill (on theme activation).
 */
function iso_blog_schedule_reading_time_backfill() {
	if ( ! wp_next_scheduled( 'iso_blog_backfill_reading_time' ) ) {
		wp_schedule_single_event( time(), 'iso_blog_backfill_reading_time' );
	}
}

/**
 * Whether a post was meaningfully updated after publishing (more than a day later).
 */
function iso_blog_was_updated( $post_id = 0 ) {
	$post_id   = $post_id ? $post_id : get_the_ID();
	$published = (int) get_the_date( 'U', $post_id );
	$modified  = (int) get_the_modified_date( 'U', $post_id );
	return ( $modified - $published ) > DAY_IN_SECONDS;
}

/**
 * First letter of a name, upper-cased, for initial avatars.
 */
function iso_blog_get_initial( $name ) {
	$name = trim( wp_strip_all_tags( (string) $name ) );
	if ( '' === $name ) {
		return '?';
	}
	return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $name, 0, 1 ) ) : strtoupper( substr( $name, 0, 1 ) );
}

/**
 * Background class for an initial avatar, stable for a given seed.
 */
function iso_blog_get_avatar_color( $seed ) {
	$colors = [ 'bg-accleft', 'bg-isocta', 'bg-isoright', 'bg-accright', 'bg-edge' ];
	return $colors[ absint( crc32( (string) $seed ) ) % count( $colors ) ];
}

/**
 * Breadcrumb trail for the current view.
 */
function iso_blog_get_breadcrumbs() {
	$items = [
		[
			'label' => __( 'Home', 'iso-blog' ),
			'url'   => home_url( '/' ),
		],
	];

	if ( is_singular( 'post' ) ) {
		$category = iso_blog_get_primary_category( get_queried_object_id() );
		if ( $category ) {
			$items[] = [
				'label' => $category->name,
				'url'   => get_category_link( $category ),
			];
		}
	} elseif ( is_page() ) {
		$page_id   = get_queried_object_id();
		$ancestors = array_reverse( get_post_ancestors( $page_id ) );
		foreach ( $ancestors as $ancestor_id ) {
			$items[] = [
				'label' => get_the_title( $ancestor_id ),
				'url'   => get_permalink( $ancestor_id ),
			];
		}
		$items[] = [
			'label' => get_the_title( $page_id ),
			'url'   => '',
		];
	} elseif ( is_category() ) {
		$term    = get_queried_object();
		$items[] = [
			'label' => __( 'Categories', 'iso-blog' ),
			'url'   => '',
		];
		foreach ( array_reverse( get_ancestors( $term->term_id, 'category', 'taxonomy' ) ) as $ancestor_id ) {
			$ancestor = get_term( $ancestor_id, 'category' );
			if ( $ancestor instanceof WP_Term ) {
				$items[] = [
					'label' => $ancestor->name,
					'url'   => get_term_link( $ancestor ),
				];
			}
		}
		$items[] = [
			'label' => $term->name,
			'url'   => '',
		];
	} elseif ( is_tag() ) {
		$items[] = [
			'label' => __( 'Tags', 'iso-blog' ),
			'url'   => '',
		];
		$items[] = [
			'label' => single_tag_title( '', false ),
			'url'   => '',
		];
	} elseif ( is_date() ) {
		$year  = (int) get_query_var( 'year' );
		$month = (int) get_query_var( 'monthnum' );
		$day   = (int) get_query_var( 'day' );
		if ( is_year() ) {
			$items[] = [
				'label' => (string) $year,
				'url'   => '',
			];
		} else {
			$items[]    = [
				'label' => (string) $year,
				'url'   => get_year_link( $year ),
			];
			$month_name = $GLOBALS['wp_locale']->get_month( $month );
			$items[]    = [
				'label' => $month_name,
				'url'   => is_day() ? get_month_link( $year, $month ) : '',
			];
			if ( is_day() ) {
				$items[] = [
					'label' => (string) $day,
					'url'   => '',
				];
			}
		}
	} elseif ( is_author() ) {
		$items[] = [
			'label' => get_the_author_meta( 'display_name', get_queried_object_id() ),
			'url'   => '',
		];
	} elseif ( is_search() ) {
		$items[] = [
			'label' => __( 'Search', 'iso-blog' ),
			'url'   => '',
		];
	} elseif ( is_archive() ) {
		$items[] = [
			'label' => wp_strip_all_tags( get_the_archive_title() ),
			'url'   => '',
		];
	}

	return $items;
}

/**
 * ID of the first published page that uses the Contact template.
 */
function iso_blog_get_contact_page_id() {
	return (int) iso_blog_cache_remember(
		'contact_page',
		[],
		static function () {
			$pages = get_posts(
				[
					'post_type'        => 'page',
					'post_status'      => 'publish',
					'posts_per_page'   => 1,
					'fields'           => 'ids',
					'meta_key'         => '_wp_page_template',
					'meta_value'       => 'template-pages/template-contact.php',
					'no_found_rows'    => true,
					'suppress_filters' => false,
				]
			);
			return empty( $pages ) ? 0 : (int) $pages[0];
		},
		DAY_IN_SECONDS
	);
}

/**
 * URL of the contact page.
 */
function iso_blog_get_contact_page_url() {
	$page_id = iso_blog_get_contact_page_id();
	return $page_id ? (string) get_permalink( $page_id ) : '';
}

/**
 * Related posts: shared tags first, then the same primary category.
 */
function iso_blog_get_related_post_ids( $post_id, $count = 2 ) {
	$count = max( 1, (int) $count );
	return iso_blog_cache_object_remember(
		'post',
		$post_id,
		'related_' . $count,
		static function ( $post_id ) use ( $count ) {
			$ids  = [];
			$base = [
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'fields'              => 'ids',
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
				'orderby'             => 'date',
				'order'               => 'DESC',
			];

			$tag_ids = wp_get_post_tags( $post_id, [ 'fields' => 'ids' ] );
			if ( ! empty( $tag_ids ) ) {
				$query = new WP_Query(
					array_merge(
						$base,
						[
							'tag__in'        => $tag_ids,
							'post__not_in'   => [ $post_id ],
							'posts_per_page' => $count,
						]
					)
				);
				$ids   = array_map( 'intval', $query->posts );
			}

			if ( count( $ids ) < $count ) {
				$category = iso_blog_get_primary_category( $post_id );
				if ( $category ) {
					$query = new WP_Query(
						array_merge(
							$base,
							[
								'cat'            => $category->term_id,
								'post__not_in'   => array_merge( [ $post_id ], $ids ),
								'posts_per_page' => $count - count( $ids ),
							]
						)
					);
					$ids   = array_merge( $ids, array_map( 'intval', $query->posts ) );
				}
			}
			return $ids;
		},
		12 * HOUR_IN_SECONDS
	);
}

/**
 * Compute the most-viewed posts over a window (uncached; runs in WP-Cron).
 */
function iso_blog_compute_trending_post_ids( $count, $days ) {
	$count = max( 1, (int) $count );
	$days  = min( 30, max( 1, (int) $days ) );
	$ids   = iso_blog_views_top_posts( $count, $days );

	foreach ( [ [ 'after' => '-90 days' ], [] ] as $date_query ) {
		if ( count( $ids ) >= $count ) {
			break;
		}
		$args = [
			'post_type'        => 'post',
			'post_status'      => 'publish',
			'posts_per_page'   => $count - count( $ids ),
			'post__not_in'     => $ids,
			'orderby'          => 'comment_count',
			'order'            => 'DESC',
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => false,
		];
		if ( $date_query ) {
			$args['date_query'] = [ $date_query ];
		}
		$ids = array_merge( $ids, array_map( 'intval', get_posts( $args ) ) );
	}
	return $ids;
}

/**
 * Window/count combinations the Trending widgets need: every saved widget
 * instance plus the default sidebar's (5 posts, 30 days).
 */
function iso_blog_trending_combos() {
	$combos    = [ '5|30' => [ 5, 30 ] ];
	$instances = get_option( 'widget_iso_blog_trending', [] );
	foreach ( (array) $instances as $instance ) {
		if ( ! is_array( $instance ) ) {
			continue;
		}
		$count = isset( $instance['number'] ) ? min( 20, max( 1, absint( $instance['number'] ) ) ) : 5;
		$days  = isset( $instance['days'] ) ? min( 30, max( 1, absint( $instance['days'] ) ) ) : 30;

		$combos[ $count . '|' . $days ] = [ $count, $days ];
	}
	return $combos;
}

/**
 * Hourly WP-Cron job: compute Trending for every widget configuration and
 * store it in one small autoloaded option. Page views only read that option,
 * so publishing never makes visitors rebuild the view query.
 */
function iso_blog_refresh_trending() {
	$result = [];
	foreach ( iso_blog_trending_combos() as $key => $combo ) {
		$result[ $key ] = iso_blog_compute_trending_post_ids( $combo[0], $combo[1] );
	}
	update_option( 'iso_blog_trending', $result, true );
}

/**
 * Schedule the hourly Trending refresh once.
 */
function iso_blog_schedule_trending_refresh() {
	$crons = _get_cron_array();
	foreach ( (array) $crons as $events ) {
		if ( ! empty( $events['iso_blog_refresh_trending'] ) ) {
			foreach ( $events['iso_blog_refresh_trending'] as $event ) {
				if ( ! empty( $event['schedule'] ) ) {
					return;
				}
			}
		}
	}
	wp_schedule_event( time() + MINUTE_IN_SECONDS, 'hourly', 'iso_blog_refresh_trending' );
}

/**
 * Most-viewed posts for a widget: read from the option the hourly job writes.
 */
function iso_blog_get_trending_post_ids( $count = 5, $days = 30 ) {
	$count  = min( 20, max( 1, (int) $count ) );
	$days   = min( 30, max( 1, (int) $days ) );
	$stored = get_option( 'iso_blog_trending', [] );
	$key    = $count . '|' . $days;
	if ( is_array( $stored ) && isset( $stored[ $key ] ) ) {
		return array_map( 'intval', (array) $stored[ $key ] );
	}
	if ( ! wp_next_scheduled( 'iso_blog_refresh_trending' ) || wp_next_scheduled( 'iso_blog_refresh_trending' ) > time() + 5 * MINUTE_IN_SECONDS ) {
		wp_schedule_single_event( time(), 'iso_blog_refresh_trending' );
	}
	return iso_blog_compute_trending_post_ids( $count, $days );
}

/**
 * Days with posts in a month, plus the grid offset for the calendar.
 */
function iso_blog_get_month_calendar( $year, $month ) {
	return iso_blog_cache_remember(
		'calendar',
		[ $year, $month ],
		static function ( $args ) {
			global $wpdb;
			list( $year, $month ) = $args;

			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT DAYOFMONTH(post_date) AS d, COUNT(ID) AS c
					FROM {$wpdb->posts}
					WHERE post_type = 'post' AND post_status = 'publish'
					AND post_date >= %s AND post_date < %s
					GROUP BY DAYOFMONTH(post_date)",
					sprintf( '%04d-%02d-01 00:00:00', $year, $month ),
					gmdate( 'Y-m-d H:i:s', gmmktime( 0, 0, 0, $month + 1, 1, $year ) )
				)
			);
			$counts = [];
			foreach ( $rows as $row ) {
				$counts[ (int) $row->d ] = (int) $row->c;
			}

			$first_weekday = (int) gmdate( 'w', gmmktime( 0, 0, 0, $month, 1, $year ) );
			$week_start    = (int) get_option( 'start_of_week', 1 );

			return [
				'offset' => ( $first_weekday - $week_start + 7 ) % 7,
				'days'   => (int) gmdate( 't', gmmktime( 0, 0, 0, $month, 1, $year ) ),
				'counts' => $counts,
			];
		},
		DAY_IN_SECONDS,
		'dates'
	);
}

/**
 * Nearest earlier or later month that has published posts.
 */
function iso_blog_get_adjacent_archive_month( $year, $month, $direction ) {
	return iso_blog_cache_remember(
		'adjacent_month',
		[ $year, $month, $direction ],
		static function ( $args ) {
			global $wpdb;
			list( $year, $month, $direction ) = $args;
			$first                            = sprintf( '%04d-%02d-01 00:00:00', $year, $month );

			if ( 'prev' === $direction ) {
				$date = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT post_date FROM {$wpdb->posts}
						WHERE post_type = 'post' AND post_status = 'publish' AND post_date < %s
						ORDER BY post_date DESC LIMIT 1",
						$first
					)
				);
			} else {
				$next_first = gmdate( 'Y-m-d H:i:s', gmmktime( 0, 0, 0, $month + 1, 1, $year ) );
				$date       = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT post_date FROM {$wpdb->posts}
						WHERE post_type = 'post' AND post_status = 'publish' AND post_date >= %s
						ORDER BY post_date ASC LIMIT 1",
						$next_first
					)
				);
			}
			if ( ! $date ) {
				return null;
			}
			$time = strtotime( $date );
			return [
				'year'  => (int) gmdate( 'Y', $time ),
				'month' => (int) gmdate( 'n', $time ),
			];
		},
		DAY_IN_SECONDS,
		'dates'
	);
}

/**
 * Category hero statistics: post count, distinct authors, latest post date.
 */
function iso_blog_get_category_stats( $term_id ) {
	return iso_blog_cache_object_remember(
		'term',
		$term_id,
		'category_stats',
		static function ( $term_id ) {
			global $wpdb;
			$row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT COUNT(DISTINCT p.ID) AS posts, COUNT(DISTINCT p.post_author) AS authors, MAX(p.post_date) AS latest
					FROM {$wpdb->posts} p
					INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
					INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
					WHERE tt.term_id = %d AND tt.taxonomy = 'category'
					AND p.post_type = 'post' AND p.post_status = 'publish'",
					$term_id
				)
			);
			return [
				'posts'   => $row ? (int) $row->posts : 0,
				'authors' => $row ? (int) $row->authors : 0,
				'latest'  => $row && $row->latest ? (string) $row->latest : '',
			];
		},
		DAY_IN_SECONDS
	);
}

/**
 * Tags that most often appear together with a tag.
 */
function iso_blog_get_related_tag_ids( $tag_id, $limit = 4 ) {
	$limit = max( 1, (int) $limit );
	return iso_blog_cache_object_remember(
		'term',
		$tag_id,
		'related_tags_' . $limit,
		static function ( $tag_id ) use ( $limit ) {
			$post_ids = get_posts(
				[
					'post_type'        => 'post',
					'post_status'      => 'publish',
					'tag_id'           => $tag_id,
					'posts_per_page'   => 200,
					'fields'           => 'ids',
					'no_found_rows'    => true,
					'suppress_filters' => false,
				]
			);
			if ( empty( $post_ids ) ) {
				return [];
			}
			$terms  = wp_get_object_terms( $post_ids, 'post_tag', [ 'fields' => 'all_with_object_id' ] );
			$counts = [];
			foreach ( $terms as $term ) {
				if ( (int) $term->term_id === (int) $tag_id ) {
					continue;
				}
				$counts[ (int) $term->term_id ] = ( $counts[ (int) $term->term_id ] ?? 0 ) + 1;
			}
			arsort( $counts );
			return array_slice( array_keys( $counts ), 0, $limit );
		},
		DAY_IN_SECONDS
	);
}

/**
 * Monthly archive list with post counts, newest first.
 */
function iso_blog_get_archive_months( $limit = 6 ) {
	return iso_blog_cache_remember(
		'archive_months',
		[ $limit ],
		static function ( $args ) {
			global $wpdb;
			$rows   = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT YEAR(post_date) AS y, MONTH(post_date) AS m, COUNT(ID) AS c
					FROM {$wpdb->posts}
					WHERE post_type = 'post' AND post_status = 'publish'
					GROUP BY YEAR(post_date), MONTH(post_date)
					ORDER BY post_date DESC
					LIMIT %d",
					(int) $args[0]
				)
			);
			$months = [];
			foreach ( $rows as $row ) {
				$months[] = [
					'year'  => (int) $row->y,
					'month' => (int) $row->m,
					'count' => (int) $row->c,
				];
			}
			return $months;
		},
		DAY_IN_SECONDS,
		'dates'
	);
}

/**
 * IDs of the two most-used tags (highlighted in the tag cloud).
 */
function iso_blog_get_hot_tag_ids() {
	return iso_blog_cache_remember(
		'hot_tags',
		[],
		static function () {
			$ids = get_terms(
				[
					'taxonomy'   => 'post_tag',
					'orderby'    => 'count',
					'order'      => 'DESC',
					'number'     => 2,
					'fields'     => 'ids',
					'hide_empty' => true,
				]
			);
			return is_wp_error( $ids ) ? [] : array_map( 'intval', $ids );
		},
		DAY_IN_SECONDS
	);
}

/**
 * Post title with search terms wrapped in <mark> (search results only).
 */
function iso_blog_get_highlighted_title( $post_id ) {
	$title = esc_html( get_the_title( $post_id ) );
	if ( ! is_search() ) {
		return $title;
	}
	$terms = array_filter( array_map( 'trim', explode( ' ', (string) get_search_query( false ) ) ) );
	foreach ( $terms as $term ) {
		if ( mb_strlen( $term ) < 2 ) {
			continue;
		}
		$pattern = '/(' . preg_quote( esc_html( $term ), '/' ) . ')/iu';
		$title   = (string) preg_replace( $pattern, '<mark class="bg-highlight text-inherit px-[.15em] rounded-[2px]">$1</mark>', $title );
	}
	return $title;
}

/**
 * Icon, label and colour for a download file type.
 */
function iso_blog_get_file_badge( $filename ) {
	$path      = (string) wp_parse_url( $filename, PHP_URL_PATH );
	$extension = strtolower( pathinfo( '' === $path ? $filename : $path, PATHINFO_EXTENSION ) );
	$map       = [
		'zip'  => [ 'file-zipper', 'bg-isoleft' ],
		'gz'   => [ 'file-zipper', 'bg-isoleft' ],
		'rar'  => [ 'file-zipper', 'bg-isoleft' ],
		'7z'   => [ 'file-zipper', 'bg-isoleft' ],
		'pdf'  => [ 'file-pdf', 'bg-accleft' ],
		'svg'  => [ 'file-image', 'bg-isoright' ],
		'png'  => [ 'file-image', 'bg-isoright' ],
		'jpg'  => [ 'file-image', 'bg-isoright' ],
		'jpeg' => [ 'file-image', 'bg-isoright' ],
		'gif'  => [ 'file-image', 'bg-isoright' ],
		'webp' => [ 'file-image', 'bg-isoright' ],
		'mp3'  => [ 'file-audio', 'bg-accright' ],
		'wav'  => [ 'file-audio', 'bg-accright' ],
		'mp4'  => [ 'file-video', 'bg-accright' ],
		'webm' => [ 'file-video', 'bg-accright' ],
		'css'  => [ 'file-code', 'bg-edge' ],
		'js'   => [ 'file-code', 'bg-edge' ],
		'json' => [ 'file-code', 'bg-edge' ],
		'html' => [ 'file-code', 'bg-edge' ],
	];
	$entry     = $map[ $extension ] ?? [ 'file', 'bg-isoright' ];
	return [
		'icon'  => $entry[0],
		'label' => '' === $extension ? __( 'FILE', 'iso-blog' ) : strtoupper( $extension ),
		'color' => $entry[1],
	];
}

/**
 * Classes that style classic-editor HTML inside the post or page body card.
 */
function iso_blog_content_classes( $context = 'single' ) {
	$shared = implode(
		' ',
		[
			'[&>*:first-child]:mt-0',
			'[&_kbd]:py-[.05em] [&_kbd]:px-[.4em] [&_kbd]:border [&_kbd]:border-b-[3px] [&_kbd]:border-isoright [&_kbd]:font-mono [&_kbd]:text-[length:max(12px,.8em)] [&_kbd]:rounded-[5px] [&_kbd]:bg-white [&_kbd]:whitespace-nowrap',
			'[&_mark]:py-0 [&_mark]:px-[.15em] [&_mark]:bg-highlight [&_mark]:text-inherit [&_mark]:rounded-[2px]',
			'[&>p_code]:py-[.08em] [&>p_code]:px-[.35em] [&>p_code]:border [&>p_code]:border-indigo-200 [&>p_code]:font-mono [&>p_code]:text-[.86em] [&>p_code]:bg-paper [&>p_code]:rounded-[4px]',
			'[&>ul_code]:py-[.08em] [&>ul_code]:px-[.35em] [&>ul_code]:border [&>ul_code]:border-indigo-200 [&>ul_code]:font-mono [&>ul_code]:text-[.86em] [&>ul_code]:bg-paper [&>ul_code]:rounded-[4px]',
			'[&>ol_code]:py-[.08em] [&>ol_code]:px-[.35em] [&>ol_code]:border [&>ol_code]:border-indigo-200 [&>ol_code]:font-mono [&>ol_code]:text-[.86em] [&>ol_code]:bg-paper [&>ol_code]:rounded-[4px]',
			'[&>p_a]:text-isoright [&>p_a]:font-semibold [&>p_a]:underline [&>p_a]:underline-offset-[3px] [&>ul_a]:text-isoright [&>ul_a]:font-semibold [&>ul_a]:underline [&>ol_a]:text-isoright [&>ol_a]:font-semibold [&>ol_a]:underline',
			'[&_img]:max-w-full [&_img]:h-auto [&_iframe]:max-w-full [&>figure]:mt-6 [&>figure]:mx-0',
			'[&>hr]:mt-10 [&>hr]:border-t-2 [&>hr]:border-dashed [&>hr]:border-indigo-200',
			'[&>table]:mt-6 [&>table]:w-full [&>table]:text-[.9375rem]',
		]
	);

	if ( 'page' === $context ) {
		return $shared . ' ' . implode(
			' ',
			[
				'[&>p]:mt-4 [&>p]:max-w-[65ch] [&>p]:leading-[1.7] [&>p:first-child]:text-[1.125rem] [&>p:first-child]:text-slate-900',
				'[&>h2]:mt-8 [&>h2]:font-bold [&>h2]:text-[1.375rem] [&>h2]:tracking-[-.01em] [&>h2]:text-slate-900',
				'[&>h3]:mt-6 [&>h3]:font-bold [&>h3]:text-[1.125rem] [&>h3]:text-slate-900',
				'[&>ul]:p-0 [&>ul]:mt-4 [&>ul]:list-none [&>ul>li]:pl-6 [&>ul>li]:mt-2 [&>ul>li]:max-w-[65ch] [&>ul>li]:leading-[1.7] [&>ul>li]:relative',
				"[&>ul>li]:before:content-[''] [&>ul>li]:before:absolute [&>ul>li]:before:left-0 [&>ul>li]:before:top-[.55em] [&>ul>li]:before:w-[10px] [&>ul>li]:before:h-[10px] [&>ul>li]:before:bg-isotop [&>ul>li]:before:border-2 [&>ul>li]:before:border-isoright [&>ul>li]:before:rounded-[2px] [&>ul>li]:before:[transform:rotate(45deg)]",
				'[&>ol]:mt-4 [&>ol]:pl-6 [&>ol]:list-decimal [&>ol>li]:mt-2 [&>ol>li]:max-w-[65ch] [&>ol>li]:leading-[1.7]',
				'[&>blockquote]:py-4 [&>blockquote]:px-5 [&>blockquote]:mt-4 [&>blockquote]:border-l-4 [&>blockquote]:border-l-isoleft [&>blockquote]:bg-paper [&>blockquote]:rounded-[0_8px_8px_0] [&>blockquote]:font-semibold [&>blockquote]:text-slate-900',
				'[&>pre]:py-4 [&>pre]:px-5 [&>pre]:mt-4 [&>pre]:bg-isoright [&>pre]:text-white [&>pre]:font-mono [&>pre]:text-[14px] [&>pre]:rounded-[10px] [&>pre]:shadow-iso-deep [&>pre]:overflow-x-auto',
			]
		);
	}

	return $shared . ' ' . implode(
		' ',
		[
			'[&>p]:mt-6 [&>p]:leading-[1.75] [&>p]:max-w-[68ch]',
			'[&>h2]:mt-12 [&>h2]:font-sans [&>h2]:font-extrabold [&>h2]:text-[1.625rem] [&>h2]:leading-[1.2] [&>h2]:tracking-[-.01em] [&>h2]:scroll-mt-28',
			'[&>h3]:mt-8 [&>h3]:font-bold [&>h3]:text-[1.25rem] [&>h3]:leading-[1.3] [&>h3]:scroll-mt-28',
			'[&>ul]:mt-6 [&>ul]:pl-6 [&>ul]:list-disc [&>ul>li]:mt-2 [&>ul>li]:leading-[1.75] [&>ul>li]:max-w-[68ch] [&>ul>li]:marker:text-isoleft',
			'[&>ol:not([data-shortcode])]:mt-6 [&>ol:not([data-shortcode])]:pl-6 [&>ol:not([data-shortcode])]:list-decimal [&>ol:not([data-shortcode])>li]:mt-2 [&>ol:not([data-shortcode])>li]:leading-[1.75]',
			'[&>blockquote:not([data-shortcode])]:py-4 [&>blockquote:not([data-shortcode])]:px-5 [&>blockquote:not([data-shortcode])]:mt-6 [&>blockquote:not([data-shortcode])]:border-l-4 [&>blockquote:not([data-shortcode])]:border-l-isoleft [&>blockquote:not([data-shortcode])]:bg-paper [&>blockquote:not([data-shortcode])]:rounded-[0_8px_8px_0] [&>blockquote:not([data-shortcode])]:font-semibold',
			'[&>pre]:mt-6 [&>pre]:py-4 [&>pre]:px-5 [&>pre]:bg-codebg [&>pre]:text-mist [&>pre]:font-mono [&>pre]:text-[.875rem] [&>pre]:leading-[1.7] [&>pre]:rounded-[12px] [&>pre]:border-2 [&>pre]:border-isoright [&>pre]:overflow-x-auto',
		]
	);
}

/**
 * Number of published posts by an author (cached; used by the author box).
 */
function iso_blog_get_author_post_count( $user_id ) {
	return (int) iso_blog_cache_object_remember(
		'user',
		$user_id,
		'author_posts',
		static function ( $user_id ) {
			return (int) count_user_posts( $user_id, 'post', true );
		},
		DAY_IN_SECONDS
	);
}

/**
 * Most-used terms of a taxonomy (widgets), cached.
 */
function iso_blog_get_top_terms( $taxonomy, $number, $hide_empty = true ) {
	$ids = iso_blog_cache_remember(
		'top_terms',
		[ $taxonomy, (int) $number, (bool) $hide_empty ],
		static function ( $args ) {
			$ids = get_terms(
				[
					'taxonomy'   => $args[0],
					'orderby'    => 'count',
					'order'      => 'DESC',
					'number'     => $args[1],
					'hide_empty' => $args[2],
					'fields'     => 'ids',
				]
			);
			return is_wp_error( $ids ) ? [] : array_map( 'intval', $ids );
		},
		HOUR_IN_SECONDS
	);
	if ( empty( $ids ) ) {
		return [];
	}
	$terms = get_terms(
		[
			'taxonomy'   => $taxonomy,
			'include'    => $ids,
			'orderby'    => 'include',
			'hide_empty' => false,
		]
	);
	return is_wp_error( $terms ) ? [] : $terms;
}
