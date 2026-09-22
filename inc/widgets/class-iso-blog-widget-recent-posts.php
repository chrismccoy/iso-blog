<?php
/**
 * Recent posts widget
 */

/**
 * Recent posts widget.
 */
class Iso_Blog_Widget_Recent_Posts extends Iso_Blog_Widget_Base {

	/**
	 * Set up the widget.
	 */
	public function __construct() {
		$this->icon           = 'fire';
		$this->default_title  = __( 'Recent Posts', 'iso-blog' );
		$this->default_number = 6;
		parent::__construct(
			'iso_blog_recent_posts',
			__( 'ISO Blog: Recent posts', 'iso-blog' ),
			[
				'description'                 => __( 'Latest posts with coloured isometric thumbnails.', 'iso-blog' ),
				'customize_selective_refresh' => true,
			]
		);
	}

	/**
	 * Print the widget.
	 */
	public function widget( $args, $instance ) {
		$query = new WP_Query(
			[
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'posts_per_page'      => $this->number( $instance ),
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			]
		);
		if ( ! $query->have_posts() ) {
			return;
		}
		$link = 'tap py-[.3rem] inline-block lg:py-[.1rem] hover:text-isoright';

		echo wp_kses_post( $args['before_widget'] );
		$this->print_title( $args, $instance );
		echo '<div class="space-y-4">';
		$index = 0;
		while ( $query->have_posts() ) {
			$query->the_post();
			$category = iso_blog_get_primary_category();
			$tags     = get_the_tags();
			$icon     = $category ? iso_blog_get_term_icon( $category->term_id ) : 'cube';
			?>
			<div class="flex gap-3">
				<a class="<?php echo esc_attr( iso_blog_get_recent_thumb_color( $index ) ); ?> border-2 border-isoright w-[56px] h-[56px] shrink-0 rounded-[10px] flex items-center justify-center overflow-hidden" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
					<?php iso_blog_icon( $icon, 'text-white' ); ?>
				</a>
				<div>
					<a href="<?php the_permalink(); ?>"><h3 class="font-bold text-sm py-[.2rem] hover:text-isoright"><?php the_title(); ?></h3></a>
					<p class="font-mono text-[12px] uppercase text-slate-500">
						<a class="<?php echo esc_attr( $link ); ?>" href="<?php echo esc_url( get_day_link( (int) get_the_date( 'Y' ), (int) get_the_date( 'm' ), (int) get_the_date( 'd' ) ) ); ?>"><?php echo esc_html( get_the_date( _x( 'M d', 'recent posts widget date format', 'iso-blog' ) ) ); ?></a>
						<span aria-hidden="true">•</span>
						<a class="<?php echo esc_attr( $link ); ?>" href="<?php echo esc_url( get_author_posts_url( (int) get_the_author_meta( 'ID' ) ) ); ?>"><?php echo esc_html( get_the_author() ); ?></a>
						<?php if ( ! empty( $tags ) && ! is_wp_error( $tags ) ) : ?>
							<span aria-hidden="true">•</span>
							<a class="<?php echo esc_attr( $link ); ?>" href="<?php echo esc_url( get_tag_link( $tags[0] ) ); ?>"><?php echo esc_html( $tags[0]->name ); ?></a>
						<?php endif; ?>
					</p>
				</div>
			</div>
			<?php
			++$index;
		}
		wp_reset_postdata();
		echo '</div>';
		echo wp_kses_post( $args['after_widget'] );
	}
}
