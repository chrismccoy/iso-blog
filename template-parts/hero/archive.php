<?php
/**
 * Archive hero
 */

global $wp_locale;

$iso_blog_year  = (int) get_query_var( 'year' );
$iso_blog_month = (int) get_query_var( 'monthnum' );
$iso_blog_day   = (int) get_query_var( 'day' );
$iso_blog_found = (int) $GLOBALS['wp_query']->found_posts;
$iso_blog_btn   = 'px-4 py-2 text-sm bg-isocta text-white rounded-[8px] shadow-iso-btn font-semibold inline-flex items-center whitespace-nowrap motion-safe:hover:[transform:translate(2px,-2px)] hover:shadow-iso-btn-hover';
$iso_blog_off   = 'w-auto px-4 text-sm text-slate-500 border-slate-300 border-2 h-[40px] flex items-center justify-center rounded-[8px] font-mono font-bold bg-white';
$iso_blog_panel = ( is_month() || is_day() ) && $iso_blog_year && $iso_blog_month;
$iso_blog_label = __( 'Archive', 'iso-blog' );
$iso_blog_icon  = 'box-archive';
$iso_blog_title = wp_strip_all_tags( get_the_archive_title() );
$iso_blog_intro = '';
$iso_blog_prev  = null;
$iso_blog_next  = null;
$iso_blog_cal   = null;

if ( is_day() ) {
	$iso_blog_label = __( 'Daily archive', 'iso-blog' );
	$iso_blog_title = get_the_date( get_option( 'date_format' ) );
} elseif ( is_month() ) {
	$iso_blog_label = __( 'Monthly archive', 'iso-blog' );
	$iso_blog_title = get_the_date( _x( 'F Y', 'monthly archive title format', 'iso-blog' ) );
} elseif ( is_year() ) {
	$iso_blog_label = __( 'Yearly archive', 'iso-blog' );
	$iso_blog_title = get_the_date( _x( 'Y', 'yearly archive title format', 'iso-blog' ) );
} elseif ( is_author() ) {
	$iso_blog_label = __( 'Author', 'iso-blog' );
	$iso_blog_icon  = 'user';
	$iso_blog_title = get_the_author_meta( 'display_name', get_queried_object_id() );
	$iso_blog_intro = get_the_author_meta( 'description', get_queried_object_id() );
}

if ( $iso_blog_panel ) {
	$iso_blog_cal  = iso_blog_get_month_calendar( $iso_blog_year, $iso_blog_month );
	$iso_blog_prev = iso_blog_get_adjacent_archive_month( $iso_blog_year, $iso_blog_month, 'prev' );
	$iso_blog_next = iso_blog_get_adjacent_archive_month( $iso_blog_year, $iso_blog_month, 'next' );
}
?>
<section class="max-w-7xl mx-auto px-6 pt-8" aria-labelledby="page-title">
	<div class="overflow-hidden grid md:grid-cols-[1fr_auto] border-2 border-isoright bg-white rounded-[12px] shadow-iso-card">
		<div class="p-6 md:p-8 bg-white">
			<?php iso_blog_breadcrumbs( 'light' ); ?>
			<p class="inline-block mt-5 pb-[8px] mb-[12px] border-b-2 border-dashed border-b-indigo-200 font-mono text-[12px] uppercase text-isoright font-bold">
				<?php iso_blog_icon( $iso_blog_icon, 'mr-2' ); ?><?php echo esc_html( $iso_blog_label ); ?>
			</p>
			<h1 id="page-title" class="font-bold tracking-tight text-4xl md:text-5xl"><?php echo esc_html( $iso_blog_title ); ?></h1>
			<p class="text-slate-600 mt-3 max-w-md">
				<?php
				if ( '' !== $iso_blog_intro ) {
					echo esc_html( $iso_blog_intro );
				} elseif ( $iso_blog_panel && is_month() ) {
					$iso_blog_days = count( $iso_blog_cal['counts'] );
					printf(
						esc_html( _n( '%1$s post across %2$s publishing days. Pick a highlighted day to see only its posts.', '%1$s posts across %2$s publishing days. Pick a highlighted day to see only its posts.', $iso_blog_found, 'iso-blog' ) ),
						esc_html( number_format_i18n( $iso_blog_found ) ),
						esc_html( number_format_i18n( $iso_blog_days ) )
					);
				} else {
					printf(
						esc_html( _n( '%s post in this archive.', '%s posts in this archive.', $iso_blog_found, 'iso-blog' ) ),
						esc_html( number_format_i18n( $iso_blog_found ) )
					);
				}
				?>
			</p>

			<?php if ( $iso_blog_panel ) : ?>
				<?php
				$iso_blog_prev_label = $wp_locale->get_month( $iso_blog_month > 1 ? $iso_blog_month - 1 : 12 ) . ' ' . ( $iso_blog_month > 1 ? $iso_blog_year : $iso_blog_year - 1 );
				$iso_blog_next_label = $wp_locale->get_month( $iso_blog_month < 12 ? $iso_blog_month + 1 : 1 ) . ' ' . ( $iso_blog_month < 12 ? $iso_blog_year : $iso_blog_year + 1 );
				?>
				<div class="flex flex-wrap gap-3 mt-6">
					<?php if ( $iso_blog_prev ) : ?>
						<a class="<?php echo esc_attr( $iso_blog_btn ); ?>" href="<?php echo esc_url( get_month_link( $iso_blog_prev['year'], $iso_blog_prev['month'] ) ); ?>">
							<?php iso_blog_icon( 'arrow-left', 'mr-2' ); ?><?php echo esc_html( $wp_locale->get_month( $iso_blog_prev['month'] ) . ' ' . $iso_blog_prev['year'] ); ?>
						</a>
					<?php else : ?>
						<span aria-disabled="true" class="<?php echo esc_attr( $iso_blog_off ); ?>"><?php echo esc_html( $iso_blog_prev_label ); ?></span>
					<?php endif; ?>
					<?php if ( $iso_blog_next ) : ?>
						<a class="<?php echo esc_attr( $iso_blog_btn ); ?>" href="<?php echo esc_url( get_month_link( $iso_blog_next['year'], $iso_blog_next['month'] ) ); ?>">
							<?php echo esc_html( $wp_locale->get_month( $iso_blog_next['month'] ) . ' ' . $iso_blog_next['year'] ); ?><?php iso_blog_icon( 'arrow-right', 'ml-2' ); ?>
						</a>
					<?php else : ?>
						<span aria-disabled="true" class="<?php echo esc_attr( $iso_blog_off ); ?>"><?php echo esc_html( $iso_blog_next_label ); ?></span>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>

		<?php if ( $iso_blog_panel ) : ?>
			<div class="bg-isocta p-6 md:p-8 border-t-2 md:border-t-0 md:border-l-2 border-isoright">
				<p class="font-mono text-xs uppercase text-white font-bold mb-3">
					<?php iso_blog_icon( 'calendar', 'mr-2' ); ?><?php echo esc_html( $wp_locale->get_month_abbrev( $wp_locale->get_month( $iso_blog_month ) ) . ' ' . $iso_blog_year ); ?>
				</p>
				<div class="grid grid-cols-7 gap-1.5" role="group" aria-label="<?php echo esc_attr( $wp_locale->get_month( $iso_blog_month ) . ' ' . $iso_blog_year ); ?>">
					<?php
					$iso_blog_start = (int) get_option( 'start_of_week', 1 );
					for ( $iso_blog_i = 0; $iso_blog_i < 7; $iso_blog_i++ ) {
						$iso_blog_weekday = $wp_locale->get_weekday( ( $iso_blog_start + $iso_blog_i ) % 7 );
						printf(
							'<span aria-hidden="true" class="text-white font-bold w-9 h-9 flex items-center justify-center rounded-[8px] font-mono text-[13px]">%s</span>',
							esc_html( $wp_locale->get_weekday_initial( $iso_blog_weekday ) )
						);
					}
					for ( $iso_blog_i = 0; $iso_blog_i < $iso_blog_cal['offset']; $iso_blog_i++ ) {
						echo '<span></span>';
					}
					for ( $iso_blog_d = 1; $iso_blog_d <= $iso_blog_cal['days']; $iso_blog_d++ ) {
						$iso_blog_count   = isset( $iso_blog_cal['counts'][ $iso_blog_d ] ) ? (int) $iso_blog_cal['counts'][ $iso_blog_d ] : 0;
						$iso_blog_is_this = is_day() && $iso_blog_d === $iso_blog_day;
						if ( $iso_blog_count > 0 ) {
							printf(
								'<a aria-label="%1$s"%2$s class="tap %3$s font-bold w-9 h-9 flex items-center justify-center rounded-[8px] font-mono text-[13px] shadow-page-num" href="%4$s">%5$s</a>',
								esc_attr(
									sprintf(
										_n( '%1$s, %2$s post', '%1$s, %2$s posts', $iso_blog_count, 'iso-blog' ),
										$wp_locale->get_month( $iso_blog_month ) . ' ' . $iso_blog_d,
										number_format_i18n( $iso_blog_count )
									)
								),
								$iso_blog_is_this ? ' aria-current="date"' : '',
								esc_attr( $iso_blog_is_this ? 'bg-accleft text-white' : 'bg-white text-isoright' ),
								esc_url( get_day_link( $iso_blog_year, $iso_blog_month, $iso_blog_d ) ),
								esc_html( number_format_i18n( $iso_blog_d ) )
							);
						} else {
							printf(
								'<span class="text-white w-9 h-9 flex items-center justify-center rounded-[8px] font-mono text-[13px]">%s</span>',
								esc_html( number_format_i18n( $iso_blog_d ) )
							);
						}
					}
					?>
				</div>
			</div>
		<?php endif; ?>
	</div>
</section>
