<?php
/**
 * Template tags
 */

if ( ! function_exists( 'iso_blog_breadcrumbs' ) ) :
	/**
	 * Print the breadcrumb trail.
	 */
	function iso_blog_breadcrumbs( $variant = 'light' ) {
		$items = iso_blog_get_breadcrumbs();
		if ( 'dark' === $variant ) {
			$nav_class  = 'font-mono text-xs uppercase text-white relative z-10';
			$link_class = 'tap hover:text-white hover:underline py-[.3rem] inline-block lg:py-[.1rem]';
		} else {
			$nav_class  = 'font-mono text-[12px] uppercase text-slate-500';
			$link_class = 'tap hover:text-isoright py-[.3rem] inline-block lg:py-[.1rem]';
		}
		$last = count( $items ) - 1;

		printf( '<nav aria-label="%1$s" class="%2$s">', esc_attr__( 'Breadcrumb', 'iso-blog' ), esc_attr( $nav_class ) );
		foreach ( $items as $i => $item ) {
			if ( $i > 0 ) {
				echo ' / ';
			}
			if ( '' !== $item['url'] ) {
				printf( '<a class="%1$s" href="%2$s">%3$s</a>', esc_attr( $link_class ), esc_url( $item['url'] ), esc_html( $item['label'] ) );
			} elseif ( $i === $last ) {
				printf( '<span aria-current="page">%s</span>', esc_html( $item['label'] ) );
			} else {
				echo esc_html( $item['label'] );
			}
		}
		echo '</nav>';
	}
endif;

if ( ! function_exists( 'iso_blog_card' ) ) :
	/**
	 * Print the card for the current post in the loop, using its card style.
	 */
	function iso_blog_card( $index, $force_compact = false ) {
		$style = $force_compact ? 'compact' : iso_blog_get_card_style();
		$part  = 'compact';
		$args  = [ 'index' => (int) $index ];
		if ( 'featured' === $style ) {
			$part = 'featured';
		} elseif ( 'banner-blue' === $style || 'banner-violet' === $style ) {
			$part            = 'banner';
			$args['variant'] = 'banner-violet' === $style ? 'violet' : 'blue';
		}
		get_template_part( 'template-parts/card', $part, $args );
	}
endif;

if ( ! function_exists( 'iso_blog_card_title' ) ) :
	/**
	 * Print a card title as a linked h2 (search terms highlighted on search pages).
	 */
	function iso_blog_card_title( $classes ) {
		printf(
			'<a href="%1$s"><h2 class="%2$s">%3$s</h2></a>',
			esc_url( get_permalink() ),
			esc_attr( $classes ),
			wp_kses( iso_blog_get_highlighted_title( get_the_ID() ), [ 'mark' => [ 'class' => true ] ] )
		);
	}
endif;

if ( ! function_exists( 'iso_blog_tag_links' ) ) :
	/**
	 * Print the post's tags as comma-separated links.
	 */
	function iso_blog_tag_links( $link_class, $hash = true, $limit = 0 ) {
		$tags = get_the_tags();
		if ( empty( $tags ) || is_wp_error( $tags ) ) {
			return;
		}
		if ( $limit > 0 ) {
			$tags = array_slice( $tags, 0, $limit );
		}
		$links = [];
		foreach ( $tags as $tag ) {
			$links[] = sprintf(
				'<a class="%1$s" href="%2$s">%3$s</a>',
				esc_attr( $link_class ),
				esc_url( get_tag_link( $tag ) ),
				esc_html( ( $hash ? '#' : '' ) . $tag->name )
			);
		}
		echo wp_kses_post( implode( ', ', $links ) );
	}
endif;

if ( ! function_exists( 'iso_blog_comments_count_link' ) ) :
	/**
	 * Print the comment count link used in compact cards.
	 */
	function iso_blog_comments_count_link() {
		$count = (int) get_comments_number();
		printf(
			'<a aria-label="%1$s" class="tap hover:text-isoright hover:underline underline-offset-2 py-[.3rem] inline-block lg:py-[.1rem]" href="%2$s">%3$s%4$s</a>',
			esc_attr(
				sprintf(
					_n( '%s comment', '%s comments', $count, 'iso-blog' ),
					number_format_i18n( $count )
				)
			),
			esc_url( get_comments_link() ),
			iso_blog_get_icon( 'comment', 'mr-1 text-slate-500' ),
			esc_html( number_format_i18n( $count ) )
		);
	}
endif;

if ( ! function_exists( 'iso_blog_initial_avatar' ) ) :
	/**
	 * Print a coloured initial avatar (the design uses initials, not Gravatar).
	 */
	function iso_blog_initial_avatar( $name, $seed, $classes ) {
		printf(
			'<span aria-hidden="true" class="%1$s">%2$s</span>',
			esc_attr( trim( $classes . ' ' . iso_blog_get_avatar_color( $seed ) ) ),
			esc_html( iso_blog_get_initial( $name ) )
		);
	}
endif;

if ( ! function_exists( 'iso_blog_reading_time' ) ) :
	/**
	 * Print the reading time, e.g. "8 min read".
	 */
	function iso_blog_reading_time( $post_id = 0, $format = 'long' ) {
		$minutes = iso_blog_get_reading_time( $post_id );
		if ( 'short' === $format ) {
			printf( esc_html( _n( '%d min', '%d min', $minutes, 'iso-blog' ) ), (int) $minutes );
			return;
		}
		printf( esc_html( _n( '%d min read', '%d min read', $minutes, 'iso-blog' ) ), (int) $minutes );
	}
endif;

if ( ! function_exists( 'iso_blog_pagination' ) ) :
	/**
	 * Print the pagination (Prev, numbers with an ellipsis, Next)
	 */
	function iso_blog_pagination( $args = [] ) {
		$args = wp_parse_args(
			$args,
			[
				'type'  => 'posts',
				'query' => null,
				'class' => '',
			]
		);

		if ( 'comments' === $args['type'] ) {
			$total   = (int) get_comment_pages_count();
			$current = max( 1, (int) get_query_var( 'cpage' ) );
		} else {
			$query   = $args['query'] instanceof WP_Query ? $args['query'] : $GLOBALS['wp_query'];
			$total   = (int) $query->max_num_pages;
			$current = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
		}

		if ( $total < 2 ) {
			return;
		}
		$current = min( $current, $total );

		$wanted = [ 1, $total, $current - 1, $current, $current + 1 ];
		$pages  = [];
		foreach ( $wanted as $page ) {
			if ( $page >= 1 && $page <= $total && ! in_array( $page, $pages, true ) ) {
				$pages[] = $page;
			}
		}
		sort( $pages );

		$sequence = [];
		$previous = 0;
		foreach ( $pages as $page ) {
			if ( $previous > 0 ) {
				$gap = $page - $previous;
				if ( 2 === $gap ) {
					$sequence[] = $previous + 1;
				} elseif ( $gap > 2 ) {
					$sequence[] = 0;
				}
			}
			$sequence[] = $page;
			$previous   = $page;
		}

		$link = static function ( $page ) use ( $args ) {
			return 'comments' === $args['type'] ? get_comments_pagenum_link( $page ) : get_pagenum_link( $page );
		};

		$button = 'tap px-4 py-2 text-sm bg-isocta text-white rounded-[8px] shadow-iso-btn font-semibold inline-block whitespace-nowrap motion-safe:hover:[transform:translate(2px,-2px)] hover:shadow-iso-btn-hover';
		$number = 'tap border-2 border-isoright w-[40px] h-[40px] flex items-center justify-center rounded-[8px] font-mono font-bold shadow-page-num';

		printf(
			'<nav aria-label="%1$s" class="%2$s">',
			esc_attr( 'comments' === $args['type'] ? __( 'Comment pages', 'iso-blog' ) : __( 'Pages', 'iso-blog' ) ),
			esc_attr( trim( 'flex items-center justify-center gap-3 pt-2 flex-wrap ' . $args['class'] ) )
		);

		if ( $current > 1 ) {
			printf(
				'<a class="%1$s" href="%2$s" rel="prev">%3$s%4$s</a>',
				esc_attr( $button . ' mr-2' ),
				esc_url( $link( $current - 1 ) ),
				iso_blog_get_icon( 'arrow-left', 'mr-1' ),
				esc_html__( 'Prev', 'iso-blog' )
			);
		}

		foreach ( $sequence as $page ) {
			if ( 0 === $page ) {
				echo '<span aria-hidden="true" class="font-mono font-bold">...</span>';
				continue;
			}
			if ( $page === $current ) {
				printf(
					'<a aria-current="page" class="%1$s" href="%2$s"><span class="sr-only">%3$s </span>%4$s</a>',
					esc_attr( $number . ' bg-isocta text-white' ),
					esc_url( $link( $page ) ),
					esc_html__( 'Page', 'iso-blog' ),
					esc_html( number_format_i18n( $page ) )
				);
				continue;
			}
			printf(
				'<a class="%1$s" href="%2$s"><span class="sr-only">%3$s </span>%4$s</a>',
				esc_attr( $number . ' bg-white' ),
				esc_url( $link( $page ) ),
				esc_html__( 'Page', 'iso-blog' ),
				esc_html( number_format_i18n( $page ) )
			);
		}

		if ( $current < $total ) {
			printf(
				'<a class="%1$s" href="%2$s" rel="next">%3$s %4$s</a>',
				esc_attr( $button . ' ml-2' ),
				esc_url( $link( $current + 1 ) ),
				esc_html__( 'Next', 'iso-blog' ),
				iso_blog_get_icon( 'arrow-right', 'ml-1' )
			);
		}
		echo '</nav>';
	}
endif;

if ( ! function_exists( 'iso_blog_primary_menu_fallback' ) ) :
	/**
	 * Fallback for the primary menu before one is assigned: a single Home link.
	 */
	function iso_blog_primary_menu_fallback( $args ) {
		$variant = isset( $args['iso_blog_variant'] ) ? $args['iso_blog_variant'] : 'desktop';
		$class   = Iso_Blog_Walker_Nav::link_classes( $variant );
		$current = is_front_page() || is_home() ? ' aria-current="page"' : '';
		$wrap    = 'mobile' === $variant ? 'grid gap-1' : 'hidden lg:flex items-center gap-1 ml-4';
		printf(
			'<ul class="%1$s"><li><a class="%2$s" href="%3$s"%4$s>%5$s</a></li></ul>',
			esc_attr( $wrap ),
			esc_attr( $class ),
			esc_url( home_url( '/' ) ),
			$current,
			esc_html__( 'Home', 'iso-blog' )
		);
	}
endif;

if ( ! function_exists( 'iso_blog_site_mark' ) ) :
	/**
	 * Print the logo mark: the custom logo image, or the design's colour square.
	 */
	function iso_blog_site_mark( $size_class = 'w-8 h-8' ) {
		$logo_id = (int) get_theme_mod( 'custom_logo' );
		if ( $logo_id ) {
			echo wp_get_attachment_image(
				$logo_id,
				'full',
				false,
				[
					'class'   => $size_class . ' object-contain rounded-lg',
					'alt'     => '',
					'loading' => false,
				]
			);
			return;
		}
		printf( '<span aria-hidden="true" class="%s"></span>', esc_attr( $size_class . ' bg-isotop rounded-lg border-2 border-isoright' ) );
	}
endif;

if ( ! function_exists( 'iso_blog_section_heading' ) ) :
	/**
	 * Print a mono uppercase section heading with an icon (widget-title style).
	 */
	function iso_blog_section_heading( $text, $icon, $tag = 'h2', $classes = 'font-mono text-xs uppercase text-isoright font-bold' ) {
		$tag = in_array( $tag, [ 'h2', 'h3', 'p' ], true ) ? $tag : 'h2';
		printf(
			'<%1$s class="%2$s">%3$s%4$s</%1$s>',
			tag_escape( $tag ),
			esc_attr( $classes ),
			iso_blog_get_icon( $icon, 'mr-2' ),
			esc_html( $text )
		);
	}
endif;

if ( ! function_exists( 'iso_blog_print_scroll_top' ) ) :
	/**
	 * Print the floating "back to top" cube, shown once the page is scrolled.
	 */
	function iso_blog_print_scroll_top() {
		if ( is_feed() || is_embed() ) {
			return;
		}
		wp_enqueue_script( 'iso-blog-scroll-top' );
		printf(
			'<button type="button" data-scroll-top data-show="false" aria-label="%1$s" class="%2$s"><span aria-hidden="true" class="%3$s"></span>%4$s</button>',
			esc_attr__( 'Back to top', 'iso-blog' ),
			esc_attr(
				implode(
					' ',
					[
						'tap fixed z-40 right-4 bottom-4 md:right-6 md:bottom-6 w-[52px] h-[52px] md:w-[58px] md:h-[58px]',
						'flex flex-col items-center justify-center gap-[.3rem] rounded-[12px] border-2 border-isoright bg-isocta text-white shadow-iso-btn',
						'invisible opacity-0 translate-y-3 data-[show=true]:visible data-[show=true]:opacity-100 data-[show=true]:translate-y-0',
						'motion-safe:[transition:opacity_.2s,transform_.2s,visibility_.2s,box-shadow_.15s]',
						'motion-safe:hover:[transform:translate(2px,-2px)] hover:shadow-iso-btn-hover',
					]
				)
			),
			esc_attr( 'w-[14px] h-[14px] bg-isotop border border-white/70 [transform:rotateX(60deg)_rotateZ(-45deg)]' ),
			iso_blog_get_icon( 'arrow-up', 'text-[.8em]' )
		);
	}
endif;
