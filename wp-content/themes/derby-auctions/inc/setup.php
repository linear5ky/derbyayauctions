<?php
/**
 * Theme setup: supports, menus, assets.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_image_size( 'da-card', 900, 675, true );
	add_image_size( 'da-hero', 2000, 1300, false );

	register_nav_menus( array(
		'primary'      => __( 'Main navigation (a top-level item with sub-items becomes the mega menu)', 'derby-auctions' ),
		'footer_1'     => __( 'Footer column 1', 'derby-auctions' ),
		'footer_2'     => __( 'Footer column 2', 'derby-auctions' ),
		'footer_3'     => __( 'Footer column 3', 'derby-auctions' ),
		'footer_4'     => __( 'Footer column 4', 'derby-auctions' ),
		'footer_legal' => __( 'Footer bottom links (Privacy, Terms...)', 'derby-auctions' ),
	) );
} );

/**
 * Front-end styles and scripts.
 */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style(
		'da-fonts',
		'https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=STIX+Two+Text:ital,wght@0,400;0,500;0,700;1,400;1,500&display=swap',
		array(),
		null
	);
	wp_enqueue_style( 'da-main', DA_URI . '/assets/css/main.css', array( 'da-fonts' ), DA_VERSION );
	wp_enqueue_script( 'da-main', DA_URI . '/assets/js/main.js', array(), DA_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
} );

add_filter( 'wp_resource_hints', function ( $urls, $relation ) {
	if ( 'preconnect' === $relation ) {
		$urls[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' );
	}
	return $urls;
}, 10, 2 );

/**
 * Keep the editor screen readable: WPBakery's backend editor is unaffected by the
 * front-end CSS, but the Gutenberg block editor is switched off for pages and lots
 * so the client always lands in WPBakery / the classic screen.
 */
add_filter( 'use_block_editor_for_post_type', function ( $use, $post_type ) {
	return in_array( $post_type, array( 'page', 'lot' ), true ) ? false : $use;
}, 10, 2 );

/**
 * Body class used by the CSS to neutralise WPBakery's row gutters around our sections.
 */
add_filter( 'body_class', function ( $classes ) {
	$classes[] = 'da-site';
	return $classes;
} );
