<?php
/**
 * Title: Footer content
 * Slug: loop-and-loom/footer-content
 * Categories: loop-and-loom
 * Inserter: no
 *
 * The shop and range links are placeholders that functions.php fills from WooCommerce. On a phone the company name
 * takes its own line (style.css), so the registration number never sits alone.
 *
 * @package Loop_And_Loom
 */

$loop_and_loom_shop  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$loop_and_loom_cart  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'cart' ) : home_url( '/' );
$loop_and_loom_email = loop_and_loom_contact_email();
?>
<!-- wp:group {"align":"wide","className":"site-footer__inner","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide site-footer__inner"><!-- wp:group {"className":"site-footer__columns","layout":{"type":"default"}} -->
<div class="wp-block-group site-footer__columns"><!-- wp:group {"className":"site-footer__shop","layout":{"type":"default"}} -->
<div class="wp-block-group site-footer__shop"><!-- wp:heading {"className":"is-style-footer-title","fontSize":"x-large"} -->
<h2 class="wp-block-heading is-style-footer-title has-x-large-font-size"><?php esc_html_e( 'Yarn clearance', 'loop-and-loom' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Odd lots and short runs.', 'loop-and-loom' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
<!-- wp:navigation {"metadata":{"ignoredHookedBlocks":["woocommerce/customer-account","woocommerce/mini-cart"]},"ariaLabel":"<?php echo esc_attr__( 'Shop', 'loop-and-loom' ); ?>","className":"stocked-yarn-nav site-footer__nav","overlayMenu":"never","layout":{"type":"flex","orientation":"vertical"}} -->
<!-- wp:navigation-link {"label":"<?php echo esc_attr__( 'Shop all', 'loop-and-loom' ); ?>","url":"<?php echo esc_url( $loop_and_loom_shop ); ?>","className":"shop-nav-link"} /-->
<!-- wp:navigation-link {"label":"<?php echo esc_attr__( 'Accessories', 'loop-and-loom' ); ?>","url":"<?php echo esc_url( $loop_and_loom_shop ); ?>","className":"accessories-nav-link"} /-->
<!-- wp:navigation-link {"label":"<?php echo esc_attr__( 'Bag', 'loop-and-loom' ); ?>","url":"<?php echo esc_url( $loop_and_loom_cart ); ?>","className":"cart-nav-link"} /-->
<!-- /wp:navigation -->
<!-- wp:navigation {"metadata":{"ignoredHookedBlocks":["woocommerce/customer-account","woocommerce/mini-cart"]},"ariaLabel":"<?php echo esc_attr__( 'Yarn ranges', 'loop-and-loom' ); ?>","className":"stocked-yarn-nav site-footer__nav","overlayMenu":"never","layout":{"type":"flex","orientation":"vertical"}} -->
<!-- wp:navigation-link {"label":"<?php echo esc_attr__( 'Yarn ranges', 'loop-and-loom' ); ?>","url":"<?php echo esc_url( $loop_and_loom_shop ); ?>","className":"yarn-ranges-nav-link"} /-->
<!-- /wp:navigation -->
<!-- wp:paragraph {"className":"site-footer__email"} -->
<p class="site-footer__email"><a href="<?php echo esc_url( 'mailto:' . $loop_and_loom_email ); ?>"><?php echo esc_html( $loop_and_loom_email ); ?></a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
<!-- wp:group {"className":"site-footer__company","layout":{"type":"default"}} -->
<div class="wp-block-group site-footer__company"><!-- wp:paragraph -->
<p><span class="site-footer__company-part"><?php esc_html_e( 'PinkCrab Limited', 'loop-and-loom' ); ?></span><span class="site-footer__company-joint"> · </span><span class="site-footer__company-part"><?php esc_html_e( 'Registered in England and Wales · 14867072', 'loop-and-loom' ); ?></span></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Registered office: Lyndene Bannerman Road, Kirkby-In-Ashfield, Nottingham, England, NG17 8DW', 'loop-and-loom' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
