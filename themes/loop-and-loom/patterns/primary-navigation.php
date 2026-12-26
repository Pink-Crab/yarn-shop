<?php
/**
 * Title: Primary navigation
 * Slug: loop-and-loom/primary-navigation
 * Categories: loop-and-loom
 * Inserter: no
 *
 * The links are placeholders that functions.php fills from WooCommerce: the shop page, the two largest stocked
 * yarn ranges and the Accessories category. On phones and tablets inc/header.php puts the Menu button in front of
 * this list, which then opens under the header with the contact email at its foot.
 *
 * @package Loop_And_Loom
 */

$loop_and_loom_shop  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$loop_and_loom_email = loop_and_loom_contact_email();
?>
<!-- wp:navigation {"metadata":{"ignoredHookedBlocks":["woocommerce/customer-account","woocommerce/mini-cart"]},"ariaLabel":"<?php echo esc_attr__( 'Main', 'loop-and-loom' ); ?>","className":"stocked-yarn-nav site-header__nav","overlayMenu":"never","layout":{"type":"flex","justifyContent":"center"}} -->
<!-- wp:navigation-link {"label":"<?php echo esc_attr__( 'All yarn', 'loop-and-loom' ); ?>","url":"<?php echo esc_url( $loop_and_loom_shop ); ?>","className":"shop-nav-link"} /-->
<!-- wp:navigation-link {"label":"<?php echo esc_attr__( 'Yarn ranges', 'loop-and-loom' ); ?>","url":"<?php echo esc_url( $loop_and_loom_shop ); ?>","className":"yarn-ranges-nav-link yarn-ranges-largest-2"} /-->
<!-- wp:navigation-link {"label":"<?php echo esc_attr__( 'Accessories', 'loop-and-loom' ); ?>","url":"<?php echo esc_url( $loop_and_loom_shop ); ?>","className":"accessories-nav-link"} /-->
<!-- wp:navigation-link {"label":"<?php echo esc_attr( $loop_and_loom_email ); ?>","url":"<?php echo esc_url( 'mailto:' . $loop_and_loom_email ); ?>","className":"site-header__email"} /-->
<!-- /wp:navigation -->
