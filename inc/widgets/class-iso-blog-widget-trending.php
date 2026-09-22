<?php
/**
 * Trending widget
 */

/**
 * Trending widget.
 */
class Iso_Blog_Widget_Trending extends Iso_Blog_Widget_Base {

	/**
	 * Set up the widget.
	 */
	public function __construct() {
		$this->icon           = 'chart-simple';
		$this->default_title  = __( 'Trending', 'iso-blog' );
		$this->default_number = 5;
		parent::__construct(
			'iso_blog_trending',
			__( 'ISO Blog: Trending', 'iso-blog' ),
			[
				'description'                 => __( 'Most-viewed posts in the last days (most commented until views are recorded).', 'iso-blog' ),
				'customize_selective_refresh' => true,
			]
		);
	}

	/**
	 * Number of days in the window.
	 */
	private function days( $instance ) {
		$days = isset( $instance['days'] ) ? absint( $instance['days'] ) : 30;
		return min( 30, max( 1, $days ? $days : 30 ) );
	}

	/**
	 * Print the widget.
	 */
	public function widget( $args, $instance ) {
		$ids = iso_blog_get_trending_post_ids( $this->number( $instance ), $this->days( $instance ) );
		if ( empty( $ids ) ) {
			return;
		}
		_prime_post_caches( $ids, false, false );
		echo wp_kses_post( $args['before_widget'] );
		$this->print_title( $args, $instance );
		echo '<ol class="text-sm font-medium space-y-2">';
		foreach ( array_values( $ids ) as $rank => $post_id ) {
			printf(
				'<li><a class="tap inline-block py-[.45rem] lg:py-[.1rem] hover:text-isoright" href="%1$s">%2$s %3$s</a></li>',
				esc_url( get_permalink( $post_id ) ),
				esc_html( str_pad( (string) ( $rank + 1 ), 2, '0', STR_PAD_LEFT ) ),
				esc_html( get_the_title( $post_id ) )
			);
		}
		echo '</ol>';
		echo wp_kses_post( $args['after_widget'] );
	}

	/**
	 * Extra field: window in days.
	 */
	protected function extra_fields( $instance ) {
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'days' ) ); ?>"><?php esc_html_e( 'Count views from the last N days:', 'iso-blog' ); ?></label>
			<input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'days' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'days' ) ); ?>" type="number" min="1" max="30" step="1" value="<?php echo esc_attr( (string) $this->days( $instance ) ); ?>">
		</p>
		<?php
	}

	/**
	 * Sanitize settings.
	 */
	public function update( $new_instance, $old_instance ) {
		$instance         = parent::update( $new_instance, $old_instance );
		$instance['days'] = isset( $new_instance['days'] ) ? min( 30, max( 1, absint( $new_instance['days'] ) ) ) : 30;
		return $instance;
	}
}
