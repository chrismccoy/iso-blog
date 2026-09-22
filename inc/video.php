<?php
/**
 * Re-skin core [video] with the custom player.
 */

/**
 * Render [video] with the theme's player skin.
 */
function iso_blog_video_shortcode_override( $output, $attr, $content, $instance ) {
	unset( $content, $instance );
	if ( is_feed() || is_admin() ) {
		return $output;
	}

	$attr    = is_array( $attr ) ? $attr : [];
	$sources = [];
	$types   = [
		'webm' => 'video/webm',
		'mp4'  => 'video/mp4',
		'm4v'  => 'video/mp4',
		'ogv'  => 'video/ogg',
		'mov'  => 'video/quicktime',
	];
	foreach ( $types as $key => $mime ) {
		if ( ! empty( $attr[ $key ] ) ) {
			$sources[] = [ $attr[ $key ], $mime ];
		}
	}
	if ( ! empty( $attr['src'] ) ) {
		$type      = wp_check_filetype( (string) wp_parse_url( $attr['src'], PHP_URL_PATH ), wp_get_mime_types() );
		$sources[] = [ $attr['src'], $type['type'] ? $type['type'] : 'video/mp4' ];
	}
	if ( empty( $sources ) ) {
		return $output;
	}

	$poster  = ! empty( $attr['poster'] ) ? $attr['poster'] : get_template_directory_uri() . '/assets/images/video-poster.svg';
	$caption = isset( $attr['caption'] ) ? trim( (string) $attr['caption'] ) : '';
	$loop    = ! empty( $attr['loop'] ) && 'off' !== $attr['loop'] ? ' loop' : '';
	$muted   = ! empty( $attr['muted'] ) && 'false' !== $attr['muted'] ? ' muted' : '';

	$source_html = '';
	foreach ( $sources as $source ) {
		$source_html .= sprintf( '<source src="%1$s" type="%2$s">', esc_url( $source[0] ), esc_attr( $source[1] ) );
	}

	$ctrl     = 'tap min-w-[32px] h-[36px] rounded-[6px] inline-flex items-center justify-center text-white shrink-0 hover:bg-white/[.16] min-[561px]:min-w-[36px]';
	$range    = '[-webkit-appearance:none] appearance-none h-[28px] [background:linear-gradient(to_right,#fff_var(--p,0%),rgba(255,255,255,.3)_var(--p,0%))_center_/_100%_6px_no-repeat] rounded-[3px] cursor-pointer [&::-webkit-slider-thumb]:border-2 [&::-webkit-slider-thumb]:border-accleft [&::-webkit-slider-thumb]:[-webkit-appearance:none] [&::-webkit-slider-thumb]:w-[14px] [&::-webkit-slider-thumb]:h-[14px] [&::-webkit-slider-thumb]:rounded-[3px] [&::-webkit-slider-thumb]:bg-white [&::-webkit-slider-thumb]:[transform:rotate(45deg)] [&::-moz-range-thumb]:border-2 [&::-moz-range-thumb]:border-accleft [&::-moz-range-thumb]:w-[12px] [&::-moz-range-thumb]:h-[12px] [&::-moz-range-thumb]:rounded-[3px] [&::-moz-range-thumb]:bg-white [&::-moz-range-thumb]:[transform:rotate(45deg)]';
	$kbd      = '<kbd class="py-[.05em] px-[.4em] border border-b-[3px] border-isoright font-mono text-[length:max(12px,.8em)] rounded-[5px] bg-white whitespace-nowrap">%s</kbd>';
	$keyboard = sprintf(
		esc_html__( 'Keyboard: %1$s play or pause, %2$s %3$s skip 5 seconds, %4$s mute, %5$s full screen.', 'iso-blog' ),
		sprintf( $kbd, esc_html__( 'Space', 'iso-blog' ) ),
		sprintf( $kbd, '←' ),
		sprintf( $kbd, '→' ),
		sprintf( $kbd, 'M' ),
		sprintf( $kbd, 'F' )
	);

	wp_enqueue_script( 'iso-blog-video' );
	wp_localize_script(
		'iso-blog-video',
		'isoBlogVideo',
		[
			'play'           => __( 'Play', 'iso-blog' ),
			'pause'          => __( 'Pause', 'iso-blog' ),
			'mute'           => __( 'Mute', 'iso-blog' ),
			'unmute'         => __( 'Unmute', 'iso-blog' ),
			'fullscreen'     => __( 'Full screen', 'iso-blog' ),
			'exitFullscreen' => __( 'Exit full screen', 'iso-blog' ),
			'icons'          => [
				'play'        => iso_blog_get_icon( 'play' ),
				'pause'       => iso_blog_get_icon( 'pause' ),
				'volumeHigh'  => iso_blog_get_icon( 'volume-high' ),
				'volumeLow'   => iso_blog_get_icon( 'volume-low' ),
				'volumeXmark' => iso_blog_get_icon( 'volume-xmark' ),
				'expand'      => iso_blog_get_icon( 'expand' ),
				'compress'    => iso_blog_get_icon( 'compress' ),
			],
		]
	);

	$html  = '<figure data-shortcode="video" class="mx-0 mt-6">';
	$html .= '<div class="sc-video border-2 border-isoright rounded-[12px] overflow-hidden bg-[#101a3f] shadow-iso-card [&:fullscreen]:border-0 [&:fullscreen]:rounded-none [&:fullscreen]:flex [&:fullscreen]:flex-col [&:fullscreen]:justify-center" tabindex="-1">';
	$html .= '<div class="relative">';
	$html .= sprintf(
		'<video class="block w-full aspect-video bg-[#101a3f] cursor-pointer object-contain" controls playsinline preload="metadata" poster="%1$s"%2$s%3$s>%4$s</video>',
		esc_url( $poster ),
		$loop,
		$muted,
		$source_html
	);
	$html .= sprintf(
		'<button type="button" data-play hidden aria-label="%1$s" class="-mt-[42px] -ml-[42px] border-2 border-isoright absolute left-1/2 top-1/2 w-[84px] h-[84px] rounded-[18px] bg-white text-isoright text-[28px] shadow-iso-btn-hover [&:not([hidden])]:flex items-center justify-center motion-safe:[transition:transform_.15s,_opacity_.2s] motion-safe:hover:[transform:translate(2px,-2px)] [.sc-video.is-playing_&]:opacity-0 [.sc-video.is-playing_&]:pointer-events-none">%2$s</button>',
		esc_attr__( 'Play video', 'iso-blog' ),
		iso_blog_get_icon( 'play', 'ml-[4px]' )
	);
	$html .= '</div>';
	$html .= '<div data-bar hidden class="p-[.4rem] [&:not([hidden])]:flex items-center gap-[.2rem] bg-isoright text-white min-[561px]:py-[.45rem] min-[561px]:px-[.6rem] min-[561px]:gap-[.4rem]">';
	$html .= sprintf( '<button type="button" data-toggle aria-label="%1$s" class="%2$s">%3$s</button>', esc_attr__( 'Play', 'iso-blog' ), esc_attr( $ctrl ), iso_blog_get_icon( 'play' ) );
	$html .= '<span class="p-0 font-mono text-[12px] tabular-nums whitespace-nowrap min-[561px]:px-1 min-[561px]:text-[13px]"><span data-cur>0:00</span> / <span data-dur>0:00</span></span>';
	$html .= sprintf( '<input type="range" data-seek min="0" max="1000" value="0" step="1" aria-label="%1$s" class="%2$s flex-1 min-w-0">', esc_attr__( 'Seek', 'iso-blog' ), esc_attr( $range ) );
	$html .= sprintf( '<button type="button" data-mute aria-label="%1$s" class="%2$s">%3$s</button>', esc_attr__( 'Mute', 'iso-blog' ), esc_attr( $ctrl ), iso_blog_get_icon( 'volume-high' ) );
	$html .= sprintf( '<input type="range" data-vol min="0" max="1" step="0.05" value="1" aria-label="%1$s" class="%2$s w-[80px] hidden [--p:100%%] min-[561px]:inline-block">', esc_attr__( 'Volume', 'iso-blog' ), esc_attr( $range ) );
	$html .= sprintf( '<button type="button" data-speed aria-label="%1$s" class="%2$s px-[.4rem] !hidden min-[561px]:!inline-flex font-bold tabular-nums">1×</button>', esc_attr__( 'Playback speed', 'iso-blog' ), esc_attr( $ctrl ) );
	$html .= sprintf( '<button type="button" data-fs aria-label="%1$s" class="%2$s">%3$s</button>', esc_attr__( 'Full screen', 'iso-blog' ), esc_attr( $ctrl ), iso_blog_get_icon( 'expand' ) );
	$html .= '</div></div>';
	$html .= '<figcaption class="mt-3 text-[.875rem] text-slate-600 leading-[1.6]">';
	if ( '' !== $caption ) {
		$html .= esc_html( $caption ) . ' ';
	}
	$html .= $keyboard . '</figcaption></figure>';

	return $html;
}

/**
 * Wrap video embeds (YouTube, Vimeo and similar) in a 16:9 box that fills the column.
 */
function iso_blog_responsive_embed( $html, $url ) {
	if ( is_feed() || false === stripos( (string) $html, '<iframe' ) ) {
		return $html;
	}
	$host = strtolower( (string) wp_parse_url( (string) $url, PHP_URL_HOST ) );
	/**
	 * Filter the hosts whose embeds are shown as 16:9 video.
	 */
	$hosts = (array) apply_filters( 'iso_blog_video_embed_hosts', [ 'youtube.com', 'youtu.be', 'vimeo.com', 'dailymotion.com', 'dai.ly', 'videopress.com', 'wordpress.tv', 'ted.com' ] );
	foreach ( $hosts as $video_host ) {
		if ( $host === $video_host || str_ends_with( $host, '.' . $video_host ) ) {
			return '<div class="mt-6 aspect-video [&_iframe]:block [&_iframe]:w-full [&_iframe]:h-full">' . $html . '</div>';
		}
	}
	return $html;
}
