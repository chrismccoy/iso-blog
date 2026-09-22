<?php
/**
 * Code shortcodes: [code], [tabs] + [tab], and colour [swatches] + [swatch].
 */

/**
 * Header bar and wrapper classes shared by [code] and [tabs].
 */
function iso_blog_code_classes() {
	return [
		'wrap' => 'sc-code mt-6 border-2 border-isoright rounded-[12px] overflow-hidden shadow-iso-card bg-codebg',
		'head' => 'py-[.4rem] pr-[.45rem] pl-4 flex items-center gap-3 bg-isoright text-white text-[.875rem]',
		'pre'  => 'py-4 px-0 m-0 overflow-x-auto text-mist font-mono text-[.875rem] leading-[1.7] [counter-reset:ln] focus-visible:outline-offset-[-3px]',
		'copy' => 'sc-copy tap py-[.3rem] px-3 text-[.8125rem] font-[650] rounded-[5px] bg-white text-isoright hover:bg-paper',
	];
}

/**
 * [code lang="css" file="cube.css"]...[/code]
 */
function iso_blog_shortcode_code( $atts, $content = '' ) {
	$atts    = shortcode_atts(
		[
			'lang' => '',
			'file' => '',
		],
		$atts,
		'code'
	);
	$classes = iso_blog_code_classes();
	$lang    = sanitize_key( $atts['lang'] );
	$head    = '';
	if ( '' !== $atts['file'] ) {
		$head .= '<span>' . iso_blog_get_icon( 'file-code', 'mr-[.3rem] opacity-[.8]' ) . esc_html( $atts['file'] ) . '</span>';
	}
	if ( '' !== $lang ) {
		$head .= '<span class="ml-auto font-mono text-[12px] opacity-[.8]">' . esc_html( strtoupper( $lang ) ) . '</span>';
	}
	$head .= sprintf(
		'<button type="button" class="%1$s%2$s">%3$s</button>',
		esc_attr( $classes['copy'] ),
		'' === $lang ? ' ml-auto' : '',
		esc_html__( 'Copy', 'iso-blog' )
	);

	wp_enqueue_script( 'iso-blog-code' );

	return sprintf(
		'<div data-shortcode="code" class="%1$s"><div class="%2$s">%3$s</div><pre class="%4$s" tabindex="0"><code>%5$s</code></pre></div>',
		esc_attr( $classes['wrap'] ),
		esc_attr( $classes['head'] ),
		$head,
		esc_attr( $classes['pre'] ),
		iso_blog_highlight_code( $content, $lang )
	);
}

/**
 * Collector for [tab] items inside the [tabs] being rendered.
 */
function iso_blog_tabs_collector( $item = null ) {
	static $tabs = [];
	if ( null === $item ) {
		$collected = $tabs;
		$tabs      = [];
		return $collected;
	}
	$tabs[] = $item;
	return [];
}

/**
 * [tab title="HTML" lang="html"]...[/tab] - only valid inside [tabs].
 */
function iso_blog_shortcode_tab( $atts, $content = '' ) {
	$atts = shortcode_atts(
		[
			'title' => '',
			'lang'  => '',
		],
		$atts,
		'tab'
	);
	iso_blog_tabs_collector(
		[
			'title' => '' !== $atts['title'] ? $atts['title'] : strtoupper( $atts['lang'] ),
			'lang'  => sanitize_key( $atts['lang'] ),
			'code'  => $content,
		]
	);
	return '';
}

/**
 * [tabs label="Component files"][tab ...]...[/tab][/tabs]
 */
function iso_blog_shortcode_tabs( $atts, $content = '' ) {
	$atts = shortcode_atts( [ 'label' => __( 'Code files', 'iso-blog' ) ], $atts, 'tabs' );
	iso_blog_tabs_collector();
	do_shortcode( $content );
	$tabs = iso_blog_tabs_collector();
	if ( empty( $tabs ) ) {
		return '';
	}

	$classes = iso_blog_code_classes();
	$prefix  = wp_unique_id( 'iso-tabs-' );
	$buttons = '';
	$panels  = '';
	foreach ( $tabs as $i => $tab ) {
		$tab_id   = $prefix . '-tab-' . $i;
		$panel_id = $prefix . '-panel-' . $i;
		$selected = 0 === $i;
		$buttons .= sprintf(
			'<button type="button" role="tab" id="%1$s" aria-controls="%2$s" aria-selected="%3$s"%4$s class="tap py-[.35rem] px-[.85rem] rounded-[5px] font-[650] text-[.875rem] text-mist hover:bg-white/[.14] aria-selected:bg-white aria-selected:text-isoright">%5$s</button>',
			esc_attr( $tab_id ),
			esc_attr( $panel_id ),
			$selected ? 'true' : 'false',
			$selected ? '' : ' tabindex="-1"',
			esc_html( $tab['title'] )
		);
		$panels  .= sprintf(
			'<pre role="tabpanel" id="%1$s" aria-labelledby="%2$s" tabindex="0"%3$s class="%4$s"><code>%5$s</code></pre>',
			esc_attr( $panel_id ),
			esc_attr( $tab_id ),
			$selected ? '' : ' hidden',
			esc_attr( $classes['pre'] ),
			iso_blog_highlight_code( $tab['code'], $tab['lang'] )
		);
	}

	wp_enqueue_script( 'iso-blog-code' );

	return sprintf(
		'<div data-shortcode="tabs" class="sc-tabs %1$s"><div class="%2$s"><div role="tablist" aria-label="%3$s" class="flex gap-1">%4$s</div><button type="button" class="%5$s ml-auto">%6$s</button></div>%7$s</div>',
		esc_attr( $classes['wrap'] ),
		esc_attr( $classes['head'] ),
		esc_attr( $atts['label'] ),
		$buttons,
		esc_attr( $classes['copy'] ),
		esc_html__( 'Copy', 'iso-blog' ),
		$panels
	);
}

/**
 * [swatches][swatch color="#7C9DFF" name="Top"][/swatches]
 */
function iso_blog_shortcode_swatches( $atts, $content = '' ) {
	unset( $atts );
	$inner = str_ireplace( [ '<p>', '</p>', '<br />', '<br>' ], '', iso_blog_shortcode_inner( $content ) );
	if ( '' === trim( $inner ) ) {
		return '';
	}
	wp_enqueue_script( 'iso-blog-code' );
	return '<div data-shortcode="swatches" class="mt-6 grid grid-cols-[repeat(auto-fit,minmax(130px,1fr))] gap-[.9rem]">' . $inner . '</div>';
}

/**
 * [swatch color="#7C9DFF" name="Top"] - a colour chip that copies its value.
 */
function iso_blog_shortcode_swatch( $atts ) {
	$atts  = shortcode_atts(
		[
			'color' => '',
			'name'  => '',
		],
		$atts,
		'swatch'
	);
	$color = sanitize_hex_color( $atts['color'] );
	if ( ! $color ) {
		return '';
	}
	$label = '' !== $atts['name'] ? $atts['name'] : strtoupper( $color );

	return sprintf(
		'<button type="button" data-copy="%1$s" aria-label="%2$s" class="border-2 border-isoright text-left rounded-[12px] overflow-hidden bg-white shadow-page-num motion-safe:[transition:transform_.15s] motion-safe:hover:[transform:translate(1px,-1px)]"><span class="border-b-2 border-b-isoright block h-[60px]" style="background-color:%1$s"></span><span class="py-2 px-3 flex flex-col text-[.875rem] leading-[1.4]"><strong>%3$s</strong><code class="font-mono text-[.8125rem] text-slate-600">%4$s</code></span></button>',
		esc_attr( strtoupper( $color ) ),
		esc_attr( sprintf( __( 'Copy %1$s (%2$s)', 'iso-blog' ), $label, strtoupper( $color ) ) ),
		esc_html( $label ),
		esc_html( strtoupper( $color ) )
	);
}
