<?php
/**
 * Comments
 */

if ( post_password_required() ) {
	return;
}

$iso_blog_count = (int) get_comments_number();
if ( ! comments_open() && 0 === $iso_blog_count ) {
	return;
}
?>
<section id="comments" aria-labelledby="comments-title" class="p-6 border-2 border-isoright scroll-mt-28 bg-white rounded-[12px] shadow-iso-card">
	<h2 id="comments-title" class="mb-4 font-sans font-extrabold text-[1.375rem]" data-comments-title>
		<?php
		if ( $iso_blog_count > 0 ) {
			printf(
				esc_html( _n( '%s comment', '%s comments', $iso_blog_count, 'iso-blog' ) ),
				esc_html( number_format_i18n( $iso_blog_count ) )
			);
		} else {
			esc_html_e( 'Comments', 'iso-blog' );
		}
		?>
	</h2>

	<ol class="comment-list p-0 m-0 list-none"<?php echo have_comments() ? '' : ' hidden'; ?>>
		<?php
		if ( have_comments() ) {
			wp_list_comments(
				[
					'walker'     => new Iso_Blog_Walker_Comment(),
					'style'      => 'ol',
					'short_ping' => true,
					'max_depth'  => (int) get_option( 'thread_comments_depth' ),
				]
			);
		}
		?>
	</ol>

	<?php
	if ( have_comments() ) {
		iso_blog_pagination(
			[
				'type'  => 'comments',
				'class' => 'mt-6',
			]
		);
	}

	if ( ! comments_open() ) :
		?>
		<p class="mt-4 text-[.875rem] text-slate-600"><?php esc_html_e( 'Comments are closed.', 'iso-blog' ); ?></p>
		<?php
	else :
		comment_form();
	endif;
	?>
</section>
