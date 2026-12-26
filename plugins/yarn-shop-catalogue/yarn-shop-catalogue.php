<?php
/**
 * Plugin Name: Yarn Shop Catalogue
 * Description: Archive filters, sold-state handling and product facts for the Loop & Loom block theme, driven by WooCommerce data.
 * Version: 0.1.0
 * Requires at least: 6.8
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 * WC requires at least: 9.0
 * WC tested up to: 11.3.1
 * Text Domain: yarn-shop-catalogue
 *
 * @package Yarn_Shop_Catalogue
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read the shopper's filter choices from the query string.
 *
 * @return array{sold: bool, fibre: string[], min_price: string, max_price: string, search: string}
 */
function yarn_shop_catalogue_params(): array {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only catalogue filters in a public URL.
	$fibre = isset( $_GET['fibre'] ) && is_array( $_GET['fibre'] ) ? array_map( 'sanitize_title', array_map( 'strval', array_filter( wp_unslash( $_GET['fibre'] ), 'is_scalar' ) ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value passes through sanitize_title().
	$min   = isset( $_GET['min_price'] ) ? sanitize_text_field( wp_unslash( $_GET['min_price'] ) ) : '';
	$max   = isset( $_GET['max_price'] ) ? sanitize_text_field( wp_unslash( $_GET['max_price'] ) ) : '';
	$term  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$sold  = isset( $_GET['sold'] ) && '1' === $_GET['sold'];
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	return array(
		'sold'      => $sold,
		'fibre'     => array_values(
			array_filter(
				$fibre,
				static function ( $slug ) {
					return '' !== $slug;
				}
			)
		),
		'min_price' => is_numeric( $min ) ? (string) abs( (float) $min ) : '',
		'max_price' => is_numeric( $max ) ? (string) abs( (float) $max ) : '',
		'search'    => $term,
	);
}

/**
 * Whether a query is the shop, a product category or a product search.
 *
 * @param WP_Query $query Query to test.
 * @return bool
 */
function yarn_shop_catalogue_is_listing( WP_Query $query ): bool {
	if ( is_admin() || ! $query->is_main_query() ) {
		return false;
	}
	return $query->is_post_type_archive( 'product' ) || $query->is_tax( 'product_cat' ) || ( $query->is_search() && 'product' === $query->get( 'post_type' ) );
}

/**
 * Build the extra taxonomy clauses that match the current choices.
 *
 * @param array{sold: bool, fibre: string[], min_price: string, max_price: string, search: string} $params Filter choices.
 * @param bool                                                                                     $with_fibre Whether the fibre choice applies.
 * @return array<int|string, mixed>
 */
function yarn_shop_catalogue_tax_clauses( array $params, bool $with_fibre = true ): array {
	$clauses = array();
	if ( ! $params['sold'] ) {
		$clauses[] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'name',
			'terms'    => array( 'outofstock' ),
			'operator' => 'NOT IN',
		);
	}
	if ( $with_fibre && count( $params['fibre'] ) > 0 ) {
		$clauses[] = array(
			'taxonomy' => 'pa_fibre-material',
			'field'    => 'slug',
			'terms'    => $params['fibre'],
		);
	}
	return $clauses;
}

add_action(
	'pre_get_posts',
	function ( WP_Query $query ) {
		if ( ! yarn_shop_catalogue_is_listing( $query ) ) {
			return;
		}
		$extra = yarn_shop_catalogue_tax_clauses( yarn_shop_catalogue_params() );
		if ( count( $extra ) === 0 ) {
			return;
		}
		$tax = $query->get( 'tax_query' );
		$tax = is_array( $tax ) ? $tax : array();
		$query->set( 'tax_query', array_merge( array( 'relation' => 'AND' ), $tax, $extra ) );
	},
	20
);

/**
 * Count published products matching the current choices.
 *
 * @param array{sold: bool, fibre: string[], min_price: string, max_price: string, search: string} $params Filter choices.
 * @param array<int, mixed>                                                                        $extra_tax Extra taxonomy clauses, for example the kind being counted.
 * @param bool                                                                                     $with_fibre Whether the fibre choice applies.
 * @return int
 */
function yarn_shop_catalogue_count( array $params, array $extra_tax = array(), bool $with_fibre = true ): int {
	$args = array(
		'post_type'              => 'product',
		'post_status'            => 'publish',
		'fields'                 => 'ids',
		'posts_per_page'         => 1,
		'no_found_rows'          => false,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
		'tax_query'              => array_merge( array( 'relation' => 'AND' ), yarn_shop_catalogue_tax_clauses( $params, $with_fibre ), $extra_tax ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Few facet counts per archive view.
	);
	if ( '' !== $params['search'] ) {
		$args['s'] = $params['search'];
	}
	if ( '' !== $params['min_price'] || '' !== $params['max_price'] ) {
		$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Mirrors the WooCommerce price filter.
			array(
				'key'     => '_price',
				'value'   => array( '' !== $params['min_price'] ? (float) $params['min_price'] : 0, '' !== $params['max_price'] ? (float) $params['max_price'] : 999999 ),
				'compare' => 'BETWEEN',
				'type'    => 'DECIMAL(10,2)',
			),
		);
	}
	$query = new WP_Query( $args );
	return (int) $query->found_posts;
}

/**
 * Archive URL for a kind, keeping the other choices.
 *
 * @param string|WP_Term $kind Shop or a category term.
 * @return string
 */
function yarn_shop_catalogue_kind_url( $kind ): string {
	$base = $kind instanceof WP_Term ? get_term_link( $kind ) : get_permalink( wc_get_page_id( 'shop' ) );
	if ( ! is_string( $base ) ) {
		return '';
	}
	$keep = array_filter(
		array(
			's'         => yarn_shop_catalogue_params()['search'],
			'post_type' => '' !== yarn_shop_catalogue_params()['search'] ? 'product' : '',
			'sold'      => yarn_shop_catalogue_params()['sold'] ? '1' : '',
			'fibre'     => yarn_shop_catalogue_params()['fibre'],
			'min_price' => yarn_shop_catalogue_params()['min_price'],
			'max_price' => yarn_shop_catalogue_params()['max_price'],
		),
		static function ( $value ) {
			return '' !== $value && array() !== $value;
		}
	);
	return add_query_arg( $keep, $base );
}

/**
 * Print one labelled form field: the label, the input and any extra markup after it.
 *
 * @param string               $type  Input type, for example checkbox, number or search.
 * @param string               $id    Input id, also the label's for.
 * @param string               $name  Input name.
 * @param string               $label Label text, plain.
 * @param string               $value Input value.
 * @param array<string, mixed> $args  Optional: checked (bool, checkboxes), wrap (bool, wrap in a p, default true), attrs (extra attributes as name => value), after (markup after the field, span with class only).
 * @return string
 */
function yarn_shop_catalogue_field( string $type, string $id, string $name, string $label, string $value = '', array $args = array() ): string {
	$args  = wp_parse_args(
		$args,
		array(
			'checked' => false,
			'wrap'    => true,
			'attrs'   => array(),
			'after'   => '',
		)
	);
	$attrs = '';
	foreach ( $args['attrs'] as $attr => $attr_value ) {
		$attrs .= ' ' . esc_attr( (string) $attr ) . '="' . esc_attr( (string) $attr_value ) . '"';
	}
	$checkable = in_array( $type, array( 'checkbox', 'radio' ), true );
	$input     = '<input type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . $attrs . ( $checkable ? checked( (bool) $args['checked'], true, false ) : '' ) . '>';
	$text      = '<label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
	$field     = $checkable ? $input . ' ' . $text : $text . ' ' . $input;
	$after     = '' === $args['after'] ? '' : ' ' . wp_kses( (string) $args['after'], array( 'span' => array( 'class' => true ) ) );
	return true === (bool) $args['wrap'] ? '<p>' . $field . $after . '</p>' : $field . $after;
}

/**
 * Render the archive filter form.
 *
 * @return string
 */
function yarn_shop_catalogue_render_filters(): string {
	if ( ! function_exists( 'wc_get_page_id' ) ) {
		return '';
	}
	$params  = yarn_shop_catalogue_params();
	$current = get_queried_object();
	$yarn    = get_term_by( 'slug', 'yarn', 'product_cat' );
	$acc     = get_term_by( 'slug', 'accessories', 'product_cat' );
	$kinds   = array(
		array(
			'label'  => __( 'All finds', 'yarn-shop-catalogue' ),
			'url'    => yarn_shop_catalogue_kind_url( 'shop' ),
			'count'  => yarn_shop_catalogue_count( $params ),
			'active' => ! ( $current instanceof WP_Term ),
		),
	);
	foreach ( array( $yarn, $acc ) as $term ) {
		if ( $term instanceof WP_Term ) {
			$kinds[] = array(
				'label'  => $term->name,
				'url'    => yarn_shop_catalogue_kind_url( $term ),
				'count'  => yarn_shop_catalogue_count(
					$params,
					array(
						array(
							'taxonomy' => 'product_cat',
							'field'    => 'term_id',
							'terms'    => array( $term->term_id ),
						),
					)
				),
				'active' => $current instanceof WP_Term && $current->term_id === $term->term_id,
			);
		}
	}
	$kind_scope = array();
	if ( $current instanceof WP_Term && 'product_cat' === $current->taxonomy ) {
		$kind_scope[] = array(
			'taxonomy' => 'product_cat',
			'field'    => 'term_id',
			'terms'    => array( $current->term_id ),
		);
	}

	$action = $current instanceof WP_Term ? get_term_link( $current ) : get_permalink( wc_get_page_id( 'shop' ) );
	$out    = '<form ' . get_block_wrapper_attributes( array( 'class' => 'yarn-shop-filters' ) ) . ' method="get" action="' . esc_url( is_string( $action ) ? $action : (string) wc_get_page_permalink( 'shop' ) ) . '" aria-label="' . esc_attr__( 'Filter finds', 'yarn-shop-catalogue' ) . '">';
	$out   .= '<h2 class="yarn-shop-filters__title">' . esc_html__( 'Filter', 'yarn-shop-catalogue' ) . '</h2>';
	if ( '' !== $params['search'] ) {
		$out .= '<input type="hidden" name="s" value="' . esc_attr( $params['search'] ) . '"><input type="hidden" name="post_type" value="product">';
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Sort order is carried through the filter form.
	$orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : '';
	if ( '' !== $orderby ) {
		$out .= '<input type="hidden" name="orderby" value="' . esc_attr( $orderby ) . '">';
	}

	$out .= '<nav class="yarn-shop-filters__group" aria-label="' . esc_attr__( 'Kind', 'yarn-shop-catalogue' ) . '"><h3>' . esc_html__( 'Kind', 'yarn-shop-catalogue' ) . '</h3><ul>';
	foreach ( $kinds as $kind ) {
		$out .= '<li><a href="' . esc_url( $kind['url'] ) . '"' . ( $kind['active'] ? ' aria-current="page"' : '' ) . '>' . esc_html( $kind['label'] ) . '</a> <span class="yarn-shop-filters__count">' . esc_html( (string) $kind['count'] ) . '</span></li>';
	}
	$out .= '</ul></nav>';

	$fibres = get_terms(
		array(
			'taxonomy'   => 'pa_fibre-material',
			'hide_empty' => true,
		)
	);
	if ( is_array( $fibres ) && count( $fibres ) > 0 ) {
		$out .= '<fieldset class="yarn-shop-filters__group"><legend>' . esc_html__( 'Fibre', 'yarn-shop-catalogue' ) . '</legend>';
		foreach ( $fibres as $fibre ) {
			$count = yarn_shop_catalogue_count(
				$params,
				array_merge(
					$kind_scope,
					array(
						array(
							'taxonomy' => 'pa_fibre-material',
							'field'    => 'term_id',
							'terms'    => array( $fibre->term_id ),
						),
					)
				),
				false
			);
			$out  .= yarn_shop_catalogue_field(
				'checkbox',
				'fibre-' . $fibre->slug,
				'fibre[]',
				$fibre->name,
				$fibre->slug,
				array(
					'checked' => in_array( $fibre->slug, $params['fibre'], true ),
					'after'   => '<span class="yarn-shop-filters__count">' . esc_html( (string) $count ) . '</span>',
				)
			);
		}
		$out .= '</fieldset>';
	}

	$out        .= '<fieldset class="yarn-shop-filters__group yarn-shop-filters__price"><legend>' . esc_html__( 'Price (£)', 'yarn-shop-catalogue' ) . '</legend>';
	$price_attrs = array(
		'inputmode' => 'decimal',
		'min'       => '0',
		'step'      => '0.5',
	);
	$out        .= yarn_shop_catalogue_field( 'number', 'yarn-min-price', 'min_price', __( 'From', 'yarn-shop-catalogue' ), $params['min_price'], array( 'attrs' => $price_attrs ) );
	$out        .= yarn_shop_catalogue_field( 'number', 'yarn-max-price', 'max_price', __( 'To', 'yarn-shop-catalogue' ), $params['max_price'], array( 'attrs' => $price_attrs ) ) . '</fieldset>';

	$out .= '<fieldset class="yarn-shop-filters__group"><legend>' . esc_html__( 'Availability', 'yarn-shop-catalogue' ) . '</legend>';
	$out .= yarn_shop_catalogue_field( 'checkbox', 'yarn-sold', 'sold', __( 'Include sold finds', 'yarn-shop-catalogue' ), '1', array( 'checked' => $params['sold'] ) ) . '</fieldset>';

	$clear = $current instanceof WP_Term ? $action : get_permalink( wc_get_page_id( 'shop' ) );
	$out  .= '<p class="yarn-shop-filters__actions"><button type="submit" class="yarn-shop-button wp-element-button">' . esc_html__( 'Apply filters', 'yarn-shop-catalogue' ) . '</button> <a href="' . esc_url( is_string( $clear ) ? $clear : '' ) . '">' . esc_html__( 'Clear filters', 'yarn-shop-catalogue' ) . '</a></p></form>';
	return $out;
}

/**
 * Render the page search form and the active search note.
 *
 * @return string
 */
function yarn_shop_catalogue_render_search(): string {
	if ( ! function_exists( 'wc_get_page_id' ) ) {
		return '';
	}
	$search = yarn_shop_catalogue_params()['search'];
	$out    = '<form ' . get_block_wrapper_attributes( array( 'class' => 'yarn-shop-page-search' ) ) . ' role="search" method="get" action="' . esc_url( home_url( '/' ) ) . '">' . yarn_shop_catalogue_field( 'search', 'yarn-page-search', 's', __( 'Search all finds', 'yarn-shop-catalogue' ), $search, array( 'wrap' => false ) ) . '<input type="hidden" name="post_type" value="product"><button type="submit" class="yarn-shop-button wp-element-button">' . esc_html__( 'Search', 'yarn-shop-catalogue' ) . '</button></form>';
	if ( '' !== $search ) {
		$out .= '<p class="yarn-shop-search-note">' . sprintf(
			/* translators: %s: search words. */
			esc_html__( 'Showing results for “%s”.', 'yarn-shop-catalogue' ),
			esc_html( $search )
		) . ' <a href="' . esc_url( (string) get_permalink( wc_get_page_id( 'shop' ) ) ) . '">' . esc_html__( 'Clear search', 'yarn-shop-catalogue' ) . '</a></p>';
	}
	return $out;
}

/**
 * Render the pack line for the product in context.
 *
 * @param array<string, mixed> $attributes Block attributes (unused).
 * @param string               $content Unused.
 * @param WP_Block             $block Block instance.
 * @return string
 */
function yarn_shop_catalogue_render_pack( array $attributes, string $content, WP_Block $block ): string {
	$id      = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : get_the_ID();
	$product = $id > 0 ? wc_get_product( $id ) : false;
	if ( ! $product instanceof WC_Product ) {
		return '';
	}
	$value = trim( (string) $product->get_attribute( 'pa_sale-unit' ) );
	return '' === $value ? '' : '<p ' . get_block_wrapper_attributes( array( 'class' => 'yarn-shop-fact' ) ) . '>' . esc_html( $value ) . '</p>';
}

/**
 * Render the one-off line and sold guidance for the product page.
 *
 * @return string
 */
function yarn_shop_catalogue_render_availability(): string {
	$product = wc_get_product( get_the_ID() );
	if ( ! $product instanceof WC_Product ) {
		return '';
	}
	if ( ! $product->is_in_stock() ) {
		$cat  = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'orderby' => 'parent' ) );
		$out  = '<div ' . get_block_wrapper_attributes( array( 'class' => 'yarn-shop-sold' ) ) . '><p>' . esc_html__( 'This find has gone and is not available to buy.', 'yarn-shop-catalogue' ) . '</p>';
		$out .= '<p><a href="' . esc_url( (string) get_permalink( wc_get_page_id( 'shop' ) ) ) . '">' . esc_html__( 'See other finds', 'yarn-shop-catalogue' ) . '</a>';
		$last = is_array( $cat ) && count( $cat ) > 0 ? $cat[ count( $cat ) - 1 ] : null;
		$link = $last instanceof WP_Term ? get_term_link( $last ) : null;
		if ( $last instanceof WP_Term && is_string( $link ) ) {
			/* translators: %s: category name. */
			$out .= ' · <a href="' . esc_url( $link ) . '">' . esc_html( sprintf( __( 'More in %s', 'yarn-shop-catalogue' ), $last->name ) ) . '</a>';
		}
		return $out . '</p></div>';
	}
	if ( $product->managing_stock() && 1 === (int) $product->get_stock_quantity() ) {
		return '<p ' . get_block_wrapper_attributes( array( 'class' => 'yarn-shop-oneoff' ) ) . '>' . esc_html__( 'A one-off: this is the only one in stock. Once it has sold, it’s gone.', 'yarn-shop-catalogue' ) . '</p>';
	}
	return '';
}

add_action(
	'init',
	function () {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return;
		}
		foreach ( array( 'catalogue-filters', 'catalogue-search', 'product-pack', 'product-availability' ) as $block ) {
			register_block_type( __DIR__ . '/blocks/' . $block );
		}
	}
);

/**
 * Show "Sold" instead of a price for sold products, and no basket form.
 *
 * @param string               $content Block HTML.
 * @param array<string, mixed> $block Parsed block.
 * @param WP_Block             $instance Block instance.
 * @return string
 */
function yarn_shop_catalogue_sold_blocks( string $content, array $block, $instance = null ): string {
	$name = $block['blockName'] ?? '';
	if ( 'woocommerce/product-price' !== $name && 'woocommerce/add-to-cart-form' !== $name ) {
		return $content;
	}
	$id      = ( $instance instanceof WP_Block && isset( $instance->context['postId'] ) ) ? (int) $instance->context['postId'] : (int) get_the_ID();
	$product = $id > 0 ? wc_get_product( $id ) : false;
	if ( ! $product instanceof WC_Product || $product->is_in_stock() ) {
		return $content;
	}
	return 'woocommerce/product-price' === $name ? '<p class="yarn-shop-sold-price">' . esc_html__( 'Sold', 'yarn-shop-catalogue' ) . '</p>' : '';
}
add_filter( 'render_block', 'yarn_shop_catalogue_sold_blocks', 5, 3 );

/**
 * Use the shop's own wording on basket buttons.
 *
 * @return string
 */
function yarn_shop_catalogue_button_text(): string {
	return __( 'Add to basket', 'yarn-shop-catalogue' );
}
add_filter( 'woocommerce_product_single_add_to_cart_text', 'yarn_shop_catalogue_button_text' );
add_filter( 'woocommerce_product_add_to_cart_text', 'yarn_shop_catalogue_button_text' );

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);
