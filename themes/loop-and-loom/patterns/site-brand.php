<?php
/**
 * Title: Site brand
 * Slug: loop-and-loom/site-brand
 * Categories: loop-and-loom
 * Inserter: no
 *
 * The original horizontal logo at every width; style.css sizes it from 150px on a narrow phone to the desktop board.
 *
 * @package Loop_And_Loom
 */

?>
<!-- wp:image {"sizeSlug":"full","linkDestination":"custom","className":"site-brand"} -->
<figure class="wp-block-image size-full site-brand"><a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/logo-woven-window-review03-horizontal.png' ) ); ?>" alt="<?php echo esc_attr__( 'Loop & Loom, home', 'loop-and-loom' ); ?>" width="340" height="72"/></a></figure>
<!-- /wp:image -->
