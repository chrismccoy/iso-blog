<?php
/**
 * Tagged row of tag chips
 */

$iso_blog_tags = get_the_tags();
if ( empty( $iso_blog_tags ) || is_wp_error( $iso_blog_tags ) ) {
	return;
}
?>
<div class="flex flex-wrap gap-2 items-center">
	<span class="mr-[.35rem] font-mono uppercase tracking-[.04em] text-[12px] font-bold text-isoright"><?php esc_html_e( 'Tagged', 'iso-blog' ); ?></span>
	<?php foreach ( $iso_blog_tags as $iso_blog_tag ) : ?>
		<a class="tap py-[.3rem] px-[.7rem] border-2 border-indigo-200 inline-flex items-center gap-[.35rem] rounded-[6px] bg-white text-[.9375rem] hover:border-isoright hover:text-isoright" href="<?php echo esc_url( get_tag_link( $iso_blog_tag ) ); ?>">
			<?php iso_blog_icon( 'tag', 'text-isoleft text-[.8em]' ); ?><?php echo esc_html( $iso_blog_tag->name ); ?>
		</a>
	<?php endforeach; ?>
</div>
