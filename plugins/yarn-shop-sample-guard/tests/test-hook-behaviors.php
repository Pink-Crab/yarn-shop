<?php
/**
 * Read-only behavior checks for the Loop & Loom / Yarn Shop feature hooks.
 * Run with WP-CLI against the development site; this file does not submit checkout.
 *
 * @package Yarn_Shop_QA
 */

if ( ! defined( 'ABSPATH' ) || ! class_exists( 'WP_CLI' ) ) {
	throw new RuntimeException( 'Run this file through WP-CLI with WordPress bootstrapped.' );
}

$GLOBALS['pin703_assertions'] = 0;

/**
 * Record an assertion and stop on failure.
 *
 * @param bool   $condition Assertion result.
 * @param string $message Failure description.
 */
function pin703_assert( bool $condition, string $message ): void {
	++$GLOBALS['pin703_assertions'];
	if ( ! $condition ) {
		WP_CLI::error( $message );
	}
}

/**
 * Find a navigation child by its CSS class.
 *
 * @param array<int, array<string, mixed>> $children Navigation children.
 * @param string                           $class_name CSS class to find.
 * @return array<string, mixed>|null Matching child or null.
 */
function pin703_find_nav_child( array $children, string $class_name ): ?array {
	foreach ( $children as $child ) {
		if ( false !== strpos( $child['attrs']['className'] ?? '', $class_name ) ) {
			return $child;
		}
	}
	return null;
}

// 1. The active theme's render_block_data filter points the placeholder links at live WooCommerce pages and terms.
pin703_assert( false !== has_filter( 'render_block_data' ), 'navigation filter is not registered' );

/**
 * Run one stocked-yarn-nav fixture through the theme filter.
 *
 * @param array<int, array<string, mixed>> $links Navigation link blocks.
 * @return array<int, array<string, mixed>> The links after the filter.
 */
function pin703_filter_nav( array $links ): array {
	$nav    = array(
		'blockName'    => 'core/navigation',
		'attrs'        => array( 'className' => 'stocked-yarn-nav' ),
		'innerBlocks'  => $links,
		'innerContent' => array( "\n" ),
	);
	$result = apply_filters( 'render_block_data', $nav, $nav, null );
	return is_array( $result ) && is_array( $result['innerBlocks'] ?? null ) ? $result['innerBlocks'] : array();
}

/**
 * A navigation link fixture.
 *
 * @param string $class_name Placeholder class.
 * @param string $label Link text.
 * @return array<string, mixed>
 */
function pin703_nav_link( string $class_name, string $label = 'Link' ): array {
	return array(
		'blockName' => 'core/navigation-link',
		'attrs'     => array(
			'className' => $class_name,
			'label'     => $label,
			'url'       => '/old/',
		),
	);
}

/**
 * The URLs in a list of navigation links.
 *
 * @param array<int, array<string, mixed>> $links Navigation link blocks.
 * @return array<int, string>
 */
function pin703_nav_urls( array $links ): array {
	return array_map( static fn ( array $link ): string => (string) ( $link['attrs']['url'] ?? '' ), $links );
}

$shop_id   = wc_get_page_id( 'shop' );
$cart_id   = wc_get_page_id( 'cart' );
$nav_links = pin703_filter_nav( array( pin703_nav_link( 'shop-nav-link' ), pin703_nav_link( 'cart-nav-link', 'Bag' ) ) );
$shop_link = pin703_find_nav_child( $nav_links, 'shop-nav-link' );
$cart_link = pin703_find_nav_child( $nav_links, 'cart-nav-link' );
pin703_assert( null !== $shop_link && $shop_id > 0 && get_permalink( $shop_id ) === $shop_link['attrs']['url'], 'shop navigation link was not rewritten to the WooCommerce shop page' );
pin703_assert( null !== $cart_link && $cart_id > 0 && get_permalink( $cart_id ) === $cart_link['attrs']['url'], 'cart navigation link was not rewritten to the WooCommerce cart page' );
pin703_assert( null !== $cart_link && 1 === preg_match( '/^Bag \(\d+\)$/', (string) $cart_link['attrs']['label'] ), 'cart navigation link does not show the bag count' );

$yarn       = get_term_by( 'slug', 'yarn', 'product_cat' );
$ranges     = $yarn instanceof WP_Term ? get_terms(
	array(
		'taxonomy'   => 'product_cat',
		'parent'     => $yarn->term_id,
		'hide_empty' => true,
	)
) : array();
$ranges     = is_array( $ranges ) ? $ranges : array();
$range_urls = pin703_nav_urls( pin703_filter_nav( array( pin703_nav_link( 'yarn-ranges-nav-link' ) ) ) );
foreach ( $ranges as $range ) {
	pin703_assert( in_array( get_term_link( $range ), $range_urls, true ), 'stocked yarn range missing from navigation: ' . $range->name );
}
pin703_assert( count( $ranges ) === count( $range_urls ), 'navigation lists something other than the stocked yarn ranges' );

$largest = pin703_nav_urls( pin703_filter_nav( array( pin703_nav_link( 'yarn-ranges-nav-link yarn-ranges-largest-2' ) ) ) );
usort( $ranges, static fn ( WP_Term $a, WP_Term $b ): int => $b->count <=> $a->count );
pin703_assert( count( $largest ) === min( 2, count( $ranges ) ), 'header navigation does not keep the two largest ranges' );
foreach ( array_slice( $ranges, 0, 2 ) as $range ) {
	pin703_assert( in_array( get_term_link( $range ), $largest, true ), 'largest yarn range missing from header navigation: ' . $range->name );
}

$accessories = get_term_by( 'slug', 'accessories', 'product_cat' );
$acc_urls    = pin703_nav_urls( pin703_filter_nav( array( pin703_nav_link( 'accessories-nav-link' ) ) ) );
pin703_assert( $accessories instanceof WP_Term ? array( get_term_link( $accessories ) ) === $acc_urls : array() === $acc_urls, 'accessories navigation link does not follow the Accessories category' );
WP_CLI::log( 'PASS navigation filter: shop/cart links rewritten, bag count shown; ' . count( $ranges ) . ' stocked yarn ranges present, two largest in the header' );

// 2. The render_block filter adds specification markup for a seeded product without writing data.
pin703_assert( false !== has_filter( 'render_block', 'yarn_shop_specs_render_block' ), 'product specifications render_block filter is not registered' );
$product_ids = get_posts(
	array(
		'post_type'   => 'product',
		'numberposts' => 25,
		'fields'      => 'ids',
	)
);
$product_id  = 0;
foreach ( $product_ids as $candidate_id ) {
	if ( '' !== (string) get_post_meta( $candidate_id, '_yarn_shop_balls_per_sale_unit', true ) ) {
		$product_id = (int) $candidate_id;
		break;
	}
}
pin703_assert( $product_id > 0, 'no seeded product has the required specification metadata' );
$registered_meta = get_registered_meta_keys( 'post', 'product' );
$balls_meta      = $registered_meta['_yarn_shop_balls_per_sale_unit'] ?? array();
pin703_assert( 'absint' === ( $balls_meta['sanitize_callback'] ?? null ) && 'yarn_shop_specs_meta_auth' === ( $balls_meta['auth_callback'] ?? null ), 'product metadata is missing its sanitizer or edit capability callback' );
pin703_assert( false === yarn_shop_specs_meta_auth( false, '_yarn_shop_balls_per_sale_unit', $product_id, 0 ), 'anonymous user was allowed to edit private product specifications' );
$old_query = $GLOBALS['wp_query'];
// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- A product query context is needed to execute the real render filter.
$GLOBALS['wp_query']                    = new WP_Query();
$GLOBALS['wp_query']->is_singular       = true;
$GLOBALS['wp_query']->queried_object    = get_post( $product_id );
$GLOBALS['wp_query']->queried_object_id = $product_id;
$spec_block                             = array(
	'blockName' => 'woocommerce/add-to-cart-form',
	'attrs'     => array(),
);
remove_all_filters( 'render_block' );
add_filter( 'render_block', 'yarn_shop_specs_render_block', 10, 2 );
$theme_places_specs = current_theme_supports( 'yarn-shop-product-specs' );
remove_theme_support( 'yarn-shop-product-specs' );
$spec_result = apply_filters( 'render_block', '<form>purchase form</form>', $spec_block );
add_theme_support( 'yarn-shop-product-specs' );
$themed_result = apply_filters( 'render_block', '<form>purchase form</form>', $spec_block );
if ( ! $theme_places_specs ) {
	remove_theme_support( 'yarn-shop-product-specs' );
}
// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restore the caller's query after the isolated filter assertion.
$GLOBALS['wp_query'] = $old_query;
pin703_assert( false !== strpos( $spec_result, 'class="yarn-shop-specs"' ), 'product specifications filter did not prepend specifications for a product' );
pin703_assert( false !== strpos( $spec_result, '<form>purchase form</form>' ), 'product specifications filter did not preserve the original block content' );
pin703_assert( '<form>purchase form</form>' === $themed_result, 'product specifications filter added specifications although the theme places them itself' );
pin703_assert( array() !== yarn_shop_specs_rows( wc_get_product( $product_id ) ), 'product specification rows are empty for a seeded product' );
WP_CLI::log( 'PASS product specifications filter: seeded product specs prepended; original purchase form preserved; left to a theme that places them' );

// Product page facts: what the price buys, the shade row, the offer note and the yarn details for Melange colour 10.
$melange_ten = wc_get_product( wc_get_product_id_by_sku( 'KNITCO-MELANGE-10' ) );
if ( ! $melange_ten instanceof WC_Product ) {
	WP_CLI::error( 'Melange colour 10 (KNITCO-MELANGE-10) is missing' );
}
$price_unit = yarn_shop_catalogue_price_unit( $melange_ten );
pin703_assert( 'per ball' === $price_unit['text'] && true === $price_unit['whole'], 'price unit for a one-ball sale unit is not "per ball"' );
$shade_ids = array_map( static fn ( WC_Product $shade ) => $shade->get_id(), yarn_shop_catalogue_shade_family( $melange_ten ) );
pin703_assert( count( $shade_ids ) > 1 && in_array( $melange_ten->get_id(), $shade_ids, true ), 'shade row for Melange colour 10 does not hold its line\'s shades and itself' );
pin703_assert( '10' === yarn_shop_catalogue_shade( $melange_ten ), 'shade code for Melange colour 10 is not 10' );
pin703_assert( 1 === count( apply_filters( 'yarn_shop_offer_notes', array(), $melange_ten ) ), 'Melange colour 10 does not carry exactly one offer note' );
$melange_rows = yarn_shop_specs_rows( $melange_ten );
pin703_assert( isset( $melange_rows['fibre'], $melange_rows['weight'], $melange_rows['length'] ), 'yarn details for Melange colour 10 lack fibre, weight or length' );
WP_CLI::log( 'PASS product page facts: per ball, ' . count( $shade_ids ) . ' shades, one offer note, fibre/weight/length rows' );

// 3. Exercise the registered action with cart-shaped fixtures; no cart/session/order is persisted.
pin703_assert( false !== has_action( 'woocommerce_cart_calculate_fees', 'yarn_shop_melange_apply_offer' ), 'melange offer action is not registered' );
remove_all_actions( 'woocommerce_cart_calculate_fees' );
add_action( 'woocommerce_cart_calculate_fees', 'yarn_shop_melange_apply_offer', 10, 1 );
$eligible_product = new class() {
	/** Return a qualifying product SKU. */
	public function get_sku(): string {
		return 'KNITCO-MELANGE-5';
	}
};
$other_product    = new class() {
	/** Return a non-qualifying product SKU. */
	public function get_sku(): string {
		return 'NOT-ELIGIBLE';
	}
};
$cart             = new class( $eligible_product, $other_product ) {
	/** Qualifying product fixture.
	 *
	 * @var object
	 */
	private $eligible;
	/** Non-qualifying product fixture.
	 *
	 * @var object
	 */
	private $other;
	/** Captured fee rows.
	 *
	 * @var array<int, array{0: string, 1: float|int, 2: bool}>
	 */
	public $fees = array();
	/**
	 * Keep cart-shaped product fixtures.
	 *
	 * @param object $eligible Qualifying product.
	 * @param object $other Non-qualifying product.
	 */
	public function __construct( $eligible, $other ) {
		$this->eligible = $eligible;
		$this->other    = $other;
	}
	/**
	 * Return cart items for the offer callback.
	 *
	 * @return array<int, array{data: object, quantity: int}>
	 */
	public function get_cart(): array {
		return array(
			array(
				'data'     => $this->eligible,
				'quantity' => 3,
			),
			array(
				'data'     => $this->eligible,
				'quantity' => 1,
			),
			array(
				'data'     => $this->other,
				'quantity' => 8,
			),
		);
	}
	/** Capture the fee from the action callback.
	 *
	 * @param string $name Fee label.
	 * @param float  $amount Fee amount.
	 * @param bool   $taxable Whether it is taxable.
	 */
	public function add_fee( $name, $amount, $taxable ): void {
		$this->fees[] = array( $name, $amount, $taxable );
	}
};
do_action( 'woocommerce_cart_calculate_fees', $cart );
pin703_assert( 1 === count( $cart->fees ) && -1 === $cart->fees[0][1] && false === $cart->fees[0][2], 'four eligible cakes did not produce one non-taxable £1 discount' );
pin703_assert( false !== strpos( $cart->fees[0][0], '4 for £15' ), 'melange offer fee label was not present' );
WP_CLI::log( 'PASS offer action: four eligible cakes across lines yielded one -£1 non-taxable fee; ineligible quantity ignored' );

// 4. Reject checkout before order/payment hooks, and confirm persisted order IDs are unchanged.
$environment = wp_get_environment_type();
pin703_assert( in_array( $environment, array( 'local', 'development' ), true ), 'sample guard is not enabled for this environment: ' . $environment );
$before_orders  = wc_get_orders(
	array(
		'limit'  => -1,
		'return' => 'ids',
	)
);
$payment_events = 0;
$record_payment = function () use ( &$payment_events ) {
	++$payment_events;
};
add_action( 'woocommerce_checkout_order_processed', $record_payment );
add_action( 'woocommerce_store_api_checkout_order_processed', $record_payment );
add_action( 'woocommerce_payment_complete', $record_payment );
$request   = new WP_REST_Request( 'POST', '/wc/store/v1/checkout' );
$rejection = apply_filters( 'rest_pre_dispatch', null, rest_get_server(), $request );
pin703_assert( is_wp_error( $rejection ) && 'yarn_shop_sample_checkout_disabled' === $rejection->get_error_code(), 'Store API checkout request was not rejected by the sample guard' );
pin703_assert( 403 === $rejection->get_error_data()['status'], 'sample checkout rejection did not return HTTP 403' );
$validation_errors = new WP_Error();
do_action( 'woocommerce_after_checkout_validation', array(), $validation_errors );
pin703_assert( false !== $validation_errors->get_error_message( 'yarn_shop_sample_checkout_disabled' ), 'classic checkout validation did not reject the sample checkout' );
$after_orders = wc_get_orders(
	array(
		'limit'  => -1,
		'return' => 'ids',
	)
);
pin703_assert( $before_orders === $after_orders, 'order IDs changed while exercising checkout rejection' );
pin703_assert( 0 === $payment_events, 'an order/payment lifecycle hook fired during checkout rejection' );
WP_CLI::log( 'PASS sample checkout guard: Store API POST returned 403 and classic validation rejected; orders unchanged; payment/order lifecycle hooks=0' );

WP_CLI::log( 'Assertions: ' . $GLOBALS['pin703_assertions'] . '; behavior cases: 4; no checkout submission, order creation, payment call, or content/stock write performed.' );
