<?php
/**
 * REST API endpoints
 */

/**
 * Register the iso-blog/v1 routes.
 */
function iso_blog_register_rest_routes() {
	register_rest_route(
		'iso-blog/v1',
		'/comments',
		[
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'iso_blog_rest_comment',
			'permission_callback' => 'iso_blog_rest_check_nonce',
		]
	);
	register_rest_route(
		'iso-blog/v1',
		'/contact',
		[
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'iso_blog_rest_contact',
			'permission_callback' => 'iso_blog_rest_check_nonce',
		]
	);
	register_rest_route(
		'iso-blog/v1',
		'/view',
		[
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'iso_blog_rest_view',
			'permission_callback' => '__return_true',
			'args'                => [
				'id' => [
					'required'          => true,
					'sanitize_callback' => 'absint',
				],
			],
		]
	);
}

/**
 * Require a valid wp_rest nonce in the X-WP-Nonce header (protects public forms from CSRF).
 */
function iso_blog_rest_check_nonce( $request ) {
	$nonce = (string) $request->get_header( 'x_wp_nonce' );
	if ( '' !== $nonce && wp_verify_nonce( $nonce, 'wp_rest' ) ) {
		return true;
	}
	return new WP_Error( 'iso_blog_bad_nonce', __( 'Your session expired. Reload the page and try again.', 'iso-blog' ), [ 'status' => 403 ] );
}

/**
 * Hashed client IP for throttling (no raw IPs are stored).
 */
function iso_blog_client_hash() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return wp_hash( $ip );
}

/**
 * POST iso-blog/v1/comments: submit a comment and return its rendered HTML.
 */
function iso_blog_rest_comment( $request ) {
	$params = $request->get_body_params();
	$params = is_array( $params ) ? wp_unslash( $params ) : [];

	$comment = wp_handle_comment_submission( $params );
	if ( is_wp_error( $comment ) ) {
		$data = $comment->get_error_data();
		return new WP_Error(
			$comment->get_error_code(),
			wp_strip_all_tags( $comment->get_error_message() ),
			[ 'status' => ( is_numeric( $data ) && (int) $data >= 400 ) ? (int) $data : 400 ]
		);
	}

	$user            = wp_get_current_user();
	$cookies_consent = isset( $params['wp-comment-cookies-consent'] );
	do_action( 'set_comment_cookies', $comment, $user, $cookies_consent );

	$depth    = 1;
	$ancestor = $comment;
	while ( $ancestor && (int) $ancestor->comment_parent > 0 ) {
		++$depth;
		$ancestor = get_comment( (int) $ancestor->comment_parent );
	}

	$html  = Iso_Blog_Walker_Comment::render(
		$comment,
		$depth,
		[
			'max_depth'  => (int) get_option( 'thread_comments_depth' ),
			'short_ping' => true,
		]
	);
	$html .= '</li>';
	$count = (int) get_comments_number( (int) $comment->comment_post_ID );

	return rest_ensure_response(
		[
			'id'        => (int) $comment->comment_ID,
			'parent'    => (int) $comment->comment_parent,
			'approved'  => '1' === (string) $comment->comment_approved,
			'html'      => $html,
			'count'     => $count,
			'countText' => sprintf(
				_n( '%s comment', '%s comments', $count, 'iso-blog' ),
				number_format_i18n( $count )
			),
		]
	);
}

/**
 * Contact topics for a page (page field, or the defaults).
 */
function iso_blog_get_contact_topics( $page_id ) {
	$raw    = (string) get_post_meta( $page_id, '_iso_blog_contact_topics', true );
	$topics = array_values( array_filter( array_map( 'trim', explode( "\n", $raw ) ) ) );
	if ( empty( $topics ) ) {
		$topics = [
			__( 'A question about a post', 'iso-blog' ),
			__( 'Pitch a guest post', 'iso-blog' ),
			__( 'Report a bug in a demo', 'iso-blog' ),
			__( 'Sponsorship', 'iso-blog' ),
			__( 'Something else', 'iso-blog' ),
		];
	}
	/**
	 * Filter the contact form topics.
	 */
	return apply_filters( 'iso_blog_contact_topics', $topics, $page_id );
}

/**
 * Validate and send a contact message to the site admin email.
 */
function iso_blog_process_contact( $data ) {
	$name    = isset( $data['name'] ) ? sanitize_text_field( $data['name'] ) : '';
	$email   = isset( $data['email'] ) ? sanitize_email( $data['email'] ) : '';
	$topic   = isset( $data['topic'] ) ? sanitize_text_field( $data['topic'] ) : '';
	$message = isset( $data['message'] ) ? sanitize_textarea_field( $data['message'] ) : '';
	$page_id = isset( $data['page_id'] ) ? absint( $data['page_id'] ) : 0;
	$trap    = isset( $data['website'] ) ? trim( (string) $data['website'] ) : '';

	if ( '' !== $trap ) {
		return [
			'ok'      => true,
			'message' => __( 'Thanks! Your message was sent. We will reply by email.', 'iso-blog' ),
			'errors'  => [],
		];
	}

	$errors = [];
	if ( '' === $name ) {
		$errors['name'] = __( 'Please enter your name.', 'iso-blog' );
	}
	if ( ! is_email( $email ) ) {
		$errors['email'] = __( 'Please enter a valid email address.', 'iso-blog' );
	}
	if ( mb_strlen( $message ) < 10 ) {
		$errors['message'] = __( 'Please write a message of at least 10 characters.', 'iso-blog' );
	}
	if ( ! empty( $errors ) ) {
		return [
			'ok'      => false,
			'message' => __( 'Please fix the highlighted fields.', 'iso-blog' ),
			'errors'  => $errors,
		];
	}

	$throttle_key = 'iso_blog_contact_' . iso_blog_client_hash();
	$sent         = (int) get_transient( $throttle_key );
	if ( $sent >= 3 ) {
		return [
			'ok'      => false,
			'message' => __( 'You have sent several messages in a short time. Please wait a few minutes and try again.', 'iso-blog' ),
			'errors'  => [],
		];
	}

	$topics = iso_blog_get_contact_topics( $page_id );
	if ( ! in_array( $topic, $topics, true ) ) {
		$topic = $topics[0];
	}

	$site    = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$subject = sprintf(
		__( '[%1$s] Contact form: %2$s', 'iso-blog' ),
		$site,
		$topic
	);
	$body = sprintf(
		__( "Name: %1\$s\nEmail: %2\$s\nTopic: %3\$s\n\n%4\$s\n\n--\nSent from %5\$s", 'iso-blog' ),
		$name,
		$email,
		$topic,
		$message,
		$page_id ? get_permalink( $page_id ) : home_url( '/' )
	);
	$headers = [ 'Reply-To: ' . $name . ' <' . $email . '>' ];

	if ( ! wp_mail( get_option( 'admin_email' ), $subject, $body, $headers ) ) {
		return [
			'ok'      => false,
			'message' => __( 'Your message could not be sent. Please try again later.', 'iso-blog' ),
			'errors'  => [],
		];
	}

	set_transient( $throttle_key, $sent + 1, 10 * MINUTE_IN_SECONDS );

	return [
		'ok'      => true,
		'message' => __( 'Thanks! Your message was sent. We will reply by email.', 'iso-blog' ),
		'errors'  => [],
	];
}

/**
 * POST iso-blog/v1/contact: AJAX contact form.
 */
function iso_blog_rest_contact( $request ) {
	$params = $request->get_body_params();
	$result = iso_blog_process_contact( is_array( $params ) ? wp_unslash( $params ) : [] );
	return new WP_REST_Response( $result, $result['ok'] ? 200 : 422 );
}

/**
 * Contact form without JavaScript: POST to admin-post.php, then redirect back.
 */
function iso_blog_handle_contact_post() {
	$nonce = isset( $_POST['iso_blog_contact_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['iso_blog_contact_nonce'] ) ) : '';
	$back  = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	if ( ! wp_verify_nonce( $nonce, 'iso_blog_contact' ) ) {
		wp_safe_redirect( add_query_arg( 'contact', 'expired', $back ) );
		exit;
	}
	$fields = [];
	foreach ( [ 'name', 'email', 'topic', 'message', 'website', 'page_id' ] as $key ) {
		$fields[ $key ] = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
	}
	$result = iso_blog_process_contact( $fields );
	wp_safe_redirect( add_query_arg( 'contact', $result['ok'] ? 'sent' : 'error', $back ) . '#contact-form' );
	exit;
}

/**
 * POST iso-blog/v1/view: record one view of a published post.
 */
function iso_blog_rest_view( $request ) {
	if ( ! iso_blog_view_request_allowed( $request ) ) {
		return new WP_REST_Response( [ 'counted' => false ], 403 );
	}
	$post_id = absint( $request->get_param( 'id' ) );
	if ( ! $post_id || 'post' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
		return new WP_REST_Response( [ 'counted' => false ], 404 );
	}
	$rate = iso_blog_view_sample_rate();
	if ( $rate > 1 && 1 !== wp_rand( 1, $rate ) ) {
		return new WP_REST_Response( [ 'counted' => false ], 200 );
	}
	if ( wp_using_ext_object_cache() ) {
		$key = md5( iso_blog_client_hash() . '|' . $post_id );
		if ( ! wp_cache_add( $key, 1, 'iso_blog_views', 12 * HOUR_IN_SECONDS ) ) {
			return new WP_REST_Response( [ 'counted' => false ], 200 );
		}
	}
	iso_blog_record_view( $post_id, $rate );
	return new WP_REST_Response( [ 'counted' => true ], 200 );
}

/**
 * Fresh wp_rest nonce for forms on cached pages (admin-ajax, so the cookie
 * identifies the real user; a REST request without a nonce is treated as
 * logged out). Called by the comment and contact scripts only after a
 * "session expired" response, then the submission is retried once.
 */
function iso_blog_ajax_refresh_nonce() {
	nocache_headers();
	wp_send_json_success( [ 'nonce' => wp_create_nonce( 'wp_rest' ) ] );
}
