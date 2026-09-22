<?php
/**
 * Date, author and other archives
 */

get_header();
?>
<main id="primary" class="relative z-10">
	<?php get_template_part( 'template-parts/hero/archive' ); ?>
	<div class="max-w-7xl mx-auto px-6 py-8 grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_310px] gap-8 items-start">
		<?php get_template_part( 'template-parts/post-list', null, [ 'label' => wp_strip_all_tags( get_the_archive_title() ) ] ); ?>
		<?php get_sidebar(); ?>
	</div>
</main>
<?php
get_footer();
