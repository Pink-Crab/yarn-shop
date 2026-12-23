<?php
/** Theme setup and styles. */
add_action( 'wp_enqueue_scripts', function () {
    wp_enqueue_style( 'loop-and-loom', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
    if ( is_front_page() ) {
        wp_enqueue_style( 'loop-and-loom-home', get_theme_file_uri( 'assets/css/home.css' ), array( 'loop-and-loom' ), (string) filemtime( get_theme_file_path( 'assets/css/home.css' ) ) );
    }
    wp_enqueue_style( 'loop-and-loom-navigation', get_theme_file_uri( 'assets/css/primary-navigation.css' ), array( 'loop-and-loom' ), filemtime( get_theme_file_path( 'assets/css/primary-navigation.css' ) ) );
} );

/** Keep stocked yarn families in the primary menu in sync with WooCommerce. */
add_filter( 'render_block_data', function ( $block ) {
    if ( 'core/navigation' !== $block['blockName'] || empty( $block['attrs']['className'] ) || false === strpos( $block['attrs']['className'], 'stocked-yarn-nav' ) ) {
        return $block;
    }
    if ( ! function_exists( 'wc_get_page_id' ) || ! taxonomy_exists( 'product_cat' ) ) {
        return $block;
    }

    $yarn = get_term_by( 'slug', 'yarn', 'product_cat' );
    $families = $yarn ? get_terms( array(
        'taxonomy'   => 'product_cat',
        'parent'     => $yarn->term_id,
        'hide_empty' => true,
        'orderby'    => 'name',
        'order'      => 'ASC',
    ) ) : array();
    if ( is_wp_error( $families ) ) {
        $families = array();
    }

    $make_link = static function ( $attrs ) {
        $parsed = parse_blocks( '<!-- wp:navigation-link ' . wp_json_encode( $attrs ) . ' /-->' );
        return $parsed[0];
    };
    $links = array();
    foreach ( $block['innerBlocks'] ?? array() as $child ) {
        $class = $child['attrs']['className'] ?? '';
        if ( 'core/navigation-link' === $child['blockName'] && false !== strpos( $class, 'shop-nav-link' ) ) {
            $shop_id = wc_get_page_id( 'shop' );
            if ( $shop_id > 0 ) {
                $child['attrs']['id'] = $shop_id;
                $child['attrs']['kind'] = 'post-type';
                $child['attrs']['type'] = 'page';
                $child['attrs']['url'] = get_permalink( $shop_id );
            }
            $links[] = $child;
            foreach ( $families as $family ) {
                $url = get_term_link( $family );
                if ( is_wp_error( $url ) ) {
                    continue;
                }
                $links[] = $make_link( array(
                    'label' => $family->name,
                    'url'   => $url,
                    'id'    => $family->term_id,
                    'kind'  => 'taxonomy',
                    'type'  => 'product_cat',
                ) );
            }
            continue;
        }
        if ( 'core/navigation-link' === $child['blockName'] && false !== strpos( $class, 'cart-nav-link' ) ) {
            $cart_id = wc_get_page_id( 'cart' );
            if ( $cart_id > 0 ) {
                $child['attrs']['id'] = $cart_id;
                $child['attrs']['kind'] = 'post-type';
                $child['attrs']['type'] = 'page';
                $child['attrs']['url'] = get_permalink( $cart_id );
            }
        }
        $links[] = $child;
    }
    $block['innerBlocks'] = $links;
    $block['innerContent'] = array( "\n" );
    foreach ( $links as $ignored ) {
        $block['innerContent'][] = null;
        $block['innerContent'][] = "\n";
    }
    return $block;
} );
