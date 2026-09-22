<?php
/**
 * Comment walker
 */

/**
 * Walker for wp_list_comments().
 */
class Iso_Blog_Walker_Comment extends Walker_Comment {

	/**
	 * Start the list of replies.
	 */
	public function start_lvl( &$output, $depth = 0, $args = [] ) {
		unset( $depth, $args );
		$GLOBALS['comment_depth'] = $GLOBALS['comment_depth'] + 1;
		$output                  .= '<ol class="children p-0 mx-0 mt-2 mb-0 list-none [grid-column:2]">';
	}

	/**
	 * End the list of replies.
	 */
	public function end_lvl( &$output, $depth = 0, $args = [] ) {
		unset( $depth, $args );
		$GLOBALS['comment_depth'] = $GLOBALS['comment_depth'] - 1;
		$output                  .= '</ol>';
	}

	/**
	 * Start one comment: <li> plus the comment card.
	 */
	public function start_el( &$output, $data_object, $depth = 0, $args = [], $current_object_id = 0 ) {
		unset( $current_object_id );
		$comment = $data_object;
		++$depth;
		$GLOBALS['comment_depth'] = $depth;
		$GLOBALS['comment']       = $comment;

		$output .= self::render( $comment, $depth, $args );
	}

	/**
	 * End one comment.
	 */
	public function end_el( &$output, $data_object, $depth = 0, $args = [] ) {
		unset( $data_object, $depth, $args );
		$output .= '</li>';
	}

	/**
	 * Render the opening <li> and the comment card (used by the walker and the REST endpoint).
	 */
	public static function render( $comment, $depth, $args ) {
		$top_level = 1 === (int) $depth;
		$classes   = $top_level
			? 'py-4 px-0 border-t border-t-indigo-200 grid grid-cols-[auto_1fr] gap-y-1 gap-x-4 first:border-t-0 first:pt-0'
			: 'pt-3 pr-0 pb-0 pl-4 border-l-[3px] border-l-indigo-200 grid grid-cols-[auto_1fr] gap-y-1 gap-x-4';
		$li        = sprintf(
			'<li id="comment-%1$d" class="%2$s">',
			(int) $comment->comment_ID,
			esc_attr( implode( ' ', get_comment_class( $classes, $comment ) ) )
		);

		$type = get_comment_type( $comment );
		if ( ( 'pingback' === $type || 'trackback' === $type ) ) {
			return $li . sprintf(
				'<span aria-hidden="true" class="w-[40px] h-[40px] rounded-[10px] bg-paper text-isoright flex items-center justify-center">%1$s</span><p class="text-[.875rem] text-slate-600 leading-[1.65]">%2$s %3$s</p>',
				iso_blog_get_icon( 'link' ),
				esc_html__( 'Mentioned in', 'iso-blog' ),
				wp_kses_post( get_comment_author_link( $comment ) )
			);
		}

		$name   = get_comment_author( $comment );
		$seed   = $comment->user_id ? (int) $comment->user_id : strtolower( (string) $comment->comment_author_email );
		$avatar = sprintf(
			'<span aria-hidden="true" class="w-[40px] h-[40px] rounded-[10px] text-white font-extrabold flex items-center justify-center %1$s">%2$s</span>',
			esc_attr( iso_blog_get_avatar_color( $seed ) ),
			esc_html( iso_blog_get_initial( $name ) )
		);

		if ( $comment->user_id ) {
			$author_url = get_author_posts_url( (int) $comment->user_id );
			$rel        = '';
		} else {
			$author_url = (string) get_comment_author_url( $comment );
			$rel        = ' rel="external nofollow ugc"';
		}
		$name_html = '' !== $author_url && 'http://' !== $author_url
			? sprintf( '<a class="tap py-[.35rem] font-bold text-slate-900 text-[.9375rem] hover:text-isoright hover:underline" href="%1$s"%2$s>%3$s</a>', esc_url( $author_url ), $rel, esc_html( $name ) )
			: sprintf( '<span class="font-bold text-slate-900 text-[.9375rem]">%s</span>', esc_html( $name ) );

		$post  = get_post( $comment->comment_post_ID );
		$badge = ( $post && $comment->user_id && (int) $comment->user_id === (int) $post->post_author )
			? '<span class="py-[.05rem] px-[.4rem] text-[.75rem] font-bold rounded-[4px] bg-isoright text-white">' . esc_html__( 'Author', 'iso-blog' ) . '</span>'
			: '';
		$time  = sprintf(
			'<time datetime="%1$s">%2$s</time>',
			esc_attr( get_comment_date( 'c', $comment ) ),
			esc_html(
				sprintf(
					__( '%1$s at %2$s', 'iso-blog' ),
					get_comment_date( _x( 'M j, Y', 'card date format', 'iso-blog' ), $comment ),
					get_comment_date( get_option( 'time_format' ), $comment )
				)
			)
		);
		$pending = '0' === (string) $comment->comment_approved
			? '<p class="text-[.875rem] text-amber-700 font-semibold">' . esc_html__( 'Your comment is awaiting moderation.', 'iso-blog' ) . '</p>'
			: '';

		$text = apply_filters( 'comment_text', get_comment_text( $comment ), $comment, $args );

		$reply = '';
		if ( '1' === (string) $comment->comment_approved ) {
			$reply         = (string) get_comment_reply_link(
				[
					'add_below'  => 'comment',
					'depth'      => (int) $depth,
					'max_depth'  => isset( $args['max_depth'] ) ? (int) $args['max_depth'] : (int) get_option( 'thread_comments_depth' ),
					'reply_text' => esc_html( sprintf( __( 'Reply to %s', 'iso-blog' ), $name ) ),
				],
				$comment
			);
			$reply_classes = 'comment-reply-link c-reply tap py-[.35rem] mt-[.35rem] inline-block text-[.875rem] font-[650] text-isoright hover:underline';
			$reply         = str_replace(
				[ 'class="comment-reply-link"', "class='comment-reply-link'" ],
				'class="' . esc_attr( $reply_classes ) . '"',
				$reply
			);
		}

		return $li . $avatar . sprintf(
			'<div><p class="text-[.875rem] text-slate-600 flex flex-wrap gap-y-1 gap-x-[.6rem] items-center leading-[1.65]">%1$s%2$s%3$s</p>%4$s<div class="leading-[1.65] [&_p]:mt-2 [&>p:first-child]:mt-0 [&_a]:text-isoright [&_a]:underline">%5$s</div>%6$s</div>',
			$name_html,
			$badge,
			$time,
			$pending,
			wp_kses_post( $text ),
			wp_kses_post( $reply )
		);
	}
}
