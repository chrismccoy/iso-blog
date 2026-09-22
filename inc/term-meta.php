<?php
/**
 * Category icon field (term meta "iso_blog_icon").
 */

/**
 * Print the icon <select> options.
 */
function iso_blog_category_icon_options( $selected ) {
	foreach ( iso_blog_category_icon_choices() as $name => $label ) {
		printf(
			'<option value="%1$s"%2$s>%3$s</option>',
			esc_attr( $name ),
			selected( $selected, $name, false ),
			esc_html( $label )
		);
	}
}

/**
 * Icon field on the "Add New Category" form.
 */
function iso_blog_category_icon_add_field() {
	wp_nonce_field( 'iso_blog_category_icon', 'iso_blog_category_icon_nonce' );
	?>
	<div class="form-field term-iso-blog-icon-wrap">
		<label for="iso-blog-icon"><?php esc_html_e( 'Icon', 'iso-blog' ); ?></label>
		<select name="iso_blog_icon" id="iso-blog-icon">
			<?php iso_blog_category_icon_options( 'cube' ); ?>
		</select>
		<p><?php esc_html_e( 'Shown in the category hero, the Categories widget and on posts in this category.', 'iso-blog' ); ?></p>
	</div>
	<?php
}

/**
 * Icon field on the "Edit Category" screen.
 */
function iso_blog_category_icon_edit_field( $term ) {
	$current = iso_blog_get_term_icon( $term->term_id );
	?>
	<tr class="form-field term-iso-blog-icon-wrap">
		<th scope="row"><label for="iso-blog-icon"><?php esc_html_e( 'Icon', 'iso-blog' ); ?></label></th>
		<td>
			<?php wp_nonce_field( 'iso_blog_category_icon', 'iso_blog_category_icon_nonce' ); ?>
			<span class="iso-blog-icon-preview" aria-hidden="true"><?php iso_blog_icon( $current ); ?></span>
			<select name="iso_blog_icon" id="iso-blog-icon">
				<?php iso_blog_category_icon_options( $current ); ?>
			</select>
			<p class="description"><?php esc_html_e( 'Shown in the category hero, the Categories widget and on posts in this category.', 'iso-blog' ); ?></p>
		</td>
	</tr>
	<?php
}

/**
 * Save the category icon.
 */
function iso_blog_save_category_icon( $term_id ) {
	if ( ! isset( $_POST['iso_blog_category_icon_nonce'], $_POST['iso_blog_icon'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['iso_blog_category_icon_nonce'] ) ), 'iso_blog_category_icon' ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_categories' ) ) {
		return;
	}
	$icon = sanitize_key( wp_unslash( $_POST['iso_blog_icon'] ) );
	if ( array_key_exists( $icon, iso_blog_category_icon_choices() ) ) {
		update_term_meta( $term_id, 'iso_blog_icon', $icon );
	}
}
