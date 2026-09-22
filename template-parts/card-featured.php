<?php
/**
 * Featured card
 */

$iso_blog_category = iso_blog_get_primary_category();
$iso_blog_tags     = get_the_tags();
$iso_blog_link     = 'tap hover:text-isoright hover:underline underline-offset-2 py-[.35rem] inline-block lg:py-[.1rem]';
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'overflow-hidden border-2 border-isoright bg-white rounded-[12px] shadow-iso-card' ); ?>>
	<div class="bg-gradient-to-br from-isofeat to-accleft p-6 relative overflow-hidden">
		<a class="tap bg-white font-mono text-xs uppercase px-3 py-1 rounded-full font-bold inline-block relative z-10" href="<?php echo esc_url( $iso_blog_category ? get_category_link( $iso_blog_category ) : get_permalink() ); ?>">
			<?php iso_blog_icon( 'star', 'text-accleft mr-1' ); ?><?php esc_html_e( 'Featured', 'iso-blog' ); ?>
		</a>
		<?php iso_blog_card_title( 'font-bold tracking-tight text-2xl text-white mt-3 max-w-md relative z-10' ); ?>
		<div class="flex flex-wrap gap-2 mt-3 font-mono text-xs uppercase relative z-10">
			<?php if ( $iso_blog_category ) : ?>
				<span class="bg-isoright text-white px-2 py-1 rounded">
					<?php iso_blog_icon( 'folder', 'mr-1' ); ?><a class="tap hover:underline underline-offset-2 py-[.3rem] inline-block lg:py-[.1rem]" href="<?php echo esc_url( get_category_link( $iso_blog_category ) ); ?>"><?php echo esc_html( $iso_blog_category->name ); ?></a>
				</span>
			<?php endif; ?>
			<?php if ( ! empty( $iso_blog_tags ) && ! is_wp_error( $iso_blog_tags ) ) : ?>
				<span class="bg-white/90 px-2 py-1 rounded">
					<?php iso_blog_icon( 'tag', 'mr-1' ); ?><a class="tap hover:text-isoright hover:underline underline-offset-2 py-[.3rem] inline-block lg:py-[.1rem]" href="<?php echo esc_url( get_tag_link( $iso_blog_tags[0] ) ); ?>"><?php echo esc_html( $iso_blog_tags[0]->name ); ?></a>
				</span>
			<?php endif; ?>
		</div>
		<div class="absolute right-8 -bottom-8" aria-hidden="true">
			<div class="flex gap-2 [transform:rotateX(60deg)_rotateZ(-45deg)] [transform-style:preserve-3d]">
				<div class="w-16 h-16 bg-white"></div>
				<div class="w-16 h-16 bg-acctop"></div>
			</div>
		</div>
	</div>
	<div class="p-5">
		<div class="flex items-center gap-3">
			<div class="w-9 h-9 rounded-full bg-paper border-2 border-isoright flex items-center justify-center" aria-hidden="true">
				<?php iso_blog_icon( 'user', 'text-isoleft' ); ?>
			</div>
			<div class="text-sm">
				<p class="font-bold leading-none">
					<a class="<?php echo esc_attr( $iso_blog_link ); ?>" href="<?php echo esc_url( get_author_posts_url( (int) get_the_author_meta( 'ID' ) ) ); ?>"><?php echo esc_html( get_the_author() ); ?></a>
				</p>
				<p class="font-mono text-xs uppercase text-slate-500 mt-1">
					<?php iso_blog_icon( 'calendar', 'mr-1' ); ?><a class="<?php echo esc_attr( $iso_blog_link ); ?>" href="<?php echo esc_url( get_day_link( (int) get_the_date( 'Y' ), (int) get_the_date( 'm' ), (int) get_the_date( 'd' ) ) ); ?>"><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( _x( 'M j, Y', 'card date format', 'iso-blog' ) ) ); ?></time></a>
					<span class="mx-1" aria-hidden="true">•</span>
					<span class="whitespace-nowrap"><?php iso_blog_icon( 'clock', 'mr-1' ); ?><?php iso_blog_reading_time( get_the_ID(), 'short' ); ?></span>
				</p>
			</div>
			<a class="ml-auto px-4 text-sm py-[.35rem] bg-isocta text-white rounded-[8px] shadow-iso-btn font-semibold inline-block whitespace-nowrap motion-safe:hover:[transform:translate(2px,-2px)] hover:shadow-iso-btn-hover" href="<?php the_permalink(); ?>">
				<?php esc_html_e( 'Read', 'iso-blog' ); ?><span class="sr-only"> <?php the_title(); ?></span><?php iso_blog_icon( 'arrow-right', 'ml-1' ); ?>
			</a>
		</div>
	</div>
</article>
