<?php
/**
 * Classic editor only: turn off the block editor for posts, pages and widgets.
 */

/**
 * Disable the block editor for every post type.
 */
function iso_blog_disable_block_editor( $use_block_editor, $post ) {
	unset( $use_block_editor, $post );
	return false;
}

/**
 * Disable the block-based widgets screen so the classic widget UI is used.
 */
function iso_blog_disable_widgets_block_editor() {
	return false;
}

/**
 * Stop core printing global styles (theme.json presets) and block support CSS.
 */
function iso_blog_remove_global_styles() {
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
	remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
	remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_classic_theme_styles' );
}
