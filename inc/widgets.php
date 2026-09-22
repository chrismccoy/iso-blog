<?php
/**
 * Sidebar registration and the theme's five custom widgets.
 */

require get_template_directory() . '/inc/widgets/class-iso-blog-widget-base.php';
require get_template_directory() . '/inc/widgets/class-iso-blog-widget-recent-posts.php';
require get_template_directory() . '/inc/widgets/class-iso-blog-widget-trending.php';
require get_template_directory() . '/inc/widgets/class-iso-blog-widget-categories.php';
require get_template_directory() . '/inc/widgets/class-iso-blog-widget-archives.php';
require get_template_directory() . '/inc/widgets/class-iso-blog-widget-tag-cloud.php';

/**
 * Wrapper markup for widgets in the sidebar
 */
function iso_blog_sidebar_args() {
	return [
		'before_widget' => '<section id="%1$s" class="widget %2$s p-5 border-2 border-isoright bg-white rounded-[12px] shadow-iso-card">',
		'after_widget'  => '</section>',
		'before_title'  => '<h2 class="widget-title pb-[8px] mb-[12px] border-b-2 border-dashed border-b-indigo-200 font-mono text-[12px] uppercase text-isoright font-bold">',
		'after_title'   => '</h2>',
	];
}

/**
 * Register the sidebar and the custom widgets.
 */
function iso_blog_widgets_init() {
	register_sidebar(
		array_merge(
			[
				'name'        => esc_html__( 'Sidebar', 'iso-blog' ),
				'id'          => 'sidebar-1',
				'description' => esc_html__( 'Right column on the blog, archives, search, 404 and single posts. Until widgets are added here, the theme shows Recent posts, Trending, Categories, Archives and Tag cloud.', 'iso-blog' ),
			],
			iso_blog_sidebar_args()
		)
	);

	register_widget( 'Iso_Blog_Widget_Recent_Posts' );
	register_widget( 'Iso_Blog_Widget_Trending' );
	register_widget( 'Iso_Blog_Widget_Categories' );
	register_widget( 'Iso_Blog_Widget_Archives' );
	register_widget( 'Iso_Blog_Widget_Tag_Cloud' );
}

/**
 * On first activation, add widgets carried over from the previous theme.
 */
function iso_blog_park_inherited_widgets() {
	if ( get_theme_mod( 'iso_blog_widgets_parked' ) ) {
		return;
	}
	set_theme_mod( 'iso_blog_widgets_parked', 1 );

	$sidebars = wp_get_sidebars_widgets();
	if ( empty( $sidebars['sidebar-1'] ) ) {
		return;
	}
	$inactive                        = isset( $sidebars['wp_inactive_widgets'] ) ? (array) $sidebars['wp_inactive_widgets'] : [];
	$sidebars['wp_inactive_widgets'] = array_merge( $inactive, (array) $sidebars['sidebar-1'] );
	$sidebars['sidebar-1']           = [];
	wp_set_sidebars_widgets( $sidebars );

	$stash = get_theme_mod( 'sidebars_widgets' );
	if ( is_array( $stash ) && isset( $stash['data'] ) && is_array( $stash['data'] ) ) {
		unset( $sidebars['array_version'] );
		$stash['data'] = $sidebars;
		set_theme_mod( 'sidebars_widgets', $stash );
	}
}

/**
 * Print the theme's default widget set (used until the Sidebar area has widgets).
 */
function iso_blog_default_sidebar() {
	$context = '';
	if ( is_singular( 'post' ) ) {
		$context = 'single';
	} elseif ( is_home() ) {
		$context = 'home';
	} elseif ( is_search() ) {
		$context = 'search';
	} elseif ( is_404() ) {
		$context = '404';
	}
	if ( '' === $context ) {
		iso_blog_render_default_sidebar();
		return;
	}
	$html = iso_blog_cache_remember(
		'sidebar',
		[ $context, iso_blog_cache_generation( 'dates' ), md5( maybe_serialize( get_option( 'iso_blog_trending' ) ) ) ],
		static function () {
			ob_start();
			iso_blog_render_default_sidebar();
			return (string) ob_get_clean();
		},
		HOUR_IN_SECONDS
	);
	echo $html;
}

/**
 * Render the default widget set (Trending first on single posts)
 */
function iso_blog_render_default_sidebar() {
	$args    = iso_blog_sidebar_args();
	$widgets = [
		'Iso_Blog_Widget_Recent_Posts',
		'Iso_Blog_Widget_Trending',
		'Iso_Blog_Widget_Categories',
		'Iso_Blog_Widget_Archives',
		'Iso_Blog_Widget_Tag_Cloud',
	];
	if ( is_singular( 'post' ) ) {
		$widgets = [
			'Iso_Blog_Widget_Trending',
			'Iso_Blog_Widget_Recent_Posts',
			'Iso_Blog_Widget_Categories',
			'Iso_Blog_Widget_Archives',
			'Iso_Blog_Widget_Tag_Cloud',
		];
	}
	foreach ( $widgets as $widget ) {
		the_widget(
			$widget,
			[],
			[
				'before_widget' => sprintf( $args['before_widget'], '', 'widget' ),
				'after_widget'  => $args['after_widget'],
				'before_title'  => $args['before_title'],
				'after_title'   => $args['after_title'],
			]
		);
	}
}
