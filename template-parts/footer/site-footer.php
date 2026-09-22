<?php
/**
 * Minimal footer card
 */

?>
<footer id="colophon" class="relative z-10 max-w-7xl mx-auto px-6 pt-2 pb-10">
	<div class="bg-white border-2 border-isoright rounded-xl shadow-iso-card px-4 py-4 flex flex-col gap-4 md:flex-row md:items-center">
		<div class="flex items-center gap-3">
			<?php iso_blog_site_mark( 'w-8 h-8' ); ?>
			<span>
				<span class="block font-bold tracking-tight leading-none"><?php bloginfo( 'name' ); ?></span>
				<span class="block font-mono text-xs uppercase text-slate-500">
					<?php
					printf(
						esc_html__( '© %s', 'iso-blog' ),
						esc_html( wp_date( 'Y' ) )
					);
					?>
				</span>
			</span>
		</div>

		<div class="flex flex-wrap items-center gap-2 md:ml-auto">
			<?php
			if ( has_nav_menu( 'footer' ) ) {
				wp_nav_menu(
					[
						'theme_location'       => 'footer',
						'container'            => 'nav',
						'container_aria_label' => __( 'Footer', 'iso-blog' ),
						'items_wrap'           => '<ul class="flex flex-wrap gap-1">%3$s</ul>',
						'depth'                => 1,
						'walker'               => new Iso_Blog_Walker_Nav(),
						'fallback_cb'          => false,
						'iso_blog_variant'     => 'footer',
					]
				);
			}
			?>
			<a class="tap inline-flex items-center px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-paper hover:text-isoright" href="<?php echo esc_url( get_feed_link() ); ?>">
				<?php iso_blog_icon( 'rss', 'mr-2 text-accleft' ); ?><?php esc_html_e( 'RSS', 'iso-blog' ); ?>
			</a>
		</div>
	</div>
</footer>
