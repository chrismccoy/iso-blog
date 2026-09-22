<?php
/**
 * Static page
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<main id="primary" class="relative z-10">
		<?php get_template_part( 'template-parts/hero/page' ); ?>
		<div class="max-w-7xl mx-auto px-6 py-8">
			<div class="space-y-6 min-w-0 w-full max-w-4xl mx-auto">
				<?php
				get_template_part( 'template-parts/content', 'page' );
				if ( comments_open() || get_comments_number() ) {
					comments_template();
				}
				?>
			</div>
		</div>
	</main>
	<?php
endwhile;

get_footer();
