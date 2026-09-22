<?php
/**
 * On this page: heading IDs and an automatic table of contents for posts.
 */

/**
 * Add heading IDs and prepend the contents box.
 */
function iso_blog_add_toc( $content ) {
	if ( is_feed() || ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	$items = [];
	$used  = [];

	$content = preg_replace_callback(
		'/<h2(\s[^>]*)?>(.*?)<\/h2>/is',
		static function ( $h2 ) use ( &$items, &$used ) {
			$attributes = isset( $h2[1] ) ? $h2[1] : '';
			$inner      = $h2[2];
			$text       = trim( wp_strip_all_tags( $inner ) );
			if ( '' === $text ) {
				return $h2[0];
			}

			if ( preg_match( '/\sid=(["\'])(.*?)\1/i', $attributes, $id_match ) ) {
				$id = $id_match[2];
			} else {
				$base = sanitize_title( $text );
				$base = '' === $base ? 'section' : $base;
				$id   = $base;
				$n    = 2;
				while ( in_array( $id, $used, true ) ) {
					$id = $base . '-' . $n;
					++$n;
				}
				$attributes .= ' id="' . esc_attr( $id ) . '"';
			}
			$used[]  = $id;
			$items[] = [
				'id'   => $id,
				'text' => $text,
			];
			return '<h2' . $attributes . '>' . $inner . '</h2>';
		},
		$content
	);

	/**
	 * Filter the minimum number of h2 headings needed to show "On this page".
	 */
	$minimum = (int) apply_filters( 'iso_blog_toc_minimum_headings', 2 );
	if ( count( $items ) < $minimum ) {
		return $content;
	}

	return iso_blog_get_toc_markup( $items ) . $content;
}

/**
 * Build the On this page box
 */
function iso_blog_get_toc_markup( $items ) {
	$title_id = wp_unique_id( 'toc-title-' );
	$list     = '';
	foreach ( $items as $item ) {
		$list .= sprintf(
			'<li class="mx-0 mt-0 mb-[.45rem] leading-normal max-w-[68ch] break-inside-avoid marker:text-isoleft marker:font-bold"><a class="tap py-[.35rem] text-slate-900 font-medium no-underline underline-offset-[3px] hover:text-isoright hover:underline" href="#%1$s">%2$s</a></li>',
			esc_attr( $item['id'] ),
			esc_html( $item['text'] )
		);
	}
	return sprintf(
		'<nav aria-labelledby="%1$s" class="sc-toc py-5 px-6 border-2 border-isoright bg-paper rounded-[12px] shadow-page-num"><p id="%1$s" class="leading-[1.75] font-mono uppercase tracking-[.04em] text-[12px] font-bold text-isoright">%2$s</p><ol class="pl-[1.4rem] mx-0 mt-[.6rem] mb-0 columns-1 gap-x-10 list-decimal min-[561px]:columns-2">%3$s</ol></nav>',
		esc_attr( $title_id ),
		esc_html__( 'On this page', 'iso-blog' ),
		$list
	);
}
