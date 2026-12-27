<?php
/**
 * Server render for the yarn-shop/catalogue-search block.
 *
 * @package Yarn_Shop_Catalogue
 *
 * @var array<string, mixed> $attributes Block attributes.
 * @var string               $content    Saved content.
 * @var WP_Block             $block      Block instance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo yarn_shop_catalogue_render_search(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each part is escaped where the markup is built.
