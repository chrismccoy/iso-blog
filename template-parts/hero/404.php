<?php
/**
 * 404 hero
 */

?>
<section class="max-w-7xl mx-auto px-6 pt-8" aria-labelledby="page-title">
	<div class="overflow-hidden border-2 border-isoright bg-white rounded-[12px] shadow-iso-card">
		<div class="bg-gradient-to-br from-isocta to-accleft p-6 md:p-12 grid md:grid-cols-[1fr_auto] gap-8 items-center">
			<div>
				<p class="font-mono text-xs uppercase text-white font-bold"><?php iso_blog_icon( 'triangle-exclamation', 'mr-2' ); ?><?php esc_html_e( 'Error 404', 'iso-blog' ); ?></p>
				<h1 id="page-title" class="font-bold tracking-tight text-4xl md:text-5xl text-white mt-2"><?php esc_html_e( 'This page isn’t here', 'iso-blog' ); ?></h1>
				<p class="text-white mt-3 max-w-md"><?php esc_html_e( 'The link may be broken, or the page has moved. Search for it, or start again from the homepage.', 'iso-blog' ); ?></p>
				<?php get_search_form( [ 'variant' => '404' ] ); ?>
				<a class="inline-block mt-5 text-white font-bold underline underline-offset-4" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php iso_blog_icon( 'house', 'mr-2' ); ?><?php esc_html_e( 'Go to the homepage', 'iso-blog' ); ?></a>
			</div>
			<p aria-hidden="true" class="font-mono font-bold text-white text-8xl md:text-9xl leading-none [text-shadow:-6px_6px_0_#2a4db5,-10px_10px_0_#1e3a8a]">404</p>
		</div>
	</div>
</section>
