<?php
/**
 * 404 template
 */

get_header();

$iso_blog_posts_id  = (int) get_option( 'page_for_posts' );
$iso_blog_posts_url = $iso_blog_posts_id ? get_permalink( $iso_blog_posts_id ) : home_url( '/' );
?>
<main id="primary" class="relative z-10">
	<?php get_template_part( 'template-parts/hero/404' ); ?>
	<div class="max-w-7xl mx-auto px-6 py-8 grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_310px] gap-8 items-start">
		<section class="space-y-6 min-w-0 order-first lg:order-none" aria-labelledby="try-these">
			<h2 id="try-these" class="font-mono text-xs uppercase text-isoright font-bold"><?php iso_blog_icon( 'fire', 'mr-2' ); ?><?php esc_html_e( 'Try one of these', 'iso-blog' ); ?></h2>
			<?php
			echo iso_blog_cache_remember(
				'404_cards',
				[],
				static function () {
					$recent = new WP_Query(
						[
							'post_type'           => 'post',
							'post_status'         => 'publish',
							'posts_per_page'      => 7,
							'ignore_sticky_posts' => true,
							'no_found_rows'       => true,
						]
					);
					ob_start();
					$index = 0;
					while ( $recent->have_posts() ) {
						$recent->the_post();
						iso_blog_card( $index, true );
						++$index;
					}
					wp_reset_postdata();
					return (string) ob_get_clean();
				},
				10 * MINUTE_IN_SECONDS
			);
			?>
			<div class="text-center pt-2">
				<a class="px-5 py-2 text-sm bg-isocta text-white rounded-[8px] shadow-iso-btn font-semibold inline-block whitespace-nowrap motion-safe:hover:[transform:translate(2px,-2px)] hover:shadow-iso-btn-hover" href="<?php echo esc_url( $iso_blog_posts_url ); ?>"><?php esc_html_e( 'See all posts', 'iso-blog' ); ?></a>
			</div>
		</section>
		<?php get_sidebar(); ?>
	</div>
</main>
<?php
get_footer();

