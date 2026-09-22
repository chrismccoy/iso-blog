<?php
/**
 * Shared base for the theme widgets: title with icon, title and number fields.
 */

/**
 * Base widget class.
 */
abstract class Iso_Blog_Widget_Base extends WP_Widget {

	/**
	 * Icon shown before the widget title.
	 */
	protected $icon = 'cube';

	/**
	 * Default title.
	 */
	protected $default_title = '';

	/**
	 * Default number of items (0 = no number field).
	 */
	protected $default_number = 0;

	/**
	 * Print the widget title with its icon.
	 */
	protected function print_title( $args, $instance ) {
		$title = isset( $instance['title'] ) && '' !== $instance['title'] ? $instance['title'] : $this->default_title;
		$title = apply_filters( 'widget_title', $title, $instance, $this->id_base );
		if ( '' === (string) $title ) {
			return;
		}
		echo wp_kses_post( $args['before_title'] );
		iso_blog_icon( $this->icon, 'mr-2' );
		echo esc_html( $title );
		echo wp_kses_post( $args['after_title'] );
	}

	/**
	 * Number of items for the widget.
	 */
	protected function number( $instance ) {
		$number = isset( $instance['number'] ) ? absint( $instance['number'] ) : $this->default_number;
		return min( 20, max( 1, $number ? $number : $this->default_number ) );
	}

	/**
	 * Settings form: title and (optionally) number of items.
	 */
	public function form( $instance ) {
		$title = isset( $instance['title'] ) ? $instance['title'] : $this->default_title;
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title:', 'iso-blog' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<?php if ( $this->default_number ) : ?>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'number' ) ); ?>"><?php esc_html_e( 'Number of items:', 'iso-blog' ); ?></label>
				<input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'number' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'number' ) ); ?>" type="number" min="1" max="20" step="1" value="<?php echo esc_attr( (string) $this->number( $instance ) ); ?>">
			</p>
		<?php endif; ?>
		<?php
		$this->extra_fields( $instance );
		return '';
	}

	/**
	 * Extra settings fields for a subclass.
	 */
	protected function extra_fields( $instance ) {
		unset( $instance );
	}

	/**
	 * Sanitize settings.
	 */
	public function update( $new_instance, $old_instance ) {
		unset( $old_instance );
		$instance          = [];
		$instance['title'] = isset( $new_instance['title'] ) ? sanitize_text_field( $new_instance['title'] ) : '';
		if ( $this->default_number ) {
			$instance['number'] = isset( $new_instance['number'] ) ? min( 20, max( 1, absint( $new_instance['number'] ) ) ) : $this->default_number;
		}
		return $instance;
	}
}
