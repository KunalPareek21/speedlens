<?php
/**
 * Plugin Name:       SpeedLens
 * Plugin URI:        https://kunalpareek.in/speedlens
 * Description:       Enterprise-grade WordPress performance intelligence platform. Plugin profiling, bottleneck analysis, Core Web Vitals tracking, database scanning, and optional AI-assisted optimization insights.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Kunal Pareek
 * Author URI:        https://kunalpareek.in
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       speedlens
 * Domain Path:       /languages
 * Network:           false
 *
 * @package SpeedLens
 */

declare(strict_types=1);

// Prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'SPEEDLENS_VERSION', '1.0.0' );
define( 'SPEEDLENS_MINIMUM_PHP', '8.0' );
define( 'SPEEDLENS_MINIMUM_WP', '6.0' );
define( 'SPEEDLENS_PLUGIN_FILE', __FILE__ );
define( 'SPEEDLENS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SPEEDLENS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SPEEDLENS_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'SPEEDLENS_ASSETS_URL', SPEEDLENS_PLUGIN_URL . 'assets/' );
define( 'SPEEDLENS_ASSETS_DIR', SPEEDLENS_PLUGIN_DIR . 'assets/' );

/**
 * PHP version compatibility check.
 */
if ( version_compare( PHP_VERSION, SPEEDLENS_MINIMUM_PHP, '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: 1: Plugin name, 2: Required PHP version, 3: Current PHP version */
						__( '%1$s requires PHP %2$s or higher. Your server is running PHP %3$s.', 'speedlens' ),
						'SpeedLens',
						SPEEDLENS_MINIMUM_PHP,
						PHP_VERSION
					)
				)
			);
		}
	);
	return;
}

/**
 * WordPress version compatibility check.
 */
if ( version_compare( get_bloginfo( 'version' ), SPEEDLENS_MINIMUM_WP, '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: 1: Plugin name, 2: Required WP version */
						__( '%1$s requires WordPress %2$s or higher.', 'speedlens' ),
						'SpeedLens',
						SPEEDLENS_MINIMUM_WP
					)
				)
			);
		}
	);
	return;
}

/**
 * Autoloader — PSR-4 via Composer or lightweight fallback.
 */
$speedlens_autoloader = SPEEDLENS_PLUGIN_DIR . 'vendor/autoload.php';
if ( file_exists( $speedlens_autoloader ) ) {
	require_once $speedlens_autoloader;
} else {
	spl_autoload_register(
		static function ( string $class_name ): void {
			$prefix   = 'SpeedLens\\';
			$base_dir = SPEEDLENS_PLUGIN_DIR . 'src/';

			if ( 0 !== strpos( $class_name, $prefix ) ) {
				return;
			}

			$relative = substr( $class_name, strlen( $prefix ) );
			$file     = $base_dir . str_replace( '\\', DIRECTORY_SEPARATOR, $relative ) . '.php';
			if ( file_exists( $file ) ) {
				require_once $file;
			}
		}
	);
}

/**
 * Start telemetry collection as early as possible so every subsequent
 * WordPress hook and database query is measured from boot.
 */
add_action(
	'muplugins_loaded',
	static function (): void {
		\SpeedLens\Telemetry\TelemetryCollector::getInstance()->start();
	},
	-9999
);

/**
 * Bootstrap the plugin application.
 */
add_action(
	'plugins_loaded',
	static function (): void {
		\SpeedLens\Core\Plugin::getInstance()->boot();
	},
	1
);

/**
 * Activation hook — creates tables, sets capabilities, schedules cron.
 */
register_activation_hook(
	__FILE__,
	static function (): void {
		require_once SPEEDLENS_PLUGIN_DIR . 'src/Core/Activator.php';
		\SpeedLens\Core\Activator::activate();
	}
);

/**
 * Deactivation hook — clears scheduled events.
 */
register_deactivation_hook(
	__FILE__,
	static function (): void {
		require_once SPEEDLENS_PLUGIN_DIR . 'src/Core/Deactivator.php';
		\SpeedLens\Core\Deactivator::deactivate();
	}
);
