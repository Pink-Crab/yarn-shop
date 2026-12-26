<?php
/**
 * Product page data: the path above the product, its photographs, its shade row, what the price buys, the offer
 * notes and the yarn details, read from WooCommerce and the shop plugins at render time.
 *
 * @package Loop_And_Loom
 */

defined( 'ABSPATH' ) || exit;

/** The theme lays out the yarn specifications itself (yarn-shop-product-specs reads this). */
add_action(
	'after_setup_theme',
	static function () {
		add_theme_support( 'yarn-shop-product-specs' );
	}
);

/**
 * The product the page is for.
 *
 * @return WC_Product|null
 */
function loop_and_loom_product(): ?WC_Product {
	$product = function_exists( 'wc_get_product' ) ? wc_get_product( get_queried_object_id() ) : false;
	return $product instanceof WC_Product ? $product : null;
}

/**
 * The product's shade as the path and the shade row name it ("Colour 10", "Shade 07"), taken from its name when the
 * name holds the shade code; otherwise its whole name.
 *
 * @param WC_Product $product Product.
 * @return string Plain text.
 */
function loop_and_loom_product_shade_name( WC_Product $product ): string {
	$code = trim( (string) $product->get_attribute( 'pa_shade-code' ) );
	if ( '' !== $code && 1 === preg_match( '/\b(?:Colour|Shade)\s+0*' . preg_quote( ltrim( $code, '0' ), '/' ) . '\b/iu', $product->get_name(), $match ) ) {
		return $match[0];
	}
	return $product->get_name();
}

/**
 * The path above the product: All yarn, the product's range, then its shade.
 *
 * @param array<int, array{0: string, 1: string}> $crumbs WooCommerce's path, as label and address pairs.
 * @return array<int, array{0: string, 1: string}>
 */
function loop_and_loom_product_crumbs( $crumbs ) {
	$product = is_product() ? loop_and_loom_product() : null;
	if ( null === $product ) {
		return $crumbs;
	}
	$path  = array( array( __( 'All yarn', 'loop-and-loom' ), wc_get_page_permalink( 'shop' ) ) );
	$terms = wc_get_product_terms( $product->get_id(), 'product_cat', array( 'orderby' => 'parent' ) );
	$range = array() === $terms ? null : end( $terms );
	$url   = $range instanceof WP_Term ? get_term_link( $range ) : '';
	if ( $range instanceof WP_Term && is_string( $url ) && 'yarn' !== $range->slug ) {
		$path[] = array( $range->name, $url );
	}
	$path[] = array( loop_and_loom_product_shade_name( $product ), '' );
	return $path;
}
add_filter( 'woocommerce_get_breadcrumb', 'loop_and_loom_product_crumbs' );

/**
 * Space the path's dividers as the Product board does and keep them from screen readers.
 *
 * @param array<string, string> $args woocommerce_breadcrumb() arguments.
 * @return array<string, string>
 */
function loop_and_loom_product_crumb_args( $args ) {
	if ( is_product() ) {
		$args['delimiter'] = '<span class="product-path__divider" aria-hidden="true">/</span>';
	}
	return $args;
}
add_filter( 'woocommerce_breadcrumb_defaults', 'loop_and_loom_product_crumb_args' );

/**
 * The photograph a product is shown by: its tile cut-out when one is chosen, otherwise its own main photograph.
 *
 * @param WC_Product $product Product.
 * @return int Attachment ID, 0 when there is none.
 */
function loop_and_loom_product_photo( WC_Product $product ): int {
	$tiles = loop_and_loom_view_photos( 'tile' );
	return isset( $tiles[ $product->get_id() ] ) ? $tiles[ $product->get_id() ][0] : (int) $product->get_image_id();
}

/**
 * A product photograph at a registered size, with the sizes it is shown at; the main one is fetched first.
 *
 * @param int    $id    Attachment ID.
 * @param string $size  Registered image size.
 * @param string $sizes The sizes attribute.
 * @param bool   $main  Whether it is the page's main photograph.
 * @return string Image markup, escaped by wp_get_attachment_image().
 */
function loop_and_loom_product_image( int $id, string $size, string $sizes, bool $main = false ): string {
	$attributes = array(
		'class' => 'wp-image-' . $id,
		'sizes' => $sizes,
	);
	if ( $main ) {
		$attributes['fetchpriority'] = 'high';
		$attributes['loading']       = false;
	}
	return wp_get_attachment_image( $id, $size, false, $attributes );
}

/**
 * The shade row: one link per shade of the product's yarn line that can be bought, marked when it is this product.
 *
 * @param WC_Product $product Product.
 * @return array<int, array{label: string, url: string, photo: int, current: bool}> Empty when the line has one shade.
 */
function loop_and_loom_product_shades( WC_Product $product ): array {
	$family = function_exists( 'yarn_shop_catalogue_shade_family' ) ? yarn_shop_catalogue_shade_family( $product ) : array();
	if ( count( $family ) < 2 ) {
		return array();
	}
	return array_map(
		static fn ( WC_Product $shade ) => array(
			'label'   => yarn_shop_catalogue_shade( $shade ),
			'url'     => (string) $shade->get_permalink(),
			'photo'   => loop_and_loom_product_photo( $shade ),
			'current' => $shade->get_id() === $product->get_id(),
		),
		$family
	);
}

/**
 * The price line's unit and the offers that apply, for a product that can be bought.
 *
 * @param WC_Product $product Product.
 * @return array{unit: string, unit_whole: bool, offers: string[]}
 */
function loop_and_loom_product_buying( WC_Product $product ): array {
	$unit   = function_exists( 'yarn_shop_catalogue_price_unit' ) ? yarn_shop_catalogue_price_unit( $product ) : array(
		'text'  => '',
		'whole' => false,
	);
	$offers = $product->is_in_stock() ? apply_filters( 'yarn_shop_offer_notes', array(), $product ) : array();
	return array(
		'unit'       => $unit['text'],
		'unit_whole' => $unit['whole'],
		'offers'     => array_values( array_filter( (array) $offers, 'is_string' ) ),
	);
}

/**
 * The yarn details table: the product's specifications, less what the page already says (the yarn line when the
 * name holds it, the shade when the shade row shows it, the sale unit when the price line says it).
 *
 * @param WC_Product $product     Product.
 * @param bool       $shades_row  Whether the shade row is shown.
 * @param bool       $unit_whole  Whether the price line says all the sale unit says.
 * @return array<int, array{label: string, value: string}>
 */
function loop_and_loom_product_details( WC_Product $product, bool $shades_row, bool $unit_whole ): array {
	$rows = function_exists( 'yarn_shop_specs_rows' ) ? yarn_shop_specs_rows( $product ) : array();
	if ( isset( $rows['yarn-line'] ) && false !== stripos( $product->get_name(), $rows['yarn-line']['value'] ) ) {
		unset( $rows['yarn-line'] );
	}
	if ( $shades_row ) {
		unset( $rows['shade'] );
	}
	if ( $unit_whole ) {
		unset( $rows['sale-unit'] );
	}
	return array_values( $rows );
}

/**
 * Whether any other yarn is related to the product, so the related section has something to show.
 *
 * @param WC_Product $product Product.
 * @return bool
 */
function loop_and_loom_product_has_related( WC_Product $product ): bool {
	return array() !== wc_get_related_products( $product->get_id(), 3 );
}
