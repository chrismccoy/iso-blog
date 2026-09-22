<?php
/**
 * Template Name: Contact
 */

get_header();

$iso_blog_status = isset( $_GET['contact'] ) ? sanitize_key( wp_unslash( $_GET['contact'] ) ) : '';
$iso_blog_label  = 'mb-[.4rem] block font-mono text-[12px] uppercase text-isoright font-bold';
$iso_blog_field  = 'py-[.6rem] px-3 border-2 border-isoright w-full rounded-[8px] bg-paper text-[15px] focus:bg-white aria-[invalid=true]:border-red-700';
$iso_blog_error  = 'mt-1 text-[.875rem] text-red-700 font-semibold';

while ( have_posts() ) :
	the_post();
	$iso_blog_topics = iso_blog_get_contact_topics( get_the_ID() );
	?>
	<main id="primary" class="relative z-10">
		<?php get_template_part( 'template-parts/hero/contact' ); ?>
		<div class="max-w-7xl mx-auto px-6 py-8">
			<div class="space-y-6 min-w-0 w-full max-w-4xl mx-auto">
				<?php
				if ( '' !== trim( (string) get_the_content() ) ) {
					get_template_part( 'template-parts/content', 'page' );
				}
				?>
				<div id="contact-form" class="p-6 md:p-8 border-2 border-isoright bg-white rounded-[12px] shadow-iso-card scroll-mt-28">
					<h2 class="pb-[8px] mb-[12px] border-b-2 border-dashed border-b-indigo-200 font-mono text-[12px] uppercase text-isoright font-bold"><?php iso_blog_icon( 'paper-plane', 'mr-2' ); ?><?php esc_html_e( 'Send a message', 'iso-blog' ); ?></h2>

					<p class="contact-status mb-4 text-[.9375rem] font-semibold <?php echo esc_attr( 'sent' === $iso_blog_status ? 'text-green-700' : 'text-red-700' ); ?>" role="status" aria-live="polite" tabindex="-1"<?php echo '' === $iso_blog_status ? ' hidden' : ''; ?>>
						<?php
						if ( 'sent' === $iso_blog_status ) {
							esc_html_e( 'Thanks! Your message was sent. We will reply by email.', 'iso-blog' );
						} elseif ( 'expired' === $iso_blog_status ) {
							esc_html_e( 'Your session expired. Please send the form again.', 'iso-blog' );
						} elseif ( 'error' === $iso_blog_status ) {
							esc_html_e( 'Your message could not be sent. Please check the fields and try again.', 'iso-blog' );
						}
						?>
					</p>

					<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" class="grid sm:grid-cols-2 gap-5" data-contact-form>
						<input type="hidden" name="action" value="iso_blog_contact">
						<input type="hidden" name="page_id" value="<?php the_ID(); ?>">
						<?php wp_nonce_field( 'iso_blog_contact', 'iso_blog_contact_nonce' ); ?>
						<div class="sr-only" aria-hidden="true">
							<label for="c-website"><?php esc_html_e( 'Leave this field empty', 'iso-blog' ); ?></label>
							<input id="c-website" name="website" type="text" tabindex="-1" autocomplete="off">
						</div>

						<div>
							<label class="<?php echo esc_attr( $iso_blog_label ); ?>" for="c-name"><?php esc_html_e( 'Name', 'iso-blog' ); ?></label>
							<input id="c-name" name="name" autocomplete="name" required aria-required="true" aria-describedby="c-name-error" class="<?php echo esc_attr( $iso_blog_field ); ?>">
							<p id="c-name-error" class="<?php echo esc_attr( $iso_blog_error ); ?>" hidden></p>
						</div>
						<div>
							<label class="<?php echo esc_attr( $iso_blog_label ); ?>" for="c-email"><?php esc_html_e( 'Email', 'iso-blog' ); ?></label>
							<input id="c-email" name="email" type="email" autocomplete="email" required aria-required="true" aria-describedby="c-email-error" class="<?php echo esc_attr( $iso_blog_field ); ?>">
							<p id="c-email-error" class="<?php echo esc_attr( $iso_blog_error ); ?>" hidden></p>
						</div>
						<div class="sm:col-span-2">
							<label class="<?php echo esc_attr( $iso_blog_label ); ?>" for="c-topic"><?php esc_html_e( 'Topic', 'iso-blog' ); ?></label>
							<select id="c-topic" name="topic" class="<?php echo esc_attr( $iso_blog_field ); ?>">
								<?php foreach ( $iso_blog_topics as $iso_blog_topic ) : ?>
									<option><?php echo esc_html( $iso_blog_topic ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="sm:col-span-2">
							<label class="<?php echo esc_attr( $iso_blog_label ); ?>" for="c-message"><?php esc_html_e( 'Message', 'iso-blog' ); ?></label>
							<textarea id="c-message" name="message" rows="7" required aria-required="true" aria-describedby="c-message-error" class="<?php echo esc_attr( $iso_blog_field ); ?> resize-y"></textarea>
							<p id="c-message-error" class="<?php echo esc_attr( $iso_blog_error ); ?>" hidden></p>
						</div>
						<div class="sm:col-span-2 flex flex-wrap items-center gap-4">
							<button type="submit" class="px-6 py-2.5 bg-isocta text-white rounded-[8px] shadow-iso-btn font-semibold inline-block whitespace-nowrap motion-safe:hover:[transform:translate(2px,-2px)] hover:shadow-iso-btn-hover disabled:opacity-60"><?php esc_html_e( 'Send message', 'iso-blog' ); ?></button>
							<p class="text-sm text-slate-500"><?php esc_html_e( 'For a correction, include the link to the post.', 'iso-blog' ); ?></p>
						</div>
					</form>
				</div>
			</div>
		</div>
	</main>
	<?php
endwhile;

get_footer();
