<?php
/**
 * Single post hero
 */

$iso_blog_category = iso_blog_get_primary_category();
$iso_blog_author   = (int) get_the_author_meta( 'ID' );
$iso_blog_link     = 'tap py-[.35rem] hover:underline hover:underline-offset-[3px]';
$iso_blog_comments = (int) get_comments_number();
?>
<section class="max-w-7xl mx-auto px-6 pt-8" aria-labelledby="page-title">
	<header class="overflow-hidden border-2 border-isoright bg-white rounded-[12px] shadow-iso-card">
		<div class="bg-gradient-to-br from-isocta to-accleft p-6 md:p-10 relative overflow-hidden">
			<?php iso_blog_breadcrumbs( 'dark' ); ?>
			<?php if ( $iso_blog_category ) : ?>
				<a class="tap relative z-10 inline-block mt-5 bg-white font-mono text-xs uppercase px-3 py-1 rounded-full font-bold hover:bg-paper" href="<?php echo esc_url( get_category_link( $iso_blog_category ) ); ?>">
					<?php if ( is_sticky() || 'featured' === iso_blog_get_card_style( get_the_ID() ) ) : ?>
						<?php iso_blog_icon( 'star', 'text-accleft mr-1' ); ?>
						<?php
						printf(
							esc_html__( 'Featured in %s', 'iso-blog' ),
							esc_html( $iso_blog_category->name )
						);
						?>
					<?php else : ?>
						<?php iso_blog_icon( iso_blog_get_term_icon( $iso_blog_category->term_id ), 'text-accleft mr-1' ); ?><?php echo esc_html( $iso_blog_category->name ); ?>
					<?php endif; ?>
				</a>
			<?php endif; ?>
			<h1 id="page-title" class="relative z-10 font-bold tracking-tight text-3xl md:text-5xl text-white mt-4 max-w-3xl leading-tight"><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?>
				<p class="relative z-10 text-white mt-4 max-w-2xl text-lg"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>
			<?php endif; ?>
			<div class="absolute right-16 -bottom-6 hidden lg:block" aria-hidden="true">
				<div class="flex items-end gap-3 [transform:rotateX(60deg)_rotateZ(-45deg)] [transform-style:preserve-3d]">
					<div class="w-20 h-20 bg-white"></div>
					<div class="w-20 h-28 bg-acctop"></div>
					<div class="w-20 h-20 bg-isoright"></div>
				</div>
			</div>
		</div>
		<div class="px-6 md:px-10 py-4 bg-white">
			<ul class="post-meta font-mono text-xs uppercase text-slate-500 flex flex-wrap items-center gap-y-2 gap-x-5">
				<li class="flex items-center">
					<?php iso_blog_initial_avatar( get_the_author(), $iso_blog_author, 'mr-[.45rem] border-2 border-isoright w-[30px] h-[30px] rounded-[8px] text-white font-extrabold inline-flex items-center justify-center text-[.8125rem]' ); ?>
					<a class="tap font-bold text-slate-900 normal-case font-sans text-sm py-[.35rem] hover:underline hover:underline-offset-[3px]" href="<?php echo esc_url( get_author_posts_url( $iso_blog_author ) ); ?>"><?php echo esc_html( get_the_author() ); ?></a>
				</li>
				<li>
					<?php iso_blog_icon( 'calendar', 'text-isoleft mr-1.5' ); ?><a class="<?php echo esc_attr( $iso_blog_link ); ?>" href="<?php echo esc_url( get_day_link( (int) get_the_date( 'Y' ), (int) get_the_date( 'm' ), (int) get_the_date( 'd' ) ) ); ?>"><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( _x( 'M j, Y', 'card date format', 'iso-blog' ) ) ); ?></time></a>
				</li>
				<?php if ( iso_blog_was_updated() ) : ?>
					<li>
						<?php iso_blog_icon( 'rotate', 'text-isoleft mr-1.5' ); ?>
						<span>
							<?php
							printf(
								esc_html__( 'Updated %s', 'iso-blog' ),
								'<time datetime="' . esc_attr( get_the_modified_date( 'c' ) ) . '">' . esc_html( get_the_modified_date( _x( 'M j', 'short card date format', 'iso-blog' ) ) ) . '</time>'
							);
							?>
						</span>
					</li>
				<?php endif; ?>
				<li><?php iso_blog_icon( 'clock', 'text-isoleft mr-1.5' ); ?><span><?php iso_blog_reading_time(); ?></span></li>
				<?php if ( $iso_blog_category ) : ?>
					<li><?php iso_blog_icon( 'folder', 'text-isoleft mr-1.5' ); ?><a class="<?php echo esc_attr( $iso_blog_link ); ?>" href="<?php echo esc_url( get_category_link( $iso_blog_category ) ); ?>"><?php echo esc_html( $iso_blog_category->name ); ?></a></li>
				<?php endif; ?>
				<?php if ( has_tag() ) : ?>
					<li><?php iso_blog_icon( 'tags', 'text-isoleft mr-1.5' ); ?><span><?php iso_blog_tag_links( $iso_blog_link ); ?></span></li>
				<?php endif; ?>
				<?php if ( comments_open() || $iso_blog_comments ) : ?>
					<li>
						<?php iso_blog_icon( 'comment-regular', 'text-isoleft mr-1.5' ); ?><a class="<?php echo esc_attr( $iso_blog_link ); ?>" href="#comments">
							<?php
							printf(
								esc_html( _n( '%s comment', '%s comments', $iso_blog_comments, 'iso-blog' ) ),
								esc_html( number_format_i18n( $iso_blog_comments ) )
							);
							?>
						</a>
					</li>
				<?php endif; ?>
			</ul>
		</div>
	</header>
</section>
