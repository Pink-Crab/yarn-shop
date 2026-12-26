<?php
/**
 * Shop archive data (the all-yarn page, the range archives and product search): the heading, the live product
 * count, the range links and the "show more" links; and the tile photographs every product tile collection shows.
 *
 * @package Loop_And_Loom
 */

defined( 'ABSPATH' ) || exit;

/** Products on one archive page: four rows of three tiles, as on the Shop board. */
const LOOP_AND_LOOM_SHOP_PER_PAGE = 12;

add_filter( 'loop_shop_per_page', static fn () => LOOP_AND_LOOM_SHOP_PER_PAGE, 20 );

/**
 * The archive heading: the range name, the search words, or "All yarn" for the shop (the header's name for it).
 *
 * @return string Plain text.
 */
function loop_and_loom_shop_title(): string {
	if ( is_search() ) {
		/* translators: %s: search words. */
		return sprintf( __( 'Results for “%s”', 'loop-and-loom' ), get_search_query( false ) );
	}
	$term = get_queried_object();
	return $term instanceof WP_Term ? $term->name : __( 'All yarn', 'loop-and-loom' );
}

/**
 * The listing's own page numbers and size, from the main query.
 *
 * @return array{found: int, page: int, pages: int, per_page: int}
 */
function loop_and_loom_shop_listing(): array {
	global $wp_query;
	if ( ! $wp_query instanceof WP_Query ) {
		return array(
			'found'    => 0,
			'page'     => 1,
			'pages'    => 0,
			'per_page' => LOOP_AND_LOOM_SHOP_PER_PAGE,
		);
	}
	$per_page = (int) $wp_query->get( 'posts_per_page' );
	return array(
		'found'    => (int) $wp_query->found_posts,
		'page'     => max( 1, (int) get_query_var( 'paged' ) ),
		'pages'    => (int) $wp_query->max_num_pages,
		'per_page' => $per_page > 0 ? $per_page : LOOP_AND_LOOM_SHOP_PER_PAGE,
	);
}

/**
 * The live product count under the heading, such as "53 products".
 *
 * @return string Plain text.
 */
function loop_and_loom_shop_count(): string {
	$found = loop_and_loom_shop_listing()['found'];
	/* translators: %s: number of products listed. */
	return sprintf( _n( '%s product', '%s products', $found, 'loop-and-loom' ), number_format_i18n( $found ) );
}

/**
 * The range row: all ranges, then each stocked yarn range, each keeping the shopper's other choices.
 *
 * @return array<int, array{label: string, url: string, current: bool}>
 */
function loop_and_loom_shop_ranges(): array {
	$current = get_queried_object();
	$in_all  = ! $current instanceof WP_Term || 'yarn' === $current->slug;
	$links   = array(
		array(
			'label'   => __( 'All ranges', 'loop-and-loom' ),
			'url'     => function_exists( 'yarn_shop_catalogue_kind_url' ) ? yarn_shop_catalogue_kind_url( 'shop' ) : wc_get_page_permalink( 'shop' ),
			'current' => $in_all && ! is_search(),
		),
	);
	foreach ( loop_and_loom_yarn_ranges() as $range ) {
		$url = function_exists( 'yarn_shop_catalogue_kind_url' ) ? yarn_shop_catalogue_kind_url( $range ) : get_term_link( $range );
		if ( is_string( $url ) && '' !== $url ) {
			$links[] = array(
				'label'   => $range->name,
				'url'     => $url,
				'current' => $current instanceof WP_Term && $current->term_id === $range->term_id,
			);
		}
	}
	return $links;
}

/**
 * The links and note under the tiles: "Show more yarn" to the next page, the way back to the previous one, and how
 * many of the products have been listed so far.
 *
 * @return array{next: string, previous: string, shown: string}|null Null when nothing is listed.
 */
function loop_and_loom_shop_more(): ?array {
	$listing = loop_and_loom_shop_listing();
	if ( 0 === $listing['found'] ) {
		return null;
	}
	$first = ( $listing['page'] - 1 ) * $listing['per_page'] + 1;
	$last  = min( $listing['found'], $listing['page'] * $listing['per_page'] );
	$total = number_format_i18n( $listing['found'] );
	$shown = 1 === $first
		/* translators: 1: products shown so far, 2: products listed in all. */
		? sprintf( _n( '%1$s of %2$s product', '%1$s of %2$s products', $listing['found'], 'loop-and-loom' ), number_format_i18n( $last ), $total )
		/* translators: 1: first product shown, 2: last product shown, 3: products listed in all. */
		: sprintf( _n( '%1$s–%2$s of %3$s product', '%1$s–%2$s of %3$s products', $listing['found'], 'loop-and-loom' ), number_format_i18n( $first ), number_format_i18n( $last ), $total );
	return array(
		'next'     => $listing['page'] < $listing['pages'] ? get_pagenum_link( $listing['page'] + 1 ) : '',
		'previous' => $listing['page'] > 1 ? get_pagenum_link( $listing['page'] - 1 ) : '',
		'shown'    => $shown,
	);
}

/**
 * The product tile, written once for every product tile collection (the front page range, the shop archives and
 * Related yarns): the photograph, the name as a link, the pack line where asked for, and the price. Returns the
 * collection's product template as block markup, for a pattern to place inside its woocommerce/product-collection.
 *
 * @param int  $level Heading level of the name: 2 when the tiles are the page's main list, 3 under a section heading.
 * @param bool $pack  Show the pack line (yarn-shop/product-pack) under the name.
 * @return string Block markup built from fixed strings and the two arguments.
 */
function loop_and_loom_product_tile( int $level, bool $pack ): string {
	$title = array(
		'level'                  => min( 6, max( 1, $level ) ),
		'isLink'                 => true,
		'className'              => 'is-style-product-card',
		'__woocommerceNamespace' => 'woocommerce/product-collection/product-title',
	);
	$parts = array(
		'<!-- wp:woocommerce/product-template -->',
		'<!-- wp:woocommerce/product-image {"showSaleBadge":false,"imageSizing":"single","isDescendentOfQueryLoop":true,"scale":"contain"} /-->',
		'<!-- wp:post-title ' . wp_json_encode( $title, JSON_UNESCAPED_SLASHES ) . ' /-->',
	);
	if ( $pack ) {
		$parts[] = '<!-- wp:yarn-shop/product-pack /-->';
	}
	$parts[] = '<!-- wp:woocommerce/product-price {"isDescendentOfQueryLoop":true,"className":"is-style-product-card"} /-->';
	$parts[] = '<!-- /wp:woocommerce/product-template -->';
	return implode( "\n", $parts );
}

/**
 * Show each product's tile photograph, when one is chosen, inside the product tile collections (class
 * product-tiles, on the front page and the shop archives); everywhere else products keep their own main photograph.
 *
 * @param int|string $image_id Product image ID.
 * @param WC_Product $product  Product.
 * @return int|string
 */
function loop_and_loom_tile_photo( $image_id, $product ) {
	$tiles = $product instanceof WC_Product ? loop_and_loom_view_photos( 'tile' ) : array();
	return $product instanceof WC_Product && isset( $tiles[ $product->get_id() ] ) ? $tiles[ $product->get_id() ][0] : $image_id;
}

add_filter(
	'render_block_data',
	function ( $block ) {
		if ( 'woocommerce/product-collection' === $block['blockName'] && str_contains( (string) ( $block['attrs']['className'] ?? '' ), 'product-tiles' ) ) {
			add_filter( 'woocommerce_product_get_image_id', 'loop_and_loom_tile_photo', 10, 2 );
		}
		return $block;
	}
);

add_filter(
	'render_block_woocommerce/product-collection',
	function ( $content ) {
		remove_filter( 'woocommerce_product_get_image_id', 'loop_and_loom_tile_photo', 10 );
		return $content;
	}
);

/**
 * Name a product's basket button by its visible words. WooCommerce's hidden description says "Add to cart" while the
 * shop's button text says "Add to bag" (yarn-shop-catalogue), and a spoken name must hold the words on the button
 * (WCAG 2.5.3); so the description starts with the button's own text whenever it does not already.
 *
 * @param string     $description WooCommerce's description of the button.
 * @param WC_Product $product     Product.
 * @return string Plain text.
 */
function loop_and_loom_button_description( $description, $product ) {
	if ( ! $product instanceof WC_Product ) {
		return $description;
	}
	$text = wp_strip_all_tags( $product->add_to_cart_text() );
	if ( '' === $text || false !== mb_stripos( (string) $description, $text ) ) {
		return $description;
	}
	/* translators: 1: the button's words, 2: product name. */
	return sprintf( __( '%1$s: “%2$s”', 'loop-and-loom' ), $text, wp_strip_all_tags( $product->get_name() ) );
}
add_filter( 'woocommerce_product_add_to_cart_description', 'loop_and_loom_button_description', 10, 2 );
