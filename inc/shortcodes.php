<?php
/**
 * Content block shortcodes
 */

require get_template_directory() . '/inc/shortcodes/callouts.php';
require get_template_directory() . '/inc/shortcodes/code.php';
require get_template_directory() . '/inc/shortcodes/structure.php';

/**
 * Shortcodes that must run before wpautop.
 */
function iso_blog_early_shortcodes() {
	return [
		'code'      => 'iso_blog_shortcode_code',
		'tabs'      => 'iso_blog_shortcode_tabs',
		'tab'       => 'iso_blog_shortcode_tab',
		'table'     => 'iso_blog_shortcode_table',
		'checklist' => 'iso_blog_shortcode_checklist',
	];
}

/**
 * Register all content shortcodes.
 */
function iso_blog_register_shortcodes() {
	$shortcodes = array_merge(
		iso_blog_early_shortcodes(),
		[
			'note'      => 'iso_blog_shortcode_note',
			'pullquote' => 'iso_blog_shortcode_pullquote',
			'buttons'   => 'iso_blog_shortcode_buttons',
			'button'    => 'iso_blog_shortcode_button',
			'swatches'  => 'iso_blog_shortcode_swatches',
			'swatch'    => 'iso_blog_shortcode_swatch',
			'steps'     => 'iso_blog_shortcode_steps',
			'step'      => 'iso_blog_shortcode_step',
			'faq'       => 'iso_blog_shortcode_faq',
			'faq_item'  => 'iso_blog_shortcode_faq_item',
			'download'  => 'iso_blog_shortcode_download',
		]
	);
	foreach ( $shortcodes as $tag => $callback ) {
		add_shortcode( $tag, $callback );
	}
}

/**
 * Run the line based shortcodes before wpautop
 */
function iso_blog_run_early_shortcodes( $content ) {
	global $shortcode_tags;

	$early = iso_blog_early_shortcodes();
	$found = false;
	foreach ( array_keys( $early ) as $tag ) {
		if ( has_shortcode( $content, $tag ) ) {
			$found = true;
			break;
		}
	}
	if ( ! $found ) {
		return $content;
	}

	$original       = $shortcode_tags;
	$shortcode_tags = [];
	foreach ( $early as $tag => $callback ) {
		add_shortcode( $tag, $callback );
	}
	$content        = do_shortcode( $content );
	$shortcode_tags = $original;

	return $content;
}

/**
 * Keep wptexturize away from code shortcodes.
 */
function iso_blog_no_texturize_shortcodes( $shortcodes ) {
	return array_merge( $shortcodes, [ 'code', 'tabs', 'tab', 'table' ] );
}

/**
 * Clean the inner content of an enclosing shortcode after wpautop.
 */
function iso_blog_shortcode_inner( $content ) {
	$content = do_shortcode( shortcode_unautop( trim( (string) $content ) ) );
	$content = preg_replace( '#^(\s*</p>|\s*<br\s*/?>)+#i', '', $content );
	$content = preg_replace( '#(<p>\s*|<br\s*/?>\s*)+$#i', '', $content );
	return trim( (string) $content );
}

/**
 * Wrap text in a paragraph with classes, or add the classes to existing paragraphs.
 */
function iso_blog_shortcode_paragraphs( $html, $classes ) {
	if ( '' === $html ) {
		return '';
	}
	if ( false === stripos( $html, '<p' ) ) {
		return '<p class="' . esc_attr( $classes ) . '">' . $html . '</p>';
	}
	return str_replace( '<p>', '<p class="' . esc_attr( $classes ) . '">', $html );
}

/**
 * Split raw shortcode content into trimmed, non-empty lines.
 */
function iso_blog_shortcode_lines( $content ) {
	$content = str_ireplace( [ '<br />', '<br/>', '<br>', '</p>', '<p>' ], "\n", (string) $content );
	$lines   = array_map( 'trim', explode( "\n", $content ) );
	return array_values(
		array_filter(
			$lines,
			static function ( $line ) {
				return '' !== $line;
			}
		)
	);
}
