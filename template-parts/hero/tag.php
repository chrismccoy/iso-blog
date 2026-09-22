<?php
/**
 * Tag hero
 */

$iso_blog_term    = get_queried_object();
$iso_blog_related = iso_blog_get_related_tag_ids( $iso_blog_term->term_id, 4 );
$iso_blog_related = empty( $iso_blog_related ) ? [] : get_terms(
	[
		'taxonomy'   => 'post_tag',
		'include'    => $iso_blog_related,
		'orderby'    => 'include',
		'hide_empty' => false,
	]
);
$iso_blog_related = is_wp_error( $iso_blog_related ) ? [] : $iso_blog_related;
$iso_blog_desc    = wp_strip_all_tags( (string) tag_description( $iso_blog_term ) );
?>
<section class="max-w-7xl mx-auto px-6 pt-8" aria-labelledby="page-title">
	<div class="p-6 md:p-10 text-center border-2 border-dashed border-isoright bg-white rounded-[12px] shadow-iso-card bg-iso-grid bg-[length:32px_32px]">
		<?php iso_blog_breadcrumbs( 'light' ); ?>
		<h1 id="page-title" class="mt-6">
			<span class="sr-only">
				<?php
				printf(
					esc_html__( 'Posts tagged %s', 'iso-blog' ),
					esc_html( $iso_blog_term->name )
				);
				?>
			</span>
			<span aria-hidden="true" class="inline-flex items-center gap-4 bg-accleft text-white font-mono text-4xl md:text-6xl font-bold px-6 md:px-8 py-3 md:py-4 rounded-2xl border-2 border-isoright shadow-iso-tag">
				<span class="w-4 h-4 md:w-5 md:h-5 rounded-full bg-white border-2 border-isoright"></span>#<?php echo esc_html( $iso_blog_term->name ); ?>
			</span>
		</h1>
		<p class="text-slate-600 mt-8">
			<?php
			printf(
				wp_kses( _n( '%1$s post tagged <strong>%2$s</strong>.', '%1$s posts tagged <strong>%2$s</strong>.', (int) $iso_blog_term->count, 'iso-blog' ), [ 'strong' => [] ] ),
				esc_html( number_format_i18n( (int) $iso_blog_term->count ) ),
				esc_html( $iso_blog_term->name )
			);
			if ( '' !== $iso_blog_desc ) {
				echo ' ' . esc_html( $iso_blog_desc );
			}
			?>
		</p>
		<?php if ( ! empty( $iso_blog_related ) ) : ?>
			<div class="flex flex-wrap justify-center items-center gap-2 mt-4 font-mono text-xs uppercase">
				<span class="text-slate-500 mr-1"><?php esc_html_e( 'Related', 'iso-blog' ); ?></span>
				<?php
				foreach ( $iso_blog_related as $iso_blog_tag ) :
					?>
					<a class="tap px-2 py-1 inline-flex items-center gap-[.35rem] bg-white rounded border border-isotop hover:border-isoright" href="<?php echo esc_url( get_tag_link( $iso_blog_tag ) ); ?>"><?php iso_blog_icon( 'tag', 'text-isoleft text-[.8em]' ); ?><?php echo esc_html( $iso_blog_tag->name ); ?></a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
