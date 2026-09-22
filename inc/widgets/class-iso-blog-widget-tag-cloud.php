<?php
/**
 * Tag cloud widget
 */

/**
 * Tag cloud widget.
 */
class Iso_Blog_Widget_Tag_Cloud extends Iso_Blog_Widget_Base {

	/**
	 * Set up the widget.
	 */
	public function __construct() {
		$this->icon           = 'tags';
		$this->default_title  = __( 'Tag Cloud', 'iso-blog' );
		$this->default_number = 8;
		parent::__construct(
			'iso_blog_tag_cloud',
			__( 'ISO Blog: Tag cloud', 'iso-blog' ),
			[
				'description'                 => __( 'Tags as chips, with the two most-used tags highlighted.', 'iso-blog' ),
				'customize_selective_refresh' => true,
			]
		);
	}

	/**
	 * Print the widget.
	 */
	public function widget( $args, $instance ) {
		$terms = iso_blog_get_top_terms( 'post_tag', $this->number( $instance ) );
		if ( empty( $terms ) ) {
			return;
		}
		usort(
			$terms,
			static function ( $a, $b ) {
				return strcasecmp( $a->name, $b->name );
			}
		);
		$hot     = iso_blog_get_hot_tag_ids();
		$current = is_tag() ? get_queried_object_id() : 0;
		$styles  = [
			'tap px-2 bg-isotop text-slate-900 rounded border border-isoright py-[.4rem] lg:py-1',
			'tap px-2 bg-acctop text-violet-950 rounded border border-isoright py-[.4rem] lg:py-1',
		];
		$normal  = 'tap px-2 bg-paper rounded border border-isotop py-[.4rem] lg:py-1 hover:border-isoright hover:text-isoright';

		echo wp_kses_post( $args['before_widget'] );
		$this->print_title( $args, $instance );
		echo '<div class="flex flex-wrap gap-2 font-mono text-xs uppercase">';
		foreach ( $terms as $term ) {
			$rank       = array_search( (int) $term->term_id, $hot, true );
			$class      = false === $rank ? $normal : $styles[ $rank ];
			$is_current = (int) $term->term_id === (int) $current;
			if ( $is_current ) {
				$class .= ' outline outline-2 outline-offset-2 outline-accleft';
			}
			printf(
				'<a class="%1$s" href="%2$s"%3$s>%4$s</a>',
				esc_attr( $class ),
				esc_url( get_term_link( $term ) ),
				$is_current ? ' aria-current="page"' : '',
				esc_html( $term->name )
			);
		}
		echo '</div>';
		echo wp_kses_post( $args['after_widget'] );
	}
}
