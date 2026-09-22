<?php
/**
 * Blog index and fallback template
 */

get_header();
?>
<main id="primary" class="relative z-10">
	<?php if ( is_home() && ! is_paged() ) : ?>
		<h1 class="sr-only"><?php echo esc_html( is_front_page() ? get_bloginfo( 'name' ) : single_post_title( '', false ) ); ?></h1>
	<?php elseif ( is_home() ) : ?>
		<h1 class="sr-only">
			<?php
			printf(
				esc_html__( 'Latest posts, page %d', 'iso-blog' ),
				(int) get_query_var( 'paged' )
			);
			?>
		</h1>
	<?php endif; ?>
	<div class="max-w-7xl mx-auto px-6 py-8 grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_310px] gap-8 items-start">
		<?php get_template_part( 'template-parts/post-list', null, [ 'label' => __( 'Latest posts', 'iso-blog' ) ] ); ?>
		<?php get_sidebar(); ?>
	</div>
</main>
<?php
get_footer();
