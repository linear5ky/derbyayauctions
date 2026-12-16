<?php
/**
 * Plugin bootstrap, cron, and the stored sync result.
 *
 * @package DerbyAuctionsApex27
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wires the importer to cron.
 */
class DA_Apex27_Plugin {

	/** @var self|null */
	private static $instance = null;

	/** @var bool */
	private $deferred = false;

	public static function boot(): void {
		self::instance();
	}

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * @param array<string,array<string,int|string>> $schedules Registered cron schedules.
	 * @return array<string,array<string,int|string>>
	 */
	public static function schedules( array $schedules ): array {
		$schedules['da_apex27_30min'] = array(
			'interval' => 30 * MINUTE_IN_SECONDS,
			'display'  => __( 'Every 30 minutes', 'derby-auctions-apex27' ),
		);
		return $schedules;
	}

	public static function activate(): void {
		if ( ! wp_next_scheduled( 'da_apex27_sync' ) ) {
			wp_schedule_event( time() + ( 5 * MINUTE_IN_SECONDS ), 'da_apex27_30min', 'da_apex27_sync' );
		}
	}

	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'da_apex27_sync' );
		delete_transient( 'da_apex27_lock' );
	}

	/**
	 * @param array<string,int|string>|WP_Error $result  Importer result.
	 * @param string                            $trigger manual or cron.
	 */
	public static function record( $result, string $trigger ): void {
		if ( is_wp_error( $result ) ) {
			$stored = array(
				'ok'      => false,
				'message' => $result->get_error_message(),
				'time'    => time(),
				'trigger' => $trigger,
			);
		} else {
			$stored            = $result;
			$stored['ok']      = true;
			$stored['time']    = time();
			$stored['trigger'] = $trigger;
		}
		update_option( 'da_apex27_last_sync', $stored, false );
	}

	private function __construct() {
		load_plugin_textdomain( 'derby-auctions-apex27', false, dirname( plugin_basename( DA_APEX27_FILE ) ) . '/languages' );
		add_action( 'init', array( $this, 'ensure_schedule' ) );
		add_action( 'da_apex27_sync', array( $this, 'cron' ) );
	}

	public function ensure_schedule(): void {
		if ( wp_next_scheduled( 'da_apex27_sync' ) ) {
			return;
		}
		wp_schedule_event( time() + ( 5 * MINUTE_IN_SECONDS ), 'da_apex27_30min', 'da_apex27_sync' );
	}

	/**
	 * wp-cron can fire on init before the theme registers the lot post type.
	 */
	public function cron(): void {
		if ( ! post_type_exists( 'lot' ) ) {
			if ( $this->deferred || ! doing_action( 'init' ) ) {
				return;
			}
			$this->deferred = true;
			add_action( 'init', array( $this, 'cron' ), 20 );
			return;
		}

		$importer = new DA_Apex27_Importer( new DA_Apex27_Client(), new DA_Apex27_Mapper(), new DA_Apex27_Media() );
		self::record( $importer->run(), 'cron' );
	}
}
