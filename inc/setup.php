<?php
/**
 * Theme setup: supports, menus, image sizes and excerpt settings.
 */

/**
 * Register theme supports, navigation menus and image sizes.
 */
function iso_blog_setup() {
	load_theme_textdomain( 'iso-blog', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support(
		'custom-logo',
		[
			'height'      => 64,
			'width'       => 64,
			'flex-height' => true,
			'flex-width'  => true,
		]
	);
	add_theme_support(
		'html5',
		[
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
			'navigation-widgets',
		]
	);

	register_nav_menus(
		[
			'primary' => esc_html__( 'Primary Menu', 'iso-blog' ),
			'footer'  => esc_html__( 'Footer Menu', 'iso-blog' ),
		]
	);

	// Square gallery thumbnails (gallery shell grid) and a social/JSON-LD image.
	add_image_size( 'iso-blog-gallery', 400, 400, true );
	add_image_size( 'iso-blog-social', 1200, 630, true );

	// The page hero shows the page excerpt as its intro line.
	add_post_type_support( 'page', 'excerpt' );
}

/**
 * Shorter excerpts for the banner cards.
 */
function iso_blog_excerpt_length( $length ) {
	if ( is_admin() ) {
		return $length;
	}
	return 22;
}

/**
 * Replace the default "[...]" excerpt suffix.
 */
function iso_blog_excerpt_more( $more ) {
	if ( is_admin() ) {
		return $more;
	}
	return '&hellip;';
}

/**
 * Add a class to <body> when the page has the two-column layout.
 */
function iso_blog_body_classes( $classes ) {
	if ( iso_blog_has_sidebar() ) {
		$classes[] = 'has-sidebar';
	}
	return $classes;
}
