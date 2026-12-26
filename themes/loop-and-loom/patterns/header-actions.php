<?php
/**
 * Title: Header search and bag
 * Slug: loop-and-loom/header-actions
 * Categories: loop-and-loom
 * Inserter: no
 *
 * Product search and the basket link; functions.php points the bag at the cart page and adds its item count.
 *
 * @package Loop_And_Loom
 */

$loop_and_loom_cart = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'cart' ) : home_url( '/' );
?>
<!-- wp:navigation {"metadata":{"ignoredHookedBlocks":["woocommerce/customer-account","woocommerce/mini-cart"]},"ariaLabel":"<?php echo esc_attr__( 'Search and bag', 'loop-and-loom' ); ?>","className":"stocked-yarn-nav site-header__actions","overlayMenu":"never","layout":{"type":"flex","justifyContent":"right","flexWrap":"nowrap"}} -->
<!-- wp:search {"label":"<?php echo esc_attr__( 'Search yarn', 'loop-and-loom' ); ?>","showLabel":false,"placeholder":"<?php echo esc_attr__( 'Search yarn', 'loop-and-loom' ); ?>","buttonText":"<?php echo esc_attr__( 'Search', 'loop-and-loom' ); ?>","buttonPosition":"button-only","query":{"post_type":"product"},"className":"site-header__search"} /-->
<!-- wp:navigation-link {"label":"<?php echo esc_attr__( 'Bag', 'loop-and-loom' ); ?>","url":"<?php echo esc_url( $loop_and_loom_cart ); ?>","className":"cart-nav-link"} /-->
<!-- /wp:navigation -->
