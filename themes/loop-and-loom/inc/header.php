<?php
/**
 * The header's Menu button: on phones and tablets the main navigation folds behind it (assets/js/site.js opens and
 * closes it; style.css shows the links in the bar at desktop width and hides the button there).
 *
 * @package Loop_And_Loom
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Put the Menu button in front of the header's main navigation and give the navigation the id the button controls.
 *
 * The button starts hidden, so without the script the links stay in view as a plain list.
 *
 * @param string               $block_content Rendered navigation block.
 * @param array<string, mixed> $block         Parsed block.
 * @return string
 */
function loop_and_loom_menu_toggle( string $block_content, array $block ): string {
	$classes = preg_split( '/\s+/', (string) ( $block['attrs']['className'] ?? '' ) );
	if ( false === $classes || ! in_array( 'site-header__nav', $classes, true ) ) {
		return $block_content;
	}

	$nav = new WP_HTML_Tag_Processor( $block_content );
	if ( ! $nav->next_tag( 'nav' ) ) {
		return $block_content;
	}
	$nav->set_attribute( 'id', 'site-menu' );

	$button = sprintf(
		'<button type="button" class="site-menu-toggle" aria-expanded="false" aria-controls="site-menu" hidden><span class="site-menu-toggle__open">%1$s</span><span class="site-menu-toggle__close">%2$s</span></button>',
		esc_html__( 'Menu', 'loop-and-loom' ),
		esc_html__( 'Close', 'loop-and-loom' )
	);
	return $button . $nav->get_updated_html();
}
add_filter( 'render_block_core/navigation', 'loop_and_loom_menu_toggle', 10, 2 );
