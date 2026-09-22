<?php
/**
 * Author box
 */

$iso_blog_author_id = (int) get_the_author_meta( 'ID' );
$iso_blog_bio       = get_the_author_meta( 'description', $iso_blog_author_id );
if ( '' === trim( (string) $iso_blog_bio ) ) {
	return;
}
$iso_blog_name  = get_the_author_meta( 'display_name', $iso_blog_author_id );
$iso_blog_count = iso_blog_get_author_post_count( $iso_blog_author_id );
$iso_blog_url   = get_author_posts_url( $iso_blog_author_id );
?>
<section aria-label="<?php esc_attr_e( 'About the author', 'iso-blog' ); ?>" class="p-6 border-2 border-isoright flex flex-col gap-5 bg-white rounded-[12px] shadow-iso-card min-[561px]:flex-row">
	<?php iso_blog_initial_avatar( $iso_blog_name, $iso_blog_author_id, 'border-2 border-isoright w-[64px] h-[64px] rounded-[14px] text-white text-[1.75rem] font-extrabold flex items-center justify-center shadow-page-num shrink-0' ); ?>
	<div>
		<p class="font-mono uppercase tracking-[.04em] text-[12px] font-bold text-slate-600 leading-[1.6]"><?php esc_html_e( 'Written by', 'iso-blog' ); ?></p>
		<h2 class="mx-0 mt-[.1rem] mb-[.35rem] font-sans font-extrabold text-[1.25rem]"><a class="tap hover:text-isoright py-[.35rem]" href="<?php echo esc_url( $iso_blog_url ); ?>"><?php echo esc_html( $iso_blog_name ); ?></a></h2>
		<p class="text-slate-600 leading-[1.6]"><?php echo wp_kses_post( $iso_blog_bio ); ?></p>
		<p class="text-slate-600 leading-[1.6]">
			<a class="tap py-[.35rem] text-isoright font-semibold underline underline-offset-[3px]" href="<?php echo esc_url( $iso_blog_url ); ?>">
				<?php
				printf(
					esc_html( _n( 'All %1$s post by %2$s', 'All %1$s posts by %2$s', $iso_blog_count, 'iso-blog' ) ),
					esc_html( number_format_i18n( $iso_blog_count ) ),
					esc_html( $iso_blog_name )
				);
				?>
			</a>
		</p>
	</div>
</section>
