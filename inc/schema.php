<?php
/**
 * Schema.org JSON-LD
 */

/**
 * Whether an SEO plugin already outputs structured data.
 */
function iso_blog_seo_plugin_active() {
	$active = defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' ) || defined( 'SEOPRESS_VERSION' );
	/**
	 * Filter whether the theme's JSON-LD is skipped because an SEO plugin handles it.
	 */
	return (bool) apply_filters( 'iso_blog_seo_plugin_active', $active );
}

/**
 * WebSite node with a sitelinks SearchAction.
 */
function iso_blog_schema_website() {
	return [
		'@type'           => 'WebSite',
		'@id'             => home_url( '/#website' ),
		'url'             => home_url( '/' ),
		'name'            => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		'description'     => wp_specialchars_decode( get_bloginfo( 'description' ), ENT_QUOTES ),
		'inLanguage'      => get_bloginfo( 'language' ),
		'potentialAction' => [
			'@type'       => 'SearchAction',
			'target'      => [
				'@type'       => 'EntryPoint',
				'urlTemplate' => home_url( '/?s={search_term_string}' ),
			],
			'query-input' => 'required name=search_term_string',
		],
	];
}

/**
 * Person node for a user.
 */
function iso_blog_schema_person( $user_id ) {
	$node = [
		'@type' => 'Person',
		'@id'   => get_author_posts_url( $user_id ) . '#person',
		'name'  => get_the_author_meta( 'display_name', $user_id ),
		'url'   => get_author_posts_url( $user_id ),
	];
	$bio  = get_the_author_meta( 'description', $user_id );
	if ( '' !== $bio ) {
		$node['description'] = wp_strip_all_tags( $bio );
	}
	$site = get_the_author_meta( 'user_url', $user_id );
	if ( '' !== $site ) {
		$node['sameAs'] = [ esc_url_raw( $site ) ];
	}
	return $node;
}

/**
 * Plain-text description for JSON-LD.
 */
function iso_blog_schema_description( $post ) {
	if ( has_excerpt( $post ) ) {
		return wp_strip_all_tags( $post->post_excerpt );
	}
	return wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 30, '…' );
}

/**
 * BlogPosting (posts) or WebPage (pages) node for the queried post.
 */
function iso_blog_schema_article( $post ) {
	$url  = get_permalink( $post );
	$node = [
		'@type'            => 'post' === $post->post_type ? 'BlogPosting' : 'WebPage',
		'@id'              => $url . '#article',
		'mainEntityOfPage' => $url,
		'url'              => $url,
		'headline'         => wp_strip_all_tags( get_the_title( $post ) ),
		'description'      => iso_blog_schema_description( $post ),
		'datePublished'    => get_post_time( 'c', true, $post ),
		'dateModified'     => get_post_modified_time( 'c', true, $post ),
		'inLanguage'       => get_bloginfo( 'language' ),
		'isPartOf'         => [ '@id' => home_url( '/#website' ) ],
		'author'           => iso_blog_schema_person( (int) $post->post_author ),
		'publisher'        => [
			'@type' => 'Organization',
			'name'  => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'url'   => home_url( '/' ),
		],
	];

	$logo_id = (int) get_theme_mod( 'custom_logo' );
	if ( $logo_id ) {
		$logo = wp_get_attachment_image_url( $logo_id, 'full' );
		if ( $logo ) {
			$node['publisher']['logo'] = [
				'@type' => 'ImageObject',
				'url'   => $logo,
			];
		}
	}

	if ( has_post_thumbnail( $post ) ) {
		$image = wp_get_attachment_image_url( get_post_thumbnail_id( $post ), 'iso-blog-social' );
		if ( $image ) {
			$node['image'] = $image;
		}
	}

	if ( 'post' === $post->post_type ) {
		$category = iso_blog_get_primary_category( $post->ID );
		if ( $category ) {
			$node['articleSection'] = $category->name;
		}
		$tags = get_the_tags( $post->ID );
		if ( is_array( $tags ) ) {
			$node['keywords'] = implode( ', ', wp_list_pluck( $tags, 'name' ) );
		}
		$node['wordCount']    = iso_blog_get_word_count( $post->ID );
		$node['commentCount'] = (int) get_comments_number( $post );
	}

	return $node;
}

/**
 * BreadcrumbList node built from iso_blog_get_breadcrumbs().
 */
function iso_blog_schema_breadcrumbs() {
	if ( is_front_page() || is_home() ) {
		return null;
	}
	$crumbs = iso_blog_get_breadcrumbs();
	if ( is_singular( 'post' ) ) {
		$crumbs[] = [
			'label' => wp_strip_all_tags( get_the_title() ),
			'url'   => '',
		];
	}

	$last     = count( $crumbs ) - 1;
	$elements = [];
	foreach ( $crumbs as $index => $crumb ) {
		if ( '' === $crumb['url'] && $index !== $last ) {
			continue;
		}
		$element = [
			'@type'    => 'ListItem',
			'position' => count( $elements ) + 1,
			'name'     => wp_strip_all_tags( $crumb['label'] ),
		];
		if ( '' !== $crumb['url'] ) {
			$element['item'] = $crumb['url'];
		}
		$elements[] = $element;
	}
	if ( count( $elements ) < 2 ) {
		return null;
	}
	return [
		'@type'           => 'BreadcrumbList',
		'itemListElement' => $elements,
	];
}

/**
 * Print the JSON-LD graph in the document head.
 */
function iso_blog_output_schema() {
	if ( iso_blog_seo_plugin_active() || is_404() ) {
		return;
	}

	$graph = [ iso_blog_schema_website() ];

	if ( is_singular( [ 'post', 'page' ] ) ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post && ! post_password_required( $post ) ) {
			$graph[] = iso_blog_schema_article( $post );
		}
	} elseif ( is_author() ) {
		$graph[] = iso_blog_schema_person( get_queried_object_id() );
	}

	$breadcrumbs = iso_blog_schema_breadcrumbs();
	if ( $breadcrumbs ) {
		$graph[] = $breadcrumbs;
	}

	/**
	 * Filter the JSON-LD graph before output.
	 */
	$graph = apply_filters( 'iso_blog_schema_graph', $graph );
	if ( empty( $graph ) ) {
		return;
	}

	wp_print_inline_script_tag(
		wp_json_encode(
			[
				'@context' => 'https://schema.org',
				'@graph'   => $graph,
			],
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
		),
		[ 'type' => 'application/ld+json' ]
	);
}
