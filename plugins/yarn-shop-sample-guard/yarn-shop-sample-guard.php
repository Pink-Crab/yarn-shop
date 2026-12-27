<?php
/**
 * Plugin Name: Yarn Shop Sample Checkout Guard
 * Description: Prevents sample checkout from creating orders in the development shop.
 * Version: 0.1.0
 * Requires at least: 6.5
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * WC tested up to: 11.3.1
 * Text Domain: yarn-shop-sample-guard
 *
 * @package Yarn_Shop_Sample_Guard
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) ) {
	return;
}

add_filter(
	'rest_pre_dispatch',
	function ( $result, $server, $request ) {
		if ( 'POST' === $request->get_method() && 1 === preg_match( '#^/wc/store/v[0-9]+/checkout$#', $request->get_route() ) ) {
			return new WP_Error(
				'yarn_shop_sample_checkout_disabled',
				__( 'This is a sample shop. Orders and payments are disabled.', 'yarn-shop-sample-guard' ),
				array( 'status' => 403 )
			);
		}
		return $result;
	},
	10,
	3
);

add_action(
	'woocommerce_after_checkout_validation',
	function ( $data, $errors ) {
		$errors->add(
			'yarn_shop_sample_checkout_disabled',
			__( 'This is a sample shop. Orders and payments are disabled.', 'yarn-shop-sample-guard' )
		);
	},
	10,
	2
);
