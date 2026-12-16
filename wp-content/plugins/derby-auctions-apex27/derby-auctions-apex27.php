<?php
/**
 * Plugin Name: Derby Auctions Apex27
 * Description: Imports Apex27 portal listings into lot posts.
 * Version: 1.0.0
 * Author: Marcus Powell
 * Text Domain: derby-auctions-apex27
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package DerbyAuctionsApex27
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DA_APEX27_FILE', __FILE__ );

require_once __DIR__ . '/includes/class-da-apex27-client.php';
require_once __DIR__ . '/includes/class-da-apex27-mapper.php';
require_once __DIR__ . '/includes/class-da-apex27-media.php';
require_once __DIR__ . '/includes/class-da-apex27-importer.php';
require_once __DIR__ . '/includes/class-da-apex27-plugin.php';

add_filter( 'cron_schedules', array( 'DA_Apex27_Plugin', 'schedules' ) );
add_action( 'plugins_loaded', array( 'DA_Apex27_Plugin', 'boot' ) );
register_activation_hook( __FILE__, array( 'DA_Apex27_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'DA_Apex27_Plugin', 'deactivate' ) );
