<?php
/**
 * Callout shortcodes: [note], [pullquote], [checklist], [buttons] and [button].
 */

/**
 * [note type="info|tip|warning|danger" title="..."]Text[/note]
 */
function iso_blog_shortcode_note( $atts, $content = '' ) {
	$atts  = shortcode_atts(
		[
			'type'  => 'info',
			'title' => '',
		],
		$atts,
		'note'
	);
	$types = [
		'info'    => [
			'class' => '[--n:#4A6FE8] [--nb:#EEF2FF] [--nt:#2A4DB5]',
			'icon'  => 'circle-info',
			'title' => __( 'Note', 'iso-blog' ),
		],
		'tip'     => [
			'class' => '[--n:#15803D] [--nb:#F0FDF4] [--nt:#166534]',
			'icon'  => 'lightbulb',
			'title' => __( 'Tip', 'iso-blog' ),
		],
		'warning' => [
			'class' => '[--n:#B45309] [--nb:#FFFBEB] [--nt:#92400E]',
			'icon'  => 'triangle-exclamation',
			'title' => __( 'Warning', 'iso-blog' ),
		],
		'danger'  => [
			'class' => '[--n:#B91C1C] [--nb:#FEF2F2] [--nt:#991B1B]',
			'icon'  => 'circle-xmark',
			'title' => __( 'Important', 'iso-blog' ),
		],
	];
	$type  = array_key_exists( $atts['type'], $types ) ? $atts['type'] : 'info';
	$title = '' !== $atts['title'] ? $atts['title'] : $types[ $type ]['title'];
	$body  = iso_blog_shortcode_paragraphs( iso_blog_shortcode_inner( $content ), 'mx-0 mt-[.15rem] mb-0 leading-[1.6]' );

	return sprintf(
		'<div role="note" data-shortcode="note" class="py-4 px-[1.15rem] mt-6 border-2 border-[color:var(--n)] flex gap-[.9rem] rounded-[12px] bg-[color:var(--nb)] shadow-note %1$s"><span aria-hidden="true" class="w-[32px] h-[32px] shrink-0 rounded-[8px] bg-[color:var(--n)] text-white flex items-center justify-center">%2$s</span><div><strong class="block text-[color:var(--nt)]">%3$s</strong>%4$s</div></div>',
		esc_attr( $types[ $type ]['class'] ),
		iso_blog_get_icon( $types[ $type ]['icon'] ),
		esc_html( $title ),
		wp_kses_post( $body )
	);
}

/**
 * [pullquote cite="..."]Quote[/pullquote]
 */
function iso_blog_shortcode_pullquote( $atts, $content = '' ) {
	$atts  = shortcode_atts( [ 'cite' => '' ], $atts, 'pullquote' );
	$quote = wp_strip_all_tags( iso_blog_shortcode_inner( $content ), true );
	$cite  = '' !== $atts['cite'] ? sprintf( '<cite class="mt-[.6rem] block not-italic text-slate-600 text-[.9375rem]">%s</cite>', esc_html( $atts['cite'] ) ) : '';

	return sprintf(
		'<blockquote data-shortcode="pullquote" class="py-6 px-7 mx-0 mt-10 mb-0 border-l-[6px] border-solid border-l-accleft bg-paper rounded-[0_12px_12px_0]"><p class="m-0 leading-[1.3] font-sans text-[1.5rem] font-extrabold text-slate-900">%1$s</p>%2$s</blockquote>',
		esc_html( $quote ),
		$cite
	);
}

/**
 * [checklist title="What you built"]
 * - First item
 * - Second item
 * [/checklist]
 */
function iso_blog_shortcode_checklist( $atts, $content = '' ) {
	$atts  = shortcode_atts( [ 'title' => '' ], $atts, 'checklist' );
	$items = '';
	foreach ( iso_blog_shortcode_lines( $content ) as $line ) {
		$line = ltrim( $line, "-*• \t" );
		if ( '' === $line ) {
			continue;
		}
		$items .= sprintf(
			'<li class="mt-[.35rem] leading-[1.75] max-w-[68ch] flex gap-[.6rem]">%1$s<span>%2$s</span></li>',
			iso_blog_get_icon( 'square-check', 'mt-[.4em] text-green-700 shrink-0' ),
			wp_kses_post( $line )
		);
	}
	if ( '' === $items ) {
		return '';
	}
	$title = '' !== $atts['title'] ? sprintf( '<p class="leading-[1.75] font-mono uppercase tracking-[.04em] text-[12px] font-bold text-green-800">%s</p>', esc_html( $atts['title'] ) ) : '';

	return sprintf(
		'<div data-shortcode="checklist" class="py-[1.15rem] px-[1.4rem] mt-6 border-2 border-green-700 bg-white rounded-[12px] shadow-checklist">%1$s<ul class="p-0 mx-0 mt-2 mb-0 list-none">%2$s</ul></div>',
		$title,
		$items
	);
}

/**
 * [buttons][button ...]...[/button][/buttons]: a row of buttons.
 */
function iso_blog_shortcode_buttons( $atts, $content = '' ) {
	unset( $atts );
	$inner = iso_blog_shortcode_inner( $content );
	$inner = str_ireplace( [ '<p>', '</p>', '<br />', '<br>' ], '', $inner );
	if ( '' === trim( $inner ) ) {
		return '';
	}
	return '<div data-shortcode="buttons" class="mt-6 flex flex-wrap gap-[.8rem] items-center">' . $inner . '</div>';
}

/**
 * [button url="..." style="primary|secondary|ghost" icon="cube" new_tab="no"]Label[/button]
 */
function iso_blog_shortcode_button( $atts, $content = '' ) {
	$atts   = shortcode_atts(
		[
			'url'     => '',
			'style'   => 'primary',
			'icon'    => '',
			'new_tab' => 'no',
		],
		$atts,
		'button'
	);
	$label  = wp_strip_all_tags( iso_blog_shortcode_inner( $content ), true );
	$base   = 'py-[.55rem] px-[1.05rem] border-2 inline-flex items-center gap-2 rounded-[8px] font-[650] text-[.9375rem] whitespace-nowrap motion-safe:[transition:transform_.15s,_box-shadow_.15s] active:[transform:translate(-2px,2px)] active:shadow-none';
	$styles = [
		'primary'   => 'border-isoright bg-isoright text-white shadow-iso-press motion-safe:hover:[transform:translate(1px,-1px)]',
		'secondary' => 'border-isoright bg-white text-isoright shadow-page-num motion-safe:hover:[transform:translate(1px,-1px)]',
		'ghost'     => 'border-transparent text-isoright underline underline-offset-[3px]',
	];
	$style  = array_key_exists( $atts['style'], $styles ) ? $atts['style'] : 'primary';
	if ( '' === $atts['url'] || '' === $label ) {
		return '';
	}
	$new_tab = 'yes' === $atts['new_tab'];

	return sprintf(
		'<a class="%1$s" href="%2$s"%3$s>%4$s%5$s</a>',
		esc_attr( $base . ' ' . $styles[ $style ] ),
		esc_url( $atts['url'] ),
		$new_tab ? ' target="_blank" rel="noopener noreferrer"' : '',
		'' !== $atts['icon'] ? iso_blog_get_icon( sanitize_key( $atts['icon'] ) ) : '',
		esc_html( $label )
	);
}
