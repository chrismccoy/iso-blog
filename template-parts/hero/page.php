<?php
/**
 * Page hero
 */

?>
<section class="max-w-7xl mx-auto px-6 pt-8" aria-labelledby="page-title">
	<div class="overflow-hidden border-2 border-isoright bg-white rounded-[12px] shadow-iso-card">
		<div class="flex h-3" aria-hidden="true">
			<span class="flex-1 bg-isotop"></span>
			<span class="flex-1 bg-isoleft"></span>
			<span class="flex-1 bg-isoright"></span>
		</div>
		<div class="p-6 md:p-10 bg-white grid md:grid-cols-[1fr_auto] gap-8 items-center">
			<div>
				<?php iso_blog_breadcrumbs( 'light' ); ?>
				<h1 id="page-title" class="font-bold tracking-tight text-4xl md:text-5xl mt-4"><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?>
					<p class="text-slate-600 mt-3 max-w-lg text-lg"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>
				<?php endif; ?>
				<p class="mt-4 font-mono text-[12px] uppercase text-slate-500">
					<?php iso_blog_icon( 'calendar', 'mr-1' ); ?>
					<?php
					printf(
						esc_html__( 'Updated %s', 'iso-blog' ),
						'<time datetime="' . esc_attr( get_the_modified_date( 'c' ) ) . '">' . esc_html( get_the_modified_date( _x( 'M j, Y', 'card date format', 'iso-blog' ) ) ) . '</time>'
					);
					?>
				</p>
			</div>
			<div class="hidden md:block pr-12 pb-4" aria-hidden="true">
				<div class="grid grid-cols-2 gap-3 [transform:rotateX(60deg)_rotateZ(-45deg)] [transform-style:preserve-3d]">
					<div class="w-16 h-16 bg-isotop"></div>
					<div class="w-16 h-16 bg-acctop"></div>
					<div class="w-16 h-16 bg-isoright"></div>
					<div class="w-16 h-16 bg-white border-2 border-isoright"></div>
				</div>
			</div>
		</div>
	</div>
</section>
