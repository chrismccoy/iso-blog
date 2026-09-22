<?php
/**
 * "Keep reading": two related posts
 */

$iso_blog_ids = iso_blog_get_related_post_ids( get_the_ID(), 2 );
if ( empty( $iso_blog_ids ) ) {
	return;
}
$iso_blog_related = new WP_Query(
	[
		'post_type'           => 'post',
		'post__in'            => $iso_blog_ids,
		'orderby'             => 'post__in',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	]
);
if ( ! $iso_blog_related->have_posts() ) {
	return;
}
?>
<section aria-labelledby="related-title" class="grid gap-5">
	<h2 id="related-title" class="mb-0 font-sans font-extrabold text-[1.375rem]"><?php esc_html_e( 'Keep reading', 'iso-blog' ); ?></h2>
	<?php
	$iso_blog_index = 1;
	while ( $iso_blog_related->have_posts() ) {
		$iso_blog_related->the_post();
		iso_blog_card( $iso_blog_index, true );
		++$iso_blog_index;
	}
	wp_reset_postdata();
	?>
</section>
