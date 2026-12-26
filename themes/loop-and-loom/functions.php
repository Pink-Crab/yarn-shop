<?php
/**
 * Theme setup, the stylesheet and script, and the live shop links in the navigation; the header's Menu button is in
 * inc/header.php, the front page data in inc/home.php, the shop archive data and the product tile photographs in
 * inc/shop.php, the product page data in inc/product.php.
 *
 * @package Loop_And_Loom
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once get_theme_file_path( 'inc/header.php' );
require_once get_theme_file_path( 'inc/home.php' );
require_once get_theme_file_path( 'inc/shop.php' );
require_once get_theme_file_path( 'inc/product.php' );

add_action(
	'wp_enqueue_scripts',
	function () {
		$version = wp_get_theme()->get( 'Version' );
		wp_enqueue_style( 'loop-and-loom', get_stylesheet_uri(), array(), $version . '.' . filemtime( get_stylesheet_directory() . '/style.css' ) );
		wp_enqueue_script(
			'loop-and-loom',
			get_theme_file_uri( 'assets/js/site.js' ),
			array(),
			$version . '.' . filemtime( get_theme_file_path( 'assets/js/site.js' ) ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}
);

/**
 * Heading and product looks are theme.json block style variations (styles.blocks.*.variations); register their names
 * so WordPress prints them and the editor offers them.
 */
add_action(
	'init',
	function () {
		$styles = array(
			'core/heading'              => array(
				'tight'        => __( 'Tight', 'loop-and-loom' ),
				'snug'         => __( 'Snug', 'loop-and-loom' ),
				'footer-title' => __( 'Footer title', 'loop-and-loom' ),
			),
			'core/post-title'           => array(
				'product-card' => __( 'Product card', 'loop-and-loom' ),
				'product-name' => __( 'Product name', 'loop-and-loom' ),
			),
			'woocommerce/product-price' => array(
				'product-card' => __( 'Product card', 'loop-and-loom' ),
			),
		);
		foreach ( $styles as $block_name => $variations ) {
			foreach ( $variations as $name => $label ) {
				register_block_style(
					$block_name,
					array(
						'name'  => $name,
						'label' => $label,
					)
				);
			}
		}
	}
);

/**
 * The shop's contact email, shown at the foot of the phone menu and in the footer.
 *
 * @return string
 */
function loop_and_loom_contact_email(): string {
	return 'hello@pinkcrab.co.uk';
}

/**
 * Stocked yarn ranges: the child categories of Yarn that hold products.
 *
 * @param int $largest Keep only this many ranges, those with the most products (0 keeps all).
 * @return WP_Term[] Ranges in name order.
 */
function loop_and_loom_yarn_ranges( int $largest = 0 ): array {
	$yarn = get_term_by( 'slug', 'yarn', 'product_cat' );
	if ( ! $yarn instanceof WP_Term ) {
		return array();
	}
	$ranges = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => $yarn->term_id,
			'hide_empty' => true,
			'orderby'    => $largest > 0 ? 'count' : 'name',
			'order'      => $largest > 0 ? 'DESC' : 'ASC',
			'number'     => $largest,
		)
	);
	if ( ! is_array( $ranges ) ) {
		return array();
	}
	$ranges = array_values( array_filter( $ranges, static fn ( $term ) => $term instanceof WP_Term ) );
	usort( $ranges, static fn ( WP_Term $a, WP_Term $b ) => strcasecmp( $a->name, $b->name ) );
	return $ranges;
}

/**
 * A navigation link block for one category, in parsed block form.
 *
 * @param WP_Term $term Product category.
 * @return array<string, mixed>|null Null when the category has no address.
 */
function loop_and_loom_category_link( WP_Term $term ): ?array {
	$url = get_term_link( $term );
	if ( is_wp_error( $url ) ) {
		return null;
	}
	$parsed = parse_blocks(
		'<!-- wp:navigation-link ' . wp_json_encode(
			array(
				'label' => $term->name,
				'url'   => $url,
				'id'    => $term->term_id,
				'kind'  => 'taxonomy',
				'type'  => 'product_cat',
			)
		) . ' /-->'
	);
	return $parsed[0];
}

/**
 * Point a navigation link block at a WooCommerce page.
 *
 * @param array<string, mixed> $link Parsed navigation link block.
 * @param string               $page WooCommerce page key (shop, cart).
 * @return array<string, mixed>
 */
function loop_and_loom_point_at_shop_page( array $link, string $page ): array {
	$page_id = wc_get_page_id( $page );
	if ( $page_id > 0 ) {
		$link['attrs']['id']   = $page_id;
		$link['attrs']['kind'] = 'post-type';
		$link['attrs']['type'] = 'page';
		$link['attrs']['url']  = get_permalink( $page_id );
	}
	return $link;
}

/**
 * The links one placeholder in a stocked-yarn-nav menu stands for.
 *
 * Placeholders are navigation links marked by class: shop-nav-link (the shop page), cart-nav-link (the basket,
 * labelled with its item count; the word is in its own span so the phone header can show the count beside the bag
 * icon alone), accessories-nav-link (the Accessories category) and yarn-ranges-nav-link (one link
 * per stocked yarn range; add yarn-ranges-largest-N to keep the N largest ranges).
 *
 * @param array<string, mixed> $child Parsed inner block of the navigation.
 * @return array<int, array<string, mixed>>
 */
function loop_and_loom_live_links( array $child ): array {
	$class = (string) ( $child['attrs']['className'] ?? '' );
	if ( 'core/navigation-link' !== $child['blockName'] || '' === $class ) {
		return array( $child );
	}
	$classes = preg_split( '/\s+/', $class );
	$classes = false === $classes ? array() : $classes;

	if ( in_array( 'shop-nav-link', $classes, true ) ) {
		return array( loop_and_loom_point_at_shop_page( $child, 'shop' ) );
	}
	if ( in_array( 'cart-nav-link', $classes, true ) ) {
		$count                   = WC()->cart instanceof WC_Cart ? WC()->cart->get_cart_contents_count() : 0;
		$child                   = loop_and_loom_point_at_shop_page( $child, 'cart' );
		$child['attrs']['label'] = sprintf( '<span class="cart-nav-link__name">%1$s</span> (%2$d)', esc_html( (string) ( $child['attrs']['label'] ?? '' ) ), $count );
		return array( $child );
	}
	if ( in_array( 'accessories-nav-link', $classes, true ) ) {
		$accessories = get_term_by( 'slug', 'accessories', 'product_cat' );
		$link        = $accessories instanceof WP_Term ? loop_and_loom_category_link( $accessories ) : null;
		return null === $link ? array() : array( $link );
	}
	if ( in_array( 'yarn-ranges-nav-link', $classes, true ) ) {
		$largest = 1 === preg_match( '/\byarn-ranges-largest-(\d+)\b/', $class, $match ) ? (int) $match[1] : 0;
		return array_values( array_filter( array_map( 'loop_and_loom_category_link', loop_and_loom_yarn_ranges( $largest ) ), static fn ( $link ) => null !== $link ) );
	}
	return array( $child );
}

/** Keep the stocked-yarn-nav menus (header and footer) in step with the WooCommerce catalogue and basket. */
add_filter(
	'render_block_data',
	function ( $block ) {
		$class = (string) ( $block['attrs']['className'] ?? '' );
		if ( 'core/navigation' !== $block['blockName'] || false === strpos( $class, 'stocked-yarn-nav' ) ) {
			return $block;
		}
		if ( ! function_exists( 'WC' ) || ! taxonomy_exists( 'product_cat' ) ) {
			return $block;
		}

		$links = array();
		foreach ( $block['innerBlocks'] ?? array() as $child ) {
			array_push( $links, ...loop_and_loom_live_links( $child ) );
		}
		$block['innerBlocks']  = $links;
		$block['innerContent'] = array( "\n" );
		foreach ( $links as $ignored ) {
			$block['innerContent'][] = null;
			$block['innerContent'][] = "\n";
		}
		return $block;
	}
);
