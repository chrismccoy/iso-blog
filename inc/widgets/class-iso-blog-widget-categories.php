<?php
/**
 * Categories widget
 */

/**
 * Categories widget.
 */
class Iso_Blog_Widget_Categories extends Iso_Blog_Widget_Base {

	/**
	 * Set up the widget.
	 */
	public function __construct() {
		$this->icon           = 'folder-open';
		$this->default_title  = __( 'Categories', 'iso-blog' );
		$this->default_number = 12;
		parent::__construct(
			'iso_blog_categories',
			__( 'ISO Blog: Categories', 'iso-blog' ),
			[
				'description'                 => __( 'Most-used categories with their icons and post counts.', 'iso-blog' ),
				'customize_selective_refresh' => true,
			]
		);
	}

	/**
	 * Print the widget.
	 */
	public function widget( $args, $instance ) {
		$terms = iso_blog_get_top_terms( 'category', $this->number( $instance ), empty( $instance['show_empty'] ) );
		if ( empty( $terms ) ) {
			return;
		}
		usort(
			$terms,
			static function ( $a, $b ) {
				return strcasecmp( $a->name, $b->name );
			}
		);
		$current = is_category() ? get_queried_object_id() : 0;

		echo wp_kses_post( $args['before_widget'] );
		$this->print_title( $args, $instance );
		echo '<ul class="text-sm font-medium space-y-2.5">';
		foreach ( $terms as $term ) {
			$is_current = (int) $term->term_id === (int) $current;
			printf(
				'<li><a class="flex justify-between hover:text-isocta py-[.45rem] lg:py-[.1rem]%1$s" href="%2$s"%3$s><span>%4$s%5$s</span><span class="font-mono text-xs bg-paper px-2 rounded">%6$s</span></a></li>',
				esc_attr( $is_current ? ' text-isocta font-bold' : '' ),
				esc_url( get_term_link( $term ) ),
				$is_current ? ' aria-current="page"' : '',
				iso_blog_get_icon( iso_blog_get_term_icon( $term->term_id ), 'text-isoleft mr-2' ),
				esc_html( $term->name ),
				esc_html( number_format_i18n( (int) $term->count ) )
			);
		}
		echo '</ul>';
		echo wp_kses_post( $args['after_widget'] );
	}

	/**
	 * Extra field: include empty categories.
	 */
	protected function extra_fields( $instance ) {
		?>
		<p>
			<input class="checkbox" type="checkbox" id="<?php echo esc_attr( $this->get_field_id( 'show_empty' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'show_empty' ) ); ?>" value="1" <?php checked( ! empty( $instance['show_empty'] ) ); ?>>
			<label for="<?php echo esc_attr( $this->get_field_id( 'show_empty' ) ); ?>"><?php esc_html_e( 'Show categories without posts', 'iso-blog' ); ?></label>
		</p>
		<?php
	}

	/**
	 * Sanitize settings.
	 */
	public function update( $new_instance, $old_instance ) {
		$instance               = parent::update( $new_instance, $old_instance );
		$instance['show_empty'] = empty( $new_instance['show_empty'] ) ? 0 : 1;
		return $instance;
	}
}
