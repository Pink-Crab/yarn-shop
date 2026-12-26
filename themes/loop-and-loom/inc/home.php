<?php
/**
 * Front page data: the yarn ranges it features, their live counts and prices, and which of the shop's photographs
 * the page shows where.
 *
 * @package Loop_And_Loom
 */

defined( 'ABSPATH' ) || exit;

/**
 * The view a media library photograph is chosen for: home-cover (the front page cover), tile (a product's tile
 * cut-out), pack and close-up (the two views beside a range).
 */
const LOOP_AND_LOOM_VIEW_META = '_loop_and_loom_view';

add_action(
	'init',
	function () {
		register_post_meta(
			'attachment',
			LOOP_AND_LOOM_VIEW_META,
			array(
				'type'              => 'string',
				'single'            => true,
				'sanitize_callback' => 'sanitize_key',
				'auth_callback'     => static fn ( $allowed, $meta_key, $post_id ) => current_user_can( 'edit_post', $post_id ),
			)
		);
	}
);

/**
 * A count as a word for one to twelve ("five colours"), as digits from 13.
 *
 * @param int $count Count.
 * @return string
 */
function loop_and_loom_count_words( int $count ): string {
	$words = array(
		1  => __( 'one', 'loop-and-loom' ),
		2  => __( 'two', 'loop-and-loom' ),
		3  => __( 'three', 'loop-and-loom' ),
		4  => __( 'four', 'loop-and-loom' ),
		5  => __( 'five', 'loop-and-loom' ),
		6  => __( 'six', 'loop-and-loom' ),
		7  => __( 'seven', 'loop-and-loom' ),
		8  => __( 'eight', 'loop-and-loom' ),
		9  => __( 'nine', 'loop-and-loom' ),
		10 => __( 'ten', 'loop-and-loom' ),
		11 => __( 'eleven', 'loop-and-loom' ),
		12 => __( 'twelve', 'loop-and-loom' ),
	);
	return $words[ $count ] ?? number_format_i18n( $count );
}

/**
 * One stocked yarn range as the front page shows it.
 *
 * @param string $slug Product category slug.
 * @return array{term: WP_Term, url: string, count: int, price: string, from: bool, balls: int, products: WC_Product[]}|null
 *         Null when the range is missing or has nothing in stock.
 */
function loop_and_loom_home_range( string $slug ): ?array {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	$url  = $term instanceof WP_Term ? get_term_link( $term ) : '';
	if ( ! $term instanceof WP_Term || is_wp_error( $url ) ) {
		return null;
	}
	$products = wc_get_products(
		array(
			'status'       => 'publish',
			'category'     => array( $slug ),
			'stock_status' => 'instock',
			'limit'        => 100,
			'orderby'      => 'title',
			'order'        => 'ASC',
		)
	);
	$products = is_array( $products ) ? array_values( array_filter( $products, static fn ( $product ) => $product instanceof WC_Product ) ) : array();
	if ( array() === $products ) {
		return null;
	}
	$prices = array_map( static fn ( WC_Product $product ) => (float) $product->get_price(), $products );
	return array(
		'term'     => $term,
		'url'      => $url,
		'count'    => count( $products ),
		'price'    => wc_price( min( $prices ) ),
		'from'     => min( $prices ) !== max( $prices ),
		'balls'    => absint( $products[0]->get_meta( '_yarn_shop_balls_per_sale_unit' ) ),
		'products' => $products,
	);
}

/**
 * Photographs chosen for one view, grouped by the post they are attached to, newest first. Each view is read once per
 * request, so the tiles and views look their photographs up without a query each.
 *
 * @param string $view View name (see LOOP_AND_LOOM_VIEW_META).
 * @return array<int, int[]> Attachment IDs by parent post ID (0 for none).
 */
function loop_and_loom_view_photos( string $view ): array {
	static $found = array();
	if ( isset( $found[ $view ] ) ) {
		return $found[ $view ];
	}
	$photos         = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => 'image',
			'posts_per_page' => 100,
			'no_found_rows'  => true,
			'meta_key'       => LOOP_AND_LOOM_VIEW_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- A handful of attachments carry the key.
			'meta_value'     => $view, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- As above.
		)
	);
	$found[ $view ] = array();
	foreach ( $photos as $photo ) {
		$found[ $view ][ $photo->post_parent ][] = $photo->ID;
	}
	return $found[ $view ];
}

/**
 * The front page cover photograph: the one chosen as home-cover, or the first Melange product photograph.
 *
 * @return int Attachment ID, 0 when there is none.
 */
function loop_and_loom_home_cover(): int {
	$chosen = array_merge( ...array_values( loop_and_loom_view_photos( 'home-cover' ) ) );
	if ( array() !== $chosen ) {
		return $chosen[0];
	}
	$range = loop_and_loom_home_range( 'melange' );
	return null === $range ? 0 : (int) $range['products'][0]->get_image_id();
}

/**
 * Two views of one product in a range: its pack photograph and its close-up, with their media library captions.
 * The product is the first in stock with both views chosen; otherwise the first in stock, with its own photograph.
 *
 * @param array{products: WC_Product[]} $range Range from loop_and_loom_home_range().
 * @return array<int, array{id: int, caption: string, url: string}>
 */
function loop_and_loom_home_views( array $range ): array {
	$packs  = loop_and_loom_view_photos( 'pack' );
	$closes = loop_and_loom_view_photos( 'close-up' );
	foreach ( $range['products'] as $product ) {
		$pack  = $packs[ $product->get_id() ] ?? array();
		$close = $closes[ $product->get_id() ] ?? array();
		if ( array() !== $pack && array() !== $close ) {
			return array_map(
				static fn ( int $id ) => array(
					'id'      => $id,
					'caption' => (string) wp_get_attachment_caption( $id ),
					'url'     => (string) $product->get_permalink(),
				),
				array( $pack[0], $close[0] )
			);
		}
	}
	$product = $range['products'][0];
	return array(
		array(
			'id'      => (int) $product->get_image_id(),
			'caption' => $product->get_name(),
			'url'     => (string) $product->get_permalink(),
		),
	);
}

/**
 * Show each product's tile photograph, when one is chosen, inside the front page's product collections
 * (class home-tiles); everywhere else products keep their own main photograph.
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
		if ( 'woocommerce/product-collection' === $block['blockName'] && str_contains( (string) ( $block['attrs']['className'] ?? '' ), 'home-tiles' ) ) {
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
