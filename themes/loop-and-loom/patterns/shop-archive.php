<?php
/**
 * Title: Shop archive body
 * Slug: loop-and-loom/shop-archive
 * Categories: loop-and-loom
 * Inserter: no
 *
 * The all-yarn page, the range archives and product search: the heading with the live product count, the filter and
 * sort bar (yarn-shop/catalogue-filters), the range row, twelve product tiles and the way to the next twelve. The
 * heading, count, ranges and page links come from WooCommerce at render time (inc/shop.php).
 *
 * @package Loop_And_Loom
 */

$loop_and_loom_ranges = loop_and_loom_shop_ranges();
$loop_and_loom_more   = loop_and_loom_shop_more();
$loop_and_loom_shop   = wc_get_page_permalink( 'shop' );
?>
<!-- wp:group {"tagName":"main","anchor":"main","className":"shop-main","layout":{"type":"constrained"}} -->
<main id="main" class="wp-block-group shop-main"><!-- wp:group {"align":"wide","className":"shop-head","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide shop-head"><!-- wp:group {"className":"shop-head__title","layout":{"type":"default"}} -->
<div class="wp-block-group shop-head__title"><!-- wp:heading {"level":1,"fontSize":"display"} -->
<h1 class="wp-block-heading has-display-font-size"><?php echo esc_html( loop_and_loom_shop_title() ); ?></h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"shop-head__count","fontSize":"lead"} -->
<p class="shop-head__count has-lead-font-size"><?php echo esc_html( loop_and_loom_shop_count() ); ?>
<?php if ( is_search() ) : ?>
	<a href="<?php echo esc_url( $loop_and_loom_shop ); ?>"><?php esc_html_e( 'Clear search', 'loop-and-loom' ); ?></a>
<?php endif; ?>
</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
<!-- wp:yarn-shop/catalogue-filters /-->
<!-- wp:group {"tagName":"nav","ariaLabel":"<?php echo esc_attr__( 'Yarn ranges', 'loop-and-loom' ); ?>","className":"shop-ranges","layout":{"type":"default"}} -->
<nav class="wp-block-group shop-ranges" aria-label="<?php esc_attr_e( 'Yarn ranges', 'loop-and-loom' ); ?>"><!-- wp:list -->
<ul class="wp-block-list">
<?php foreach ( $loop_and_loom_ranges as $loop_and_loom_range ) : ?>
<!-- wp:list-item -->
<li><a href="<?php echo esc_url( $loop_and_loom_range['url'] ); ?>"<?php echo $loop_and_loom_range['current'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $loop_and_loom_range['label'] ); ?></a></li>
<!-- /wp:list-item -->
<?php endforeach; ?>
</ul>
<!-- /wp:list --></nav>
<!-- /wp:group --></div>
<!-- /wp:group -->
<!-- wp:term-description {"align":"wide","className":"shop-description"} /-->
<!-- wp:woocommerce/store-notices /-->
<!-- wp:woocommerce/product-collection {"queryId":0,"query":{"isProductCollectionBlock":true,"perPage":12,"postType":"product","order":"desc","orderBy":"date","inherit":true},"tagName":"div","displayLayout":{"type":"flex","columns":3,"shrinkColumns":true},"align":"wide","className":"shop-collection product-tiles"} -->
<div class="wp-block-woocommerce-product-collection alignwide shop-collection product-tiles"><!-- wp:woocommerce/product-template -->
<!-- wp:woocommerce/product-image {"showSaleBadge":false,"imageSizing":"single","isDescendentOfQueryLoop":true,"scale":"contain"} /-->
<!-- wp:post-title {"level":2,"isLink":true,"className":"is-style-product-card","__woocommerceNamespace":"woocommerce/product-collection/product-title"} /-->
<!-- wp:yarn-shop/product-pack /-->
<!-- wp:woocommerce/product-price {"isDescendentOfQueryLoop":true,"className":"is-style-product-card","fontSize":"control"} /-->
<!-- /wp:woocommerce/product-template -->
<!-- wp:woocommerce/product-collection-no-results -->
<!-- wp:group {"className":"collection-empty","layout":{"type":"default"}} -->
<div class="wp-block-group collection-empty"><!-- wp:paragraph {"fontSize":"lead"} -->
<p class="has-lead-font-size"><?php esc_html_e( 'Nothing in the shop matches these choices.', 'loop-and-loom' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"fontSize":"control"} -->
<p class="has-control-font-size"><a href="<?php echo esc_url( $loop_and_loom_shop ); ?>"><?php esc_html_e( 'See all yarn', 'loop-and-loom' ); ?></a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
<!-- /wp:woocommerce/product-collection-no-results --></div>
<!-- /wp:woocommerce/product-collection -->
<?php if ( null !== $loop_and_loom_more ) : ?>
<!-- wp:group {"align":"wide","className":"shop-more","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide shop-more">
	<?php if ( '' !== $loop_and_loom_more['next'] || '' !== $loop_and_loom_more['previous'] ) : ?>
<!-- wp:paragraph {"className":"shop-more__links","fontSize":"lead"} -->
<p class="shop-more__links has-lead-font-size">
		<?php if ( '' !== $loop_and_loom_more['previous'] ) : ?>
<a href="<?php echo esc_url( $loop_and_loom_more['previous'] ); ?>" rel="prev"><?php esc_html_e( 'Show earlier yarn', 'loop-and-loom' ); ?></a>
		<?php endif; ?>
		<?php if ( '' !== $loop_and_loom_more['next'] ) : ?>
<a href="<?php echo esc_url( $loop_and_loom_more['next'] ); ?>" rel="next"><?php esc_html_e( 'Show more yarn', 'loop-and-loom' ); ?></a>
		<?php endif; ?>
</p>
<!-- /wp:paragraph -->
	<?php endif; ?>
<!-- wp:paragraph {"className":"shop-more__shown","fontSize":"medium"} -->
<p class="shop-more__shown has-medium-font-size"><?php echo esc_html( $loop_and_loom_more['shown'] ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
<?php endif; ?>
</main>
<!-- /wp:group -->
