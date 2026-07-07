<?php
/**
 * PHPUnit bootstrap file for SpeedLens.
 *
 * For unit tests that don't need WordPress (most of them), we mock the
 * WordPress functions using Brain\Monkey.
 *
 * For integration tests, we load the actual WordPress test suite.
 */

declare(strict_types=1);

// Load Composer autoloader.
require_once dirname( __DIR__ ) . '/vendor/autoload.php';

// Define plugin constants so code under test can reference them.
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/tmp/wordpress/' );
}
if ( ! defined( 'SPEEDLENS_VERSION' ) ) {
	define( 'SPEEDLENS_VERSION', '1.0.0-test' );
}
if ( ! defined( 'SPEEDLENS_PLUGIN_DIR' ) ) {
	define( 'SPEEDLENS_PLUGIN_DIR', dirname( __DIR__ ) . '/' );
}
if ( ! defined( 'SPEEDLENS_PLUGIN_URL' ) ) {
	define( 'SPEEDLENS_PLUGIN_URL', 'http://localhost/' );
}
if ( ! defined( 'AUTH_KEY' ) ) {
	define( 'AUTH_KEY', 'test-auth-key-for-unit-tests-only' );
}
if ( ! defined( 'SECURE_AUTH_KEY' ) ) {
	define( 'SECURE_AUTH_KEY', 'test-secure-auth-key-for-unit-tests-only' );
}

// Mock WordPress functions via Brain\Monkey for unit tests.
// Integration tests override this via WP_TESTS_DIR loading.
if ( ! function_exists( 'get_bloginfo' ) ) {
	function get_bloginfo( string $key ): string {
		return match ( $key ) {
			'url'     => 'http://localhost',
			'version' => '6.6',
			default   => '',
		};
	}
}
