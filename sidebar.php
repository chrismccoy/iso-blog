<?php
/**
 * Right sidebar.
 */

?>
<aside class="space-y-6" aria-label="<?php esc_attr_e( 'Sidebar', 'iso-blog' ); ?>">
	<?php
	if ( is_active_sidebar( 'sidebar-1' ) ) {
		dynamic_sidebar( 'sidebar-1' );
	} else {
		iso_blog_default_sidebar();
	}
	?>
</aside>
