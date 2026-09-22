<?php
/**
 * Custom Markup for [gallery]
 *
 */

/**
 * Whether a gallery was printed on this request (the lightbox dialog is then added).
 */
function iso_blog_gallery_used( $set = null ) {
	static $used = false;
	if ( true === $set ) {
		$used = true;
	}
	return $used;
}

/**
 * Attachment IDs for a gallery shortcode.
 */
function iso_blog_gallery_ids( $attr, $post_id ) {
	if ( ! empty( $attr['ids'] ) ) {
		$ids = wp_parse_id_list( $attr['ids'] );
	} elseif ( ! empty( $attr['include'] ) ) {
		$ids = wp_parse_id_list( $attr['include'] );
	} else {
		$ids = get_posts(
			[
				'post_parent'    => $post_id,
				'post_type'      => 'attachment',
				'post_mime_type' => 'image',
				'post_status'    => 'inherit',
				'orderby'        => 'menu_order ID',
				'order'          => 'ASC',
				'fields'         => 'ids',
				'posts_per_page' => 100,
				'no_found_rows'  => true,
			]
		);
	}
	$ids = array_values( array_filter( array_map( 'absint', (array) $ids ) ) );
	if ( empty( $ids ) ) {
		return [];
	}
	_prime_post_caches( $ids, false, true );
	return array_values(
		array_filter(
			$ids,
			static function ( $id ) {
				return $id && wp_attachment_is_image( $id );
			}
		)
	);
}

/**
 * Key that identifies one gallery of a post (its images and title).
 */
function iso_blog_gallery_zip_key( $ids, $title ) {
	return md5( implode( ',', array_map( 'absint', $ids ) ) . '|' . $title );
}

/**
 * Stored ZIP for a gallery, read from post meta (no file system access).
 */
function iso_blog_get_stored_gallery_zip( $post_id, $ids, $title ) {
	$zips = get_post_meta( $post_id, '_iso_blog_gallery_zips', true );
	$key  = iso_blog_gallery_zip_key( $ids, $title );
	if ( ! is_array( $zips ) || empty( $zips[ $key ]['url'] ) ) {
		return null;
	}
	return [
		'url'  => (string) $zips[ $key ]['url'],
		'size' => (int) $zips[ $key ]['size'],
		'name' => (string) $zips[ $key ]['name'],
	];
}

/**
 * Build (if the file does not exist yet) the ZIP of a gallery's original files.
 */
function iso_blog_build_gallery_zip( $ids, $title ) {
	if ( empty( $ids ) || ! class_exists( 'ZipArchive' ) ) {
		return null;
	}

	$files = [];
	$sig   = '';
	foreach ( $ids as $id ) {
		$file = get_attached_file( $id );
		if ( $file && file_exists( $file ) ) {
			$files[ $id ] = $file;
			$sig         .= $id . ':' . filemtime( $file ) . '|';
		}
	}
	if ( empty( $files ) ) {
		return null;
	}

	$uploads = wp_upload_dir();
	if ( ! empty( $uploads['error'] ) ) {
		return null;
	}
	$dir  = trailingslashit( $uploads['basedir'] ) . 'iso-blog-zips';
	$url  = trailingslashit( $uploads['baseurl'] ) . 'iso-blog-zips';
	$slug = sanitize_title( $title );
	$slug = '' === $slug ? 'gallery' : $slug;
	$name = $slug . '-' . substr( md5( $sig ), 0, 10 ) . '.zip';
	$path = $dir . '/' . $name;

	if ( ! file_exists( $path ) ) {
		if ( ! wp_mkdir_p( $dir ) ) {
			return null;
		}
		if ( ! file_exists( $dir . '/index.html' ) ) {
			file_put_contents( $dir . '/index.html', '' );
		}
		$tmp = $path . '.' . wp_generate_password( 6, false ) . '.tmp';
		$zip = new ZipArchive();
		if ( true !== $zip->open( $tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
			return null;
		}
		$used = [];
		foreach ( $files as $file ) {
			$entry = wp_basename( $file );
			$n     = 2;
			while ( isset( $used[ $entry ] ) ) {
				$entry = pathinfo( $file, PATHINFO_FILENAME ) . '-' . $n . '.' . pathinfo( $file, PATHINFO_EXTENSION );
				++$n;
			}
			$used[ $entry ] = true;
			$zip->addFile( $file, $slug . '/' . $entry );
		}
		$zip->close();
		if ( ! file_exists( $tmp ) || ! rename( $tmp, $path ) ) {
			return null;
		}
	}

	return [
		'url'  => $url . '/' . $name,
		'size' => (int) filesize( $path ),
		'name' => $slug . '.zip',
	];
}

/**
 * Queue a ZIP build for a post (runs on the next WP-Cron tick, not in this request).
 */
function iso_blog_schedule_gallery_zips( $post_id ) {
	if ( ! class_exists( 'ZipArchive' ) || wp_next_scheduled( 'iso_blog_build_gallery_zips', [ (int) $post_id ] ) ) {
		return;
	}
	wp_schedule_single_event( time(), 'iso_blog_build_gallery_zips', [ (int) $post_id ] );
}

/**
 * Queue ZIP builds when a published post with a gallery is saved.
 */
function iso_blog_warm_gallery_zips( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
		return;
	}
	if ( ! has_shortcode( (string) get_post_field( 'post_content', $post_id ), 'gallery' ) ) {
		return;
	}
	iso_blog_schedule_gallery_zips( $post_id );
}

/**
 * WP-Cron job: build every gallery ZIP of a post and store the results in post meta.
 */
function iso_blog_build_gallery_zips( $post_id ) {
	$post_id = absint( $post_id );
	$lock    = 'iso_blog_zip_lock_' . $post_id;
	if ( ! add_option( $lock, time(), '', false ) ) {
		if ( time() - (int) get_option( $lock ) < 15 * MINUTE_IN_SECONDS ) {
			return;
		}
		update_option( $lock, time(), false );
	}

	try {
		$content = (string) get_post_field( 'post_content', $post_id );
		$zips    = [];
		if ( has_shortcode( $content, 'gallery' ) && preg_match_all( '/' . get_shortcode_regex( [ 'gallery' ] ) . '/', $content, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $match ) {
				$attr = shortcode_parse_atts( $match[3] );
				$attr = is_array( $attr ) ? $attr : [];
				if ( ( isset( $attr['zip'] ) && 'no' === $attr['zip'] ) || ( isset( $attr['shell'] ) && 'no' === $attr['shell'] ) ) {
					continue;
				}
				$gallery_post = isset( $attr['id'] ) ? absint( $attr['id'] ) : $post_id;
				$ids          = iso_blog_gallery_ids( $attr, $gallery_post );
				$title        = iso_blog_gallery_title( $attr );
				$zip          = iso_blog_build_gallery_zip( $ids, $title );
				if ( $zip ) {
					$zips[ iso_blog_gallery_zip_key( $ids, $title ) ] = $zip;
				}
			}
		}
		$previous = get_post_meta( $post_id, '_iso_blog_gallery_zips', true );
		update_post_meta( $post_id, '_iso_blog_gallery_zips', array_merge( [ '_checked' => time() ], $zips ) );
		iso_blog_delete_orphan_zips( is_array( $previous ) ? $previous : [], $zips, $post_id );
	} finally {
		delete_option( $lock );
	}
}

/**
 * Delete ZIP files a post no longer uses (old image versions, removed galleries),
 * unless another post's gallery still points at the same file.
 */
function iso_blog_delete_orphan_zips( $previous, $current, $post_id ) {
	global $wpdb;
	$keep = wp_list_pluck( array_filter( $current, 'is_array' ), 'url' );
	$dir  = trailingslashit( wp_upload_dir()['basedir'] ) . 'iso-blog-zips/';
	foreach ( array_filter( $previous, 'is_array' ) as $old ) {
		if ( empty( $old['url'] ) || in_array( $old['url'], $keep, true ) ) {
			continue;
		}
		$file = wp_basename( (string) $old['url'] );
		$used = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_iso_blog_gallery_zips' AND post_id <> %d AND meta_value LIKE %s",
				$post_id,
				'%' . $wpdb->esc_like( $file ) . '%'
			)
		);
		if ( 0 === $used && '.zip' === substr( $file, -4 ) && file_exists( $dir . $file ) ) {
			wp_delete_file( $dir . $file );
		}
	}
}

/**
 * Delete a post's gallery ZIPs when the post is deleted (files another post uses are kept).
 */
function iso_blog_delete_post_gallery_zips( $post_id ) {
	$zips = get_post_meta( $post_id, '_iso_blog_gallery_zips', true );
	if ( is_array( $zips ) ) {
		iso_blog_delete_orphan_zips( $zips, [], (int) $post_id );
	}
}

/**
 * Gallery title from shortcode attributes.
 */
function iso_blog_gallery_title( $attr ) {
	return isset( $attr['title'] ) && '' !== trim( $attr['title'] ) ? $attr['title'] : __( 'Gallery', 'iso-blog' );
}

/**
 * Render [gallery] as the gallery shell, or as the plain grid with shell="no".
 */
function iso_blog_post_gallery( $output, $attr, $instance ) {
	if ( is_feed() ) {
		return $output;
	}
	$attr    = is_array( $attr ) ? $attr : [];
	$post_id = isset( $attr['id'] ) ? absint( $attr['id'] ) : get_the_ID();
	$ids     = iso_blog_gallery_ids( $attr, (int) $post_id );
	if ( empty( $ids ) ) {
		return $output;
	}

	$title   = iso_blog_gallery_title( $attr );
	$columns = isset( $attr['columns'] ) ? min( 4, max( 2, absint( $attr['columns'] ) ) ) : 3;
	$grid    = [
		2 => 'grid-cols-2',
		3 => 'grid-cols-2 min-[561px]:grid-cols-3',
		4 => 'grid-cols-2 min-[641px]:grid-cols-4',
	];
	$shell   = ! isset( $attr['shell'] ) || 'no' !== $attr['shell'];
	$zip     = null;
	if ( $shell && ( ! isset( $attr['zip'] ) || 'no' !== $attr['zip'] ) ) {
		$owner = get_the_ID() ? (int) get_the_ID() : (int) $post_id;
		$zip   = iso_blog_get_stored_gallery_zip( $owner, $ids, $title );
		if ( ! $zip && '' === get_post_meta( $owner, '_iso_blog_gallery_zips', true ) && 'publish' === get_post_status( $owner ) ) {
			iso_blog_schedule_gallery_zips( $owner );
		}
	}

	$types = [];
	$sizes = [];
	foreach ( $ids as $id ) {
		$mime    = (string) get_post_mime_type( $id );
		$types[] = strtoupper( str_replace( [ 'image/', '+xml', 'jpeg' ], [ '', '', 'jpg' ], $mime ) );
		$meta    = wp_get_attachment_metadata( $id );
		$sizes[] = ( isset( $meta['width'], $meta['height'] ) ) ? $meta['width'] . ' × ' . $meta['height'] : '';
	}
	$types  = array_values( array_unique( $types ) );
	$sizes  = array_values( array_unique( $sizes ) );
	$format = implode( ', ', $types );
	if ( 1 === count( $types ) && 1 === count( $sizes ) && '' !== $sizes[0] ) {
		$format .= ', ' . $sizes[0];
	}

	$title_id = 'gallery-title-' . (int) $instance . '-' . wp_unique_id();
	$figures  = '';
	foreach ( $ids as $i => $id ) {
		$caption  = trim( (string) wp_get_attachment_caption( $id ) );
		$alt      = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
		$label    = '' !== $caption ? $caption : ( '' !== $alt ? $alt : get_the_title( $id ) );
		$figures .= sprintf(
			'<figure class="m-0"><a href="%1$s" data-full="%1$s" data-caption="%2$s" aria-label="%3$s" class="border-2 border-isoright block w-full aspect-square rounded-[10px] overflow-hidden shadow-page-num bg-white motion-safe:[transition:transform_.15s] motion-safe:hover:[transform:translate(1px,-1px)]">%4$s</a>%5$s</figure>',
			esc_url( (string) wp_get_attachment_image_url( $id, 'large' ) ),
			esc_attr( $label ),
			esc_attr( sprintf( __( 'Open image %1$d: %2$s', 'iso-blog' ), $i + 1, $label ) ),
			wp_get_attachment_image(
				$id,
				'iso-blog-gallery',
				false,
				[
					'class'   => 'w-full h-full object-cover block',
					'loading' => 'lazy',
					'alt'     => $alt,
				]
			),
			'' !== $caption ? '<figcaption class="mt-[.45rem] text-[.8125rem] text-slate-600 leading-[1.35]">' . esc_html( $caption ) . '</figcaption>' : ''
		);
	}

	$count = count( $ids );
	$head  = sprintf(
		'<div><h3 id="%1$s" class="m-0 font-bold text-[1.0625rem] font-sans">%2$s</h3><p class="mx-0 mt-[.2rem] mb-0 leading-[1.75] flex flex-wrap items-center gap-x-[.9rem] gap-y-1 text-[.875rem] text-slate-600">%3$s<span class="font-bold text-slate-900">%4$s</span><span>%5$s</span></p></div>',
		esc_attr( $title_id ),
		esc_html( $title ),
		iso_blog_get_icon( 'images', 'text-isoleft' ),
		esc_html( sprintf( _n( '%s image', '%s images', $count, 'iso-blog' ), number_format_i18n( $count ) ) ),
		esc_html( $format )
	);
	if ( $zip ) {
		$head .= sprintf(
			'<a class="py-[.55rem] px-[1.05rem] border-2 border-isoright justify-center inline-flex items-center gap-2 rounded-[8px] font-[650] text-[.9375rem] whitespace-nowrap bg-isoright text-white shadow-iso-press motion-safe:[transition:transform_.15s,_box-shadow_.15s] motion-safe:hover:[transform:translate(1px,-1px)] active:[transform:translate(-2px,2px)] active:shadow-none" href="%1$s" download="%2$s">%3$s%4$s <span class="font-medium opacity-[.8]">%5$s</span></a>',
			esc_url( $zip['url'] ),
			esc_attr( $zip['name'] ),
			iso_blog_get_icon( 'file-zipper' ),
			esc_html__( 'Download ZIP', 'iso-blog' ),
			esc_html( size_format( $zip['size'] ) )
		);
	}

	wp_enqueue_script( 'iso-blog-lightbox' );
	wp_localize_script(
		'iso-blog-lightbox',
		'isoBlogLightbox',
		[
			'count' => __( '%1$s of %2$s', 'iso-blog' ),
		]
	);
	iso_blog_gallery_used( true );

	if ( ! $shell ) {
		return sprintf(
			'<div data-shortcode="gallery" class="sc-gallery mt-6 grid %1$s gap-y-4 gap-x-[.9rem]">%2$s</div>',
			esc_attr( $grid[ $columns ] ),
			$figures
		);
	}

	return sprintf(
		'<section data-shortcode="gallery" aria-labelledby="%1$s" class="mt-6 border-2 border-isoright rounded-[12px] bg-white shadow-iso-card overflow-hidden"><header class="py-4 px-[1.15rem] border-b-2 border-dashed border-b-indigo-200 flex flex-col gap-[.9rem] bg-paper min-[561px]:flex-row min-[561px]:items-center min-[561px]:justify-between">%2$s</header><div class="sc-gallery p-[1.15rem] grid %3$s gap-y-4 gap-x-[.9rem]">%4$s</div></section>',
		esc_attr( $title_id ),
		$head,
		esc_attr( $grid[ $columns ] ),
		$figures
	);
}

/**
 * Print the shared lightbox dialog once, when a gallery was shown.
 */
function iso_blog_print_lightbox() {
	if ( ! iso_blog_gallery_used() ) {
		return;
	}
	$btn = 'w-[42px] h-[42px] rounded-[8px] bg-white text-isoright inline-flex items-center justify-center shadow-iso-step';
	?>
	<dialog class="sc-lightbox p-0 border-0 bg-transparent w-[min(92vw,860px)] max-w-none max-h-none overflow-visible backdrop:bg-[rgba(16,26,63,.88)]" aria-label="<?php esc_attr_e( 'Image viewer', 'iso-blog' ); ?>">
		<img src="" alt="" class="border-2 border-white block w-full max-h-[78vh] object-contain rounded-[12px] bg-white">
		<div class="mt-3 flex items-center gap-[.6rem] text-white">
			<button type="button" data-prev class="<?php echo esc_attr( $btn ); ?>" aria-label="<?php esc_attr_e( 'Previous image', 'iso-blog' ); ?>"><?php iso_blog_icon( 'chevron-left' ); ?></button>
			<p class="cap m-0 flex-1 font-semibold" aria-live="polite"></p>
			<span class="count tabular-nums text-[.875rem]"></span>
			<button type="button" data-next class="<?php echo esc_attr( $btn ); ?>" aria-label="<?php esc_attr_e( 'Next image', 'iso-blog' ); ?>"><?php iso_blog_icon( 'chevron-right' ); ?></button>
			<button type="button" data-close class="<?php echo esc_attr( $btn ); ?>" aria-label="<?php esc_attr_e( 'Close', 'iso-blog' ); ?>"><?php iso_blog_icon( 'xmark' ); ?></button>
		</div>
	</dialog>
	<?php
}
