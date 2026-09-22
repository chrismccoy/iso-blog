<?php
/**
 * Search hero
 */

$iso_blog_found = (int) $GLOBALS['wp_query']->found_posts;
?>
<section class="max-w-7xl mx-auto px-6 pt-8" aria-labelledby="page-title">
	<div class="overflow-hidden border-2 border-isoright bg-white rounded-[12px] shadow-iso-card">
		<div class="bg-isoright p-6 md:p-10">
			<p class="font-mono text-xs uppercase text-white/80 font-bold"><?php iso_blog_icon( 'magnifying-glass', 'mr-2' ); ?><?php esc_html_e( 'Search results', 'iso-blog' ); ?></p>
			<h1 id="page-title" class="font-bold tracking-tight text-3xl md:text-4xl text-white mt-2">
				<?php
				printf(
					esc_html( _n( '%1$s result for “%2$s”', '%1$s results for “%2$s”', $iso_blog_found, 'iso-blog' ) ),
					esc_html( number_format_i18n( $iso_blog_found ) ),
					esc_html( get_search_query( false ) )
				);
				?>
			</h1>
			<?php get_search_form( [ 'variant' => 'hero' ] ); ?>
		</div>
	</div>
</section>
