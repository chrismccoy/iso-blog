<?php
/**
 * Single post
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<main id="primary" class="relative z-10">
		<?php get_template_part( 'template-parts/hero/single' ); ?>
		<div class="max-w-7xl mx-auto px-6 py-8 grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_310px] gap-8 items-start">
			<div class="min-w-0 space-y-8">
				<?php get_template_part( 'template-parts/content', 'single' ); ?>
				<div class="grid gap-7">
					<?php
					get_template_part( 'template-parts/post-tags' );
					get_template_part( 'template-parts/social-share' );
					get_template_part( 'template-parts/author-bio' );
					get_template_part( 'template-parts/post-nav' );
					get_template_part( 'template-parts/related-posts' );
					if ( comments_open() || get_comments_number() ) {
						comments_template();
					}
					?>
				</div>
			</div>
			<?php get_sidebar(); ?>
		</div>
	</main>
	<?php
endwhile;

get_footer();
