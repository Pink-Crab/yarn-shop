<?php
/**
 * Title: Front page body
 * Slug: loop-and-loom/home
 * Categories: loop-and-loom
 * Inserter: no
 *
 * The cover photograph, the Melange range with three of its colours and the Vintage Cotton range with two views of
 * one shade. Names, counts, prices, stock and photographs come from WooCommerce and the media library (inc/home.php).
 * The cover is the page's main image, so it is fetched first; the two views sit below the first screen and load lazily.
 *
 * @package Loop_And_Loom
 */

$loop_and_loom_cover   = loop_and_loom_home_cover();
$loop_and_loom_melange = loop_and_loom_home_range( 'melange' );
$loop_and_loom_cotton  = loop_and_loom_home_range( 'vintage-cotton' );
$loop_and_loom_yarn    = get_term_by( 'slug', 'yarn', 'product_cat' );
$loop_and_loom_all     = $loop_and_loom_yarn instanceof WP_Term ? get_term_link( $loop_and_loom_yarn ) : '';
$loop_and_loom_all     = is_string( $loop_and_loom_all ) && '' !== $loop_and_loom_all ? $loop_and_loom_all : wc_get_page_permalink( 'shop' );

$loop_and_loom_cover_block = array(
	'id'              => $loop_and_loom_cover,
	'sizeSlug'        => 'full',
	'linkDestination' => 'none',
	'align'           => 'full',
	'className'       => 'home-cover',
);

if ( null !== $loop_and_loom_melange ) {
	// Three in-stock colours of the range, as product tiles (their tile photographs are chosen in inc/shop.php).
	$loop_and_loom_tiles_block  = array(
		'queryId'       => 1,
		'query'         => array(
			'perPage'                       => 3,
			'pages'                         => 1,
			'offset'                        => 0,
			'postType'                      => 'product',
			'order'                         => 'asc',
			'orderBy'                       => 'title',
			'search'                        => '',
			'exclude'                       => array(),
			'inherit'                       => false,
			'taxQuery'                      => array( 'product_cat' => array( $loop_and_loom_melange['term']->term_id ) ),
			'isProductCollectionBlock'      => true,
			'featured'                      => false,
			'woocommerceOnSale'             => false,
			'woocommerceStockStatus'        => array( 'instock' ),
			'woocommerceAttributes'         => array(),
			'woocommerceHandPickedProducts' => array(),
		),
		'tagName'       => 'div',
		'displayLayout' => array(
			'type'          => 'flex',
			'columns'       => 3,
			'shrinkColumns' => true,
		),
		'className'     => 'product-tiles',
	);
	$loop_and_loom_count        = $loop_and_loom_melange['count'];
	$loop_and_loom_words        = loop_and_loom_count_words( $loop_and_loom_count );
	$loop_and_loom_melange_text = array(
		/* translators: %s: number of colours in stock, in words. */
		'copy'  => sprintf( _n( 'Knitco clearance yarn in %s colour.', 'Knitco clearance yarn in %s colours.', $loop_and_loom_count, 'loop-and-loom' ), $loop_and_loom_words ),
		/* translators: %s: price of one cake. */
		'price' => sprintf( $loop_and_loom_melange['from'] ? __( 'From %s per cake.', 'loop-and-loom' ) : __( '%s per cake.', 'loop-and-loom' ), $loop_and_loom_melange['price'] ),
		/* translators: %s: number of colours in stock, in words. */
		'more'  => sprintf( _n( 'View the %s colour', 'View all %s colours', $loop_and_loom_count, 'loop-and-loom' ), $loop_and_loom_words ),
	);
}

if ( null !== $loop_and_loom_cotton ) {
	$loop_and_loom_count = $loop_and_loom_cotton['count'];
	$loop_and_loom_words = loop_and_loom_count_words( $loop_and_loom_count );
	$loop_and_loom_unit  = $loop_and_loom_cotton['balls'] > 1
		/* translators: %s: balls in one pack, in words. */
		? sprintf( __( '%s-ball pack', 'loop-and-loom' ), loop_and_loom_count_words( $loop_and_loom_cotton['balls'] ) )
		: __( 'ball', 'loop-and-loom' );
	$loop_and_loom_cotton_text = array(
		/* translators: %s: number of shades in stock, in words. */
		'copy'   => ucfirst( sprintf( _n( '%s shade of Knitco Vintage Cotton DK.', '%s shades of Knitco Vintage Cotton DK.', $loop_and_loom_count, 'loop-and-loom' ), $loop_and_loom_words ) ),
		/* translators: 1: price of one pack, 2: what the price buys, such as "five-ball pack". */
		'price'  => sprintf( $loop_and_loom_cotton['from'] ? __( 'From %1$s per %2$s.', 'loop-and-loom' ) : __( '%1$s per %2$s.', 'loop-and-loom' ), $loop_and_loom_cotton['price'], $loop_and_loom_unit ),
		/* translators: %s: number of shades in stock, in words. */
		'action' => sprintf( _n( 'Shop the %s shade', 'Shop all %s shades', $loop_and_loom_count, 'loop-and-loom' ), $loop_and_loom_words ),
	);
}
?>
<!-- wp:group {"tagName":"main","anchor":"main","className":"home-main","layout":{"type":"constrained"}} -->
<main id="main" class="wp-block-group home-main"><!-- wp:heading {"level":1,"className":"screen-reader-text"} -->
<h1 class="wp-block-heading screen-reader-text"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></h1>
<!-- /wp:heading -->
<?php if ( $loop_and_loom_cover > 0 ) : ?>
<!-- wp:image <?php echo wp_json_encode( $loop_and_loom_cover_block ); ?> -->
<figure class="wp-block-image alignfull size-full home-cover"><img src="<?php echo esc_url( (string) wp_get_attachment_image_url( $loop_and_loom_cover, 'full' ) ); ?>" alt="<?php echo esc_attr( (string) get_post_meta( $loop_and_loom_cover, '_wp_attachment_image_alt', true ) ); ?>" class="wp-image-<?php echo esc_attr( (string) $loop_and_loom_cover ); ?>" fetchpriority="high"/></figure>
<!-- /wp:image -->
<?php endif; ?>
<?php if ( null !== $loop_and_loom_melange ) : ?>
<!-- wp:group {"align":"wide","className":"home-range home-range--tiles","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide home-range home-range--tiles"><!-- wp:group {"className":"home-range__head","layout":{"type":"default"}} -->
<div class="wp-block-group home-range__head"><!-- wp:heading {"className":"home-range__title","fontSize":"display"} -->
<h2 class="wp-block-heading home-range__title has-display-font-size"><?php echo esc_html( $loop_and_loom_melange['term']->name ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"home-range__copy","fontSize":"lead"} -->
<p class="home-range__copy has-lead-font-size"><?php echo esc_html( $loop_and_loom_melange_text['copy'] ); ?><br><strong><?php echo wp_kses_post( $loop_and_loom_melange_text['price'] ); ?></strong></p>
<!-- /wp:paragraph -->
<!-- wp:buttons {"className":"home-range__action"} -->
<div class="wp-block-buttons home-range__action"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $loop_and_loom_all ); ?>"><?php esc_html_e( 'Shop all yarn', 'loop-and-loom' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->
<!-- wp:woocommerce/product-collection <?php echo wp_json_encode( $loop_and_loom_tiles_block ); ?> -->
<div class="wp-block-woocommerce-product-collection product-tiles"><!-- wp:woocommerce/product-template -->
<!-- wp:woocommerce/product-image {"showSaleBadge":false,"imageSizing":"single","isDescendentOfQueryLoop":true,"scale":"contain"} /-->
<!-- wp:post-title {"level":3,"isLink":true,"className":"is-style-product-card","__woocommerceNamespace":"woocommerce/product-collection/product-title"} /-->
<!-- wp:woocommerce/product-price {"isDescendentOfQueryLoop":true,"className":"is-style-product-card","fontSize":"control"} /-->
<!-- /wp:woocommerce/product-template --></div>
<!-- /wp:woocommerce/product-collection -->
<!-- wp:paragraph {"className":"home-range__more","fontSize":"control"} -->
<p class="home-range__more has-control-font-size"><a href="<?php echo esc_url( $loop_and_loom_melange['url'] ); ?>"><?php echo esc_html( $loop_and_loom_melange_text['more'] ); ?></a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
<?php endif; ?>
<?php if ( null !== $loop_and_loom_cotton ) : ?>
<!-- wp:group {"align":"wide","className":"home-range home-range--views","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide home-range home-range--views"><!-- wp:group {"className":"home-range__head","layout":{"type":"default"}} -->
<div class="wp-block-group home-range__head"><!-- wp:heading {"className":"home-range__title"} -->
<h2 class="wp-block-heading home-range__title"><?php echo esc_html( $loop_and_loom_cotton['term']->name ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"home-range__copy","fontSize":"lead"} -->
<p class="home-range__copy has-lead-font-size"><?php echo esc_html( $loop_and_loom_cotton_text['copy'] ); ?><br><strong><?php echo wp_kses_post( $loop_and_loom_cotton_text['price'] ); ?></strong></p>
<!-- /wp:paragraph -->
<!-- wp:buttons {"className":"home-range__action"} -->
<div class="wp-block-buttons home-range__action"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $loop_and_loom_cotton['url'] ); ?>"><?php echo esc_html( $loop_and_loom_cotton_text['action'] ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->
	<?php
	foreach ( loop_and_loom_home_views( $loop_and_loom_cotton ) as $loop_and_loom_view ) :
		$loop_and_loom_view_block = array(
			'id'              => $loop_and_loom_view['id'],
			'sizeSlug'        => 'large',
			'linkDestination' => 'custom',
			'className'       => 'home-view',
		);
		?>
<!-- wp:image <?php echo wp_json_encode( $loop_and_loom_view_block ); ?> -->
<figure class="wp-block-image size-large home-view"><a href="<?php echo esc_url( $loop_and_loom_view['url'] ); ?>"><img src="<?php echo esc_url( (string) wp_get_attachment_image_url( $loop_and_loom_view['id'], 'large' ) ); ?>" alt="<?php echo esc_attr( (string) get_post_meta( $loop_and_loom_view['id'], '_wp_attachment_image_alt', true ) ); ?>" class="wp-image-<?php echo esc_attr( (string) $loop_and_loom_view['id'] ); ?>" loading="lazy"/></a><figcaption class="wp-element-caption"><?php echo esc_html( $loop_and_loom_view['caption'] ); ?></figcaption></figure>
<!-- /wp:image -->
	<?php endforeach; ?>
</div>
<!-- /wp:group -->
<?php endif; ?>
</main>
<!-- /wp:group -->
