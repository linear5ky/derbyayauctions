<?php
/**
 * Derby Auctions theme bootstrap.
 *
 * inc/setup.php        theme supports, menus, scripts and styles
 * inc/helpers.php      icons, buttons, small template helpers
 * inc/customizer.php   header, footer, sign-in and auction-day settings (Appearance > Customize)
 * inc/lots.php         'lot' post type, taxonomies, ACF field group, lot data helpers
 * inc/elements.php     shortcodes for every page section
 * inc/templates.php    lot cards, Property page helpers and assets
 * inc/buy.php          'Lots search and map' element (the Buy page listing)
 * inc/lot-elements.php Property page elements and the shared 'Property page layout' page
 * inc/vc-map.php       registers those shortcodes as WPBakery elements
 * inc/vc-extend.php    brand options on WPBakery rows/columns, text styles, small building blocks
 * inc/demo.php         one-click demo content (Appearance > Derby Auctions setup)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DA_VERSION', '0.4.0' );
define( 'DA_DIR', get_template_directory() );
define( 'DA_URI', get_template_directory_uri() );

require_once DA_DIR . '/inc/setup.php';
require_once DA_DIR . '/inc/helpers.php';
require_once DA_DIR . '/inc/customizer.php';
require_once DA_DIR . '/inc/lots.php';
require_once DA_DIR . '/inc/elements.php';
require_once DA_DIR . '/inc/templates.php';
require_once DA_DIR . '/inc/buy.php';
require_once DA_DIR . '/inc/lot-elements.php';
require_once DA_DIR . '/inc/vc-map.php';
require_once DA_DIR . '/inc/vc-extend.php';
require_once DA_DIR . '/inc/demo.php';
