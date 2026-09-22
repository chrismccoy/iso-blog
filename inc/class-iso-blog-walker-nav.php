<?php
/**
 * Navigation walker
 */

/**
 * Walker for the primary and footer menus.
 */
class Iso_Blog_Walker_Nav extends Walker_Nav_Menu {

	/**
	 * Link classes for a menu variant.
	 */
	public static function link_classes( $variant ) {
		if ( 'footer' === $variant ) {
			return 'tap block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-paper hover:text-isoright';
		}
		$base = 'block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-paper hover:text-isoright aria-[current=page]:bg-isocta aria-[current=page]:text-white aria-[current=page]:shadow-page-num';
		return 'mobile' === $variant ? $base . ' py-3 text-base' : $base;
	}

	/**
	 * Sub-menus are not part of the design; no wrapper is printed.
	 */
	public function start_lvl( &$output, $depth = 0, $args = null ) {
		unset( $output, $depth, $args );
	}

	/**
	 * Sub-menus are not part of the design; no wrapper is printed.
	 */
	public function end_lvl( &$output, $depth = 0, $args = null ) {
		unset( $output, $depth, $args );
	}

	/**
	 * Start a menu item: <li><a class="..." href="...">.
	 */
	public function start_el( &$output, $data_object, $depth = 0, $args = null, $current_object_id = 0 ) {
		unset( $current_object_id );
		$item    = $data_object;
		$variant = ( $args && isset( $args->iso_blog_variant ) ) ? $args->iso_blog_variant : 'desktop';

		$atts           = [];
		$atts['href']   = ! empty( $item->url ) ? $item->url : '';
		$atts['target'] = ! empty( $item->target ) ? $item->target : '';
		$atts['rel']    = ! empty( $item->xfn ) ? $item->xfn : '';
		$atts['title']  = ! empty( $item->attr_title ) ? $item->attr_title : '';
		if ( '_blank' === $atts['target'] && '' === $atts['rel'] ) {
			$atts['rel'] = 'noopener';
		}
		if ( ! empty( $item->current ) ) {
			$atts['aria-current'] = 'page';
		}
		$atts['class'] = self::link_classes( $variant );

		$atts = apply_filters( 'nav_menu_link_attributes', $atts, $item, $args, $depth );

		$attributes = '';
		foreach ( $atts as $name => $value ) {
			if ( is_scalar( $value ) && '' !== (string) $value ) {
				$value       = 'href' === $name ? esc_url( $value ) : esc_attr( $value );
				$attributes .= ' ' . esc_attr( $name ) . '="' . $value . '"';
			}
		}

		$title = apply_filters( 'the_title', $item->title, $item->ID );
		$title = apply_filters( 'nav_menu_item_title', $title, $item, $args, $depth );

		$output .= '<li><a' . $attributes . '>' . wp_kses_post( $title ) . '</a>';
	}

	/**
	 * End a menu item.
	 */
	public function end_el( &$output, $data_object, $depth = 0, $args = null ) {
		unset( $data_object, $depth, $args );
		$output .= '</li>';
	}
}
