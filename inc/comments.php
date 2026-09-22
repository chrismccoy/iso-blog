<?php
/**
 * Comment form markup
 */

/**
 * Classes shared by the comment form fields.
 */
function iso_blog_comment_field_classes() {
	return [
		'label' => 'mb-[.35rem] block font-[650] text-[.9375rem]',
		'field' => 'py-[.6rem] px-3 border-2 border-isoright w-full rounded-[8px] bg-paper text-[.9375rem] focus:bg-white',
	];
}

/**
 * Label text with "(required)" or "(optional)".
 */
function iso_blog_comment_label( $label, $required ) {
	return $required
		? sprintf( __( '%s (required)', 'iso-blog' ), $label )
		: sprintf( __( '%s (optional)', 'iso-blog' ), $label );
}

/**
 * Name, email and cookie-consent fields.
 */
function iso_blog_comment_form_fields( $fields ) {
	$commenter = wp_get_current_commenter();
	$required  = (bool) get_option( 'require_name_email' );
	$req_attr  = $required ? ' required aria-required="true"' : '';
	$c         = iso_blog_comment_field_classes();

	$fields['author'] = sprintf(
		'<div class="grid grid-cols-1 gap-4 min-[561px]:grid-cols-2"><p class="comment-form-author"><label class="%1$s" for="author">%2$s</label><input id="author" name="author" type="text" value="%3$s" maxlength="245" autocomplete="name" class="%4$s"%5$s></p>',
		esc_attr( $c['label'] ),
		esc_html( iso_blog_comment_label( __( 'Name', 'iso-blog' ), $required ) ),
		esc_attr( $commenter['comment_author'] ),
		esc_attr( $c['field'] ),
		$req_attr
	);
	$fields['email']  = sprintf(
		'<p class="comment-form-email"><label class="%1$s" for="email">%2$s</label><input id="email" name="email" type="email" value="%3$s" maxlength="100" autocomplete="email" aria-describedby="email-notes" class="%4$s"%5$s></p></div>',
		esc_attr( $c['label'] ),
		esc_html( iso_blog_comment_label( __( 'Email', 'iso-blog' ), $required ) ),
		esc_attr( $commenter['comment_author_email'] ),
		esc_attr( $c['field'] ),
		$req_attr
	);
	unset( $fields['url'] );

	if ( isset( $fields['cookies'] ) ) {
		$fields['cookies'] = sprintf(
			'<p class="comment-form-cookies-consent flex gap-2 items-start text-[.875rem] text-slate-600"><input id="wp-comment-cookies-consent" name="wp-comment-cookies-consent" type="checkbox" value="yes" class="mt-1"%1$s><label for="wp-comment-cookies-consent">%2$s</label></p>',
			empty( $commenter['comment_author_email'] ) ? '' : ' checked',
			esc_html__( 'Save my name and email in this browser for the next time I comment.', 'iso-blog' )
		);
	}
	return $fields;
}

/**
 * Comment form wrapper, title, note, textarea and submit button.
 */
function iso_blog_comment_form_defaults( $defaults ) {
	$c = iso_blog_comment_field_classes();

	$defaults['class_container'] = 'comment-respond pt-6 mt-6 border-t-2 border-dashed border-t-indigo-200 scroll-mt-28';
	$defaults['class_form']      = 'comment-form grid gap-4 mt-4';
	$defaults['title_reply']     = __( 'Leave a comment', 'iso-blog' );
	$defaults['title_reply_to']       = __( 'Reply to %s', 'iso-blog' );
	$defaults['title_reply_before']   = '<h3 id="reply-title" class="comment-reply-title m-0 font-sans font-extrabold text-[1.375rem]">';
	$defaults['title_reply_after']    = '</h3>';
	$defaults['cancel_reply_before']  = ' <small class="ml-3 text-[.875rem] font-semibold text-isoright underline">';
	$defaults['cancel_reply_after']   = '</small>';
	$defaults['comment_notes_before'] = '<p id="email-notes" class="comment-notes text-[.875rem] text-slate-600">' . esc_html__( 'Your email address won’t be published. Required fields are marked.', 'iso-blog' ) . '</p>';
	$defaults['logged_in_as']         = '<p class="logged-in-as text-[.875rem] text-slate-600">' . wp_kses_post( $defaults['logged_in_as'] ) . '</p>';
	$defaults['comment_field']        = sprintf(
		'<p class="comment-form-comment"><label class="%1$s" for="comment">%2$s</label><textarea id="comment" name="comment" rows="6" maxlength="65525" required aria-required="true" class="%3$s"></textarea></p>',
		esc_attr( $c['label'] ),
		esc_html( iso_blog_comment_label( __( 'Comment', 'iso-blog' ), true ) ),
		esc_attr( $c['field'] )
	);
	$defaults['label_submit']         = __( 'Post comment', 'iso-blog' );
	$defaults['class_submit']         = 'submit py-[.55rem] px-[1.05rem] border-2 border-isoright inline-flex items-center gap-2 rounded-[8px] font-[650] text-[.9375rem] whitespace-nowrap bg-isoright text-white shadow-iso-press justify-self-start motion-safe:[transition:transform_.15s,_box-shadow_.15s] motion-safe:hover:[transform:translate(1px,-1px)] active:[transform:translate(-2px,2px)] active:shadow-none disabled:opacity-60';
	$defaults['submit_button']        = '<button name="%1$s" type="submit" id="%2$s" class="%3$s">%4$s</button>';
	$defaults['submit_field']         = '<p class="form-submit">%1$s %2$s</p><p class="comment-status text-[.875rem] font-semibold" role="status" aria-live="polite"></p>';
	return $defaults;
}

/**
 * Put the comment box after Name, Email and Website (the design's order).
 */
function iso_blog_comment_fields_order( $fields ) {
	if ( ! isset( $fields['comment'] ) ) {
		return $fields;
	}
	$comment = $fields['comment'];
	$cookies = isset( $fields['cookies'] ) ? $fields['cookies'] : null;
	unset( $fields['comment'], $fields['cookies'] );
	$fields['comment'] = $comment;
	if ( null !== $cookies ) {
		$fields['cookies'] = $cookies;
	}
	return $fields;
}
