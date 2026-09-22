<?php
/**
 * Archives widget: monthly archive links with post counts.
 */

/**
 * Monthly archives widget.
 */
class Iso_Blog_Widget_Archives extends Iso_Blog_Widget_Base {

	/**
	 * Set up the widget.
	 */
	public function __construct() {
		$this->icon           = 'box-archive';
		$this->default_title  = __( 'Archives', 'iso-blog' );
		$this->default_number = 6;
		parent::__construct(
			'iso_blog_archives',
			__( 'ISO Blog: Monthly archives', 'iso-blog' ),
			[
				'description'                 => __( 'Recent months with post counts.', 'iso-blog' ),
				'customize_selective_refresh' => true,
			]
		);
	}

	/**
	 * Print the widget.
	 */
	public function widget( $args, $instance ) {
		global $wp_locale;
		$months = iso_blog_get_archive_months( $this->number( $instance ) );
		if ( empty( $months ) ) {
			return;
		}
		$current_year  = ( is_month() || is_day() ) ? (int) get_query_var( 'year' ) : 0;
		$current_month = ( is_month() || is_day() ) ? (int) get_query_var( 'monthnum' ) : 0;

		echo wp_kses_post( $args['before_widget'] );
		$this->print_title( $args, $instance );
		echo '<ul class="text-sm font-medium space-y-2">';
		foreach ( $months as $month ) {
			$is_current = $month['year'] === $current_year && $month['month'] === $current_month;
			printf(
				'<li><a class="flex justify-between hover:text-isocta py-[.45rem] lg:py-[.1rem]%1$s" href="%2$s"%3$s><span>%4$s%5$s</span><span class="font-mono text-[12px] uppercase text-slate-500">%6$s</span></a></li>',
				esc_attr( $is_current ? ' text-isocta font-bold' : '' ),
				esc_url( get_month_link( $month['year'], $month['month'] ) ),
				$is_current ? ' aria-current="page"' : '',
				iso_blog_get_icon( 'calendar', 'mr-2' ),
				esc_html( $wp_locale->get_month( $month['month'] ) . ' ' . $month['year'] ),
				esc_html( number_format_i18n( $month['count'] ) )
			);
		}
		echo '</ul>';
		echo wp_kses_post( $args['after_widget'] );
	}
}
