<?php
/**
 * Single post body card.
 */

?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'p-6 md:p-10 border-2 border-isoright bg-white rounded-[12px] shadow-iso-card text-[1.0625rem] text-slate-900 ' . iso_blog_content_classes( 'single' ) ); ?>>
	<?php
	the_content();
	wp_link_pages(
		[
			'before'      => '<nav class="mt-8 flex flex-wrap items-center gap-2 font-mono text-xs uppercase text-slate-500" aria-label="' . esc_attr__( 'Post pages', 'iso-blog' ) . '"><span class="mr-2">' . esc_html__( 'Pages:', 'iso-blog' ) . '</span>',
			'after'       => '</nav>',
			'link_before' => '<span class="tap border-2 border-isoright w-[40px] h-[40px] flex items-center justify-center rounded-[8px] font-mono font-bold shadow-page-num bg-white">',
			'link_after'  => '</span>',
		]
	);
	?>
</article>
