<?php
/**
 * Search results
 */

get_header();
?>
<main id="primary" class="relative z-10">
	<?php get_template_part( 'template-parts/hero/search' ); ?>
	<div class="max-w-7xl mx-auto px-6 py-8 grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_310px] gap-8 items-start">
		<?php get_template_part( 'template-parts/post-list', null, [ 'label' => __( 'Search results', 'iso-blog' ) ] ); ?>
		<?php get_sidebar(); ?>
	</div>
</main>
<?php
get_footer();
