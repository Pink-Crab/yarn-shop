<?php
/**
 * Title: Site brand
 * Slug: loop-and-loom/site-brand
 * Categories: loop-and-loom
 * Inserter: no
 *
 * The original horizontal logo, with the compact logo in its place at phone width (style.css).
 *
 * @package Loop_And_Loom
 */

$loop_and_loom_home = home_url( '/' );
$loop_and_loom_alt  = __( 'Loop & Loom, home', 'loop-and-loom' );
?>
<!-- wp:group {"className":"site-brand","layout":{"type":"default"}} -->
<div class="wp-block-group site-brand"><!-- wp:image {"sizeSlug":"full","linkDestination":"custom","className":"site-brand__wide"} -->
<figure class="wp-block-image size-full site-brand__wide"><a href="<?php echo esc_url( $loop_and_loom_home ); ?>" rel="home"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/logo-woven-window-review03-horizontal.png' ) ); ?>" alt="<?php echo esc_attr( $loop_and_loom_alt ); ?>" width="340" height="72"/></a></figure>
<!-- /wp:image -->
<!-- wp:image {"sizeSlug":"full","linkDestination":"custom","className":"site-brand__compact"} -->
<figure class="wp-block-image size-full site-brand__compact"><a href="<?php echo esc_url( $loop_and_loom_home ); ?>" rel="home"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/logo-woven-window-review03-compact.png' ) ); ?>" alt="<?php echo esc_attr( $loop_and_loom_alt ); ?>" width="184" height="72"/></a></figure>
<!-- /wp:image --></div>
<!-- /wp:group -->
