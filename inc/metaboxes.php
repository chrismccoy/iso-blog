<?php
/**
 * Metaboxes: Card style
 */

/**
 * Register the metaboxes.
 */
function iso_blog_add_meta_boxes( $post_type ) {
	if ( 'post' === $post_type ) {
		add_meta_box( 'iso-blog-card-style', __( 'Card style', 'iso-blog' ), 'iso_blog_card_style_metabox', 'post', 'side', 'high' );
	}
	if ( 'page' === $post_type ) {
		add_meta_box( 'iso-blog-contact', __( 'Contact details', 'iso-blog' ), 'iso_blog_contact_metabox', 'page', 'normal', 'default' );
	}
}

/**
 * "Card style" metabox: how the post appears in listings.
 */
function iso_blog_card_style_metabox( $post ) {
	$current = iso_blog_get_card_style( $post->ID );
	wp_nonce_field( 'iso_blog_card_style', 'iso_blog_card_style_nonce' );
	?>
	<fieldset class="iso-blog-segmented">
		<legend class="screen-reader-text"><?php esc_html_e( 'How this post appears in post listings', 'iso-blog' ); ?></legend>
		<?php foreach ( iso_blog_card_styles() as $value => $label ) : ?>
			<label class="iso-blog-segmented__option">
				<input type="radio" name="iso_blog_card_style" value="<?php echo esc_attr( $value ); ?>" <?php checked( $current, $value ); ?>>
				<span class="button"><?php echo esc_html( $label ); ?></span>
			</label>
		<?php endforeach; ?>
	</fieldset>
	<p class="description"><?php esc_html_e( 'Featured and Banner cards work best near the top of a listing. New posts use Compact.', 'iso-blog' ); ?></p>
	<?php
}

/**
 * "Contact details" metabox: chips shown in the Contact template hero.
 */
function iso_blog_contact_metabox( $post ) {
	$email  = (string) get_post_meta( $post->ID, '_iso_blog_contact_email', true );
	$reply  = (string) get_post_meta( $post->ID, '_iso_blog_contact_reply', true );
	$topics = (string) get_post_meta( $post->ID, '_iso_blog_contact_topics', true );
	wp_nonce_field( 'iso_blog_contact_details', 'iso_blog_contact_nonce' );
	?>
	<p class="description"><?php esc_html_e( 'Used only when this page uses the Contact template. Messages are always sent to the site admin email (Settings > General).', 'iso-blog' ); ?></p>
	<p>
		<label for="iso-blog-contact-email"><strong><?php esc_html_e( 'Public email (optional)', 'iso-blog' ); ?></strong></label><br>
		<input type="email" class="widefat" id="iso-blog-contact-email" name="iso_blog_contact_email" value="<?php echo esc_attr( $email ); ?>" placeholder="hello@example.com">
	</p>
	<p>
		<label for="iso-blog-contact-reply"><strong><?php esc_html_e( 'Reply time (optional)', 'iso-blog' ); ?></strong></label><br>
		<input type="text" class="widefat" id="iso-blog-contact-reply" name="iso_blog_contact_reply" value="<?php echo esc_attr( $reply ); ?>" placeholder="<?php esc_attr_e( 'Replies in 2 working days', 'iso-blog' ); ?>">
	</p>
	<p>
		<label for="iso-blog-contact-topics"><strong><?php esc_html_e( 'Topics (one per line)', 'iso-blog' ); ?></strong></label><br>
		<textarea class="widefat" rows="5" id="iso-blog-contact-topics" name="iso_blog_contact_topics"><?php echo esc_textarea( $topics ); ?></textarea>
		<span class="description"><?php esc_html_e( 'Leave empty to use the default topics.', 'iso-blog' ); ?></span>
	</p>
	<?php
}

/**
 * Save the metabox fields.
 */
function iso_blog_save_post_meta( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	if ( isset( $_POST['iso_blog_card_style_nonce'], $_POST['iso_blog_card_style'] )
		&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['iso_blog_card_style_nonce'] ) ), 'iso_blog_card_style' ) ) {
		$style = sanitize_key( wp_unslash( $_POST['iso_blog_card_style'] ) );
		if ( array_key_exists( $style, iso_blog_card_styles() ) ) {
			update_post_meta( $post_id, '_iso_blog_card_style', $style );
		}
	}

	if ( isset( $_POST['iso_blog_contact_nonce'] )
		&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['iso_blog_contact_nonce'] ) ), 'iso_blog_contact_details' ) ) {
		$email  = isset( $_POST['iso_blog_contact_email'] ) ? sanitize_email( wp_unslash( $_POST['iso_blog_contact_email'] ) ) : '';
		$reply  = isset( $_POST['iso_blog_contact_reply'] ) ? sanitize_text_field( wp_unslash( $_POST['iso_blog_contact_reply'] ) ) : '';
		$topics = isset( $_POST['iso_blog_contact_topics'] ) ? sanitize_textarea_field( wp_unslash( $_POST['iso_blog_contact_topics'] ) ) : '';
		update_post_meta( $post_id, '_iso_blog_contact_email', $email );
		update_post_meta( $post_id, '_iso_blog_contact_reply', $reply );
		update_post_meta( $post_id, '_iso_blog_contact_topics', $topics );
	}
}
