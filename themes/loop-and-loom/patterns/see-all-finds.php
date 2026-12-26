<?php
/**
 * Title: See all finds link
 * Slug: loop-and-loom/see-all-finds
 * Categories: loop-and-loom
 * Inserter: no
 *
 * @package Loop_And_Loom
 */

?>
<!-- wp:paragraph {"className":"product-more__link"} -->
<p class="product-more__link"><a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'See all finds', 'loop-and-loom' ); ?></a></p>
<!-- /wp:paragraph -->
