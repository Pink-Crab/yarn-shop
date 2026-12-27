<?php
/**
 * Plugin Name: Yarn Shop Product Specifications
 * Description: Registers queryable yarn product facts and renders their specifications from WooCommerce data.
 * Version: 0.1.0
 * Requires at least: 6.5
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * WC tested up to: 11.3.1
 * Text Domain: yarn-shop-product-specs
 *
 * @package Yarn_Shop_Product_Specs
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Allow editors who can edit this product to access its private specification metadata.
 *
 * @param bool   $allowed Whether access is already allowed.
 * @param string $meta_key Metadata key.
 * @param int    $object_id Product ID.
 * @param int    $user_id User ID.
 * @return bool
 */
function yarn_shop_specs_meta_auth( $allowed, $meta_key, $object_id, $user_id ): bool {
	return user_can( $user_id, 'edit_post', $object_id );
}

/** Register numeric and provenance fields for the yarn products. */
function yarn_shop_specs_register_meta(): void {
	$integers = array(
		'_yarn_shop_metres_per_ball',
		'_yarn_shop_grams_per_ball',
		'_yarn_shop_balls_per_sale_unit',
		'_yarn_shop_acrylic_pct',
		'_yarn_shop_cotton_pct',
		'_yarn_shop_other_fibres_pct',
	);
	$booleans = array(
		'_yarn_shop_metres_approx',
		'_yarn_shop_grams_approx',
		'_yarn_shop_supplier_shade_verified',
	);
	$strings  = array(
		'_yarn_shop_owner_stock_code',
		'_yarn_shop_local_stock_ref',
		'_yarn_shop_image_source_url',
		'_yarn_shop_spec_source_url',
	);
	foreach ( $integers as $key ) {
		register_post_meta(
			'product',
			$key,
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
				'auth_callback'     => 'yarn_shop_specs_meta_auth',
				'single'            => true,
				'show_in_rest'      => true,
			)
		);
	}
	foreach ( $booleans as $key ) {
		register_post_meta(
			'product',
			$key,
			array(
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
				'auth_callback'     => 'yarn_shop_specs_meta_auth',
				'single'            => true,
				'show_in_rest'      => true,
			)
		);
	}
	foreach ( $strings as $key ) {
		register_post_meta(
			'product',
			$key,
			array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => 'yarn_shop_specs_meta_auth',
				'single'            => true,
				'show_in_rest'      => true,
			)
		);
	}
}
add_action( 'init', 'yarn_shop_specs_register_meta' );

/**
 * Return a product's single global attribute value.
 *
 * @param WC_Product $product Product to inspect.
 * @param string     $name Global attribute taxonomy.
 * @return string
 */
function yarn_shop_specs_attribute( WC_Product $product, string $name ): string {
	return trim( (string) $product->get_attribute( $name ) );
}

/**
 * Render one labeled product fact.
 *
 * @param string $label Label.
 * @param string $value Value.
 * @return string
 */
function yarn_shop_specs_row( string $label, string $value ): string {
	return '<div class="yarn-shop-spec-row"><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $value ) . '</dd></div>';
}

/**
 * The product's specification facts, in shopper order, keyed by what each fact is: yarn-line, shade, owner-code,
 * sale-unit, fibre, needle, hook, weight, length and local-ref. Facts that are not known are left out, except the
 * yarn line and sale unit, which shoppers always see ("Unknown" when not known).
 *
 * @param WC_Product|false|null $product Product to inspect.
 * @return array<string, array{label: string, value: string}> Empty when the product carries no yarn facts.
 */
function yarn_shop_specs_rows( $product ): array {
	if ( ! ( $product instanceof WC_Product ) || ! (bool) $product->get_meta( '_yarn_shop_balls_per_sale_unit' ) ) {
		return array();
	}
	$rows       = array();
	$attributes = array(
		'yarn-line'  => array( 'pa_yarn-line', __( 'Yarn line', 'yarn-shop-product-specs' ) ),
		'shade'      => array( 'pa_shade-code', __( 'Supplier shade', 'yarn-shop-product-specs' ) ),
		'owner-code' => array( 'pa_owner-stock-code', __( 'Owner stock code', 'yarn-shop-product-specs' ) ),
		'sale-unit'  => array( 'pa_sale-unit', __( 'Sale unit', 'yarn-shop-product-specs' ) ),
		'fibre'      => array( 'pa_fibre-material', __( 'Fibre', 'yarn-shop-product-specs' ) ),
		'needle'     => array( 'pa_needle-size', __( 'Needle size', 'yarn-shop-product-specs' ) ),
		'hook'       => array( 'pa_hook-size', __( 'Hook size', 'yarn-shop-product-specs' ) ),
	);
	$required   = array( 'yarn-line', 'sale-unit' );
	foreach ( $attributes as $key => list( $taxonomy, $label ) ) {
		$value = yarn_shop_specs_attribute( $product, $taxonomy );
		if ( '' === $value && in_array( $key, $required, true ) ) {
			$value = __( 'Unknown', 'yarn-shop-product-specs' );
		}
		if ( '' !== $value ) {
			$rows[ $key ] = array(
				'label' => $label,
				'value' => $value,
			);
		}
	}
	$weight = $product->get_meta( '_yarn_shop_grams_per_ball' );
	if ( '' !== $weight ) {
		$value          = (bool) $product->get_meta( '_yarn_shop_grams_approx' ) ? __( 'Approximately ', 'yarn-shop-product-specs' ) : '';
		$rows['weight'] = array(
			'label' => __( 'Weight per ball', 'yarn-shop-product-specs' ),
			'value' => $value . number_format_i18n( (int) $weight ) . ' g',
		);
	}
	$length = $product->get_meta( '_yarn_shop_metres_per_ball' );
	if ( '' !== $length ) {
		$value          = (bool) $product->get_meta( '_yarn_shop_metres_approx' ) ? __( 'Approximately ', 'yarn-shop-product-specs' ) : '';
		$rows['length'] = array(
			'label' => __( 'Length per ball', 'yarn-shop-product-specs' ),
			'value' => $value . number_format_i18n( (int) $length ) . ' m',
		);
	}
	$ref = (string) $product->get_meta( '_yarn_shop_local_stock_ref' );
	if ( '' !== $ref && yarn_shop_specs_attribute( $product, 'pa_owner-stock-code' ) !== $ref ) {
		$rows['local-ref'] = array(
			'label' => __( 'Local stock reference', 'yarn-shop-product-specs' ),
			'value' => $ref,
		);
	}
	return $rows;
}

/**
 * Build the product specification list entirely from registered product data.
 *
 * @param WC_Product|false|null $product Product to inspect.
 * @return string
 */
function yarn_shop_specs_markup( $product ): string {
	$rows = yarn_shop_specs_rows( $product );
	if ( array() === $rows || ! $product instanceof WC_Product ) {
		return '';
	}
	$tag_links = array();
	$tags      = get_the_terms( $product->get_id(), 'product_tag' );
	if ( is_array( $tags ) ) {
		foreach ( $tags as $tag ) {
			$url = get_term_link( $tag );
			if ( ! is_wp_error( $url ) ) {
				$tag_links[] = '<a href="' . esc_url( $url ) . '">' . esc_html( $tag->name ) . '</a>';
			}
		}
	}
	$tag_nav = count( $tag_links ) > 0 ? '<nav class="yarn-shop-tag-links" aria-label="' . esc_attr__( 'Product tags', 'yarn-shop-product-specs' ) . '"><strong>' . esc_html__( 'Tags:', 'yarn-shop-product-specs' ) . '</strong> ' . implode( ', ', $tag_links ) . '</nav>' : '';
	$markup  = '';
	foreach ( $rows as $row ) {
		$markup .= yarn_shop_specs_row( $row['label'], $row['value'] );
	}
	return '<section class="yarn-shop-specs" aria-label="' . esc_attr__( 'Yarn specifications', 'yarn-shop-product-specs' ) . '"><h2>' . esc_html__( 'Yarn specifications', 'yarn-shop-product-specs' ) . '</h2><dl>' . $markup . '</dl>' . $tag_nav . '</section>';
}

/**
 * Show specifications before the purchase form in the block theme, unless the theme places them itself (it declares
 * add_theme_support( 'yarn-shop-product-specs' ) and reads yarn_shop_specs_rows()).
 *
 * @param string               $content Rendered block content.
 * @param array<string, mixed> $block Block data.
 * @return string
 */
function yarn_shop_specs_render_block( string $content, array $block ): string {
	if ( ! current_theme_supports( 'yarn-shop-product-specs' ) && function_exists( 'is_product' ) && is_product() && isset( $block['blockName'] ) && 'woocommerce/add-to-cart-form' === $block['blockName'] && function_exists( 'wc_get_product' ) ) {
		return yarn_shop_specs_markup( wc_get_product( get_queried_object_id() ) ) . $content;
	}
	return $content;
}
add_filter( 'render_block', 'yarn_shop_specs_render_block', 10, 2 );
