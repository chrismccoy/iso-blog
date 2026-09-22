<?php
/**
 * Post listing
 */

$args = wp_parse_args( $args, [ 'label' => __( 'Posts', 'iso-blog' ) ] );
?>
<section class="space-y-6 min-w-0 order-first lg:order-none" aria-label="<?php echo esc_attr( $args['label'] ); ?>">
	<?php
	if ( have_posts() ) {
		$iso_blog_index = 0;
		while ( have_posts() ) {
			the_post();
			iso_blog_card( $iso_blog_index );
			++$iso_blog_index;
		}
		get_template_part( 'template-parts/pagination' );
	} else {
		get_template_part( 'template-parts/content', 'none' );
	}
	?>
</section>
