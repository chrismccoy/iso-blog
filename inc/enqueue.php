<?php
/**
 * Front end and admin asset loading.
 */

/**
 * Get a cache-busting version for a theme file.
 */
function iso_blog_asset_version( $relative_path ) {
	$path = get_template_directory() . '/' . ltrim( $relative_path, '/' );
	return file_exists( $path ) ? (string) filemtime( $path ) : ISO_BLOG_VERSION;
}

/**
 * Register a theme script that loads deferred in the footer.
 */
function iso_blog_register_script( $handle, $deps = [] ) {
	wp_register_script(
		'iso-blog-' . $handle,
		get_template_directory_uri() . '/assets/js/' . $handle . '.js',
		$deps,
		iso_blog_asset_version( 'assets/js/' . $handle . '.js' ),
		[
			'in_footer' => true,
			'strategy'  => 'defer',
		]
	);
}

/**
 * Enqueue front-end styles and scripts.
 */
function iso_blog_scripts() {
	wp_enqueue_style(
		'iso-blog-style',
		get_template_directory_uri() . '/assets/css/theme.css',
		[],
		iso_blog_asset_version( 'assets/css/theme.css' )
	);

	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'wp-block-library-theme' );
	wp_dequeue_style( 'global-styles' );
	wp_dequeue_style( 'classic-theme-styles' );

	iso_blog_register_script( 'navigation' );
	iso_blog_register_script( 'toc' );
	iso_blog_register_script( 'share' );
	iso_blog_register_script( 'views' );
	iso_blog_register_script( 'ajax-comments' );
	iso_blog_register_script( 'contact' );
	iso_blog_register_script( 'video' );
	iso_blog_register_script( 'lightbox' );
	iso_blog_register_script( 'code' );
	iso_blog_register_script( 'scroll-top' );

	wp_enqueue_script( 'iso-blog-navigation' );

	wp_localize_script(
		'iso-blog-code',
		'isoBlogCode',
		[
			'copied' => __( 'Copied', 'iso-blog' ),
			'failed' => __( 'Copy failed', 'iso-blog' ),
		]
	);

	if ( is_singular( 'post' ) ) {
		wp_enqueue_script( 'iso-blog-toc' );
		wp_enqueue_script( 'iso-blog-share' );
		wp_localize_script(
			'iso-blog-share',
			'isoBlogShare',
			[
				'copied' => __( 'Link copied', 'iso-blog' ),
				'failed' => __( 'Could not copy the link', 'iso-blog' ),
			]
		);

		wp_enqueue_script( 'iso-blog-views' );
		wp_localize_script(
			'iso-blog-views',
			'isoBlogViews',
			[
				'endpoint' => esc_url_raw( rest_url( 'iso-blog/v1/view' ) ),
				'postId'   => get_queried_object_id(),
			]
		);
	}

	if ( is_singular() && comments_open() ) {
		if ( get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}
		wp_enqueue_script( 'iso-blog-ajax-comments' );
		wp_localize_script(
			'iso-blog-ajax-comments',
			'isoBlogComments',
			[
				'endpoint'  => esc_url_raw( rest_url( 'iso-blog/v1/comments' ) ),
				'nonce'     => wp_create_nonce( 'wp_rest' ),
				'refresh'   => esc_url_raw( admin_url( 'admin-ajax.php?action=iso_blog_nonce' ) ),
				'sending'   => __( 'Posting your comment…', 'iso-blog' ),
				'posted'    => __( 'Your comment was posted.', 'iso-blog' ),
				'held'      => __( 'Your comment was received and is awaiting moderation.', 'iso-blog' ),
				'error'     => __( 'Your comment could not be posted. Please try again.', 'iso-blog' ),
			]
		);
	}

	if ( is_page_template( 'template-pages/template-contact.php' ) ) {
		wp_enqueue_script( 'iso-blog-contact' );
		wp_localize_script(
			'iso-blog-contact',
			'isoBlogContact',
			[
				'endpoint' => esc_url_raw( rest_url( 'iso-blog/v1/contact' ) ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'refresh'  => esc_url_raw( admin_url( 'admin-ajax.php?action=iso_blog_nonce' ) ),
				'sending'  => __( 'Sending your message…', 'iso-blog' ),
				'sent'     => __( 'Thanks! Your message was sent. We will reply by email.', 'iso-blog' ),
				'error'    => __( 'Your message could not be sent. Please try again.', 'iso-blog' ),
			]
		);
	}
}

/**
 * Enqueue the admin stylesheet for the theme's metaboxes and term fields.
 */
function iso_blog_admin_scripts( $hook_suffix ) {
	$screens = [ 'post.php', 'post-new.php', 'term.php', 'edit-tags.php' ];
	if ( ! in_array( $hook_suffix, $screens, true ) ) {
		return;
	}
	wp_enqueue_style(
		'iso-blog-admin',
		get_template_directory_uri() . '/assets/css/admin.css',
		[],
		iso_blog_asset_version( 'assets/css/admin.css' )
	);
}

/**
 * Preload the two most-used font files to avoid a flash of fallback text.
 */
function iso_blog_preload_fonts( $resources ) {
	$fonts = [
		'assets/fonts/ibm-plex-sans-latin-400-normal.woff2',
		'assets/fonts/ibm-plex-sans-latin-700-normal.woff2',
	];
	foreach ( $fonts as $font ) {
		$resources[] = [
			'href'        => get_template_directory_uri() . '/' . $font,
			'as'          => 'font',
			'type'        => 'font/woff2',
			'crossorigin' => 'anonymous',
		];
	}
	return $resources;
}
