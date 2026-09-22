<?php
/**
 * ISO Blog functions and definitions.
 */

define( 'ISO_BLOG_VERSION', wp_get_theme( get_template() )->get( 'Version' ) );

if ( ! isset( $content_width ) ) {
	$content_width = 890;
}

require get_template_directory() . '/inc/cache.php';
require get_template_directory() . '/inc/icons.php';
require get_template_directory() . '/inc/template-functions.php';
require get_template_directory() . '/inc/views.php';
require get_template_directory() . '/inc/template-tags.php';
require get_template_directory() . '/inc/setup.php';
require get_template_directory() . '/inc/classic-editor.php';
require get_template_directory() . '/inc/enqueue.php';
require get_template_directory() . '/inc/class-iso-blog-walker-nav.php';
require get_template_directory() . '/inc/class-iso-blog-walker-comment.php';
require get_template_directory() . '/inc/comments.php';
require get_template_directory() . '/inc/widgets.php';
require get_template_directory() . '/inc/term-meta.php';
require get_template_directory() . '/inc/metaboxes.php';
require get_template_directory() . '/inc/toc.php';
require get_template_directory() . '/inc/code-highlighter.php';
require get_template_directory() . '/inc/shortcodes.php';
require get_template_directory() . '/inc/video.php';
require get_template_directory() . '/inc/gallery.php';
require get_template_directory() . '/inc/rest.php';
require get_template_directory() . '/inc/schema.php';

add_action( 'after_setup_theme', 'iso_blog_setup' );
add_action( 'widgets_init', 'iso_blog_widgets_init' );
add_action( 'after_switch_theme', 'iso_blog_park_inherited_widgets', 20 );
add_action( 'wp_enqueue_scripts', 'iso_blog_scripts', 20 );
add_action( 'admin_enqueue_scripts', 'iso_blog_admin_scripts' );
add_filter( 'wp_preload_resources', 'iso_blog_preload_fonts' );
add_filter( 'use_block_editor_for_post', 'iso_blog_disable_block_editor', 10, 2 );
add_filter( 'use_widgets_block_editor', 'iso_blog_disable_widgets_block_editor' );
add_action( 'init', 'iso_blog_remove_global_styles' );
add_filter( 'excerpt_length', 'iso_blog_excerpt_length', 999 );
add_filter( 'excerpt_more', 'iso_blog_excerpt_more' );
add_filter( 'body_class', 'iso_blog_body_classes' );

add_action( 'save_post', 'iso_blog_cache_flush_post' );
add_action( 'before_delete_post', 'iso_blog_cache_flush_post' );
add_action( 'before_delete_post', 'iso_blog_delete_post_gallery_zips' );
add_action( 'before_delete_post', 'iso_blog_delete_post_views' );
add_action( 'transition_post_status', 'iso_blog_cache_flush_status', 10, 3 );
add_action( 'post_updated', 'iso_blog_cache_flush_dates', 10, 3 );
add_action( 'created_term', 'iso_blog_cache_flush_term', 10, 3 );
add_action( 'edited_term', 'iso_blog_cache_flush_term', 10, 3 );
add_action( 'delete_term', 'iso_blog_cache_flush_term', 10, 3 );
add_action( 'save_post', 'iso_blog_refresh_reading_time', 20 );
add_action( 'save_post', 'iso_blog_warm_gallery_zips', 30 );

add_action( 'after_switch_theme', 'iso_blog_cache_install' );
add_action( 'after_switch_theme', 'iso_blog_views_install' );
add_action( 'init', 'iso_blog_views_maybe_install' );
add_action( 'after_switch_theme', 'iso_blog_schedule_reading_time_backfill' );
add_action( 'after_switch_theme', 'iso_blog_schedule_view_pruning' );
add_action( 'admin_init', 'iso_blog_schedule_view_pruning' );
add_action( 'after_switch_theme', 'iso_blog_schedule_trending_refresh' );
add_action( 'admin_init', 'iso_blog_schedule_trending_refresh' );
add_action( 'update_option_widget_iso_blog_trending', 'iso_blog_refresh_trending' );
add_action( 'switch_theme', 'iso_blog_unschedule_events' );
add_action( 'iso_blog_build_gallery_zips', 'iso_blog_build_gallery_zips' );
add_action( 'iso_blog_backfill_reading_time', 'iso_blog_backfill_reading_time', 10, 1 );
add_action( 'iso_blog_prune_view_logs', 'iso_blog_prune_view_logs' );
add_action( 'iso_blog_refresh_trending', 'iso_blog_refresh_trending' );

add_action( 'add_meta_boxes', 'iso_blog_add_meta_boxes' );
add_action( 'save_post', 'iso_blog_save_post_meta', 5 );
add_action( 'category_add_form_fields', 'iso_blog_category_icon_add_field' );
add_action( 'category_edit_form_fields', 'iso_blog_category_icon_edit_field' );
add_action( 'created_category', 'iso_blog_save_category_icon' );
add_action( 'edited_category', 'iso_blog_save_category_icon' );

add_action( 'init', 'iso_blog_register_shortcodes' );
add_filter( 'the_content', 'iso_blog_run_early_shortcodes', 8 );
add_filter( 'no_texturize_shortcodes', 'iso_blog_no_texturize_shortcodes' );
add_filter( 'the_content', 'iso_blog_add_toc', 12 );
add_filter( 'wp_video_shortcode_override', 'iso_blog_video_shortcode_override', 10, 4 );
add_filter( 'embed_oembed_html', 'iso_blog_responsive_embed', 10, 2 );
add_filter( 'post_gallery', 'iso_blog_post_gallery', 10, 3 );
add_action( 'wp_footer', 'iso_blog_print_lightbox' );
add_action( 'wp_footer', 'iso_blog_print_scroll_top' );

add_filter( 'comment_form_default_fields', 'iso_blog_comment_form_fields' );
add_filter( 'comment_form_defaults', 'iso_blog_comment_form_defaults' );
add_filter( 'comment_form_fields', 'iso_blog_comment_fields_order' );

add_action( 'rest_api_init', 'iso_blog_register_rest_routes' );
add_action( 'wp_ajax_iso_blog_nonce', 'iso_blog_ajax_refresh_nonce' );
add_action( 'wp_ajax_nopriv_iso_blog_nonce', 'iso_blog_ajax_refresh_nonce' );
add_action( 'admin_post_nopriv_iso_blog_contact', 'iso_blog_handle_contact_post' );
add_action( 'admin_post_iso_blog_contact', 'iso_blog_handle_contact_post' );
add_action( 'wp_head', 'iso_blog_output_schema', 20 );
