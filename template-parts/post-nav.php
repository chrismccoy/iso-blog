<?php
/**
 * Previous / next post cards.
 */

$iso_blog_prev = get_previous_post();
$iso_blog_next = get_next_post();
if ( ! $iso_blog_prev && ! $iso_blog_next ) {
	return;
}
$iso_blog_card = 'py-4 px-[1.2rem] border-2 border-isoright flex flex-col gap-[.2rem] bg-white rounded-[12px] shadow-page-num motion-safe:[transition:transform_.15s] motion-safe:hover:[transform:translate(1px,-1px)]';
?>
<nav aria-label="<?php esc_attr_e( 'More posts', 'iso-blog' ); ?>" class="grid grid-cols-1 gap-4 min-[561px]:grid-cols-2">
	<?php if ( $iso_blog_prev ) : ?>
		<a class="<?php echo esc_attr( $iso_blog_card ); ?>" href="<?php echo esc_url( get_permalink( $iso_blog_prev ) ); ?>" rel="prev">
			<small class="text-slate-600 text-[.8125rem]"><?php esc_html_e( 'Previous post', 'iso-blog' ); ?></small>
			<strong><?php echo esc_html( get_the_title( $iso_blog_prev ) ); ?></strong>
		</a>
	<?php endif; ?>
	<?php if ( $iso_blog_next ) : ?>
		<a class="<?php echo esc_attr( $iso_blog_card . ' min-[561px]:text-right min-[561px]:col-start-2' ); ?>" href="<?php echo esc_url( get_permalink( $iso_blog_next ) ); ?>" rel="next">
			<small class="text-slate-600 text-[.8125rem]"><?php esc_html_e( 'Next post', 'iso-blog' ); ?></small>
			<strong><?php echo esc_html( get_the_title( $iso_blog_next ) ); ?></strong>
		</a>
	<?php endif; ?>
</nav>
