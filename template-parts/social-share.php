<?php
/**
 * Share row
 */

$iso_blog_url   = get_permalink();
$iso_blog_title = wp_strip_all_tags( get_the_title() );
$iso_blog_btn   = 'tap border-2 border-isoright w-[40px] h-[40px] rounded-[8px] inline-flex items-center justify-center text-isoright bg-white shadow-page-num motion-safe:[transition:transform_.15s] motion-safe:hover:[transform:translate(1px,-1px)]';
$iso_blog_links = [
	[
		'label' => __( 'Share on Bluesky', 'iso-blog' ),
		'icon'  => 'bluesky',
		'url'   => 'https://bsky.app/intent/compose?text=' . rawurlencode( $iso_blog_title . ' ' . $iso_blog_url ),
	],
	[
		'label' => __( 'Share on LinkedIn', 'iso-blog' ),
		'icon'  => 'linkedin-in',
		'url'   => 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode( $iso_blog_url ),
	],
	[
		'label' => __( 'Share by email', 'iso-blog' ),
		'icon'  => 'envelope',
		'url'   => 'mailto:?subject=' . rawurlencode( $iso_blog_title ) . '&body=' . rawurlencode( $iso_blog_url ),
	],
];
?>
<div class="flex flex-wrap gap-2 items-center">
	<span class="mr-[.35rem] font-mono uppercase tracking-[.04em] text-[12px] font-bold text-isoright"><?php esc_html_e( 'Share', 'iso-blog' ); ?></span>
	<?php foreach ( $iso_blog_links as $iso_blog_share ) : ?>
		<a class="<?php echo esc_attr( $iso_blog_btn ); ?>" href="<?php echo esc_url( $iso_blog_share['url'], [ 'https', 'mailto' ] ); ?>" aria-label="<?php echo esc_attr( $iso_blog_share['label'] ); ?>"<?php echo 'envelope' === $iso_blog_share['icon'] ? '' : ' target="_blank" rel="noopener noreferrer"'; ?>>
			<?php iso_blog_icon( $iso_blog_share['icon'] ); ?>
		</a>
	<?php endforeach; ?>
	<button type="button" class="<?php echo esc_attr( $iso_blog_btn ); ?>" data-copy-link="<?php echo esc_url( $iso_blog_url ); ?>" aria-label="<?php esc_attr_e( 'Copy link', 'iso-blog' ); ?>">
		<?php iso_blog_icon( 'link' ); ?>
	</button>
	<span class="share-msg text-[.875rem] text-green-700 font-semibold" aria-live="polite"></span>
</div>
