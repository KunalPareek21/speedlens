<?php
/**
 * REST API router.
 *
 * Registers all SpeedLens REST endpoints under the namespace
 * speedlens/v1.
 *
 * Security: every route uses the PermissionMiddleware to enforce
 * WordPress capability checks before running any controller method.
 *
 * @package SpeedLens\API
 */

declare(strict_types=1);

namespace SpeedLens\API;

use SpeedLens\API\Controllers\SnapshotController;
use SpeedLens\API\Controllers\PluginProfilerController;
use SpeedLens\API\Controllers\AssetController;
use SpeedLens\API\Controllers\DatabaseController;
use SpeedLens\API\Controllers\WebVitalsController;
use SpeedLens\API\Controllers\AIController;
use SpeedLens\API\Controllers\SettingsController;
use SpeedLens\API\Controllers\RUMController;
use SpeedLens\API\Middleware\PermissionMiddleware;
use SpeedLens\Core\Container\Container;

class RestAPIRouter {

	public const NAMESPACE = 'speedlens/v1';

	public function __construct( private readonly Container $container ) {}

	/**
	 * Register all REST routes.
	 * Called once on rest_api_init.
	 */
	public function register(): void {
		$admin = new PermissionMiddleware( 'speedlens_view_reports' );
		$mgmt  = new PermissionMiddleware( 'speedlens_manage_settings' );

		$snapshot = $this->container->make( SnapshotController::class );
		$plugins  = $this->container->make( PluginProfilerController::class );
		$assets   = $this->container->make( AssetController::class );
		$db       = $this->container->make( DatabaseController::class );
		$vitals   = $this->container->make( WebVitalsController::class );
		$ai       = $this->container->make( AIController::class );
		$settings = $this->container->make( SettingsController::class );
		$rum      = $this->container->make( RUMController::class );

		// ── Snapshots ────────────────────────────────────────────────────────
		register_rest_route(
			self::NAMESPACE,
			'/snapshots',
			[
				'methods'             => 'GET',
				'callback'            => [ $snapshot, 'index' ],
				'permission_callback' => [ $admin, 'check' ],
				'args'                => $snapshot->indexArgs(),
			]
		);

		register_rest_route(
			self::NAMESPACE,
			'/snapshots/(?P<id>[\d]+)',
			[
				'methods'             => 'GET',
				'callback'            => [ $snapshot, 'show' ],
				'permission_callback' => [ $admin, 'check' ],
			]
		);

		// ── Plugin profiler ──────────────────────────────────────────────────
		register_rest_route(
			self::NAMESPACE,
			'/plugins/profiles',
			[
				'methods'             => 'GET',
				'callback'            => [ $plugins, 'index' ],
				'permission_callback' => [ $admin, 'check' ],
			]
		);

		register_rest_route(
			self::NAMESPACE,
			'/plugins/(?P<slug>[a-z0-9\-_]+)/profile',
			[
				'methods'             => 'GET',
				'callback'            => [ $plugins, 'show' ],
				'permission_callback' => [ $admin, 'check' ],
			]
		);

		// ── Frontend assets ──────────────────────────────────────────────────
		register_rest_route(
			self::NAMESPACE,
			'/assets',
			[
				'methods'             => 'GET',
				'callback'            => [ $assets, 'index' ],
				'permission_callback' => [ $admin, 'check' ],
			]
		);

		// ── Database ─────────────────────────────────────────────────────────
		register_rest_route(
			self::NAMESPACE,
			'/database/scan',
			[
				'methods'             => 'GET',
				'callback'            => [ $db, 'scan' ],
				'permission_callback' => [ $admin, 'check' ],
			]
		);

		// ── Core Web Vitals ──────────────────────────────────────────────────
		register_rest_route(
			self::NAMESPACE,
			'/vitals',
			[
				'methods'             => 'GET',
				'callback'            => [ $vitals, 'index' ],
				'permission_callback' => [ $admin, 'check' ],
				'args'                => $vitals->indexArgs(),
			]
		);

		// ── RUM telemetry ingest (public — rate-limited by nonce) ────────────
		register_rest_route(
			self::NAMESPACE,
			'/rum/collect',
			[
				'methods'             => 'POST',
				'callback'            => [ $rum, 'collect' ],
				'permission_callback' => '__return_true', // Nonce checked inside.
				'args'                => $rum->collectArgs(),
			]
		);

		// ── AI ───────────────────────────────────────────────────────────────
		register_rest_route(
			self::NAMESPACE,
			'/ai/explain',
			[
				'methods'             => 'POST',
				'callback'            => [ $ai, 'explain' ],
				'permission_callback' => [ $admin, 'check' ],
			]
		);

		register_rest_route(
			self::NAMESPACE,
			'/ai/providers',
			[
				'methods'             => 'GET',
				'callback'            => [ $ai, 'providers' ],
				'permission_callback' => [ $mgmt, 'check' ],
			]
		);

		register_rest_route(
			self::NAMESPACE,
			'/ai/test-connection',
			[
				'methods'             => 'POST',
				'callback'            => [ $ai, 'testConnection' ],
				'permission_callback' => [ $mgmt, 'check' ],
			]
		);

		register_rest_route(
			self::NAMESPACE,
			'/ai/usage',
			[
				'methods'             => 'GET',
				'callback'            => [ $ai, 'usage' ],
				'permission_callback' => [ $mgmt, 'check' ],
			]
		);

		// ── Settings ─────────────────────────────────────────────────────────
		register_rest_route(
			self::NAMESPACE,
			'/settings',
			[
				[
					'methods'             => 'GET',
					'callback'            => [ $settings, 'show' ],
					'permission_callback' => [ $mgmt, 'check' ],
				],
				[
					'methods'             => 'POST',
					'callback'            => [ $settings, 'update' ],
					'permission_callback' => [ $mgmt, 'check' ],
				],
			]
		);
	}
}
