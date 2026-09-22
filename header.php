<?php
/**
 * Site header
 */

$iso_blog_contact_id  = iso_blog_get_contact_page_id();
$iso_blog_contact_url = iso_blog_get_contact_page_url();
$iso_blog_is_contact  = $iso_blog_contact_id > 0 && is_page( $iso_blog_contact_id );
$iso_blog_cta_class   = 'bg-isocta text-white rounded-[8px] shadow-iso-btn font-semibold whitespace-nowrap motion-safe:hover:[transform:translate(2px,-2px)] hover:shadow-iso-btn-hover';
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> class="scroll-pt-28 motion-safe:scroll-smooth">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( "text-slate-900 font-sans min-h-screen relative bg-paper before:content-[''] before:fixed before:inset-0 before:pointer-events-none before:opacity-[.25] before:bg-iso-grid before:bg-[length:40px_40px]" ); ?>>
<?php wp_body_open(); ?>
<a class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] px-4 py-2 bg-isocta text-white rounded-[8px] shadow-iso-btn font-semibold" href="#primary"><?php esc_html_e( 'Skip to content', 'iso-blog' ); ?></a>

<header id="masthead" class="sticky top-0 z-50 bg-paper/90 backdrop-blur-sm">
	<div class="max-w-7xl mx-auto px-6 py-3">
		<nav aria-label="<?php esc_attr_e( 'Main', 'iso-blog' ); ?>" class="bg-white border-2 border-isoright rounded-xl shadow-iso-card px-3 py-2">
			<div class="flex items-center gap-3">
				<a class="flex items-center gap-3 min-w-0 rounded-lg" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
					<?php iso_blog_site_mark( 'w-8 h-8 shrink-0' ); ?>
					<span class="min-w-0">
						<span class="block font-bold tracking-tight leading-none"><?php bloginfo( 'name' ); ?></span>
						<?php if ( get_bloginfo( 'description' ) ) : ?>
							<span class="block font-mono text-xs uppercase text-isoright truncate"><?php bloginfo( 'description' ); ?></span>
						<?php endif; ?>
					</span>
				</a>

				<?php
				wp_nav_menu(
					[
						'theme_location'   => 'primary',
						'container'        => false,
						'items_wrap'       => '<ul class="hidden lg:flex items-center gap-1 ml-4 shrink-0">%3$s</ul>',
						'depth'            => 1,
						'walker'           => new Iso_Blog_Walker_Nav(),
						'fallback_cb'      => 'iso_blog_primary_menu_fallback',
						'iso_blog_variant' => 'desktop',
					]
				);
				?>

				<div class="ml-auto flex items-center gap-2 shrink-0">
					<button type="button" class="w-10 h-10 inline-flex items-center justify-center rounded-lg border-2 border-isoright text-isoright bg-white shadow-page-num hover:bg-paper aria-expanded:bg-isoright aria-expanded:text-white" aria-controls="nav-search" aria-expanded="false" aria-label="<?php esc_attr_e( 'Open search', 'iso-blog' ); ?>" data-label-open="<?php esc_attr_e( 'Open search', 'iso-blog' ); ?>" data-label-close="<?php esc_attr_e( 'Close search', 'iso-blog' ); ?>">
						<?php iso_blog_icon( 'magnifying-glass' ); ?>
					</button>

					<?php if ( '' !== $iso_blog_contact_url ) : ?>
						<a class="hidden sm:inline-flex items-center px-5 py-2 text-sm <?php echo esc_attr( $iso_blog_cta_class ); ?>" href="<?php echo esc_url( $iso_blog_contact_url ); ?>"<?php echo $iso_blog_is_contact ? ' aria-current="page"' : ''; ?>>
							<?php iso_blog_icon( 'envelope', 'mr-2' ); ?><?php esc_html_e( 'Contact', 'iso-blog' ); ?>
						</a>
					<?php endif; ?>

					<button type="button" class="group lg:hidden w-10 h-10 inline-flex items-center justify-center rounded-lg bg-isoright text-white shadow-page-num" aria-controls="site-menu" aria-expanded="false" aria-label="<?php esc_attr_e( 'Open menu', 'iso-blog' ); ?>" data-label-open="<?php esc_attr_e( 'Open menu', 'iso-blog' ); ?>" data-label-close="<?php esc_attr_e( 'Close menu', 'iso-blog' ); ?>">
						<?php iso_blog_icon( 'bars', 'group-aria-expanded:hidden' ); ?>
						<?php iso_blog_icon( 'xmark', 'hidden group-aria-expanded:inline-block' ); ?>
					</button>
				</div>
			</div>

			<?php get_search_form( [ 'variant' => 'nav' ] ); ?>

			<div id="site-menu" class="lg:hidden mt-2 pt-2 border-t-2 border-dashed border-indigo-200" hidden>
				<?php
				wp_nav_menu(
					[
						'theme_location'   => 'primary',
						'container'        => false,
						'items_wrap'       => '<ul class="grid gap-1">%3$s</ul>',
						'depth'            => 1,
						'walker'           => new Iso_Blog_Walker_Nav(),
						'fallback_cb'      => 'iso_blog_primary_menu_fallback',
						'iso_blog_variant' => 'mobile',
					]
				);
				?>
				<?php if ( '' !== $iso_blog_contact_url ) : ?>
					<a class="sm:hidden mt-3 mb-1 flex justify-center items-center py-3 <?php echo esc_attr( $iso_blog_cta_class ); ?>" href="<?php echo esc_url( $iso_blog_contact_url ); ?>"<?php echo $iso_blog_is_contact ? ' aria-current="page"' : ''; ?>>
						<?php iso_blog_icon( 'envelope', 'mr-2' ); ?><?php esc_html_e( 'Contact', 'iso-blog' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</nav>
	</div>
</header>
