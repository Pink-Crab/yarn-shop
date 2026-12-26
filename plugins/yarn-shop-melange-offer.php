<?php
/**
 * Plugin Name: Yarn Shop Knitco Cakes Offer
 * Description: Discounts each complete group of four selected Knitco cakes by £1 in the cart.
 * Version: 0.2.0
 * Requires PHP: 8.0
 * Requires at least: 6.5
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * WC tested up to: 11.3.1
 * Text Domain: yarn-shop-melange-offer
 *
 * @package Yarn_Shop_Melange_Offer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Apply the mix-and-match offer to the stocked Melange shades and Northern Lights shade 9.
 * WooCommerce displays the discount as a separate cart line, leaving the
 * individual product price at £4 and any remainder at its normal price.
 *
 * @param WC_Cart $cart Current cart.
 */
function yarn_shop_melange_apply_offer( $cart ): void {
	if ( null === $cart || ! function_exists( 'wc_get_product' ) ) {
		return;
	}

	$eligible_skus  = array(
		'KNITCO-MELANGE-5',
		'KNITCO-MELANGE-8',
		'KNITCO-MELANGE-9',
		'KNITCO-MELANGE-10',
		'KNITCO-MELANGE-11',
		'KNITCO-NORTHERN-LIGHTS-9',
	);
	$eligible_count = 0;

	foreach ( $cart->get_cart() as $item ) {
		$product = $item['data'] ?? null;
		if ( $product && in_array( $product->get_sku(), $eligible_skus, true ) ) {
			$eligible_count += (int) ( $item['quantity'] ?? 0 );
		}
	}

	$groups = intdiv( $eligible_count, 4 );
	if ( $groups > 0 ) {
		/* Translators: %d is the number of qualifying four-ball groups. */
		$label = sprintf( _n( 'Knitco cakes 4 for £15 (%d group)', 'Knitco cakes 4 for £15 (%d groups)', $groups, 'yarn-shop-melange-offer' ), $groups );
		$cart->add_fee( $label, -1 * $groups, false );
	}
}
add_action( 'woocommerce_cart_calculate_fees', 'yarn_shop_melange_apply_offer' );
