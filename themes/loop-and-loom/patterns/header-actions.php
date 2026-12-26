<?php
/**
 * Title: Header search and bag
 * Slug: loop-and-loom/header-actions
 * Categories: loop-and-loom
 * Inserter: no
 *
 * Product search and the basket link; functions.php points the bag at the cart page and adds its item count. The
 * search field is open on phones and tablets; at desktop width style.css folds it behind the Search button. The group
 * only holds the two together at desktop width; below it they take their own places in the header bar.
 *
 * @package Loop_And_Loom
 */

$loop_and_loom_cart = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'cart' ) : home_url( '/' );
?>
<!-- wp:group {"className":"site-header__tools","layout":{"type":"default"}} -->
<div class="wp-block-group site-header__tools"><!-- wp:search {"label":"<?php echo esc_attr__( 'Search yarn', 'loop-and-loom' ); ?>","showLabel":false,"placeholder":"<?php echo esc_attr__( 'Search yarn', 'loop-and-loom' ); ?>","buttonText":"<?php echo esc_attr__( 'Search', 'loop-and-loom' ); ?>","buttonPosition":"button-inside","query":{"post_type":"product"},"className":"site-header__search"} /-->
<!-- wp:navigation {"metadata":{"ignoredHookedBlocks":["woocommerce/customer-account","woocommerce/mini-cart"]},"ariaLabel":"<?php echo esc_attr__( 'Bag', 'loop-and-loom' ); ?>","className":"stocked-yarn-nav site-header__actions","overlayMenu":"never","layout":{"type":"flex","justifyContent":"right","flexWrap":"nowrap"}} -->
<!-- wp:navigation-link {"label":"<?php echo esc_attr__( 'Bag', 'loop-and-loom' ); ?>","url":"<?php echo esc_url( $loop_and_loom_cart ); ?>","className":"cart-nav-link"} /-->
<!-- /wp:navigation --></div>
<!-- /wp:group -->
