<?php
/**
 * Compact card
 */

$args = wp_parse_args( $args, [ 'index' => 0 ] );

$iso_blog_palette  = iso_blog_get_compact_palette( (int) $args['index'] );
$iso_blog_category = iso_blog_get_primary_category();
$iso_blog_tags     = get_the_tags();
$iso_blog_link     = 'tap hover:text-isoright hover:underline underline-offset-2 py-[.3rem] inline-block lg:py-[.1rem]';
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'p-5 flex gap-4 border-2 border-isoright bg-white rounded-[12px] shadow-iso-card' ); ?>>
	<div class="w-20 h-20 rounded-xl <?php echo esc_attr( $iso_blog_palette[0] ); ?> flex items-center justify-center shrink-0 border-2 border-isoright" aria-hidden="true">
		<div class="w-8 h-8 <?php echo esc_attr( $iso_blog_palette[1] ); ?> [transform:rotateX(60deg)_rotateZ(-45deg)] [transform-style:preserve-3d]"></div>
	</div>
	<div class="min-w-0 flex-1">
		<div class="flex gap-2 font-mono text-xs uppercase">
			<span class="text-slate-500">
				<?php iso_blog_icon( 'calendar', 'mr-1' ); ?><a class="<?php echo esc_attr( $iso_blog_link ); ?>" href="<?php echo esc_url( get_day_link( (int) get_the_date( 'Y' ), (int) get_the_date( 'm' ), (int) get_the_date( 'd' ) ) ); ?>"><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( _x( 'M j', 'short card date format', 'iso-blog' ) ) ); ?></time></a>
			</span>
		</div>
		<?php iso_blog_card_title( 'font-bold tracking-tight text-lg leading-snug mt-1 py-[.2rem]' ); ?>
		<div class="flex flex-wrap gap-3 mt-2 text-[13px] text-slate-600">
			<span>
				<?php
				iso_blog_icon( 'user', 'mr-1 text-isoleft' );
				printf(
					'<a class="%1$s" href="%2$s">%3$s</a>',
					esc_attr( $iso_blog_link ),
					esc_url( get_author_posts_url( (int) get_the_author_meta( 'ID' ) ) ),
					esc_html( sprintf( __( 'By %s', 'iso-blog' ), get_the_author() ) )
				);
				?>
			</span>
			<?php if ( $iso_blog_category ) : ?>
				<span><?php iso_blog_icon( 'folder', 'mr-1 text-isoleft' ); ?><a class="<?php echo esc_attr( $iso_blog_link ); ?>" href="<?php echo esc_url( get_category_link( $iso_blog_category ) ); ?>"><?php echo esc_html( $iso_blog_category->name ); ?></a></span>
			<?php endif; ?>
			<?php if ( ! empty( $iso_blog_tags ) && ! is_wp_error( $iso_blog_tags ) ) : ?>
				<span><?php iso_blog_icon( 'tag', 'mr-1 text-accleft' ); ?><a class="<?php echo esc_attr( $iso_blog_link ); ?>" href="<?php echo esc_url( get_tag_link( $iso_blog_tags[0] ) ); ?>">#<?php echo esc_html( $iso_blog_tags[0]->name ); ?></a></span>
			<?php endif; ?>
			<?php if ( comments_open() || get_comments_number() ) : ?>
				<span><?php iso_blog_comments_count_link(); ?></span>
			<?php endif; ?>
		</div>
	</div>
</article>
