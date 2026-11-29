<?php
/** Theme setup and styles. */
add_action( 'wp_enqueue_scripts', function () {
    wp_enqueue_style( 'loop-and-loom', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
} );
