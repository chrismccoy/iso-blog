<?php
/**
 * Category hero
 */

$iso_blog_term  = get_queried_object();
$iso_blog_stats = iso_blog_get_category_stats( $iso_blog_term->term_id );
$iso_blog_desc  = term_description( $iso_blog_term );
?>
<section class="max-w-7xl mx-auto px-6 pt-8" aria-labelledby="page-title">
	<div class="overflow-hidden border-2 border-isoright bg-white rounded-[12px] shadow-iso-card">
		<div class="bg-gradient-to-br from-isocta to-accleft p-6 md:p-10 relative overflow-hidden min-h-[16rem]">
			<?php iso_blog_breadcrumbs( 'dark' ); ?>
			<div class="flex items-center gap-4 mt-5 relative z-10">
				<span class="w-16 h-16 bg-white rounded-xl border-2 border-isoright flex items-center justify-center text-2xl text-isoleft shrink-0 shadow-iso-btn" aria-hidden="true">
					<?php iso_blog_icon( iso_blog_get_term_icon( $iso_blog_term->term_id ) ); ?>
				</span>
				<div>
					<p class="font-mono text-xs uppercase text-white font-bold"><?php esc_html_e( 'Category', 'iso-blog' ); ?></p>
					<h1 id="page-title" class="font-bold tracking-tight text-4xl md:text-5xl text-white"><?php single_cat_title(); ?></h1>
				</div>
			</div>
			<?php if ( $iso_blog_desc ) : ?>
				<div class="text-white mt-4 max-w-md relative z-10 [&_p]:m-0"><?php echo wp_kses_post( $iso_blog_desc ); ?></div>
			<?php endif; ?>
			<div class="flex flex-wrap gap-2 mt-5 font-mono text-xs uppercase relative z-10">
				<span class="bg-white px-2 py-1 rounded">
					<?php iso_blog_icon( 'file-lines', 'text-isoleft mr-1' ); ?>
					<?php
					printf(
						esc_html( _n( '%s post', '%s posts', $iso_blog_stats['posts'], 'iso-blog' ) ),
						esc_html( number_format_i18n( $iso_blog_stats['posts'] ) )
					);
					?>
				</span>
				<span class="bg-white px-2 py-1 rounded">
					<?php iso_blog_icon( 'user', 'text-isoleft mr-1' ); ?>
					<?php
					printf(
						esc_html( _n( '%s author', '%s authors', $iso_blog_stats['authors'], 'iso-blog' ) ),
						esc_html( number_format_i18n( $iso_blog_stats['authors'] ) )
					);
					?>
				</span>
				<?php if ( '' !== $iso_blog_stats['latest'] ) : ?>
					<span class="bg-isoright text-white px-2 py-1 rounded">
						<?php iso_blog_icon( 'clock', 'mr-1' ); ?>
						<?php
						printf(
							esc_html__( 'Updated %s', 'iso-blog' ),
							esc_html( mysql2date( _x( 'M j', 'short card date format', 'iso-blog' ), $iso_blog_stats['latest'] ) )
						);
						?>
					</span>
				<?php endif; ?>
			</div>
			<div class="absolute right-16 bottom-10 hidden sm:block" aria-hidden="true">
				<div class="flex items-end gap-2 [transform:rotateX(60deg)_rotateZ(-45deg)] [transform-style:preserve-3d]">
					<div class="w-12 h-12 bg-white"></div>
					<div class="w-12 h-20 bg-acctop"></div>
					<div class="w-12 h-28 bg-isotop"></div>
					<div class="w-12 h-36 bg-isoright"></div>
				</div>
			</div>
		</div>
	</div>
</section>
