<?php
/**
 * Empty state for listings and searches with no results.
 */

?>
<div class="p-6 border-2 border-isoright bg-white rounded-[12px] shadow-iso-card">
	<h2 class="font-bold tracking-tight text-xl"><?php esc_html_e( 'Nothing found', 'iso-blog' ); ?></h2>
	<p class="text-sm text-slate-600 mt-1">
		<?php
		if ( is_search() ) {
			esc_html_e( 'No posts match your search. Try different words, or browse the categories in the sidebar.', 'iso-blog' );
		} else {
			esc_html_e( 'There are no posts here yet. Try a search instead.', 'iso-blog' );
		}
		?>
	</p>
	<div class="mt-4">
		<?php get_search_form(); ?>
	</div>
</div>
