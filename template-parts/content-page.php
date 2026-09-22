<?php
/**
 * Static page body card
 */

?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'p-6 md:p-10 border-2 border-isoright bg-white rounded-[12px] shadow-iso-card text-slate-700 ' . iso_blog_content_classes( 'page' ) ); ?>>
	<?php
	the_content();
	wp_link_pages(
		[
			'before' => '<nav class="mt-8 flex flex-wrap items-center gap-2 font-mono text-xs uppercase text-slate-500" aria-label="' . esc_attr__( 'Page sections', 'iso-blog' ) . '">',
			'after'  => '</nav>',
		]
	);
	?>
</article>
