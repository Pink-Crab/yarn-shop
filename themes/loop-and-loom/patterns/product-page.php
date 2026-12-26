<?php
/**
 * Title: Product page body
 * Slug: loop-and-loom/product-page
 * Categories: loop-and-loom
 * Inserter: no
 *
 * The single product, as on the Product board: the path, the product's photograph on a stone square with its
 * gallery close-ups below, then its name, price and what the price buys, the offers that apply, the shade row, stock,
 * quantity and Add to bag, its description and yarn details; then three related yarns as product tiles. Everything
 * shown comes from WooCommerce and the shop plugins at render time (inc/product.php).
 *
 * @package Loop_And_Loom
 */

$loop_and_loom_product = loop_and_loom_product();
if ( null === $loop_and_loom_product ) {
	return;
}
$loop_and_loom_photo    = loop_and_loom_product_photo( $loop_and_loom_product );
$loop_and_loom_close    = $loop_and_loom_product->get_gallery_image_ids();
$loop_and_loom_shades   = loop_and_loom_product_shades( $loop_and_loom_product );
$loop_and_loom_buying   = loop_and_loom_product_buying( $loop_and_loom_product );
$loop_and_loom_details  = loop_and_loom_product_details( $loop_and_loom_product, array() !== $loop_and_loom_shades, $loop_and_loom_buying['unit_whole'] );
$loop_and_loom_in_stock = $loop_and_loom_product->is_in_stock();
?>
<!-- wp:group {"tagName":"main","anchor":"main","className":"product-main","layout":{"type":"constrained"}} -->
<main id="main" class="wp-block-group product-main"><!-- wp:woocommerce/breadcrumbs {"align":"wide","className":"product-path","fontSize":"control"} /-->
<!-- wp:woocommerce/store-notices {"align":"wide"} /-->
<!-- wp:group {"align":"wide","className":"product-layout","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide product-layout"><!-- wp:group {"className":"product-photos","layout":{"type":"default"}} -->
<div class="wp-block-group product-photos">
<?php if ( $loop_and_loom_photo > 0 ) : ?>
<!-- wp:image {"id":<?php echo absint( $loop_and_loom_photo ); ?>,"sizeSlug":"large","linkDestination":"none","className":"product-photos__main"} -->
<figure class="wp-block-image size-large product-photos__main"><?php echo loop_and_loom_product_image( $loop_and_loom_photo, 'large', '(min-width: 782px) 690px, 100vw', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() escapes its own attributes. ?></figure>
<!-- /wp:image -->
<?php endif; ?>
<?php if ( array() !== $loop_and_loom_close ) : ?>
<!-- wp:group {"className":"product-photos__close","layout":{"type":"default"}} -->
<div class="wp-block-group product-photos__close">
	<?php foreach ( $loop_and_loom_close as $loop_and_loom_close_id ) : ?>
<!-- wp:image {"id":<?php echo absint( $loop_and_loom_close_id ); ?>,"sizeSlug":"medium_large","linkDestination":"none"} -->
<figure class="wp-block-image size-medium_large"><?php echo loop_and_loom_product_image( $loop_and_loom_close_id, 'medium_large', '(min-width: 782px) 337px, 50vw' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- As above. ?></figure>
<!-- /wp:image -->
	<?php endforeach; ?>
</div>
<!-- /wp:group -->
<?php endif; ?>
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"product-buy","layout":{"type":"default"}} -->
<div class="wp-block-group product-buy"><!-- wp:post-title {"level":1,"fontSize":"headline","__woocommerceNamespace":"woocommerce/product-query/product-title"} /-->
<!-- wp:group {"className":"product-price-line","layout":{"type":"default"}} -->
<div class="wp-block-group product-price-line"><!-- wp:woocommerce/product-price {"fontSize":"x-large"} /-->
<?php if ( $loop_and_loom_in_stock && '' !== $loop_and_loom_buying['unit'] ) : ?>
<!-- wp:paragraph {"className":"product-price-line__unit","fontSize":"control"} -->
<p class="product-price-line__unit has-control-font-size"><?php echo esc_html( $loop_and_loom_buying['unit'] ); ?></p>
<!-- /wp:paragraph -->
<?php endif; ?>
</div>
<!-- /wp:group -->
<?php foreach ( $loop_and_loom_buying['offers'] as $loop_and_loom_offer ) : ?>
<!-- wp:paragraph {"className":"product-offer","fontSize":"large"} -->
<p class="product-offer has-large-font-size"><?php echo esc_html( $loop_and_loom_offer ); ?></p>
<!-- /wp:paragraph -->
<?php endforeach; ?>
<?php if ( array() !== $loop_and_loom_shades ) : ?>
<!-- wp:group {"tagName":"nav","className":"product-shades","ariaLabel":"<?php echo esc_attr__( 'Colour', 'loop-and-loom' ); ?>","layout":{"type":"default"}} -->
<nav class="wp-block-group product-shades" aria-label="<?php esc_attr_e( 'Colour', 'loop-and-loom' ); ?>"><!-- wp:paragraph {"className":"product-shades__label","fontSize":"large"} -->
<p class="product-shades__label has-large-font-size" aria-hidden="true"><?php esc_html_e( 'Colour', 'loop-and-loom' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:list {"className":"product-shades__list"} -->
<ul class="wp-block-list product-shades__list">
	<?php foreach ( $loop_and_loom_shades as $loop_and_loom_shade ) : ?>
<!-- wp:list-item -->
<li><a class="product-shades__link" href="<?php echo esc_url( $loop_and_loom_shade['url'] ); ?>"<?php echo $loop_and_loom_shade['current'] ? ' aria-current="page"' : ''; ?>><span class="product-shades__swatch"><?php echo wp_get_attachment_image( $loop_and_loom_shade['photo'], 'thumbnail', false, array( 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() escapes its own attributes. ?></span><span class="product-shades__code"><span class="screen-reader-text"><?php esc_html_e( 'Colour', 'loop-and-loom' ); ?> </span><?php echo esc_html( $loop_and_loom_shade['label'] ); ?></span></a></li>
<!-- /wp:list-item -->
	<?php endforeach; ?>
</ul>
<!-- /wp:list --></nav>
<!-- /wp:group -->
<?php endif; ?>
<!-- wp:yarn-shop/product-availability /-->
<!-- wp:woocommerce/add-to-cart-form {"quantitySelectorStyle":"stepper","className":"product-cart"} /-->
<?php if ( '' !== trim( $loop_and_loom_product->get_description() ) ) : ?>
<!-- wp:post-content {"className":"product-description","layout":{"type":"default"}} /-->
<?php endif; ?>
<?php if ( array() !== $loop_and_loom_details ) : ?>
<!-- wp:heading {"className":"product-details__title","fontSize":"large"} -->
<h2 class="wp-block-heading product-details__title has-large-font-size"><?php esc_html_e( 'Yarn details', 'loop-and-loom' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:table {"className":"product-details"} -->
<figure class="wp-block-table product-details"><table><caption class="screen-reader-text"><?php esc_html_e( 'Yarn details', 'loop-and-loom' ); ?></caption><tbody>
	<?php foreach ( $loop_and_loom_details as $loop_and_loom_detail ) : ?>
<tr><th scope="row"><?php echo esc_html( $loop_and_loom_detail['label'] ); ?></th><td><?php echo esc_html( $loop_and_loom_detail['value'] ); ?></td></tr>
	<?php endforeach; ?>
</tbody></table></figure>
<!-- /wp:table -->
<?php endif; ?>
</div>
<!-- /wp:group --></div>
<!-- /wp:group -->
<?php if ( loop_and_loom_product_has_related( $loop_and_loom_product ) ) : ?>
<!-- wp:group {"tagName":"section","align":"wide","className":"product-related","layout":{"type":"default"}} -->
<section class="wp-block-group alignwide product-related"><!-- wp:group {"className":"product-related__head","layout":{"type":"default"}} -->
<div class="wp-block-group product-related__head"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Related yarns', 'loop-and-loom' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"product-related__all","fontSize":"control"} -->
<p class="product-related__all has-control-font-size"><a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Shop all yarn', 'loop-and-loom' ); ?></a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
<!-- wp:woocommerce/product-collection {"queryId":1,"query":{"perPage":3,"pages":1,"offset":0,"postType":"product","order":"asc","orderBy":"title","search":"","exclude":[],"inherit":false,"taxQuery":[],"isProductCollectionBlock":true,"woocommerceOnSale":false,"woocommerceStockStatus":["instock"],"woocommerceAttributes":[],"woocommerceHandPickedProducts":[],"filterable":false,"relatedBy":{"categories":true,"tags":true}},"tagName":"div","displayLayout":{"type":"flex","columns":3,"shrinkColumns":true},"collection":"woocommerce/product-collection/related","hideControls":["inherit"],"queryContextIncludes":["collection"],"className":"product-tiles"} -->
<div class="wp-block-woocommerce-product-collection product-tiles"><!-- wp:woocommerce/product-template -->
<!-- wp:woocommerce/product-image {"showSaleBadge":false,"imageSizing":"single","isDescendentOfQueryLoop":true,"scale":"contain"} /-->
<!-- wp:post-title {"level":3,"isLink":true,"className":"is-style-product-card","__woocommerceNamespace":"woocommerce/product-collection/product-title"} /-->
<!-- wp:yarn-shop/product-pack /-->
<!-- wp:woocommerce/product-price {"isDescendentOfQueryLoop":true,"className":"is-style-product-card","fontSize":"control"} /-->
<!-- /wp:woocommerce/product-template --></div>
<!-- /wp:woocommerce/product-collection --></section>
<!-- /wp:group -->
<?php endif; ?>
</main>
<!-- /wp:group -->
