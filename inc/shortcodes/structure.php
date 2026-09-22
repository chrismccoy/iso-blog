<?php
/**
 * Structure shortcodes: [steps] + [step], [faq] + [faq_item], [table] and [download].
 */

/**
 * [steps][step title="..."]Text[/step][/steps] - numbered steps.
 */
function iso_blog_shortcode_steps( $atts, $content = '' ) {
	unset( $atts );
	$inner = str_ireplace( [ '<p>', '</p>', '<br />', '<br>' ], '', iso_blog_shortcode_inner( $content ) );
	if ( '' === trim( $inner ) ) {
		return '';
	}
	return '<ol data-shortcode="steps" class="p-0 mt-6 list-none [counter-reset:st] grid gap-[.9rem]">' . $inner . '</ol>';
}

/**
 * [step title="Draw the floor"]Text[/step]
 */
function iso_blog_shortcode_step( $atts, $content = '' ) {
	$atts = shortcode_atts( [ 'title' => '' ], $atts, 'step' );
	$body = iso_blog_shortcode_inner( $content );
	$body = wp_kses(
		$body,
		[
			'a'      => [ 'href' => true ],
			'code'   => [],
			'strong' => [],
			'em'     => [],
			'kbd'    => [],
			'mark'   => [],
			'br'     => [],
		]
	);
	$body = '' === $body ? '' : sprintf( '<p class="mx-0 mt-1 mb-0 leading-[1.75] text-slate-600 [&_code]:py-[.08em] [&_code]:px-[.35em] [&_code]:border [&_code]:border-indigo-200 [&_code]:font-mono [&_code]:text-[.86em] [&_code]:bg-paper [&_code]:rounded-[4px]">%s</p>', $body );

	return sprintf(
		'<li class="py-4 px-[1.15rem] border-2 border-indigo-200 leading-[1.75] [counter-increment:st] grid grid-cols-[auto_1fr] gap-4 items-start rounded-[12px] bg-white before:content-[counter(st)] before:w-[40px] before:h-[40px] before:flex before:items-center before:justify-center before:bg-isoright before:text-white before:font-extrabold before:rounded-[8px] before:shadow-iso-step"><div><h3 class="m-0 font-bold text-[1.0625rem] leading-[1.3]">%1$s</h3>%2$s</div></li>',
		esc_html( $atts['title'] ),
		$body
	);
}

/**
 * [faq][faq_item question="..." open="yes"]Answer[/faq_item][/faq]
 */
function iso_blog_shortcode_faq( $atts, $content = '' ) {
	unset( $atts );
	$inner = iso_blog_shortcode_inner( $content );
	$inner = preg_replace( '#^\s*<p>\s*|\s*</p>\s*$#', '', $inner );
	if ( '' === trim( wp_strip_all_tags( $inner ) ) ) {
		return '';
	}
	return '<div data-shortcode="faq" class="sc-faq mt-6 border-2 border-isoright rounded-[12px] bg-white shadow-page-num overflow-hidden [&>details+details]:border-t [&>details+details]:border-t-indigo-200">' . $inner . '</div>';
}

/**
 * [faq_item question="Can I use this without JavaScript?" open="no"]Answer[/faq_item]
 */
function iso_blog_shortcode_faq_item( $atts, $content = '' ) {
	$atts   = shortcode_atts(
		[
			'question' => '',
			'open'     => 'no',
		],
		$atts,
		'faq_item'
	);
	$answer = iso_blog_shortcode_paragraphs( iso_blog_shortcode_inner( $content ), 'm-0 leading-[1.75]' );

	return sprintf(
		"<details%1\$s><summary class=\"py-[.95rem] px-5 cursor-pointer list-none flex justify-between items-center gap-4 font-[650] [&::-webkit-details-marker]:hidden after:content-['+'] after:w-[28px] after:h-[28px] after:shrink-0 after:flex after:items-center after:justify-center after:rounded-[6px] after:bg-paper after:text-isoright after:font-extrabold after:text-[1.2rem] [details[open]>&]:after:content-['−'] [details[open]>&]:after:bg-isoright [details[open]>&]:after:text-white hover:bg-paper\">%2\$s</summary><div class=\"px-5 pt-0 pb-4 text-slate-600 [&_code]:py-[.08em] [&_code]:px-[.35em] [&_code]:border [&_code]:border-indigo-200 [&_code]:font-mono [&_code]:text-[.86em] [&_code]:bg-paper [&_code]:rounded-[4px]\">%3\$s</div></details>",
		'yes' === $atts['open'] ? ' open' : '',
		esc_html( $atts['question'] ),
		wp_kses_post( $answer )
	);
}

/**
 * [table caption="..." header="yes"]
 * Feature | Chrome | Firefox
 * Custom properties | +49 | +31
 * :has() | +105 | ~121
 * [/table]
 */
function iso_blog_shortcode_table( $atts, $content = '' ) {
	$atts  = shortcode_atts(
		[
			'caption' => '',
			'header'  => 'yes',
		],
		$atts,
		'table'
	);
	$lines = iso_blog_shortcode_lines( $content );
	if ( empty( $lines ) ) {
		return '';
	}

	$cell_base = 'py-[.6rem] px-[.9rem] border-t border-t-indigo-200';
	$head      = '';
	if ( 'yes' === $atts['header'] ) {
		$cells = array_map( 'trim', explode( '|', array_shift( $lines ) ) );
		foreach ( $cells as $cell ) {
			$head .= '<th scope="col" class="py-[.65rem] px-[.9rem] bg-isoright text-white text-left font-[650] whitespace-nowrap">' . esc_html( $cell ) . '</th>';
		}
		$head = '<thead><tr>' . $head . '</tr></thead>';
	}

	$body = '';
	foreach ( $lines as $row_index => $line ) {
		$cells = array_map( 'trim', explode( '|', $line ) );
		$row   = '';
		foreach ( $cells as $col => $cell ) {
			if ( 0 === $col ) {
				$row .= '<th scope="row" class="' . esc_attr( $cell_base ) . ' text-left font-[650]">' . wp_kses_post( $cell ) . '</th>';
				continue;
			}
			$class = $cell_base;
			if ( 0 === strpos( $cell, '+' ) ) {
				$class .= ' text-green-700 font-[650] tabular-nums';
				$cell   = '+' === $cell ? __( 'Yes', 'iso-blog' ) : substr( $cell, 1 );
			} elseif ( 0 === strpos( $cell, '~' ) ) {
				$class .= ' text-amber-700 font-[650] tabular-nums';
				$cell   = '~' === $cell ? __( 'Partial', 'iso-blog' ) : substr( $cell, 1 );
			}
			$row .= '<td class="' . esc_attr( $class ) . '">' . wp_kses_post( $cell ) . '</td>';
		}
		$body .= '<tr' . ( 1 === $row_index % 2 ? ' class="bg-paper"' : '' ) . '>' . $row . '</tr>';
	}

	$caption = '' !== $atts['caption'] ? '<caption class="py-[.65rem] px-[.9rem] border-t border-t-indigo-200 [caption-side:bottom] text-left text-[.8125rem] text-slate-600">' . esc_html( $atts['caption'] ) . '</caption>' : '';

	return '<div data-shortcode="table" class="mt-6 border-2 border-isoright overflow-x-auto rounded-[12px] shadow-page-num bg-white"><table class="w-full [border-collapse:collapse] text-[.9375rem]">' . $caption . $head . '<tbody>' . $body . '</tbody></table></div>';
}

/**
 * [download id="123"] or [download url="..." name="kit.zip" size="48 KB" description="..." label="Download"]
 */
function iso_blog_shortcode_download( $atts ) {
	$atts = shortcode_atts(
		[
			'id'          => 0,
			'url'         => '',
			'name'        => '',
			'size'        => '',
			'description' => '',
			'label'       => __( 'Download', 'iso-blog' ),
		],
		$atts,
		'download'
	);

	$url         = $atts['url'];
	$name        = $atts['name'];
	$size        = $atts['size'];
	$description = $atts['description'];
	$id          = absint( $atts['id'] );

	if ( $id ) {
		$url  = (string) wp_get_attachment_url( $id );
		$file = get_attached_file( $id );
		$name = '' !== $name ? $name : ( $file ? wp_basename( $file ) : get_the_title( $id ) );
		if ( '' === $size ) {
			$meta  = wp_get_attachment_metadata( $id );
			$bytes = is_array( $meta ) && ! empty( $meta['filesize'] ) ? (int) $meta['filesize'] : 0;
			if ( ! $bytes && $file && file_exists( $file ) ) {
				$bytes = (int) filesize( $file );
			}
			$size = $bytes ? size_format( $bytes ) : '';
		}
		if ( '' === $description ) {
			$description = (string) wp_get_attachment_caption( $id );
		}
	}
	if ( '' === $url ) {
		return '';
	}
	if ( '' === $name ) {
		$name = wp_basename( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	}

	$badge   = iso_blog_get_file_badge( $name );
	$details = trim( $description . ( '' !== $size ? ( '' !== $description ? ' ' : '' ) . $size : '' ) );

	return sprintf(
		'<div data-shortcode="download" class="mt-6 py-[.9rem] px-4 border-2 border-isoright flex flex-wrap items-center gap-4 rounded-[12px] bg-white shadow-page-num min-[521px]:flex-nowrap"><span aria-hidden="true" class="w-[46px] h-[54px] rounded-[6px_14px_6px_6px] %1$s text-white flex flex-col items-center justify-center text-[18px] shrink-0">%2$s<small class="mt-[3px] text-[11px] font-extrabold tracking-[.03em]">%3$s</small></span><div class="flex-1 min-w-0 flex flex-col leading-[1.4]"><strong class="[word-break:break-word]">%4$s</strong>%5$s</div><a class="py-[.55rem] px-[1.05rem] border-2 border-isoright w-full justify-center inline-flex items-center gap-2 rounded-[8px] font-[650] text-[.9375rem] whitespace-nowrap bg-isoright text-white shadow-iso-press min-[521px]:w-auto motion-safe:[transition:transform_.15s,_box-shadow_.15s] motion-safe:hover:[transform:translate(1px,-1px)] active:[transform:translate(-2px,2px)] active:shadow-none" href="%6$s" download>%7$s%8$s<span class="sr-only"> %4$s</span></a></div>',
		esc_attr( $badge['color'] ),
		iso_blog_get_icon( $badge['icon'] ),
		esc_html( $badge['label'] ),
		esc_html( $name ),
		'' !== $details ? '<span class="text-slate-600 text-[.875rem]">' . esc_html( $details ) . '</span>' : '',
		esc_url( $url ),
		iso_blog_get_icon( 'download' ),
		esc_html( $atts['label'] )
	);
}
