<?php
/**
 * Banner card
 */

$args = wp_parse_args(
	$args,
	[
		'index'   => 0,
		'variant' => 'blue',
	]
);

$iso_blog_is_violet = 'violet' === $args['variant'];
$iso_blog_category  = iso_blog_get_primary_category();
$iso_blog_scene     = iso_blog_get_banner_scene( (int) $args['index'] );
$iso_blog_link      = 'tap hover:text-isoright hover:underline underline-offset-2 py-[.3rem] inline-block lg:py-[.1rem]';
$iso_blog_author    = get_author_posts_url( (int) get_the_author_meta( 'ID' ) );
$iso_blog_day_link  = get_day_link( (int) get_the_date( 'Y' ), (int) get_the_date( 'm' ), (int) get_the_date( 'd' ) );
$iso_blog_gradient  = $iso_blog_is_violet ? 'from-acctop to-accleft' : 'from-isotop to-isoleft';
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'overflow-hidden border-2 border-isoright bg-white rounded-[12px] shadow-iso-card' ); ?>>
	<div class="h-28 bg-gradient-to-r <?php echo esc_attr( $iso_blog_gradient ); ?> relative flex items-center justify-center overflow-hidden">
		<div class="<?php echo esc_attr( $iso_blog_scene['wrap'] ); ?> [transform:rotateX(60deg)_rotateZ(-45deg)] [transform-style:preserve-3d]" aria-hidden="true">
			<?php foreach ( $iso_blog_scene['blocks'] as $iso_blog_block ) : ?>
				<div class="<?php echo esc_attr( $iso_blog_block ); ?>"></div>
			<?php endforeach; ?>
		</div>
		<?php if ( $iso_blog_category ) : ?>
			<span class="absolute top-3 left-3 bg-white font-mono text-xs uppercase px-2 py-1 rounded font-bold">
				<?php iso_blog_icon( 'folder', ( $iso_blog_is_violet ? 'text-accleft' : 'text-isoleft' ) . ' mr-1' ); ?><a class="<?php echo esc_attr( $iso_blog_link ); ?>" href="<?php echo esc_url( get_category_link( $iso_blog_category ) ); ?>"><?php echo esc_html( $iso_blog_category->name ); ?></a>
			</span>
		<?php endif; ?>
		<?php if ( ! $iso_blog_is_violet ) : ?>
			<span class="absolute top-3 right-3 bg-isoright text-white font-mono text-xs px-2 py-1 rounded">
				<?php iso_blog_icon( 'clock', 'mr-1' ); ?><?php iso_blog_reading_time( get_the_ID(), 'short' ); ?>
			</span>
		<?php endif; ?>
	</div>
	<div class="p-5">
		<?php iso_blog_card_title( 'font-bold tracking-tight text-xl py-[.2rem]' ); ?>

		<?php if ( ! $iso_blog_is_violet ) : ?>
			<?php
			$iso_blog_summary = has_excerpt() ? wp_strip_all_tags( get_the_excerpt() ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content' ) ) ), 22, '&hellip;' );
			?>
			<?php if ( '' !== $iso_blog_summary ) : ?>
				<p class="text-sm text-slate-600 mt-1"><?php echo esc_html( html_entity_decode( $iso_blog_summary, ENT_QUOTES, 'UTF-8' ) ); ?></p>
			<?php endif; ?>
			<div class="grid grid-cols-2 gap-2 mt-4 text-[13px] font-medium">
				<span class="flex items-center gap-2">
					<span class="bg-paper text-isoleft w-[26px] h-[26px] inline-flex items-center justify-center rounded-[7px] text-[12px] shrink-0" aria-hidden="true"><?php iso_blog_icon( 'user' ); ?></span>
					<a class="<?php echo esc_attr( $iso_blog_link ); ?>" href="<?php echo esc_url( $iso_blog_author ); ?>"><?php echo esc_html( get_the_author() ); ?></a>
				</span>
				<span class="flex items-center gap-2">
					<span class="bg-paper text-isoleft w-[26px] h-[26px] inline-flex items-center justify-center rounded-[7px] text-[12px] shrink-0" aria-hidden="true"><?php iso_blog_icon( 'calendar' ); ?></span>
					<a class="<?php echo esc_attr( $iso_blog_link ); ?>" href="<?php echo esc_url( $iso_blog_day_link ); ?>"><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( _x( 'M j, Y', 'card date format', 'iso-blog' ) ) ); ?></time></a>
				</span>
				<?php if ( $iso_blog_category ) : ?>
					<span class="flex items-center gap-2">
						<span class="bg-paper text-accleft w-[26px] h-[26px] inline-flex items-center justify-center rounded-[7px] text-[12px] shrink-0" aria-hidden="true"><?php iso_blog_icon( 'folder' ); ?></span>
						<a class="<?php echo esc_attr( $iso_blog_link ); ?>" href="<?php echo esc_url( get_category_link( $iso_blog_category ) ); ?>"><?php echo esc_html( $iso_blog_category->name ); ?></a>
					</span>
				<?php endif; ?>
				<?php if ( has_tag() ) : ?>
					<span class="flex items-center gap-2">
						<span class="bg-paper text-accleft w-[26px] h-[26px] inline-flex items-center justify-center rounded-[7px] text-[12px] shrink-0" aria-hidden="true"><?php iso_blog_icon( 'tag' ); ?></span>
						<span><?php iso_blog_tag_links( $iso_blog_link, true, 2 ); ?></span>
					</span>
				<?php endif; ?>
			</div>
		<?php else : ?>
			<div class="flex flex-wrap items-center gap-x-4 gap-y-2 mt-3 pt-3 border-t-2 border-dashed border-slate-200 font-mono text-xs uppercase text-slate-500">
				<span><?php iso_blog_icon( 'user', 'text-isoleft mr-1' ); ?><a class="<?php echo esc_attr( $iso_blog_link ); ?>" href="<?php echo esc_url( $iso_blog_author ); ?>"><?php echo esc_html( get_the_author() ); ?></a></span>
				<span><?php iso_blog_icon( 'calendar', 'text-isoleft mr-1' ); ?><a class="<?php echo esc_attr( $iso_blog_link ); ?>" href="<?php echo esc_url( $iso_blog_day_link ); ?>"><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( _x( 'M j', 'short card date format', 'iso-blog' ) ) ); ?></time></a></span>
				<?php if ( $iso_blog_category ) : ?>
					<span><?php iso_blog_icon( 'folder', 'text-accleft mr-1' ); ?><a class="<?php echo esc_attr( $iso_blog_link ); ?>" href="<?php echo esc_url( get_category_link( $iso_blog_category ) ); ?>"><?php echo esc_html( $iso_blog_category->name ); ?></a></span>
				<?php endif; ?>
				<?php if ( has_tag() ) : ?>
					<span><?php iso_blog_icon( 'tags', 'text-accleft mr-1' ); ?><?php iso_blog_tag_links( $iso_blog_link, false, 2 ); ?></span>
				<?php endif; ?>
				<a class="tap ml-auto text-isoright font-bold py-[.35rem]" href="<?php the_permalink(); ?>">
					<?php esc_html_e( 'Read', 'iso-blog' ); ?><span class="sr-only"> <?php the_title(); ?></span> <?php iso_blog_icon( 'arrow-right' ); ?>
				</a>
			</div>
		<?php endif; ?>
	</div>
</article>
