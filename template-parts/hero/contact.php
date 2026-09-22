<?php
/**
 * Contact hero
 */

$iso_blog_email = (string) get_post_meta( get_the_ID(), '_iso_blog_contact_email', true );
$iso_blog_reply = (string) get_post_meta( get_the_ID(), '_iso_blog_contact_reply', true );
$iso_blog_chip  = 'tap bg-paper border border-isotop px-2 py-1 rounded';
?>
<section class="max-w-7xl mx-auto px-6 pt-8" aria-labelledby="page-title">
	<div class="overflow-hidden grid md:grid-cols-[auto_1fr] border-2 border-isoright bg-white rounded-[12px] shadow-iso-card">
		<div class="bg-accleft p-8 md:p-12 flex items-center justify-center" aria-hidden="true">
			<span class="w-24 h-24 bg-white rounded-2xl border-2 border-accright flex items-center justify-center text-4xl text-accleft shadow-iso-violet"><?php iso_blog_icon( 'envelope' ); ?></span>
		</div>
		<div class="p-6 md:p-10 bg-white">
			<?php iso_blog_breadcrumbs( 'light' ); ?>
			<h1 id="page-title" class="font-bold tracking-tight text-4xl md:text-5xl mt-4"><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?>
				<p class="text-slate-600 mt-3 max-w-lg"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>
			<?php endif; ?>
			<div class="flex flex-wrap gap-2 mt-5 font-mono text-xs uppercase">
				<?php if ( is_email( $iso_blog_email ) ) : ?>
					<a class="<?php echo esc_attr( $iso_blog_chip ); ?> hover:border-isoright" href="<?php echo esc_url( 'mailto:' . antispambot( $iso_blog_email, 1 ), [ 'mailto' ] ); ?>"><?php iso_blog_icon( 'at', 'text-isoleft mr-1' ); ?><?php echo esc_html( antispambot( $iso_blog_email ) ); ?></a>
				<?php endif; ?>
				<?php if ( '' !== $iso_blog_reply ) : ?>
					<span class="bg-paper border border-isotop px-2 py-1 rounded"><?php iso_blog_icon( 'clock', 'text-isoleft mr-1' ); ?><?php echo esc_html( $iso_blog_reply ); ?></span>
				<?php endif; ?>
				<a class="<?php echo esc_attr( $iso_blog_chip ); ?> hover:border-isoright" href="<?php echo esc_url( get_feed_link() ); ?>"><?php iso_blog_icon( 'rss', 'text-accleft mr-1' ); ?><?php esc_html_e( 'RSS feed', 'iso-blog' ); ?></a>
			</div>
		</div>
	</div>
</section>
