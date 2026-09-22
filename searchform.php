<?php
/**
 * Search form in four designs: nav row, search-page hero, 404 hero, default card.
 */

$iso_blog_variant = isset( $args['variant'] ) ? $args['variant'] : 'default';
$iso_blog_btn     = 'rounded-[8px] font-semibold inline-block whitespace-nowrap motion-safe:hover:[transform:translate(2px,-2px)] hover:shadow-iso-btn-hover';

if ( 'nav' === $iso_blog_variant ) :
	?>
	<form id="nav-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="mt-2 pt-3 pb-1 border-t-2 border-dashed border-indigo-200 [&:not([hidden])]:flex gap-2" hidden>
		<label class="sr-only" for="nav-search-input"><?php esc_html_e( 'Search posts', 'iso-blog' ); ?></label>
		<input id="nav-search-input" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" autocomplete="off" placeholder="<?php esc_attr_e( 'Search posts, tags, categories...', 'iso-blog' ); ?>" class="w-full px-3 py-2 rounded-lg border-2 border-isoright bg-paper text-sm focus:bg-white">
		<button class="shrink-0 inline-flex items-center px-4 py-2 text-sm bg-isocta text-white shadow-iso-btn <?php echo esc_attr( $iso_blog_btn ); ?>">
			<?php iso_blog_icon( 'magnifying-glass', 'sm:mr-2' ); ?><span class="sr-only sm:not-sr-only"><?php esc_html_e( 'Search', 'iso-blog' ); ?></span>
		</button>
	</form>
	<?php
elseif ( 'hero' === $iso_blog_variant ) :
	$iso_blog_id = wp_unique_id( 'search-hero-' );
	?>
	<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex gap-3 mt-6 max-w-2xl">
		<label class="sr-only" for="<?php echo esc_attr( $iso_blog_id ); ?>"><?php esc_html_e( 'Search posts', 'iso-blog' ); ?></label>
		<input id="<?php echo esc_attr( $iso_blog_id ); ?>" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" class="w-full px-4 py-3 rounded-lg border-2 border-isoright text-lg bg-white">
		<button class="px-6 bg-accleft text-white shadow-iso-deep <?php echo esc_attr( $iso_blog_btn ); ?>"><?php esc_html_e( 'Search', 'iso-blog' ); ?></button>
	</form>
	<?php
elseif ( '404' === $iso_blog_variant ) :
	$iso_blog_id = wp_unique_id( 'search-404-' );
	?>
	<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex gap-3 mt-6 max-w-md">
		<label class="sr-only" for="<?php echo esc_attr( $iso_blog_id ); ?>"><?php esc_html_e( 'Search posts', 'iso-blog' ); ?></label>
		<input id="<?php echo esc_attr( $iso_blog_id ); ?>" type="search" name="s" placeholder="<?php esc_attr_e( 'Search posts', 'iso-blog' ); ?>" class="w-full px-4 py-2.5 rounded-lg border-2 border-isoright bg-white">
		<button class="px-5 bg-white text-isoright shadow-iso-deep <?php echo esc_attr( $iso_blog_btn ); ?>"><?php esc_html_e( 'Search', 'iso-blog' ); ?></button>
	</form>
	<?php
else :
	$iso_blog_id = wp_unique_id( 'search-' );
	?>
	<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex gap-2">
		<label class="sr-only" for="<?php echo esc_attr( $iso_blog_id ); ?>"><?php esc_html_e( 'Search posts', 'iso-blog' ); ?></label>
		<input id="<?php echo esc_attr( $iso_blog_id ); ?>" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search...', 'iso-blog' ); ?>" class="w-full px-3 py-2 rounded-lg border-2 border-isoright text-sm bg-paper">
		<button class="px-3 bg-isocta text-white shadow-iso-btn <?php echo esc_attr( $iso_blog_btn ); ?>" aria-label="<?php esc_attr_e( 'Search', 'iso-blog' ); ?>"><?php iso_blog_icon( 'arrow-right' ); ?></button>
	</form>
	<?php
endif;
